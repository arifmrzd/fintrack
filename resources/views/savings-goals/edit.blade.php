<x-app-layout title="Edit savings goal">
    <div class="card max-w-2xl p-5 sm:p-6">
        <form method="POST" action="{{ route('savings-goals.update', $goal) }}">
            @csrf
            @method('PUT')
            @include('savings-goals._form')

            <div class="mt-8 flex justify-end gap-3 border-t border-line pt-5">
                <a href="{{ route('savings-goals.show', $goal) }}" class="btn-secondary">Cancel</a>
                <x-primary-button>Save changes</x-primary-button>
            </div>
        </form>
    </div>
</x-app-layout>
