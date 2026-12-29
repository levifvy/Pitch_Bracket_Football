<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The players table already has its own image column
        Schema::table('teams', fn (Blueprint $table) => $table->string('image')->nullable());
        // Signed, because MySQL can't subtract from an unsigned column when the outcome is negative
        Schema::table('player_stats', fn (Blueprint $table) => $table->tinyInteger('rating')->nullable());
    }

    public function down(): void
    {
        Schema::table('teams', fn (Blueprint $table) => $table->dropColumn('image'));
        Schema::table('player_stats', fn (Blueprint $table) => $table->dropColumn('rating'));
    }
};
