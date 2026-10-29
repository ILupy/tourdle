<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Catch-up games are missed days played later: they earn no shells and
     * do not count towards streaks or game statistics.
     */
    public function up(): void
    {
        Schema::table('game_logs', function (Blueprint $table) {
            $table->boolean('is_catch_up')->default(false)->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('game_logs', function (Blueprint $table) {
            $table->dropColumn('is_catch_up');
        });
    }
};
