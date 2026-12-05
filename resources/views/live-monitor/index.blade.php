<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Live Bimodal Session Monitor
                </h2>
                <p class="text-sm text-gray-500">
                    Real-time student facial expression telemetry and chat sentiment &mdash; companion view for Zoom / Google Meet
                </p>
            </div>

            @if ($activeSessions->isNotEmpty())
                <div class="flex items-center gap-2">
                    <label for="sessionSwitcher" class="text-xs font-semibold uppercase text-gray-500">Active Session:</label>
                    <select id="sessionSwitcher"
                            onchange="if (this.value) window.location.href = this.value"
                            class="border-gray-300 rounded-md shadow-sm text-sm">
                        @foreach ($activeSessions as $active)
                            <option value="{{ route('live-monitor.index', $active) }}"
                                    @selected($session && $session->id === $active->id)>
                                {{ $active->course->code }} &mdash; {{ $active->title }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (! $session)
                <div class="bg-white p-8 shadow-sm sm:rounded-lg text-center space-y-3">
                    <p class="text-gray-700 font-medium">No active learning sessions found.</p>
                    <p class="text-sm text-gray-500">Set a session's status to <strong>Active</strong> inside Courses to start live monitoring.</p>
                    <a href="{{ route('courses.index') }}"
                       class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700">
                        Manage Courses &amp; Sessions
                    </a>
                </div>
            @else
                <!-- Live KPI Row (Student Telemetry Only) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white p-5 shadow-sm sm:rounded-lg border-l-4 border-indigo-600">
                        <p class="text-xs font-semibold uppercase text-gray-500">Class Bimodal Engagement</p>
                        <p id="stat-bimodal" class="text-3xl font-bold text-indigo-700 mt-1">{{ $initialStats['bimodal_score'] }}%</p>
                        <p id="stat-subscores" class="text-xs text-gray-500 mt-1">
                            Face: {{ $initialStats['face_score'] }}% &middot; Chat: {{ $initialStats['chat_score'] }}%
                        </p>
                    </div>

                    <div class="bg-white p-5 shadow-sm sm:rounded-lg border-l-4 border-emerald-500">
                        <p class="text-xs font-semibold uppercase text-gray-500">Student Facial Logs</p>
                        <p id="stat-face-count" class="text-3xl font-bold text-gray-900 mt-1">{{ $initialStats['total_face_logs'] }}</p>
                        <p class="text-xs text-gray-500 mt-1">Session #{{ $session->id }} &middot; Students only</p>
                    </div>

                    <div class="bg-white p-5 shadow-sm sm:rounded-lg border-l-4 border-sky-500">
                        <p class="text-xs font-semibold uppercase text-gray-500">Student Chat Messages</p>
                        <p id="stat-chat-count" class="text-3xl font-bold text-gray-900 mt-1">{{ $initialStats['total_chat_logs'] }}</p>
                        <p id="stat-sentiments" class="text-xs text-gray-500 mt-1">
                            +{{ $initialStats['sentiments']['positive'] }} / ={{ $initialStats['sentiments']['neutral'] }} / -{{ $initialStats['sentiments']['negative'] }}
                        </p>
                    </div>

                    <div class="bg-white p-5 shadow-sm sm:rounded-lg border-l-4 border-amber-500">
                        <p class="text-xs font-semibold uppercase text-gray-500">Students Monitored</p>
                        <p id="stat-students-online" class="text-3xl font-bold text-gray-900 mt-1">
                            {{ $initialStats['students_online'] }} / {{ $initialStats['students_monitored'] }}
                        </p>
                        <p id="stat-students-alert" class="text-xs text-gray-500 mt-1">
                            Active now &middot; {{ $initialStats['students_alert'] }} negative alert(s)
                        </p>
                    </div>
                </div>

                <!-- Main Grid: Student Live Status Grid + Class Chat Feed -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Left: Per-Student Live Facial Expression Grid -->
                    <div class="bg-white p-6 shadow-sm sm:rounded-lg space-y-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="font-semibold text-gray-800">Student Live Facial Status</h3>
                                <p class="text-xs text-gray-500">Auto-updates every 3s from student webcams (privacy-preserving telemetry)</p>
                            </div>
                            <span class="inline-flex items-center gap-1.5 text-xs px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 font-medium">
                                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                Live Polling
                            </span>
                        </div>

                        <div id="student-status-grid" class="grid grid-cols-1 sm:grid-cols-2 gap-3 max-h-80 overflow-y-auto pr-1">
                            @forelse ($initialStats['student_statuses'] as $student)
                                @php
                                    $cardBorder = $student['is_alert']
                                        ? 'border-red-300 bg-red-50/60'
                                        : ($student['is_online'] ? 'border-emerald-200 bg-emerald-50/40' : 'border-gray-200 bg-gray-50');
                                    $emoBadge = match ($student['emotion']) {
                                        'happy', 'surprised' => 'bg-emerald-100 text-emerald-800',
                                        'neutral' => 'bg-gray-100 text-gray-700',
                                        default => 'bg-red-100 text-red-800',
                                    };
                                @endphp
                                <div class="p-3.5 rounded-lg border {{ $cardBorder }}">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $student['is_online'] ? 'bg-emerald-500' : 'bg-gray-300' }}"></span>
                                            <span class="font-semibold text-sm text-gray-900 truncate">{{ $student['user_name'] }}</span>
                                        </div>
                                        <span class="px-2 py-0.5 text-xs rounded-full font-medium shrink-0 {{ $emoBadge }}">
                                            {{ ucfirst($student['emotion']) }} {{ $student['confidence'] }}%
                                        </span>
                                    </div>
                                    <div class="flex items-center justify-between text-xs text-gray-500 mt-2">
                                        <span>{{ $student['total_logs'] }} snapshots</span>
                                        <span>{{ $student['last_seen'] }}</span>
                                    </div>
                                </div>
                            @empty
                                <div class="col-span-full py-10 text-center text-sm text-gray-500">
                                    Waiting for students to open their webcam in Classroom...
                                </div>
                            @endforelse
                        </div>

                        <!-- Class Emotion Breakdown Pills -->
                        <div class="pt-2 border-t border-gray-100">
                            <p class="text-xs font-semibold uppercase text-gray-400 mb-2">Class Emotion Distribution</p>
                            <div class="grid grid-cols-4 sm:grid-cols-7 gap-2 text-center text-xs">
                                @foreach (['happy', 'neutral', 'surprised', 'sad', 'angry', 'fear', 'disgust'] as $emo)
                                    <div class="p-2 bg-gray-50 rounded border border-gray-100">
                                        <div class="text-gray-500 capitalize">{{ $emo }}</div>
                                        <div id="emo-{{ $emo }}" class="font-bold text-gray-900 mt-0.5">
                                            {{ $initialStats['emotions'][$emo] }}
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Right: Live Chat Sentiment Feed -->
                    <div class="bg-white shadow-sm sm:rounded-lg flex flex-col">
                        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                            <div>
                                <h3 class="font-semibold text-gray-800">Live Class Chat &amp; Student Sentiment</h3>
                                <p class="text-xs text-gray-500">Lecturer replies are excluded from student sentiment scores</p>
                            </div>
                            <a href="{{ route('analytics.index', ['session_id' => $session->id]) }}"
                               class="text-xs font-medium text-indigo-600 hover:underline">
                                Open Full Analytics &rarr;
                            </a>
                        </div>

                        <div id="chat-feed" class="p-6 space-y-3 h-80 overflow-y-auto flex-1">
                            @forelse ($initialStats['recent_chats'] as $chat)
                                @php
                                    $badge = $chat['is_staff']
                                        ? 'bg-indigo-100 text-indigo-800'
                                        : match ($chat['sentiment']) {
                                            'positive' => 'bg-emerald-100 text-emerald-800',
                                            'negative' => 'bg-red-100 text-red-800',
                                            default => 'bg-gray-100 text-gray-700',
                                        };
                                @endphp
                                <div class="p-3 rounded-lg {{ $chat['is_staff'] ? 'bg-indigo-50 border border-indigo-100' : 'bg-gray-50 border border-gray-100' }}">
                                    <div class="flex items-center justify-between text-xs mb-1">
                                        <span class="font-semibold text-gray-800">{{ $chat['user_name'] }}</span>
                                        <div class="flex items-center gap-2">
                                            <span class="px-2 py-0.5 rounded-full font-medium {{ $badge }}">
                                                @if ($chat['is_staff'])
                                                    Lecturer Reply
                                                @else
                                                    {{ ucfirst($chat['sentiment']) }} ({{ $chat['confidence'] }}%)
                                                @endif
                                            </span>
                                            <span class="text-gray-400">{{ $chat['time'] }}</span>
                                        </div>
                                    </div>
                                    <p class="text-sm text-gray-700">{{ $chat['message'] }}</p>
                                </div>
                            @empty
                                <p class="text-sm text-gray-500 text-center py-6">No chat messages yet.</p>
                            @endforelse
                        </div>

                        <form id="live-chat-form" class="p-4 border-t border-gray-200 flex gap-3">
                            <input id="live-chat-input" type="text" required maxlength="1000"
                                   placeholder="Reply to students (unscored)..."
                                   class="flex-1 border-gray-300 rounded-md shadow-sm text-sm" />
                            <x-primary-button id="live-chat-submit">Reply</x-primary-button>
                        </form>
                    </div>
                </div>

                <script>
                    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                    const CHAT_URL = "{{ route('live-monitor.chat', $session) }}";
                    const STATS_URL = "{{ route('live-monitor.stats', $session) }}";

                    function escapeHtml(str) {
                        const div = document.createElement('div');
                        div.textContent = str;
                        return div.innerHTML;
                    }

                    function updateStatsUI(stats) {
                        document.getElementById('stat-bimodal').textContent = `${stats.bimodal_score}%`;
                        document.getElementById('stat-subscores').textContent =
                            `Face: ${stats.face_score}% · Chat: ${stats.chat_score}%`;
                        document.getElementById('stat-face-count').textContent = stats.total_face_logs;
                        document.getElementById('stat-chat-count').textContent = stats.total_chat_logs;
                        document.getElementById('stat-sentiments').textContent =
                            `+${stats.sentiments.positive} / =${stats.sentiments.neutral} / -${stats.sentiments.negative}`;
                        document.getElementById('stat-students-online').textContent =
                            `${stats.students_online} / ${stats.students_monitored}`;
                        document.getElementById('stat-students-alert').textContent =
                            `Active now · ${stats.students_alert} negative alert(s)`;

                        Object.entries(stats.emotions).forEach(([emo, count]) => {
                            const el = document.getElementById(`emo-${emo}`);
                            if (el) el.textContent = count;
                        });

                        const grid = document.getElementById('student-status-grid');
                        if (!stats.student_statuses.length) {
                            grid.innerHTML = '<div class="col-span-full py-10 text-center text-sm text-gray-500">Waiting for students to open their webcam in Classroom...</div>';
                        } else {
                            grid.innerHTML = stats.student_statuses.map(student => {
                                const cardBorder = student.is_alert
                                    ? 'border-red-300 bg-red-50/60'
                                    : (student.is_online ? 'border-emerald-200 bg-emerald-50/40' : 'border-gray-200 bg-gray-50');
                                const dotColor = student.is_online ? 'bg-emerald-500' : 'bg-gray-300';
                                const emoBadge = (student.emotion === 'happy' || student.emotion === 'surprised')
                                    ? 'bg-emerald-100 text-emerald-800'
                                    : (student.emotion === 'neutral' ? 'bg-gray-100 text-gray-700' : 'bg-red-100 text-red-800');
                                const emoLabel = student.emotion.charAt(0).toUpperCase() + student.emotion.slice(1);

                                return `
                                    <div class="p-3.5 rounded-lg border ${cardBorder}">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <span class="w-2.5 h-2.5 rounded-full shrink-0 ${dotColor}"></span>
                                                <span class="font-semibold text-sm text-gray-900 truncate">${escapeHtml(student.user_name)}</span>
                                            </div>
                                            <span class="px-2 py-0.5 text-xs rounded-full font-medium shrink-0 ${emoBadge}">
                                                ${emoLabel} ${student.confidence}%
                                            </span>
                                        </div>
                                        <div class="flex items-center justify-between text-xs text-gray-500 mt-2">
                                            <span>${student.total_logs} snapshots</span>
                                            <span>${escapeHtml(student.last_seen)}</span>
                                        </div>
                                    </div>
                                `;
                            }).join('');
                        }

                        const chatFeed = document.getElementById('chat-feed');
                        if (!stats.recent_chats.length) {
                            chatFeed.innerHTML = '<p class="text-sm text-gray-500 text-center py-6">No chat messages yet.</p>';
                            return;
                        }

                        const wasAtBottom = chatFeed.scrollHeight - chatFeed.scrollTop - chatFeed.clientHeight < 60;
                        chatFeed.innerHTML = stats.recent_chats.map(chat => {
                            const boxClass = chat.is_staff
                                ? 'bg-indigo-50 border border-indigo-100'
                                : 'bg-gray-50 border border-gray-100';
                            const badge = chat.is_staff
                                ? 'bg-indigo-100 text-indigo-800'
                                : (chat.sentiment === 'positive'
                                    ? 'bg-emerald-100 text-emerald-800'
                                    : (chat.sentiment === 'negative' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-700'));
                            const badgeText = chat.is_staff
                                ? 'Lecturer Reply'
                                : `${chat.sentiment.charAt(0).toUpperCase() + chat.sentiment.slice(1)} (${chat.confidence}%)`;

                            return `
                                <div class="p-3 rounded-lg ${boxClass}">
                                    <div class="flex items-center justify-between text-xs mb-1">
                                        <span class="font-semibold text-gray-800">${escapeHtml(chat.user_name)}</span>
                                        <div class="flex items-center gap-2">
                                            <span class="px-2 py-0.5 rounded-full font-medium ${badge}">${badgeText}</span>
                                            <span class="text-gray-400">${escapeHtml(chat.time)}</span>
                                        </div>
                                    </div>
                                    <p class="text-sm text-gray-700">${escapeHtml(chat.message)}</p>
                                </div>
                            `;
                        }).join('');

                        if (wasAtBottom) {
                            chatFeed.scrollTop = chatFeed.scrollHeight;
                        }
                    }

                    async function pollStats() {
                        try {
                            const res = await fetch(STATS_URL, { headers: { 'Accept': 'application/json' } });
                            if (res.ok) {
                                updateStatsUI(await res.json());
                            }
                        } catch (_) {}
                    }

                    setInterval(pollStats, 3000);

                    document.getElementById('live-chat-form').addEventListener('submit', async (e) => {
                        e.preventDefault();
                        const input = document.getElementById('live-chat-input');
                        const msg = input.value.trim();
                        if (!msg) return;

                        input.disabled = true;
                        try {
                            const res = await fetch(CHAT_URL, {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': csrfToken,
                                    'Accept': 'application/json',
                                    'Content-Type': 'application/json',
                                },
                                body: JSON.stringify({ message: msg }),
                            });

                            if (res.ok) {
                                const data = await res.json();
                                input.value = '';
                                updateStatsUI(data.stats);
                            } else if (res.status === 419) {
                                alert('Session expired (419). Please refresh the page.');
                            } else {
                                const err = await res.json().catch(() => ({}));
                                alert(`Reply failed (HTTP ${res.status}): ${err.message || 'Check server logs.'}`);
                            }
                        } catch (err) {
                            alert(`Network error: ${err.message}`);
                        } finally {
                            input.disabled = false;
                            input.focus();
                        }
                    });
                </script>
            @endif
        </div>
    </div>
</x-app-layout>