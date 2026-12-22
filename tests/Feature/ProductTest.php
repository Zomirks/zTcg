<?php

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

test('guest is redirected to login', function (string $method, string $route) {
    $product = Product::factory()->create();

    $this->{$method}(route($route, $product))
        ->assertRedirect(route('login'));
})->with([
    'index' => ['get', 'products.index'],
    'create' => ['get', 'products.create'],
    'store' => ['post', 'products.store'],
    'edit' => ['get', 'products.edit'],
    'update' => ['put', 'products.update'],
    'destroy' => ['delete', 'products.destroy'],
]);

describe('user', function () {
    test('can\'t open the products list', function () {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('products.index'))->assertForbidden();
    });

    test('can\'t open the product create page', function () {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('products.create'))->assertForbidden();
    });

    test('can\'t create a product', function () {
        $user = User::factory()->create();
        $payload = Product::factory()->make()->toArray();

        $this->actingAs($user)->post(route('products.store'), $payload)->assertForbidden();
        $this->assertDatabaseCount('products', 0);
    });

    test('gets 403 on create even with an empty payload', function () {
        $user = User::factory()->create();
        $payload = [];

        $this->actingAs($user)->post(route('products.store'), $payload)->assertForbidden();
        $this->assertDatabaseCount('products', 0);
    });

    test('can\'t open the product edit page', function () {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $this->actingAs($user)->get(route('products.edit', $product))->assertForbidden();
    });

    test('can\'t update a product', function () {
        $user = User::factory()->create();
        $product = Product::factory()->create(['base_price' => 55.99]);

        $this->actingAs($user)->put(route('products.update', $product), ['base_price' => 60])->assertForbidden();
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'base_price' => 55.99,
        ]);
    });

    test('gets 403 on update even with an invalid payload', function () {
        $user = User::factory()->create();
        $product = Product::factory()->create(['base_price' => 55.99]);
        $payload = ['base_price' => -5];

        $this->actingAs($user)->put(route('products.update', $product), $payload)->assertForbidden();
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'base_price' => 55.99,
        ]);
    });

    test('can\'t delete a product', function () {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $this->actingAs($user)->delete(route('products.destroy', $product))->assertForbidden();
        $this->assertDatabaseCount('products', 1);
    });
});

describe('admin', function () {
    test('can open the products list', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('products.index'))->assertOk();
    });

    test('can open the product create page', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('products.create'))->assertOk();
    });

    test('can create a product', function () {
        $admin = User::factory()->admin()->create();
        $payload = Product::factory()->make()->toArray();

        $this->actingAs($admin)->post(route('products.store'), $payload)->assertRedirect(route('products.index'));
        $this->assertDatabaseCount('products', 1);
    });

    test('can open the product edit page', function () {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $this->actingAs($admin)->get(route('products.edit', $product))->assertOk();
    });

    test('can update a product', function () {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['base_price' => 55.99]);

        $this->actingAs($admin)->put(route('products.update', $product), ['base_price' => 60])->assertSessionHasNoErrors()->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'base_price' => 60,
        ]);
    });

    test('can delete a product', function () {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $this->actingAs($admin)->delete(route('products.destroy', $product))->assertSessionHasNoErrors()->assertRedirect(route('products.index'));
        $this->assertDatabaseCount('products', 0);
    });

    test('deleting a product also deletes its image', function () {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        $path = 'product-images/etb.jpg';
        Storage::disk('public')->put($path, 'fake image');
        $product = Product::factory()->create(['image_path' => $path]);

        $this->actingAs($admin)->delete(route('products.destroy', $product))->assertRedirect(route('products.index'));

        Storage::disk('public')->assertMissing($path);
    });
});

test('image_url points to the public disk and is null without an image', function () {
    $product = Product::factory()->create(['image_path' => 'product-images/a.jpg']);

    expect($product->toArray()['image_url'])
        ->toBe(Storage::disk('public')->url('product-images/a.jpg'));

    $product->update(['image_path' => null]);

    expect($product->image_url)->toBeNull();
});
