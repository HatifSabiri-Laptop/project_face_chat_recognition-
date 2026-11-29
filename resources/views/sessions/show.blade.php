<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $session->title }}</h2>
                <p class="text-sm text-gray-500 mt-1">
                    {{ $session->course->code }} — {{ $session->course->title }} ({{ ucfirst($session->status) }})
                </p>
            </div>
            <a href="{{ route('courses.show', $session->course) }}" class="text-sm text-indigo-600 hover:underline">
                &larr; Back to Course
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="font-semibold text-gray-800 mb-3">
                    Facial Expression Logs ({{ $session->facialExpressionLogs->count() }})
                </h3>
                <ul class="divide-y divide-gray-200 text-sm">
                    @forelse ($session->facialExpressionLogs as $log)
                        <li class="py-2 flex justify-between">
                            <span><strong>{{ $log->user->name }}</strong> — {{ ucfirst($log->emotion) }}</span>
                            <span class="text-gray-500">{{ number_format($log->confidence * 100, 1) }}%</span>
                        </li>
                    @empty
                        <li class="py-4 text-gray-500">No facial logs recorded.</li>
                    @endforelse
                </ul>
            </div>

            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="font-semibold text-gray-800 mb-3">
                    Chat Sentiment Logs ({{ $session->chatSentimentLogs->count() }})
                </h3>
                <ul class="divide-y divide-gray-200 text-sm">
                    @forelse ($session->chatSentimentLogs as $log)
                        <li class="py-2">
                            <div class="flex justify-between">
                                <strong>{{ $log->user->name }}</strong>
                                <span class="text-xs uppercase font-semibold text-indigo-600">
                                    {{ $log->sentiment }} ({{ number_format($log->confidence * 100, 1) }}%)
                                </span>
                            </div>
                            <p class="text-gray-700 mt-1">{{ $log->message }}</p>
                        </li>
                    @empty
                        <li class="py-4 text-gray-500">No chat logs recorded.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</x-app-layout>