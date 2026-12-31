<?php

namespace App\Http\Controllers;

use App\Models\Player;
use App\Models\Team;
use App\Models\Tournament;
use App\Support\MatchSimulator;
use App\Support\TournamentBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Events: championships that are set up, simulated and ranked together.
 */
class TournamentController extends Controller
{
    public const SIZES = [5, 6, 7, 8, 11];

    public const MAX_CHAMPIONSHIPS = 6;

    private const BLANK = ['name' => '', 'players_per_team' => 11, 'legs' => 1, 'age_from' => TournamentBuilder::AGES[0], 'age_to' => TournamentBuilder::AGES[1], 'teams' => ''];

    public function index()
    {
        $tournaments = Tournament::withProgress()->latest('id')->paginate(20);

        return view('events.index', compact('tournaments'));
    }

    public function create(Request $request)
    {
        $championships = collect(TournamentBuilder::LEVELS)->map(fn ($size, $level) => [
            ...self::BLANK,
            'name' => $level,
            'players_per_team' => $size,
            'teams' => implode("\n", TournamentBuilder::suggestTeams($level)),
        ])->values()->all();
        // After an error there may be more or fewer than those suggested
        if (is_array($old = $request->old('championships'))) {
            $championships = array_map(fn ($row) => [...self::BLANK, ...array_filter((array) $row, fn ($value) => $value !== null)], array_values($old));
        }

        return view('events.create', ['championships' => $championships, 'blank' => self::BLANK, 'teamOptions' => Team::options()]);
    }

    public function store(Request $request, TournamentBuilder $builder)
    {
        // Some may have been removed from the form, and the errors need consecutive numbers
        if (is_array($request->championships)) {
            $request->merge(['championships' => array_values($request->championships)]);
        }
        $data = $request->validate([
            'name' => 'required|string|max:60|unique:tournaments',
            'starts_on' => 'nullable|date|after:2000-01-01|before:2100-01-01',
            'championships' => 'required|array|between:1,' . self::MAX_CHAMPIONSHIPS,
            ...$this->championshipRules('championships.*.'),
        ], attributes: $this->championshipNames('championships.*.'));
        $championships = $this->checkChampionships($data['championships'], fn ($i, $field) => "championships.$i.$field");

        $tournament = DB::transaction(function () use ($request, $data, $championships, $builder) {
            $tournament = Tournament::createFor($request->user(), ['name' => $data['name']]);
            foreach ($championships as $settings) {
                $builder->addChampionship($tournament, $settings, $this->start($data));
            }

            return $tournament;
        });

        return redirect()->route('events.show', $tournament)->with('success', 'Event created successfully.');
    }

    public function show(Tournament $tournament)
    {
        $tournament->load('categories');
        $standings = $tournament->standings();
        $byCategory = $standings->groupBy('category_id');
        $games = $tournament->games()->with(['team1', 'team2', 'results'])->orderBy('round')->orderBy('game_date')->get()->groupBy('category_id');
        $players = Player::with('team')->whereIn('team_id', $standings->modelKeys())->withMerit($tournament->categories->modelKeys())->whereNotNull('totals.played');
        $scorers = (clone $players)->where('totals.goals', '>', 0)->orderByDesc('totals.goals')->orderByDesc('totals.merit')->orderBy('players.id')->take(5)->get();
        $best = $players->ranked()->take(5)->get();
        $playable = MatchSimulator::playable($tournament)->count();

        $teamOptions = Gate::allows('manage', $tournament) ? Team::options() : null;

        return view('events.show', compact('tournament', 'standings', 'byCategory', 'games', 'scorers', 'best', 'playable', 'teamOptions'));
    }

    public function update(Request $request, Tournament $tournament)
    {
        Gate::authorize('manage', $tournament);
        $data = $request->validate(['name' => ['required', 'string', 'max:60', Rule::unique('tournaments')->ignore($tournament)]]);

        DB::transaction(function () use ($tournament, $data) {
            foreach ($tournament->categories as $category) {
                $category->setRelation('tournament', $tournament);
                $category->update(['name' => "$data[name]: " . $category->shortName()]);
            }
            $tournament->update($data);
        });

        return redirect()->route('events.show', $tournament)->with('success', 'Event updated successfully.');
    }

    public function edit(Tournament $tournament)
    {
        Gate::authorize('manage', $tournament);

        return view('events.edit', compact('tournament'));
    }

    public function destroy(Tournament $tournament)
    {
        Gate::authorize('manage', $tournament);
        DB::transaction(fn () => $tournament->delete());

        return redirect()->route('events.index')->with('success', 'Event deleted successfully.');
    }

    public function createChampionship(Tournament $tournament)
    {
        Gate::authorize('manage', $tournament);
        $championship = [...self::BLANK, 'teams' => implode("\n", TournamentBuilder::suggestTeams(''))];

        return view('events.championship', ['tournament' => $tournament, 'championship' => $championship, 'teamOptions' => Team::options()]);
    }

    public function storeChampionship(Request $request, Tournament $tournament, TournamentBuilder $builder)
    {
        Gate::authorize('manage', $tournament);
        $data = $request->validate([
            'starts_on' => 'nullable|date|after:2000-01-01|before:2100-01-01',
            ...$this->championshipRules(''),
        ], attributes: $this->championshipNames(''));
        if ($tournament->categories->count() >= self::MAX_CHAMPIONSHIPS) {
            throw ValidationException::withMessages(['name' => 'An event can have up to ' . self::MAX_CHAMPIONSHIPS . ' championships.']);
        }
        [$settings] = $this->checkChampionships([$data], fn ($i, $field) => $field, $tournament);

        DB::transaction(fn () => $builder->addChampionship($tournament, $settings, $this->start($data)));

        return redirect()->route('events.show', $tournament)->with('success', 'Championship added successfully.');
    }

    /** Plays the next round, or everything that is left */
    public function simulate(Request $request, Tournament $tournament, MatchSimulator $simulator)
    {
        Gate::authorize('manage', $tournament);
        $all = $request->validate(['scope' => 'required|in:round,all'])['scope'] === 'all';
        $count = $simulator->play($tournament, $all);

        return redirect()->route('events.show', $tournament)->with(...$count
            ? ['success', $count . ($count === 1 ? ' match' : ' matches') . ' simulated.']
            : ['info', 'There are no matches to simulate. Only those whose date has passed can be.']);
    }

    /** Deletes every result of the event, but not its teams or its calendar */
    public function reset(Tournament $tournament, MatchSimulator $simulator)
    {
        Gate::authorize('manage', $tournament);
        $simulator->reset($tournament);

        return redirect()->route('events.show', $tournament)->with('success', 'The results were deleted. You can simulate the event again.');
    }

    private function start(array $data): ?Carbon
    {
        return isset($data['starts_on']) ? Carbon::parse($data['starts_on'])->startOfDay() : null;
    }

    private function championshipRules(string $prefix): array
    {
        return [
            "{$prefix}name" => 'required|string|max:40',
            "{$prefix}players_per_team" => ['required', 'integer', Rule::in(self::SIZES)],
            "{$prefix}legs" => 'required|integer|in:1,2',
            "{$prefix}age_from" => 'nullable|integer|between:' . Player::MIN_AGE . ',' . Player::MAX_AGE,
            "{$prefix}age_to" => 'nullable|integer|between:' . Player::MIN_AGE . ',' . Player::MAX_AGE,
            "{$prefix}teams" => 'nullable|string|max:1000',
            "{$prefix}team_ids" => 'nullable|array|max:' . TournamentBuilder::MAX_TEAMS,
            "{$prefix}team_ids.*" => 'integer|exists:teams,id',
        ];
    }

    private function championshipNames(string $prefix): array
    {
        return ["{$prefix}name" => 'name', "{$prefix}players_per_team" => 'players per team', "{$prefix}legs" => 'format', "{$prefix}age_from" => 'youngest age', "{$prefix}age_to" => 'oldest age', "{$prefix}teams" => 'teams'];
    }

    /** Turns the text with one new team per line into a list, and checks that no name is repeated */
    private function checkChampionships(array $championships, callable $field, ?Tournament $tournament = null): array
    {
        $errors = [];
        $used = Team::pluck('name')->map(TournamentBuilder::key(...))->flip()->all();
        $names = collect($tournament?->categories)->map(fn ($category) => TournamentBuilder::key($category->shortName()))->flip()->all();

        foreach ($championships as $i => $settings) {
            $key = TournamentBuilder::key($settings['name']);
            if (isset($names[$key])) {
                $errors[$field($i, 'name')] = 'Each championship of the event needs its own name.';
            }
            $names[$key] = true;

            $teams = array_values(array_filter(array_map(trim(...), preg_split('/\R/u', $settings['teams'] ?? '')), fn ($team) => $team !== ''));
            $ids = array_values(array_unique(array_map(intval(...), $settings['team_ids'] ?? [])));
            $count = count($teams) + count($ids);
            $error = match (true) {
                $count < TournamentBuilder::MIN_TEAMS, $count > TournamentBuilder::MAX_TEAMS => 'Choose or write between ' . TournamentBuilder::MIN_TEAMS . ' and ' . TournamentBuilder::MAX_TEAMS . " teams. There are $count.",
                max([0, ...array_map(mb_strlen(...), $teams)]) > 50 => 'The name of a team can have up to 50 characters.',
                default => null,
            };
            foreach ($teams as $team) {
                if (isset($used[TournamentBuilder::key($team)])) {
                    $error ??= "There is already a team called $team. Pick it from your teams or choose another name.";
                }
                $used[TournamentBuilder::key($team)] = true;
            }
            if ($error) {
                $errors[$field($i, 'teams')] = $error;
            }
            $ages = [(int) ($settings['age_from'] ?? TournamentBuilder::AGES[0]), (int) ($settings['age_to'] ?? TournamentBuilder::AGES[1])];
            if ($ages[0] > $ages[1]) {
                $errors[$field($i, 'age_to')] = 'The oldest age can\'t be below the youngest one.';
            }
            $championships[$i]['ages'] = $ages;
            $championships[$i]['teams'] = $teams;
            $championships[$i]['team_ids'] = $ids;
            $championships[$i]['players_per_team'] = (int) $settings['players_per_team'];
            $championships[$i]['legs'] = (int) $settings['legs'];
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $championships;
    }
}
