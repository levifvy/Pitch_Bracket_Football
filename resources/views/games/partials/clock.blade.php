{{-- Real times of the match and its only control. Needs $game and $editable --}}
@php
$live = $game->isLive();
$paused = $live && $game->isPaused();
$suspended = $game->isSuspended();
$finished = $game->finishedAt();
$pauses = $game->pauses();
$length = fn (int $seconds) => $seconds >= 3600 ? intdiv($seconds, 3600) . gmdate(':i:s', $seconds) : gmdate('i:s', $seconds);
$canSuspend = $game->started_at && ! $game->isPlayed() && ! $suspended;
$incident = $errors->getBag('incident');
$stops = 0;
// The main button changes with the match. Finishing asks first
[$action, $label] = match (true) {
    $game->isPlayed() => [null, null],
    $paused, $suspended => ['resume', __('Resume')],
    $live => ['pause', __('Pause')],
    ! $game->started_at && $game->events->isEmpty() => ['start', __('Start')],
    default => [null, null],
};
$canFinish = ! $game->isPlayed() && ($game->started_at || $game->hasStarted());
$state = match (true) {
    $game->isPlayed() => __('Full time'),
    $suspended => __('Suspended'),
    $paused => __('Paused'),
    $live => __('In play'),
    (bool) $game->started_at => __('Not finished'),
    default => __('Not started'),
};
@endphp

<section class="card mt-6 p-5 sm:p-6" aria-labelledby="clock-title">
    <div class="flex flex-wrap items-center justify-between gap-x-8 gap-y-5">
        <div>
            <h2 id="clock-title" class="flex items-center gap-2 text-sm font-medium text-gray-600">
                <span @class(['size-2.5 rounded-full', 'bg-pitch-400 animate-pulse' => $live && ! $paused, 'bg-yellow-400' => $paused || $suspended, 'bg-gray-400' => ! $live]) aria-hidden="true"></span>
                {{ __('Time played') }} <span class="badge">{{ $state }}</span>
            </h2>
            @if ($game->isPlayed() && ! $game->started_at)
                <p class="display mt-1 text-6xl leading-none text-gray-500">–</p>
            @else
            <p class="display mt-1 text-6xl leading-none text-heading tabular-nums sm:text-7xl" x-data="matchClock({{ $game->playedSeconds() }}, @js($live && ! $paused))" x-text="clock" role="timer" aria-label="{{ __('Time played') }}">{{ gmdate('H:i:s', $game->playedSeconds()) }}</p>
            @endif
        </div>
        @if ($editable && ($action || $canFinish))
            <div class="max-sm:w-full">
                <div class="flex max-sm:w-full" role="group" aria-label="{{ __('Match control') }}">
                    @if ($action)
                        <form method="POST" action="{{ route('games.clock', $game) }}" class="flex-1">
                            @csrf
                            <input type="hidden" name="action" value="{{ $action }}">
                            <button type="submit" @class(['btn min-h-14 w-full px-4 text-lg sm:px-8', 'rounded-r-none' => $canFinish, 'btn-accent' => $action !== 'pause', 'btn-primary' => $action === 'pause'])><x-icon :name="$action === 'pause' ? 'pause' : 'play'" />{{ $label }}</button>
                        </form>
                    @endif
                    @if ($canFinish)
                        <form method="POST" action="{{ route('games.clock', $game) }}" class="flex-1" data-confirm="{{ $game->started_at ? __('The match will end now. The time played and the result will be saved.') : __('The match will be saved as played, with the result of its log.') }}" data-confirm-label="{{ __('Finish match') }}">
                            @csrf
                            <input type="hidden" name="action" value="finish">
                            <button type="submit" @class(['btn btn-secondary min-h-14 w-full px-4 text-lg sm:px-8', 'rounded-l-none' => $action])><x-icon name="stop" />{{ __('Finish') }}</button>
                        </form>
                    @endif
                </div>
                @if ($live && $game->events->isEmpty())
                    <form method="POST" action="{{ route('games.clock', $game) }}" class="mt-3 text-right">
                        @csrf
                        <input type="hidden" name="action" value="reset">
                        <button type="submit" class="link text-sm">{{ __('Started by mistake? Reset') }}</button>
                    </form>
                @endif
            </div>
        @endif
    </div>

    @if ($game->started_at)
        <dl class="mt-6 grid grid-cols-2 gap-x-6 gap-y-4 border-t border-gray-100 pt-5 sm:grid-cols-4">
            @foreach ([
                [__('Kick-off'), $game->started_at->format('H:i:s'), $game->started_at->translatedFormat(__('j M Y'))],
                [__('Pauses'), collect($pauses)->whereNull(2)->count(), $paused ? __('Paused now') : null],
                [__('Time stopped'), $length($game->stoppedSeconds()), null],
                [__('Full time'), $finished?->format('H:i:s') ?? '–', $finished?->translatedFormat(__('j M Y'))],
            ] as [$term, $value, $detail])
                <div>
                    <dt class="text-sm text-gray-600">{{ $term }}</dt>
                    <dd><span class="display block text-2xl text-heading tabular-nums">{{ $value }}</span>@if ($detail)<span class="block text-xs text-gray-600">{{ $detail }}</span>@endif</dd>
                </div>
            @endforeach
        </dl>
        @if ($pauses)
            <ol class="mt-5 flex flex-wrap gap-2" aria-label="{{ __('Pauses') }}">
                @foreach ($pauses as [$from, $to, $reason])
                    <li class="rounded-lg bg-tint px-3 py-2 text-sm text-gray-700 tabular-nums"><span class="font-semibold">{{ $reason ? __('Suspended') : __('Pause :number', ['number' => ++$stops]) }}</span> {{ $from->format('H:i:s') }} – {{ $to?->format('H:i:s') ?? __('now') }}@if ($to) ({{ $length($to->getTimestamp() - $from->getTimestamp()) }})@endif</li>
                @endforeach
            </ol>
        @endif
    @elseif ($game->isPlayed())
        <p class="mt-4 text-sm text-gray-600">{{ __('Nobody used the clock in this match, so its real times aren\'t known.') }}</p>
    @endif

    @if ($editable && ! $game->forfeit_team_id)
        <details class="mt-5 border-t border-gray-100 pt-4" @if ($incident->any()) open @endif>
            <summary class="link cursor-pointer text-sm">{{ $canSuspend ? __('Did something stop the match? Suspend it or award it') : __('Didn\'t a team turn up or follow the rules? Award the match') }}</summary>
            @if ($incident->any())
                <ul class="mt-3 rounded-lg border border-danger/40 bg-danger-tint px-4 py-3 text-sm text-danger" role="alert">
                    @foreach ($incident->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            @endif
            <div class="mt-4 grid grid-cols-1 gap-6 lg:grid-cols-2">
                @if ($canSuspend)
                    <form method="POST" action="{{ route('games.clock', $game) }}" class="space-y-3">
                        @csrf
                        <input type="hidden" name="action" value="suspend">
                        <h3 class="font-semibold">{{ __('Suspend the match') }}</h3>
                        <p class="text-sm text-gray-600">{{ __('The clock stops and the log is kept. Press Resume to go on, even another day, or Finish to leave the result as it is.') }}</p>
                        <div>
                            <label for="suspend-reason" class="label">{{ __('Reason') }}</label>
                            <select id="suspend-reason" name="reason" class="input" required>
                                <option value="">{{ __('Choose a reason') }}</option>
                                @foreach (App\Models\Game::SUSPENSIONS as $value => $name)<option value="{{ $value }}">{{ __($name) }}</option>@endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn btn-secondary max-sm:w-full">{{ __('Suspend') }}</button>
                    </form>
                @endif
                <form method="POST" action="{{ route('games.forfeit', $game) }}" class="space-y-3" data-confirm="{{ __('The match will be over and the other team will win. Only deleting the result undoes it.') }}" data-confirm-label="{{ __('Award the match') }}">
                    @csrf
                    <h3 class="font-semibold">{{ __('Award the match') }}</h3>
                    <p class="text-sm text-gray-600">{{ __('The other team wins :goals-0, or by its own goals if it was winning by more. Cards and fouls still count.', ['goals' => App\Models\Game::FORFEIT_GOALS]) }}</p>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="forfeit-team" class="label">{{ __('Team that loses') }}</label>
                            <select id="forfeit-team" name="team" class="input" required>
                                <option value="">{{ __('Choose a team') }}</option>
                                @foreach ([$game->team1, $game->team2] as $team)<option value="{{ $team->id }}">{{ $team->name }}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label for="forfeit-reason" class="label">{{ __('Reason') }}</label>
                            <select id="forfeit-reason" name="reason" class="input" required>
                                <option value="">{{ __('Choose a reason') }}</option>
                                @foreach (App\Models\Game::FORFEITS as $value => $name)<option value="{{ $value }}">{{ __($name) }}</option>@endforeach
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-secondary max-sm:w-full">{{ __('Award the match') }}</button>
                </form>
            </div>
        </details>
    @endif
</section>
