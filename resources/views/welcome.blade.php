<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>BimodalSense &mdash; Real-Time Student Engagement Analytics</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-950 text-white selection:bg-indigo-500 selection:text-white">
        <div class="relative min-h-screen overflow-hidden flex flex-col">
            <!-- Soft background glow -->
            <div class="pointer-events-none absolute -top-40 left-1/2 -translate-x-1/2 w-[56rem] h-[28rem] rounded-full bg-gradient-to-tr from-indigo-600/30 via-sky-500/20 to-emerald-400/20 blur-3xl"></div>

            <!-- Top Navbar -->
            <header class="relative z-10 max-w-7xl w-full mx-auto px-6 py-6 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <x-application-logo class="h-10 w-10 shadow-lg rounded-xl" />
                    <div>
                        <span class="block text-base font-bold tracking-tight">BimodalSense</span>
                        <span class="block text-[11px] text-slate-400">Face + Chat Engagement AI</span>
                    </div>
                </div>

                @if (Route::has('login'))
                    <nav class="flex items-center gap-3">
                        @auth
                            <a href="{{ url('/dashboard') }}"
                               class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-sm font-semibold shadow-lg shadow-indigo-600/30 transition">
                                Go to Dashboard &rarr;
                            </a>
                        @else
                            <a href="{{ route('login') }}"
                               class="px-4 py-2 rounded-lg text-sm font-medium text-slate-200 hover:text-white hover:bg-white/10 transition">
                                Log in
                            </a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}"
                                   class="px-4 py-2 rounded-lg bg-white text-slate-900 hover:bg-slate-100 text-sm font-semibold transition">
                                    Register
                                </a>
                            @endif
                        @endauth
                    </nav>
                @endif
            </header>

            <!-- Hero Section -->
            <main class="relative z-10 flex-1 flex items-center">
                <div class="max-w-7xl w-full mx-auto px-6 py-12 grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
                    <div class="lg:col-span-7 space-y-6">
                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-indigo-500/15 border border-indigo-400/30 text-indigo-300 text-xs font-semibold">
                            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                            Real-Time Late-Fusion Bimodal Analytics
                        </span>

                        <h1 class="text-4xl sm:text-5xl font-extrabold tracking-tight leading-tight">
                            Understand Class Engagement in Real Time&mdash;
                            <span class="bg-gradient-to-r from-indigo-400 via-sky-400 to-emerald-400 bg-clip-text text-transparent">
                                Without Storing Raw Video.
                            </span>
                        </h1>

                        <p class="text-base sm:text-lg text-slate-300 max-w-2xl leading-relaxed">
                            BimodalSense pairs privacy-preserving in-browser facial expression recognition with bilingual negation-aware chat sentiment analysis, giving lecturers an instant companion dashboard alongside Zoom or Google Meet.
                        </p>

                        <div class="flex flex-wrap items-center gap-4 pt-2">
                            @auth
                                <a href="{{ url('/dashboard') }}"
                                   class="px-6 py-3 rounded-xl bg-indigo-600 hover:bg-indigo-500 font-semibold text-sm shadow-xl shadow-indigo-600/30 transition">
                                    Open Workspace &rarr;
                                </a>
                            @else
                                <a href="{{ route('login') }}"
                                   class="px-6 py-3 rounded-xl bg-indigo-600 hover:bg-indigo-500 font-semibold text-sm shadow-xl shadow-indigo-600/30 transition">
                                    Sign In to Platform &rarr;
                                </a>
                                @if (Route::has('register'))
                                    <a href="{{ route('register') }}"
                                       class="px-6 py-3 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 font-semibold text-sm transition">
                                        Create Student Account
                                    </a>
                                @endif
                            @endauth
                        </div>
                    </div>

                    <!-- Feature Preview Cards -->
                    <div class="lg:col-span-5 space-y-4">
                        <div class="p-5 rounded-2xl bg-white/5 border border-white/10 backdrop-blur-sm">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-xs font-semibold uppercase tracking-wider text-sky-400">Modality 01</span>
                                <span class="text-xs px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300">Edge AI</span>
                            </div>
                            <h3 class="font-semibold text-white">Facial Expression Telemetry</h3>
                            <p class="text-sm text-slate-400 mt-1">Runs directly in the student browser with no-face guards and class-balanced emotion calibration.</p>
                        </div>

                        <div class="p-5 rounded-2xl bg-white/5 border border-white/10 backdrop-blur-sm">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-xs font-semibold uppercase tracking-wider text-indigo-400">Modality 02</span>
                                <span class="text-xs px-2 py-0.5 rounded-full bg-indigo-500/20 text-indigo-300">EN + ID NLP</span>
                            </div>
                            <h3 class="font-semibold text-white">Negation-Aware Chat Sentiment</h3>
                            <p class="text-sm text-slate-400 mt-1">Accurately flags confusion phrases like &ldquo;I don't understand&rdquo; or &ldquo;kurang jelas&rdquo; in real time.</p>
                        </div>

                        <div class="p-5 rounded-2xl bg-white/5 border border-white/10 backdrop-blur-sm">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-xs font-semibold uppercase tracking-wider text-emerald-400">Decision Support</span>
                                <span class="text-xs px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-300">CSV + Print</span>
                            </div>
                            <h3 class="font-semibold text-white">Student-Only Live Monitor &amp; Reports</h3>
                            <p class="text-sm text-slate-400 mt-1">Per-student status cards, disengagement alerts, Chart.js trends, and one-click CSV export.</p>
                        </div>
                    </div>
                </div>
            </main>

            <footer class="relative z-10 border-t border-white/10 py-5 text-center text-xs text-slate-500">
                BimodalSense &middot; Built with Laravel 11, Tailwind CSS, Chart.js &amp; TensorFlow.js
            </footer>
        </div>
    </body>
</html>