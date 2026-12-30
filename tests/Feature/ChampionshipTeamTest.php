<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Game;
use App\Models\Player;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Teams of the application in the championships of one or several events.
 */
class ChampionshipTeamTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Category $league;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
        $this->league = Category::createFor($this->user, ['name' => 'Senior']);
    }

    private function team(string $name, ?User $owner = null): Team
    {
        $team = Team::createFor($owner ?? $this->user, ['name' => $name, 'category_id' => $this->league->id, 'description' => 'Equipo de prueba']);
        Player::factory(3)->create(['team_id' => $team->id]);

        return $team;
    }

    private function createEvent(string $name, array $teams, int $new = 5, array $overrides = []): Tournament
    {
        $this->post(route('events.store'), ['name' => $name, 'championships' => [[
            'name' => 'Regular', 'players_per_team' => 7, 'legs' => 1,
            'teams' => implode("\n", array_map(fn ($n) => "$name $n", $new ? range(1, $new) : [])),
            'team_ids' => array_map(fn ($team) => $team->id, $teams),
        ]], ...$overrides])->assertSessionHasNoErrors();

        return Tournament::latest('id')->first();
    }

    /** Each team plays each of the others as many times as it should, and never twice in a round */
    private function assertComplete(Category $category, int $teams, int $legs = 1): void
    {
        $this->assertSame($teams, $category->entrants()->count());
        $games = $category->games()->get();
        $this->assertCount($teams * ($teams - 1) / 2 * $legs, $games);
        $this->assertCount($teams * ($teams - 1) / 2, $games->unique(fn ($game) => min($game->team1_id, $game->team2_id) . '-' . max($game->team1_id, $game->team2_id)));
        foreach ($games->groupBy('round') as $round) {
            $ids = [...$round->pluck('team1_id'), ...$round->pluck('team2_id')];
            $this->assertSame($ids, array_unique($ids));
        }
    }

    public function test_an_event_is_created_with_existing_teams(): void
    {
        $teams = array_map(fn ($n) => $this->team("Real $n"), range(1, 6));
        $this->get(route('events.create'))->assertOk()->assertSee('Real 1');

        $event = $this->createEvent('Copa', $teams, 0);
        $this->assertComplete($event->categories[0], 6);
        // They keep their category and their players
        $this->assertSame(6, $this->league->teams()->count());
        $this->assertDatabaseCount('players', 18);

        $championship = ['name' => 'Otro', 'players_per_team' => 7, 'legs' => 1, 'teams' => "A\nB", 'team_ids' => [$teams[0]->id, $teams[1]->id]];
        $url = route('events.championships.store', $event);
        $this->post($url, $championship)->assertSessionHasErrors('teams');
        $this->post($url, [...$championship, 'team_ids' => [999999]])->assertSessionHasErrors('team_ids.0');
        $this->post($url, [...$championship, 'teams' => "A\nB\nC\nD"])->assertSessionHasNoErrors();
        $this->assertSame(10, $event->teams()->count());
        $this->get(route('events.index'))->assertSee('2 championships, 10 teams');
        $this->get(route('events.show', $event))->assertOk()->assertSee('2 championships, 10 teams');
    }

    public function test_the_championships_of_the_form_can_have_gaps(): void
    {
        $row = fn ($name, $teams) => ['name' => $name, 'players_per_team' => 7, 'legs' => 1, 'teams' => $teams];
        $this->post(route('events.store'), ['name' => 'Copa', 'championships' => [1 => $row('Uno', "A\nB\nC\nD\nE\nF"), 5 => $row('Dos', 'G')]])
            ->assertSessionHasErrors('championships.1.teams');
        $this->assertSame(['Uno', 'Dos'], array_column($this->get(route('events.create'))->assertOk()->viewData('championships'), 'name'));
    }

    public function test_a_team_plays_several_events_at_the_same_time(): void
    {
        $team = $this->team('Reales');
        $rival = $this->team('Rivales');
        Game::create(['category_id' => $this->league->id, 'team1_id' => $team->id, 'team2_id' => $rival->id, 'game_date' => now()->subDays(20)])
            ->recordResult(['goals' => 2], ['goals' => 0], [$team->players[0]->id => ['goals' => 2]]);
        $league = fn () => $team->fresh()->only(Team::TOTALS);
        $merit = fn () => Player::withMerit()->find($team->players[0]->id)->merit;
        [$before, $meritBefore] = [$league(), $merit()];

        $events = [$this->createEvent('Copa', [$team, $rival]), $this->createEvent('Liga', [$team]), $this->createEvent('Trofeo', [$team])];
        $this->assertSame(3, $team->championships()->count());

        // No two matches of the team overlap
        $dates = $team->games()->orderBy('game_date')->pluck('game_date');
        $this->assertCount(1 + 6 + 5 + 5, $dates);
        foreach ($dates->sliding(2) as $pair) {
            $this->assertGreaterThanOrEqual(120, $pair->first()->diffInMinutes($pair->last()));
        }

        $this->post(route('events.simulate', $events[0]), ['scope' => 'all'])->assertSessionHas('success');
        $row = $events[0]->standings()->firstWhere('id', $team->id);
        $this->assertSame([6, 0], [$row->played, $events[1]->standings()->firstWhere('id', $team->id)->played]);
        $this->assertSame((int) $team->results()->where('category_id', $events[0]->categories[0]->id)->sum('goals'), $row->goals);
        $this->assertSame([$before, $meritBefore], [$league(), $merit()]);
        $this->assertSame(1, Team::withRecord()->find($team->id)->played);

        $this->post(route('events.simulate', $events[1]), ['scope' => 'all']);
        $this->delete(route('events.reset', $events[0]))->assertSessionHas('success');
        $this->assertSame([0, 5], [$events[0]->standings()->firstWhere('id', $team->id)->played, $events[1]->standings()->firstWhere('id', $team->id)->played]);

        foreach ([route('events.show', $events[1]), route('teams.show', $team), route('players.show', $team->players[0]), route('games.create'), route('results.create'),
            route('results.categories', ['category' => $events[1]->categories[0]->id])] as $url) {
            $this->get($url)->assertOk()->assertSee('Reales');
        }
        // Three players of the team and ten of each of the other five
        $this->assertSame(53, $this->get(route('results.players', ['category' => $events[1]->categories[0]->id]))->assertOk()->viewData('players')->total());

        $this->delete(route('events.destroy', $events[1]))->assertSessionHas('success');
        $this->assertSame([$before, $meritBefore], [$league(), $merit()]);
        $this->assertSame(2, $team->championships()->count());
    }

    public function test_teams_enter_and_leave_from_the_championship(): void
    {
        $event = $this->createEvent('Copa', [], 6, ['starts_on' => now()->addWeek()->toDateString()]);
        $category = $event->categories[0];
        $teams = [$this->team('Uno'), $this->team('Dos'), $this->team('Tres')];
        $url = route('championships.teams.store', $category);

        // Nothing has been played: the calendar is made again from the same day
        $this->post($url, ['team_ids' => [$teams[0]->id, $teams[1]->id]])->assertSessionHas('success');
        $this->assertComplete($category, 8);
        $this->assertSame(7, $category->games()->max('round'));
        $this->assertSame(now()->addWeek()->toDateString(), $category->games()->orderBy('game_date')->first()->game_date->toDateString());

        $this->delete(route('championships.teams.destroy', [$category, $teams[1]]))->assertSessionHas('success');
        $this->assertComplete($category, 7);
        $this->assertModelExists($teams[1]);

        // Once something has been played, what was there stays
        $game = $category->games()->where('round', 1)->first();
        $game->recordResult(['goals' => 1], ['goals' => 0]);
        $kept = $category->games()->pluck('id')->all();
        $this->post($url, ['team_ids' => [$teams[1]->id, $teams[2]->id, $teams[0]->id]])->assertSessionHas('success');
        $this->assertComplete($category, 9);
        $this->assertSame($kept, $category->games()->whereKey($kept)->pluck('id')->all());
        $this->assertTrue($game->fresh()->isPlayed());

        $this->delete(route('championships.teams.destroy', [$category, $game->team1]))->assertSessionHas('error');
        $this->post($url, ['team_ids' => [$this->team('Cuatro')->id, $this->team('Cinco')->id]])->assertSessionHas('error');
        $this->post($url, ['team_ids' => []])->assertSessionHas('error');
        $this->assertComplete($category, 9);
    }

    public function test_teams_added_to_a_finished_championship_can_be_simulated(): void
    {
        $event = $this->createEvent('Copa', [], 6);
        $category = $event->categories[0];
        $this->post(route('events.simulate', $event), ['scope' => 'all']);
        $this->post(route('championships.teams.store', $category), ['team_ids' => [$this->team('Uno')->id, $this->team('Dos')->id]])->assertSessionHas('success');
        $this->assertComplete($category, 8);
        $this->post(route('events.simulate', $event), ['scope' => 'all'])->assertSessionHas('success', '13 matches simulated.');
        $this->assertSame([7], $event->standings()->pluck('played')->unique()->all());
    }

    public function test_new_teams_get_both_matches_home_and_away(): void
    {
        $event = $this->createEvent('Copa', [$this->team('Uno')]);
        $this->post(route('events.championships.store', $event), ['name' => 'Doble', 'players_per_team' => 5, 'legs' => 2, 'teams' => "A\nB\nC\nD\nE\nF"])->assertSessionHasNoErrors();
        $category = $event->categories()->latest('id')->get()->last();
        $this->assertComplete($category, 6, 2);
        $this->post(route('events.simulate', $event), ['scope' => 'round']);
        $this->post(route('championships.teams.store', $category), ['team_ids' => [$this->team('Dos')->id, $this->team('Tres')->id]])->assertSessionHas('success');
        $this->assertComplete($category, 8, 2);
    }

    public function test_a_team_enters_from_its_own_page(): void
    {
        $category = $this->createEvent('Copa', [], 6)->categories[0];
        $team = $this->team('Uno');
        $this->get(route('teams.show', $team))->assertOk()->assertSee('Add it to a championship');
        $this->post(route('teams.championships.store', $team), ['championship_id' => $category->id])->assertSessionHas('success');
        $this->assertComplete($category, 7);
        $this->get(route('teams.show', $team))->assertOk()->assertSee('Withdraw')->assertDontSee('Add it to a championship');
        $this->post(route('teams.championships.store', $team), ['championship_id' => $category->id])->assertSessionHas('error');
        $this->post(route('teams.championships.store', $team), ['championship_id' => $this->league->id])->assertSessionHasErrors('championship_id');

        // Or as soon as it's created
        $this->get(route('teams.create'))->assertOk()->assertSee('Copa: Regular');
        $data = ['name' => 'Nuevo', 'category_id' => $this->league->id, 'description' => 'Equipo de prueba'];
        $this->post(route('teams.store'), [...$data, 'category_id' => $category->id])->assertSessionHasErrors('category_id');
        $this->post(route('teams.store'), [...$data, 'championship_id' => $category->id])->assertSessionHasNoErrors();
        $this->assertComplete($category, 8);
    }

    public function test_only_organisers_add_teams_but_their_owners_can_withdraw_them(): void
    {
        $category = $this->createEvent('Copa', [], 6)->categories[0];
        $other = User::factory()->create();
        $team = $this->team('Uno', $other);
        $url = route('championships.teams.store', $category);

        $this->actingAs($other)->post($url, ['team_ids' => [$team->id]])->assertForbidden();
        $this->post(route('teams.championships.store', $team), ['championship_id' => $category->id])->assertSessionHasErrors('championship_id');
        $this->get(route('events.show', $category->tournament_id))->assertOk()->assertDontSee('Manage teams');

        $this->actingAs($this->user)->post($url, ['team_ids' => [$team->id]])->assertSessionHas('success');
        // Deleting it would delete matches that somebody else organises
        $this->actingAs($other)->delete(route('teams.destroy', $team))->assertSessionHas('error');
        $this->actingAs(User::factory()->create())->delete(route('championships.teams.destroy', [$category, $team]))->assertForbidden();
        $this->actingAs($other)->delete(route('championships.teams.destroy', [$category, $team]))->assertSessionHas('success');
        $this->assertComplete($category, 6);
        $this->delete(route('teams.destroy', $team))->assertSessionHas('success');

        $this->actingAs($this->user)->post(route('championships.teams.store', $this->league), ['team_ids' => [$team->id]])->assertNotFound();
    }

    public function test_teams_created_for_an_event_survive_it_if_they_play_others(): void
    {
        $first = $this->createEvent('Copa', [], 6);
        [$shared, $alone] = $first->teams()->orderBy('id')->take(2)->get();
        $second = $this->createEvent('Liga', [$shared]);
        $this->post(route('events.simulate', $second), ['scope' => 'all']);
        $goals = (int) $shared->results()->sum('goals');

        $this->delete(route('championships.teams.destroy', [$first->categories[0], $alone]))->assertSessionHas('success');
        $this->assertModelMissing($alone);

        // It hasn't played in the first one, so it can leave it. Its totals are now those of the second
        $this->delete(route('championships.teams.destroy', [$first->categories[0], $shared]))->assertSessionHas('success');
        $this->assertSame([$second->categories[0]->id, $goals], [$shared->fresh()->category_id, $shared->fresh()->goals]);
        $this->post(route('championships.teams.store', $first->categories[0]), ['team_ids' => [$shared->id]])->assertSessionHas('success');
        $shared->forceFill(['category_id' => $first->categories[0]->id])->save();

        $this->delete(route('events.destroy', $first))->assertSessionHas('success');
        $this->assertSame([$second->categories[0]->id, $goals], [$shared->fresh()->category_id, $shared->fresh()->goals]);
        $this->assertComplete($second->categories[0], 6);
        $this->assertSame(6, Team::count());
    }
}
