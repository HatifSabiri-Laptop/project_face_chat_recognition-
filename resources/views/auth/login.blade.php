@php
    $throttleSeconds = 0;

    if ($errors->has('email') && preg_match('/(\d+)\s*(seconds?|detik)/i', $errors->first('email'), $matches)) {
        $throttleSeconds = (int) $matches[1];
    }
@endphp

<x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}"
          x-data="{
              remaining: {{ $throttleSeconds }},
              timer: null,
              init() {
                  if (this.remaining > 0) {
                      this.timer = setInterval(() => {
                          if (this.remaining > 0) {
                              this.remaining--;
                          }
                          if (this.remaining <= 0) {
                              clearInterval(this.timer);
                          }
                      }, 1000);
                  }
              }
          }">
        @csrf

        @if ($throttleSeconds > 0)
            <div class="mb-4 p-3 rounded-md text-sm border"
                 :class="remaining > 0 ? 'bg-red-50 border-red-200 text-red-700' : 'bg-green-50 border-green-200 text-green-700'">
                <div x-show="remaining > 0">
                    Too many login attempts. Please try again in
                    <strong x-text="remaining"></strong>
                    <span x-text="remaining === 1 ? 'second' : 'seconds'"></span>.
                </div>
                <div x-show="remaining <= 0" style="display: none;">
                    Cooldown finished. You may try logging in again now.
                </div>
            </div>
        @endif

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            @if ($throttleSeconds <= 0)
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            @endif
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="remember">
                <span class="ms-2 text-sm text-gray-600">{{ __('Remember me') }}</span>
            </label>
        </div>

        <div class="flex items-center justify-end mt-4">
            @if (Route::has('password.request'))
                <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif

            <x-primary-button class="ms-3"
                              x-bind:disabled="remaining > 0"
                              x-bind:class="remaining > 0 ? 'opacity-50 cursor-not-allowed' : ''">
                <span x-text="remaining > 0 ? 'Wait (' + remaining + 's)' : '{{ __('Log in') }}'">
                    {{ __('Log in') }}
                </span>
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>