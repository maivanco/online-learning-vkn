<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCourseCatalogRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $tags = $this->input('tags');
        if (! is_array($tags)) {
            return;
        }

        $cleaned = [];
        foreach ($tags as $tag) {
            if ($tag === null) {
                continue;
            }

            if (! is_string($tag)) {
                $cleaned[] = $tag;

                continue;
            }

            $trimmed = preg_replace('/\s+/u', ' ', trim($tag));
            if ($trimmed !== null && $trimmed !== '') {
                $cleaned[] = $trimmed;
            }
        }

        $this->merge(['tags' => array_values($cleaned)]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:courses,slug'],
            'description' => ['nullable', 'string'],
            'parent_id' => ['nullable', 'exists:courses,id'],
            'exam_duration_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'tags' => ['nullable', 'array', 'max:20'],
            'tags.*' => ['string', 'max:50'],
        ];
    }
}
