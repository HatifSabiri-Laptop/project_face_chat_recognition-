<?php

namespace App\Http\Requests;

use App\Models\LearningSession;
use Illuminate\Foundation\Http\FormRequest;

class UpdateLearningSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $session = $this->route('session');

        if (! $user || ! $session instanceof LearningSession) {
            return false;
        }

        $session->loadMissing('course');

        return $user->hasRole('admin') || $session->course?->lecturer_id === $user->id;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'started_at' => ['nullable', 'date'],
            'ended_at' => ['nullable', 'date', 'after_or_equal:started_at'],
            'status' => ['required', 'in:scheduled,active,completed'],
        ];
    }
}