<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Http\Requests\StoreCourseRequest;
use App\Http\Requests\UpdateCourseRequest;

class CourseController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('search', ''));

        $courses = Course::with('lecturer')
            ->withCount('learningSessions')
            ->when(! $user->hasRole('admin'), fn($q) => $q->where('lecturer_id', $user->id))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('code', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('courses.index', compact('courses', 'search'));
    }

    public function create(Request $request): View
    {
        $lecturers = $request->user()->hasRole('admin')
            ? User::role('lecturer')->orderBy('name')->get()
            : collect();

        return view('courses.create', compact('lecturers'));
    }

    public function store(StoreCourseRequest $request): RedirectResponse
    {
        $isAdmin = $request->user()->hasRole('admin');
        $validated = $request->validated();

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
            'learningSessions' => fn($q) => $q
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

    public function update(UpdateCourseRequest $request, Course $course): RedirectResponse
    {
        $isAdmin = $request->user()->hasRole('admin');
        $validated = $request->validated();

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

        if ($course->learningSessions()->where('status', 'active')->exists()) {
            return redirect()->route('courses.index')
                ->with('error', 'Cannot delete a course that has an active learning session.');
        }

        $course->delete();

        return redirect()->route('courses.index')->with('success', 'Course deleted successfully.');
    }
    private function authorizeCourseAccess(User $user, Course $course): void
    {
        abort_if(! $user->hasRole('admin') && $course->lecturer_id !== $user->id, 403);
    }
}
