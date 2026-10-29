<?php

namespace App\Console\Commands;

use App\Enums\Character;
use App\Enums\Department;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tourdle:demo-students {--remove : Delete the demo students again}')]
#[Description('Add (or remove) demo students with points and characters so the leaderboard looks alive')]
class DemoStudents extends Command
{
    /**
     * Demo students use student numbers starting with this prefix.
     */
    public const STUDENT_NO_PREFIX = '9900';

    /**
     * @var list<array{string, int, Character}>
     */
    public const STUDENTS = [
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
     * Execute the console command.
     */
    public function handle(): int
    {
        if ($this->option('remove')) {
            $removed = User::where('student_no', 'like', self::STUDENT_NO_PREFIX.'%')->delete();
            $this->components->info("{$removed} demo öğrenci silindi.");

            return self::SUCCESS;
        }

        $departments = Department::cases();

        foreach (self::STUDENTS as $index => [$name, $points, $character]) {
            $user = User::updateOrCreate(
                ['student_no' => self::STUDENT_NO_PREFIX.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT)],
                [
                    'name_surname' => $name,
                    'password' => 'password',
                    'department' => $departments[$index % count($departments)],
                    'total_points' => $points,
                ],
            );

            $user->characterPurchases()->delete();

            if ($character->price() > 0) {
                $user->characterPurchases()->create(['character' => $character, 'price' => $character->price()]);
            }

            $user->forceFill([
                'total_shells' => $points - $character->price(),
                'selected_character' => $character,
                'last_login_at' => now()->subMinutes(($index + 1) * 97),
            ])->save();
        }

        $this->components->info(count(self::STUDENTS).' demo öğrenci hazır (numaralar '.self::STUDENT_NO_PREFIX.' ile başlıyor, şifre: password).');
        $this->components->info('Silmek için: php artisan tourdle:demo-students --remove');

        return self::SUCCESS;
    }
}
