<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasAnyRole(['admin', 'lecturer']) ?? false;
    }

    public function rules(): array
    {
        $isAdmin = $this->user()?->hasRole('admin') ?? false;

        return [
            'code' => ['required', 'string', 'max:50', 'unique:courses,code'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'lecturer_id' => $isAdmin ? ['required', 'exists:users,id'] : ['nullable'],
        ];
    }
}