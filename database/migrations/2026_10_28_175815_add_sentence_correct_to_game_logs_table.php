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
            $table->foreignId('sentence_word_id')->nullable()->after('miles_earned')->constrained('words')->nullOnDelete();
            $table->boolean('sentence_correct')->nullable()->after('sentence_word_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('game_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sentence_word_id');
            $table->dropColumn('sentence_correct');
        });
    }
};
