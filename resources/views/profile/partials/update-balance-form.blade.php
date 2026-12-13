<section>
    <header>
        <h2 class="text-base font-semibold text-ink">Starting balance</h2>
        <p class="mt-1 text-sm text-ink-muted">The money you already had when you started using FinTrack. It's added to your total balance, but never counted as income.</p>
    </header>

    <form method="post" action="{{ route('profile.balance') }}" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="opening_balance" value="Amount" />
            <x-money-input name="opening_balance" :value="old('opening_balance', $user->opening_balance)" required />
            <x-input-error :messages="$errors->balance->get('opening_balance')" class="mt-2" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>Save starting balance</x-primary-button>

            @if (session('status') === 'balance-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2000)" class="text-sm text-ink-muted">Starting balance saved.</p>
            @endif
        </div>
    </form>
</section>
