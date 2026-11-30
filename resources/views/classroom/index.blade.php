<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Student Classroom</h2>
            <p class="text-sm text-gray-500">Join an active learning session to participate in live chat and engagement tracking</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @forelse ($sessions as $session)
                    <div class="bg-white p-6 shadow-sm sm:rounded-lg border border-gray-100 flex flex-col justify-between gap-4">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-mono font-semibold text-indigo-600">
                                    {{ $session->course->code }} &mdash; {{ $session->course->title }}
                                </span>
                                <span class="px-2.5 py-0.5 text-xs rounded-full font-medium {{ $session->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800' }}">
                                    {{ ucfirst($session->status) }}
                                </span>
                            </div>

                            <h3 class="text-lg font-semibold text-gray-900 mt-2">{{ $session->title }}</h3>
                            <p class="text-sm text-gray-500 mt-1">
                                Lecturer: {{ $session->course->lecturer->name }}
                            </p>
                            <p class="text-xs text-gray-400 mt-1">
                                Schedule: {{ $session->started_at?->format('d M Y, H:i') ?? 'TBA' }}
                            </p>
                        </div>

                        <div class="pt-2">
                            @if ($session->status === 'active')
                                <a href="{{ route('classroom.sessions.show', $session) }}"
                                   class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700">
                                    Join Live Session &rarr;
                                </a>
                            @else
                                <span class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-400 text-sm font-medium rounded-md cursor-not-allowed">
                                    Starts Soon
                                </span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="col-span-full bg-white p-8 shadow-sm sm:rounded-lg text-center text-gray-500">
                        There are no active or upcoming learning sessions right now.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>