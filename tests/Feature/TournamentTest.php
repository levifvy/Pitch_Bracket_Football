<?php

namespace Tests\Feature;

use App\Http\Controllers\TournamentController;
use App\Models\Category;
use App\Models\Game;
use App\Models\Player;
use App\Models\Result;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use App\Support\MatchSimulator;
use App\Support\TournamentBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TournamentTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    private function data(array $overrides = []): array
    {
        $championship = fn ($name, $size, $legs, $teams) => ['name' => $name, 'players_per_team' => $size, 'legs' => $legs, 'teams' => implode("\r\n", array_map(fn ($n) => "$name $n", range(1, $teams)))];

        return [
            'name' => 'Copa',
            'championships' => [$championship('Básica', 5, 1, 6), $championship('Regular', 8, 1, 7), $championship('Profesional', 11, 2, 6)],
            ...$overrides,
        ];
    }

    private function createEvent(array $overrides = []): Tournament
    {
        $this->post(route('events.store'), $this->data($overrides))->assertSessionHasNoErrors();

        return Tournament::latest('id')->first();
    }

    public function test_an_event_is_created_with_its_teams_players_and_calendar(): void
    {
        $suggested = $this->get(route('events.create'))->assertOk()->viewData('championships');
        $this->assertSame(['Básica', 'Regular', 'Profesional'], array_column($suggested, 'name'));
        $this->post(route('events.store'), ['name' => 'Sugerido', 'championships' => $suggested])->assertSessionHasNoErrors();
        $this->assertSame(18, Tournament::sole()->teams()->count());

        $event = $this->createEvent();
        [$basic, $regular, $pro] = $event->categories;
        $this->assertSame(['Copa: Básica', 5], [$basic->name, $basic->players_per_team]);
        $this->assertSame([15, 21, 30], [$basic->games()->count(), $regular->games()->count(), $pro->games()->count()]);
        foreach ([[$basic, 7], [$regular, 12], [$pro, 16]] as [$category, $size]) {
            foreach ($category->teams as $team) {
                $this->assertSame($size, $team->players()->count());
                $this->assertSame(2, $team->players()->where('position', 'Goalkeeper_(GK)')->count());
            }
        }
        // Without a start date everything has been played by yesterday
        $this->assertSame(now()->subDay()->toDateString(), $pro->games()->latest('game_date')->first()->game_date->toDateString());
    }

    public function test_a_full_event_does_not_offer_more_championships(): void
    {
        $event = $this->createEvent();
        $this->get(route('events.show', $event))->assertSee('Add championship');
        foreach (range(4, TournamentController::MAX_CHAMPIONSHIPS) as $n) {
            $event->categories()->create(['name' => "Copa: $n"]);
        }
        $this->get(route('events.show', $event))->assertOk()->assertDontSee('Add championship');
    }

    public function test_the_players_have_the_ages_of_their_championship(): void
    {
        $data = $this->data();
        $data['championships'][0] = [...$data['championships'][0], 'age_from' => 3, 'age_to' => 5];
        $data['championships'][1] = [...$data['championships'][1], 'age_from' => 6, 'age_to' => 6];
        [$nursery, $primary, $adults] = $this->createEvent($data)->categories;

        foreach ([[$nursery, 3, 5], [$primary, 6, 6], [$adults, ...TournamentBuilder::AGES]] as [$category, $from, $to]) {
            $ages = Player::whereIn('team_id', $category->teams()->select('id'))->pluck('age');
            $this->assertGreaterThanOrEqual($from, $ages->min());
            $this->assertLessThanOrEqual($to, $ages->max());
        }

        $data['name'] = 'Otra';
        $data['championships'][0]['age_from'] = 2;
        $this->post(route('events.store'), $data)->assertSessionHasErrors('championships.0.age_from');
        $data = $this->data(['name' => 'Otra']);
        $data['championships'][0] = [...$data['championships'][0], 'teams' => implode("\n", range(1, 6)), 'age_from' => 9, 'age_to' => 8];
        $this->post(route('events.store'), $data)->assertSessionHasErrors('championships.0.age_to');

        $player = ['name' => 'Nil', 'last_name' => 'Ruiz', 'age' => 3, 'position' => Player::POSITIONS[0], 'nif' => 'FIC-1', 'team_id' => $nursery->teams()->first()->id];
        $this->post(route('players.store'), $player)->assertSessionHasNoErrors();
        $this->post(route('players.store'), [...$player, 'nif' => 'FIC-2', 'age' => 2])->assertSessionHasErrors('age');
    }

    public function test_nobody_comes_on_for_a_player_who_was_sent_off(): void
    {
        $row = fn ($from, $to, $for = null) => ['code' => 'CM', 'from' => $from, 'to' => $to, 'for' => $for, 'yellows' => 0];
        $squad = [1 => $row(0, 3000), 2 => $row(0, 2000), 3 => $row(0, 5400), 12 => $row(3001, 5400, 1), 13 => $row(2001, 5400, 2)];

        $squad = (new \ReflectionMethod(MatchSimulator::class, 'sendOff'))->invoke(new MatchSimulator, $squad, 1, 1500);

        $this->assertSame([1, 2, 3, 13], array_keys($squad));
        $this->assertSame(1499, $squad[1]['to']);
        $this->assertCount(2, array_filter($squad, fn ($player) => $player['from'] <= 4000 && $player['to'] >= 4000));
    }

    public function test_everybody_plays_everybody(): void
    {
        foreach ([6, 7, 10] as $count) {
            $rounds = TournamentBuilder::rounds(range(1, $count), 1);
            $pairs = [];
            foreach ($rounds as $games) {
                $teams = array_merge(...$games);
                $this->assertSame($teams, array_unique($teams));
                foreach ($games as $game) {
                    sort($game);
                    $pairs[] = implode('-', $game);
                }
            }
            $this->assertCount($count * ($count - 1) / 2, array_unique($pairs));
            $this->assertCount(count($pairs), array_unique($pairs));

            $both = array_merge(...TournamentBuilder::rounds(range(1, $count), 2));
            $this->assertCount($count * ($count - 1), array_unique(array_map(fn ($game) => implode('-', $game), $both)));
        }
    }

    public function test_events_are_validated(): void
    {
        $url = route('events.store');
        $data = $this->data();

        $data['championships'][0]['teams'] = "Uno\nDos\nTres";
        $data['championships'][1]['name'] = 'basica';
        $data['championships'][2]['players_per_team'] = 9;
        $this->post($url, $data)->assertSessionHasErrors('championships.2.players_per_team');
        $data['championships'][2]['players_per_team'] = 11;
        $this->post($url, $data)->assertSessionHasErrors(['championships.0.teams', 'championships.1.name']);

        // The names of the teams can't be repeated, not even with other accents
        Team::createFor($this->user, ['name' => 'BÁSICA 3', 'category_id' => Category::createFor($this->user, ['name' => 'Senior'])->id]);
        $this->post($url, $this->data())->assertSessionHasErrors('championships.0.teams');
        $this->assertDatabaseCount('tournaments', 0);
        $this->assertDatabaseCount('teams', 1);
    }

    public function test_simulated_matches_agree_with_their_log(): void
    {
        $event = $this->createEvent();
        $this->post(route('events.simulate', $event), ['scope' => 'round'])->assertSessionHas('success', '9 matches simulated.');
        $this->assertSame([1], Game::whereNotNull('played_at')->distinct()->pluck('round')->all());
        $this->post(route('events.simulate', $event), ['scope' => 'all'])->assertSessionHas('success', '57 matches simulated.');
        $this->post(route('events.simulate', $event), ['scope' => 'all'])->assertSessionHas('info');

        foreach ($event->games()->with(['results', 'events', 'playerStats', 'category'])->get() as $game) {
            $this->assertTrue($game->isPlayed());
            $tally = $game->tally();
            foreach ($game->results as $result) {
                $this->assertEquals($tally['teams'][$result->team_id], $result->only(['goals', 'fouls_commited', 'yellow_cards', 'red_cards']));
                $score = $result->score;
                $this->assertSame($score, $result->settle()->score);
                $this->assertGreaterThanOrEqual($game->category->players_per_team, $game->playerStats->where('team_id', $result->team_id)->count());
            }
            foreach ($game->playerStats as $stat) {
                $this->assertEquals($tally['players'][$stat->player_id] ?? ['goals' => 0, 'fouls_commited' => 0, 'yellow_cards' => 0, 'red_cards' => 0], $stat->only(['goals', 'fouls_commited', 'yellow_cards', 'red_cards']));
                $this->assertLessThanOrEqual(2, $stat->yellow_cards);
                $this->assertSame($stat->red_cards, max($stat->red_cards, intdiv($stat->yellow_cards, 2)));
                $sentOff = $game->events->where('player_id', $stat->player_id)->firstWhere('type', 'red_card');
                $this->assertFalse($sentOff && $game->events->where('player_id', $stat->player_id)->contains(fn ($other) => $other->happened_at->gt($sentOff->happened_at)));
            }
        }
        foreach ($event->teams()->get() as $team) {
            $this->assertSame((int) $team->results()->sum('goals'), $team->goals);
        }

        // The result can still be corrected by hand
        $game = $event->games()->first();
        $this->get(route('games.show', $game))->assertOk()->assertSee('Match log');

        $this->delete(route('events.reset', $event))->assertSessionHas('success');
        $this->assertDatabaseCount('results', 0);
        $this->assertDatabaseCount('game_events', 0);
        $this->assertSame(0, (int) $event->teams()->sum('teams.goals'));
        $this->post(route('events.simulate', $event), ['scope' => 'all'])->assertSessionHas('success', '66 matches simulated.');
    }

    public function test_rankings_use_football_points(): void
    {
        $event = $this->createEvent();
        $basic = $event->categories[0];
        $results = [[3, 0], [1, 1], [0, 2]];
        foreach ($basic->games()->where('round', 1)->get() as $i => $game) {
            $game->recordResult(['goals' => $results[$i][0]], ['goals' => $results[$i][1]]);
        }

        $page = $this->get(route('events.show', $event))->assertOk()->assertDontSee('Champion:');
        $table = $page->viewData('byCategory')[$basic->id];
        $this->assertSame([3, 3, 1, 1, 0, 0], $table->pluck('points')->all());
        $this->assertSame([3, 2, 0, 0, -2, -3], $table->pluck('difference')->all());
        $this->assertCount(19, $page->viewData('standings'));

        $this->post(route('events.simulate', $event), ['scope' => 'all']);
        $page = $this->get(route('events.show', $event))->assertOk()->assertSee(['Overall ranking', 'Top scorers', 'Champion:', 'points per game']);
        $overall = $page->viewData('standings');
        $this->assertSame($overall->pluck('average')->sortDesc()->values()->all(), $overall->pluck('average')->all());
        foreach ($page->viewData('byCategory') as $table) {
            $this->assertSame($table->pluck('points')->sortDesc()->values()->all(), $table->pluck('points')->all());
        }
    }

    public function test_events_stay_out_of_the_league(): void
    {
        $senior = Category::createFor($this->user, ['name' => 'Senior']);
        $team = Team::createFor($this->user, ['name' => 'Reales', 'category_id' => $senior->id]);
        $event = $this->createEvent();
        $this->post(route('events.simulate', $event), ['scope' => 'all']);

        $this->assertSame([$team->id], $this->get(route('results.index'))->viewData('teams')->modelKeys());
        $this->assertSame([$team->id], $this->get(route('teams.index'))->viewData('teams')->modelKeys());
        $this->assertSame([$team->id], $this->get(route('home'))->viewData('topTeams')->modelKeys());
        $this->assertSame([$senior->id], $this->get(route('categories.index'))->viewData('categories')->modelKeys());
        foreach (['results.players' => 'players', 'players.index' => 'players', 'games.index' => 'games', 'results.list' => 'results', 'dashboard' => 'topPlayers'] as $route => $list) {
            $this->assertCount(0, $this->get(route($route))->assertOk()->viewData($list), $route);
        }

        // But they can be asked for
        $category = $event->categories[0];
        $this->assertCount(6, $this->get(route('teams.index', ['category' => $category->id]))->viewData('teams'));
        $this->assertNotEmpty($this->get(route('results.players', ['category' => $category->id]))->viewData('players'));
        $this->get(route('categories.show', $category))->assertOk()->assertSee(route('events.show', $event));
    }

    public function test_the_results_of_one_event_are_shown_on_their_own(): void
    {
        $league = Category::createFor($this->user, ['name' => 'Liga']);
        $guest = Team::createFor($this->user, ['name' => 'Invitado', 'category_id' => $league->id]);
        $rival = Team::createFor($this->user, ['name' => 'Rival', 'category_id' => $league->id]);
        $event = $this->createEvent();
        $other = $this->createEvent(['name' => 'Otra', 'championships' => [['name' => 'Única', 'players_per_team' => 5, 'legs' => 1, 'teams' => "O 1\nO 2\nO 3\nO 4\nO 5\nO 6"]]]);
        $basic = $event->categories->first();

        // The same team wins 4-0 in the league, 2-0 in this event and 1-0 in the other
        foreach ([[$league, $rival, 4], [$basic, $basic->entrants->first(), 2], [$other->categories->first(), $other->teams()->first(), 1]] as [$category, $against, $goals]) {
            if ($category->tournament_id) {
                $category->entrants()->attach($guest);
            }
            Game::create(['category_id' => $category->id, 'team1_id' => $guest->id, 'team2_id' => $against->id, 'game_date' => now()->subDay()])
                ->recordResult(['goals' => $goals], ['goals' => 0]);
        }
        $only = ['event' => $event->id];

        $page = $this->get(route('results.index', $only))->assertOk()->assertSee('Copa: results')->assertSee(route('results.players', $only));
        $this->assertEqualsCanonicalizing($event->teams()->pluck('id')->all(), $page->viewData('teams')->modelKeys());
        $first = $page->viewData('teams')[0];
        $this->assertSame([$guest->id, 3, 2], [$first->id, $first->points, $first->goals]);

        $this->assertCount(3, $this->get(route('results.categories', $only))->assertOk()->assertSee('By championship')->viewData('tables'));
        // A championship leads to its event, and one from elsewhere is ignored
        $page = $this->get(route('results.categories', ['category' => $basic->id]))->assertOk();
        $this->assertSame([$event->id, [$basic->id]], [$page->viewData('event')->id, $page->viewData('tables')->pluck('id')->all()]);
        $this->assertCount(3, $this->get(route('results.categories', [...$only, 'category' => $league->id]))->viewData('tables'));

        $this->assertCount(2, $this->get(route('results.list', $only))->assertOk()->viewData('results'));
        $page = $this->get(route('results.list', [...$only, 'team' => $guest->id]))->assertOk();
        $this->assertEquals(2, $page->viewData('results')->sole()->goals);
        $selected = $page->viewData('selected');
        $this->assertSame([1, 1, 2, 20], [$selected->played, $selected->wins, $selected->goals, $selected->score]);
        $this->assertNull($this->get(route('results.list', [...$only, 'team' => $rival->id]))->viewData('selected'));
        $this->assertEquals(4, $guest->fresh()->goals);

        $this->post(route('events.simulate', $event), ['scope' => 'all']);
        $players = $this->get(route('results.players', $only))->assertOk()->viewData('players');
        $this->assertSame(Player::whereIn('team_id', $event->teams()->select('teams.id'))->count(), $players->total());
        $this->assertGreaterThan(0, $players->first()->played);

        // Whoever organises events finds their own first, but every event can be seen
        $this->get(route('results.index'))->assertSeeInOrder(['My events', 'Otra', 'Copa'])->assertDontSee('Other events');
        $this->get(route('events.show', $event))->assertSee(route('results.index', $only));
        $this->get(route('results.index', ['event' => 9999]))->assertNotFound();
        auth()->logout();
        $this->get(route('results.index', $only))->assertOk()->assertDontSee('My events');
    }

    public function test_the_home_page_shows_the_latest_events(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('No events yet');

        $event = $this->createEvent();
        $this->get(route('home'))->assertOk()->assertSee(['Copa', '0 of 66 matches played']);
        $this->assertCount(0, $event->leaders());

        $this->post(route('events.simulate', $event), ['scope' => 'all']);
        $leaders = $event->leaders();
        $this->assertSame($event->categories->modelKeys(), $leaders->pluck('category_id')->all());

        auth()->logout();
        $this->get(route('home'))->assertOk()->assertSee(['66 of 66 matches played', route('events.show', $event), ...$leaders->pluck('name')]);
    }

    public function test_future_matches_are_played_by_hand(): void
    {
        $event = $this->createEvent(['starts_on' => now()->addWeek()->toDateString()]);
        $this->post(route('events.simulate', $event), ['scope' => 'all'])->assertSessionHas('info');
        $this->get(route('events.show', $event))->assertOk()->assertSee('simulated: their date', false)->assertDontSee('Simulate all');
        $this->assertDatabaseCount('results', 0);
    }

    public function test_only_its_organiser_changes_an_event(): void
    {
        $event = $this->createEvent();
        $new = ['name' => 'Juvenil', 'players_per_team' => 6, 'legs' => 1, 'teams' => implode("\n", ['A1', 'A2', 'A3', 'A4', 'A5', 'A6'])];

        $this->actingAs(User::factory()->create());
        $this->get(route('events.index'))->assertOk()->assertSee('Copa');
        $this->get(route('events.show', $event))->assertOk()->assertDontSee('Simulate all');
        $this->get(route('events.edit', $event))->assertForbidden();
        $this->put(route('events.update', $event), ['name' => 'Mía'])->assertForbidden();
        $this->post(route('events.simulate', $event), ['scope' => 'all'])->assertForbidden();
        $this->delete(route('events.reset', $event))->assertForbidden();
        $this->post(route('events.championships.store', $event), $new)->assertForbidden();
        $this->delete(route('events.destroy', $event))->assertForbidden();

        $this->actingAs($this->user);
        $this->get(route('events.championships.create', $event))->assertOk();
        $this->post(route('events.championships.store', $event), [...$new, 'name' => 'BASICA'])->assertSessionHasErrors('name');
        $this->post(route('events.championships.store', $event), $new)->assertSessionHasNoErrors();
        $this->get(route('events.edit', $event))->assertOk();
        $this->put(route('events.update', $event), ['name' => 'Liga'])->assertSessionHasNoErrors();
        $this->assertSame(['Liga: Básica', 'Liga: Regular', 'Liga: Profesional', 'Liga: Juvenil'], $event->categories()->pluck('name')->all());

        $this->post(route('events.simulate', $event), ['scope' => 'round']);
        $this->delete(route('events.destroy', $event))->assertRedirect(route('events.index'));
        foreach ([Tournament::class, Category::class, Team::class, Player::class, Game::class, Result::class] as $model) {
            $this->assertSame(0, $model::count(), $model);
        }

        auth()->logout();
        $this->get(route('events.index'))->assertRedirect(route('login'));
    }
}
