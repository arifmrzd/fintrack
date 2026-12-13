{{--
    One shared delete confirmation for the whole app. Open it with:
    $dispatch('confirm-delete', { action: '/url', title: '...', message: '...' })
--}}
<div
    x-data="{ open: false, action: '', title: '', message: '' }"
    x-on:confirm-delete.window="action = $event.detail.action; title = $event.detail.title; message = $event.detail.message ?? ''; open = true; $nextTick(() => $refs.cancel.focus())"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-[70] grid place-items-center p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="confirm-title"
>
    <div class="absolute inset-0 bg-ink/40" x-on:click="open = false" x-show="open" x-transition.opacity></div>

    <div class="card relative w-full max-w-md p-6" x-show="open" x-transition>
        <div class="flex gap-4">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-expense-soft text-expense">
                <x-lucide-trash-2 class="h-5 w-5" />
            </span>
            <div>
                <h2 id="confirm-title" class="text-base font-semibold" x-text="title"></h2>
                <p class="mt-1 text-sm text-ink-muted" x-text="message" x-show="message"></p>
            </div>
        </div>

        <form method="POST" :action="action" class="mt-6 flex justify-end gap-3">
            @csrf
            @method('DELETE')
            <button type="button" class="btn-secondary" x-ref="cancel" x-on:click="open = false">Cancel</button>
            <button type="submit" class="btn-danger">Delete</button>
        </form>
    </div>
</div>
