<?php

use App\Filament\Widgets\ExpensesByBudgetChart;
use App\Filament\Widgets\LastMovementsTable;
use App\Filament\Widgets\PeriodExpensesOverview;
use App\Models\Account;
use App\Models\Balance;
use App\Models\Budget;
use App\Models\Expense;
use App\Models\Period;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user, 'web');
    $this->period = Period::factory()->active()->create();
});

test('dashboard redirects guests to the login page', function () {
    auth()->forgetGuards();

    $this->get('/dashboard')->assertRedirect('/dashboard/login');
});

test('dashboard renders for authenticated users', function () {
    $this->get('/dashboard')->assertOk();
});

test('stats show period spent, available and today expenses for the user only', function () {
    Budget::factory()->create([
        'user_id' => $this->user->id,
        'period_id' => $this->period->id,
        'max_limit' => 1000,
        'expense_amount' => 250,
    ]);
    Budget::factory()->create([
        'user_id' => User::factory()->create()->id,
        'period_id' => $this->period->id,
        'max_limit' => 9999,
        'expense_amount' => 9000,
    ]);
    $account = Account::factory()->create(['user_id' => $this->user->id]);
    Expense::factory()->create(['amount' => 40, 'account_id' => $account->id]);

    Livewire::test(PeriodExpensesOverview::class)
        ->assertSee('$250.00')
        ->assertSee('$750.00')
        ->assertSee('of $1,000.00 budgeted')
        ->assertSee('$40.00')
        ->assertDontSee('9,999');
});

test('chart lists spent and available per budget of the user in the active period', function () {
    Budget::factory()->create([
        'user_id' => $this->user->id,
        'period_id' => $this->period->id,
        'name' => 'Groceries',
        'max_limit' => 500,
        'expense_amount' => 120,
    ]);
    Budget::factory()->create([
        'user_id' => $this->user->id,
        'period_id' => Period::factory()->create()->id,
        'name' => 'Old period budget',
    ]);

    $data = (fn (): array => $this->getData())->call(Livewire::test(ExpensesByBudgetChart::class)->instance());

    expect($data['labels'])->toBe(['Groceries'])
        ->and($data['datasets'][0]['data'])->toBe([120.0])
        ->and($data['datasets'][1]['data'])->toBe([380.0]);
});

test('last movements table shows only the 15 latest balances of the user', function () {
    $account = Account::factory()->create(['user_id' => $this->user->id]);
    $otherAccount = Account::factory()->create(['user_id' => User::factory()->create()->id]);

    $balances = Balance::factory()->count(17)->sequence(fn ($sequence) => [
        'account_id' => $account->id,
        'created_at' => now()->subMinutes($sequence->index),
    ])->create();
    $foreign = Balance::factory()->create(['account_id' => $otherAccount->id]);

    Livewire::test(LastMovementsTable::class)
        ->assertCanSeeTableRecords($balances->take(15))
        ->assertCanNotSeeTableRecords($balances->slice(15)->push($foreign));
});
