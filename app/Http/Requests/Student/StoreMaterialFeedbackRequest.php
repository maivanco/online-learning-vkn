<?php

declare(strict_types=1);

namespace App\Http\Requests\Student;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreMaterialFeedbackRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'content' => ['required', 'string', 'min:5', 'max:2000'],
            'images' => ['nullable', 'array', 'max:5'],
            'images.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:3072'],
        ];
    }

    /**
     * Get custom validation error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'images.max' => __('student.feedback_images_max_error'),
            'images.*.file' => __('student.feedback_images_type_error'),
            'images.*.image' => __('student.feedback_images_type_error'),
            'images.*.mimes' => __('student.feedback_images_type_error'),
            'images.*.max' => __('student.feedback_images_size_error'),
        ];
    }
}
