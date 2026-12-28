<?php

use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\ExpensesByBudgetChart;
use App\Filament\Widgets\LastMovementsTable;
use App\Filament\Widgets\PeriodExpensesByCategoryChart;
use App\Filament\Widgets\PeriodExpensesOverview;
use App\Models\Account;
use App\Models\Balance;
use App\Models\Budget;
use App\Models\Category;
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

function budgetWithExpense(array $attributes, float $spent): Budget
{
    $budget = Budget::factory()->create([...$attributes, 'expense_amount' => $spent]);

    Expense::factory()->create([
        'amount' => $spent,
        'budget_id' => $budget->id,
        'account_id' => Account::factory()->create(['user_id' => $budget->user_id])->id,
        'created_at' => $budget->period->start_date->addDay(),
    ]);

    return $budget;
}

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
    budgetWithExpense([
        'user_id' => $this->user->id,
        'period_id' => $this->period->id,
        'name' => 'Groceries',
        'max_limit' => 500,
    ], 120);
    Budget::factory()->create([
        'user_id' => $this->user->id,
        'period_id' => Period::factory()->create(['start_date' => '2020-01-01', 'end_date' => '2020-01-31'])->id,
        'name' => 'Old period budget',
    ]);

    $data = (fn (): array => $this->getData())->call(Livewire::test(ExpensesByBudgetChart::class, ['pageFilters' => ['period' => $this->period->id]])->instance());

    expect($data['labels'])->toBe(['Groceries'])
        ->and($data['datasets'][0]['data'])->toBe([120.0])
        ->and($data['datasets'][1]['data'])->toBe([380.0]);
});

test('donut chart groups the user active period spending by category', function () {
    $food = Category::factory()->create(['name' => 'Food', 'color' => '#ff0000', 'user_id' => $this->user->id]);
    $home = Category::factory()->create(['name' => 'Home', 'color' => '#0000ff', 'user_id' => $this->user->id]);
    $attributes = ['user_id' => $this->user->id, 'period_id' => $this->period->id];

    budgetWithExpense([...$attributes, 'category_id' => $food->id], 100);
    budgetWithExpense([...$attributes, 'category_id' => $food->id], 50);
    budgetWithExpense([...$attributes, 'category_id' => $home->id], 400);
    Budget::factory()->create([...$attributes, 'expense_amount' => 0]);
    budgetWithExpense([...$attributes, 'period_id' => Period::factory()->create(['start_date' => '2020-01-01', 'end_date' => '2020-01-31'])->id], 900);
    budgetWithExpense([...$attributes, 'user_id' => User::factory()->create()->id], 900);

    $data = (fn (): array => $this->getData())->call(Livewire::test(PeriodExpensesByCategoryChart::class, ['pageFilters' => ['period' => $this->period->id]])->instance());

    expect($data['labels'])->toBe(['Home', 'Food'])
        ->and($data['datasets'][0]['data'])->toBe([400.0, 150.0])
        ->and($data['datasets'][0]['backgroundColor'])->toBe(['#0000ff', '#ff0000']);
});

test('donut chart shows an empty state when the period has no spending', function () {
    Livewire::test(PeriodExpensesByCategoryChart::class, ['pageFilters' => ['period' => $this->period->id]])
        ->assertSee('No expenses in this period');
});

test('period selector defaults to today and lists every period', function () {
    Livewire::test(Dashboard::class)
        ->assertSet('filters.period', Dashboard::TODAY)
        ->assertSee('Today')
        ->assertSee($this->period->start_date->format(config('app.date_format')));
});

test('charts show only today expenses when today is selected', function () {
    $category = Category::factory()->create(['name' => 'Food', 'user_id' => $this->user->id]);
    $budget = Budget::factory()->create([
        'user_id' => $this->user->id,
        'period_id' => $this->period->id,
        'category_id' => $category->id,
        'name' => 'Groceries',
        'max_limit' => 500,
        'expense_amount' => 120,
    ]);
    $account = Account::factory()->create(['user_id' => $this->user->id]);
    $attributes = ['account_id' => $account->id, 'budget_id' => $budget->id];
    Expense::factory()->create([...$attributes, 'amount' => 40]);
    Expense::factory()->create([...$attributes, 'amount' => 80, 'created_at' => now()->subDay()]);

    foreach ([[], ['period' => Dashboard::TODAY]] as $filters) {
        $bar = (fn (): array => $this->getData())
            ->call(Livewire::test(ExpensesByBudgetChart::class, ['pageFilters' => $filters])->instance());
        $donut = (fn (): array => $this->getData())
            ->call(Livewire::test(PeriodExpensesByCategoryChart::class, ['pageFilters' => $filters])->instance());

        expect($bar['datasets'][0]['data'])->toBe([40.0])
            ->and($bar['datasets'][1]['data'])->toBe([380.0])
            ->and($donut['labels'])->toBe(['Food'])
            ->and($donut['datasets'][0]['data'])->toBe([40.0]);
    }
});

test('charts only count expenses dated within the selected period', function () {
    $period = Period::factory()->create(['start_date' => '2020-03-01', 'end_date' => '2020-03-31']);
    $budget = Budget::factory()->create([
        'user_id' => $this->user->id,
        'period_id' => $period->id,
        'name' => 'Old rent',
        'max_limit' => 1000,
        'expense_amount' => 30,
    ]);
    $account = Account::factory()->create(['user_id' => $this->user->id]);

    foreach ([
        '2020-02-29 23:59:59' => 1,
        '2020-03-01 00:00:00' => 10,
        '2020-03-31 23:59:59' => 20,
        '2020-04-01 00:00:00' => 2,
    ] as $createdAt => $amount) {
        Expense::factory()->create([
            'amount' => $amount,
            'budget_id' => $budget->id,
            'account_id' => $account->id,
            'created_at' => $createdAt,
        ]);
    }

    $data = (fn (): array => $this->getData())
        ->call(Livewire::test(ExpensesByBudgetChart::class, ['pageFilters' => ['period' => $period->id]])->instance());

    expect($data['labels'])->toBe(['Old rent'])
        ->and($data['datasets'][0]['data'])->toBe([30.0])
        ->and($data['datasets'][1]['data'])->toBe([970.0]);
});

test('charts are empty for a period that does not exist', function () {
    budgetWithExpense(['user_id' => $this->user->id, 'period_id' => $this->period->id], 100);

    $data = (fn (): array => $this->getData())
        ->call(Livewire::test(ExpensesByBudgetChart::class, ['pageFilters' => ['period' => 999999]])->instance());

    expect($data['labels'])->toBe([]);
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
