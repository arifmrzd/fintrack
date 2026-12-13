<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name', 'FinTrack') }}</title>

        @include('layouts.partials.head')
    </head>
    <body class="font-sans antialiased">
        <div class="grid min-h-screen lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
            <aside class="relative hidden overflow-hidden bg-brand p-12 text-white lg:flex lg:flex-col">
                <x-application-logo inverse />

                <div class="mt-auto max-w-md">
                    <p class="text-4xl font-bold leading-tight tracking-tight">Know where every rupiah goes.</p>
                    <p class="mt-4 text-base leading-relaxed text-brand-100">
                        Record income and expenses, set a monthly budget for each category, and watch your savings goals fill up.
                    </p>
                </div>

                <dl class="mt-12 grid max-w-md grid-cols-3 gap-6 border-t border-white/15 pt-6 text-sm">
                    <div>
                        <dt class="text-brand-100">Track</dt>
                        <dd class="mt-1 font-semibold">Daily spending</dd>
                    </div>
                    <div>
                        <dt class="text-brand-100">Plan</dt>
                        <dd class="mt-1 font-semibold">Monthly budgets</dd>
                    </div>
                    <div>
                        <dt class="text-brand-100">Grow</dt>
                        <dd class="mt-1 font-semibold">Savings goals</dd>
                    </div>
                </dl>
            </aside>

            <main class="flex flex-col justify-center px-6 py-12 sm:px-12">
                <div class="mx-auto w-full max-w-sm">
                    <a href="{{ url('/') }}" class="mb-10 inline-block lg:hidden">
                        <x-application-logo />
                    </a>
                    {{ $slot }}
                </div>
            </main>
        </div>
    </body>
</html>
