<x-app-layout title="Add transaction">
    <div class="card max-w-2xl p-5 sm:p-6">
        <form method="POST" action="{{ route('transactions.store') }}">
            @csrf
            @include('transactions._form')

            <div class="mt-8 flex items-center justify-end gap-3 border-t border-line pt-5">
                <a href="{{ route('transactions.index') }}" class="btn-secondary">Cancel</a>
                <x-primary-button>Save transaction</x-primary-button>
            </div>
        </form>
    </div>
</x-app-layout>
