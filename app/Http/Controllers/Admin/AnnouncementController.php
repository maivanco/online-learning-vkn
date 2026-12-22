<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAnnouncementRequest;
use App\Http\Requests\Admin\UpdateAnnouncementRequest;
use App\Jobs\SendAnnouncementNotificationsJob;
use App\Models\Announcement;
use App\Models\CourseClass;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends Controller
{
    /**
     * Display a paginated list of announcements with filters and stats.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $search = trim((string) $request->string('search'));
        $status = (string) $request->string('status', 'all');
        $classFilter = (string) $request->string('class_id', 'all');

        $query = Announcement::query()
            ->with([
                'author:id,name,username,role',
                'courseClass:id,name',
            ]);

        if ($search !== '') {
            $query->where(function ($subQuery) use ($search): void {
                $subQuery
                    ->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%");
            });
        }

        if (in_array($status, [Announcement::STATUS_DRAFT, Announcement::STATUS_PUBLISHED], true)) {
            $query->where('status', $status);
        }

        if ($classFilter === 'global') {
            $query->whereNull('class_id');
        } elseif (ctype_digit($classFilter)) {
            $query->where('class_id', (int) $classFilter);
        }

        $announcements = $query
            ->orderByDesc('is_pinned')
            ->orderByRaw('COALESCE(published_at, created_at) DESC')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Announcement $announcement): array => $this->mapAnnouncement($announcement, $user));

        $stats = [
            'total' => Announcement::query()->count(),
            'published' => Announcement::query()->where('status', Announcement::STATUS_PUBLISHED)->count(),
            'draft' => Announcement::query()->where('status', Announcement::STATUS_DRAFT)->count(),
            'pinned' => Announcement::query()->where('is_pinned', true)->count(),
        ];

        return Inertia::render('Admin/Announcements/Index', [
            'announcements' => $announcements,
            'stats' => $stats,
            'classes' => $this->getClassOptions(),
            'filters' => [
                'search' => $search,
                'status' => $status,
                'class_id' => $classFilter,
            ],
        ]);
    }

    /**
     * Show the announcement creation form.
     */
    public function create(): Response
    {
        return Inertia::render('Admin/Announcements/Create', [
            'announcement' => null,
            'classes' => $this->getClassOptions(),
        ]);
    }

    /**
     * Store a newly created announcement.
     */
    public function store(StoreAnnouncementRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $isPublished = $validated['status'] === Announcement::STATUS_PUBLISHED;

        $announcement = DB::transaction(function () use ($request, $validated, $isPublished): Announcement {
            $announcement = Announcement::query()->create([
                'user_id' => $request->user()->id,
                'class_id' => $validated['class_id'] ?? null,
                'title' => $validated['title'],
                'slug' => Announcement::generateUniqueSlug($validated['title']),
                'content' => $validated['content'],
                'status' => $validated['status'],
                'is_pinned' => (bool) ($validated['is_pinned'] ?? false),
                'published_at' => $isPublished ? now() : null,
            ]);

            if ($isPublished) {
                $this->dispatchNotificationsIfNeeded($announcement);
            }

            return $announcement;
        });

        $message = $announcement->isPublished()
            ? __('announcements.created_and_published')
            : __('announcements.created_as_draft');

        return redirect()
            ->route('admin.announcements.index')
            ->with('success', $message);
    }

    /**
     * Show the form for editing an existing announcement.
     */
    public function edit(Request $request, Announcement $announcement): Response
    {
        $this->authorize('update', $announcement);

        $announcement->load([
            'author:id,name,username,role',
            'courseClass:id,name',
        ]);

        return Inertia::render('Admin/Announcements/Create', [
            'announcement' => $this->mapAnnouncement($announcement, $request->user()),
            'classes' => $this->getClassOptions(),
        ]);
    }

    /**
     * Update an existing announcement.
     */
    public function update(UpdateAnnouncementRequest $request, Announcement $announcement): RedirectResponse
    {
        $this->authorize('update', $announcement);

        $validated = $request->validated();
        $isPublished = $validated['status'] === Announcement::STATUS_PUBLISHED;

        DB::transaction(function () use ($announcement, $validated, $isPublished): void {
            $attributes = [
                'class_id' => $validated['class_id'] ?? null,
                'title' => $validated['title'],
                'content' => $validated['content'],
                'status' => $validated['status'],
                'is_pinned' => (bool) ($validated['is_pinned'] ?? false),
                'published_at' => $isPublished ? ($announcement->published_at ?? now()) : null,
            ];

            if ($announcement->title !== $validated['title']) {
                $attributes['slug'] = Announcement::generateUniqueSlug($validated['title'], $announcement->id);
            }

            $announcement->update($attributes);

            if ($announcement->isPublished()) {
                $this->dispatchNotificationsIfNeeded($announcement);
            }
        });

        return redirect()
            ->route('admin.announcements.index')
            ->with('success', __('announcements.updated_success'));
    }

    /**
     * Publish a draft announcement and trigger notifications once.
     */
    public function publish(Announcement $announcement): RedirectResponse
    {
        $this->authorize('publish', $announcement);

        DB::transaction(function () use ($announcement): void {
            if (! $announcement->isPublished()) {
                $announcement->update([
                    'status' => Announcement::STATUS_PUBLISHED,
                    'published_at' => now(),
                ]);
            }

            $this->dispatchNotificationsIfNeeded($announcement);
        });

        return back()->with('success', __('announcements.published_success'));
    }

    /**
     * Remove the specified announcement.
     */
    public function destroy(Announcement $announcement): RedirectResponse
    {
        $this->authorize('delete', $announcement);

        $announcement->delete();

        return back()->with('success', __('announcements.deleted_success'));
    }

    /**
     * Atomically mark notification dispatch timestamp and queue job once.
     */
    private function dispatchNotificationsIfNeeded(Announcement $announcement): void
    {
        $marked = Announcement::query()
            ->where('id', $announcement->id)
            ->whereNull('notified_at')
            ->update(['notified_at' => now()]);

        if ($marked === 1) {
            SendAnnouncementNotificationsJob::dispatch($announcement->id)->afterCommit();
        }
    }

    /**
     * Fetch class options for audience selection and filters.
     *
     * @return array<int, array{id: int, name: string, course: array{id: int, title: string}|null}>
     */
    private function getClassOptions(): array
    {
        return CourseClass::query()
            ->with('course:id,title')
            ->orderBy('name')
            ->get(['id', 'name', 'course_id'])
            ->map(fn (CourseClass $class): array => [
                'id' => $class->id,
                'name' => $class->name,
                'course' => $class->course ? [
                    'id' => $class->course->id,
                    'title' => $class->course->title,
                ] : null,
            ])
            ->all();
    }

    /**
     * Explicitly map an announcement model for Inertia props.
     *
     * @return array{
     *     id: int,
     *     title: string,
     *     slug: string,
     *     excerpt: string,
     *     content: string,
     *     status: string,
     *     is_pinned: bool,
     *     class_id: int|null,
     *     published_at: string|null,
     *     notified_at: string|null,
     *     created_at: string|null,
     *     author: array{id: int, name: string, username: string|null, role: string|null}|null,
     *     course_class: array{id: int, name: string}|null,
     *     can_edit: bool,
     *     can_delete: bool
     * }
     */
    private function mapAnnouncement(Announcement $announcement, ?User $user): array
    {
        return [
            'id' => $announcement->id,
            'title' => $announcement->title,
            'slug' => $announcement->slug,
            'excerpt' => $announcement->excerpt(160),
            'content' => $announcement->content,
            'status' => $announcement->status,
            'is_pinned' => $announcement->is_pinned,
            'class_id' => $announcement->class_id,
            'published_at' => $announcement->published_at?->toIso8601String(),
            'notified_at' => $announcement->notified_at?->toIso8601String(),
            'created_at' => $announcement->created_at?->toIso8601String(),
            'author' => $announcement->author ? [
                'id' => $announcement->author->id,
                'name' => $announcement->author->name,
                'username' => $announcement->author->username,
                'role' => $announcement->author->role,
            ] : null,
            'course_class' => $announcement->courseClass ? [
                'id' => $announcement->courseClass->id,
                'name' => $announcement->courseClass->name,
            ] : null,
            'can_edit' => $user?->can('update', $announcement) ?? false,
            'can_delete' => $user?->can('delete', $announcement) ?? false,
        ];
    }
}
