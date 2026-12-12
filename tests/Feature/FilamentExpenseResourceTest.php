<?php

use App\Filament\Resources\Expenses\Pages\CreateExpense;
use App\Filament\Resources\Expenses\Pages\EditExpense;
use App\Filament\Resources\Expenses\Pages\ListExpenses;
use App\Models\Account;
use App\Models\Balance;
use App\Models\Budget;
use App\Models\Expense;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user, 'web');
    $this->account = Account::factory()->create(['user_id' => $this->user->id, 'amount' => 1000]);
    $this->budget = Budget::factory()->create([
        'user_id' => $this->user->id,
        'max_limit' => 500,
        'expense_amount' => 0,
    ]);
});

test('guests are redirected to login', function () {
    auth()->forgetGuards();

    $this->get('/dashboard/expenses')->assertRedirect('/dashboard/login');
});

test('list shows only the expenses of the user', function () {
    $mine = Expense::factory()->count(2)->create(['account_id' => $this->account->id, 'budget_id' => $this->budget->id]);
    $foreign = Expense::factory()->create();

    Livewire::test(ListExpenses::class)
        ->assertCanSeeTableRecords($mine)
        ->assertCanNotSeeTableRecords([$foreign]);
});

test('create stores the expense and updates budget, account and balance', function () {
    Livewire::test(CreateExpense::class)
        ->fillForm([
            'amount' => 40,
            'description' => 'Lunch',
            'account_id' => $this->account->id,
            'budget_id' => $this->budget->id,
            'created_at' => now()->format('Y-m-d H:i:s'),
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $expense = Expense::query()->firstOrFail();

    expect((float) $this->budget->fresh()->expense_amount)->toBe(40.0)
        ->and((float) $this->account->fresh()->amount)->toBe(960.0)
        ->and($expense->balance)->not->toBeNull();
});

test('create rejects accounts and budgets of other users', function () {
    $otherAccount = Account::factory()->create(['user_id' => User::factory()->create()->id]);
    $otherBudget = Budget::factory()->create(['user_id' => User::factory()->create()->id]);

    Livewire::test(CreateExpense::class)
        ->fillForm([
            'amount' => 40,
            'description' => 'Lunch',
            'account_id' => $otherAccount->id,
            'budget_id' => $otherBudget->id,
        ])
        ->call('create')
        ->assertHasFormErrors(['account_id', 'budget_id']);

    expect(Expense::query()->count())->toBe(0);
});

test('edit updates the expense and rebalances budget and account', function () {
    Livewire::test(CreateExpense::class)
        ->fillForm([
            'amount' => 40,
            'description' => 'Lunch',
            'account_id' => $this->account->id,
            'budget_id' => $this->budget->id,
            'created_at' => now()->format('Y-m-d H:i:s'),
        ])
        ->call('create');

    $expense = Expense::query()->firstOrFail();

    Livewire::test(EditExpense::class, ['record' => $expense->getKey()])
        ->fillForm(['amount' => 100])
        ->call('save')
        ->assertHasNoFormErrors();

    expect((float) $this->budget->fresh()->expense_amount)->toBe(100.0)
        ->and((float) $this->account->fresh()->amount)->toBe(900.0)
        ->and((float) $expense->fresh()->balance->amount)->toBe(100.0);
});

test('delete restores budget and account and removes the balance', function () {
    Livewire::test(CreateExpense::class)
        ->fillForm([
            'amount' => 40,
            'description' => 'Lunch',
            'account_id' => $this->account->id,
            'budget_id' => $this->budget->id,
            'created_at' => now()->format('Y-m-d H:i:s'),
        ])
        ->call('create');

    $expense = Expense::query()->firstOrFail();

    Livewire::test(EditExpense::class, ['record' => $expense->getKey()])
        ->callAction(DeleteAction::class);

    expect(Expense::query()->count())->toBe(0)
        ->and(Balance::query()->count())->toBe(0)
        ->and((float) $this->budget->fresh()->expense_amount)->toBe(0.0)
        ->and((float) $this->account->fresh()->amount)->toBe(1000.0);
});

test('user cannot edit expenses of other users', function () {
    $foreign = Expense::factory()->create();

    Livewire::test(EditExpense::class, ['record' => $foreign->getKey()])->assertNotFound();
});
