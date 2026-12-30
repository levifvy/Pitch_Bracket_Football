<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The teams of each championship. A team keeps its own category and can enter as many as it wants
        Schema::create('category_team', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->unique(['category_id', 'team_id']);
        });
        // How many times its teams play each other, to add the matches of those that enter later
        Schema::table('categories', fn (Blueprint $table) => $table->unsignedTinyInteger('legs')->nullable());

        foreach (DB::table('categories')->whereNotNull('tournament_id')->pluck('id') as $id) {
            $teams = DB::table('teams')->where('category_id', $id)->orderBy('id')->pluck('id');
            DB::table('category_team')->insert($teams->map(fn ($team) => ['category_id' => $id, 'team_id' => $team])->all());

            $once = $teams->count() * ($teams->count() - 1) / 2;
            $games = DB::table('games')->where('category_id', $id)->whereNotNull('round')->count();
            DB::table('categories')->where('id', $id)->update(['legs' => $games > $once ? 2 : 1]);
        }
    }

    public function down(): void
    {
        Schema::table('categories', fn (Blueprint $table) => $table->dropColumn('legs'));
        Schema::dropIfExists('category_team');
    }
};
