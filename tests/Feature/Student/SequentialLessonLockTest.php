<?php

namespace Tests\Feature\Student;

use App\Models\Course;
use App\Models\CourseClass;
use App\Models\Lesson;
use App\Models\Question;
use App\Models\StudentProgress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class SequentialLessonLockTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private Course $course;

    private CourseClass $class;

    private Lesson $lessonOne;

    private Lesson $lessonTwo;

    private Lesson $lessonThree;

    protected function setUp(): void
    {
        parent::setUp();

        $teacher = User::factory()->create(['role' => 'teacher']);
        $this->student = User::factory()->create(['role' => 'student', 'status' => 'active']);

        $this->course = Course::create([
            'title' => 'Sequential Dhamma Path',
            'slug' => 'sequential-dhamma-path',
            'category' => 'dhamma',
            'user_id' => $teacher->id,
        ]);

        $this->class = CourseClass::create([
            'course_id' => $this->course->id,
            'user_id' => $teacher->id,
            'name' => 'Dhamma Cohort 01',
        ]);

        $this->class->students()->attach($this->student->id, [
            'status' => 'enrolled',
            'enrolled_at' => now(),
        ]);

        // Create out of order (2, 1, 3) to verify ordering by `order`
        $this->lessonTwo = Lesson::create([
            'course_id' => $this->course->id,
            'title' => 'Lesson 2: Concentration',
            'slug' => 'lesson-2-concentration',
            'order' => 2,
        ]);

        $this->lessonOne = Lesson::create([
            'course_id' => $this->course->id,
            'title' => 'Lesson 1: Morality',
            'slug' => 'lesson-1-morality',
            'order' => 1,
        ]);

        $this->lessonThree = Lesson::create([
            'course_id' => $this->course->id,
            'title' => 'Lesson 3: Wisdom',
            'slug' => 'lesson-3-wisdom',
            'order' => 3,
        ]);
    }

    public function test_class_detail_locks_lessons_sequentially_and_dashboard_omits_lesson_list(): void
    {
        $this->actingAs($this->student);

        // Initially only Lesson 1 is unlocked; dashboard omits the lesson list and shows 0/3 progress
        $this->get(route('student.dashboard'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Student/Dashboard')
                ->where('enrolledClasses.0.completed_lessons', 0)
                ->where('enrolledClasses.0.total_lessons', 3)
                ->missing('enrolledClasses.0.lessons')
            );

        $this->get(route('student.classes.show', $this->class->id))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Student/Classes/Show')
                ->where('classItem.lessons.0.id', $this->lessonOne->id)
                ->where('classItem.lessons.0.is_locked', false)
                ->where('classItem.lessons.1.id', $this->lessonTwo->id)
                ->where('classItem.lessons.1.is_locked', true)
                ->where('classItem.lessons.2.id', $this->lessonThree->id)
                ->where('classItem.lessons.2.is_locked', true)
            );

        // Complete Lesson 1 -> Lesson 2 unlocks, Lesson 3 stays locked; dashboard shows 1/3 progress
        StudentProgress::create([
            'user_id' => $this->student->id,
            'class_id' => $this->class->id,
            'lesson_id' => $this->lessonOne->id,
            'reading_completed' => true,
            'video_completed' => true,
            'practice_completed' => true,
            'is_completed' => true,
        ]);

        $this->get(route('student.dashboard'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Student/Dashboard')
                ->where('enrolledClasses.0.completed_lessons', 1)
                ->where('enrolledClasses.0.total_lessons', 3)
                ->missing('enrolledClasses.0.lessons')
            );

        $this->get(route('student.classes.show', $this->class->id))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Student/Classes/Show')
                ->where('classItem.lessons.0.is_locked', false)
                ->where('classItem.lessons.1.is_locked', false)
                ->where('classItem.lessons.2.is_locked', true)
            );

        // Complete Lesson 2 -> all three lessons are unlocked; dashboard shows 2/3 progress
        StudentProgress::create([
            'user_id' => $this->student->id,
            'class_id' => $this->class->id,
            'lesson_id' => $this->lessonTwo->id,
            'reading_completed' => true,
            'video_completed' => true,
            'practice_completed' => true,
            'is_completed' => true,
        ]);

        $this->get(route('student.dashboard'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Student/Dashboard')
                ->where('enrolledClasses.0.completed_lessons', 2)
                ->where('enrolledClasses.0.total_lessons', 3)
                ->missing('enrolledClasses.0.lessons')
            );

        $this->get(route('student.classes.show', $this->class->id))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Student/Classes/Show')
                ->where('classItem.lessons.0.is_locked', false)
                ->where('classItem.lessons.1.is_locked', false)
                ->where('classItem.lessons.2.is_locked', false)
            );
    }

    public function test_student_cannot_bypass_lock_via_direct_lesson_or_step_endpoints(): void
    {
        $question = Question::create([
            'course_id' => $this->course->id,
            'lesson_id' => $this->lessonTwo->id,
            'question_text' => 'What is the second training?',
            'option_a' => 'Morality',
            'option_b' => 'Concentration',
            'option_c' => 'Wisdom',
            'option_d' => 'Generosity',
            'correct_option' => 'B',
            'type' => 'both',
        ]);

        $this->actingAs($this->student);

        $this->get(route('student.lesson', [$this->class->id, $this->lessonTwo->id]))
            ->assertRedirect(route('student.dashboard'))
            ->assertSessionHas('error');

        $this->post(route('student.reading.complete', [$this->class->id, $this->lessonTwo->id]))
            ->assertRedirect(route('student.dashboard'))
            ->assertSessionHas('error');

        $this->post(route('student.video.complete', [$this->class->id, $this->lessonTwo->id]))
            ->assertRedirect(route('student.dashboard'))
            ->assertSessionHas('error');

        $this->post(route('student.practice.record', [$this->class->id, $this->lessonTwo->id]))
            ->assertRedirect(route('student.dashboard'))
            ->assertSessionHas('error');

        $this->postJson(route('student.practice.check', [$this->class->id, $this->lessonTwo->id]), [
            'question_id' => $question->id,
            'chosen_option' => 'B',
        ])->assertStatus(403);

        $this->assertDatabaseMissing('student_progress', [
            'user_id' => $this->student->id,
            'class_id' => $this->class->id,
            'lesson_id' => $this->lessonTwo->id,
        ]);
    }

    public function test_completing_lesson_unlocks_next_lesson_and_keeps_remaining_locked(): void
    {
        StudentProgress::create([
            'user_id' => $this->student->id,
            'class_id' => $this->class->id,
            'lesson_id' => $this->lessonOne->id,
            'reading_completed' => true,
            'video_completed' => true,
            'practice_completed' => true,
            'is_completed' => true,
        ]);

        $this->actingAs($this->student);

        $this->get(route('student.lesson', [$this->class->id, $this->lessonTwo->id]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Student/LessonPlayer')
                ->where('lesson.id', $this->lessonTwo->id)
            );

        $this->get(route('student.lesson', [$this->class->id, $this->lessonThree->id]))
            ->assertRedirect(route('student.dashboard'))
            ->assertSessionHas('error');
    }

    public function test_sequential_lesson_lock_is_scoped_per_class(): void
    {
        $secondClass = CourseClass::create([
            'course_id' => $this->course->id,
            'user_id' => $this->class->user_id,
            'name' => 'Dhamma Cohort 02',
        ]);

        $secondClass->students()->attach($this->student->id, [
            'status' => 'enrolled',
            'enrolled_at' => now(),
        ]);

        // Complete Lesson 1 in Class A only
        StudentProgress::create([
            'user_id' => $this->student->id,
            'class_id' => $this->class->id,
            'lesson_id' => $this->lessonOne->id,
            'reading_completed' => true,
            'video_completed' => true,
            'practice_completed' => true,
            'is_completed' => true,
        ]);

        $this->actingAs($this->student);

        $this->get(route('student.lesson', [$this->class->id, $this->lessonTwo->id]))
            ->assertOk();

        $this->get(route('student.lesson', [$secondClass->id, $this->lessonTwo->id]))
            ->assertRedirect(route('student.dashboard'))
            ->assertSessionHas('error');
    }
}
