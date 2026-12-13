<x-app-layout title="Edit recurring transaction">
    <div class="card max-w-2xl p-5 sm:p-6">
        <form method="POST" action="{{ route('recurring.update', $rule) }}">
            @csrf
            @method('PUT')
            @include('recurring._form')

            <div class="mt-8 flex items-center justify-end gap-3 border-t border-line pt-5">
                <a href="{{ route('recurring.index') }}" class="btn-secondary">Cancel</a>
                <x-primary-button>Save changes</x-primary-button>
            </div>
        </form>
    </div>
</x-app-layout>
