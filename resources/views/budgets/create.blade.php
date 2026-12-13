<x-app-layout title="Set budget">
    <div class="card max-w-2xl p-5 sm:p-6">
        <form method="POST" action="{{ route('budgets.store') }}">
            @csrf
            @include('budgets._form')

            <div class="mt-8 flex justify-end gap-3 border-t border-line pt-5">
                <a href="{{ route('budgets.index', ['month' => $budget->period?->format('Y-m')]) }}" class="btn-secondary">Cancel</a>
                <x-primary-button>Save budget</x-primary-button>
            </div>
        </form>
    </div>
</x-app-layout>
