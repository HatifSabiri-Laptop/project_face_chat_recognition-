<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'BimodalSense') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-900 antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center px-4 py-8 bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950">
            <div class="flex flex-col items-center">
                <a href="/" class="flex items-center gap-3">
                    <x-application-logo class="w-12 h-12 shadow-lg rounded-2xl" />
                    <div class="text-white">
                        <span class="block text-xl font-bold tracking-tight">BimodalSense</span>
                        <span class="block text-xs text-slate-400">Student Engagement Platform</span>
                    </div>
                </a>
            </div>

            <div class="w-full sm:max-w-md mt-7 px-7 py-7 bg-white shadow-2xl shadow-black/30 rounded-2xl border border-slate-100">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>