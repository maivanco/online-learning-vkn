<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\StoreMaterialFeedbackRequest;
use App\Models\Announcement;
use App\Models\ClassComment;
use App\Models\CourseClass;
use App\Models\Lesson;
use App\Models\MaterialFeedback;
use App\Models\Question;
use App\Models\Setting;
use App\Models\StudentExamAttempt;
use App\Models\StudentProgress;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class StudentCourseController extends Controller
{
    /**
     * Student dashboard displaying enrolled classes, lesson progressions, and class final exam eligibility.
     */
    public function dashboard(Request $request): Response
    {
        $user = $request->user();

        // All monastery classes with progression for this student
        $classes = CourseClass::with(['course.lessons', 'user', 'students'])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($cls) use ($user) {
                $lessons = $cls->course?->lessons ?? collect();
                $progressRecords = StudentProgress::where('user_id', $user->id)
                    ->where('class_id', $cls->id)
                    ->get()
                    ->keyBy('lesson_id');

                $lessonsDataResult = $this->buildLessonsWithSequentialLock($lessons, $progressRecords);
                $lessonsData = $lessonsDataResult['lessons'];
                $completedLessonsCount = $lessonsDataResult['completed_count'];

                $totalLessons = $lessons->count();
                $percentage = $totalLessons > 0 ? round(($completedLessonsCount / $totalLessons) * 100) : 0;
                $isAllLessonsCompleted = ($totalLessons > 0 && $completedLessonsCount >= $totalLessons);

                // Class Final Exam Attempt
                $examAttempt = StudentExamAttempt::where('user_id', $user->id)
                    ->where('class_id', $cls->id)
                    ->where('attempt_type', 'exam')
                    ->latest()
                    ->first();

                $studentPivot = $cls->students->firstWhere('id', $user->id)?->pivot;
                $isGraduated = ($studentPivot?->status === 'completed' || ($examAttempt && $examAttempt->total_questions > 0 && $examAttempt->answered_count >= $examAttempt->total_questions));
                $isEnrolled = $studentPivot !== null && $studentPivot->status !== 'dropped';

                $enrollmentStatus = $isGraduated
                    ? 'completed'
                    : ($isAllLessonsCompleted ? 'ready_for_exam' : ($isEnrolled ? 'studying' : 'available'));

                return [
                    'id' => $cls->id,
                    'name' => $cls->name,
                    'course_title' => $cls->course?->title ?? '',
                    'course_tags' => $cls->course?->tags ?? [],
                    'category' => $cls->course?->category ?? '',
                    'instructor' => $cls->user ? [
                        'id' => $cls->user->id,
                        'name' => $cls->user->name,
                        'username' => $cls->user->username,
                    ] : null,
                    'is_enrolled' => $isEnrolled,
                    'enrollment_status' => $enrollmentStatus,
                    'is_graduated' => $isGraduated,
                    'is_all_lessons_completed' => $isAllLessonsCompleted,
                    'progress_percentage' => $percentage,
                    'completed_lessons' => $completedLessonsCount,
                    'total_lessons' => $totalLessons,
                    'final_grade' => $studentPivot?->final_grade ?? $examAttempt?->score,
                    'exam_attempt' => $examAttempt ? [
                        'id' => $examAttempt->id,
                        'score' => $examAttempt->score,
                        'total_questions' => $examAttempt->total_questions,
                        'correct_count' => $examAttempt->correct_count,
                        'incorrect_count' => $examAttempt->incorrect_count,
                        'is_completed' => $examAttempt->total_questions > 0 && $examAttempt->answered_count >= $examAttempt->total_questions,
                    ] : null,
                    'lessons' => $lessonsData,
                ];
            });

        $enrolledClassIds = $user->enrolledClasses()
            ->whereIn('class_user.status', ['enrolled', 'completed'])
            ->pluck('classes.id')
            ->all();

        $announcements = Announcement::query()
            ->published()
            ->where(function ($query) use ($enrolledClassIds): void {
                $query->whereNull('class_id');
                if ($enrolledClassIds !== []) {
                    $query->orWhereIn('class_id', $enrolledClassIds);
                }
            })
            ->orderedForDisplay()
            ->with(['author:id,name', 'courseClass:id,name'])
            ->limit(4)
            ->get()
            ->map(fn (Announcement $announcement): array => [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'slug' => $announcement->slug,
                'excerpt' => $announcement->excerpt(160),
                'content' => $announcement->content,
                'is_pinned' => $announcement->is_pinned,
                'published_at' => $announcement->published_at?->toIso8601String(),
                'author' => $announcement->author ? [
                    'id' => $announcement->author->id,
                    'name' => $announcement->author->name,
                ] : null,
                'course_class' => $announcement->courseClass ? [
                    'id' => $announcement->courseClass->id,
                    'name' => $announcement->courseClass->name,
                ] : null,
            ])
            ->values();

        return Inertia::render('Student/Dashboard', [
            'enrolledClasses' => $classes,
            'announcements' => $announcements,
            'upcomingClasses' => [],
            'practiceTarget' => Setting::getPracticeTarget(),
            'user' => [
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
            ],
        ]);
    }

    /**
     * Dedicated Student Class Detail view with curriculum, syllabus, and 2-level discussion comments.
     */
    public function showClass(Request $request, int $classId): Response|RedirectResponse
    {
        $user = $request->user();

        $class = CourseClass::with([
            'course.lessons' => fn ($q) => $q->orderBy('order', 'asc')->orderBy('id', 'asc'),
            'user:id,name,username,email',
        ])->findOrFail($classId);

        // Auto-enroll student into this class if not already enrolled
        if (! $user->enrolledClasses()->where('classes.id', $classId)->exists()) {
            $maxClasses = Setting::getMaxClassesPerStudent();
            $enrolledCount = $user->enrolledClasses()->wherePivot('status', '!=', 'dropped')->count();
            if ($maxClasses > 0 && $enrolledCount >= $maxClasses) {
                return redirect()->route('student.dashboard')->with('error', __('settings.error_student_max_classes', ['max' => $maxClasses]));
            }

            $user->enrolledClasses()->attach($classId, [
                'enrolled_at' => now(),
                'status' => 'enrolled',
            ]);
        }

        $enrollment = $user->enrolledClasses()->where('classes.id', $classId)->first();
        $isGraduated = $enrollment?->pivot?->status === 'graduated';
        $finalGrade = $enrollment?->pivot?->final_grade;

        $lessons = $class->course?->lessons ?? collect();
        $progressRecords = StudentProgress::where('user_id', $user->id)
            ->where('class_id', $class->id)
            ->get()
            ->keyBy('lesson_id');

        $practiceTarget = Setting::getPracticeTarget();

        $lessonsDataResult = $this->buildLessonsWithSequentialLock($lessons, $progressRecords);
        $lessonsData = $lessonsDataResult['lessons'];
        $completedLessonsCount = $lessonsDataResult['completed_count'];

        $totalLessons = $lessons->count();
        $progressPercentage = $totalLessons > 0 ? (int) round(($completedLessonsCount / $totalLessons) * 100) : 0;
        $isAllLessonsCompleted = $totalLessons > 0 && $completedLessonsCount >= $totalLessons;

        // Class exam attempt
        $examAttempt = StudentExamAttempt::where('user_id', $user->id)
            ->where('class_id', $class->id)
            ->latest()
            ->first();

        // 2-level threaded comments
        $comments = ClassComment::with([
            'user:id,name,username,role',
            'replyToUser:id,name,username',
            'replies' => fn ($q) => $q->with([
                'user:id,name,username,role',
                'replyToUser:id,name,username',
            ])->orderBy('created_at', 'asc'),
        ])
            ->where('class_id', $classId)
            ->whereNull('parent_id')
            ->latest('created_at')
            ->get();

        return Inertia::render('Student/Classes/Show', [
            'classItem' => [
                'id' => $class->id,
                'name' => $class->name,
                'description' => $class->description,
                'course' => [
                    'id' => $class->course?->id,
                    'title' => $class->course?->title,
                    'category' => $class->course?->category,
                    'tags' => $class->course?->tags ?? [],
                ],
                'instructor' => $class->user ? [
                    'id' => $class->user->id,
                    'name' => $class->user->name,
                    'username' => $class->user->username,
                ] : null,
                'is_graduated' => $isGraduated,
                'final_grade' => $finalGrade,
                'progress_percentage' => $progressPercentage,
                'completed_lessons' => $completedLessonsCount,
                'total_lessons' => $totalLessons,
                'is_all_lessons_completed' => $isAllLessonsCompleted,
                'exam_attempt' => $examAttempt ? [
                    'id' => $examAttempt->id,
                    'score' => $examAttempt->score,
                    'total_questions' => $examAttempt->total_questions,
                    'correct_count' => $examAttempt->correct_count,
                    'incorrect_count' => $examAttempt->incorrect_count,
                    'is_completed' => $examAttempt->total_questions > 0 && $examAttempt->answered_count >= $examAttempt->total_questions,
                ] : null,
                'lessons' => $lessonsData,
            ],
            'comments' => $comments,
            'practiceTarget' => $practiceTarget,
        ]);
    }

    /**
     * Explicitly enroll student into a class anytime they want.
     */
    public function joinClass(Request $request, int $classId): RedirectResponse
    {
        $user = $request->user();
        $class = CourseClass::findOrFail($classId);

        if (! $user->enrolledClasses()->where('classes.id', $classId)->exists()) {
            $maxClasses = Setting::getMaxClassesPerStudent();
            $enrolledCount = $user->enrolledClasses()->wherePivot('status', '!=', 'dropped')->count();
            if ($maxClasses > 0 && $enrolledCount >= $maxClasses) {
                return redirect()->route('student.dashboard')->with('error', __('settings.error_student_max_classes', ['max' => $maxClasses]));
            }

            $user->enrolledClasses()->attach($classId, [
                'enrolled_at' => now(),
                'status' => 'enrolled',
            ]);
        }

        return redirect()->route('student.classes.show', $classId)->with('success', __('student.join_success'));
    }

    /**
     * Show lesson player with 3-step learning flow:
     * 1. Self-Study Reading -> 2. Video Lecture -> 3. 10x Practice Quizzes.
     */
    public function showLesson(Request $request, int $classId, int $lessonId): Response|RedirectResponse
    {
        $user = $request->user();

        $class = CourseClass::with('course')->findOrFail($classId);
        $lesson = Lesson::where('course_id', $class->course_id)->findOrFail($lessonId);

        $blockingLesson = $this->findIncompletePrerequisiteLesson($user->id, $classId, $class->course_id, $lesson->id);
        if ($blockingLesson !== null) {
            return redirect()->route('student.dashboard')->with(
                'error',
                __('student.lesson_locked_error', ['lesson' => $blockingLesson->title])
            );
        }

        // Auto-enroll student into this class if not already enrolled
        if (! $user->enrolledClasses()->where('classes.id', $classId)->exists()) {
            $maxClasses = Setting::getMaxClassesPerStudent();
            $enrolledCount = $user->enrolledClasses()->wherePivot('status', '!=', 'dropped')->count();
            if ($maxClasses > 0 && $enrolledCount >= $maxClasses) {
                return redirect()->route('student.dashboard')->with('error', __('settings.error_student_max_classes', ['max' => $maxClasses]));
            }

            $user->enrolledClasses()->attach($classId, [
                'enrolled_at' => now(),
                'status' => 'enrolled',
            ]);
        }

        // Retrieve or initialize student progress for this lesson
        $progress = StudentProgress::firstOrCreate(
            ['user_id' => $user->id, 'class_id' => $classId, 'lesson_id' => $lessonId],
            [
                'reading_completed' => false,
                'video_completed' => false,
                'practice_count' => 0,
                'practice_completed' => false,
                'is_completed' => false,
            ]
        );

        // All questions for this lesson/course practice, matching Admin Question Bank order
        $questions = Question::where('course_id', $class->course_id)
            ->where(function ($q) use ($lessonId) {
                $q->where('lesson_id', $lessonId)->orWhereNull('lesson_id');
            })
            ->orderBy('id', 'desc')
            ->get();

        // Ordered practice questions (omit correct_option from initial payload so student can't cheat)
        $orderedQuestions = $questions->values()->map(fn ($q) => [
            'id' => $q->id,
            'question_type' => $q->question_type ?? Question::TYPE_QUIZ,
            'question_text' => $q->question_text,
            'option_a' => $q->option_a,
            'option_b' => $q->option_b,
            'option_c' => $q->option_c,
            'option_d' => $q->option_d,
        ]);

        // Feedbacks submitted by this student on this lesson
        $userFeedbacks = MaterialFeedback::where('user_id', $user->id)
            ->where('lesson_id', $lessonId)
            ->orderBy('created_at', 'desc')
            ->get();

        // Sibling lessons for navigation
        $allLessons = Lesson::where('course_id', $class->course_id)
            ->orderBy('order', 'asc')
            ->orderBy('id', 'asc')
            ->get(['id', 'title', 'order']);

        // Check if all lessons in class are completed
        $completedLessonsCount = StudentProgress::where('user_id', $user->id)
            ->where('class_id', $classId)
            ->where('is_completed', true)
            ->count();
        $isAllLessonsCompleted = ($allLessons->count() > 0 && $completedLessonsCount >= $allLessons->count());

        return Inertia::render('Student/LessonPlayer', [
            'classItem' => [
                'id' => $class->id,
                'name' => $class->name,
                'course' => [
                    'id' => $class->course->id,
                    'title' => $class->course->title,
                    'category' => $class->course->category,
                ],
            ],
            'lesson' => [
                'id' => $lesson->id,
                'title' => $lesson->title,
                'summary' => $lesson->summary,
                'reading_content' => $lesson->reading_content,
                'reading_file_url' => $lesson->reading_file_url,
                'document_urls' => $lesson->document_urls ?: (! empty($lesson->reading_file_url) ? [['title' => 'Tài liệu / Document', 'url' => $lesson->reading_file_url]] : []),
                'video_url' => $lesson->video_url,
                'video_urls' => $lesson->video_urls ?: (! empty($lesson->video_url) ? [['title' => 'Video bài giảng / Lecture Video', 'url' => $lesson->video_url]] : []),
                'order' => $lesson->order,
            ],
            'allLessons' => $allLessons,
            'progress' => [
                'reading_completed' => (bool) $progress->reading_completed,
                'reading_completed_at' => $progress->reading_completed_at?->format('Y-m-d H:i'),
                'video_completed' => (bool) $progress->video_completed,
                'video_completed_at' => $progress->video_completed_at?->format('Y-m-d H:i'),
                'practice_count' => (int) $progress->practice_count,
                'practice_target' => Setting::getPracticeTarget(),
                'practice_completed' => (bool) $progress->practice_completed,
                'practice_completed_at' => $progress->practice_completed_at?->format('Y-m-d H:i'),
                'is_completed' => (bool) $progress->is_completed,
            ],
            'questions' => $orderedQuestions,
            'userFeedbacks' => $userFeedbacks,
            'isAllLessonsCompleted' => $isAllLessonsCompleted,
        ]);
    }

    /**
     * Step 1: Complete Self-Study Reading Material.
     */
    public function completeReading(Request $request, int $classId, int $lessonId): RedirectResponse
    {
        $user = $request->user();
        $class = CourseClass::findOrFail($classId);
        $lesson = Lesson::where('course_id', $class->course_id)->findOrFail($lessonId);

        $blockingLesson = $this->findIncompletePrerequisiteLesson($user->id, $classId, $class->course_id, $lesson->id);
        if ($blockingLesson !== null) {
            return redirect()->route('student.dashboard')->with(
                'error',
                __('student.lesson_locked_error', ['lesson' => $blockingLesson->title])
            );
        }

        $progress = StudentProgress::firstOrCreate(
            ['user_id' => $user->id, 'class_id' => $classId, 'lesson_id' => $lessonId]
        );

        $progress->reading_completed = true;
        $progress->reading_completed_at = now();
        $progress->save();

        return back()->with('success', 'Self-study reading marked as completed. Video lecture unlocked!');
    }

    /**
     * Step 2: Complete Video Lecture Clip.
     */
    public function completeVideo(Request $request, int $classId, int $lessonId): RedirectResponse
    {
        $user = $request->user();
        $class = CourseClass::findOrFail($classId);
        $lesson = Lesson::where('course_id', $class->course_id)->findOrFail($lessonId);

        $blockingLesson = $this->findIncompletePrerequisiteLesson($user->id, $classId, $class->course_id, $lesson->id);
        if ($blockingLesson !== null) {
            return redirect()->route('student.dashboard')->with(
                'error',
                __('student.lesson_locked_error', ['lesson' => $blockingLesson->title])
            );
        }

        $progress = StudentProgress::firstOrCreate(
            ['user_id' => $user->id, 'class_id' => $classId, 'lesson_id' => $lessonId]
        );

        if (! $progress->reading_completed) {
            return back()->with('error', 'You must complete the self-study reading material first.');
        }

        $progress->video_completed = true;
        $progress->video_completed_at = now();
        $progress->save();

        return back()->with('success', 'Lecture video completed. Practice review session unlocked!');
    }

    /**
     * Submit feedback/error report for reading material.
     */
    public function submitFeedback(StoreMaterialFeedbackRequest $request, int $classId, int $lessonId): RedirectResponse
    {
        $user = $request->user();
        $class = CourseClass::findOrFail($classId);
        $lesson = Lesson::where('course_id', $class->course_id)->findOrFail($lessonId);
        $validated = $request->validated();

        $imagePaths = [];
        if ($request->hasFile('images')) {
            $directory = 'feedbacks/'.date('Y/m');
            foreach ($request->file('images') as $image) {
                $storedPath = $image->store($directory, 'public');
                if ($storedPath !== false) {
                    $imagePaths[] = $storedPath;
                }
            }
        }

        MaterialFeedback::create([
            'lesson_id' => $lesson->id,
            'user_id' => $user->id,
            'content' => $validated['content'],
            'images' => $imagePaths !== [] ? $imagePaths : null,
            'status' => 'pending',
        ]);

        return back()->with('success', __('student.feedback_submit_success'));
    }

    /**
     * Step 3: Check single practice question answer (instant feedback with explanation).
     */
    public function checkPracticeAnswer(Request $request, int $classId, int $lessonId): JsonResponse
    {
        $request->validate([
            'question_id' => 'required|exists:questions,id',
        ]);

        $class = CourseClass::findOrFail($classId);
        $lesson = Lesson::where('course_id', $class->course_id)->findOrFail($lessonId);

        $blockingLesson = $this->findIncompletePrerequisiteLesson($request->user()->id, $classId, $class->course_id, $lesson->id);
        if ($blockingLesson !== null) {
            return response()->json([
                'message' => __('student.lesson_locked_error', ['lesson' => $blockingLesson->title]),
            ], 403);
        }

        $question = Question::where('course_id', $class->course_id)
            ->findOrFail((int) $request->input('question_id'));

        if ($question->isEssay()) {
            $validated = $request->validate([
                'question_id' => 'required|exists:questions,id',
                'essay_answer' => 'required|string|min:1',
            ]);

            return response()->json([
                'question_id' => $question->id,
                'question_type' => Question::TYPE_ESSAY,
                'is_correct' => true,
                'correct_option' => null,
                'chosen_option' => null,
                'essay_answer' => $validated['essay_answer'],
                'explanation' => $question->explanation,
            ]);
        }

        $validated = $request->validate([
            'question_id' => 'required|exists:questions,id',
            'chosen_option' => 'required|in:A,B,C,D',
        ]);

        $isCorrect = ($question->correct_option === $validated['chosen_option']);

        return response()->json([
            'question_id' => $question->id,
            'question_type' => Question::TYPE_QUIZ,
            'is_correct' => $isCorrect,
            'correct_option' => $question->correct_option,
            'chosen_option' => $validated['chosen_option'],
            'essay_answer' => null,
            'explanation' => $question->explanation,
        ]);
    }

    /**
     * Step 3: Record a completed practice repetition (increment up to 10).
     * Completing 10 practice repetitions completes the lesson.
     */
    public function recordPracticeAttempt(Request $request, int $classId, int $lessonId): RedirectResponse
    {
        $user = $request->user();
        $class = CourseClass::findOrFail($classId);
        $lesson = Lesson::where('course_id', $class->course_id)->findOrFail($lessonId);

        $blockingLesson = $this->findIncompletePrerequisiteLesson($user->id, $classId, $class->course_id, $lesson->id);
        if ($blockingLesson !== null) {
            return redirect()->route('student.dashboard')->with(
                'error',
                __('student.lesson_locked_error', ['lesson' => $blockingLesson->title])
            );
        }

        $progress = StudentProgress::firstOrCreate(
            ['user_id' => $user->id, 'class_id' => $classId, 'lesson_id' => $lessonId]
        );

        if (! $progress->video_completed) {
            return back()->with('error', 'You must watch the lecture video before doing practice reviews.');
        }

        $targetCount = Setting::getPracticeTarget();
        $newCount = min($targetCount, $progress->practice_count + 1);
        $progress->practice_count = $newCount;

        if ($newCount >= $targetCount) {
            $progress->practice_completed = true;
            $progress->practice_completed_at = now();
            $progress->is_completed = true;
            $progress->completed_at = now();
        }

        $progress->save();

        $msg = $newCount >= $targetCount
            ? __('student.practice_completed_toast', ['target' => $targetCount])
            : __('student.practice_round_toast', ['count' => $newCount, 'target' => $targetCount]);

        return back()->with('success', $msg);
    }

    /**
     * Show Class Final Exam.
     * Allowed only after the student has completed ALL lessons in this class.
     */
    public function showClassExam(Request $request, int $classId): Response|RedirectResponse
    {
        $user = $request->user();
        $class = CourseClass::with(['course.lessons', 'students'])->findOrFail($classId);

        // Auto-enroll student into this class if not already enrolled
        if (! $user->enrolledClasses()->where('classes.id', $classId)->exists()) {
            $maxClasses = Setting::getMaxClassesPerStudent();
            $enrolledCount = $user->enrolledClasses()->wherePivot('status', '!=', 'dropped')->count();
            if ($maxClasses > 0 && $enrolledCount >= $maxClasses) {
                return redirect()->route('student.dashboard')->with('error', __('settings.error_student_max_classes', ['max' => $maxClasses]));
            }

            $user->enrolledClasses()->attach($classId, [
                'enrolled_at' => now(),
                'status' => 'enrolled',
            ]);
        }

        $allLessons = $class->course?->lessons ?? collect();
        $totalLessons = $allLessons->count();

        $completedLessonsCount = StudentProgress::where('user_id', $user->id)
            ->where('class_id', $classId)
            ->where('is_completed', true)
            ->count();

        // Enforce prerequisite: All lessons must be completed
        if ($totalLessons === 0 || $completedLessonsCount < $totalLessons) {
            return redirect()->route('student.dashboard')->with(
                'error',
                "You must complete all {$totalLessons} lessons before taking the Class Final Exam ({$completedLessonsCount}/{$totalLessons} completed)."
            );
        }

        // All questions for the course
        $questions = Question::where('course_id', $class->course_id)->orderBy('id')->get();
        $totalQuestions = $questions->count();

        // Retrieve existing exam attempt or initialize one if exam is timed
        $examDurationMinutes = $class->course?->exam_duration_minutes;
        $examAttempt = StudentExamAttempt::where('user_id', $user->id)
            ->where('class_id', $classId)
            ->where('attempt_type', 'exam')
            ->latest()
            ->first();

        // If timed exam and attempt hasn't started yet, initialize attempt to record start timestamp
        if (! $examAttempt && $examDurationMinutes && $examDurationMinutes > 0 && $totalQuestions > 0) {
            $examAttempt = StudentExamAttempt::create([
                'user_id' => $user->id,
                'class_id' => $classId,
                'course_id' => $class->course_id,
                'attempt_type' => 'exam',
                'total_questions' => $totalQuestions,
                'correct_count' => 0,
                'incorrect_count' => 0,
                'review_needed_count' => 0,
                'score' => 0,
                'answers_summary' => ['quiz' => [], 'essay' => []],
            ]);
        } elseif ($examAttempt && ! $examAttempt->course_id) {
            $examAttempt->update(['course_id' => $class->course_id]);
        }

        $normSummary = $examAttempt?->getNormalizedSummary() ?? ['quiz' => [], 'essay' => []];
        $answeredCount = $examAttempt ? $examAttempt->answered_count : 0;
        $isCompleted = ($totalQuestions > 0 && $answeredCount >= $totalQuestions);

        $remainingSeconds = null;
        $isTimeExpired = false;
        if ($examDurationMinutes && $examDurationMinutes > 0 && $examAttempt) {
            $elapsedSeconds = (int) $examAttempt->created_at->diffInSeconds(now());
            $totalSeconds = $examDurationMinutes * 60;
            $remainingSeconds = max(0, $totalSeconds - $elapsedSeconds);
            if ($remainingSeconds === 0 && ! $isCompleted) {
                $isTimeExpired = true;
            }
        }

        // Questions payload with answered states locked
        $questionsPayload = $questions->map(function ($q) use ($normSummary, $isCompleted) {
            $typeKey = $q->isEssay() ? 'essay' : 'quiz';
            $answerRecord = $normSummary[$typeKey][$q->id] ?? null;
            $hasAnswered = ($answerRecord !== null);

            $payload = [
                'id' => $q->id,
                'question_type' => $q->question_type ?? Question::TYPE_QUIZ,
                'question_text' => $q->question_text,
                'option_a' => $q->option_a,
                'option_b' => $q->option_b,
                'option_c' => $q->option_c,
                'option_d' => $q->option_d,
                'is_answered' => $hasAnswered,
                'chosen_option' => $answerRecord['chosen'] ?? null,
                'essay_answer' => $answerRecord['essay_answer'] ?? null,
            ];

            // If question has been submitted or exam is completed, include correct option & explanation
            if ($hasAnswered || $isCompleted) {
                $payload['is_correct'] = (bool) ($answerRecord['is_correct'] ?? false);
                $payload['correct_option'] = $q->correct_option;
                $payload['explanation'] = $q->explanation;
            }

            return $payload;
        });

        $studentPivot = $class->students->firstWhere('id', $user->id)?->pivot;

        return Inertia::render('Student/ClassExam', [
            'classItem' => [
                'id' => $class->id,
                'name' => $class->name,
                'course' => [
                    'id' => $class->course->id,
                    'title' => $class->course->title,
                    'category' => $class->course->category,
                    'exam_duration_minutes' => $examDurationMinutes,
                ],
            ],
            'questions' => $questionsPayload,
            'totalQuestions' => $totalQuestions,
            'answeredCount' => $answeredCount,
            'isCompleted' => $isCompleted,
            'examDurationMinutes' => $examDurationMinutes,
            'remainingSeconds' => $remainingSeconds,
            'isTimeExpired' => $isTimeExpired,
            'examAttempt' => $examAttempt ? [
                'id' => $examAttempt->id,
                'score' => $examAttempt->score,
                'correct_count' => $examAttempt->correct_count,
                'incorrect_count' => $examAttempt->incorrect_count,
                'total_questions' => $examAttempt->total_questions,
                'created_at' => $examAttempt->created_at?->toISOString(),
            ] : null,
            'finalGrade' => $studentPivot?->final_grade ?? $examAttempt?->score,
        ]);
    }

    /**
     * Submit an answer for a single question (Quiz or Essay) in the Class Final Exam.
     * Once submitted, the answer for this question is permanently locked and cannot be changed.
     */
    public function submitClassExamQuestion(Request $request, int $classId): JsonResponse
    {
        $user = $request->user();

        $request->validate([
            'question_id' => 'required|exists:questions,id',
        ]);

        $class = CourseClass::with('course.lessons')->findOrFail($classId);

        // Verify all lessons completed
        $totalLessons = $class->course?->lessons?->count() ?? 0;
        $completedLessonsCount = StudentProgress::where('user_id', $user->id)
            ->where('class_id', $classId)
            ->where('is_completed', true)
            ->count();

        if ($totalLessons === 0 || $completedLessonsCount < $totalLessons) {
            return response()->json([
                'error' => 'All lessons must be completed before submitting exam questions.',
            ], 422);
        }

        $question = Question::where('course_id', $class->course_id)->findOrFail((int) $request->input('question_id'));
        $totalQuestions = Question::where('course_id', $class->course_id)->count();

        if ($question->isEssay()) {
            $validated = $request->validate([
                'question_id' => 'required|exists:questions,id',
                'essay_answer' => 'required|string|min:1',
            ]);
        } else {
            $validated = $request->validate([
                'question_id' => 'required|exists:questions,id',
                'chosen_option' => 'required|in:A,B,C,D',
            ]);
        }

        // Check if exam duration has expired (with 30 seconds network buffer)
        $examDurationMinutes = $class->course?->exam_duration_minutes;
        if ($examDurationMinutes && $examDurationMinutes > 0) {
            $existingAttempt = StudentExamAttempt::where('user_id', $user->id)
                ->where('class_id', $classId)
                ->where('attempt_type', 'exam')
                ->latest()
                ->first();
            if ($existingAttempt) {
                $elapsedSeconds = (int) $existingAttempt->created_at->diffInSeconds(now());
                if ($elapsedSeconds > ($examDurationMinutes * 60 + 30)) {
                    return response()->json([
                        'error' => 'The exam time limit has expired. No further submissions are allowed.',
                        'time_expired' => true,
                    ], 403);
                }
            }
        }

        // Get or create active exam attempt
        $examAttempt = StudentExamAttempt::firstOrCreate(
            ['user_id' => $user->id, 'class_id' => $classId, 'attempt_type' => 'exam'],
            [
                'course_id' => $class->course_id,
                'total_questions' => $totalQuestions,
                'correct_count' => 0,
                'incorrect_count' => 0,
                'review_needed_count' => 0,
                'score' => 0,
                'answers_summary' => ['quiz' => [], 'essay' => []],
            ]
        );

        if (! $examAttempt->course_id) {
            $examAttempt->course_id = $class->course_id;
        }

        $summary = $examAttempt->getNormalizedSummary();

        // Check if already submitted (Permanent lock: cannot re-submit answer for a question)
        if ($question->isEssay()) {
            if (isset($summary['essay'][$question->id])) {
                return response()->json([
                    'error' => 'This question has already been submitted and locked.',
                    'question_id' => $question->id,
                    'chosen_option' => null,
                    'essay_answer' => $summary['essay'][$question->id]['essay_answer'] ?? null,
                    'is_correct' => $summary['essay'][$question->id]['is_correct'] ?? true,
                    'correct_option' => null,
                    'explanation' => $question->explanation,
                ], 400);
            }

            $isCorrect = true;
            $summary['essay'][$question->id] = [
                'question_type' => Question::TYPE_ESSAY,
                'essay_answer' => $validated['essay_answer'],
                'is_correct' => $isCorrect,
                'explanation' => $question->explanation,
            ];
        } else {
            if (isset($summary['quiz'][$question->id])) {
                return response()->json([
                    'error' => 'This question has already been submitted and locked.',
                    'question_id' => $question->id,
                    'chosen_option' => $summary['quiz'][$question->id]['chosen'] ?? null,
                    'essay_answer' => null,
                    'is_correct' => $summary['quiz'][$question->id]['is_correct'] ?? false,
                    'correct_option' => $question->correct_option,
                    'explanation' => $question->explanation,
                ], 400);
            }

            $isCorrect = ($question->correct_option === $validated['chosen_option']);
            $summary['quiz'][$question->id] = [
                'question_type' => Question::TYPE_QUIZ,
                'chosen' => $validated['chosen_option'],
                'correct' => $question->correct_option,
                'is_correct' => $isCorrect,
                'explanation' => $question->explanation,
            ];
        }

        $answeredCount = count($summary['quiz']) + count($summary['essay']);
        $correctCount = collect($summary['quiz'])->where('is_correct', true)->count()
            + collect($summary['essay'])->where('is_correct', true)->count();
        $incorrectCount = collect($summary['quiz'])->where('is_correct', false)->count()
            + collect($summary['essay'])->where('is_correct', false)->count();
        $score = $totalQuestions > 0 ? round(($correctCount / $totalQuestions) * 100, 1) : 0;
        $isExamCompleted = ($answeredCount >= $totalQuestions);

        $examAttempt->course_id = $class->course_id;
        $examAttempt->total_questions = $totalQuestions;
        $examAttempt->correct_count = $correctCount;
        $examAttempt->incorrect_count = $incorrectCount;
        $examAttempt->review_needed_count = $incorrectCount;
        $examAttempt->score = $score;
        $examAttempt->answers_summary = $summary;
        $examAttempt->save();

        // If all questions are answered, finalize graduation
        if ($isExamCompleted) {
            $user->enrolledClasses()->updateExistingPivot($classId, [
                'status' => 'completed',
                'completed_at' => now(),
                'final_grade' => $score,
            ]);
        }

        return response()->json([
            'question_id' => $question->id,
            'question_type' => $question->question_type ?? Question::TYPE_QUIZ,
            'chosen_option' => $validated['chosen_option'] ?? null,
            'essay_answer' => $validated['essay_answer'] ?? null,
            'is_correct' => $isCorrect,
            'correct_option' => $question->correct_option,
            'explanation' => $question->explanation,
            'answered_count' => $answeredCount,
            'total_questions' => $totalQuestions,
            'correct_count' => $correctCount,
            'incorrect_count' => $incorrectCount,
            'score' => $score,
            'is_exam_completed' => $isExamCompleted,
        ]);
    }

    /**
     * Submit multiple/all answers for the Class Final Exam at once.
     */
    public function submitClassExam(Request $request, int $classId): RedirectResponse
    {
        $user = $request->user();
        $class = CourseClass::with('course.lessons')->findOrFail($classId);

        // Verify all lessons completed
        $totalLessons = $class->course?->lessons?->count() ?? 0;
        $completedLessonsCount = StudentProgress::where('user_id', $user->id)
            ->where('class_id', $classId)
            ->where('is_completed', true)
            ->count();

        if ($totalLessons === 0 || $completedLessonsCount < $totalLessons) {
            return back()->with('error', 'You must complete all lessons before taking the final exam.');
        }

        // Check if exam duration has expired (with 30 seconds network buffer)
        $examDurationMinutes = $class->course?->exam_duration_minutes;
        if ($examDurationMinutes && $examDurationMinutes > 0) {
            $existingAttempt = StudentExamAttempt::where('user_id', $user->id)
                ->where('class_id', $classId)
                ->where('attempt_type', 'exam')
                ->latest()
                ->first();
            if ($existingAttempt) {
                $elapsedSeconds = (int) $existingAttempt->created_at->diffInSeconds(now());
                if ($elapsedSeconds > ($examDurationMinutes * 60 + 30)) {
                    return back()->with('error', 'The exam time limit has expired. No further submissions are allowed.');
                }
            }
        }

        $submittedAnswers = $request->input('answers', []); // [question_id => chosen_option or essay_answer]
        $questions = Question::where('course_id', $class->course_id)->get();
        $totalQuestions = $questions->count();

        $examAttempt = StudentExamAttempt::firstOrCreate(
            ['user_id' => $user->id, 'class_id' => $classId, 'attempt_type' => 'exam'],
            [
                'course_id' => $class->course_id,
                'total_questions' => $totalQuestions,
                'correct_count' => 0,
                'incorrect_count' => 0,
                'review_needed_count' => 0,
                'score' => 0,
                'answers_summary' => ['quiz' => [], 'essay' => []],
            ]
        );

        if (! $examAttempt->course_id) {
            $examAttempt->course_id = $class->course_id;
        }

        $summary = $examAttempt->getNormalizedSummary();

        foreach ($questions as $q) {
            if ($q->isEssay()) {
                if (! isset($summary['essay'][$q->id]) && isset($submittedAnswers[$q->id])) {
                    $essayText = is_string($submittedAnswers[$q->id])
                        ? $submittedAnswers[$q->id]
                        : ($submittedAnswers[$q->id]['essay_answer'] ?? '');

                    $summary['essay'][$q->id] = [
                        'question_type' => Question::TYPE_ESSAY,
                        'essay_answer' => $essayText,
                        'is_correct' => true,
                        'explanation' => $q->explanation,
                    ];
                }
            } else {
                if (! isset($summary['quiz'][$q->id]) && isset($submittedAnswers[$q->id])) {
                    $chosen = is_string($submittedAnswers[$q->id])
                        ? $submittedAnswers[$q->id]
                        : ($submittedAnswers[$q->id]['chosen'] ?? null);

                    if ($chosen) {
                        $isCorrect = ($chosen === $q->correct_option);
                        $summary['quiz'][$q->id] = [
                            'question_type' => Question::TYPE_QUIZ,
                            'chosen' => $chosen,
                            'correct' => $q->correct_option,
                            'is_correct' => $isCorrect,
                            'explanation' => $q->explanation,
                        ];
                    }
                }
            }
        }

        $answeredCount = count($summary['quiz']) + count($summary['essay']);
        $correctCount = collect($summary['quiz'])->where('is_correct', true)->count()
            + collect($summary['essay'])->where('is_correct', true)->count();
        $incorrectCount = collect($summary['quiz'])->where('is_correct', false)->count()
            + collect($summary['essay'])->where('is_correct', false)->count();
        $score = $totalQuestions > 0 ? round(($correctCount / $totalQuestions) * 100, 1) : 0;
        $isExamCompleted = ($answeredCount >= $totalQuestions);

        $examAttempt->course_id = $class->course_id;
        $examAttempt->total_questions = $totalQuestions;
        $examAttempt->correct_count = $correctCount;
        $examAttempt->incorrect_count = $incorrectCount;
        $examAttempt->review_needed_count = $incorrectCount;
        $examAttempt->score = $score;
        $examAttempt->answers_summary = $summary;
        $examAttempt->save();

        if ($isExamCompleted) {
            $user->enrolledClasses()->updateExistingPivot($classId, [
                'status' => 'completed',
                'completed_at' => now(),
                'final_grade' => $score,
            ]);
        }

        return back()->with('success', "Exam submission saved. Answered: {$answeredCount}/{$totalQuestions}. Score: {$score}%.");
    }

    /**
     * Display student graduation certificate for a completed class.
     */
    public function showCertificate(Request $request, int $classId): Response|RedirectResponse
    {
        $user = $request->user();
        $class = CourseClass::with(['course.lessons', 'user', 'students'])->findOrFail($classId);

        // Allow teachers and administrators to inspect a student's certificate via student_id query parameter
        $targetUser = $user;
        if (in_array($user->role, ['admin', 'teacher']) && $request->has('student_id')) {
            $targetUser = User::findOrFail($request->integer('student_id'));
        }

        // Check graduation eligibility
        $studentPivot = $class->students->firstWhere('id', $targetUser->id)?->pivot;
        $examAttempt = StudentExamAttempt::where('user_id', $targetUser->id)
            ->where('class_id', $classId)
            ->where('attempt_type', 'exam')
            ->latest()
            ->first();

        $isGraduated = ($studentPivot?->status === 'completed' || ($examAttempt && $examAttempt->total_questions > 0 && $examAttempt->answered_count >= $examAttempt->total_questions));

        if (! $isGraduated) {
            return redirect()->route('student.dashboard')->with('error', __('student.certificate_not_eligible'));
        }

        $finalGrade = (float) ($studentPivot?->final_grade ?? $examAttempt?->score ?? 100);

        // Completion date
        $completedAt = $studentPivot?->completed_at
            ? Carbon::parse($studentPivot->completed_at)
            : ($examAttempt?->updated_at ?? now());

        // Deterministic certificate identification code
        $hash = strtoupper(substr(hash('sha256', "VKN_{$targetUser->id}_{$class->id}_{$completedAt->timestamp}"), 0, 6));
        $certificateCode = sprintf('VKN-%s-%03d-%04d-%s', $completedAt->format('Y'), $class->id, $targetUser->id, $hash);

        // Classification
        $classification = match (true) {
            $finalGrade >= 90 => 'distinction',
            $finalGrade >= 80 => 'merit',
            $finalGrade >= 65 => 'credit',
            $finalGrade >= 50 => 'pass',
            default => 'completed',
        };

        return Inertia::render('Student/Certificate', [
            'classItem' => [
                'id' => $class->id,
                'name' => $class->name,
                'course' => [
                    'id' => $class->course?->id,
                    'title' => $class->course?->title ?? '',
                    'category' => $class->course?->category ?? '',
                    'duration_months' => $class->course?->duration_months ?? 3,
                    'total_lessons' => $class->course?->lessons?->count() ?? 0,
                ],
                'instructor' => $class->user ? [
                    'id' => $class->user->id,
                    'name' => $class->user->name,
                ] : null,
            ],
            'student' => [
                'id' => $targetUser->id,
                'name' => $targetUser->name,
                'username' => $targetUser->username,
                'student_code' => sprintf('VK-%04d', $targetUser->id),
            ],
            'certificate' => [
                'certificate_code' => $certificateCode,
                'final_grade' => $finalGrade,
                'classification' => $classification,
                'completed_at_iso' => $completedAt->toIso8601String(),
                'completed_at_formatted' => $completedAt->format('d/m/Y'),
                'completed_at_en' => $completedAt->format('F d, Y'),
                'completed_at_vi' => sprintf('%02d/%02d/%d', $completedAt->day, $completedAt->month, $completedAt->year),
            ],
        ]);
    }

    /**
     * Build ordered lesson progress payloads with sequential lock status.
     *
     * @param  Collection<int, Lesson>  $lessons
     * @param  Collection<int, StudentProgress>  $progressRecords
     * @return array{lessons: Collection<int, array<string, mixed>>, completed_count: int}
     */
    private function buildLessonsWithSequentialLock(Collection $lessons, Collection $progressRecords): array
    {
        $completedLessonsCount = 0;
        $previousCompleted = true;

        $lessonsData = $lessons->values()->map(function (Lesson $lesson) use ($progressRecords, &$completedLessonsCount, &$previousCompleted): array {
            $progress = $progressRecords->get($lesson->id);
            $isCompleted = (bool) ($progress?->is_completed ?? false);
            $isLocked = ! $previousCompleted;

            if ($isCompleted) {
                $completedLessonsCount++;
            }

            $previousCompleted = $previousCompleted && $isCompleted;

            return [
                'id' => $lesson->id,
                'title' => $lesson->title,
                'order' => $lesson->order,
                'reading_completed' => (bool) ($progress?->reading_completed ?? false),
                'video_completed' => (bool) ($progress?->video_completed ?? false),
                'practice_count' => (int) ($progress?->practice_count ?? 0),
                'practice_completed' => (bool) ($progress?->practice_completed ?? false),
                'is_completed' => $isCompleted,
                'is_locked' => $isLocked,
            ];
        });

        return [
            'lessons' => $lessonsData,
            'completed_count' => $completedLessonsCount,
        ];
    }

    /**
     * Find the first incomplete prerequisite lesson strictly before the target lesson.
     */
    private function findIncompletePrerequisiteLesson(int $userId, int $classId, int $courseId, int $targetLessonId): ?Lesson
    {
        $orderedLessons = Lesson::where('course_id', $courseId)
            ->orderBy('order', 'asc')
            ->orderBy('id', 'asc')
            ->get(['id', 'title', 'order']);

        $precedingLessons = $orderedLessons->takeWhile(fn (Lesson $lesson): bool => $lesson->id !== $targetLessonId);
        if ($precedingLessons->isEmpty()) {
            return null;
        }

        $completedLessonIds = StudentProgress::where('user_id', $userId)
            ->where('class_id', $classId)
            ->whereIn('lesson_id', $precedingLessons->pluck('id')->all())
            ->where('is_completed', true)
            ->pluck('lesson_id')
            ->all();

        foreach ($precedingLessons as $precedingLesson) {
            if (! in_array($precedingLesson->id, $completedLessonIds, true)) {
                return $precedingLesson;
            }
        }

        return null;
    }
}
