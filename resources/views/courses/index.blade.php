<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Courses</h2>
            <a href="{{ route('courses.create') }}"
                class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700">
                + New Course
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('success'))
            <div class="p-4 bg-green-50 border border-green-200 text-green-800 rounded-md text-sm">
                {{ session('success') }}
            </div>
            @endif

            @if (session('error'))
            <div class="p-4 bg-red-50 border border-red-200 text-red-800 rounded-md text-sm">
                {{ session('error') }}
            </div>
            @endif

            <div class="bg-white p-4 shadow-sm sm:rounded-lg">
                <form method="GET" action="{{ route('courses.index') }}" class="flex flex-wrap items-center gap-3">
                    <div class="flex-1 min-w-[240px]">
                        <input
                            type="text"
                            name="search"
                            value="{{ $search ?? request('search') }}"
                            placeholder="Search by course code or title..."
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    </div>
                    <button
                        type="submit"
                        class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700">
                        Search
                    </button>
                    @if (!empty($search))
                    <a
                        href="{{ route('courses.index') }}"
                        class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-200">
                        Reset
                    </a>
                    @endif
                </form>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold text-gray-600 uppercase">
                        <tr>
                            <th class="px-6 py-3">Code</th>
                            <th class="px-6 py-3">Title</th>
                            <th class="px-6 py-3">Lecturer</th>
                            <th class="px-6 py-3">Sessions</th>
                            <th class="px-6 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($courses as $course)
                        <tr>
                            <td class="px-6 py-4 font-mono font-medium text-gray-900">{{ $course->code }}</td>
                            <td class="px-6 py-4">
                                <a href="{{ route('courses.show', $course) }}" class="text-indigo-600 hover:underline font-medium">
                                    {{ $course->title }}
                                </a>
                            </td>
                            <td class="px-6 py-4 text-gray-600">{{ $course->lecturer->name }}</td>
                            <td class="px-6 py-4 text-gray-600">{{ $course->learning_sessions_count }}</td>
                            <td class="px-6 py-4 text-right space-x-3">
                                <a href="{{ route('courses.show', $course) }}" class="text-indigo-600 hover:underline">Manage</a>
                                <a href="{{ route('courses.edit', $course) }}" class="text-amber-600 hover:underline">Edit</a>
                                <button
                                    type="button"
                                    x-data=""
                                    x-on:click.prevent="$dispatch('open-modal', 'confirm-course-deletion-{{ $course->id }}')"
                                    class="text-red-600 hover:underline">
                                    Delete
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                                {{ !empty($search) ? 'No courses match "' . $search . '".' : 'No courses found yet.' }}
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
@foreach ($courses as $course)
    <x-modal name="confirm-course-deletion-{{ $course->id }}" focusable>
        <form method="POST" action="{{ route('courses.destroy', $course) }}" class="p-6">
            @csrf
            @method('DELETE')

            <h2 class="text-lg font-medium text-gray-900">
                Delete {{ $course->code }} — {{ $course->title }}?
            </h2>

            <p class="mt-2 text-sm text-gray-600">
                This will delete the course and all of its learning sessions. This action cannot be undone.
            </p>

            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button type="button" x-on:click="$dispatch('close')">
                    Cancel
                </x-secondary-button>

                <x-danger-button type="submit">
                    Delete Course
                </x-danger-button>
            </div>
        </form>
    </x-modal>
@endforeach
            @if ($courses->hasPages())
            <div class="pt-2">
                {{ $courses->links() }}
            </div>
            @endif
        </div>
    </div>
</x-app-layout>