<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('game_events', function (Blueprint $table) {
            // What the referee annuls stays in the log, but doesn't count
            $table->dateTime('annulled_at')->nullable();
            $table->string('annulled_reason', 20)->nullable();
            // A red card that came from two yellow ones goes away with them
            $table->boolean('second_yellow')->default(false);
        });

        Schema::table('games', function (Blueprint $table) {
            // The team that lost without the match deciding it
            $table->foreignId('forfeit_team_id')->nullable()->constrained('teams')->nullOnDelete();
            $table->string('forfeit_reason', 20)->nullable();
        });

        $twice = DB::table('game_events')->where('type', 'yellow_card')->whereNotNull('player_id')
            ->groupBy('game_id', 'player_id')->havingRaw('COUNT(*) > 1')->get(['game_id', 'player_id']);
        foreach ($twice as $row) {
            $events = DB::table('game_events')->where(['game_id' => $row->game_id, 'player_id' => $row->player_id])
                ->orderBy('happened_at')->orderBy('id')->get(['id', 'type', 'happened_at']);
            $second = $events->where('type', 'yellow_card')->values()[1];
            $red = $events->firstWhere('type', 'red_card');
            // If the player did anything else between them, or the red card came first, it was for another reason
            if ($red && $red->happened_at >= $second->happened_at
                && ! $events->contains(fn ($event) => $event->happened_at > $second->happened_at && $event->happened_at <= $red->happened_at && $event->id !== $red->id)) {
                DB::table('game_events')->where('id', $red->id)->update(['second_yellow' => true]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->dropConstrainedForeignId('forfeit_team_id');
            $table->dropColumn('forfeit_reason');
        });
        Schema::table('game_events', fn (Blueprint $table) => $table->dropColumn(['annulled_at', 'annulled_reason', 'second_yellow']));
    }
};
