@if (session('success') || session('error'))
    @php $isError = (bool) session('error'); @endphp
    <div
        x-data="{ show: true }"
        x-show="show"
        x-init="setTimeout(() => show = false, 6000)"
        x-transition.opacity.duration.300ms
        role="{{ $isError ? 'alert' : 'status' }}"
        @class([
            'mb-6 flex items-start gap-3 rounded-xl border px-4 py-3 text-sm',
            'border-income/20 bg-income-soft text-income' => ! $isError,
            'border-expense/20 bg-expense-soft text-expense' => $isError,
        ])
    >
        @if ($isError)
            <x-lucide-triangle-alert class="mt-0.5 h-4 w-4 shrink-0" />
        @else
            <x-lucide-circle-check class="mt-0.5 h-4 w-4 shrink-0" />
        @endif
        <p class="flex-1 font-medium">{{ session('error') ?? session('success') }}</p>
        <button type="button" class="-m-1 rounded p-1 opacity-70 hover:opacity-100" @click="show = false" aria-label="Dismiss">
            <x-lucide-x class="h-4 w-4" />
        </button>
    </div>
@endif
