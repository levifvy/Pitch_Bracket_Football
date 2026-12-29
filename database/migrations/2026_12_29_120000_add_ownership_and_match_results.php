<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const STATS = ['goals', 'fouls_commited', 'fouls_received', 'red_cards', 'yellow_cards', 'match_results'];

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false);
        });

        foreach (['categories', 'teams'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            });
        }

        // Two names such as "A B" and "A-B" used to share the slug that identifies the team in its URL
        $seen = [];
        foreach (DB::table('teams')->orderBy('id')->get(['id', 'slug']) as $team) {
            if (isset($seen[$team->slug])) {
                DB::table('teams')->where('id', $team->id)->update(['slug' => "$team->slug-$team->id"]);
            }
            $seen[$team->slug] = true;
        }

        Schema::table('teams', function (Blueprint $table) {
            $table->integer('score')->default(0)->change();
            $table->unique('slug');
        });

        Schema::table('games', function (Blueprint $table) {
            $table->string('venue')->nullable();
            $table->timestamp('played_at')->nullable()->index();
        });

        Schema::table('results', function (Blueprint $table) {
            $table->integer('score')->default(0)->change();
            $table->foreignId('game_id')->nullable()->constrained()->cascadeOnDelete();
            $table->integer('goals_against')->nullable();
            $table->boolean('carried_over')->default(false);
            $table->unique(['game_id', 'team_id']);
        });

        Schema::create('player_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->foreignId('player_id')->constrained()->cascadeOnDelete();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->integer('goals')->default(0);
            $table->integer('fouls_commited')->default(0);
            $table->integer('yellow_cards')->default(0);
            $table->integer('red_cards')->default(0);
            $table->timestamps();
            $table->unique(['game_id', 'player_id']);
        });

        $this->carryOverTotals();
    }

    /**
     * Team totals are now the sum of their results. The totals saved so far came from matches that
     * left no record, so each team keeps them as one carried over result.
     */
    private function carryOverTotals(): void
    {
        $score = '(goals * 5) - (fouls_commited * 2) - (red_cards * 4) - (yellow_cards * 3) + (match_results * 10)';

        foreach (DB::table('teams')->get() as $team) {
            $stats = array_intersect_key((array) $team, array_flip(self::STATS));

            if (array_filter($stats)) {
                DB::table('results')->insert([
                    ...$stats,
                    'team_id' => $team->id,
                    'category_id' => $team->category_id,
                    'carried_over' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        DB::table('results')->update(['score' => DB::raw($score)]);

        foreach (DB::table('teams')->pluck('id') as $id) {
            $totals = [];
            foreach ([...self::STATS, 'score'] as $column) {
                $totals[$column] = (int) DB::table('results')->where('team_id', $id)->sum($column);
            }
            DB::table('teams')->where('id', $id)->update($totals);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('player_stats');
        DB::table('results')->where('carried_over', true)->delete();

        Schema::table('results', function (Blueprint $table) {
            $table->dropForeign(['game_id']);
            $table->dropUnique(['game_id', 'team_id']);
            $table->dropColumn(['game_id', 'goals_against', 'carried_over']);
        });
        Schema::table('games', function (Blueprint $table) {
            $table->dropIndex(['played_at']);
            $table->dropColumn(['venue', 'played_at']);
        });
        Schema::table('teams', fn (Blueprint $table) => $table->dropUnique(['slug']));
        foreach (['categories', 'teams'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropConstrainedForeignId('user_id'));
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_admin'));
    }
};
