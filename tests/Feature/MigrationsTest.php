<?php

use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Runs only on the in-memory SQLite test database (phpunit.xml), never on the
 * development or live database.
 */
beforeEach(function () {
    expect(DB::connection()->getDriverName())->toBe('sqlite')
        ->and(DB::connection()->getDatabaseName())->toBe(':memory:');
});

it('can roll every migration back and run them again', function () {
    $tables = collect(Schema::getTableListing())->sort()->values()->all();

    $this->artisan('migrate:reset')->assertSuccessful();
    expect(Schema::getTableListing(schemaQualified: false))->toBe(['migrations']);

    $this->artisan('migrate')->assertSuccessful();
    expect(collect(Schema::getTableListing())->sort()->values()->all())->toBe($tables);
});

it('keeps the hint when the hints migration is rolled back and run again', function () {
    $migrationsSince = collect(glob(database_path('migrations/*.php')))
        ->map(fn (string $file): string => basename($file))
        ->filter(fn (string $name): bool => $name >= '2026_10_28_173425_replace_hints_with_hint_on_words_table.php')
        ->count();

    DB::table('words')->insert(['word' => 'TOWEL', 'length' => 5, 'hint' => 'You dry yourself with it.', 'publish_date' => today()->toDateString()]);

    $this->artisan('migrate:rollback', ['--step' => $migrationsSince])->assertSuccessful();

    expect(Schema::hasColumn('words', 'hints'))->toBeTrue()
        ->and(Schema::hasColumn('words', 'hint'))->toBeFalse()
        ->and(json_decode(DB::table('words')->value('hints'), true))->toBe(['You dry yourself with it.'])
        // Older columns come back under their old names too.
        ->and(Schema::hasColumn('users', 'total_miles'))->toBeTrue();

    $this->artisan('migrate')->assertSuccessful();

    expect(DB::table('words')->value('hint'))->toBe('You dry yourself with it.')
        ->and(Schema::hasColumn('words', 'hints'))->toBeFalse()
        ->and(Schema::hasColumn('users', 'total_shells'))->toBeTrue();
});

it('seeds a test user, the words and their sentences', function () {
    $this->seed(DatabaseSeeder::class);

    expect(DB::table('users')->where('student_no', '123456789')->exists())->toBeTrue()
        ->and(DB::table('words')->count())->toBeGreaterThan(100)
        ->and(DB::table('sentences')->count())->toBeGreaterThan(0);
});
