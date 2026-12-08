<?php

use App\Models\User;

test('guests are redirected to the login page', function () {
    $this->get('/dashboard')->assertRedirect('/login');
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk();
});

test('dashboard receives the role of the authenticated user', function () {
    $user = User::factory()->create(['role' => 'kaprodi']);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertInertia(fn ($page) => $page
            ->where('role', 'kaprodi')
            ->where('programScopeConfigured', false)
            ->where('stats.totalProdi', 0));
});


test('dosen PA tanpa program studi tidak mendapat antrean lintas prodi', function () {
    $dosen = User::factory()->dosenPa()->create();

    $this->actingAs($dosen)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('role', 'dosen_pa')
            ->where('programScopeConfigured', false)
            ->where('stats.antrean', 0)
            ->where('stats.totalMahasiswa', 0));
});
