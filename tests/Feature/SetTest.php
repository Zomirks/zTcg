<?php

use App\Models\Set;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

test('guest is redirected to login', function (string $method, string $route) {
    $set = Set::factory()->create();

    $this->{$method}(route($route, $set))
        ->assertRedirect(route('login'));
})->with([
    'index' => ['get', 'sets.index'],
    'create' => ['get', 'sets.create'],
    'store' => ['post', 'sets.store'],
    'edit' => ['get', 'sets.edit'],
    'update' => ['put', 'sets.update'],
    'destroy' => ['delete', 'sets.destroy'],
]);

describe('user', function () {
    test('can\'t open the sets list', function () {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('sets.index'))->assertForbidden();
    });

    test('can\'t open the set create page', function () {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('sets.create'))->assertForbidden();
    });

    test('can\'t create a set', function () {
        $user = User::factory()->create();
        $payload = Set::factory()->make()->toArray();

        $this->actingAs($user)->post(route('sets.store'), $payload)->assertForbidden();
        $this->assertDatabaseCount('sets', 0);
    });

    test('gets 403 on create even with an empty payload', function () {
        $user = User::factory()->create();
        $payload = [];

        $this->actingAs($user)->post(route('sets.store'), $payload)->assertForbidden();
        $this->assertDatabaseCount('sets', 0);
    });

    test('can\'t open the set edit page', function () {
        $user = User::factory()->create();
        $set = Set::factory()->create();

        $this->actingAs($user)->get(route('sets.edit', $set))->assertForbidden();
    });

    test('can\'t update a set', function () {
        $user = User::factory()->create();
        $set = Set::factory()->create(['name' => 'Flammes Obsidiennes']);

        $this->actingAs($user)->put(route('sets.update', $set), ['name' => 'Renamed'])->assertForbidden();
        $this->assertDatabaseHas('sets', [
            'id' => $set->id,
            'name' => 'Flammes Obsidiennes',
        ]);
    });

    test('gets 403 on update even with an invalid payload', function () {
        $user = User::factory()->create();
        $set = Set::factory()->create(['total_cards' => 200]);
        $payload = ['total_cards' => 0];

        $this->actingAs($user)->put(route('sets.update', $set), $payload)->assertForbidden();
        $this->assertDatabaseHas('sets', [
            'id' => $set->id,
            'total_cards' => 200,
        ]);
    });

    test('can\'t delete a set', function () {
        $user = User::factory()->create();
        $set = Set::factory()->create();

        $this->actingAs($user)->delete(route('sets.destroy', $set))->assertForbidden();
        $this->assertDatabaseCount('sets', 1);
    });
});

describe('admin', function () {
    test('can open the sets list', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('sets.index'))->assertOk();
    });

    test('can open the set create page', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('sets.create'))->assertOk();
    });

    test('can create a set', function () {
        $admin = User::factory()->admin()->create();
        $payload = Set::factory()->make()->toArray();

        $this->actingAs($admin)->post(route('sets.store'), $payload)->assertSessionHasNoErrors()->assertRedirect(route('sets.index'));
        $this->assertDatabaseCount('sets', 1);
    });

    test('can open the set edit page', function () {
        $admin = User::factory()->admin()->create();
        $set = Set::factory()->create();

        $this->actingAs($admin)->get(route('sets.edit', $set))->assertOk();
    });

    test('can update a set', function () {
        $admin = User::factory()->admin()->create();
        $set = Set::factory()->create(['name' => 'Flammes Obsidiennes']);

        $this->actingAs($admin)->put(route('sets.update', $set), ['name' => 'Renamed'])->assertSessionHasNoErrors()->assertRedirect(route('sets.index'));
        $this->assertDatabaseHas('sets', [
            'id' => $set->id,
            'name' => 'Renamed',
        ]);
    });

    test('can delete a set', function () {
        $admin = User::factory()->admin()->create();
        $set = Set::factory()->create();

        $this->actingAs($admin)->delete(route('sets.destroy', $set))->assertSessionHasNoErrors()->assertRedirect(route('sets.index'));
        $this->assertDatabaseCount('sets', 0);
    });

    test('deleting a set also deletes its logo', function () {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        $path = 'set-logos/obf.png';
        Storage::disk('public')->put($path, 'fake logo');
        $set = Set::factory()->create(['logo_path' => $path]);

        $this->actingAs($admin)->delete(route('sets.destroy', $set))->assertRedirect(route('sets.index'));

        Storage::disk('public')->assertMissing($path);
    });
});

test('logo_url points to the public disk and is null without an image', function () {
    $set = Set::factory()->create(['logo_path' => 'set-logo/a.jpg']);

    expect($set->toArray()['logo_url'])
        ->toBe(Storage::disk('public')->url('set-logo/a.jpg'));

    $set->update(['logo_path' => null]);

    expect($set->logo_url)->toBeNull();
});
