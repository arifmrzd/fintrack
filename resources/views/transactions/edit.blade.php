<x-app-layout title="Edit transaction">
    <div class="card max-w-2xl p-5 sm:p-6">
        <form method="POST" action="{{ route('transactions.update', $transaction) }}">
            @csrf
            @method('PUT')
            @include('transactions._form')

            <div class="mt-8 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-5">
                <button type="button" class="btn-ghost text-expense hover:bg-expense-soft hover:text-expense"
                    x-data x-on:click="$dispatch('confirm-delete', @js(['action' => route('transactions.destroy', $transaction), 'title' => 'Delete this transaction?', 'message' => 'It will no longer count toward your balance, budgets, or reports.']))">
                    <x-lucide-trash-2 class="h-4 w-4" /> Delete
                </button>
                <div class="flex gap-3">
                    <a href="{{ route('transactions.index') }}" class="btn-secondary">Cancel</a>
                    <x-primary-button>Save changes</x-primary-button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
