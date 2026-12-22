<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Announcement;
use App\Models\User;
use App\Notifications\AnnouncementPublishedNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

class SendAnnouncementNotificationsJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [10, 60, 180];

    public int $timeout = 60;

    public int $uniqueFor = 3600;

    public function __construct(
        public readonly int $announcementId,
    ) {}

    /**
     * Get the unique ID for the job to prevent duplicate dispatch.
     */
    public function uniqueId(): string
    {
        return 'announcement-notify-'.$this->announcementId;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $announcement = Announcement::query()
            ->with(['author:id,name', 'courseClass:id,name'])
            ->find($this->announcementId);

        if (! $announcement || ! $announcement->isPublished()) {
            return;
        }

        $query = User::query()
            ->where('role', 'student')
            ->where('status', 'active');

        if ($announcement->class_id !== null) {
            $query->whereHas('enrolledClasses', function (Builder $classQuery) use ($announcement): void {
                $classQuery->where('classes.id', $announcement->class_id)
                    ->whereIn('class_user.status', ['enrolled', 'completed']);
            });
        }

        $notification = new AnnouncementPublishedNotification($announcement);

        $query->chunkById(200, function (Collection $students) use ($notification): void {
            Notification::send($students, $notification);
        });
    }

    /**
     * Handle a job failure after all retries are exhausted.
     */
    public function failed(?Throwable $exception): void
    {
        Log::error('Failed to send announcement notifications.', [
            'announcement_id' => $this->announcementId,
            'exception' => $exception?->getMessage(),
        ]);
    }
}
