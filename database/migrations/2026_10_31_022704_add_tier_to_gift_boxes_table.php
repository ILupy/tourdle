<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Gift boxes now come in three tiers: normal, silver and gold.
     */
    public function up(): void
    {
        Schema::table('gift_boxes', function (Blueprint $table) {
            $table->string('tier', 10)->default('normal')->after('is_golden');
        });

        DB::table('gift_boxes')->where('is_golden', true)->update(['tier' => 'gold']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gift_boxes', function (Blueprint $table) {
            $table->dropColumn('tier');
        });
    }
};
