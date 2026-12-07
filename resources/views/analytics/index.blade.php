<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-bold text-2xl text-slate-900 tracking-tight">
                    Bimodal Engagement Analytics
                </h2>
                <p class="text-sm text-slate-500 mt-1">
                    Student-only facial expression distribution, chat sentiment polarity, and session trends
                </p>
            </div>

            <div class="no-print flex flex-wrap items-center gap-2.5">
                <button id="toggle-auto-refresh" type="button"
                        class="inline-flex items-center px-3.5 py-2.5 bg-slate-100 text-slate-700 text-sm font-semibold rounded-xl border border-slate-200 hover:bg-slate-200 transition">
                    Live Refresh: Off
                </button>

                <a href="{{ route('analytics.export', ['course_id' => $selectedCourseId, 'session_id' => $selectedSessionId]) }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-600 text-white text-sm font-semibold rounded-xl shadow-sm hover:bg-emerald-700 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    Export CSV
                </a>

                <button type="button" onclick="window.print()"
                        class="inline-flex items-center gap-2 px-4 py-2.5 bg-slate-900 text-white text-sm font-semibold rounded-xl shadow-sm hover:bg-slate-800 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    Print / PDF
                </button>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <!-- Filter Bar -->
            <form method="GET" action="{{ route('analytics.index') }}"
                  class="no-print bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
                <div>
                    <label for="course_id" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Course</label>
                    <select id="course_id" name="course_id" onchange="this.form.submit()"
                            class="w-full border-slate-200 rounded-xl text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">All Courses</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}" @selected($selectedCourseId === $course->id)>
                                {{ $course->code }} &mdash; {{ $course->title }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="session_id" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Session</label>
                    <select id="session_id" name="session_id" onchange="this.form.submit()"
                            class="w-full border-slate-200 rounded-xl text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">All Sessions</option>
                        @foreach ($sessions as $sess)
                            <option value="{{ $sess->id }}" @selected($selectedSessionId === $sess->id)>
                                {{ $sess->title }} ({{ ucfirst($sess->status) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2 flex flex-wrap items-center gap-2.5 sm:justify-end">
                    <a href="{{ route('analytics.index') }}"
                       class="px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 text-sm font-semibold hover:bg-slate-100 transition">
                        Reset Filters
                    </a>
                    <button type="submit"
                            class="px-5 py-2.5 bg-indigo-600 text-white text-sm font-semibold rounded-xl shadow-sm hover:bg-indigo-700 transition">
                        Apply Filter
                    </button>
                </div>
            </form>

            <!-- KPI Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Bimodal Engagement Score</p>
                    <p class="text-3xl font-bold text-indigo-600 mt-3">{{ $bimodalScore }}%</p>
                    <p class="text-xs text-slate-500 mt-2">
                        Face: {{ $faceScore }}% &middot; Chat: {{ $chatScore }}%
                    </p>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Student Facial Logs</p>
                    <p class="text-3xl font-bold text-slate-900 mt-3">{{ $totalFaceLogs }}</p>
                    <p class="text-xs text-slate-500 mt-2">Across {{ $totalSessions }} session(s)</p>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Student Chat Logs</p>
                    <p class="text-3xl font-bold text-slate-900 mt-3">{{ $totalChatLogs }}</p>
                    <p class="text-xs text-slate-500 mt-2">Analyzed for polarity</p>
                </div>

                <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Model Mean Confidence</p>
                    <p class="text-3xl font-bold text-emerald-600 mt-3">{{ $avgConfidence }}%</p>
                    <p class="text-xs text-slate-500 mt-2">Combined vision + NLP</p>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm">
                    <h3 class="font-bold text-slate-900 mb-1">Facial Expression Distribution</h3>
                    <p class="text-xs text-slate-500 mb-4">Detected student expressions across selected scope</p>
                    <div class="h-72">
                        <canvas id="emotionChart"></canvas>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm">
                    <h3 class="font-bold text-slate-900 mb-1">Chat Sentiment Polarity</h3>
                    <p class="text-xs text-slate-500 mb-4">Positive, neutral, and negative student messages</p>
                    <div class="h-72">
                        <canvas id="sentimentChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Per-Session Comparison Trend -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm">
                <h3 class="font-bold text-slate-900 mb-1">Session-by-Session Engagement Comparison</h3>
                <p class="text-xs text-slate-500 mb-4">Weighted facial vs. chat engagement index per learning session</p>
                <div class="h-72">
                    <canvas id="trendChart"></canvas>
                </div>
            </div>

            <!-- Attention & Disengagement Alerts -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm">
                    <h3 class="font-bold text-rose-700 mb-4">Recent Negative Chat Alerts</h3>
                    <ul class="divide-y divide-slate-100 text-sm">
                        @forelse ($negativeChats as $chat)
                            <li class="py-3">
                                <div class="flex justify-between text-xs mb-1">
                                    <span class="font-semibold text-slate-900">{{ $chat->user->name }}</span>
                                    <span class="text-slate-400">
                                        {{ $chat->learningSession->title }} &middot; {{ \Illuminate\Support\Carbon::parse($chat->sent_at)->format('M d, H:i') }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-700 bg-rose-50/70 border border-rose-100 rounded-lg px-3 py-2">
                                    &ldquo;{{ $chat->message }}&rdquo;
                                </p>
                            </li>
                        @empty
                            <li class="py-6 text-center text-slate-400">No negative chat alerts in this filter.</li>
                        @endforelse
                    </ul>
                </div>

                <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm">
                    <h3 class="font-bold text-amber-700 mb-4">Recent Negative Facial Detections</h3>
                    <ul class="divide-y divide-slate-100 text-sm">
                        @forelse ($negativeFaces as $face)
                            <li class="py-3 flex items-center justify-between gap-2">
                                <div>
                                    <p class="font-semibold text-slate-900">{{ $face->user->name }}</p>
                                    <p class="text-xs text-slate-400">
                                        {{ $face->learningSession->title }} &middot; {{ \Illuminate\Support\Carbon::parse($face->recorded_at)->format('M d, H:i') }}
                                    </p>
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-100 text-rose-800">
                                    {{ ucfirst($face->emotion) }} ({{ number_format($face->confidence * 100, 1) }}%)
                                </span>
                            </li>
                        @empty
                            <li class="py-6 text-center text-slate-400">No negative facial expressions in this filter.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const emotionLabels = JSON.parse('@json($emotionLabels, JSON_HEX_APOS)');
        const emotionData = JSON.parse('@json($emotionData, JSON_HEX_APOS)');
        const sentimentLabels = JSON.parse('@json($sentimentLabels, JSON_HEX_APOS)');
        const sentimentData = JSON.parse('@json($sentimentData, JSON_HEX_APOS)');
        const trendLabels = JSON.parse('@json($trendLabels, JSON_HEX_APOS)');
        const trendFaceScores = JSON.parse('@json($trendFaceScores, JSON_HEX_APOS)');
        const trendChatScores = JSON.parse('@json($trendChatScores, JSON_HEX_APOS)');

        new Chart(document.getElementById('emotionChart'), {
            type: 'bar',
            data: {
                labels: emotionLabels,
                datasets: [{
                    label: 'Detections',
                    data: emotionData,
                    backgroundColor: ['#10b981', '#94a3b8', '#0ea5e9', '#6366f1', '#f43f5e', '#f59e0b', '#a855f7'],
                    borderRadius: 8,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
            },
        });

        new Chart(document.getElementById('sentimentChart'), {
            type: 'doughnut',
            data: {
                labels: sentimentLabels,
                datasets: [{
                    data: sentimentData,
                    backgroundColor: ['#10b981', '#94a3b8', '#f43f5e'],
                    borderWidth: 0,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
            },
        });

        new Chart(document.getElementById('trendChart'), {
            type: 'bar',
            data: {
                labels: trendLabels,
                datasets: [
                    {
                        label: 'Face Score (%)',
                        data: trendFaceScores,
                        backgroundColor: '#4f46e5',
                        borderRadius: 6,
                    },
                    {
                        label: 'Chat Score (%)',
                        data: trendChatScores,
                        backgroundColor: '#0ea5e9',
                        borderRadius: 6,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true, max: 100 } },
            },
        });

        (function () {
            const btn = document.getElementById('toggle-auto-refresh');
            if (!btn) return;
            const KEY = 'analytics_auto_refresh';
            let timer = null;

            function sync() {
                const on = sessionStorage.getItem(KEY) === '1';
                btn.textContent = on ? 'Live Refresh: On (5s)' : 'Live Refresh: Off';
                btn.className = on
                    ? 'inline-flex items-center px-3.5 py-2.5 bg-indigo-600 text-white text-sm font-semibold rounded-xl shadow-sm hover:bg-indigo-700 transition'
                    : 'inline-flex items-center px-3.5 py-2.5 bg-slate-100 text-slate-700 text-sm font-semibold rounded-xl border border-slate-200 hover:bg-slate-200 transition';

                if (timer) clearInterval(timer);
                if (on) {
                    timer = setInterval(() => window.location.reload(), 5000);
                }
            }

            btn.addEventListener('click', () => {
                sessionStorage.setItem(KEY, sessionStorage.getItem(KEY) === '1' ? '0' : '1');
                sync();
            });

            sync();
        })();
    </script>
</x-app-layout>