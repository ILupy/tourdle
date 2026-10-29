<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The code is also kept encrypted (with the app key) so teachers can look
     * it up again; codes are pruned 24 hours after they were issued.
     */
    public function up(): void
    {
        Schema::table('password_reset_codes', function (Blueprint $table) {
            $table->text('code')->nullable()->after('code_hash');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('password_reset_codes', function (Blueprint $table) {
            $table->dropColumn('code');
        });
    }
};
