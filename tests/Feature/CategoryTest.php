<?php

use App\Models\Budget;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user, 'api');
});

it('returns all categories', function () {
    Category::factory()->count(3)->create(['user_id' => $this->user->id]);

    $this->getJson('/api/categories')
        ->assertOk()
        ->assertJsonCount(3);
});

it('creates a category', function () {
    $this->postJson('/api/categories', [
        'name' => 'Mascotas',
        'type' => 'expense',
        'color' => '#1289E7',
        'icon_code' => 'paw',
    ])
        ->assertCreated()
        ->assertJsonPath('name', 'Mascotas')
        ->assertJsonPath('type', 'expense')
        ->assertJsonPath('color', '#1289E7')
        ->assertJsonPath('icon_code', 'paw');

    $this->assertDatabaseHas('categories', [
        'name' => 'Mascotas',
        'type' => 'expense',
        'color' => '#1289E7',
        'icon_code' => 'paw',
        'user_id' => $this->user->id,
    ]);
});

it('assigns the authenticated user to a new category', function () {
    $response = $this->postJson('/api/categories', ['name' => 'Mascotas', 'type' => 'expense'])
        ->assertCreated();

    expect($response->json('user_id'))->toBe($this->user->id);
});

it('ignores a user_id supplied by the client', function () {
    $otherUser = User::factory()->create();

    $response = $this->postJson('/api/categories', [
        'name' => 'Mascotas',
        'type' => 'expense',
        'user_id' => $otherUser->id,
    ])->assertCreated();

    expect($response->json('user_id'))->toBe($this->user->id);

    $this->assertDatabaseHas('categories', [
        'id' => $response->json('id'),
        'user_id' => $this->user->id,
    ]);
});

it('returns only the categories of the authenticated user', function () {
    $otherUser = User::factory()->create();
    Category::factory()->create(['user_id' => $this->user->id, 'name' => 'Mine']);
    Category::factory()->create(['user_id' => $otherUser->id, 'name' => 'Other']);

    $this->getJson('/api/categories')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonFragment(['name' => 'Mine'])
        ->assertJsonMissing(['name' => 'Other']);
});

it('trims the category name', function () {
    $this->postJson('/api/categories', ['name' => '  Mascotas ', 'type' => 'income'])
        ->assertCreated()
        ->assertJsonPath('name', 'Mascotas');
});

it('applies the default color and icon when omitted', function () {
    $this->postJson('/api/categories', ['name' => 'Mascotas', 'type' => 'expense'])
        ->assertCreated()
        ->assertJsonPath('color', '#8C6DE2')
        ->assertJsonPath('icon_code', 'tag');
});

it('validates required fields on store', function () {
    $this->postJson('/api/categories', ['name' => '   '])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'name' => 'El nombre es obligatorio.',
            'type' => 'El tipo es obligatorio.',
        ]);
});

it('creates a category for each type', function (string $type) {
    $this->postJson('/api/categories', ['name' => 'Mascotas', 'type' => $type])
        ->assertCreated()
        ->assertJsonPath('type', $type);
})->with(['income', 'expense']);

it('validates the category fields', function (array $payload, string $field) {
    $this->postJson('/api/categories', ['name' => 'Mascotas', 'type' => 'expense', ...$payload])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field]);
})->with([
    'name too long' => [['name' => str_repeat('a', 256)], 'name'],
    'color without hash' => [['color' => '1289E7'], 'color'],
    'color too short' => [['color' => '#1289E'], 'color'],
    'color not hex' => [['color' => '#GGGGGG'], 'color'],
    'icon_code too long' => [['icon_code' => str_repeat('a', 11)], 'icon_code'],
    'unknown type' => [['type' => 'transfer'], 'type'],
    'type not a string' => [['type' => ['income']], 'type'],
]);

it('rejects a duplicated name on store', function (string $name) {
    Category::factory()->create(['name' => 'Mascotas', 'user_id' => $this->user->id]);

    $this->postJson('/api/categories', ['name' => $name])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name' => 'Ya existe una categoría con ese nombre.']);
})->with([
    'same name' => ['Mascotas'],
    'surrounded by spaces' => ['  Mascotas '],
    'different case' => ['mascotas'],
]);

it('allows the same category name for another user', function () {
    Category::factory()->create(['name' => 'Mascotas']);

    $this->postJson('/api/categories', ['name' => 'Mascotas', 'type' => 'expense'])
        ->assertCreated();
});

it('allows reusing the name of a soft deleted category', function () {
    Category::factory()->create(['name' => 'Mascotas', 'user_id' => $this->user->id])->delete();

    $this->postJson('/api/categories', ['name' => 'Mascotas', 'type' => 'expense'])
        ->assertCreated();
});

it('rejects a duplicated name on update', function () {
    Category::factory()->create(['name' => 'Mascotas', 'user_id' => $this->user->id]);
    $category = Category::factory()->create(['name' => 'Hogar', 'user_id' => $this->user->id]);

    $this->putJson("/api/categories/{$category->id}", ['name' => ' Mascotas '])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name' => 'Ya existe una categoría con ese nombre.']);
});

it('rejects a duplicated name in a different case on update', function () {
    Category::factory()->create(['name' => 'Mascotas', 'user_id' => $this->user->id]);
    $category = Category::factory()->create(['name' => 'Hogar', 'user_id' => $this->user->id]);

    $this->putJson("/api/categories/{$category->id}", ['name' => 'MASCOTAS'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name' => 'Ya existe una categoría con ese nombre.']);
});

it('allows changing the case of a category own name', function () {
    $category = Category::factory()->create(['name' => 'Mascotas', 'user_id' => $this->user->id]);

    $this->putJson("/api/categories/{$category->id}", ['name' => 'MASCOTAS'])
        ->assertOk()
        ->assertJsonPath('name', 'MASCOTAS');
});

it('allows updating a category with its own name', function () {
    $category = Category::factory()->create(['name' => 'Mascotas', 'user_id' => $this->user->id]);

    $this->putJson("/api/categories/{$category->id}", ['name' => 'Mascotas', 'color' => '#1289E7'])
        ->assertOk()
        ->assertJsonPath('color', '#1289E7');
});

it('updates a category', function () {
    $category = Category::factory()->create([
        'name' => 'Mascotas',
        'type' => 'expense',
        'color' => '#1289E7',
        'user_id' => $this->user->id,
    ]);

    $this->putJson("/api/categories/{$category->id}", ['name' => ' Hogar ', 'icon_code' => 'briefcase'])
        ->assertOk()
        ->assertJsonPath('name', 'Hogar')
        ->assertJsonPath('type', 'expense')
        ->assertJsonPath('color', '#1289E7')
        ->assertJsonPath('icon_code', 'briefcase');
});

it('rejects a blank name on update', function () {
    $category = Category::factory()->create(['user_id' => $this->user->id]);

    $this->putJson("/api/categories/{$category->id}", ['name' => '   '])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name' => 'El nombre es obligatorio.']);
});

it('validates fields on update', function () {
    $category = Category::factory()->create(['user_id' => $this->user->id]);

    $this->putJson("/api/categories/{$category->id}", ['color' => 'blue', 'type' => 'transfer'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['color', 'type' => 'El tipo debe ser ingreso o gasto.']);
});

it('updates the category type', function () {
    $category = Category::factory()->create(['type' => 'expense', 'user_id' => $this->user->id]);

    $this->putJson("/api/categories/{$category->id}", ['type' => 'income'])
        ->assertOk()
        ->assertJsonPath('type', 'income');

    $this->assertDatabaseHas('categories', ['id' => $category->id, 'type' => 'income']);
});

it('returns not found when updating a missing category', function () {
    $this->putJson('/api/categories/999', ['name' => 'Mascotas'])
        ->assertNotFound();
});

it('forbids updating another user category', function () {
    $otherUser = User::factory()->create();
    $category = Category::factory()->create(['user_id' => $otherUser->id]);

    $this->putJson("/api/categories/{$category->id}", ['name' => 'Mascotas'])
        ->assertForbidden();
});

it('forbids deleting another user category', function () {
    $otherUser = User::factory()->create();
    $category = Category::factory()->create(['user_id' => $otherUser->id]);

    $this->deleteJson("/api/categories/{$category->id}")
        ->assertForbidden();
});

it('permanently deletes a category without budgets', function () {
    $category = Category::factory()->create(['user_id' => $this->user->id]);

    $this->deleteJson("/api/categories/{$category->id}")
        ->assertNoContent();

    $this->assertDatabaseMissing('categories', ['id' => $category->id]);

    $this->getJson('/api/categories')
        ->assertOk()
        ->assertJsonCount(0);
});

it('soft deletes a category that belongs to a budget', function () {
    $category = Category::factory()->create(['user_id' => $this->user->id]);
    $budget = Budget::factory()->create(['category_id' => $category->id]);

    $this->deleteJson("/api/categories/{$category->id}")
        ->assertNoContent();

    $this->assertSoftDeleted('categories', ['id' => $category->id]);
    $this->assertDatabaseHas('budgets', ['id' => $budget->id, 'category_id' => $category->id]);
});

it('requires authentication for category endpoints', function () {
    auth()->forgetGuards();
    $category = Category::factory()->create();

    $this->getJson('/api/categories')->assertUnauthorized();
    $this->postJson('/api/categories', [])->assertUnauthorized();
    $this->putJson("/api/categories/{$category->id}", [])->assertUnauthorized();
    $this->deleteJson("/api/categories/{$category->id}")->assertUnauthorized();
});
