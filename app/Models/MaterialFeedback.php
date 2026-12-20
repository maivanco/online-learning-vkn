<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class MaterialFeedback extends Model
{
    use HasFactory;

    protected $table = 'material_feedbacks';

    protected $fillable = [
        'lesson_id',
        'user_id',
        'content',
        'images',
        'status', // pending, reviewed, resolved
        'admin_notes',
    ];

    protected $casts = [
        'images' => 'array',
    ];

    protected $appends = [
        'image_urls',
    ];

    /**
     * Get publicly accessible URLs for attached feedback images.
     *
     * @return array<int, string>
     */
    public function getImageUrlsAttribute(): array
    {
        $paths = $this->images;

        if (! is_array($paths)) {
            return [];
        }

        return array_values(array_map(
            fn (string $path): string => Storage::disk('public')->url($path),
            array_filter($paths, fn (mixed $path): bool => is_string($path) && $path !== '')
        ));
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class, 'lesson_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
