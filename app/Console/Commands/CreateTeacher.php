<?php

namespace App\Console\Commands;

use App\Enums\ActivityEvent;
use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('tourdle:create-teacher {staff_no : Number the teacher logs in with} {name_surname : Full name (in quotes)}')]
#[Description('Create a teacher account (registration only accepts student numbers) with a one-time password')]
class CreateTeacher extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $staffNo = trim((string) $this->argument('staff_no'));

        if (! preg_match('/^[A-Za-z0-9]{3,20}$/', $staffNo)) {
            $this->components->error('Numara 3-20 karakter olmalı ve sadece harf ile rakam içermeli.');

            return self::FAILURE;
        }

        if (User::where('student_no', $staffNo)->exists()) {
            $this->components->error("{$staffNo} numaralı bir kullanıcı zaten var. Öğretmen yapmak için: php artisan tourdle:teacher {$staffNo}");

            return self::FAILURE;
        }

        $password = Str::password(12, symbols: false);

        $teacher = new User([
            'student_no' => $staffNo,
            'name_surname' => trim((string) $this->argument('name_surname')),
            'password' => $password,
        ]);
        $teacher->save();
        ActivityLog::record(ActivityEvent::TeacherAccountCreated, "{$teacher->name_surname} ({$staffNo}) için öğretmen hesabı açıldı.", $teacher);
        $teacher->changeRole(Role::Teacher, true);

        $this->components->info("{$teacher->name_surname} için öğretmen hesabı açıldı.");
        $this->components->twoColumnDetail('Giriş numarası', $staffNo);
        $this->components->twoColumnDetail('Geçici şifre', $password);
        $this->components->warn('Öğretmen ilk girişte Ayarlar > Güvenlik bölümünden şifresini değiştirmeli.');

        return self::SUCCESS;
    }
}
