<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCourseCatalogRequest;
use App\Http\Requests\Admin\UpdateCourseCatalogRequest;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\MaterialFeedback;
use App\Services\CourseImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaterialController extends Controller
{
    public function __construct(
        private readonly CourseImportService $courseImportService,
    ) {}

    /**
     * Display list of courses, lessons, and reading materials.
     */
    public function index(Request $request): Response
    {
        $selectedCourseId = $request->query('course_id');

        $courses = Course::with(['parent', 'user'])
            ->withCount('lessons')
            ->orderBy('order')
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'title' => $c->title,
                'slug' => $c->slug,
                'description' => $c->description,
                'parent_id' => $c->parent_id,
                'parent' => $c->parent ? [
                    'id' => $c->parent->id,
                    'title' => $c->parent->title,
                ] : null,
                'user' => $c->user ? [
                    'id' => $c->user->id,
                    'name' => $c->user->name,
                    'username' => $c->user->username,
                ] : null,
                'lessons_count' => $c->lessons_count,
                'order' => $c->order,
                'exam_duration_minutes' => $c->exam_duration_minutes,
                'tags' => $c->tags ?? [],
            ]);

        $availableTags = [];
        $seenCustomTags = [];
        foreach ($courses as $courseData) {
            foreach ($courseData['tags'] as $tag) {
                $lower = mb_strtolower($tag, 'UTF-8');
                if (in_array($lower, Course::PRESET_TAGS, true) || isset($seenCustomTags[$lower])) {
                    continue;
                }
                $seenCustomTags[$lower] = true;
                $availableTags[] = $tag;
            }
        }
        natcasesort($availableTags);
        $availableTags = array_values($availableTags);

        $activeCourse = $selectedCourseId ? Course::with(['parent', 'user'])->find($selectedCourseId) : Course::with(['parent', 'user'])->orderBy('order')->first();

        $lessons = [];
        if ($activeCourse) {
            $lessons = Lesson::where('course_id', $activeCourse->id)
                ->withCount(['feedbacks', 'questions'])
                ->orderBy('order')
                ->get()
                ->map(function ($l) {
                    $docUrls = $l->document_urls ?: (! empty($l->reading_file_url) ? [['title' => 'Tài liệu / Document', 'url' => $l->reading_file_url]] : []);
                    $vidUrls = $l->video_urls ?: (! empty($l->video_url) ? [['title' => 'Video bài giảng / Lecture Video', 'url' => $l->video_url]] : []);

                    return [
                        'id' => $l->id,
                        'course_id' => $l->course_id,
                        'title' => $l->title,
                        'slug' => $l->slug,
                        'order' => $l->order,
                        'summary' => $l->summary,
                        'reading_content' => $l->reading_content,
                        'reading_file_url' => $l->reading_file_url,
                        'document_urls' => $docUrls,
                        'video_url' => $l->video_url,
                        'video_urls' => $vidUrls,
                        'feedbacks_count' => $l->feedbacks_count,
                        'questions_count' => $l->questions_count,
                        'updated_at' => $l->updated_at->format('Y-m-d H:i'),
                    ];
                });
        }

        // Feedbacks list across all materials
        $feedbacks = MaterialFeedback::with(['lesson.course', 'user'])
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get()
            ->map(fn ($fb) => [
                'id' => $fb->id,
                'content' => $fb->content,
                'image_urls' => $fb->image_urls,
                'status' => $fb->status,
                'admin_notes' => $fb->admin_notes,
                'created_at' => $fb->created_at->format('Y-m-d H:i'),
                'user' => [
                    'id' => $fb->user->id,
                    'name' => $fb->user->name,
                    'username' => $fb->user->username,
                ],
                'lesson' => [
                    'id' => $fb->lesson->id,
                    'title' => $fb->lesson->title,
                    'course_title' => $fb->lesson->course->title,
                ],
            ]);

        return Inertia::render('Admin/Materials/Index', [
            'courses' => $courses,
            'activeCourse' => $activeCourse,
            'availableTags' => $availableTags,
            'lessons' => $lessons,
            'feedbacks' => $feedbacks,
        ]);
    }

    /**
     * Store newly created lesson/material.
     */
    public function store(Request $request): RedirectResponse
    {
        // Filter out empty rows from arrays before validation
        $rawDocUrls = $request->input('document_urls');
        if (is_array($rawDocUrls)) {
            $filteredDocs = array_values(array_filter($rawDocUrls, fn ($d) => is_array($d) && ! empty(trim($d['url'] ?? ''))));
            $request->merge(['document_urls' => $filteredDocs]);
        }

        $rawVideoUrls = $request->input('video_urls');
        if (is_array($rawVideoUrls)) {
            $filteredVideos = array_values(array_filter($rawVideoUrls, fn ($v) => is_array($v) && ! empty(trim($v['url'] ?? ''))));
            $request->merge(['video_urls' => $filteredVideos]);
        }

        $validated = $request->validate([
            'course_id' => 'required|exists:courses,id',
            'title' => 'required|string|max:255',
            'summary' => 'nullable|string',
            'reading_content' => 'required|string',
            'reading_file_url' => 'nullable|url',
            'document_urls' => 'nullable|array',
            'document_urls.*.title' => 'nullable|string|max:255',
            'document_urls.*.url' => 'required|url',
            'video_url' => 'nullable|url',
            'video_urls' => 'nullable|array',
            'video_urls.*.title' => 'nullable|string|max:255',
            'video_urls.*.url' => 'required|url',
            'order' => 'nullable|integer|min:1',
        ]);

        if (trim(strip_tags($validated['reading_content'])) === '') {
            return back()->withErrors(['reading_content' => 'The reading content field cannot be empty.']);
        }

        $validated['slug'] = Str::slug($validated['title']).'-'.rand(100, 999);
        $validated['order'] = $validated['order'] ?? (Lesson::where('course_id', $validated['course_id'])->max('order') + 1);

        // Maintain fallback for single URL columns
        if (! empty($validated['document_urls'])) {
            $validated['reading_file_url'] = $validated['document_urls'][0]['url'] ?? null;
        }
        if (! empty($validated['video_urls'])) {
            $validated['video_url'] = $validated['video_urls'][0]['url'] ?? null;
        }

        Lesson::create($validated);

        return back()->with('success', 'Study material and lecture video created successfully.');
    }

    /**
     * Update existing lesson/material.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $lesson = Lesson::findOrFail($id);

        // Filter out empty rows from arrays before validation
        $rawDocUrls = $request->input('document_urls');
        if (is_array($rawDocUrls)) {
            $filteredDocs = array_values(array_filter($rawDocUrls, fn ($d) => is_array($d) && ! empty(trim($d['url'] ?? ''))));
            $request->merge(['document_urls' => $filteredDocs]);
        }

        $rawVideoUrls = $request->input('video_urls');
        if (is_array($rawVideoUrls)) {
            $filteredVideos = array_values(array_filter($rawVideoUrls, fn ($v) => is_array($v) && ! empty(trim($v['url'] ?? ''))));
            $request->merge(['video_urls' => $filteredVideos]);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'summary' => 'nullable|string',
            'reading_content' => 'required|string',
            'reading_file_url' => 'nullable|url',
            'document_urls' => 'nullable|array',
            'document_urls.*.title' => 'nullable|string|max:255',
            'document_urls.*.url' => 'required|url',
            'video_url' => 'nullable|url',
            'video_urls' => 'nullable|array',
            'video_urls.*.title' => 'nullable|string|max:255',
            'video_urls.*.url' => 'required|url',
            'order' => 'required|integer|min:1',
        ]);

        if (trim(strip_tags($validated['reading_content'])) === '') {
            return back()->withErrors(['reading_content' => 'The reading content field cannot be empty.']);
        }

        // Maintain fallback for single URL columns
        if (isset($validated['document_urls'])) {
            $validated['reading_file_url'] = ! empty($validated['document_urls']) ? ($validated['document_urls'][0]['url'] ?? null) : null;
        }
        if (isset($validated['video_urls'])) {
            $validated['video_url'] = ! empty($validated['video_urls']) ? ($validated['video_urls'][0]['url'] ?? null) : null;
        }

        $lesson->update($validated);

        return back()->with('success', 'Study material updated successfully.');
    }

    /**
     * Delete existing lesson/material.
     */
    public function destroy(int $id): RedirectResponse
    {
        $lesson = Lesson::findOrFail($id);
        $lesson->delete();

        return back()->with('success', 'Lesson deleted successfully.');
    }

    /**
     * Update feedback status from learner.
     */
    public function updateFeedback(Request $request, int $id): RedirectResponse
    {
        $feedback = MaterialFeedback::findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:pending,reviewed,resolved',
            'admin_notes' => 'nullable|string',
        ]);

        $feedback->update($validated);

        return back()->with('success', 'Material feedback status updated.');
    }

    /**
     * Store newly created course catalog.
     */
    public function storeCatalog(StoreCourseCatalogRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if (isset($validated['description']) && trim(strip_tags($validated['description'])) === '') {
            $validated['description'] = null;
        }

        $validated['tags'] = Course::normalizeTags($validated['tags'] ?? []);

        $slug = ! empty($validated['slug']) ? Str::slug($validated['slug']) : Str::slug($validated['title']);
        $originalSlug = $slug;
        $counter = 1;
        while (Course::where('slug', $slug)->exists()) {
            $slug = $originalSlug.'-'.$counter;
            $counter++;
        }
        $validated['slug'] = $slug;

        $validated['order'] = (Course::max('order') ?? 0) + 1;
        $validated['user_id'] = $request->user()?->id;

        $catalog = Course::create($validated);

        return redirect()->route('admin.materials.index', ['course_id' => $catalog->id])
            ->with('success', 'Courses Catalog created successfully.');
    }

    /**
     * Update existing course catalog.
     */
    public function updateCatalog(UpdateCourseCatalogRequest $request, int $id): RedirectResponse
    {
        $course = Course::findOrFail($id);

        $validated = $request->validated();

        if (isset($validated['description']) && trim(strip_tags($validated['description'])) === '') {
            $validated['description'] = null;
        }

        if ($request->exists('tags')) {
            $validated['tags'] = Course::normalizeTags($validated['tags'] ?? []);
        } else {
            unset($validated['tags']);
        }

        if (! empty($validated['parent_id']) && (int) $validated['parent_id'] === $id) {
            return back()->withErrors(['parent_id' => 'A course catalog cannot be its own parent.']);
        }

        if (! empty($validated['parent_id'])) {
            $descendants = $course->allDescendantIds();
            if (in_array((int) $validated['parent_id'], $descendants, true)) {
                return back()->withErrors(['parent_id' => 'Cannot set a descendant catalog as the parent.']);
            }
        }

        $course->update($validated);

        return back()->with('success', 'Courses Catalog updated successfully.');
    }

    /**
     * Delete course catalog.
     */
    public function destroyCatalog(int $id): RedirectResponse
    {
        $course = Course::findOrFail($id);

        if ($course->lessons()->exists()) {
            return back()->with('error', 'Cannot delete this catalog because it contains study materials / lessons.');
        }

        if ($course->classes()->exists()) {
            return back()->with('error', 'Cannot delete this catalog because it is linked to existing classes.');
        }

        if ($course->questions()->exists()) {
            return back()->with('error', 'Cannot delete this catalog because it contains question bank items.');
        }

        Course::where('parent_id', $id)->update(['parent_id' => null]);

        $course->delete();

        return redirect()->route('admin.materials.index')->with('success', 'Courses Catalog deleted successfully.');
    }

    /**
     * Download sample Excel template for course & lessons import.
     */
    public function downloadTemplate(): StreamedResponse
    {
        $spreadsheet = $this->courseImportService->generateTemplate();

        $response = new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        });

        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', 'attachment;filename="course_lessons_import_template.xlsx"');
        $response->headers->set('Cache-Control', 'max-age=0');

        return $response;
    }

    /**
     * Preview an uploaded course/lessons spreadsheet and return extracted columns and rows.
     */
    public function previewImport(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:20480',
        ]);

        $file = $request->file('file');
        $previewData = $this->courseImportService->preview($file);

        if (! $previewData['success']) {
            return response()->json([
                'success' => false,
                'message' => $previewData['error'] ?? 'Failed to preview the uploaded file.',
            ], 422);
        }

        return response()->json($previewData);
    }

    /**
     * Import courses & lessons using configured field mappings.
     */
    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:20480',
            'course_mode' => 'required|in:existing,new',
            'course_id' => 'nullable|required_if:course_mode,existing|exists:courses,id',
            'new_course_title' => 'nullable|required_if:course_mode,new|string|max:255',
            'new_course_category' => 'nullable|string|in:dhamma,vinaya,abhidhamma,pali,general',
            'new_course_description' => 'nullable|string',
            'mappings' => 'required|array',
        ]);

        $courseId = null;

        if ($validated['course_mode'] === 'new') {
            $title = trim($validated['new_course_title']);
            $order = (int) (Course::max('order') ?? 0) + 1;

            $course = Course::create([
                'title' => $title,
                'slug' => Str::slug($title).'-'.rand(100, 999),
                'category' => $validated['new_course_category'] ?? 'dhamma',
                'description' => $validated['new_course_description'] ?? null,
                'user_id' => auth()->id(),
                'order' => $order,
            ]);

            $courseId = $course->id;
        } else {
            $courseId = (int) $validated['course_id'];
        }

        $result = $this->courseImportService->import(
            $request->file('file'),
            $courseId,
            $validated['mappings']
        );

        if (! $result['success']) {
            return back()->with('error', ! empty($result['errors']) ? implode(', ', $result['errors']) : 'Import failed.');
        }

        $message = "Successfully imported {$result['imported_count']} lesson(s).";
        if ($result['skipped_count'] > 0) {
            $message .= " ({$result['skipped_count']} row(s) skipped).";
        }

        return redirect()->route('admin.materials.index', ['course_id' => $courseId])
            ->with('success', $message);
    }
}
