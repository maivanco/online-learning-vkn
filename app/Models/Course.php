<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    public const array PRESET_TAGS = [
        'required',
        'optional',
        'beginner',
        'advanced',
    ];

    protected $fillable = [
        'parent_id',
        'user_id',
        'title',
        'slug',
        'category', // dhamma, vinaya, abhidhamma, pali, general
        'target_audience', // all, monastics, lay
        'description',
        'exam_duration_minutes',
        'tags',
        'thumbnail',
        'order',
    ];

    protected $casts = [
        'exam_duration_minutes' => 'integer',
        'tags' => 'array',
        'order' => 'integer',
    ];

    /**
     * Normalize, canonicalize presets, and deduplicate course tags.
     *
     * @param  array<int, mixed>|null  $tags
     * @return array<int, string>
     */
    public static function normalizeTags(?array $tags): array
    {
        if ($tags === null) {
            return [];
        }

        $normalized = [];
        $seen = [];

        foreach ($tags as $tag) {
            if (! is_string($tag)) {
                continue;
            }

            $clean = preg_replace('/\s+/u', ' ', trim($tag));
            if ($clean === null || $clean === '') {
                continue;
            }

            $lower = mb_strtolower($clean, 'UTF-8');
            if (in_array($lower, self::PRESET_TAGS, true)) {
                $clean = $lower;
            }

            if (isset($seen[$lower])) {
                continue;
            }

            $seen[$lower] = true;
            $normalized[] = $clean;
        }

        return $normalized;
    }

    /**
     * Creator / Author of this course.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Parent course catalog.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'parent_id');
    }

    /**
     * Sub-course catalogs.
     */
    public function children(): HasMany
    {
        return $this->hasMany(Course::class, 'parent_id')->orderBy('order', 'asc');
    }

    /**
     * Recursively retrieve all descendant IDs to prevent cyclic hierarchy.
     *
     * @return array<int>
     */
    public function allDescendantIds(): array
    {
        $descendantIds = [];
        $children = Course::where('parent_id', $this->id)->get();
        foreach ($children as $child) {
            $descendantIds[] = $child->id;
            $descendantIds = array_merge($descendantIds, $child->allDescendantIds());
        }

        return $descendantIds;
    }

    /**
     * Classes associated with this course.
     */
    public function classes(): HasMany
    {
        return $this->hasMany(CourseClass::class, 'course_id');
    }

    /**
     * Lessons / study units under this course.
     */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class, 'course_id')
            ->orderBy('order', 'asc')
            ->orderBy('id', 'asc');
    }

    /**
     * Question bank for this course.
     */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'course_id');
    }
}
