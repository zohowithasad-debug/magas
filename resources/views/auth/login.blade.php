<x-guest-layout>
    <h1 class="text-display-md">Log in</h1>
    <x-auth-session-status class="mt-3" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-5 space-y-4">
        @csrf
        <div>
            <x-input-label for="email" value="Email address" />
            <x-text-input id="email" class="mt-1" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <div x-data="{ show: false }">
            <x-input-label for="password" value="Password" />
            <div class="relative mt-1">
                <x-text-input id="password" class="pe-16" ::type="show ? 'text' : 'password'" type="password" name="password" required autocomplete="current-password" />
                <button type="button" @click="show = ! show" :aria-pressed="show" class="absolute end-2 top-1/2 -translate-y-1/2 rounded-control px-2 py-1 text-xs font-semibold text-ink-600 hover:bg-ink-100"><span x-text="show ? 'Hide' : 'Show'">Show</span></button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <label for="remember_me" class="flex items-center gap-2 text-sm text-ink-700">
            <input id="remember_me" type="checkbox" class="rounded border-ink-300 text-brand-600 focus:ring-brand-500" name="remember"> Remember me
        </label>

        <div class="flex gap-3">
            <x-primary-button class="flex-1">Log in</x-primary-button>
            <x-ui.button variant="secondary" :href="route('register')" class="flex-1">Sign up for free</x-ui.button>
        </div>
        @if (Route::has('password.request'))
            <p class="text-sm"><a class="text-ink-600 underline hover:text-ink-900" href="{{ route('password.request') }}">Forgot your password?</a></p>
        @endif
    </form>

    @if (config('services.google.client_id'))
        <a href="{{ url('auth/google') }}" class="btn btn-secondary mt-5 w-full">Sign in with Google</a>
    @endif
</x-guest-layout>
