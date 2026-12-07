<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2.5">
                    <h2 class="font-bold text-2xl text-slate-900 tracking-tight">
                        Live Bimodal Session Monitor
                    </h2>
                    @if ($session)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            Live
                        </span>
                    @endif
                </div>
                <p class="text-sm text-slate-500 mt-1">
                    Real-time student facial expression telemetry and chat sentiment &mdash; companion view for Zoom / Google Meet
                </p>
            </div>

            @if ($activeSessions->isNotEmpty())
                <div class="flex items-center gap-2.5 bg-slate-50 px-3.5 py-2 rounded-xl border border-slate-200">
                    <label for="sessionSwitcher" class="text-xs font-bold uppercase tracking-wider text-slate-500 shrink-0">
                        Active Session:
                    </label>
                    <select id="sessionSwitcher"
                            onchange="if (this.value) window.location.href = this.value"
                            class="border-slate-200 bg-white rounded-lg shadow-sm text-sm font-medium text-slate-800 focus:border-indigo-500 focus:ring-indigo-500">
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
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (! $session)
                <div class="bg-white p-10 rounded-2xl border border-slate-200/80 shadow-sm text-center space-y-3">
                    <p class="text-lg font-bold text-slate-800">No active learning sessions found.</p>
                    <p class="text-sm text-slate-500 max-w-md mx-auto">
                        Set a session's status to <strong>Active</strong> inside Courses to start live student monitoring.
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('courses.index') }}"
                           class="inline-flex items-center px-5 py-2.5 bg-indigo-600 text-white text-sm font-semibold rounded-xl shadow-sm hover:bg-indigo-700 transition">
                            Manage Courses &amp; Sessions &rarr;
                        </a>
                    </div>
                </div>
            @else
                <!-- Live KPI Row (Student Telemetry Only) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Class Bimodal Index</p>
                            <span class="p-2 rounded-xl bg-indigo-50 text-indigo-600">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            </span>
                        </div>
                        <p id="stat-bimodal" class="text-3xl font-bold text-indigo-600 mt-3">{{ $initialStats['bimodal_score'] }}%</p>
                        <p id="stat-subscores" class="text-xs text-slate-500 mt-2">
                            Face: {{ $initialStats['face_score'] }}% &middot; Chat: {{ $initialStats['chat_score'] }}%
                        </p>
                    </div>

                    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Student Facial Logs</p>
                            <span class="p-2 rounded-xl bg-emerald-50 text-emerald-600">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </span>
                        </div>
                        <p id="stat-face-count" class="text-3xl font-bold text-slate-900 mt-3">{{ $initialStats['total_face_logs'] }}</p>
                        <p class="text-xs text-slate-500 mt-2">Session #{{ $session->id }} &middot; Students only</p>
                    </div>

                    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Student Chat Logs</p>
                            <span class="p-2 rounded-xl bg-sky-50 text-sky-600">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                            </span>
                        </div>
                        <p id="stat-chat-count" class="text-3xl font-bold text-slate-900 mt-3">{{ $initialStats['total_chat_logs'] }}</p>
                        <p id="stat-sentiments" class="text-xs text-slate-500 mt-2">
                            +{{ $initialStats['sentiments']['positive'] }} / ={{ $initialStats['sentiments']['neutral'] }} / -{{ $initialStats['sentiments']['negative'] }}
                        </p>
                    </div>

                    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Students Monitored</p>
                            <span class="p-2 rounded-xl bg-amber-50 text-amber-600">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            </span>
                        </div>
                        <p id="stat-students-online" class="text-3xl font-bold text-slate-900 mt-3">
                            {{ $initialStats['students_online'] }} / {{ $initialStats['students_monitored'] }}
                        </p>
                        <p id="stat-students-alert" class="text-xs text-slate-500 mt-2">
                            Active now &middot; {{ $initialStats['students_alert'] }} negative alert(s)
                        </p>
                    </div>
                </div>

                <!-- Main Grid: Student Live Status Grid + Collapsible Class Chat Feed -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
                    <!-- Left: Per-Student Live Facial Expression Grid -->
                    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm flex flex-col justify-between space-y-5">
                        <div class="space-y-4">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <h3 class="font-bold text-slate-900">Student Live Facial Status</h3>
                                    <p class="text-xs text-slate-500 mt-0.5">Auto-updates every 3s from student webcams (no raw video stored)</p>
                                </div>
                                <span class="inline-flex items-center gap-1.5 text-xs px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold shrink-0">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                    Polling 3s
                                </span>
                            </div>

                            <div id="student-status-grid" class="grid grid-cols-1 sm:grid-cols-2 gap-3 max-h-80 overflow-y-auto pr-1">
                                @forelse ($initialStats['student_statuses'] as $student)
                                    @php
                                        $cardBorder = $student['is_alert']
                                            ? 'border-rose-300 bg-rose-50/70'
                                            : ($student['is_online'] ? 'border-emerald-200 bg-emerald-50/40' : 'border-slate-200 bg-slate-50/70');
                                        $emoBadge = match ($student['emotion']) {
                                            'happy', 'surprised' => 'bg-emerald-100 text-emerald-800',
                                            'neutral' => 'bg-slate-200/80 text-slate-700',
                                            default => 'bg-rose-100 text-rose-800',
                                        };
                                    @endphp
                                    <div class="p-3.5 rounded-xl border transition {{ $cardBorder }}">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $student['is_online'] ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                                                <span class="font-semibold text-sm text-slate-900 truncate">{{ $student['user_name'] }}</span>
                                            </div>
                                            <span class="px-2.5 py-0.5 text-xs rounded-full font-semibold shrink-0 {{ $emoBadge }}">
                                                {{ ucfirst($student['emotion']) }} {{ $student['confidence'] }}%
                                            </span>
                                        </div>
                                        <div class="flex items-center justify-between text-xs text-slate-500 mt-2.5">
                                            <span>{{ $student['total_logs'] }} snapshots</span>
                                            <span>{{ $student['last_seen'] }}</span>
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-span-full py-12 text-center text-sm text-slate-400 bg-slate-50/70 rounded-xl border border-dashed border-slate-200">
                                        Waiting for students to open their webcam in Classroom...
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        <!-- Class Emotion Breakdown Pills -->
                        <div class="pt-4 border-t border-slate-100">
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2.5">Class Emotion Distribution</p>
                            <div class="grid grid-cols-4 sm:grid-cols-7 gap-2 text-center text-xs">
                                @foreach (['happy', 'neutral', 'surprised', 'sad', 'angry', 'fear', 'disgust'] as $emo)
                                    <div class="p-2.5 bg-slate-50 rounded-xl border border-slate-200/70">
                                        <div class="text-slate-500 capitalize font-medium">{{ $emo }}</div>
                                        <div id="emo-{{ $emo }}" class="font-bold text-sm text-slate-900 mt-0.5">
                                            {{ $initialStats['emotions'][$emo] }}
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Right: Collapsible Live Chat Sentiment Feed -->
                    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm flex flex-col overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-2 bg-slate-50/50">
                            <div>
                                <h3 class="font-bold text-slate-900">Live Class Chat &amp; Sentiment</h3>
                                <p class="text-xs text-slate-500">Hover or click any student message to reply directly to them</p>
                            </div>
                            <a href="{{ route('analytics.index', ['session_id' => $session->id]) }}"
                               class="px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-semibold hover:bg-indigo-100 transition shrink-0">
                                Full Analytics &rarr;
                            </a>
                        </div>

                        <!-- Collapsible Toggle Banner Button -->
                        <div class="p-4 bg-white">
                            <button id="toggle-chat-btn" type="button" aria-expanded="false"
                                    class="w-full flex items-center justify-between gap-3 px-4 py-3.5 rounded-xl border border-indigo-200/80 bg-indigo-50/70 hover:bg-indigo-100/80 text-left transition-all duration-150 group">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="p-2 rounded-lg bg-indigo-600 text-white shadow-sm shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                                        </svg>
                                    </span>
                                    <div class="min-w-0">
                                        <p id="chat-banner-title" class="text-sm font-bold text-slate-900">
                                            Chats are closed
                                        </p>
                                        <p id="chat-banner-subtitle" class="text-xs text-slate-600">
                                            Click to show all (<span id="chat-toggle-count">{{ count($initialStats['recent_chats']) }}</span> messages)
                                        </p>
                                    </div>
                                </div>

                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-indigo-200 text-xs font-semibold text-indigo-700 shadow-sm group-hover:border-indigo-300 shrink-0">
                                    <span id="chat-banner-action">Show All</span>
                                    <svg id="chat-banner-chevron" class="w-4 h-4 transition-transform duration-200" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </span>
                            </button>
                        </div>

                        <!-- Hidden Chat List Drawer -->
                        <div id="chat-feed-wrapper" class="hidden border-t border-slate-100">
                            <div id="chat-feed" class="p-6 space-y-3 max-h-80 overflow-y-auto">
                                @forelse ($initialStats['recent_chats'] as $chat)
                                    @php
                                        $badge = $chat['is_staff']
                                            ? 'bg-indigo-100 text-indigo-800'
                                            : match ($chat['sentiment']) {
                                                'positive' => 'bg-emerald-100 text-emerald-800',
                                                'negative' => 'bg-rose-100 text-rose-800',
                                                default => 'bg-slate-200/80 text-slate-700',
                                            };
                                    @endphp
                                    <div @if (! $chat['is_staff'])
                                             data-chat-id="{{ $chat['id'] }}"
                                             data-user-name="{{ $chat['user_name'] }}"
                                             data-message="{{ $chat['message'] }}"
                                         @endif
                                         class="group relative p-3.5 rounded-xl transition {{ $chat['is_staff'] ? 'bg-indigo-50/80 border border-indigo-100' : 'chat-reply-target cursor-pointer bg-slate-50 border border-slate-200/70 hover:border-indigo-300 hover:bg-indigo-50/40' }}">

                                        @if ($chat['reply_to'])
                                            <div class="mb-2 pl-2.5 border-l-2 border-indigo-400 text-xs text-slate-600 bg-white/80 rounded-r-lg py-1 pr-2">
                                                <span class="font-semibold text-indigo-700">Replying to {{ $chat['reply_to']['user_name'] }}:</span>
                                                &ldquo;{{ $chat['reply_to']['message'] }}&rdquo;
                                            </div>
                                        @endif

                                        <div class="flex items-center justify-between gap-2 text-xs mb-1.5">
                                            <span class="font-semibold text-slate-900">{{ $chat['user_name'] }}</span>
                                            <div class="flex items-center gap-2">
                                                @if (! $chat['is_staff'])
                                                    <button type="button"
                                                            class="reply-hover-btn opacity-0 group-hover:opacity-100 focus:opacity-100 inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-indigo-600 text-white text-[11px] font-semibold shadow-sm hover:bg-indigo-700 transition">
                                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" />
                                                        </svg>
                                                        Reply
                                                    </button>
                                                @endif

                                                <span class="px-2.5 py-0.5 rounded-full font-semibold {{ $badge }}">
                                                    @if ($chat['is_staff'])
                                                        Lecturer Reply
                                                    @else
                                                        {{ ucfirst($chat['sentiment']) }} ({{ $chat['confidence'] }}%)
                                                    @endif
                                                </span>
                                                <span class="text-slate-400">{{ $chat['time'] }}</span>
                                            </div>
                                        </div>
                                        <p class="text-sm text-slate-700">{{ $chat['message'] }}</p>
                                    </div>
                                @empty
                                    <p class="text-sm text-slate-400 text-center py-8">No chat messages yet.</p>
                                @endforelse
                            </div>
                        </div>

                        <!-- Reply Form with Selected Student Preview Banner -->
                        <div class="border-t border-slate-100 bg-slate-50/50">
                            <div id="reply-target-banner" class="hidden px-4 pt-3">
                                <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-indigo-50 border border-indigo-200 text-xs">
                                    <div class="min-w-0 truncate text-slate-700">
                                        <span class="font-bold text-indigo-700">Replying to <span id="reply-target-name"></span>:</span>
                                        <span id="reply-target-snippet" class="italic text-slate-600"></span>
                                    </div>
                                    <button id="clear-reply-target" type="button" title="Cancel targeted reply"
                                            class="px-2 py-0.5 rounded-md bg-white border border-indigo-200 text-slate-600 hover:text-rose-600 hover:border-rose-200 font-semibold shrink-0 transition">
                                        &times;
                                    </button>
                                </div>
                            </div>

                            <form id="live-chat-form" class="p-4 flex gap-2.5">
                                <input id="live-chat-input" type="text" required maxlength="1000"
                                       placeholder="Reply to all students (or click a message to reply directly)..."
                                       class="flex-1 border-slate-200 rounded-xl shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                <button id="live-chat-submit" type="submit"
                                        class="px-4 py-2 bg-indigo-600 text-white text-sm font-semibold rounded-xl shadow-sm hover:bg-indigo-700 transition">
                                    Reply
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <script>
                    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                    const CHAT_URL = "{{ route('live-monitor.chat', $session) }}";
                    const STATS_URL = "{{ route('live-monitor.stats', $session) }}";

                    let chatsOpen = false;
                    let selectedReply = null; // { id, user_name, message }

                    const toggleChatBtn = document.getElementById('toggle-chat-btn');
                    const chatFeedWrapper = document.getElementById('chat-feed-wrapper');
                    const chatBannerTitle = document.getElementById('chat-banner-title');
                    const chatBannerSubtitle = document.getElementById('chat-banner-subtitle');
                    const chatBannerAction = document.getElementById('chat-banner-action');
                    const chatBannerChevron = document.getElementById('chat-banner-chevron');

                    const replyBanner = document.getElementById('reply-target-banner');
                    const replyTargetName = document.getElementById('reply-target-name');
                    const replyTargetSnippet = document.getElementById('reply-target-snippet');
                    const clearReplyBtn = document.getElementById('clear-reply-target');
                    const chatInput = document.getElementById('live-chat-input');

                    function setReplyTarget(target) {
                        selectedReply = target;

                        if (selectedReply) {
                            replyTargetName.textContent = selectedReply.user_name;
                            replyTargetSnippet.textContent = `"${selectedReply.message}"`;
                            replyBanner.classList.remove('hidden');
                            chatInput.placeholder = `Reply specifically to ${selectedReply.user_name}...`;
                            chatInput.focus();
                        } else {
                            replyBanner.classList.add('hidden');
                            chatInput.placeholder = 'Reply to all students (or click a message to reply directly)...';
                        }

                        document.querySelectorAll('.chat-reply-target').forEach(card => {
                            const isSelected = selectedReply && Number(card.dataset.chatId) === Number(selectedReply.id);
                            card.classList.toggle('ring-2', isSelected);
                            card.classList.toggle('ring-indigo-500', isSelected);
                            card.classList.toggle('border-indigo-400', isSelected);
                            card.classList.toggle('bg-indigo-50/50', isSelected);
                        });
                    }

                    clearReplyBtn.addEventListener('click', () => setReplyTarget(null));

                    document.getElementById('chat-feed').addEventListener('click', (e) => {
                        const targetCard = e.target.closest('.chat-reply-target');
                        if (!targetCard) return;

                        const chatId = Number(targetCard.dataset.chatId);
                        if (selectedReply && selectedReply.id === chatId && !e.target.closest('.reply-hover-btn')) {
                            setReplyTarget(null);
                            return;
                        }

                        setReplyTarget({
                            id: chatId,
                            user_name: targetCard.dataset.userName,
                            message: targetCard.dataset.message,
                        });
                    });

                    function syncChatDrawerUI(messageCount) {
                        const countEl = document.getElementById('chat-toggle-count');
                        const currentCount = typeof messageCount === 'number'
                            ? messageCount
                            : Number(countEl ? countEl.textContent : 0);

                        toggleChatBtn.setAttribute('aria-expanded', chatsOpen ? 'true' : 'false');

                        if (chatsOpen) {
                            chatFeedWrapper.classList.remove('hidden');
                            toggleChatBtn.className = 'w-full flex items-center justify-between gap-3 px-4 py-3.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-left transition-all duration-150 group';
                            chatBannerTitle.textContent = 'Showing all chats';
                            chatBannerSubtitle.innerHTML = `Displaying <span id="chat-toggle-count">${currentCount}</span> recent messages`;
                            chatBannerAction.textContent = 'Hide Chats';
                            chatBannerChevron.classList.add('rotate-180');
                        } else {
                            chatFeedWrapper.classList.add('hidden');
                            toggleChatBtn.className = 'w-full flex items-center justify-between gap-3 px-4 py-3.5 rounded-xl border border-indigo-200/80 bg-indigo-50/70 hover:bg-indigo-100/80 text-left transition-all duration-150 group';
                            chatBannerTitle.textContent = 'Chats are closed';
                            chatBannerSubtitle.innerHTML = `Click to show all (<span id="chat-toggle-count">${currentCount}</span> messages)`;
                            chatBannerAction.textContent = 'Show All';
                            chatBannerChevron.classList.remove('rotate-180');
                        }
                    }

                    toggleChatBtn.addEventListener('click', () => {
                        chatsOpen = !chatsOpen;
                        syncChatDrawerUI();

                        if (chatsOpen) {
                            const chatFeed = document.getElementById('chat-feed');
                            chatFeed.scrollTop = chatFeed.scrollHeight;
                        }
                    });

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
                            grid.innerHTML = '<div class="col-span-full py-12 text-center text-sm text-slate-400 bg-slate-50/70 rounded-xl border border-dashed border-slate-200">Waiting for students to open their webcam in Classroom...</div>';
                        } else {
                            grid.innerHTML = stats.student_statuses.map(student => {
                                const cardBorder = student.is_alert
                                    ? 'border-rose-300 bg-rose-50/70'
                                    : (student.is_online ? 'border-emerald-200 bg-emerald-50/40' : 'border-slate-200 bg-slate-50/70');
                                const dotColor = student.is_online ? 'bg-emerald-500' : 'bg-slate-300';
                                const emoBadge = (student.emotion === 'happy' || student.emotion === 'surprised')
                                    ? 'bg-emerald-100 text-emerald-800'
                                    : (student.emotion === 'neutral' ? 'bg-slate-200/80 text-slate-700' : 'bg-rose-100 text-rose-800');
                                const emoLabel = student.emotion.charAt(0).toUpperCase() + student.emotion.slice(1);

                                return `
                                    <div class="p-3.5 rounded-xl border transition ${cardBorder}">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <span class="w-2.5 h-2.5 rounded-full shrink-0 ${dotColor}"></span>
                                                <span class="font-semibold text-sm text-slate-900 truncate">${escapeHtml(student.user_name)}</span>
                                            </div>
                                            <span class="px-2.5 py-0.5 text-xs rounded-full font-semibold shrink-0 ${emoBadge}">
                                                ${emoLabel} ${student.confidence}%
                                            </span>
                                        </div>
                                        <div class="flex items-center justify-between text-xs text-slate-500 mt-2.5">
                                            <span>${student.total_logs} snapshots</span>
                                            <span>${escapeHtml(student.last_seen)}</span>
                                        </div>
                                    </div>
                                `;
                            }).join('');
                        }

                        syncChatDrawerUI(stats.recent_chats.length);

                        const chatFeed = document.getElementById('chat-feed');
                        if (!stats.recent_chats.length) {
                            chatFeed.innerHTML = '<p class="text-sm text-slate-400 text-center py-8">No chat messages yet.</p>';
                            return;
                        }

                        const wasAtBottom = chatFeed.scrollHeight - chatFeed.scrollTop - chatFeed.clientHeight < 60;
                        chatFeed.innerHTML = stats.recent_chats.map(chat => {
                            const isSelected = !chat.is_staff && selectedReply && Number(selectedReply.id) === Number(chat.id);
                            const boxClass = chat.is_staff
                                ? 'bg-indigo-50/80 border border-indigo-100'
                                : `chat-reply-target cursor-pointer bg-slate-50 border border-slate-200/70 hover:border-indigo-300 hover:bg-indigo-50/40 ${isSelected ? 'ring-2 ring-indigo-500 border-indigo-400 bg-indigo-50/50' : ''}`;

                            const badge = chat.is_staff
                                ? 'bg-indigo-100 text-indigo-800'
                                : (chat.sentiment === 'positive'
                                    ? 'bg-emerald-100 text-emerald-800'
                                    : (chat.sentiment === 'negative' ? 'bg-rose-100 text-rose-800' : 'bg-slate-200/80 text-slate-700'));
                            const badgeText = chat.is_staff
                                ? 'Lecturer Reply'
                                : `${chat.sentiment.charAt(0).toUpperCase() + chat.sentiment.slice(1)} (${chat.confidence}%)`;

                            const replyQuote = chat.reply_to
                                ? `<div class="mb-2 pl-2.5 border-l-2 border-indigo-400 text-xs text-slate-600 bg-white/80 rounded-r-lg py-1 pr-2">
                                       <span class="font-semibold text-indigo-700">Replying to ${escapeHtml(chat.reply_to.user_name)}:</span>
                                       &ldquo;${escapeHtml(chat.reply_to.message)}&rdquo;
                                   </div>`
                                : '';

                            const replyHoverBtn = !chat.is_staff
                                ? `<button type="button"
                                           class="reply-hover-btn opacity-0 group-hover:opacity-100 focus:opacity-100 inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-indigo-600 text-white text-[11px] font-semibold shadow-sm hover:bg-indigo-700 transition">
                                       <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                           <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" />
                                       </svg>
                                       Reply
                                   </button>`
                                : '';

                            const dataAttrs = !chat.is_staff
                                ? `data-chat-id="${chat.id}" data-user-name="${escapeHtml(chat.user_name)}" data-message="${escapeHtml(chat.message)}"`
                                : '';

                            return `
                                <div ${dataAttrs} class="group relative p-3.5 rounded-xl transition ${boxClass}">
                                    ${replyQuote}
                                    <div class="flex items-center justify-between gap-2 text-xs mb-1.5">
                                        <span class="font-semibold text-slate-900">${escapeHtml(chat.user_name)}</span>
                                        <div class="flex items-center gap-2">
                                            ${replyHoverBtn}
                                            <span class="px-2.5 py-0.5 rounded-full font-semibold ${badge}">${badgeText}</span>
                                            <span class="text-slate-400">${escapeHtml(chat.time)}</span>
                                        </div>
                                    </div>
                                    <p class="text-sm text-slate-700">${escapeHtml(chat.message)}</p>
                                </div>
                            `;
                        }).join('');

                        if (chatsOpen && wasAtBottom) {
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
                        const msg = chatInput.value.trim();
                        if (!msg) return;

                        chatInput.disabled = true;
                        try {
                            const res = await fetch(CHAT_URL, {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': csrfToken,
                                    'Accept': 'application/json',
                                    'Content-Type': 'application/json',
                                },
                                body: JSON.stringify({
                                    message: msg,
                                    reply_to_id: selectedReply ? selectedReply.id : null,
                                }),
                            });

                            if (res.ok) {
                                const data = await res.json();
                                chatInput.value = '';
                                setReplyTarget(null);
                                chatsOpen = true;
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
                            chatInput.disabled = false;
                            chatInput.focus();
                        }
                    });
                </script>
            @endif
        </div>
    </div>
</x-app-layout>