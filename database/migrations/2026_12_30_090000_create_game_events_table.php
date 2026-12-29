<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('games', function (Blueprint $table) {
            // When the match really kicked off, and its pauses as pairs of timestamps
            $table->dateTime('started_at')->nullable();
            $table->json('breaks')->nullable();
        });

        Schema::create('game_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            // Null when nobody knows who it was
            $table->foreignId('player_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            $table->dateTime('happened_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_events');
        Schema::table('games', fn (Blueprint $table) => $table->dropColumn(['started_at', 'breaks']));
    }
};
