<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Bimodal Analytics Dashboard
                </h2>
                <p class="text-sm text-gray-500">
                    Combined Facial Expression Recognition &amp; Chat Sentiment Analysis
                </p>
            </div>

            <div class="flex items-center gap-2 print:hidden">
                <a href="{{ route('analytics.export', request()->only(['course_id', 'session_id'])) }}"
                    class="inline-flex items-center px-4 py-2 bg-emerald-600 text-white text-sm font-medium rounded-md hover:bg-emerald-700">
                    <button id="toggle-auto-refresh" type="button"
                        class="inline-flex items-center px-3 py-2 bg-gray-100 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-200">
                    Live Refresh: Off
                </button>
                    Export CSV
                </a>
                <button type="button" onclick="window.print()"
                    class="inline-flex items-center px-4 py-2 bg-gray-800 text-white text-sm font-medium rounded-md hover:bg-gray-900">
                    Print / Save PDF
                </button>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Filters -->
            <form method="GET" action="{{ route('analytics.index') }}"
                class="bg-white p-4 shadow-sm sm:rounded-lg flex flex-col sm:flex-row gap-4 items-end print:hidden">
                <div class="w-full sm:w-1/3">
                    <label for="course_id" class="block text-xs font-semibold uppercase text-gray-600">Course</label>
                    <select id="course_id" name="course_id" onchange="this.form.submit()"
                        class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
                        <option value="">All Courses</option>
                        @foreach ($courses as $course)
                        <option value="{{ $course->id }}" @selected($selectedCourseId===$course->id)>
                            {{ $course->code }} — {{ $course->title }}
                        </option>
                        @endforeach
                    </select>

                </div>

                <div class="w-full sm:w-1/3">
                    <label for="session_id" class="block text-xs font-semibold uppercase text-gray-600">Learning Session</label>
                    <select id="session_id" name="session_id" onchange="this.form.submit()"
                        class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
                        <option value="">All Sessions</option>
                        @foreach ($sessions as $session)
                        <option value="{{ $session->id }}" @selected($selectedSessionId===$session->id)>
                            {{ $session->title }} ({{ ucfirst($session->status) }})
                        </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <a href="{{ route('analytics.index') }}"
                        class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-200">
                        Reset
                    </a>
                </div>
            </form>

            <!-- KPI Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-5 shadow-sm sm:rounded-lg border-l-4 border-indigo-600">
                    <p class="text-xs font-semibold uppercase text-gray-500">Bimodal Engagement</p>
                    <p class="text-3xl font-bold text-indigo-700 mt-1">{{ $bimodalScore }}%</p>
                    <p class="text-xs text-gray-500 mt-1">Face: {{ $faceScore }}% &middot; Chat: {{ $chatScore }}%</p>
                </div>

                <div class="bg-white p-5 shadow-sm sm:rounded-lg border-l-4 border-emerald-500">
                    <p class="text-xs font-semibold uppercase text-gray-500">Facial Logs Analyzed</p>
                    <p class="text-3xl font-bold text-gray-900 mt-1">{{ $totalFaceLogs }}</p>
                    <p class="text-xs text-gray-500 mt-1">Across {{ $totalSessions }} session(s)</p>
                </div>

                <div class="bg-white p-5 shadow-sm sm:rounded-lg border-l-4 border-sky-500">
                    <p class="text-xs font-semibold uppercase text-gray-500">Chat Messages Analyzed</p>
                    <p class="text-3xl font-bold text-gray-900 mt-1">{{ $totalChatLogs }}</p>
                    <p class="text-xs text-gray-500 mt-1">Sentiment polarity logs</p>
                </div>

                <div class="bg-white p-5 shadow-sm sm:rounded-lg border-l-4 border-amber-500">
                    <p class="text-xs font-semibold uppercase text-gray-500">Avg. Model Confidence</p>
                    <p class="text-3xl font-bold text-gray-900 mt-1">{{ $avgConfidence }}%</p>
                    <p class="text-xs text-gray-500 mt-1">Combined CV + NLP certainty</p>
                </div>
            </div>

            <!-- Charts Row 1 -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                    <h3 class="font-semibold text-gray-800 mb-4">Facial Expression Distribution</h3>
                    <div class="h-64">
                        <canvas id="emotionChart"></canvas>
                    </div>
                </div>

                <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                    <h3 class="font-semibold text-gray-800 mb-4">Chat Sentiment Breakdown</h3>
                    <div class="h-64 flex items-center justify-center">
                        <canvas id="sentimentChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Charts Row 2: Cross-Session Bimodal Comparison -->
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="font-semibold text-gray-800 mb-4">Session-by-Session Bimodal Engagement (%)</h3>
                <div class="h-72">
                    <canvas id="trendChart"></canvas>
                </div>
            </div>

            <!-- Disengagement Alerts -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                    <h3 class="font-semibold text-red-700 mb-3">Negative Chat Sentiment Alerts</h3>
                    <ul class="divide-y divide-gray-200 text-sm">
                        @forelse ($negativeChats as $chat)
                        <li class="py-3">
                            <div class="flex justify-between">
                                <span class="font-medium text-gray-900">{{ $chat->user->name }}</span>
                                <span class="text-xs text-gray-500">
                                    {{ $chat->learningSession->title }} &middot; {{ number_format($chat->confidence * 100, 1) }}%
                                </span>
                            </div>
                            <p class="text-gray-700 mt-1">"{{ $chat->message }}"</p>
                        </li>
                        @empty
                        <li class="py-4 text-gray-500">No negative chat alerts in this filter.</li>
                        @endforelse
                    </ul>
                </div>

                <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                    <h3 class="font-semibold text-amber-700 mb-3">Negative Facial Expression Alerts</h3>
                    <ul class="divide-y divide-gray-200 text-sm">
                        @forelse ($negativeFaces as $face)
                        <li class="py-3 flex justify-between items-center">
                            <div>
                                <span class="font-medium text-gray-900">{{ $face->user->name }}</span>
                                <span class="ml-2 px-2 py-0.5 text-xs rounded-full bg-amber-100 text-amber-800 font-medium">
                                    {{ ucfirst($face->emotion) }}
                                </span>
                                <p class="text-xs text-gray-500 mt-1">{{ $face->learningSession->title }}</p>
                            </div>
                            <span class="text-xs font-mono text-gray-600">
                                {{ number_format($face->confidence * 100, 1) }}%
                            </span>
                        </li>
                        @empty
                        <li class="py-4 text-gray-500">No negative facial expression alerts in this filter.</li>
                        @endforelse
                    </ul>
                </div>
            </div>

        </div>
    </div>

    <div id="analytics-chart-data"
        class="hidden"
        data-charts="{{ json_encode([
             'emotionLabels' => $emotionLabels,
             'emotionData' => $emotionData,
             'sentimentLabels' => $sentimentLabels,
             'sentimentData' => $sentimentData,
             'trendLabels' => $trendLabels,
             'trendFaceScores' => $trendFaceScores,
             'trendChatScores' => $trendChatScores,
         ]) }}">
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script>
        const chartData = JSON.parse(document.getElementById('analytics-chart-data').dataset.charts);

        new Chart(document.getElementById('emotionChart'), {
            type: 'bar',
            data: {
                labels: chartData.emotionLabels,
                datasets: [{
                    label: 'Detections',
                    data: chartData.emotionData,
                    backgroundColor: ['#10b981', '#64748b', '#3b82f6', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899'],
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });

        new Chart(document.getElementById('sentimentChart'), {
            type: 'doughnut',
            data: {
                labels: chartData.sentimentLabels,
                datasets: [{
                    data: chartData.sentimentData,
                    backgroundColor: ['#10b981', '#94a3b8', '#ef4444']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        new Chart(document.getElementById('trendChart'), {
            type: 'bar',
            data: {
                labels: chartData.trendLabels,
                datasets: [{
                        label: 'Facial Engagement (%)',
                        data: chartData.trendFaceScores,
                        backgroundColor: '#4f46e5',
                        borderRadius: 4
                    },
                    {
                        label: 'Chat Sentiment Engagement (%)',
                        data: chartData.trendChatScores,
                        backgroundColor: '#0ea5e9',
                        borderRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100
                    }
                }
            }
        });
    </script>
<script>
        (function () {
            const btn = document.getElementById('toggle-auto-refresh');
            if (!btn) return;
            const KEY = 'analytics_auto_refresh';
            let timer = null;

            function sync() {
                const on = sessionStorage.getItem(KEY) === '1';
                btn.textContent = on ? 'Live Refresh: On (5s)' : 'Live Refresh: Off';
                btn.className = on
                    ? 'inline-flex items-center px-3 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700'
                    : 'inline-flex items-center px-3 py-2 bg-gray-100 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-200';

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