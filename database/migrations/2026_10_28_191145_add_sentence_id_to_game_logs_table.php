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
            $table->foreignId('sentence_id')->nullable()->after('sentence_word_id')->constrained()->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('game_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sentence_id');
        });
    }
};
