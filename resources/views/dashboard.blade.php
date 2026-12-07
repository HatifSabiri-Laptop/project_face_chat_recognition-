<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2.5">
                    <h2 class="font-bold text-2xl text-slate-900 tracking-tight">
                        Welcome back, {{ auth()->user()->name }}
                    </h2>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold capitalize bg-indigo-50 text-indigo-700 border border-indigo-100">
                        {{ $role }}
                    </span>
                </div>
                <p class="text-sm text-slate-500 mt-1">
                    Bimodal Learning Engagement Platform &middot; Real-time student emotion &amp; sentiment overview
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @if ($role === 'admin' || $role === 'lecturer')
                    <a href="{{ route('live-monitor.index') }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 text-white text-sm font-semibold rounded-xl shadow-sm hover:bg-indigo-700 transition">
                        <span class="w-2 h-2 rounded-full bg-emerald-300 animate-pulse"></span>
                        Open Live Monitor
                    </a>
                    <a href="{{ route('analytics.index') }}"
                       class="inline-flex items-center px-4 py-2.5 bg-slate-900 text-white text-sm font-semibold rounded-xl shadow-sm hover:bg-slate-800 transition">
                        View Analytics
                    </a>
                @else
                    <a href="{{ route('classroom.index') }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 text-white text-sm font-semibold rounded-xl shadow-sm hover:bg-indigo-700 transition">
                        Open Classroom &rarr;
                    </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- ================= ADMIN DASHBOARD ================= --}}
            @if ($role === 'admin')
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Users</p>
                            <span class="p-2 rounded-xl bg-indigo-50 text-indigo-600">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            </span>
                        </div>
                        <p class="text-3xl font-bold text-slate-900 mt-3">{{ $stats['users'] }}</p>
                        <a href="{{ url('/admin/users') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 mt-2 inline-block">
                            Manage users &rarr;
                        </a>
                    </div>

                    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Courses</p>
                            <span class="p-2 rounded-xl bg-emerald-50 text-emerald-600">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                            </span>
                        </div>
                        <p class="text-3xl font-bold text-slate-900 mt-3">{{ $stats['courses'] }}</p>
                        <a href="{{ route('courses.index') }}" class="text-xs font-semibold text-emerald-600 hover:text-emerald-700 mt-2 inline-block">
                            Manage courses &rarr;
                        </a>
                    </div>

                    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Active Sessions</p>
                            <span class="p-2 rounded-xl bg-sky-50 text-sky-600">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                            </span>
                        </div>
                        <p class="text-3xl font-bold text-slate-900 mt-3">{{ $stats['active_sessions'] }}</p>
                        <a href="{{ route('live-monitor.index') }}" class="text-xs font-semibold text-sky-600 hover:text-sky-700 mt-2 inline-block">
                            Launch live monitor &rarr;
                        </a>
                    </div>

                    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Student Bimodal Logs</p>
                            <span class="p-2 rounded-xl bg-amber-50 text-amber-600">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                            </span>
                        </div>
                        <p class="text-3xl font-bold text-slate-900 mt-3">{{ $stats['total_logs'] }}</p>
                        <p class="text-xs text-slate-500 mt-2">
                            {{ $stats['face_logs'] }} face &middot; {{ $stats['chat_logs'] }} chat
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="font-bold text-slate-900">Active Learning Sessions</h3>
                            <a href="{{ route('courses.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">All courses</a>
                        </div>
                        <ul class="divide-y divide-slate-100 text-sm">
                            @forelse ($activeSessions as $session)
                                <li class="py-3.5 flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-slate-900 truncate">{{ $session->title }}</p>
                                        <p class="text-xs text-slate-500 mt-0.5">
                                            {{ $session->course->code }} &middot; {{ $session->course->lecturer->name }}
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <a href="{{ route('live-monitor.index', $session) }}"
                                           class="px-3 py-1.5 bg-indigo-50 text-indigo-700 text-xs font-semibold rounded-lg hover:bg-indigo-100 transition">
                                            Monitor
                                        </a>
                                        <a href="{{ route('analytics.index', ['session_id' => $session->id]) }}"
                                           class="px-3 py-1.5 bg-slate-100 text-slate-700 text-xs font-semibold rounded-lg hover:bg-slate-200 transition">
                                            Analytics
                                        </a>
                                    </div>
                                </li>
                            @empty
                                <li class="py-6 text-center text-slate-400">No active sessions right now.</li>
                            @endforelse
                        </ul>
                    </div>

                    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="font-bold text-rose-700">Recent Disengagement Alerts</h3>
                            <a href="{{ route('analytics.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">Full report</a>
                        </div>
                        <ul class="divide-y divide-slate-100 text-sm">
                            @forelse ($recentNegativeChats as $chat)
                                <li class="py-3.5">
                                    <div class="flex justify-between gap-2 text-xs">
                                        <span class="font-semibold text-slate-900">{{ $chat->user->name }}</span>
                                        <span class="text-slate-400">
                                            {{ $chat->learningSession->title }} &middot; {{ \Illuminate\Support\Carbon::parse($chat->sent_at)->diffForHumans() }}
                                        </span>
                                    </div>
                                    <p class="text-slate-700 mt-1.5 bg-rose-50/70 border border-rose-100 rounded-lg px-3 py-2 text-xs">
                                        &ldquo;{{ $chat->message }}&rdquo;
                                    </p>
                                </li>
                            @empty
                                <li class="py-6 text-center text-slate-400">No negative chat alerts recorded yet.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>

            {{-- ================= LECTURER DASHBOARD ================= --}}
            @elseif ($role === 'lecturer')
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">My Courses</p>
                        <p class="text-3xl font-bold text-slate-900 mt-3">{{ $stats['courses'] }}</p>
                        <a href="{{ route('courses.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline mt-2 inline-block">
                            Manage courses &rarr;
                        </a>
                    </div>

                    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Active Sessions</p>
                        <p class="text-3xl font-bold text-emerald-600 mt-3">{{ $stats['active_sessions'] }}</p>
                        <a href="{{ route('live-monitor.index') }}" class="text-xs font-semibold text-emerald-600 hover:underline mt-2 inline-block">
                            Open Live Monitor &rarr;
                        </a>
                    </div>

                    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Student Facial Logs</p>
                        <p class="text-3xl font-bold text-slate-900 mt-3">{{ $stats['face_logs'] }}</p>
                        <p class="text-xs text-slate-500 mt-2">Across your sessions</p>
                    </div>

                    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Student Chat Logs</p>
                        <p class="text-3xl font-bold text-slate-900 mt-3">{{ $stats['chat_logs'] }}</p>
                        <p class="text-xs text-slate-500 mt-2">Sentiment polarity entries</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="font-bold text-slate-900">Active &amp; Upcoming Sessions</h3>
                            <a href="{{ route('courses.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">Manage all</a>
                        </div>
                        <ul class="divide-y divide-slate-100 text-sm">
                            @forelse ($activeSessions as $session)
                                <li class="py-3.5 flex items-center justify-between gap-3">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="font-semibold text-slate-900">{{ $session->title }}</span>
                                            <span class="px-2 py-0.5 text-xs font-semibold rounded-full {{ $session->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-sky-100 text-sky-800' }}">
                                                {{ ucfirst($session->status) }}
                                            </span>
                                        </div>
                                        <p class="text-xs text-slate-500 mt-0.5">{{ $session->course->code }} &mdash; {{ $session->course->title }}</p>
                                    </div>
                                    @if ($session->status === 'active')
                                        <a href="{{ route('live-monitor.index', $session) }}"
                                           class="px-3.5 py-1.5 bg-indigo-600 text-white text-xs font-semibold rounded-lg hover:bg-indigo-700 shrink-0 transition">
                                            Monitor Live
                                        </a>
                                    @endif
                                </li>
                            @empty
                                <li class="py-6 text-center text-slate-400">No active or scheduled sessions.</li>
                            @endforelse
                        </ul>
                    </div>

                    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="font-bold text-rose-700">Student Confusion &amp; Negative Alerts</h3>
                            <a href="{{ route('analytics.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">Analytics</a>
                        </div>
                        <ul class="divide-y divide-slate-100 text-sm">
                            @forelse ($recentNegativeChats as $chat)
                                <li class="py-3.5">
                                    <div class="flex justify-between text-xs">
                                        <span class="font-semibold text-slate-900">{{ $chat->user->name }}</span>
                                        <span class="text-slate-400">{{ $chat->learningSession->title }}</span>
                                    </div>
                                    <p class="text-slate-700 mt-1.5 bg-rose-50/70 border border-rose-100 rounded-lg px-3 py-2 text-xs">
                                        &ldquo;{{ $chat->message }}&rdquo;
                                    </p>
                                </li>
                            @empty
                                <li class="py-6 text-center text-slate-400">No disengagement alerts in your classes.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>

            {{-- ================= STUDENT DASHBOARD ================= --}}
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Live Sessions Now</p>
                        <p class="text-3xl font-bold text-indigo-600 mt-3">{{ $stats['active_sessions'] }}</p>
                        <a href="{{ route('classroom.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline mt-2 inline-block">
                            Go to classroom &rarr;
                        </a>
                    </div>

                    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Your Facial Snapshots</p>
                        <p class="text-3xl font-bold text-slate-900 mt-3">{{ $stats['my_face_logs'] }}</p>
                        <p class="text-xs text-slate-500 mt-2">Logged via browser AI</p>
                    </div>

                    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Your Chat Messages</p>
                        <p class="text-3xl font-bold text-slate-900 mt-3">{{ $stats['my_chat_logs'] }}</p>
                        <p class="text-xs text-slate-500 mt-2">Participations sent</p>
                    </div>

                    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Latest Expression</p>
                        <p class="text-2xl font-bold text-slate-900 mt-3">{{ $stats['latest_emotion'] }}</p>
                        <p class="text-xs text-slate-500 mt-2">Most recent detection</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm">
                        <h3 class="font-bold text-slate-900 mb-4">Available Learning Sessions</h3>
                        <ul class="divide-y divide-slate-100 text-sm">
                            @forelse ($activeSessions as $session)
                                <li class="py-3.5 flex items-center justify-between gap-3">
                                    <div>
                                        <p class="font-semibold text-slate-900">{{ $session->title }}</p>
                                        <p class="text-xs text-slate-500 mt-0.5">
                                            {{ $session->course->code }} &middot; {{ $session->course->lecturer->name }}
                                        </p>
                                    </div>
                                    @if ($session->status === 'active')
                                        <a href="{{ route('classroom.sessions.show', $session) }}"
                                           class="px-3.5 py-1.5 bg-indigo-600 text-white text-xs font-semibold rounded-lg hover:bg-indigo-700 shrink-0 transition">
                                            Join Live &rarr;
                                        </a>
                                    @else
                                        <span class="px-3 py-1.5 bg-slate-100 text-slate-400 text-xs font-semibold rounded-lg shrink-0">
                                            Scheduled
                                        </span>
                                    @endif
                                </li>
                            @empty
                                <li class="py-6 text-center text-slate-400">No active or upcoming sessions right now.</li>
                            @endforelse
                        </ul>
                    </div>

                    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm">
                        <h3 class="font-bold text-slate-900 mb-4">Your Recent Chat Activity</h3>
                        <ul class="divide-y divide-slate-100 text-sm">
                            @forelse ($myRecentChats as $chat)
                                @php
                                    $badge = match ($chat->sentiment) {
                                        'positive' => 'bg-emerald-100 text-emerald-800',
                                        'negative' => 'bg-rose-100 text-rose-800',
                                        default => 'bg-slate-100 text-slate-700',
                                    };
                                @endphp
                                <li class="py-3.5">
                                    <div class="flex items-center justify-between text-xs mb-1.5">
                                        <span class="text-slate-500 font-medium">{{ $chat->learningSession->title }}</span>
                                        <span class="px-2 py-0.5 rounded-full font-semibold {{ $badge }}">
                                            {{ ucfirst($chat->sentiment) }}
                                        </span>
                                    </div>
                                    <p class="text-slate-800">{{ $chat->message }}</p>
                                </li>
                            @empty
                                <li class="py-6 text-center text-slate-400">You haven't sent any session chat messages yet.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>