<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Previous (Turkish) category values mapped to their English replacements.
     *
     * @var array<string, string>
     */
    protected array $categories = [
        'Konaklama' => 'Accommodation',
        'Seyahat' => 'Travel',
        'Ulaşım' => 'Transport',
        'Gastronomi' => 'Food & Drink',
        'Kültür & Miras' => 'Culture & Heritage',
        'Antik Çağ' => 'Culture & Heritage',
        'Doğa' => 'Nature',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('words', function (Blueprint $table) {
            $table->string('translation')->nullable()->after('hints');
            $table->string('example')->nullable()->after('translation');
        });

        foreach ($this->categories as $turkish => $english) {
            DB::table('words')->where('category', $turkish)->update(['category' => $english]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('words', function (Blueprint $table) {
            $table->dropColumn(['translation', 'example']);
        });
    }
};
