<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="flex items-center gap-2.5">
                    <h2 class="font-bold text-2xl text-slate-900 tracking-tight">{{ $session->title }}</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        Active Session
                    </span>
                </div>
                <p class="text-sm text-slate-500 mt-1">
                    {{ $session->course->code }} &mdash; {{ $session->course->title }} &middot; Lecturer: {{ $session->course->lecturer->name }}
                </p>
            </div>
            <a href="{{ route('classroom.index') }}"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-sm font-medium text-slate-700 shadow-sm hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700 transition self-start sm:self-auto">
                &larr; Back to Classroom
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
            <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-sm font-medium">
                {{ session('success') }}
            </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Live Session Chat (2 columns) -->
                <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-sm flex flex-col overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                        <div>
                            <h3 class="font-bold text-slate-900">Live Class Chat</h3>
                            <p class="text-xs text-slate-500">Ask questions or share feedback &mdash; analyzed in real time</p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 text-xs px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            Live
                        </span>
                    </div>
                    @php
                    $session->chatSentimentLogs->loadMissing(['user.roles', 'replyTo.user']);
                    @endphp


                    <div id="student-chat-list" class="p-6 space-y-3 max-h-[30rem] overflow-y-auto flex-1">
                        @forelse ($session->chatSentimentLogs as $chat)
                        @php
                        $isStaff = ! $chat->user->hasRole('student');
                        $badge = $isStaff
                        ? 'bg-indigo-100 text-indigo-800'
                        : match ($chat->sentiment) {
                        'positive' => 'bg-emerald-100 text-emerald-800',
                        'negative' => 'bg-rose-100 text-rose-800',
                        default => 'bg-slate-200/80 text-slate-700',
                        };
                        @endphp
                        <div class="p-3.5 rounded-xl {{ $isStaff || $chat->user_id === auth()->id() ? 'bg-indigo-50/80 border border-indigo-100' : 'bg-slate-50 border border-slate-200/70' }}">
                            @if ($chat->replyTo)
                            <div class="mb-2 pl-2.5 border-l-2 border-indigo-400 text-xs text-slate-600 bg-white/80 rounded-r-lg py-1 pr-2">
                                <span class="font-semibold text-indigo-700">
                                    Replying to {{ $chat->replyTo->user?->name ?? 'Student' }}:
                                </span>
                                &ldquo;{{ \Illuminate\Support\Str::limit($chat->replyTo->message, 90) }}&rdquo;
                            </div>
                            @endif

                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="font-semibold text-slate-900">
                                    {{ $chat->user->name }}
                                    @if ($chat->user_id === auth()->id())
                                    <span class="text-indigo-600 font-bold">(You)</span>
                                    @endif
                                </span>
                                <div class="flex items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full font-semibold {{ $badge }}">
                                        {{ $isStaff ? 'Lecturer Reply' : ucfirst($chat->sentiment) }}
                                    </span>
                                    <span class="text-slate-400">
                                        {{ \Illuminate\Support\Carbon::parse($chat->sent_at)->format('H:i') }}
                                    </span>
                                </div>
                            </div>
                            <p class="text-sm text-slate-700">{{ $chat->message }}</p>
                        </div>
                        @empty
                        <p id="student-chat-empty" class="text-sm text-slate-400 text-center py-10">
                            No chat messages yet. Start the discussion below.
                        </p>
                        @endforelse
                    </div>

                    <form id="student-chat-form" action="{{ route('classroom.sessions.chat', $session) }}" method="POST"
                        class="p-4 border-t border-slate-100 bg-slate-50/50 flex gap-2.5">
                        @csrf
                        <input id="student-chat-input" type="text" name="message" value="{{ old('message') }}" required
                            placeholder="Type a question or response..."
                            class="flex-1 border-slate-200 rounded-xl shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                        <button type="submit"
                            class="px-5 py-2.5 bg-indigo-600 text-white text-sm font-semibold rounded-xl shadow-sm hover:bg-indigo-700 transition">
                            Send
                        </button>
                    </form>
                </div>

                <!-- Right Column: Live Webcam + Recent Snapshots -->
                <div class="space-y-6">
                    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="font-bold text-slate-900">Live Webcam AI</h3>
                                <p class="text-xs text-slate-500">Processed locally in your browser</p>
                            </div>
                            <span id="student-cam-badge" class="text-xs px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 font-semibold">
                                Off
                            </span>
                        </div>

                        <div class="relative bg-slate-900 rounded-xl overflow-hidden aspect-video ring-1 ring-slate-900/10 shadow-inner">
                            <video id="student-video" autoplay muted playsinline class="w-full h-full object-cover"></video>
                            <canvas id="student-overlay" class="absolute inset-0 w-full h-full pointer-events-none"></canvas>
                        </div>

                        <p id="student-cam-status" class="text-xs text-slate-500 bg-slate-50 px-3 py-2 rounded-lg border border-slate-200/70">
                            Start your camera to stream live facial expressions every 4 seconds.
                        </p>

                        <div class="flex gap-2.5">
                            <button id="student-cam-start" type="button"
                                class="flex-1 px-4 py-2.5 bg-indigo-600 text-white text-sm font-semibold rounded-xl shadow-sm hover:bg-indigo-700 disabled:opacity-50 transition">
                                Start Camera
                            </button>
                            <button id="student-cam-stop" type="button" disabled
                                class="px-4 py-2.5 bg-rose-600 text-white text-sm font-semibold rounded-xl shadow-sm hover:bg-rose-700 disabled:opacity-40 transition">
                                Stop
                            </button>
                        </div>
                    </div>

                    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm">
                        <h3 class="font-bold text-slate-900 mb-3">Your Recent Snapshots</h3>
                        <ul id="student-snapshot-list" class="divide-y divide-slate-100 text-sm">
                            @forelse ($myFaceLogs as $log)
                            <li class="py-2.5 flex items-center justify-between">
                                <span class="font-semibold text-slate-800">{{ ucfirst($log->emotion) }}</span>
                                <span class="text-xs text-slate-500 bg-slate-100 px-2.5 py-0.5 rounded-full">
                                    {{ number_format($log->confidence * 100, 1) }}% &middot; {{ \Illuminate\Support\Carbon::parse($log->recorded_at)->format('H:i') }}
                                </span>
                            </li>
                            @empty
                            <li id="student-snapshot-empty" class="py-4 text-center text-xs text-slate-400">
                                No facial snapshots logged yet.
                            </li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.14/dist/face-api.js"></script>
    <script>
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const FACE_URL = "{{ route('classroom.sessions.face', $session) }}";
        const CHAT_URL = "{{ route('classroom.sessions.chat', $session) }}";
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
            neutral: 0.30,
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
                const effectiveProb = (raw !== 'neutral' && prob < 0.06) ? 0 : prob;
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

        const video = document.getElementById('student-video');
        const overlay = document.getElementById('student-overlay');
        const btnStart = document.getElementById('student-cam-start');
        const btnStop = document.getElementById('student-cam-stop');
        const statusEl = document.getElementById('student-cam-status');
        const badgeEl = document.getElementById('student-cam-badge');
        const snapList = document.getElementById('student-snapshot-list');

        let stream = null;
        let timer = null;
        let loaded = false;
        let lastSent = 0;

        function escapeHtml(str) {
            const div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        }

        const probeCanvas = document.createElement('canvas');
        probeCanvas.width = 32;
        probeCanvas.height = 32;
        const probeCtx = probeCanvas.getContext('2d', {
            willReadFrequently: true
        });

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

            return mean < 25 || stdDev < 12;
        }

        function drawNoFaceBanner(ctx, width, height, label = 'NO FACE DETECTED') {
            ctx.fillStyle = 'rgba(225, 29, 72, 0.85)';
            ctx.fillRect(0, height - 34, width, 34);
            ctx.fillStyle = '#ffffff';
            ctx.font = 'bold 14px sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText(label, width / 2, height - 12);
            ctx.textAlign = 'start';
        }

        btnStart.addEventListener('click', async () => {
            btnStart.disabled = true;
            statusEl.textContent = 'Loading facial expression model...';

            try {
                if (!loaded) {
                    await Promise.all([
                        faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
                        faceapi.nets.faceExpressionNet.loadFromUri(MODEL_URL),
                    ]);
                    loaded = true;
                }

                stream = await navigator.mediaDevices.getUserMedia({
                    video: {
                        width: 480,
                        height: 270
                    },
                    audio: false
                });
                video.srcObject = stream;
                await video.play();

                btnStop.disabled = false;
                badgeEl.textContent = 'Live';
                badgeEl.className = 'text-xs px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold';
                statusEl.textContent = 'Camera active — logging expression every 4s.';

                timer = setInterval(async () => {
                    if (!video.videoWidth) return;
                    overlay.width = video.videoWidth;
                    overlay.height = video.videoHeight;
                    const ctx = overlay.getContext('2d');
                    ctx.clearRect(0, 0, overlay.width, overlay.height);

                    if (isLensBlocked(video)) {
                        badgeEl.textContent = 'No Face';
                        badgeEl.className = 'text-xs px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 font-semibold';
                        statusEl.textContent = 'No face detected (camera covered or too dark) — logging paused.';
                        drawNoFaceBanner(ctx, overlay.width, overlay.height, 'CAMERA COVERED — NO FACE');
                        return;
                    }

                    const res = await faceapi
                        .detectSingleFace(video, new faceapi.TinyFaceDetectorOptions({
                            inputSize: 320,
                            scoreThreshold: 0.62
                        }))
                        .withFaceExpressions();

                    const validFace = res &&
                        res.detection.box.width >= 60 &&
                        res.detection.box.height >= 60 &&
                        res.detection.box.width <= video.videoWidth * 0.85;

                    if (!validFace) {
                        badgeEl.textContent = 'No Face';
                        badgeEl.className = 'text-xs px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 font-semibold';
                        statusEl.textContent = 'No face detected — logging paused.';
                        drawNoFaceBanner(ctx, overlay.width, overlay.height, 'NO FACE DETECTED');
                        return;
                    }

                    badgeEl.textContent = 'Live';
                    badgeEl.className = 'text-xs px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold';

                    const picked = pickCalibratedEmotion(res.expressions);
                    const emotion = picked.emotion;
                    const score = picked.confidence;
                    statusEl.textContent = `Live: ${picked.summary}`;

                    const box = res.detection.box;
                    ctx.strokeStyle = '#4f46e5';
                    ctx.lineWidth = 2.5;
                    ctx.strokeRect(box.x, box.y, box.width, box.height);
                    ctx.fillStyle = '#4f46e5';
                    ctx.font = 'bold 14px sans-serif';
                    ctx.fillText(`${emotion.toUpperCase()} ${(score * 100).toFixed(0)}%`, box.x, Math.max(16, box.y - 6));

                    if (Date.now() - lastSent >= 4000) {
                        lastSent = Date.now();
                        const resp = await fetch(FACE_URL, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': csrfToken,
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                            },
                            body: JSON.stringify({
                                emotion,
                                confidence: Number(score.toFixed(4))
                            }),
                        });

                        if (resp.ok) {
                            const data = await resp.json();
                            const empty = document.getElementById('student-snapshot-empty');
                            if (empty) empty.remove();
                            const li = document.createElement('li');
                            li.className = 'py-2.5 flex items-center justify-between';
                            li.innerHTML = `<span class="font-semibold text-slate-800">${escapeHtml(data.emotion)}</span>
                                            <span class="text-xs text-slate-500 bg-slate-100 px-2.5 py-0.5 rounded-full">${escapeHtml(data.confidence)} &middot; ${escapeHtml(data.time)}</span>`;
                            snapList.prepend(li);
                            while (snapList.children.length > 8) snapList.lastElementChild.remove();
                        }
                    }
                }, 500);
            } catch (err) {
                statusEl.textContent = `Camera error: ${err.message}`;
                btnStart.disabled = false;
            }
        });

        btnStop.addEventListener('click', () => {
            if (timer) clearInterval(timer);
            if (stream) stream.getTracks().forEach(t => t.stop());
            video.srcObject = null;
            overlay.getContext('2d').clearRect(0, 0, overlay.width, overlay.height);
            btnStart.disabled = false;
            btnStop.disabled = true;
            badgeEl.textContent = 'Off';
            badgeEl.className = 'text-xs px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 font-semibold';
            statusEl.textContent = 'Camera stopped.';
        });

        document.getElementById('student-chat-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const input = document.getElementById('student-chat-input');
            const message = input.value.trim();
            if (!message) return;

            input.disabled = true;
            try {
                const resp = await fetch(CHAT_URL, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        message
                    }),
                });

                if (resp.ok) {
                    const chat = await resp.json();
                    const empty = document.getElementById('student-chat-empty');
                    if (empty) empty.remove();

                    const badge = chat.sentiment === 'positive' ?
                        'bg-emerald-100 text-emerald-800' :
                        (chat.sentiment === 'negative' ? 'bg-rose-100 text-rose-800' : 'bg-slate-200/80 text-slate-700');
                    const label = chat.sentiment.charAt(0).toUpperCase() + chat.sentiment.slice(1);

                    const chatList = document.getElementById('student-chat-list');
                    const wrapper = document.createElement('div');
                    wrapper.className = 'p-3.5 rounded-xl bg-indigo-50/80 border border-indigo-100';
                    wrapper.innerHTML = `
                        <div class="flex items-center justify-between text-xs mb-1.5">
                            <span class="font-semibold text-slate-900">${escapeHtml(chat.user_name)} <span class="text-indigo-600 font-bold">(You)</span></span>
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full font-semibold ${badge}">${label}</span>
                                <span class="text-slate-400">${escapeHtml(chat.time)}</span>
                            </div>
                        </div>
                        <p class="text-sm text-slate-700">${escapeHtml(chat.message)}</p>
                    `;
                    chatList.appendChild(wrapper);
                    chatList.scrollTop = chatList.scrollHeight;
                    input.value = '';
                } else if (resp.status === 419) {
                    alert('Session expired (419). Please refresh the page and try again.');
                } else {
                    const err = await resp.json().catch(() => ({}));
                    alert(`Chat failed (HTTP ${resp.status}): ${err.message || 'Check server logs.'}`);
                }
            } catch (err) {
                alert(`Network error: ${err.message}`);
            } finally {
                input.disabled = false;
                input.focus();
            }
        });
    </script>
</x-app-layout>