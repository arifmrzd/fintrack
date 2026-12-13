<x-guest-layout title="Reset password">
    <h1 class="text-2xl font-bold tracking-tight">Reset your password</h1>
    <p class="mt-1 text-sm text-ink-muted">Enter your account email and we'll send you a link to choose a new password.</p>

    <x-auth-session-status class="mt-6" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5">
        @csrf

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus placeholder="email@example.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <x-primary-button class="w-full">Send reset link</x-primary-button>
        <p class="text-center text-sm"><a href="{{ route('login') }}" class="link">Back to log in</a></p>
    </form>
</x-guest-layout>
