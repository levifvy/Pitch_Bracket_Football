{{-- The same drawing as public/favicon.svg --}}
@php($id = 'logo-' . Str::random(6))
<svg {{ $attributes }} viewBox="0 0 64 64" fill="none" aria-hidden="true">
    <defs><linearGradient id="{{ $id }}" x1="6" y1="4" x2="58" y2="62" gradientUnits="userSpaceOnUse"><stop stop-color="#8450cb" /><stop offset=".55" stop-color="#4a46b8" /><stop offset="1" stop-color="#2fbf8a" /></linearGradient></defs>
    <rect width="64" height="64" rx="15" fill="url(#{{ $id }})" />
    <circle cx="32" cy="32" r="21" fill="#fff"/>
    <path d="m32 22.500 9 6.500-3.400 10.600H26.400L23 29l9-6.500Z" fill="#1c0d38"/>
    <path d="M32 22.500v-9.900M41 29l9.500-3M37.600 39.600l5.800 8.100M26.400 39.600l-5.800 8.100M23 29l-9.500-3" stroke="#1c0d38" stroke-width="3.200" stroke-linecap="round"/>
</svg>
