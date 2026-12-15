<?php

use App\Livewire\AdminLogs;
use App\Livewire\AdminPanel;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\ResetPasswordWithCode;
use App\Livewire\Market;
use App\Livewire\TeacherLeaderboard;
use App\Livewire\TeacherPanel;
use App\Livewire\TeacherStudentDetail;
use App\Livewire\TeacherStudents;
use App\Livewire\TeacherWordTracking;
use App\Livewire\WordBook;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->middleware('guest')->name('home');

Route::middleware('guest')->group(function () {
    Route::livewire('forgot-password', ForgotPassword::class)->name('password.request');
    Route::livewire('reset-password', ResetPasswordWithCode::class)->name('password.code');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
    Route::livewire('words', WordBook::class)->name('word-book');
    Route::livewire('market', Market::class)->name('market');
    Route::view('help', 'help')->name('help');
    Route::livewire('admin', AdminPanel::class)->middleware('can:admin')->name('admin');
    Route::livewire('admin/logs', AdminLogs::class)->middleware('can:admin')->name('admin.logs');
    Route::middleware('can:manage-words')->group(function () {
        Route::livewire('teacher', TeacherPanel::class)->name('teacher.panel');
        Route::livewire('teacher/students', TeacherStudents::class)->name('teacher.students');
        Route::livewire('teacher/students/{user}', TeacherStudentDetail::class)->name('teacher.students.show');
        Route::livewire('teacher/leaderboard', TeacherLeaderboard::class)->name('teacher.leaderboard');
        Route::livewire('teacher/tracking', TeacherWordTracking::class)->name('teacher.tracking');
    });
});

require __DIR__.'/settings.php';
