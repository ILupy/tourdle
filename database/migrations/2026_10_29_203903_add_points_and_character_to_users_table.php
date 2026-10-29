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
     * Shells become a currency that can be spent in the market, so the
     * ranking uses points: every shell ever earned, never spent.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('total_points')->default(0)->after('total_shells');
            $table->string('selected_character', 32)->default('tordi')->after('total_points');
        });

        DB::table('users')->update(['total_points' => DB::raw('total_shells')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['total_points', 'selected_character']);
        });
    }
};
