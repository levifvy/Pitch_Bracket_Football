@props(['game'])

@php($status = $game->status())
<span @class([
    'inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium whitespace-nowrap',
    'bg-success-tint text-success' => $status === 'played',
    'bg-danger-tint text-danger' => in_array($status, ['pending', 'suspended'], true),
    'bg-brand-700 text-white' => $status === 'live',
    'bg-gray-100 text-gray-700' => $status === 'upcoming',
])>{{ ['played' => __('Played (match)'), 'live' => __('In progress'), 'suspended' => __('Suspended'), 'pending' => __('Result pending'), 'upcoming' => __('Upcoming')][$status] }}</span>
