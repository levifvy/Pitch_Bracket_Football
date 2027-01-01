<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('games', function (Blueprint $table) {
            // It decides who wins a championship that ended level, and adds nothing to its table
            $table->boolean('is_tiebreak')->default(false);
            $table->boolean('extra_time')->default(false);
            $table->unsignedTinyInteger('penalties1')->nullable();
            $table->unsignedTinyInteger('penalties2')->nullable();
        });

        Schema::table('categories', function (Blueprint $table) {
            // The champion by lots, and the teams that were in the draw. Without a foreign key: teams are
            // deleted along with their category, and MySQL can't change a row that it's deleting
            $table->unsignedBigInteger('lots_team_id')->nullable();
            $table->json('lots_teams')->nullable();
            $table->dateTime('lots_at')->nullable();
            $table->foreignId('lots_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('lots_by');
            $table->dropColumn(['lots_team_id', 'lots_teams', 'lots_at']);
        });
        Schema::table('games', fn (Blueprint $table) => $table->dropColumn(['is_tiebreak', 'extra_time', 'penalties1', 'penalties2']));
    }
};
