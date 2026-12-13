<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title') · FinTrack</title>
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        {{-- Inline styles on purpose: this page must render even when the app or its assets are broken. --}}
        <style>
            body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #F3F5F2; color: #14231C;
                   font-family: "Plus Jakarta Sans", ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif; }
            main { max-width: 26rem; padding: 2rem 1.5rem; text-align: center; }
            .code { font-size: .875rem; font-weight: 600; color: #5B6B63; font-variant-numeric: tabular-nums; }
            h1 { margin: .5rem 0 0; font-size: 1.5rem; letter-spacing: -.01em; }
            p { margin: .75rem 0 0; color: #5B6B63; line-height: 1.6; }
            a { display: inline-block; margin-top: 1.75rem; padding: .625rem 1.125rem; border-radius: .75rem; background: #0E4A3A;
                color: #fff; font-weight: 600; font-size: .875rem; text-decoration: none; }
            a:hover { background: #0A3A2D; }
            a:focus-visible { outline: 2px solid #0E4A3A; outline-offset: 3px; }
        </style>
    </head>
    <body>
        <main>
            <img src="{{ asset('favicon.svg') }}" alt="" width="40" height="40">
            <p class="code">Error @yield('code')</p>
            <h1>@yield('title')</h1>
            <p>@yield('message')</p>
            <a href="{{ url('/dashboard') }}">Back to dashboard</a>
        </main>
    </body>
</html>
