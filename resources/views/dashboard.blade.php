<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Welcome back, {{ auth()->user()->name }}
                </h2>
                <p class="text-sm text-gray-500">
                    Role: <span class="font-medium capitalize text-indigo-600">{{ $role }}</span> &middot; Bimodal Learning Engagement Platform
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($role === 'admin' || $role === 'lecturer')
                    <a href="{{ route('live-monitor.index') }}"
                       class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700">
                        Open Live Monitor
                    </a>
                    <a href="{{ route('analytics.index') }}"
                       class="inline-flex items-center px-4 py-2 bg-gray-800 text-white text-sm font-medium rounded-md hover:bg-gray-900">
                        View Analytics
                    </a>
                @else
                    <a href="{{ route('classroom.index') }}"
                       class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700">
                        Open Classroom
                    </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- ================= ADMIN DASHBOARD ================= --}}
            @if ($role === 'admin')
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white p-5 shadow-sm sm:rounded-lg border-l-4 border-indigo-600">
                        <p class="text-xs font-semibold uppercase text-gray-500">Total Users</p>
                        <p class="text-3xl font-bold text-gray-900 mt-1">{{ $stats['users'] }}</p>
                        <a href="{{ url('/admin/users') }}" class="text-xs text-indigo-600 hover:underline mt-1 inline-block">
                            Manage users &rarr;
                        </a>
                    </div>

                    <div class="bg-white p-5 shadow-sm sm:rounded-lg border-l-4 border-emerald-500">
                        <p class="text-xs font-semibold uppercase text-gray-500">Courses</p>
                        <p class="text-3xl font-bold text-gray-900 mt-1">{{ $stats['courses'] }}</p>
                        <a href="{{ route('courses.index') }}" class="text-xs text-emerald-600 hover:underline mt-1 inline-block">
                            Manage courses &rarr;
                        </a>
                    </div>

                    <div class="bg-white p-5 shadow-sm sm:rounded-lg border-l-4 border-sky-500">
                        <p class="text-xs font-semibold uppercase text-gray-500">Active Sessions</p>
                        <p class="text-3xl font-bold text-gray-900 mt-1">{{ $stats['active_sessions'] }}</p>
                        <a href="{{ route('live-monitor.index') }}" class="text-xs text-sky-600 hover:underline mt-1 inline-block">
                            Launch live monitor &rarr;
                        </a>
                    </div>

                    <div class="bg-white p-5 shadow-sm sm:rounded-lg border-l-4 border-amber-500">
                        <p class="text-xs font-semibold uppercase text-gray-500">Total Bimodal Logs</p>
                        <p class="text-3xl font-bold text-gray-900 mt-1">{{ $stats['total_logs'] }}</p>
                        <p class="text-xs text-gray-500 mt-1">
                            {{ $stats['face_logs'] }} face &middot; {{ $stats['chat_logs'] }} chat
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="font-semibold text-gray-800">Active Learning Sessions</h3>
                            <a href="{{ route('courses.index') }}" class="text-xs text-indigo-600 hover:underline">All courses</a>
                        </div>
                        <ul class="divide-y divide-gray-200 text-sm">
                            @forelse ($activeSessions as $session)
                                <li class="py-3 flex items-center justify-between gap-3">
                                    <div>
                                        <p class="font-medium text-gray-900">{{ $session->title }}</p>
                                        <p class="text-xs text-gray-500">
                                            {{ $session->course->code }} &middot; {{ $session->course->lecturer->name }}
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <a href="{{ route('live-monitor.index', $session) }}"
                                           class="px-3 py-1.5 bg-indigo-50 text-indigo-700 text-xs font-medium rounded hover:bg-indigo-100">
                                            Monitor
                                        </a>
                                        <a href="{{ route('analytics.index', ['session_id' => $session->id]) }}"
                                           class="px-3 py-1.5 bg-gray-100 text-gray-700 text-xs font-medium rounded hover:bg-gray-200">
                                            Analytics
                                        </a>
                                    </div>
                                </li>
                            @empty
                                <li class="py-4 text-gray-500">No active sessions right now.</li>
                            @endforelse
                        </ul>
                    </div>

                    <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="font-semibold text-red-700">Recent Disengagement Chat Alerts</h3>
                            <a href="{{ route('analytics.index') }}" class="text-xs text-indigo-600 hover:underline">Full report</a>
                        </div>
                        <ul class="divide-y divide-gray-200 text-sm">
                            @forelse ($recentNegativeChats as $chat)
                                <li class="py-3">
                                    <div class="flex justify-between text-xs">
                                        <span class="font-semibold text-gray-900">{{ $chat->user->name }}</span>
                                        <span class="text-gray-400">
                                            {{ $chat->learningSession->title }} &middot; {{ \Illuminate\Support\Carbon::parse($chat->sent_at)->diffForHumans() }}
                                        </span>
                                    </div>
                                    <p class="text-gray-700 mt-1">"{{ $chat->message }}"</p>
                                </li>
                            @empty
                                <li class="py-4 text-gray-500">No negative chat alerts recorded yet.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>

            {{-- ================= LECTURER DASHBOARD ================= --}}
            @elseif ($role === 'lecturer')
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white p-5 shadow-sm sm:rounded-lg border-l-4 border-indigo-600">
                        <p class="text-xs font-semibold uppercase text-gray-500">My Courses</p>
                        <p class="text-3xl font-bold text-gray-900 mt-1">{{ $stats['courses'] }}</p>
                        <a href="{{ route('courses.index') }}" class="text-xs text-indigo-600 hover:underline mt-1 inline-block">
                            Manage courses &rarr;
                        </a>
                    </div>

                    <div class="bg-white p-5 shadow-sm sm:rounded-lg border-l-4 border-emerald-500">
                        <p class="text-xs font-semibold uppercase text-gray-500">Active Sessions</p>
                        <p class="text-3xl font-bold text-gray-900 mt-1">{{ $stats['active_sessions'] }}</p>
                        <a href="{{ route('live-monitor.index') }}" class="text-xs text-emerald-600 hover:underline mt-1 inline-block">
                            Open Live Monitor &rarr;
                        </a>
                    </div>

                    <div class="bg-white p-5 shadow-sm sm:rounded-lg border-l-4 border-sky-500">
                        <p class="text-xs font-semibold uppercase text-gray-500">Facial Logs Collected</p>
                        <p class="text-3xl font-bold text-gray-900 mt-1">{{ $stats['face_logs'] }}</p>
                        <p class="text-xs text-gray-500 mt-1">Across your sessions</p>
                    </div>

                    <div class="bg-white p-5 shadow-sm sm:rounded-lg border-l-4 border-amber-500">
                        <p class="text-xs font-semibold uppercase text-gray-500">Chat Messages Analyzed</p>
                        <p class="text-3xl font-bold text-gray-900 mt-1">{{ $stats['chat_logs'] }}</p>
                        <p class="text-xs text-gray-500 mt-1">Sentiment polarity logs</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="font-semibold text-gray-800">Active &amp; Upcoming Sessions</h3>
                            <a href="{{ route('courses.index') }}" class="text-xs text-indigo-600 hover:underline">Manage all</a>
                        </div>
                        <ul class="divide-y divide-gray-200 text-sm">
                            @forelse ($activeSessions as $session)
                                <li class="py-3 flex items-center justify-between gap-3">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="font-medium text-gray-900">{{ $session->title }}</span>
                                            <span class="px-2 py-0.5 text-xs rounded-full {{ $session->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800' }}">
                                                {{ ucfirst($session->status) }}
                                            </span>
                                        </div>
                                        <p class="text-xs text-gray-500 mt-0.5">{{ $session->course->code }} &mdash; {{ $session->course->title }}</p>
                                    </div>
                                    @if ($session->status === 'active')
                                        <a href="{{ route('live-monitor.index', $session) }}"
                                           class="px-3 py-1.5 bg-indigo-600 text-white text-xs font-medium rounded hover:bg-indigo-700 shrink-0">
                                            Monitor Live
                                        </a>
                                    @endif
                                </li>
                            @empty
                                <li class="py-4 text-gray-500">No active or scheduled sessions.</li>
                            @endforelse
                        </ul>
                    </div>

                    <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="font-semibold text-red-700">Student Confusion &amp; Negative Alerts</h3>
                            <a href="{{ route('analytics.index') }}" class="text-xs text-indigo-600 hover:underline">Analytics</a>
                        </div>
                        <ul class="divide-y divide-gray-200 text-sm">
                            @forelse ($recentNegativeChats as $chat)
                                <li class="py-3">
                                    <div class="flex justify-between text-xs">
                                        <span class="font-semibold text-gray-900">{{ $chat->user->name }}</span>
                                        <span class="text-gray-400">{{ $chat->learningSession->title }}</span>
                                    </div>
                                    <p class="text-gray-700 mt-1">"{{ $chat->message }}"</p>
                                </li>
                            @empty
                                <li class="py-4 text-gray-500">No disengagement alerts in your classes.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>

            {{-- ================= STUDENT DASHBOARD ================= --}}
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white p-5 shadow-sm sm:rounded-lg border-l-4 border-indigo-600">
                        <p class="text-xs font-semibold uppercase text-gray-500">Live Sessions Now</p>
                        <p class="text-3xl font-bold text-indigo-700 mt-1">{{ $stats['active_sessions'] }}</p>
                        <a href="{{ route('classroom.index') }}" class="text-xs text-indigo-600 hover:underline mt-1 inline-block">
                            Go to classroom &rarr;
                        </a>
                    </div>

                    <div class="bg-white p-5 shadow-sm sm:rounded-lg border-l-4 border-emerald-500">
                        <p class="text-xs font-semibold uppercase text-gray-500">Your Facial Snapshots</p>
                        <p class="text-3xl font-bold text-gray-900 mt-1">{{ $stats['my_face_logs'] }}</p>
                        <p class="text-xs text-gray-500 mt-1">Logged via webcam</p>
                    </div>

                    <div class="bg-white p-5 shadow-sm sm:rounded-lg border-l-4 border-sky-500">
                        <p class="text-xs font-semibold uppercase text-gray-500">Your Chat Messages</p>
                        <p class="text-3xl font-bold text-gray-900 mt-1">{{ $stats['my_chat_logs'] }}</p>
                        <p class="text-xs text-gray-500 mt-1">Participations sent</p>
                    </div>

                    <div class="bg-white p-5 shadow-sm sm:rounded-lg border-l-4 border-amber-500">
                        <p class="text-xs font-semibold uppercase text-gray-500">Latest Expression</p>
                        <p class="text-2xl font-bold text-gray-900 mt-1">{{ $stats['latest_emotion'] }}</p>
                        <p class="text-xs text-gray-500 mt-1">Most recent detection</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                        <h3 class="font-semibold text-gray-800 mb-4">Available Learning Sessions</h3>
                        <ul class="divide-y divide-gray-200 text-sm">
                            @forelse ($activeSessions as $session)
                                <li class="py-3 flex items-center justify-between gap-3">
                                    <div>
                                        <p class="font-medium text-gray-900">{{ $session->title }}</p>
                                        <p class="text-xs text-gray-500">
                                            {{ $session->course->code }} &middot; {{ $session->course->lecturer->name }}
                                        </p>
                                    </div>
                                    @if ($session->status === 'active')
                                        <a href="{{ route('classroom.sessions.show', $session) }}"
                                           class="px-3 py-1.5 bg-indigo-600 text-white text-xs font-medium rounded hover:bg-indigo-700 shrink-0">
                                            Join Live &rarr;
                                        </a>
                                    @else
                                        <span class="px-3 py-1.5 bg-gray-100 text-gray-400 text-xs font-medium rounded shrink-0">
                                            Scheduled
                                        </span>
                                    @endif
                                </li>
                            @empty
                                <li class="py-4 text-gray-500">No active or upcoming sessions right now.</li>
                            @endforelse
                        </ul>
                    </div>

                    <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                        <h3 class="font-semibold text-gray-800 mb-4">Your Recent Chat Activity</h3>
                        <ul class="divide-y divide-gray-200 text-sm">
                            @forelse ($myRecentChats as $chat)
                                @php
                                    $badge = match ($chat->sentiment) {
                                        'positive' => 'bg-emerald-100 text-emerald-800',
                                        'negative' => 'bg-red-100 text-red-800',
                                        default => 'bg-gray-100 text-gray-700',
                                    };
                                @endphp
                                <li class="py-3">
                                    <div class="flex items-center justify-between text-xs mb-1">
                                        <span class="text-gray-500">{{ $chat->learningSession->title }}</span>
                                        <span class="px-2 py-0.5 rounded-full font-medium {{ $badge }}">
                                            {{ ucfirst($chat->sentiment) }}
                                        </span>
                                    </div>
                                    <p class="text-gray-800">{{ $chat->message }}</p>
                                </li>
                            @empty
                                <li class="py-4 text-gray-500">You haven't sent any session chat messages yet.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>