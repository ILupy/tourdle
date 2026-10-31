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
     * is_admin: the site owner (more than a teacher).
     * admin_on_leaderboard: an admin may show up in the rankings (off by default).
     * is_demo: simulated players that play by themselves; they can never log in.
     * disabled_at: a disabled account does not play, is hidden from rankings and cannot log in.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('is_teacher');
            $table->boolean('admin_on_leaderboard')->default(false)->after('is_admin');
            $table->boolean('is_demo')->default(false)->after('is_admin');
            $table->timestamp('disabled_at')->nullable()->after('is_demo');
        });

        // Demo students created by the old tourdle:demo-students command.
        DB::table('users')->where('student_no', 'like', '9900%')->update(['is_demo' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_admin', 'admin_on_leaderboard', 'is_demo', 'disabled_at']);
        });
    }
};
