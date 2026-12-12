<?php

use App\Enums\BalanceTypeEnum;
use App\Filament\Resources\Budgets\Pages\CreateBudget;
use App\Filament\Resources\Budgets\Pages\EditBudget;
use App\Filament\Resources\Budgets\Pages\ListBudgets;
use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Expense;
use App\Models\Period;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user, 'web');
    $this->period = Period::factory()->active()->create();
});

test('guests are redirected to login', function () {
    auth()->forgetGuards();

    $this->get('/dashboard/budgets')->assertRedirect('/dashboard/login');
});

test('list shows only the budgets of the user', function () {
    $mine = Budget::factory()->count(2)->create(['user_id' => $this->user->id, 'period_id' => $this->period->id]);
    $foreign = Budget::factory()->create();

    Livewire::test(ListBudgets::class)
        ->assertCanSeeTableRecords($mine)
        ->assertCanNotSeeTableRecords([$foreign]);
});

test('create stores the budget for the user and derives the percentage', function () {
    Account::factory()->create(['user_id' => $this->user->id, 'amount' => 1000, 'hidden' => false]);
    $category = Category::factory()->create(['user_id' => $this->user->id, 'type' => BalanceTypeEnum::EXPENSE]);

    Livewire::test(CreateBudget::class)
        ->fillForm([
            'name' => 'Groceries',
            'max_limit' => 250,
            'category_id' => $category->id,
            'period_id' => $this->period->id,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $budget = Budget::query()->firstOrFail();

    expect($budget->user_id)->toBe($this->user->id)
        ->and((float) $budget->max_limit)->toBe(250.0)
        ->and($budget->percentage_value)->toBe(25)
        ->and((float) $budget->expense_amount)->toBe(0.0);
});

test('create validates required fields and rejects categories of other users', function () {
    $foreignCategory = Category::factory()->create(['user_id' => User::factory()->create()->id, 'type' => BalanceTypeEnum::EXPENSE]);

    Livewire::test(CreateBudget::class)
        ->fillForm(['name' => null, 'max_limit' => null])
        ->call('create')
        ->assertHasFormErrors(['name', 'max_limit']);

    Livewire::test(CreateBudget::class)
        ->fillForm(['name' => 'Food', 'max_limit' => 100, 'category_id' => $foreignCategory->id])
        ->call('create')
        ->assertHasFormErrors(['category_id']);
});

test('edit updates the budget limit and percentage', function () {
    Account::factory()->create(['user_id' => $this->user->id, 'amount' => 1000, 'hidden' => false]);
    $budget = Budget::factory()->create(['user_id' => $this->user->id, 'period_id' => $this->period->id]);

    Livewire::test(EditBudget::class, ['record' => $budget->getKey()])
        ->fillForm(['name' => 'Rent', 'max_limit' => 500])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($budget->fresh())
        ->name->toBe('Rent')
        ->percentage_value->toBe(50);
});

test('delete removes a budget without expenses', function () {
    $budget = Budget::factory()->create(['user_id' => $this->user->id, 'period_id' => $this->period->id]);

    Livewire::test(EditBudget::class, ['record' => $budget->getKey()])
        ->callAction(DeleteAction::class);

    expect(Budget::query()->count())->toBe(0);
});

test('delete is blocked when the budget has expenses', function () {
    $budget = Budget::factory()->create(['user_id' => $this->user->id, 'period_id' => $this->period->id]);
    Expense::factory()->create(['budget_id' => $budget->id]);

    Livewire::test(EditBudget::class, ['record' => $budget->getKey()])
        ->callAction(DeleteAction::class);

    expect(Budget::query()->count())->toBe(1);
});

test('user cannot edit budgets of other users', function () {
    $foreign = Budget::factory()->create();

    Livewire::test(EditBudget::class, ['record' => $foreign->getKey()])->assertNotFound();
});
