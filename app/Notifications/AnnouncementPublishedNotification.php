<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Announcement;
use Illuminate\Notifications\Notification;

class AnnouncementPublishedNotification extends Notification
{
    public function __construct(
        public readonly Announcement $announcement,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the database representation of the notification.
     *
     * @return array{
     *     announcement_id: int,
     *     title: string,
     *     excerpt: string,
     *     content: string,
     *     is_pinned: bool,
     *     author_name: string|null,
     *     class_id: int|null,
     *     class_name: string|null,
     *     published_at: string|null
     * }
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'announcement_id' => $this->announcement->id,
            'title' => $this->announcement->title,
            'excerpt' => $this->announcement->excerpt(140),
            'content' => $this->announcement->content,
            'is_pinned' => $this->announcement->is_pinned,
            'author_name' => $this->announcement->author?->name,
            'class_id' => $this->announcement->class_id,
            'class_name' => $this->announcement->courseClass?->name,
            'published_at' => $this->announcement->published_at?->toIso8601String(),
        ];
    }
}
