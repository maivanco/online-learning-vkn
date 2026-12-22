<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Announcement;
use App\Models\User;

class AnnouncementPolicy
{
    /**
     * Determine whether the user can view the announcements management list.
     */
    public function viewAny(User $user): bool
    {
        return $user->isTeacherOrAdmin();
    }

    /**
     * Determine whether the user can create announcements.
     */
    public function create(User $user): bool
    {
        return $user->isTeacherOrAdmin();
    }

    /**
     * Determine whether the user can update the announcement.
     */
    public function update(User $user, Announcement $announcement): bool
    {
        return $user->isAdmin() || ($user->role === 'teacher' && $announcement->user_id === $user->id);
    }

    /**
     * Determine whether the user can publish the announcement.
     */
    public function publish(User $user, Announcement $announcement): bool
    {
        return $this->update($user, $announcement);
    }

    /**
     * Determine whether the user can delete the announcement.
     */
    public function delete(User $user, Announcement $announcement): bool
    {
        return $this->update($user, $announcement);
    }
}
