@php
    $links = [
        ['route' => 'dashboard', 'match' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'layout-dashboard'],
        ['route' => 'transactions.index', 'match' => 'transactions.*', 'label' => 'Transactions', 'icon' => 'arrow-left-right'],
        ['route' => 'recurring.index', 'match' => 'recurring.*', 'label' => 'Recurring', 'icon' => 'repeat'],
        ['route' => 'categories.index', 'match' => 'categories.*', 'label' => 'Categories', 'icon' => 'tags'],
        ['route' => 'budgets.index', 'match' => 'budgets.*', 'label' => 'Budgets', 'icon' => 'wallet'],
        ['route' => 'savings-goals.index', 'match' => 'savings-goals.*', 'label' => 'Savings goals', 'icon' => 'piggy-bank'],
        ['route' => 'analytics.index', 'match' => 'analytics.*', 'label' => 'Analytics', 'icon' => 'chart-line'],
    ];
@endphp

<aside
    class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-line bg-white transition-transform duration-200 lg:translate-x-0"
    :class="nav && '!translate-x-0'"
    x-trap.inert.noscroll="nav"
    aria-label="Main navigation"
>
    <div class="flex h-16 items-center justify-between px-5">
        <a href="{{ route('dashboard') }}" class="rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
            <x-application-logo />
        </a>
        <button type="button" class="btn-ghost -mr-2 lg:hidden" @click="nav = false" aria-label="Close navigation">
            <x-lucide-x class="h-5 w-5" />
        </button>
    </div>

    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
        @foreach ($links as $link)
            <x-nav-link :href="route($link['route'])" :active="request()->routeIs($link['match'])" :icon="$link['icon']">
                {{ $link['label'] }}
            </x-nav-link>
        @endforeach
    </nav>

    <div class="border-t border-line p-3">
        <x-nav-link :href="route('profile.edit')" :active="request()->routeIs('profile.*')" icon="user">Profile</x-nav-link>
    </div>
</aside>
