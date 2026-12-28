<?php

use App\Models\Account;
use App\Models\Balance;
use App\Models\Budget;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Period;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user, 'api');
});

it('returns only today balances by default', function () {
    Balance::factory()->count(3)->create(['created_at' => Carbon::today()]);
    Balance::factory()->count(2)->create(['created_at' => Carbon::yesterday()]);

    $this->getJson('/api/balances')
        ->assertOk()
        ->assertJsonCount(3);
});

it('filters balances by period', function () {
    $period = Period::factory()->create(['start_date' => '2026-06-01', 'end_date' => '2026-06-30']);

    Balance::factory()->create(['created_at' => '2026-06-01']);
    Balance::factory()->create(['created_at' => '2026-06-15']);
    Balance::factory()->create(['created_at' => '2026-07-01']);

    $this->getJson("/api/balances?period_id={$period->id}")
        ->assertOk()
        ->assertJsonCount(2);
});

it('returns balances ordered by created_at desc by default, as unshifted UTC ISO-8601', function () {
    $period = Period::factory()->create(['start_date' => '2026-06-01', 'end_date' => '2026-06-30']);

    Balance::factory()->create(['created_at' => '2026-06-01']);
    Balance::factory()->create(['created_at' => '2026-06-02']);

    $response = $this->getJson("/api/balances?period_id={$period->id}")
        ->assertOk();

    $data = $response->json();

    expect($data[0]['created_at'])->toBe(Carbon::parse('2026-06-02')->toJSON());
    expect($data[1]['created_at'])->toBe(Carbon::parse('2026-06-01')->toJSON());
});

it('returns balances ordered by created_at asc', function () {
    $period = Period::factory()->create(['start_date' => '2026-06-01', 'end_date' => '2026-06-30']);

    Balance::factory()->create(['created_at' => '2026-06-01']);
    Balance::factory()->create(['created_at' => '2026-06-02']);

    $response = $this->getJson("/api/balances?period_id={$period->id}&order=asc")
        ->assertOk();

    $data = $response->json();

    expect($data[0]['created_at'])->toBe(Carbon::parse('2026-06-01')->toJSON());
    expect($data[1]['created_at'])->toBe(Carbon::parse('2026-06-02')->toJSON());
});

it('groups a Mexico-City-evening transaction under the next UTC calendar day', function () {
    // 2026-06-01 22:00 America/Mexico_City (UTC-6) is 2026-06-02 04:00 UTC.
    $localEvening = Carbon::parse('2026-06-01 22:00:00', 'America/Mexico_City');

    Balance::factory()->create(['created_at' => $localEvening->copy()->utc()]);
    $period = Period::factory()->create(['start_date' => '2026-06-02', 'end_date' => '2026-06-02']);

    $response = $this->getJson("/api/balances?period_id={$period->id}")
        ->assertOk()
        ->assertJsonCount(1);

    expect($response->json('0.created_at'))->toBe($localEvening->copy()->utc()->toJSON());
});

it('does not allow filtering by dates', function (string $query, array $fields) {
    $this->getJson("/api/balances?{$query}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors($fields);
})->with([
    'start and end date' => ['start_date=2026-06-01&end_date=2026-06-30', ['start_date', 'end_date']],
    'start date only' => ['start_date=2026-06-01', ['start_date']],
    'end date only' => ['end_date=2026-06-30', ['end_date']],
]);

it('validates order parameter', function () {
    $this->getJson('/api/balances?order=invalid')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['order']);
});

it('filters balances by range=week', function () {
    Balance::factory()->create(['created_at' => Carbon::today()]);
    Balance::factory()->create(['created_at' => Carbon::today()->subDays(6)]);
    Balance::factory()->create(['created_at' => Carbon::today()->subDays(7)]);

    $this->getJson('/api/balances?range=week')
        ->assertOk()
        ->assertJsonCount(2);
});

it('filters balances by range=month', function () {
    Balance::factory()->create(['created_at' => Carbon::today()]);
    Balance::factory()->create(['created_at' => Carbon::today()->subDays(29)]);
    Balance::factory()->create(['created_at' => Carbon::today()->subDays(30)]);

    $this->getJson('/api/balances?range=month')
        ->assertOk()
        ->assertJsonCount(2);
});

it('returns every balance when range=all', function () {
    Balance::factory()->create(['created_at' => Carbon::today()]);
    Balance::factory()->create(['created_at' => Carbon::today()->subYear()]);

    $this->getJson('/api/balances?range=all')
        ->assertOk()
        ->assertJsonCount(2);
});

it('filters balances by type=income', function () {
    Balance::factory()->create(['type' => 'income', 'created_at' => Carbon::today()]);
    Balance::factory()->create(['type' => 'expense', 'created_at' => Carbon::today()]);

    $response = $this->getJson('/api/balances?type=income')
        ->assertOk()
        ->assertJsonCount(1);

    expect($response->json('0.type'))->toBe('income');
});

it('filters balances by type=expense', function () {
    Balance::factory()->create(['type' => 'income', 'created_at' => Carbon::today()]);
    Balance::factory()->create(['type' => 'expense', 'created_at' => Carbon::today()]);

    $response = $this->getJson('/api/balances?type=expense')
        ->assertOk()
        ->assertJsonCount(1);

    expect($response->json('0.type'))->toBe('expense');
});

it('combines range and type filters', function () {
    Balance::factory()->create(['type' => 'income', 'created_at' => Carbon::today()]);
    Balance::factory()->create(['type' => 'expense', 'created_at' => Carbon::today()]);
    Balance::factory()->create(['type' => 'income', 'created_at' => Carbon::today()->subDays(10)]);

    $this->getJson('/api/balances?range=week&type=income')
        ->assertOk()
        ->assertJsonCount(1);
});

it('validates range parameter', function () {
    $this->getJson('/api/balances?range=invalid')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['range']);
});

it('validates type parameter', function () {
    $this->getJson('/api/balances?type=invalid')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['type']);
});

it('includes account relationship', function () {
    $balance = Balance::factory()->create(['created_at' => Carbon::today()]);

    $response = $this->getJson('/api/balances')
        ->assertOk();

    $data = $response->json();

    expect($data[0])->toHaveKey('account');
});

it('soft deletes a balance', function () {
    $balance = Balance::factory()->create();

    $this->deleteJson("/api/balances/{$balance->id}")->assertSuccessful();

    $this->assertSoftDeleted('balances', ['id' => $balance->id]);
    expect(Balance::query()->find($balance->id))->toBeNull()
        ->and(Balance::withTrashed()->find($balance->id))->not->toBeNull();
});

it('returns 404 when deleting a non-existent balance', function () {
    $this->deleteJson('/api/balances/999')->assertNotFound();
});

it('returns 404 when deleting an already soft deleted balance', function () {
    $balance = Balance::factory()->create();
    $balance->delete();

    $this->deleteJson("/api/balances/{$balance->id}")->assertNotFound();
});

it('excludes soft deleted balances from the list', function () {
    $kept = Balance::factory()->create(['created_at' => Carbon::today()]);
    Balance::factory()->create(['created_at' => Carbon::today()])->delete();

    $response = $this->getJson('/api/balances')
        ->assertOk()
        ->assertJsonCount(1);

    expect($response->json('0.id'))->toBe($kept->id);
});

it('excludes soft deleted balances from date and range filters', function (string $query) {
    Balance::factory()->create(['created_at' => Carbon::today()]);
    Balance::factory()->create(['created_at' => Carbon::today()])->delete();
    $period = Period::factory()->create(['start_date' => Carbon::today(), 'end_date' => Carbon::today()]);

    $this->getJson('/api/balances?'.str_replace('{period}', (string) $period->id, $query))
        ->assertOk()
        ->assertJsonCount(1);
})->with([
    'range=all' => 'range=all',
    'range=week' => 'range=week',
    'period' => 'period_id={period}',
]);

it('soft deletes the related expense when its balance is deleted', function () {
    $expenseId = $this->postJson('/api/expenses', [
        'amount' => 100,
        'description' => 'Groceries',
        'budget_id' => Budget::factory()->create()->id,
        'account_id' => Account::factory()->create()->id,
    ])->json('id');

    $balance = Expense::query()->findOrFail($expenseId)->balance;

    $this->deleteJson("/api/balances/{$balance->id}")->assertSuccessful();

    $this->assertSoftDeleted('balances', ['id' => $balance->id]);
    $this->assertSoftDeleted('expenses', ['id' => $expenseId]);
});

it('soft deletes the related income when its balance is deleted', function () {
    $incomeId = $this->postJson('/api/incomes', [
        'amount' => 100,
        'description' => 'Freelance',
        'account_id' => Account::factory()->create()->id,
    ])->json('id');

    $balance = Income::query()->findOrFail($incomeId)->balance;

    $this->deleteJson("/api/balances/{$balance->id}")->assertSuccessful();

    $this->assertSoftDeleted('balances', ['id' => $balance->id]);
    $this->assertSoftDeleted('incomes', ['id' => $incomeId]);
});

it('only soft deletes the income or expense that belongs to the deleted balance', function () {
    $account = Account::factory()->create();

    $deletedId = $this->postJson('/api/incomes', [
        'amount' => 100,
        'description' => 'Freelance',
        'account_id' => $account->id,
    ])->json('id');
    $keptId = $this->postJson('/api/incomes', [
        'amount' => 50,
        'description' => 'Salary',
        'account_id' => $account->id,
    ])->json('id');

    $balance = Income::query()->findOrFail($deletedId)->balance;

    $this->deleteJson("/api/balances/{$balance->id}")->assertSuccessful();

    $this->assertSoftDeleted('incomes', ['id' => $deletedId]);
    $this->assertNotSoftDeleted('incomes', ['id' => $keptId]);
    expect(Income::query()->findOrFail($keptId)->balance)->not->toBeNull();
});

it('requires authentication for balance endpoints', function () {
    auth()->forgetGuards();
    $balance = Balance::factory()->create();

    $this->getJson('/api/balances')->assertUnauthorized();
    $this->deleteJson("/api/balances/{$balance->id}")->assertUnauthorized();
});

it('returns only the balances of the given period, including its first and last moment', function () {
    $period = Period::factory()->create(['start_date' => '2026-06-01', 'end_date' => '2026-06-15']);

    $first = Balance::factory()->create(['created_at' => '2026-06-01 00:00:00']);
    $last = Balance::factory()->create(['created_at' => '2026-06-15 23:59:59']);
    Balance::factory()->create(['created_at' => '2026-05-31 23:59:59']);
    Balance::factory()->create(['created_at' => '2026-06-16 00:00:00']);

    $response = $this->getJson("/api/balances?period_id={$period->id}")
        ->assertOk()
        ->assertJsonCount(2);

    expect($response->json('*.id'))->toBe([$last->id, $first->id])
        ->and($response->json('0'))->toHaveKey('account');
});

it('combines the period filter with type and order', function () {
    $period = Period::factory()->create(['start_date' => '2026-06-01', 'end_date' => '2026-06-15']);

    $newer = Balance::factory()->create(['type' => 'income', 'created_at' => '2026-06-10']);
    $older = Balance::factory()->create(['type' => 'income', 'created_at' => '2026-06-02']);
    Balance::factory()->forPeriod($period)->create(['type' => 'expense']);

    $response = $this->getJson("/api/balances?period_id={$period->id}&type=income&order=asc")
        ->assertOk();

    expect($response->json('*.id'))->toBe([$older->id, $newer->id]);
});

it('gives the period precedence over the range filter', function () {
    $period = Period::factory()->create(['start_date' => '2026-06-01', 'end_date' => '2026-06-15']);

    Balance::factory()->count(2)->forPeriod($period)->create();
    Balance::factory()->create(['created_at' => Carbon::today()]);

    $this->getJson("/api/balances?period_id={$period->id}&range=today")
        ->assertOk()
        ->assertJsonCount(2);
});

it('groups the balances of the given period by day', function () {
    $period = Period::factory()->create(['start_date' => '2026-06-01', 'end_date' => '2026-06-15']);

    Balance::factory()->count(2)->create(['created_at' => '2026-06-02 12:00:00']);
    Balance::factory()->create(['created_at' => '2026-06-15 23:59:59']);
    Balance::factory()->create(['created_at' => '2026-06-16 00:00:00']);

    $response = $this->getJson("/api/balances?period_id={$period->id}&group_by=created_at")
        ->assertOk();

    expect(array_keys($response->json()))->toBe(['2026-06-15', '2026-06-02'])
        ->and($response->json('2026-06-02'))->toHaveCount(2);
});

it('excludes soft deleted balances from the period filter', function () {
    $period = Period::factory()->create();

    Balance::factory()->forPeriod($period)->create();
    Balance::factory()->forPeriod($period)->create()->delete();

    $this->getJson("/api/balances?period_id={$period->id}")
        ->assertOk()
        ->assertJsonCount(1);
});

it('validates the period_id parameter', function (string $periodId) {
    $this->getJson("/api/balances?period_id={$periodId}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['period_id']);
})->with([
    'unknown period' => '999',
    'not an integer' => 'abc',
]);

it('groups only today balances by default', function () {
    Balance::factory()->create(['created_at' => Carbon::today()]);
    Balance::factory()->create(['created_at' => Carbon::yesterday()]);

    $response = $this->getJson('/api/balances?group_by=created_at')
        ->assertOk();

    expect(array_keys($response->json()))->toBe([Carbon::today()->toDateString()]);
});

it('belongs to a period', function () {
    $period = Period::factory()->create();

    $balance = Balance::factory()->forPeriod($period)->create();

    expect($balance->fresh()->period->is($period))->toBeTrue()
        ->and($period->balances()->sole()->is($balance))->toBeTrue();
});

it('keeps the balance when its period is deleted', function () {
    $period = Period::factory()->create();
    $balance = Balance::factory()->forPeriod($period)->create();

    $period->delete();

    expect($balance->fresh()->period_id)->toBeNull();
});

it('ignores an empty period_id', function () {
    Balance::factory()->create(['created_at' => Carbon::today()]);
    Balance::factory()->create(['created_at' => Carbon::yesterday()]);

    $this->getJson('/api/balances?period_id=')
        ->assertOk()
        ->assertJsonCount(1);
});
