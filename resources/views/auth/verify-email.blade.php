<x-guest-layout title="Verify email">
    <h1 class="text-2xl font-bold tracking-tight">Verify your email</h1>
    <p class="mt-1 text-sm text-ink-muted">We'll send a verification link to {{ auth()->user()->email }}. Open it to confirm the address is yours.</p>

    @if (session('status') == 'verification-link-sent')
        <p class="mt-6 rounded-lg bg-income-soft px-4 py-3 text-sm font-medium text-income" role="status">Verification link sent. Check your inbox.</p>
    @endif

    <div class="mt-8 space-y-4">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button class="w-full">Send verification link</x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="text-center">
            @csrf
            <button type="submit" class="link text-sm">Log out</button>
        </form>
    </div>
</x-guest-layout>
