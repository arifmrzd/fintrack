<x-app-layout title="Edit category">
    <div class="card max-w-2xl p-5 sm:p-6">
        <form method="POST" action="{{ route('categories.update', $category) }}">
            @csrf
            @method('PUT')
            @include('categories._form')

            <div class="mt-8 flex justify-end gap-3 border-t border-line pt-5">
                <a href="{{ route('categories.index') }}" class="btn-secondary">Cancel</a>
                <x-primary-button>Save changes</x-primary-button>
            </div>
        </form>
    </div>
</x-app-layout>
