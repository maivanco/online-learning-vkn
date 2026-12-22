<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\SendAnnouncementNotificationsJob;
use App\Models\Announcement;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\User;
use App\Notifications\AnnouncementPublishedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AnnouncementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $teacher;

    private User $otherTeacher;

    private User $activeStudent1;

    private User $activeStudent2;

    private User $pendingStudent;

    private User $inactiveStudent;

    private CourseClass $courseClass;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->teacher = User::factory()->create(['role' => 'teacher', 'status' => 'active']);
        $this->otherTeacher = User::factory()->create(['role' => 'teacher', 'status' => 'active']);
        $this->activeStudent1 = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $this->activeStudent2 = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $this->pendingStudent = User::factory()->create(['role' => 'student', 'status' => 'pending']);
        $this->inactiveStudent = User::factory()->create(['role' => 'student', 'status' => 'inactive']);

        $course = Course::query()->create([
            'user_id' => $this->teacher->id,
            'title' => 'Dhamma Studies',
            'slug' => 'dhamma-studies',
            'category' => 'dhamma',
            'order' => 1,
        ]);

        $this->courseClass = CourseClass::query()->create([
            'course_id' => $course->id,
            'user_id' => $this->teacher->id,
            'name' => 'Dhamma 101',
            'is_locked' => false,
        ]);

        $this->activeStudent1->enrolledClasses()->attach($this->courseClass->id, [
            'enrolled_at' => now(),
            'status' => 'enrolled',
        ]);
    }

    public function test_admin_and_teacher_can_access_announcement_pages_and_student_cannot(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.announcements.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Announcements/Index'));

        $this->actingAs($this->teacher)
            ->get(route('admin.announcements.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Announcements/Create'));

        $this->actingAs($this->activeStudent1)
            ->get(route('admin.announcements.index'))
            ->assertRedirect(route('student.dashboard'));

        $this->actingAs($this->activeStudent1)
            ->get(route('admin.announcements.create'))
            ->assertRedirect(route('student.dashboard'));
    }

    public function test_creating_draft_announcement_does_not_dispatch_notification_job(): void
    {
        Queue::fake();

        $response = $this->actingAs($this->teacher)
            ->post(route('admin.announcements.store'), [
                'title' => 'Draft Notice',
                'content' => '<p>Upcoming schedule details.</p>',
                'status' => Announcement::STATUS_DRAFT,
                'is_pinned' => false,
                'class_id' => null,
            ]);

        $response->assertRedirect(route('admin.announcements.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('announcements', [
            'title' => 'Draft Notice',
            'status' => Announcement::STATUS_DRAFT,
            'published_at' => null,
            'notified_at' => null,
        ]);

        Queue::assertNothingPushed();
    }

    public function test_validation_rejects_empty_rich_text_html(): void
    {
        $this->actingAs($this->teacher)
            ->post(route('admin.announcements.store'), [
                'title' => 'Empty Content',
                'content' => '<p>   </p>',
                'status' => Announcement::STATUS_PUBLISHED,
                'is_pinned' => false,
            ])
            ->assertSessionHasErrors('content');

        $this->assertDatabaseCount('announcements', 0);
    }

    public function test_publishing_global_announcement_dispatches_job_and_notifies_all_active_students_only(): void
    {
        Queue::fake();

        $response = $this->actingAs($this->admin)
            ->post(route('admin.announcements.store'), [
                'title' => 'Global Retreat',
                'content' => '<p>Join our seasonal meditation retreat.</p>',
                'status' => Announcement::STATUS_PUBLISHED,
                'is_pinned' => true,
                'class_id' => null,
            ]);

        $response->assertRedirect(route('admin.announcements.index'));

        $announcement = Announcement::query()->where('title', 'Global Retreat')->firstOrFail();
        $this->assertNotNull($announcement->published_at);
        $this->assertNotNull($announcement->notified_at);

        Queue::assertPushed(SendAnnouncementNotificationsJob::class, function (SendAnnouncementNotificationsJob $job) use ($announcement): bool {
            return $job->announcementId === $announcement->id;
        });

        (new SendAnnouncementNotificationsJob($announcement->id))->handle();

        $this->assertSame(1, $this->activeStudent1->notifications()->count());
        $this->assertSame(1, $this->activeStudent2->notifications()->count());
        $this->assertSame(0, $this->pendingStudent->notifications()->count());
        $this->assertSame(0, $this->inactiveStudent->notifications()->count());
        $this->assertSame(0, $this->teacher->notifications()->count());
        $this->assertSame(0, $this->admin->notifications()->count());
    }

    public function test_publishing_class_scoped_announcement_notifies_only_active_enrolled_or_completed_students(): void
    {
        $completedStudent = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $droppedStudent = User::factory()->create(['role' => 'student', 'status' => 'active']);

        $completedStudent->enrolledClasses()->attach($this->courseClass->id, [
            'enrolled_at' => now()->subMonth(),
            'status' => 'completed',
        ]);
        $droppedStudent->enrolledClasses()->attach($this->courseClass->id, [
            'enrolled_at' => now()->subMonth(),
            'status' => 'dropped',
        ]);

        $announcement = Announcement::factory()
            ->published()
            ->forClass($this->courseClass)
            ->create([
                'user_id' => $this->teacher->id,
                'title' => 'Class Assignment',
                'content' => '<p>Please review Lesson 2.</p>',
            ]);

        (new SendAnnouncementNotificationsJob($announcement->id))->handle();

        $this->assertSame(1, $this->activeStudent1->notifications()->count());
        $this->assertSame(1, $completedStudent->notifications()->count());
        $this->assertSame(0, $this->activeStudent2->notifications()->count());
        $this->assertSame(0, $droppedStudent->notifications()->count());
    }

    public function test_publishing_draft_dispatches_job_and_editing_published_announcement_does_not_redispatch(): void
    {
        Queue::fake();

        $announcement = Announcement::factory()
            ->draft()
            ->create([
                'user_id' => $this->teacher->id,
                'title' => 'Initial Draft',
            ]);

        $this->actingAs($this->teacher)
            ->patch(route('admin.announcements.publish', $announcement))
            ->assertRedirect();

        $announcement->refresh();
        $this->assertSame(Announcement::STATUS_PUBLISHED, $announcement->status);
        $this->assertNotNull($announcement->published_at);
        $this->assertNotNull($announcement->notified_at);

        Queue::assertPushedTimes(SendAnnouncementNotificationsJob::class, 1);

        $this->actingAs($this->teacher)
            ->put(route('admin.announcements.update', $announcement), [
                'title' => 'Updated Published Title',
                'content' => '<p>Updated body content.</p>',
                'status' => Announcement::STATUS_PUBLISHED,
                'is_pinned' => true,
                'class_id' => null,
            ])
            ->assertRedirect(route('admin.announcements.index'));

        $this->assertDatabaseHas('announcements', [
            'id' => $announcement->id,
            'title' => 'Updated Published Title',
            'is_pinned' => true,
        ]);

        Queue::assertPushedTimes(SendAnnouncementNotificationsJob::class, 1);
    }

    public function test_teacher_cannot_modify_another_teachers_announcement_but_admin_can(): void
    {
        $announcement = Announcement::factory()
            ->draft()
            ->create([
                'user_id' => $this->teacher->id,
                'title' => 'Teacher Owned Notice',
            ]);

        $this->actingAs($this->otherTeacher)
            ->get(route('admin.announcements.edit', $announcement))
            ->assertForbidden();

        $this->actingAs($this->otherTeacher)
            ->put(route('admin.announcements.update', $announcement), [
                'title' => 'Unauthorized Update',
                'content' => '<p>Nope.</p>',
                'status' => Announcement::STATUS_DRAFT,
            ])
            ->assertForbidden();

        $this->actingAs($this->otherTeacher)
            ->patch(route('admin.announcements.publish', $announcement))
            ->assertForbidden();

        $this->actingAs($this->otherTeacher)
            ->delete(route('admin.announcements.destroy', $announcement))
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->get(route('admin.announcements.edit', $announcement))
            ->assertOk();

        $this->actingAs($this->admin)
            ->delete(route('admin.announcements.destroy', $announcement))
            ->assertRedirect();

        $this->assertDatabaseMissing('announcements', [
            'id' => $announcement->id,
        ]);
    }

    public function test_student_dashboard_displays_at_most_four_relevant_published_announcements_and_homepage_omits_them(): void
    {
        $otherCourse = Course::query()->create([
            'user_id' => $this->teacher->id,
            'title' => 'Other Course',
            'slug' => 'other-course',
            'category' => 'dhamma',
            'order' => 2,
        ]);
        $otherClass = CourseClass::query()->create([
            'course_id' => $otherCourse->id,
            'user_id' => $this->teacher->id,
            'name' => 'Other Class 201',
            'is_locked' => false,
        ]);

        Announcement::factory()->draft()->create([
            'user_id' => $this->admin->id,
            'title' => 'Hidden Draft',
        ]);

        Announcement::factory()->published()->forClass($otherClass)->create([
            'user_id' => $this->teacher->id,
            'title' => 'Other Class Only',
            'published_at' => now(),
        ]);

        Announcement::factory()->published()->create([
            'user_id' => $this->admin->id,
            'title' => 'Oldest Published',
            'published_at' => now()->subDays(10),
        ]);
        Announcement::factory()->published()->create([
            'user_id' => $this->admin->id,
            'title' => 'Second Oldest',
            'published_at' => now()->subDays(5),
        ]);
        Announcement::factory()->published()->forClass($this->courseClass)->create([
            'user_id' => $this->teacher->id,
            'title' => 'Enrolled Class Third Latest',
            'published_at' => now()->subDays(3),
        ]);
        Announcement::factory()->published()->create([
            'user_id' => $this->admin->id,
            'title' => 'Second Latest',
            'published_at' => now()->subDays(2),
        ]);
        Announcement::factory()->published()->create([
            'user_id' => $this->admin->id,
            'title' => 'Newest Unpinned',
            'published_at' => now()->subDay(),
        ]);
        Announcement::factory()->published()->pinned()->create([
            'user_id' => $this->admin->id,
            'title' => 'Pinned Older',
            'published_at' => now()->subDays(20),
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Home/Index')
                ->missing('announcements'));

        $this->actingAs($this->activeStudent1)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Dashboard')
                ->has('announcements', 4)
                ->where('announcements.0.title', 'Pinned Older')
                ->where('announcements.1.title', 'Newest Unpinned')
                ->where('announcements.2.title', 'Second Latest')
                ->where('announcements.3.title', 'Enrolled Class Third Latest'));
    }

    public function test_student_notification_bell_props_and_mark_read_actions(): void
    {
        $announcement1 = Announcement::factory()->published()->create([
            'user_id' => $this->admin->id,
            'title' => 'First Notice',
        ]);
        $announcement2 = Announcement::factory()->published()->create([
            'user_id' => $this->admin->id,
            'title' => 'Second Notice',
        ]);

        $this->activeStudent1->notify(new AnnouncementPublishedNotification($announcement1));
        $this->activeStudent1->notify(new AnnouncementPublishedNotification($announcement2));
        $this->activeStudent2->notify(new AnnouncementPublishedNotification($announcement1));

        $firstNotification = $this->activeStudent1->notifications()->firstOrFail();
        $otherStudentNotification = $this->activeStudent2->notifications()->firstOrFail();

        $this->actingAs($this->activeStudent1)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Dashboard')
                ->where('studentNotifications.unread_count', 2)
                ->has('studentNotifications.items', 2));

        // Cannot mark another student's notification as read
        $this->actingAs($this->activeStudent1)
            ->post(route('student.notifications.read', $otherStudentNotification->id))
            ->assertNotFound();

        // Mark one notification read
        $this->actingAs($this->activeStudent1)
            ->post(route('student.notifications.read', $firstNotification->id))
            ->assertRedirect();

        $this->assertSame(1, $this->activeStudent1->unreadNotifications()->count());

        // Mark all read
        $this->actingAs($this->activeStudent1)
            ->post(route('student.notifications.read-all'))
            ->assertRedirect();

        $this->assertSame(0, $this->activeStudent1->unreadNotifications()->count());
        $this->assertSame(1, $this->activeStudent2->unreadNotifications()->count());
    }
}
