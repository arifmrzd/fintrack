<x-app-layout title="New savings goal">
    <div class="card max-w-2xl p-5 sm:p-6">
        <form method="POST" action="{{ route('savings-goals.store') }}">
            @csrf
            @include('savings-goals._form')

            <div class="mt-8 flex justify-end gap-3 border-t border-line pt-5">
                <a href="{{ route('savings-goals.index') }}" class="btn-secondary">Cancel</a>
                <x-primary-button>Create goal</x-primary-button>
            </div>
        </form>
    </div>
</x-app-layout>
