<x-guest-layout title="Confirm password">
    <h1 class="text-2xl font-bold tracking-tight">Confirm your password</h1>
    <p class="mt-1 text-sm text-ink-muted">This page changes account security, so enter your password again to continue.</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="mt-8 space-y-5">
        @csrf

        <div>
            <x-input-label for="password" value="Password" />
            <x-text-input id="password" type="password" name="password" required autofocus autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <x-primary-button class="w-full">Confirm</x-primary-button>
    </form>
</x-guest-layout>
