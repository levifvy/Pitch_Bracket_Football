<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#1c0d38">

<link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="32x32">
<link rel="icon" href="{{ asset('favicon.svg') }}?v=2" type="image/svg+xml">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=2">
<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=barlow-condensed:600,700|figtree:400,500,600&display=swap" rel="stylesheet">

{{-- Runs before the first paint, so a dark page never flashes white --}}
<script>
    if ((localStorage.getItem('theme') ?? (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')) === 'dark') {
        document.documentElement.classList.add('dark');
    }
</script>

@vite(['resources/css/app.css', 'resources/js/app.js'])
