<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $courses = Course::with('lecturer')
            ->withCount('learningSessions')
            ->when(! $user->hasRole('admin'), fn ($q) => $q->where('lecturer_id', $user->id))
            ->latest()
            ->get();

        return view('courses.index', compact('courses'));
    }

    public function create(Request $request): View
    {
        $lecturers = $request->user()->hasRole('admin')
            ? User::role('lecturer')->orderBy('name')->get()
            : collect();

        return view('courses.create', compact('lecturers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $isAdmin = $request->user()->hasRole('admin');

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:courses,code'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'lecturer_id' => $isAdmin ? ['required', 'exists:users,id'] : ['nullable'],
        ]);

        Course::create([
            'code' => $validated['code'],
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'lecturer_id' => $isAdmin ? $validated['lecturer_id'] : $request->user()->id,
        ]);

        return redirect()->route('courses.index')->with('success', 'Course created successfully.');
    }

    public function show(Request $request, Course $course): View
    {
        $this->authorizeCourseAccess($request->user(), $course);

        $course->load([
            'lecturer',
            'learningSessions' => fn ($q) => $q
                ->withCount(['facialExpressionLogs', 'chatSentimentLogs'])
                ->latest('started_at'),
        ]);

        return view('courses.show', compact('course'));
    }

    public function edit(Request $request, Course $course): View
    {
        $this->authorizeCourseAccess($request->user(), $course);

        $lecturers = $request->user()->hasRole('admin')
            ? User::role('lecturer')->orderBy('name')->get()
            : collect();

        return view('courses.edit', compact('course', 'lecturers'));
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeCourseAccess($request->user(), $course);

        $isAdmin = $request->user()->hasRole('admin');

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:courses,code,' . $course->id],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'lecturer_id' => $isAdmin ? ['required', 'exists:users,id'] : ['nullable'],
        ]);

        $course->update([
            'code' => $validated['code'],
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'lecturer_id' => $isAdmin ? $validated['lecturer_id'] : $course->lecturer_id,
        ]);

        return redirect()->route('courses.show', $course)->with('success', 'Course updated successfully.');
    }

    public function destroy(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeCourseAccess($request->user(), $course);

        $course->delete();

        return redirect()->route('courses.index')->with('success', 'Course deleted successfully.');
    }

    private function authorizeCourseAccess(User $user, Course $course): void
    {
        abort_if(! $user->hasRole('admin') && $course->lecturer_id !== $user->id, 403);
    }
}