<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Live Bimodal Session Monitor
                </h2>
                <p class="text-sm text-gray-500">
                    Real-time in-browser webcam emotion recognition, live chat sentiment, and engagement metrics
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
            <!-- Live KPI Row -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white p-5 shadow-sm sm:rounded-lg border-l-4 border-indigo-600">
                    <p class="text-xs font-semibold uppercase text-gray-500">Live Bimodal Engagement</p>
                    <p id="stat-bimodal" class="text-3xl font-bold text-indigo-700 mt-1">{{ $initialStats['bimodal_score'] }}%</p>
                    <p id="stat-subscores" class="text-xs text-gray-500 mt-1">
                        Face: {{ $initialStats['face_score'] }}% &middot; Chat: {{ $initialStats['chat_score'] }}%
                    </p>
                </div>

                <div class="bg-white p-5 shadow-sm sm:rounded-lg border-l-4 border-emerald-500">
                    <p class="text-xs font-semibold uppercase text-gray-500">Facial Logs</p>
                    <p id="stat-face-count" class="text-3xl font-bold text-gray-900 mt-1">{{ $initialStats['total_face_logs'] }}</p>
                    <p class="text-xs text-gray-500 mt-1">Session #{{ $session->id }}</p>
                </div>

                <div class="bg-white p-5 shadow-sm sm:rounded-lg border-l-4 border-sky-500">
                    <p class="text-xs font-semibold uppercase text-gray-500">Chat Messages</p>
                    <p id="stat-chat-count" class="text-3xl font-bold text-gray-900 mt-1">{{ $initialStats['total_chat_logs'] }}</p>
                    <p id="stat-sentiments" class="text-xs text-gray-500 mt-1">
                        +{{ $initialStats['sentiments']['positive'] }} / ={{ $initialStats['sentiments']['neutral'] }} / -{{ $initialStats['sentiments']['negative'] }}
                    </p>
                </div>

                <div class="bg-white p-5 shadow-sm sm:rounded-lg border-l-4 border-amber-500">
                    <p class="text-xs font-semibold uppercase text-gray-500">Current Camera Detection</p>
                    <p id="stat-current-emotion" class="text-2xl font-bold text-gray-900 mt-1">Idle</p>
                    <p id="stat-camera-status" class="text-xs text-gray-500 mt-1">Click Start Camera to begin</p>
                </div>
            </div>

            <!-- Main Grid: Webcam + Live Chat -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Left: In-Browser Webcam Facial Expression Recognition -->
                <div class="bg-white p-6 shadow-sm sm:rounded-lg space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="font-semibold text-gray-800">Live Webcam Facial Recognition</h3>
                            <p class="text-xs text-gray-500">Auto-logs detected emotion to MySQL every 3 seconds</p>
                        </div>
                        <div class="flex gap-2">
                            <button id="btn-start-cam" type="button"
                                class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700">
                                Start Camera
                            </button>
                            <button id="btn-stop-cam" type="button" disabled
                                class="px-4 py-2 bg-red-600 text-white text-sm font-medium rounded-md hover:bg-red-700 disabled:opacity-40">
                                Stop
                            </button>
                        </div>
                    </div>

                    <div class="relative bg-gray-900 rounded-lg overflow-hidden aspect-video flex items-center justify-center">
                        <video id="webcam-video" autoplay muted playsinline class="w-full h-full object-cover"></video>
                        <canvas id="webcam-overlay" class="absolute inset-0 w-full h-full pointer-events-none"></canvas>
                        <div id="webcam-placeholder" class="absolute inset-0 flex items-center justify-center text-gray-400 text-sm">
                            Camera is off
                        </div>
                    </div>

                    <!-- Live Emotion Breakdown Pills -->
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

                <!-- Right: Live Chat Sentiment Feed -->
                <div class="bg-white shadow-sm sm:rounded-lg flex flex-col">
                    <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                        <div>
                            <h3 class="font-semibold text-gray-800">Live Session Chat &amp; Sentiment</h3>
                            <p class="text-xs text-gray-500">Updates automatically every 3 seconds</p>
                        </div>
                        <a href="{{ route('analytics.index', ['session_id' => $session->id]) }}"
                            class="text-xs font-medium text-indigo-600 hover:underline">
                            Open Full Analytics &rarr;
                        </a>
                    </div>

                    <div id="chat-feed" class="p-6 space-y-3 h-80 overflow-y-auto flex-1">
                        @forelse ($initialStats['recent_chats'] as $chat)
                        @php
                        $badge = match ($chat['sentiment']) {
                        'positive' => 'bg-emerald-100 text-emerald-800',
                        'negative' => 'bg-red-100 text-red-800',
                        default => 'bg-gray-100 text-gray-700',
                        };
                        @endphp
                        <div class="p-3 rounded-lg bg-gray-50 border border-gray-100">
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="font-semibold text-gray-800">{{ $chat['user_name'] }}</span>
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-full font-medium {{ $badge }}">
                                        {{ ucfirst($chat['sentiment']) }} ({{ $chat['confidence'] }}%)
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
                            placeholder="Send a live message (camera stays running)..."
                            class="flex-1 border-gray-300 rounded-md shadow-sm text-sm" />
                        <x-primary-button id="live-chat-submit">Send</x-primary-button>
                    </form>
                </div>
            </div>

            <!-- Browser Face-API (TensorFlow.js) -->
            <script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.14/dist/face-api.js"></script>
            <script>
                const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                const FACE_URL = "{{ route('live-monitor.face', $session) }}";
                const CHAT_URL = "{{ route('live-monitor.chat', $session) }}";
                const STATS_URL = "{{ route('live-monitor.stats', $session) }}";
                const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.14/model';

                const EMOTION_MAP = {
                    happy: 'happy',
                    neutral: 'neutral',
                    surprised: 'surprised',
                    sad: 'sad',
                    angry: 'angry',
                    fearful: 'fear',
                    disgusted: 'disgust',
                };
                const CALIBRATION_WEIGHTS = {
                    neutral: 0.22,
                    happy: 0.85,
                    surprised: 1.6,
                    sad: 2.8,
                    angry: 3.0,
                    fearful: 2.6,
                    disgusted: 2.8,
                };

                function pickCalibratedEmotion(expressions) {
                    let total = 0;
                    const scored = [];

                    for (const [raw, prob] of Object.entries(expressions)) {
                        // Ignore tiny random jitter (< 6%) on non-neutral classes
                        const effectiveProb = (raw !== 'neutral' && prob < 0.04) ? 0 : prob;
                        const weighted = effectiveProb * (CALIBRATION_WEIGHTS[raw] ?? 1.0);
                        total += weighted;
                        scored.push({
                            emotion: EMOTION_MAP[raw] || 'neutral',
                            weighted,
                            rawProb: prob,
                        });
                    }

                    scored.sort((a, b) => b.weighted - a.weighted);
                    const best = scored[0];
                    const confidence = total > 0 ? Math.min(0.99, best.weighted / total) : best.rawProb;

                    return {
                        emotion: best.emotion,
                        confidence,
                        summary: scored
                            .slice(0, 3)
                            .map(s => `${s.emotion} ${total > 0 ? Math.round((s.weighted / total) * 100) : 0}%`)
                            .join(' · '),
                    };
                }
                const video = document.getElementById('webcam-video');
                const overlay = document.getElementById('webcam-overlay');
                const placeholder = document.getElementById('webcam-placeholder');
                const btnStart = document.getElementById('btn-start-cam');
                const btnStop = document.getElementById('btn-stop-cam');
                const elCurrentEmotion = document.getElementById('stat-current-emotion');
                const elCameraStatus = document.getElementById('stat-camera-status');

                let mediaStream = null;
                let detectTimer = null;
                let modelsLoaded = false;
                let lastSentAt = 0;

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

                    Object.entries(stats.emotions).forEach(([emo, count]) => {
                        const el = document.getElementById(`emo-${emo}`);
                        if (el) el.textContent = count;
                    });

                    const chatFeed = document.getElementById('chat-feed');
                    if (!stats.recent_chats.length) {
                        chatFeed.innerHTML = '<p class="text-sm text-gray-500 text-center py-6">No chat messages yet.</p>';
                        return;
                    }

                    const wasAtBottom = chatFeed.scrollHeight - chatFeed.scrollTop - chatFeed.clientHeight < 60;
                    chatFeed.innerHTML = stats.recent_chats.map(chat => {
                        const badge = chat.sentiment === 'positive' ?
                            'bg-emerald-100 text-emerald-800' :
                            (chat.sentiment === 'negative' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-700');
                        const label = chat.sentiment.charAt(0).toUpperCase() + chat.sentiment.slice(1);
                        return `
                                <div class="p-3 rounded-lg bg-gray-50 border border-gray-100">
                                    <div class="flex items-center justify-between text-xs mb-1">
                                        <span class="font-semibold text-gray-800">${escapeHtml(chat.user_name)}</span>
                                        <div class="flex items-center gap-2">
                                            <span class="px-2 py-0.5 rounded-full font-medium ${badge}">${label} (${chat.confidence}%)</span>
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
                        const res = await fetch(STATS_URL, {
                            headers: {
                                'Accept': 'application/json'
                            }
                        });
                        if (res.ok) {
                            updateStatsUI(await res.json());
                        }
                    } catch (_) {}
                }
const probeCanvas = document.createElement('canvas');
        probeCanvas.width = 32;
        probeCanvas.height = 32;
        const probeCtx = probeCanvas.getContext('2d', { willReadFrequently: true });

        function isLensBlocked(videoEl) {
            probeCtx.drawImage(videoEl, 0, 0, 32, 32);
            const data = probeCtx.getImageData(0, 0, 32, 32).data;
            let sum = 0;
            let sumSq = 0;
            const pixels = data.length / 4;

            for (let i = 0; i < data.length; i += 4) {
                const luma = 0.299 * data[i] + 0.587 * data[i + 1] + 0.114 * data[i + 2];
                sum += luma;
                sumSq += luma * luma;
            }

            const mean = sum / pixels;
            const stdDev = Math.sqrt(Math.max(0, (sumSq / pixels) - (mean * mean)));

            // Very dark (hand covering lens) or flat/blurry uniform frame
            return mean < 25 || stdDev < 12;
        }

        function drawNoFaceBanner(ctx, width, height, label = 'NO FACE DETECTED') {
            ctx.fillStyle = 'rgba(220, 38, 38, 0.82)';
            ctx.fillRect(0, height - 34, width, 34);
            ctx.fillStyle = '#ffffff';
            ctx.font = 'bold 14px sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText(label, width / 2, height - 12);
            ctx.textAlign = 'start';
        }
                setInterval(pollStats, 3000);

                btnStart.addEventListener('click', async () => {
                    btnStart.disabled = true;
                    elCameraStatus.textContent = 'Loading AI face models...';

                    try {
                        if (!modelsLoaded) {
                            await Promise.all([
                                faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
                                faceapi.nets.faceExpressionNet.loadFromUri(MODEL_URL),
                            ]);
                            modelsLoaded = true;
                        }

                        mediaStream = await navigator.mediaDevices.getUserMedia({
                            video: {
                                width: 640,
                                height: 360
                            },
                            audio: false
                        });
                        video.srcObject = mediaStream;
                        await video.play();

                        placeholder.classList.add('hidden');
                        btnStop.disabled = false;
                        elCameraStatus.textContent = 'Live — streaming every 3s';

                       detectTimer = setInterval(async () => {
                                if (!video.videoWidth) return;

                                overlay.width = video.videoWidth;
                                overlay.height = video.videoHeight;
                                const ctx = overlay.getContext('2d');
                                ctx.clearRect(0, 0, overlay.width, overlay.height);

                                if (isLensBlocked(video)) {
                                    elCurrentEmotion.textContent = 'No Face';
                                    elCameraStatus.textContent = 'Camera covered or too dark — logging paused';
                                    drawNoFaceBanner(ctx, overlay.width, overlay.height, 'CAMERA COVERED — NO FACE');
                                    return;
                                }

                                const result = await faceapi
                                    .detectSingleFace(video, new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.62 }))
                                    .withFaceExpressions();

                                const validFace = result
                                    && result.detection.box.width >= 60
                                    && result.detection.box.height >= 60
                                    && result.detection.box.width <= video.videoWidth * 0.85;

                                if (!validFace) {
                                    elCurrentEmotion.textContent = 'No Face';
                                    elCameraStatus.textContent = 'No face detected — logging paused';
                                    drawNoFaceBanner(ctx, overlay.width, overlay.height, 'NO FACE DETECTED');
                                    return;
                                }

                                const picked = pickCalibratedEmotion(result.expressions);
                                const emotion = picked.emotion;
                                const score = picked.confidence;
                                const pct = (score * 100).toFixed(1);
                                elCameraStatus.textContent = picked.summary;

                                const box = result.detection.box;
                                ctx.strokeStyle = '#10b981';
                                ctx.lineWidth = 3;
                                ctx.strokeRect(box.x, box.y, box.width, box.height);
                                ctx.fillStyle = '#10b981';
                                ctx.font = 'bold 18px sans-serif';
                                ctx.fillText(`${emotion.toUpperCase()} (${pct}%)`, box.x, Math.max(22, box.y - 8));

                                elCurrentEmotion.textContent = `${emotion.charAt(0).toUpperCase() + emotion.slice(1)} (${pct}%)`;

                                const now = Date.now();
                                if (now - lastSentAt >= 3000) {
                                    lastSentAt = now;
                                    const res = await fetch(FACE_URL, {
                                        method: 'POST',
                                        headers: {
                                            'X-CSRF-TOKEN': csrfToken,
                                            'Accept': 'application/json',
                                            'Content-Type': 'application/json',
                                        },
                                        body: JSON.stringify({
                                            emotion: emotion,
                                            confidence: Number(score.toFixed(4)),
                                        }),
                                    });
                                    if (res.ok) {
                                        const data = await res.json();
                                        updateStatsUI(data.stats);
                                    }
                                }
                            }, 500);
                    } catch (err) {
                        elCameraStatus.textContent = `Camera error: ${err.message}`;
                        btnStart.disabled = false;
                    }
                });

                btnStop.addEventListener('click', () => {
                    if (detectTimer) clearInterval(detectTimer);
                    if (mediaStream) {
                        mediaStream.getTracks().forEach(t => t.stop());
                        mediaStream = null;
                    }
                    video.srcObject = null;
                    overlay.getContext('2d').clearRect(0, 0, overlay.width, overlay.height);
                    placeholder.classList.remove('hidden');
                    btnStart.disabled = false;
                    btnStop.disabled = true;
                    elCurrentEmotion.textContent = 'Stopped';
                    elCameraStatus.textContent = 'Click Start Camera to resume';
                });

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
                            body: JSON.stringify({
                                message: msg
                            }),
                        });
                        if (res.ok) {
                            const data = await res.json();
                            input.value = '';
                            updateStatsUI(data.stats);
                        }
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