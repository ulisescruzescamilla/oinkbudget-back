<?php

use App\Models\Budget;
use App\Models\Category;
use App\Models\Period;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user, 'api');
});

it('returns all budgets', function () {
    Budget::factory()->count(3)->create(['user_id' => $this->user->id]);

    $this->getJson('/api/budgets')
        ->assertOk()
        ->assertJsonCount(3);
});

it('creates a budget', function () {
    $data = Budget::factory()->make()->toArray();

    $response = $this->postJson('/api/budgets', $data)
        ->assertCreated();

    $budget = json_decode($response->getContent(), true);

    $this->assertDatabaseHas('budgets', [
        'id' => $budget['id'],
        'max_limit' => $budget['max_limit'],
    ]);
});

it('assigns the authenticated user to a new budget', function () {
    $response = $this->postJson('/api/budgets', Budget::factory()->make()->toArray())
        ->assertCreated();

    expect($response->json('user_id'))->toBe($this->user->id);

    $this->assertDatabaseHas('budgets', [
        'id' => $response->json('id'),
        'user_id' => $this->user->id,
    ]);
});

it('ignores a user_id supplied by the client', function () {
    $otherUser = User::factory()->create();
    $data = Budget::factory()->make(['user_id' => $otherUser->id])->toArray();

    $response = $this->postJson('/api/budgets', $data)->assertCreated();

    expect($response->json('user_id'))->toBe($this->user->id);
});

it('validates required fields on store', function () {
    $this->postJson('/api/budgets', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['max_limit', 'expense_amount', 'percentage_value']);
});

it('validates percentage_value is between 0 and 100', function () {
    $data = Budget::factory()->make(['percentage_value' => 150])->toArray();

    $this->postJson('/api/budgets', $data)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['percentage_value']);
});

it('updates a budget', function () {
    $budget = Budget::factory()->create(['user_id' => $this->user->id]);

    $data = [
        'max_limit' => 2000.00,
        'expense_amount' => 500.00,
        'percentage_value' => 25,
    ];

    $this->putJson("/api/budgets/{$budget->id}", $data)
        ->assertOk();

    $this->assertDatabaseHas('budgets', ['id' => $budget->id]);
});

it('deletes a budget', function () {
    $budget = Budget::factory()->create(['user_id' => $this->user->id]);

    $this->deleteJson("/api/budgets/{$budget->id}")->assertNoContent();

    $this->assertDatabaseMissing('budgets', ['id' => $budget->id]);
});

it('returns 404 when updating a non-existent budget', function () {
    $data = [
        'max_limit' => 1000.00,
        'expense_amount' => 200.00,
        'percentage_value' => 20,
    ];

    $this->putJson('/api/budgets/999', $data)->assertNotFound();
});

it('returns 404 when deleting a non-existent budget', function () {
    $this->deleteJson('/api/budgets/999')->assertNotFound();
});

it('creates a budget with a category', function () {
    $category = Category::factory()->create();
    $data = Budget::factory()->make(['category_id' => $category->id])->toArray();

    $response = $this->postJson('/api/budgets', $data)
        ->assertCreated();

    $budget = json_decode($response->getContent(), true);

    $this->assertDatabaseHas('budgets', [
        'id' => $budget['id'],
        'category_id' => $category->id,
    ]);
});

it('validates category_id must exist in categories table', function () {
    $data = Budget::factory()->make(['category_id' => 9999])->toArray();

    $this->postJson('/api/budgets', $data)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['category_id']);
});

it('creates a budget without a category', function () {
    $data = Budget::factory()->make(['category_id' => null])->toArray();

    $this->postJson('/api/budgets', $data)
        ->assertCreated();
});

it('updates a budget category', function () {
    $budget = Budget::factory()->create(['user_id' => $this->user->id]);
    $category = Category::factory()->create();

    $data = [
        'name' => $budget->name,
        'max_limit' => $budget->max_limit,
        'category_id' => $category->id,
    ];

    $this->putJson("/api/budgets/{$budget->id}", $data)
        ->assertOk();

    $this->assertDatabaseHas('budgets', [
        'id' => $budget->id,
        'category_id' => $category->id,
    ]);
});

it('creates a budget within a period', function () {
    $period = Period::factory()->create();
    $data = Budget::factory()->make(['period_id' => $period->id])->toArray();

    $response = $this->postJson('/api/budgets', $data)
        ->assertCreated()
        ->assertJsonPath('period_id', $period->id);

    $this->assertDatabaseHas('budgets', [
        'id' => $response->json('id'),
        'period_id' => $period->id,
    ]);
});

it('validates period_id must exist in periods table', function () {
    $data = Budget::factory()->make(['period_id' => 9999])->toArray();

    $this->postJson('/api/budgets', $data)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['period_id']);
});

it('updates a budget period', function () {
    $budget = Budget::factory()->create(['user_id' => $this->user->id]);
    $period = Period::factory()->create();

    $this->putJson("/api/budgets/{$budget->id}", [
        'max_limit' => $budget->max_limit,
        'period_id' => $period->id,
    ])->assertOk();

    $this->assertDatabaseHas('budgets', [
        'id' => $budget->id,
        'period_id' => $period->id,
    ]);
});

it('returns only the budgets of the given period', function () {
    $period = Period::factory()->create();
    Budget::factory()->count(2)->create(['period_id' => $period->id, 'user_id' => $this->user->id]);
    Budget::factory()->create(['period_id' => Period::factory(), 'user_id' => $this->user->id]);
    Budget::factory()->create(['period_id' => null, 'user_id' => $this->user->id]);

    $this->getJson("/api/budgets?period_id={$period->id}")
        ->assertOk()
        ->assertJsonCount(2)
        ->assertJsonPath('0.period_id', $period->id)
        ->assertJsonPath('1.period_id', $period->id);
});

it('validates period_id must exist when filtering budgets', function () {
    $this->getJson('/api/budgets?period_id=9999')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['period_id']);
});

it('requires authentication for budget endpoints', function () {
    auth()->forgetGuards();
    $budget = Budget::factory()->create();

    $this->getJson('/api/budgets')->assertUnauthorized();
    $this->postJson('/api/budgets', [])->assertUnauthorized();
    $this->putJson("/api/budgets/{$budget->id}", [])->assertUnauthorized();
    $this->deleteJson("/api/budgets/{$budget->id}")->assertUnauthorized();
});

it('does not list budgets from other users', function () {
    Budget::factory()->create(['user_id' => $this->user->id, 'name' => 'Mine']);
    Budget::factory()->create(['name' => 'Other']);

    $this->getJson('/api/budgets')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonFragment(['name' => 'Mine'])
        ->assertJsonMissing(['name' => 'Other']);
});

it('does not list other users budgets when filtering by period', function () {
    $period = Period::factory()->create();
    Budget::factory()->create(['user_id' => $this->user->id, 'period_id' => $period->id, 'name' => 'Mine']);
    Budget::factory()->create(['period_id' => $period->id, 'name' => 'Other']);

    $this->getJson("/api/budgets?period_id={$period->id}")
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonFragment(['name' => 'Mine'])
        ->assertJsonMissing(['name' => 'Other']);
});

it('forbids updating another user budget', function () {
    $budget = Budget::factory()->create();

    $this->putJson("/api/budgets/{$budget->id}", [
        'max_limit' => 1000,
        'expense_amount' => 0,
        'percentage_value' => 10,
    ])->assertForbidden();
});

it('forbids deleting another user budget', function () {
    $budget = Budget::factory()->create();

    $this->deleteJson("/api/budgets/{$budget->id}")->assertForbidden();
});
