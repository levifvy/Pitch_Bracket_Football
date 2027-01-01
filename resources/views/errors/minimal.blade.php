<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ config('app.name') }}</title>
    {{-- Inline styles: this page must work even if the compiled assets are missing --}}
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #190a2f; color: #fff; font-family: Figtree, ui-sans-serif, system-ui, sans-serif; }
        main { padding: 2rem; text-align: center; }
        .code { margin: 0; font-size: clamp(6rem, 25vw, 12rem); font-weight: 700; line-height: 1; letter-spacing: -.03em; color: #4fd58b; }
        h1 { margin: 1rem 0 2rem; font-size: 1.375rem; font-weight: 500; text-wrap: balance; }
        a { display: inline-block; padding: .75rem 1.5rem; border-radius: .5rem; background: #fff; color: #190a2f; font-weight: 600; text-decoration: none; }
        a:hover { background: #ece4f8; }
    </style>
</head>
<body>
    <main>
        <p class="code">@yield('code')</p>
        <h1>@yield('message')</h1>
        <a href="/">{{ __('Back to home') }}</a>
    </main>
</body>
</html>
