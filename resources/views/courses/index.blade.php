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
                                    <form action="{{ route('courses.destroy', $course) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Delete this course and all its sessions?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:underline">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-gray-500">No courses found yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>