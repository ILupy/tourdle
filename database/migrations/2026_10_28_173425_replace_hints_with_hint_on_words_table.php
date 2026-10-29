<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('words', function (Blueprint $table) {
            $table->string('hint')->nullable()->after('category');
        });

        DB::table('words')->whereNotNull('hints')->eachById(function (object $word): void {
            $hints = json_decode($word->hints, true) ?: [];

            DB::table('words')->where('id', $word->id)->update(['hint' => end($hints) ?: null]);
        });

        Schema::table('words', function (Blueprint $table) {
            $table->dropColumn('hints');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('words', function (Blueprint $table) {
            $table->json('hints')->nullable()->after('category');
        });

        DB::table('words')->whereNotNull('hint')->eachById(function (object $word): void {
            DB::table('words')->where('id', $word->id)->update(['hints' => json_encode([$word->hint])]);
        });

        Schema::table('words', function (Blueprint $table) {
            $table->dropColumn('hint');
        });
    }
};
