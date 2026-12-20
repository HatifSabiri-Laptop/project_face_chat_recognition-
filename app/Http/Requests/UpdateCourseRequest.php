<?php

namespace App\Http\Requests;

use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $course = $this->route('course');

        if (! $user || ! $course instanceof Course) {
            return false;
        }

        return $user->hasRole('admin') || $course->lecturer_id === $user->id;
    }

    public function rules(): array
    {
        $isAdmin = $this->user()?->hasRole('admin') ?? false;
        $course = $this->route('course');

        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('courses', 'code')->ignore($course)],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'lecturer_id' => $isAdmin ? ['required', 'exists:users,id'] : ['nullable'],
        ];
    }
}