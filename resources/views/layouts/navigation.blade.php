<nav x-data="{ open: false }" class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-200/80 shadow-sm">
    @php
        $roleName = auth()->user()->getRoleNames()->first() ?? 'student';
        $roleBadge = match ($roleName) {
            'admin' => 'bg-rose-50 text-rose-700 border border-rose-200',
            'lecturer' => 'bg-indigo-50 text-indigo-700 border border-indigo-200',
            default => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
        };

        $navBtn = fn (bool $active) => $active
            ? 'inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-sm font-semibold bg-indigo-600 text-white shadow-sm shadow-indigo-600/25 transition-all duration-150'
            : 'inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-sm font-medium bg-white text-slate-700 border border-slate-200 shadow-sm hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700 hover:-translate-y-0.5 hover:shadow transition-all duration-150';

        $mobileBtn = fn (bool $active) => $active
            ? 'flex items-center gap-2.5 w-full px-3.5 py-2.5 rounded-xl text-sm font-semibold bg-indigo-600 text-white shadow-sm transition'
            : 'flex items-center gap-2.5 w-full px-3.5 py-2.5 rounded-xl text-sm font-medium bg-slate-50 text-slate-700 border border-slate-200/80 hover:bg-indigo-50 hover:border-indigo-300 hover:text-indigo-700 transition';
    @endphp

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex items-center gap-6">
                <!-- Brand Logo -->
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 shrink-0 group">
                    <x-application-logo class="h-9 w-9 shadow-sm rounded-xl transition-transform duration-150 group-hover:scale-105" />
                    <div class="leading-tight">
                        <span class="block text-sm font-bold tracking-tight text-slate-900">BimodalSense</span>
                        <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-400">Engagement AI</span>
                    </div>
                </a>

                <!-- Desktop Role Navigation Buttons -->
                <div class="hidden sm:flex items-center gap-2">
                    <!-- All Roles: Dashboard -->
                    <a href="{{ route('dashboard') }}" class="{{ $navBtn(request()->routeIs('dashboard')) }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                        <span>Dashboard</span>
                    </a>

                    <!-- Admin & Lecturer Buttons -->
                    @hasanyrole('admin|lecturer')
                        <a href="{{ route('live-monitor.index') }}" class="{{ $navBtn(request()->routeIs('live-monitor.*')) }}">
                            <span class="w-2 h-2 rounded-full {{ request()->routeIs('live-monitor.*') ? 'bg-emerald-300' : 'bg-emerald-500' }} animate-pulse"></span>
                            <span>Live Monitor</span>
                        </a>

                        <a href="{{ route('analytics.index') }}" class="{{ $navBtn(request()->routeIs('analytics.*')) }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                            </svg>
                            <span>Analytics</span>
                        </a>

                        <a href="{{ route('courses.index') }}" class="{{ $navBtn(request()->routeIs('courses.*', 'sessions.*')) }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                            <span>Courses</span>
                        </a>
                    @endhasanyrole

                    <!-- Student Button -->
                    @role('student')
                        <a href="{{ route('classroom.index') }}" class="{{ $navBtn(request()->routeIs('classroom.*')) }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                            </svg>
                            <span>Classroom</span>
                        </a>
                    @endrole

                    <!-- Admin-Only Button -->
                    @role('admin')
                        <a href="{{ url('/admin/users') }}" class="{{ $navBtn(request()->is('admin/users*')) }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span>Users</span>
                        </a>
                    @endrole
                </div>
            </div>

            <!-- Right Side: Role Badge + Account Dropdown -->
            <div class="hidden sm:flex sm:items-center gap-3">
                <span class="px-3 py-1 rounded-full text-xs font-semibold capitalize {{ $roleBadge }}">
                    {{ $roleName }}
                </span>

                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center gap-2 px-3.5 py-2 border border-slate-200 text-sm font-medium rounded-xl text-slate-700 bg-white shadow-sm hover:border-indigo-300 hover:bg-slate-50 focus:outline-none transition-all duration-150">
                            <span>{{ Auth::user()->name }}</span>
                            <svg class="fill-current h-4 w-4 text-slate-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')"
                                onclick="event.preventDefault(); this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Mobile Hamburger Button -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-xl border border-slate-200 text-slate-600 hover:text-indigo-700 hover:bg-indigo-50 hover:border-indigo-300 focus:outline-none transition">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Mobile Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden border-t border-slate-200 bg-white">
        <div class="py-3 space-y-2 px-4">
            <a href="{{ route('dashboard') }}" class="{{ $mobileBtn(request()->routeIs('dashboard')) }}">
                <span>Dashboard</span>
            </a>

            @hasanyrole('admin|lecturer')
                <a href="{{ route('live-monitor.index') }}" class="{{ $mobileBtn(request()->routeIs('live-monitor.*')) }}">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Live Monitor</span>
                </a>
                <a href="{{ route('analytics.index') }}" class="{{ $mobileBtn(request()->routeIs('analytics.*')) }}">
                    <span>Analytics</span>
                </a>
                <a href="{{ route('courses.index') }}" class="{{ $mobileBtn(request()->routeIs('courses.*', 'sessions.*')) }}">
                    <span>Courses</span>
                </a>
            @endhasanyrole

            @role('student')
                <a href="{{ route('classroom.index') }}" class="{{ $mobileBtn(request()->routeIs('classroom.*')) }}">
                    <span>Classroom</span>
                </a>
            @endrole

            @role('admin')
                <a href="{{ url('/admin/users') }}" class="{{ $mobileBtn(request()->is('admin/users*')) }}">
                    <span>Users</span>
                </a>
            @endrole
        </div>

        <div class="pt-4 pb-3 border-t border-slate-200">
            <div class="px-4 flex items-center justify-between">
                <div>
                    <div class="font-semibold text-base text-slate-800">{{ Auth::user()->name }}</div>
                    <div class="font-medium text-sm text-slate-500">{{ Auth::user()->email }}</div>
                </div>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold capitalize {{ $roleBadge }}">
                    {{ $roleName }}
                </span>
            </div>

            <div class="mt-3 space-y-1 px-2">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-responsive-nav-link :href="route('logout')"
                        onclick="event.preventDefault(); this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>