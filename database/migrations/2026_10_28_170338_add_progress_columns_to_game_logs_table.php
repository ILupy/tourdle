<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('game_logs', function (Blueprint $table) {
            $table->json('guesses')->nullable()->after('attempts');
            $table->json('revealed_positions')->nullable()->after('tordi_used');
            $table->unsignedInteger('miles_earned')->default(0)->after('revealed_positions');
            $table->unique(['user_id', 'word_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('game_logs', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'word_id']);
            $table->dropColumn(['guesses', 'revealed_positions', 'miles_earned']);
        });
    }
};
