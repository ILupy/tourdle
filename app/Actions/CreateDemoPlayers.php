<?php

namespace App\Actions;

use App\Enums\Character;
use App\Enums\Department;
use App\Models\User;
use Illuminate\Support\Str;

class CreateDemoPlayers
{
    /**
     * Demo players use student numbers starting with this prefix.
     */
    public const STUDENT_NO_PREFIX = '9900';

    /**
     * Names of the demo players with the points and character they start
     * with, so the leaderboard looks alive from the first day.
     *
     * @var list<array{string, int, Character}>
     */
    public const PLAYERS = [
        ['Elif Demir', 980, Character::Achilles],
        ['Mert Kaya', 870, Character::TrojanHorse],
        ['Zeynep Şahin', 810, Character::GhostGuest],
        ['Emre Yıldız', 740, Character::Captain],
        ['Selin Aydın', 690, Character::Receptionist],
        ['Burak Öztürk', 620, Character::Pilot],
        ['Ayşe Çelik', 560, Character::Chef],
        ['Can Arslan', 510, Character::Bellboy],
        ['Deniz Koç', 450, Character::Guide],
        ['Ece Kurt', 390, Character::AllInclusive],
        ['Kaan Polat', 320, Character::Animator],
        ['Buse Erdoğan', 260, Character::IceCreamMan],
        ['Onur Güneş', 190, Character::LostSuitcase],
        ['İrem Aksoy', 120, Character::SleepyGuest],
    ];

    /**
     * Create the demo players that do not exist yet. They get a long random
     * password nobody knows; demo accounts can never log in anyway.
     *
     * @return int The number of players created.
     */
    public function handle(): int
    {
        $departments = Department::cases();
        $created = 0;

        foreach (self::PLAYERS as $index => [$name, $points, $character]) {
            $studentNo = self::STUDENT_NO_PREFIX.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT);

            if (User::where('student_no', $studentNo)->exists()) {
                continue;
            }

            $user = User::create([
                'student_no' => $studentNo,
                'name_surname' => $name,
                'password' => Str::random(64),
                'department' => $departments[$index % count($departments)],
            ]);

            $user->characterPurchases()->create(['character' => $character, 'price' => $character->price()]);
            $user->forceFill([
                'is_demo' => true,
                'total_shells' => max($points - $character->price(), 0),
                'total_points' => $points,
                'selected_character' => $character,
            ])->save();
            $created++;
        }

        return $created;
    }
}
