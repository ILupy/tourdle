<?php

use App\Enums\Department;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The department list now lives in the Department enum, so the column
     * becomes a plain string. Users of the old (faculty) departments are left
     * without a department and are asked to pick their new one.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('department', 100)->nullable()->change();
        });

        DB::table('users')->whereNotIn('department', Department::values())->update(['department' => null]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('department', 100)->nullable(false)->change();
        });
    }
};
