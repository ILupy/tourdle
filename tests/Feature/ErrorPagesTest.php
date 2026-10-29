<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

it('shows a friendly turkish 404 page with tordi', function () {
    $this->get('/bu-sayfa-yok')
        ->assertNotFound()
        ->assertSee('Bu sayfayı bulamadım')
        ->assertSee('images/tordi-800.png')
        ->assertDontSee('Not Found');
});

it('shows a friendly 403 page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('teacher.panel'))
        ->assertForbidden()
        ->assertSee('Buraya girişin yok');
});

it('explains an expired session', function () {
    Route::get('/test-expired', fn () => abort(419));

    $this->get('/test-expired')->assertStatus(419)->assertSee('Oturumun zaman aşımına uğradı');
});

it('adds link preview tags for sharing', function () {
    $this->get(route('home'))
        ->assertSee('property="og:title"', false)
        ->assertSee('property="og:image"', false)
        ->assertSee('name="description"', false);
});

// Livewire prints its script once per application lifecycle, so every page gets its own test.
it('loads livewire and alpine on the landing page', function () {
    $this->get(route('home'))->assertSee('livewire.js', false);
});

it('loads livewire and alpine on the help page', function () {
    $this->actingAs(User::factory()->create())->get(route('help'))->assertSee('livewire.js', false);
});
