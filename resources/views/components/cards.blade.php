@props(['yellow', 'red'])

<span title="{{ __('Yellow cards') }}">{{ $yellow ?? 0 }} <span class="booking bg-yellow-400"></span></span>
<span title="{{ __('Red cards') }}" class="ml-3">{{ $red ?? 0 }} <span class="booking bg-red-600"></span></span>
