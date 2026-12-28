<?php

use App\Models\Account;
use App\Models\Balance;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Period;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-03-12 10:00:00');
});

test('localDev seeder fills the app with dummy data for the example user', function () {
    $this->artisan('db:seed', ['--class' => 'localDev'])->assertSuccessful();

    $user = User::query()->where('email', 'admin@example.com')->sole();

    expect(Account::query()->where('user_id', $user->id)->count())->toBe(5)
        ->and(Category::query()->whereNull('user_id')->count())->toBe(0)
        ->and(Budget::query()->where('user_id', $user->id)->count())->toBe(24)
        ->and(Expense::query()->count())->toBe(96)
        ->and(Income::query()->whereNotNull('category_id')->count())->toBe(6)
        ->and(Balance::query()->count())->toBe(102);

    Budget::all()->each(function (Budget $budget) {
        $expenses = Expense::query()->where('budget_id', $budget->id);

        expect((float) $budget->expense_amount)
            ->toEqualWithDelta((float) $expenses->sum('amount'), 0.05)
            ->toBeLessThanOrEqual((float) $budget->max_limit)
            ->and($expenses->whereBetween('created_at', [
                $budget->period->start_date->startOfDay(),
                $budget->period->end_date->endOfDay(),
            ])->count())->toBe(4);
    });
});

test('localDev seeder creates half month periods up to the current one', function (string $today, array $expected, string $active) {
    $this->travelTo($today);

    $this->artisan('db:seed', ['--class' => 'localDev'])->assertSuccessful();

    $ranges = Period::query()
        ->orderBy('start_date')
        ->get()
        ->map(fn (Period $period): string => $period->start_date->toDateString().' '.$period->end_date->toDateString());

    expect($ranges->all())->toBe($expected)
        ->and(Period::query()->where('is_active', true)->sole()->start_date->toDateString())->toBe($active);
})->with([
    'first half' => [
        '2026-03-15 23:00:00',
        ['2026-02-01 2026-02-15', '2026-02-16 2026-02-28', '2026-03-01 2026-03-15'],
        '2026-03-01',
    ],
    'second half' => [
        '2026-03-16 00:30:00',
        ['2026-02-01 2026-02-15', '2026-02-16 2026-02-28', '2026-03-01 2026-03-15', '2026-03-16 2026-03-31'],
        '2026-03-16',
    ],
]);

test('localDev seeder can be run twice without duplicating data', function () {
    $this->artisan('db:seed', ['--class' => 'localDev'])->assertSuccessful();
    $this->artisan('db:seed', ['--class' => 'localDev'])->assertSuccessful();

    expect(User::query()->count())->toBe(1)
        ->and(Expense::query()->count())->toBe(96);
});

test('localDev seeder balances can be retrieved by period', function () {
    $this->artisan('db:seed', ['--class' => 'localDev'])->assertSuccessful();

    $this->actingAs(User::query()->where('email', 'admin@example.com')->sole(), 'api');

    Period::all()->each(fn (Period $period) => $this->getJson("/api/balances?period_id={$period->id}")
        ->assertOk()
        ->assertJsonCount(34));
});
