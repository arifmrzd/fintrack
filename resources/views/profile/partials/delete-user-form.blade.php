<section class="space-y-6">
    <header>
        <h2 class="text-base font-semibold text-ink">Delete account</h2>

        <p class="mt-1 text-sm text-ink-muted">
            This permanently removes your account and every transaction, category, budget and savings goal in it. <a href="{{ route('transactions.export') }}" class="link">Export your transactions to CSV</a> first if you want a copy.
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >Delete account</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-base font-semibold text-ink">
                Delete your account?
            </h2>

            <p class="mt-1 text-sm text-ink-muted">
                Everything in it is removed for good and can't be restored. Enter your password to confirm.
            </p>

            <div class="mt-6">
                <x-input-label for="password" value="Password" />

                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    autocomplete="current-password"
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">
                    {{ __('Cancel') }}
                </x-secondary-button>

                <x-danger-button class="ms-3">Delete account</x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
