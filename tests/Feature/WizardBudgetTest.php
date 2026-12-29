<?php

use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Income;
use App\Models\Period;
use App\Models\RecurrentBudget;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user, 'api');

    $this->period = Period::factory()->create();
    $this->account = Account::factory()->create(['user_id' => $this->user->id, 'amount' => 5000]);
    $this->category = Category::factory()->create(['user_id' => $this->user->id, 'type' => 'income']);
    $this->rent = RecurrentBudget::factory()->create(['name' => 'Rent']);
    $this->food = RecurrentBudget::factory()->create(['name' => 'Food']);

    $this->payload = [
        'period_id' => $this->period->id,
        'income' => [
            'amount' => 25000,
            'account_id' => $this->account->id,
            'category_id' => $this->category->id,
            'description' => 'Ingreso del plan',
            'created_at' => '2026-12-28T18:30:00.000Z',
        ],
        'budgets' => [
            ['recurrent_budget_id' => $this->rent->id, 'max_limit' => 7500],
            ['recurrent_budget_id' => $this->food->id, 'max_limit' => 4500],
        ],
    ];
});

it('saves the income and links its balance to the period', function () {
    $this->postJson('/api/wizard-budget', $this->payload)
        ->assertCreated()
        ->assertJsonPath('income.description', 'Ingreso del plan')
        ->assertJsonPath('income.balance.period_id', $this->period->id);

    $this->assertDatabaseHas('incomes', [
        'account_id' => $this->account->id,
        'category_id' => $this->category->id,
        'created_at' => '2026-12-28 18:30:00',
    ]);

    expect($this->account->refresh()->amount)->toBe('30000.00');
});

it('creates the budgets of the period with percentages that include the new income', function () {
    $this->postJson('/api/wizard-budget', $this->payload)
        ->assertCreated()
        ->assertJsonCount(2, 'budgets')
        ->assertJsonPath('budgets.0.name', 'Rent')
        ->assertJsonPath('budgets.1.name', 'Food');

    $this->assertDatabaseHas('budgets', [
        'name' => 'Rent',
        'max_limit' => 7500,
        'expense_amount' => 0,
        'percentage_value' => 25,
        'period_id' => $this->period->id,
        'user_id' => $this->user->id,
        'category_id' => null,
    ]);
    $this->assertDatabaseHas('budgets', ['name' => 'Food', 'percentage_value' => 15]);
});

it('updates the limit of a budget that already exists in the period', function () {
    $budget = Budget::factory()->create([
        'name' => 'Rent',
        'max_limit' => 100,
        'expense_amount' => 80,
        'period_id' => $this->period->id,
        'user_id' => $this->user->id,
    ]);

    $this->postJson('/api/wizard-budget', $this->payload)
        ->assertCreated()
        ->assertJsonPath('budgets.0.id', $budget->id);

    expect($budget->refresh())
        ->max_limit->toBe('7500.00')
        ->expense_amount->toBe('80.00')
        ->percentage_value->toBe(25)
        ->category_id->not->toBeNull();

    $this->assertDatabaseCount('budgets', 2);
});

it('leaves budgets of other users and periods untouched', function () {
    $otherUserBudget = Budget::factory()->create(['name' => 'Rent', 'max_limit' => 100, 'period_id' => $this->period->id]);
    $otherPeriodBudget = Budget::factory()->create([
        'name' => 'Rent',
        'max_limit' => 100,
        'period_id' => Period::factory(),
        'user_id' => $this->user->id,
    ]);

    $this->postJson('/api/wizard-budget', $this->payload)->assertCreated();

    expect($otherUserBudget->refresh()->max_limit)->toBe('100.00')
        ->and($otherPeriodBudget->refresh()->max_limit)->toBe('100.00');
    $this->assertDatabaseCount('budgets', 4);
});

it('validates required fields', function () {
    $this->postJson('/api/wizard-budget', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['period_id', 'income', 'budgets']);
});

it('rejects a repeated recurrent budget', function () {
    $this->payload['budgets'][1]['recurrent_budget_id'] = $this->rent->id;

    $this->postJson('/api/wizard-budget', $this->payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['budgets.0.recurrent_budget_id', 'budgets.1.recurrent_budget_id']);

    $this->assertDatabaseCount('incomes', 0);
    $this->assertDatabaseCount('budgets', 0);
});

it('rejects a deleted recurrent budget', function () {
    $this->food->delete();

    $this->postJson('/api/wizard-budget', $this->payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['budgets.1.recurrent_budget_id']);
});

it('rejects an account and category of another user', function () {
    $this->payload['income']['account_id'] = Account::factory()->create()->id;
    $this->payload['income']['category_id'] = Category::factory()->create(['type' => 'income'])->id;

    $this->postJson('/api/wizard-budget', $this->payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['income.account_id', 'income.category_id']);
});

it('saves nothing when a budget fails to be saved', function () {
    Budget::creating(function (Budget $budget) {
        throw_if($budget->name === 'Food', RuntimeException::class);
    });

    $this->postJson('/api/wizard-budget', $this->payload)->assertServerError();

    $this->assertDatabaseCount('incomes', 0);
    $this->assertDatabaseCount('balances', 0);
    $this->assertDatabaseCount('budgets', 0);
    expect($this->account->refresh()->amount)->toBe('5000.00')
        ->and(Income::query()->count())->toBe(0);
});

it('requires authentication', function () {
    auth()->forgetGuards();

    $this->postJson('/api/wizard-budget', $this->payload)->assertUnauthorized();
});
