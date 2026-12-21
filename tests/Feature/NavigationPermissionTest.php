<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

describe('user', function () {
    test('gets no admin permission', function () {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.can.viewProducts', false)
                ->where('auth.can.viewSets', false)
                ->where('auth.can.viewTcgs', false)
            );
    });
});

describe('admin', function () {
    test('gets every admin permission', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.can.viewProducts', true)
                ->where('auth.can.viewSets', true)
                ->where('auth.can.viewTcgs', true)
            );
    });
});
