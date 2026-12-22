<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Announcement;
use App\Models\CourseClass;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Announcement>
 */
class AnnouncementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->sentence(6);

        return [
            'user_id' => User::factory(),
            'class_id' => null,
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1000, 999999),
            'content' => '<p>'.fake()->paragraph(3).'</p>',
            'status' => Announcement::STATUS_DRAFT,
            'is_pinned' => false,
            'published_at' => null,
            'notified_at' => null,
        ];
    }

    /**
     * Set the announcement status to draft.
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Announcement::STATUS_DRAFT,
            'published_at' => null,
            'notified_at' => null,
        ]);
    }

    /**
     * Set the announcement status to published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Announcement::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);
    }

    /**
     * Mark the announcement as pinned to top.
     */
    public function pinned(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_pinned' => true,
        ]);
    }

    /**
     * Scope the announcement to a specific class.
     */
    public function forClass(CourseClass $class): static
    {
        return $this->state(fn (array $attributes): array => [
            'class_id' => $class->id,
        ]);
    }
}
