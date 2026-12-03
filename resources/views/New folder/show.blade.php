<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $session->title }}</h2>
                <p class="text-sm text-gray-500 mt-1">
                    {{ $session->course->code }} &mdash; {{ $session->course->title }} &middot; Lecturer: {{ $session->course->lecturer->name }}
                </p>
            </div>
            <a href="{{ route('classroom.index') }}" class="text-sm text-indigo-600 hover:underline">
                &larr; Back to Classroom
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="p-4 bg-green-50 border border-green-200 text-green-800 rounded-md text-sm">
                    {{ session('success') }}
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Live Session Chat (2 columns) -->
                <div class="lg:col-span-2 bg-white shadow-sm sm:rounded-lg flex flex-col">
                    <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                        <h3 class="font-semibold text-gray-800">Live Class Chat</h3>
                        <span class="text-xs px-2 py-0.5 rounded-full bg-green-100 text-green-800 font-medium">Live</span>
                    </div>

                    <div class="p-6 space-y-3 max-h-96 overflow-y-auto flex-1">
                        @forelse ($session->chatSentimentLogs as $chat)
                            @php
                                $badge = match ($chat->sentiment) {
                                    'positive' => 'bg-emerald-100 text-emerald-800',
                                    'negative' => 'bg-red-100 text-red-800',
                                    default => 'bg-gray-100 text-gray-700',
                                };
                            @endphp
                            <div class="p-3 rounded-lg {{ $chat->user_id === auth()->id() ? 'bg-indigo-50 border border-indigo-100' : 'bg-gray-50 border border-gray-100' }}">
                                <div class="flex items-center justify-between text-xs mb-1">
                                    <span class="font-semibold text-gray-800">
                                        {{ $chat->user->name }}
                                        @if ($chat->user_id === auth()->id())
                                            <span class="text-indigo-600">(You)</span>
                                        @endif
                                    </span>
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded-full font-medium {{ $badge }}">
                                            {{ ucfirst($chat->sentiment) }}
                                        </span>
                                        <span class="text-gray-400">
                                            {{ \Illuminate\Support\Carbon::parse($chat->sent_at)->format('H:i') }}
                                        </span>
                                    </div>
                                </div>
                                <p class="text-sm text-gray-700">{{ $chat->message }}</p>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500 text-center py-6">No chat messages yet. Start the discussion below.</p>
                        @endforelse
                    </div>

                    <form action="{{ route('classroom.sessions.chat', $session) }}" method="POST" class="p-4 border-t border-gray-200 flex gap-3">
                        @csrf
                        <input type="text" name="message" value="{{ old('message') }}" required
                               placeholder="Type a question or response (e.g. 'The explanation is very clear!' or 'I am confused about...')"
                               class="flex-1 border-gray-300 rounded-md shadow-sm text-sm" />
                        <x-primary-button>Send</x-primary-button>
                    </form>
                    <x-input-error :messages="$errors->get('message')" class="px-4 pb-3" />
                </div>

                <!-- Facial Expression Check-In Panel (1 column) -->
                <div class="space-y-6">
                    <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                        <h3 class="font-semibold text-gray-800">Facial Expression Check-In</h3>
                        <p class="text-xs text-gray-500 mt-1 mb-4">
                            Simulate a CV facial expression capture to log into this session's bimodal feed.
                        </p>

                        <form action="{{ route('classroom.sessions.face', $session) }}" method="POST" class="space-y-4">
                            @csrf
                            <div>
                                <label for="emotion" class="block text-xs font-semibold uppercase text-gray-600">Detected Emotion</label>
                                <select id="emotion" name="emotion" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm" required>
                                    @foreach (['happy', 'neutral', 'surprised', 'sad', 'angry', 'fear', 'disgust'] as $emotion)
                                        <option value="{{ $emotion }}" @selected(old('emotion', 'happy') === $emotion)>
                                            {{ ucfirst($emotion) }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('emotion')" class="mt-1" />
                            </div>

                            <div>
                                <label for="confidence" class="block text-xs font-semibold uppercase text-gray-600">Confidence (0.50 - 1.00)</label>
                                <input id="confidence" name="confidence" type="number" step="0.01" min="0.50" max="1.00"
                                       value="{{ old('confidence', '0.92') }}"
                                       class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm" />
                                <x-input-error :messages="$errors->get('confidence')" class="mt-1" />
                            </div>

                            <x-primary-button class="w-full justify-center">Log Facial Snapshot</x-primary-button>
                        </form>
                    </div>

                    <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                        <h3 class="font-semibold text-gray-800 mb-3">Your Recent Snapshots</h3>
                        <ul class="divide-y divide-gray-200 text-sm">
                            @forelse ($myFaceLogs as $log)
                                <li class="py-2 flex items-center justify-between">
                                    <span class="font-medium text-gray-800">{{ ucfirst($log->emotion) }}</span>
                                    <span class="text-xs text-gray-500">
                                        {{ number_format($log->confidence * 100, 1) }}% &middot; {{ \Illuminate\Support\Carbon::parse($log->recorded_at)->format('H:i') }}
                                    </span>
                                </li>
                            @empty
                                <li class="py-3 text-xs text-gray-500">No facial snapshots logged yet.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>