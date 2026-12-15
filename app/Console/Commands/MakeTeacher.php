<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tourdle:teacher {student_no : Student (or staff) number of the user} {--remove : Take the teacher role back}')]
#[Description('Give (or take back) access to the teacher panel')]
class MakeTeacher extends Command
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

        $user->changeRole(Role::Teacher, ! $this->option('remove'));

        $this->components->info($user->is_teacher
            ? "{$user->name_surname} artık öğretmen panelini kullanabilir."
            : "{$user->name_surname} için öğretmen yetkisi kaldırıldı.");

        return self::SUCCESS;
    }
}
