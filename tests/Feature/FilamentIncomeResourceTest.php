<?php

use App\Filament\Resources\Incomes\Pages\CreateIncome;
use App\Filament\Resources\Incomes\Pages\EditIncome;
use App\Filament\Resources\Incomes\Pages\ListIncomes;
use App\Models\Account;
use App\Models\Balance;
use App\Models\Income;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user, 'web');
    $this->account = Account::factory()->create(['user_id' => $this->user->id, 'amount' => 1000]);
});

function createIncomeThroughForm(Account $account, float $amount = 40): Income
{
    Livewire::test(CreateIncome::class)
        ->fillForm([
            'amount' => $amount,
            'description' => 'Salary',
            'account_id' => $account->id,
            'created_at' => now()->format('Y-m-d H:i:s'),
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    return Income::query()->firstOrFail();
}

test('guests are redirected to login', function () {
    auth()->forgetGuards();

    $this->get('/dashboard/incomes')->assertRedirect('/dashboard/login');
});

test('list shows only the incomes of the user', function () {
    $mine = Income::factory()->count(2)->create(['account_id' => $this->account->id]);
    $foreign = Income::factory()->create();

    Livewire::test(ListIncomes::class)
        ->assertCanSeeTableRecords($mine)
        ->assertCanNotSeeTableRecords([$foreign]);
});

test('create stores the income and updates account and balance', function () {
    $income = createIncomeThroughForm($this->account);

    expect((float) $this->account->fresh()->amount)->toBe(1040.0)
        ->and($income->balance)->not->toBeNull();
});

test('create rejects accounts of other users', function () {
    $otherAccount = Account::factory()->create(['user_id' => User::factory()->create()->id]);

    Livewire::test(CreateIncome::class)
        ->fillForm(['amount' => 40, 'description' => 'Salary', 'account_id' => $otherAccount->id])
        ->call('create')
        ->assertHasFormErrors(['account_id']);

    expect(Income::query()->count())->toBe(0);
});

test('edit updates the income and rebalances the account', function () {
    $income = createIncomeThroughForm($this->account);

    Livewire::test(EditIncome::class, ['record' => $income->getKey()])
        ->fillForm(['amount' => 100])
        ->call('save')
        ->assertHasNoFormErrors();

    expect((float) $this->account->fresh()->amount)->toBe(1100.0)
        ->and((float) $income->fresh()->balance->amount)->toBe(100.0);
});

test('delete reverts the account and removes the balance', function () {
    $income = createIncomeThroughForm($this->account);

    Livewire::test(EditIncome::class, ['record' => $income->getKey()])
        ->callAction(DeleteAction::class);

    expect(Income::query()->count())->toBe(0)
        ->and(Balance::query()->count())->toBe(0)
        ->and((float) $this->account->fresh()->amount)->toBe(1000.0);
});

test('user cannot edit incomes of other users', function () {
    $foreign = Income::factory()->create();

    Livewire::test(EditIncome::class, ['record' => $foreign->getKey()])->assertNotFound();
});
