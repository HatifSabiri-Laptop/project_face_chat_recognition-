<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ $course->code }} — {{ $course->title }}
                </h2>
                <p class="text-sm text-gray-500 mt-1">Lecturer: {{ $course->lecturer->name }}</p>
            </div>
            <div class="space-x-2">
                <a href="{{ route('courses.edit', $course) }}"
                    class="inline-flex items-center px-3 py-2 bg-gray-100 text-gray-700 text-sm rounded-md hover:bg-gray-200">
                    Edit Course
                </a>
                <a href="{{ route('courses.sessions.create', $course) }}"
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700">
                    + New Session
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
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

            @if ($course->description)
            <div class="bg-white p-6 shadow-sm sm:rounded-lg text-sm text-gray-700">
                {{ $course->description }}
            </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 font-semibold text-gray-800">
                    Learning Sessions
                </div>
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold text-gray-600 uppercase">
                        <tr>
                            <th class="px-6 py-3">Session Title</th>
                            <th class="px-6 py-3">Status</th>
                            <th class="px-6 py-3">Schedule</th>
                            <th class="px-6 py-3">Face / Chat Logs</th>
                            <th class="px-6 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($course->learningSessions as $session)
                        <tr>
                            <td class="px-6 py-4 font-medium text-gray-900">
                                <a href="{{ route('sessions.show', $session) }}" class="text-indigo-600 hover:underline">
                                    {{ $session->title }}
                                </a>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 text-xs rounded-full font-medium
                                        {{ $session->status === 'active' ? 'bg-green-100 text-green-800' : ($session->status === 'completed' ? 'bg-gray-100 text-gray-700' : 'bg-blue-100 text-blue-800') }}">
                                    {{ ucfirst($session->status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-gray-600">
                                {{ $session->started_at?->format('d M Y, H:i') ?? 'Not scheduled' }}
                            </td>
                            <td class="px-6 py-4 text-gray-600">
                                {{ $session->facial_expression_logs_count }} face / {{ $session->chat_sentiment_logs_count }} chat
                            </td>
                            <td class="px-6 py-4 text-right space-x-3">
                                <a href="{{ route('sessions.show', $session) }}" class="text-indigo-600 hover:underline">Logs</a>
                                <a href="{{ route('sessions.edit', $session) }}" class="text-amber-600 hover:underline">Edit</a>
                                <button
                                    type="button"
                                    x-data=""
                                    x-on:click.prevent="$dispatch('open-modal', 'confirm-session-deletion-{{ $session->id }}')"
                                    class="text-red-600 hover:underline">
                                    Delete
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-gray-500">No learning sessions yet.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @foreach ($course->learningSessions as $session)
    <x-modal name="confirm-session-deletion-{{ $session->id }}" focusable>
        <form method="POST" action="{{ route('sessions.destroy', $session) }}" class="p-6">
            @csrf
            @method('DELETE')

            <h2 class="text-lg font-medium text-gray-900">
                Delete "{{ $session->title }}"?
            </h2>

            <p class="mt-2 text-sm text-gray-600">
                This will permanently delete this learning session and its related logs. This action cannot be undone.
            </p>

            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button type="button" x-on:click="$dispatch('close')">
                    Cancel
                </x-secondary-button>

                <x-danger-button type="submit">
                    Delete Session
                </x-danger-button>
            </div>
        </form>
    </x-modal>
    @endforeach
</x-app-layout>