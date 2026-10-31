<?php

use App\Livewire\AdminPanel;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\ResetPasswordWithCode;
use App\Livewire\Market;
use App\Livewire\TeacherPanel;
use App\Livewire\TeacherStudentDetail;
use App\Livewire\TeacherStudents;
use App\Livewire\TourdleGame;
use App\Livewire\WordBook;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->middleware('guest')->name('home');

Route::middleware('guest')->group(function () {
    Route::livewire('forgot-password', ForgotPassword::class)->name('password.request');
    Route::livewire('reset-password', ResetPasswordWithCode::class)->name('password.code');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
    Route::livewire('catch-up/{word}', TourdleGame::class)->name('catch-up');
    Route::livewire('words', WordBook::class)->name('word-book');
    Route::livewire('market', Market::class)->name('market');
    Route::view('help', 'help')->name('help');
    Route::livewire('admin', AdminPanel::class)->middleware('can:admin')->name('admin');
    Route::middleware('can:manage-words')->group(function () {
        Route::livewire('teacher', TeacherPanel::class)->name('teacher.panel');
        Route::livewire('teacher/students', TeacherStudents::class)->name('teacher.students');
        Route::livewire('teacher/students/{user}', TeacherStudentDetail::class)->name('teacher.students.show');
    });
});

require __DIR__.'/settings.php';
