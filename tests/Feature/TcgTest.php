<?php

use App\Models\Tcg;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

test('guest is redirected to login', function (string $method, string $route) {
    $tcg = Tcg::factory()->create();

    $this->{$method}(route($route, $tcg))
        ->assertRedirect(route('login'));
})->with([
    'index' => ['get', 'tcgs.index'],
    'create' => ['get', 'tcgs.create'],
    'store' => ['post', 'tcgs.store'],
    'edit' => ['get', 'tcgs.edit'],
    'update' => ['put', 'tcgs.update'],
    'destroy' => ['delete', 'tcgs.destroy'],
]);

describe('user', function () {
    test('can\'t open the tcgs list', function () {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('tcgs.index'))->assertForbidden();
    });

    test('can\'t open the tcg create page', function () {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('tcgs.create'))->assertForbidden();
    });

    test('can\'t create a tcg', function () {
        $user = User::factory()->create();
        $payload = Tcg::factory()->make()->toArray();

        $this->actingAs($user)->post(route('tcgs.store'), $payload)->assertForbidden();
        $this->assertDatabaseCount('tcgs', 0);
    });

    test('gets 403 on create even with an empty payload', function () {
        $user = User::factory()->create();
        $payload = [];

        $this->actingAs($user)->post(route('tcgs.store'), $payload)->assertForbidden();
        $this->assertDatabaseCount('tcgs', 0);
    });

    test('can\'t open the tcg edit page', function () {
        $user = User::factory()->create();
        $tcg = Tcg::factory()->create();

        $this->actingAs($user)->get(route('tcgs.edit', $tcg))->assertForbidden();
    });

    test('can\'t update a tcg', function () {
        $user = User::factory()->create();
        $tcg = Tcg::factory()->create(['name' => 'Pokémon']);

        $this->actingAs($user)->put(route('tcgs.update', $tcg), ['name' => 'Renamed'])->assertForbidden();
        $this->assertDatabaseHas('tcgs', [
            'id' => $tcg->id,
            'name' => 'Pokémon',
        ]);
    });

    test('gets 403 on update even with an invalid payload', function () {
        $user = User::factory()->create();
        $tcg = Tcg::factory()->create(['name' => 'Pokémon']);
        $payload = ['logo' => 'not-an-image'];

        $this->actingAs($user)->put(route('tcgs.update', $tcg), $payload)->assertForbidden();
        $this->assertDatabaseHas('tcgs', [
            'id' => $tcg->id,
            'name' => 'Pokémon',
        ]);
    });

    test('can\'t delete a tcg', function () {
        $user = User::factory()->create();
        $tcg = Tcg::factory()->create();

        $this->actingAs($user)->delete(route('tcgs.destroy', $tcg))->assertForbidden();
        $this->assertDatabaseCount('tcgs', 1);
    });
});

describe('admin', function () {
    test('can open the tcgs list', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('tcgs.index'))->assertOk();
    });

    test('can open the tcg create page', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('tcgs.create'))->assertOk();
    });

    test('can create a tcg', function () {
        $admin = User::factory()->admin()->create();
        $payload = Tcg::factory()->make()->toArray();

        $this->actingAs($admin)->post(route('tcgs.store'), $payload)->assertSessionHasNoErrors()->assertRedirect(route('tcgs.index'));
        $this->assertDatabaseCount('tcgs', 1);
    });

    test('can open the tcg edit page', function () {
        $admin = User::factory()->admin()->create();
        $tcg = Tcg::factory()->create();

        $this->actingAs($admin)->get(route('tcgs.edit', $tcg))->assertOk();
    });

    test('can update a tcg', function () {
        $admin = User::factory()->admin()->create();
        $tcg = Tcg::factory()->create(['name' => 'Pokémon']);

        $this->actingAs($admin)->put(route('tcgs.update', $tcg), ['name' => 'Renamed'])->assertSessionHasNoErrors()->assertRedirect(route('tcgs.index'));
        $this->assertDatabaseHas('tcgs', [
            'id' => $tcg->id,
            'name' => 'Renamed',
        ]);
    });

    test('can delete a tcg', function () {
        $admin = User::factory()->admin()->create();
        $tcg = Tcg::factory()->create();

        $this->actingAs($admin)->delete(route('tcgs.destroy', $tcg))->assertSessionHasNoErrors()->assertRedirect(route('tcgs.index'));
        $this->assertDatabaseCount('tcgs', 0);
    });

    test('deleting a tcg also deletes its logo', function () {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        $path = 'tcg-logos/pokemon.png';
        Storage::disk('public')->put($path, 'fake logo');
        $tcg = Tcg::factory()->create(['logo_path' => $path]);

        $this->actingAs($admin)->delete(route('tcgs.destroy', $tcg))->assertRedirect(route('tcgs.index'));

        Storage::disk('public')->assertMissing($path);
    });
});
