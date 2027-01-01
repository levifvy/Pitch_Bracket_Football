<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <title>@yield('title', 'Home') · {{ config('app.name') }}</title>
    @include('layouts.partials.head')
</head>
<body class="flex min-h-dvh flex-col bg-gray-50 bg-page bg-no-repeat font-sans text-gray-900 antialiased">
    @include('layouts.partials.header')
    @include('layouts.partials.flash')

    <main id="content" class="grow">
        @hasSection('full')
            @yield('full')
        @else
            <div class="shell py-10 sm:py-14">
                @yield('content')
            </div>
        @endif
    </main>

    @include('layouts.partials.footer')
    @include('layouts.partials.confirm-dialog')
</body>
</html>
