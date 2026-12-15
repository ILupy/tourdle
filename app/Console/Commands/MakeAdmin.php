<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tourdle:admin {student_no : Student (or staff) number of the user} {--remove : Take the admin role back}')]
#[Description('Give (or take back) the admin role: admin panel and everything a teacher can do')]
class MakeAdmin extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $user = User::firstWhere('student_no', $this->argument('student_no'));

        if (! $user) {
            $this->components->error("{$this->argument('student_no')} numaralı kullanıcı bulunamadı.");

            return self::FAILURE;
        }

        $isAdmin = ! $this->option('remove');

        // An admin is more than a teacher, so the separate teacher flag is dropped.
        $user->changeRole(Role::Admin, $isAdmin);
        $user->changeRole(Role::Teacher, false);

        $this->components->info($isAdmin
            ? "{$user->name_surname} artık admin."
            : "{$user->name_surname} için admin yetkisi kaldırıldı.");

        return self::SUCCESS;
    }
}
