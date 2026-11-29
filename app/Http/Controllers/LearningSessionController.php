<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\LearningSession;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LearningSessionController extends Controller
{
    public function create(Request $request, Course $course): View
    {
        $this->authorizeCourseAccess($request->user(), $course);

        return view('sessions.create', compact('course'));
    }

    public function store(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeCourseAccess($request->user(), $course);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'started_at' => ['nullable', 'date'],
            'ended_at' => ['nullable', 'date', 'after_or_equal:started_at'],
            'status' => ['required', 'in:scheduled,active,completed'],
        ]);

        $course->learningSessions()->create($validated);

        return redirect()->route('courses.show', $course)->with('success', 'Learning session created.');
    }

    public function show(Request $request, LearningSession $session): View
    {
        $session->load('course');
        $this->authorizeCourseAccess($request->user(), $session->course);

        $session->load([
            'facialExpressionLogs.user',
            'chatSentimentLogs.user',
        ]);

        return view('sessions.show', compact('session'));
    }

    public function edit(Request $request, LearningSession $session): View
    {
        $session->load('course');
        $this->authorizeCourseAccess($request->user(), $session->course);

        return view('sessions.edit', compact('session'));
    }

    public function update(Request $request, LearningSession $session): RedirectResponse
    {
        $session->load('course');
        $this->authorizeCourseAccess($request->user(), $session->course);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'started_at' => ['nullable', 'date'],
            'ended_at' => ['nullable', 'date', 'after_or_equal:started_at'],
            'status' => ['required', 'in:scheduled,active,completed'],
        ]);

        $session->update($validated);

        return redirect()->route('courses.show', $session->course)->with('success', 'Learning session updated.');
    }

    public function destroy(Request $request, LearningSession $session): RedirectResponse
    {
        $session->load('course');
        $this->authorizeCourseAccess($request->user(), $session->course);

        $course = $session->course;
        $session->delete();

        return redirect()->route('courses.show', $course)->with('success', 'Learning session deleted.');
    }

    private function authorizeCourseAccess(User $user, Course $course): void
    {
        abort_if(! $user->hasRole('admin') && $course->lecturer_id !== $user->id, 403);
    }
}