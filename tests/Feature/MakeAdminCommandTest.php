<?php

use App\Models\User;

test('gives the admin role to an existing user', function () {
    $user = User::factory()->create();

    $this->artisan('app:make-admin', ['email' => $user->email])
        ->expectsOutputToContain('maintenant admin')
        ->assertSuccessful();

    expect($user->fresh()->isAdmin())->toBeTrue();
});

test('fails when no user has this email', function () {
    User::factory()->create(['email' => 'user@example.com']);

    $this->artisan('app:make-admin', ['email' => 'nobody@example.com'])
        ->expectsOutputToContain('Aucun utilisateur')
        ->assertFailed();
});

test('leaves an admin unchanged', function () {
    $user = User::factory()->admin()->create();

    $this->artisan('app:make-admin', ['email' => $user->email])
        ->expectsOutputToContain('déjà admin')
        ->assertSuccessful();

    expect($user->fresh()->isAdmin())->toBeTrue();
});
