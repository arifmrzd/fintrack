<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name', 'FinTrack') }}</title>

        @include('layouts.partials.head')
    </head>
    <body class="font-sans antialiased" x-data="{ nav: false }" @keydown.escape.window="nav = false">
        <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:shadow-card">Skip to content</a>

        {{-- Mobile drawer backdrop --}}
        <div x-show="nav" x-transition.opacity x-cloak class="fixed inset-0 z-40 bg-ink/40 lg:hidden" @click="nav = false"></div>

        @include('layouts.navigation')

        <div class="min-h-screen lg:pl-64">
            <header class="sticky top-0 z-30 border-b border-line bg-canvas/95 backdrop-blur supports-[backdrop-filter]:bg-canvas/80">
                <div class="mx-auto flex h-16 max-w-7xl items-center gap-3 px-4 sm:px-6 lg:px-8">
                    <button type="button" class="btn-ghost -ml-2 lg:hidden" @click="nav = true" aria-label="Open navigation">
                        <x-lucide-menu class="h-5 w-5" />
                    </button>

                    <h1 class="truncate text-lg font-bold tracking-tight sm:text-xl">{{ $title }}</h1>

                    <div class="ml-auto flex items-center gap-2">
                        @unless (request()->routeIs('transactions.create', 'transactions.edit'))
                            <a href="{{ route('transactions.create') }}" class="btn-primary px-3 sm:px-4">
                                <x-lucide-plus class="h-4 w-4" />
                                <span class="hidden sm:inline">Add transaction</span>
                                <span class="sr-only sm:hidden">Add transaction</span>
                            </a>
                        @endunless

                        <x-dropdown align="right" width="w-56">
                            <x-slot name="trigger">
                                <button type="button" class="flex items-center gap-2 rounded-lg p-1.5 text-sm font-medium hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-brand" aria-label="Account menu">
                                    <span class="grid h-8 w-8 place-items-center rounded-full bg-brand-100 text-xs font-bold text-brand">
                                        {{ Str::of(Auth::user()->name)->explode(' ')->take(2)->map(fn ($w) => Str::upper(Str::substr($w, 0, 1)))->join('') }}
                                    </span>
                                    <x-lucide-chevron-down class="hidden h-4 w-4 text-ink-muted sm:block" />
                                </button>
                            </x-slot>

                            <x-slot name="content">
                                <div class="border-b border-line px-4 py-3">
                                    <p class="truncate text-sm font-semibold">{{ Auth::user()->name }}</p>
                                    <p class="truncate text-xs text-ink-muted">{{ Auth::user()->email }}</p>
                                </div>
                                <x-dropdown-link :href="route('profile.edit')">Profile</x-dropdown-link>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">
                                        Log out
                                    </x-dropdown-link>
                                </form>
                            </x-slot>
                        </x-dropdown>
                    </div>
                </div>
            </header>

            <main id="main" class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <x-flash />
                {{ $slot }}
            </main>
        </div>

        <x-confirm-dialog />
        @stack('scripts')
    </body>
</html>
