@props(['game'])

@php($status = $game->status())
<span @class([
    'inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium whitespace-nowrap',
    'bg-success-tint text-success' => $status === 'played',
    'bg-danger-tint text-danger' => $status === 'pending',
    'bg-gray-100 text-gray-700' => $status === 'upcoming',
])>{{ ['played' => 'Played', 'pending' => 'Result pending', 'upcoming' => 'Upcoming'][$status] }}</span>
