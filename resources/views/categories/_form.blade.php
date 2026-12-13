<div x-data="{ icon: @js(old('icon', $category->icon)), color: @js(old('color', $category->color)), name: @js(old('name', $category->name)) }" class="space-y-6">
    <div class="flex items-center gap-3 rounded-xl bg-canvas p-3" aria-hidden="true">
        <span class="grid h-10 w-10 place-items-center rounded-lg" :style="`background-color: ${color}1A; color: ${color}`">
            @foreach (\App\Models\Category::ICONS as $name)
                <span x-show="icon === @js($name)" @if ($name !== $category->icon) style="display: none" @endif><x-dynamic-component :component="'lucide-'.$name" class="h-5 w-5" /></span>
            @endforeach
        </span>
        <span class="text-sm font-semibold" x-text="name || 'Category name'"></span>
    </div>

    @if ($category->exists)
        <div>
            <span class="label">Type</span>
            <p class="text-sm text-ink-muted">{{ $category->type->label() }} — the type can't be changed once the category exists.</p>
        </div>
    @else
        <fieldset>
            <legend class="label">Type</legend>
            <div class="flex gap-3">
                @foreach (['expense' => 'Expense', 'income' => 'Income'] as $value => $label)
                    <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-line px-4 py-2.5 text-sm font-medium has-[:checked]:border-brand has-[:checked]:bg-brand-50">
                        <input type="radio" name="type" value="{{ $value }}" class="text-brand focus:ring-brand" @checked(old('type', $category->type->value) === $value)>
                        {{ $label }}
                    </label>
                @endforeach
            </div>
            <x-input-error :messages="$errors->get('type')" class="mt-2" />
        </fieldset>
    @endif

    <div>
        <x-input-label for="name" value="Name" />
        <x-text-input id="name" name="name" type="text" maxlength="50" required x-model="name" :value="old('name', $category->name)" placeholder="e.g. Coffee" />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <fieldset>
        <legend class="label">Icon</legend>
        <div class="grid grid-cols-8 gap-1.5 sm:grid-cols-11">
            @foreach (\App\Models\Category::ICONS as $name)
                <label class="cursor-pointer" title="{{ str_replace('-', ' ', $name) }}">
                    <input type="radio" name="icon" value="{{ $name }}" x-model="icon" class="peer sr-only">
                    <span class="grid aspect-square place-items-center rounded-lg border border-line text-ink-muted hover:bg-canvas peer-checked:border-brand peer-checked:bg-brand-50 peer-checked:text-brand peer-focus-visible:ring-2 peer-focus-visible:ring-brand">
                        <x-dynamic-component :component="'lucide-'.$name" class="h-[18px] w-[18px]" />
                        <span class="sr-only">{{ str_replace('-', ' ', $name) }}</span>
                    </span>
                </label>
            @endforeach
        </div>
        <x-input-error :messages="$errors->get('icon')" class="mt-2" />
    </fieldset>

    <fieldset>
        <legend class="label">Color</legend>
        <div class="flex flex-wrap items-center gap-2">
            @foreach (\App\Models\Category::COLORS as $swatch)
                <label class="cursor-pointer">
                    <input type="radio" name="color" value="{{ $swatch }}" x-model="color" class="peer sr-only">
                    <span class="block h-8 w-8 rounded-full ring-offset-2 peer-checked:ring-2 peer-checked:ring-ink peer-focus-visible:ring-2 peer-focus-visible:ring-brand" style="background-color: {{ $swatch }}">
                        <span class="sr-only">{{ $swatch }}</span>
                    </span>
                </label>
            @endforeach
        </div>
        <x-input-error :messages="$errors->get('color')" class="mt-2" />
    </fieldset>
</div>
