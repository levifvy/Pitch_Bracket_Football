<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The pages call them events. In the code, an event is something that happens in a match
        Schema::create('tournaments', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
        Schema::table('categories', function (Blueprint $table) {
            $table->foreignId('tournament_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('players_per_team')->nullable();
        });
        Schema::table('teams', fn (Blueprint $table) => $table->unsignedTinyInteger('strength')->nullable());
        Schema::table('games', fn (Blueprint $table) => $table->unsignedSmallInteger('round')->nullable());
    }

    public function down(): void
    {
        Schema::table('games', fn (Blueprint $table) => $table->dropColumn('round'));
        Schema::table('teams', fn (Blueprint $table) => $table->dropColumn('strength'));
        Schema::table('categories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tournament_id');
            $table->dropColumn('players_per_team');
        });
        Schema::dropIfExists('tournaments');
    }
};
