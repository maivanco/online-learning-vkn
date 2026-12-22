<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Announcement;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAnnouncementRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $announcement = $this->route('announcement');

        if (! $announcement instanceof Announcement) {
            return false;
        }

        return $this->user()?->can('update', $announcement) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'content' => [
                'required',
                'string',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (trim(strip_tags((string) $value)) === '') {
                        $fail(__('announcements.validation_content_required'));
                    }
                },
            ],
            'status' => ['required', 'string', Rule::in([Announcement::STATUS_DRAFT, Announcement::STATUS_PUBLISHED])],
            'is_pinned' => ['sometimes', 'boolean'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
        ];
    }
}
