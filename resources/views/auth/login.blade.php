<x-guest-layout title="Log in">
    <h1 class="text-2xl font-bold tracking-tight">Log in</h1>
    @if (config('fintrack.registration'))
        <p class="mt-1 text-sm text-ink-muted">
            New to FinTrack? <a href="{{ route('register') }}" class="link">Create an account</a>
        </p>
    @endif

    <x-auth-session-status class="mt-6" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
        @csrf

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="email@example.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <div class="flex items-center justify-between">
                <x-input-label for="password" value="Password" />
                @if (Route::has('password.request'))
                    <a class="link mb-1.5 text-sm" href="{{ route('password.request') }}">Forgot password?</a>
                @endif
            </div>
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <label for="remember_me" class="flex items-center gap-2 text-sm text-ink-muted">
            <input id="remember_me" type="checkbox" class="rounded border-line text-brand focus:ring-brand" name="remember">
            Keep me logged in
        </label>

        <x-primary-button class="w-full">Log in</x-primary-button>
    </form>
</x-guest-layout>
