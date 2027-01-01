@props(['title' => 'Account'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <title>{{ $title }} · {{ config('app.name') }}</title>
    @include('layouts.partials.head')
</head>
<body class="flex min-h-dvh flex-col bg-gray-50 bg-page bg-no-repeat font-sans text-gray-900 antialiased">
    @include('layouts.partials.header')
    @include('layouts.partials.flash')

    <main id="content" class="grow">
        <div class="shell py-10 sm:py-14">
            {{ $slot }}
        </div>
    </main>

    @include('layouts.partials.footer')
    @include('layouts.partials.confirm-dialog')
</body>
</html>
