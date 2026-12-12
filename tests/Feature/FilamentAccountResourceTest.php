<?php

use App\Filament\Resources\Accounts\Pages\CreateAccount;
use App\Filament\Resources\Accounts\Pages\EditAccount;
use App\Filament\Resources\Accounts\Pages\ListAccounts;
use App\Models\Account;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user, 'web');
});

test('guests are redirected to login', function () {
    auth()->forgetGuards();

    $this->get('/dashboard/accounts')->assertRedirect('/dashboard/login');
});

test('list shows only the accounts of the user', function () {
    $mine = Account::factory()->count(2)->create(['user_id' => $this->user->id]);
    $foreign = Account::factory()->create();

    Livewire::test(ListAccounts::class)
        ->assertCanSeeTableRecords($mine)
        ->assertCanNotSeeTableRecords([$foreign]);
});

test('create stores the account for the authenticated user', function () {
    Livewire::test(CreateAccount::class)
        ->fillForm(['name' => 'Wallet', 'type' => 'cash', 'amount' => 250, 'hidden' => true])
        ->call('create')
        ->assertHasNoFormErrors();

    $account = Account::query()->firstOrFail();

    expect($account->user_id)->toBe($this->user->id)
        ->and($account->name)->toBe('Wallet')
        ->and((float) $account->amount)->toBe(250.0)
        ->and($account->hidden)->toBeTrue();
});

test('create validates required fields and type', function () {
    Livewire::test(CreateAccount::class)
        ->fillForm(['name' => null, 'type' => 'invalid', 'amount' => null])
        ->call('create')
        ->assertHasFormErrors(['name', 'type', 'amount']);
});

test('edit updates the account', function () {
    $account = Account::factory()->create(['user_id' => $this->user->id]);

    Livewire::test(EditAccount::class, ['record' => $account->getKey()])
        ->fillForm(['name' => 'Savings', 'type' => 'bank', 'amount' => 900])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($account->fresh())
        ->name->toBe('Savings')
        ->type->toBe('bank');
});

test('delete soft-deletes and restore brings the account back', function () {
    $account = Account::factory()->create(['user_id' => $this->user->id]);

    Livewire::test(EditAccount::class, ['record' => $account->getKey()])
        ->callAction(DeleteAction::class);

    expect($account->fresh()->trashed())->toBeTrue();

    Livewire::test(EditAccount::class, ['record' => $account->getKey()])
        ->callAction(RestoreAction::class);

    expect($account->fresh()->trashed())->toBeFalse();
});

test('user cannot edit accounts of other users', function () {
    $foreign = Account::factory()->create();

    Livewire::test(EditAccount::class, ['record' => $foreign->getKey()])->assertNotFound();
});
