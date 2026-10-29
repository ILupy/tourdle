<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The point unit is now called "Shells" instead of "Miles".
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('total_miles', 'total_shells');
        });

        Schema::table('game_logs', function (Blueprint $table) {
            $table->renameColumn('miles_earned', 'shells_earned');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('total_shells', 'total_miles');
        });

        Schema::table('game_logs', function (Blueprint $table) {
            $table->renameColumn('shells_earned', 'miles_earned');
        });
    }
};
