@props(['title' => 'Account', 'description' => null])
<!DOCTYPE html>
<html lang="en">
<head>
    <title>{{ $title }} · Manager Football Teams</title>
    @include('layouts.partials.head')
</head>
<body class="bg-white font-sans text-gray-900 antialiased">
    <div class="grid min-h-dvh lg:grid-cols-2">
        <div class="flex flex-col px-4 py-6 sm:px-10">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 self-start text-brand-950">
                <x-application-logo class="h-9 w-auto" />
                <span class="display text-2xl">Manager Football Teams</span>
            </a>
            <main class="m-auto w-full max-w-sm py-12">
                <h1 class="display text-4xl text-brand-950">{{ $title }}</h1>
                @if ($description)
                    <p class="mt-2 text-gray-600">{{ $description }}</p>
                @endif
                <div class="mt-8">{{ $slot }}</div>
            </main>
        </div>
        <div class="relative hidden bg-brand-950 lg:block">
            <img src="{{ asset('img/cancha3.jpg') }}" alt="" class="absolute inset-0 size-full object-cover opacity-90">
            <div class="absolute inset-0 bg-linear-to-t from-brand-950/80 to-transparent"></div>
        </div>
    </div>
</body>
</html>
