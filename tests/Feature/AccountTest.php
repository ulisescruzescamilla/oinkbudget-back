<?php

use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user, 'api');
});

it('creates an account', function () {
    $data = Account::factory()->make(['user_id' => $this->user->id])->toArray();

    $this->postJson('/api/accounts', $data)
        ->assertCreated()
        ->assertJsonFragment(['name' => $data['name']]);

    $this->assertDatabaseHas('accounts', ['name' => $data['name']]);
});

it('assigns the authenticated user to a new account', function () {
    $response = $this->postJson('/api/accounts', Account::factory()->make(['user_id' => $this->user->id])->toArray())
        ->assertCreated();

    expect($response->json('user_id'))->toBe($this->user->id);

    $this->assertDatabaseHas('accounts', [
        'id' => $response->json('id'),
        'user_id' => $this->user->id,
    ]);
});

it('ignores a user_id supplied by the client', function () {
    $otherUser = User::factory()->create();
    $data = Account::factory()->make(['user_id' => $otherUser->id])->toArray();

    $response = $this->postJson('/api/accounts', $data)->assertCreated();

    expect($response->json('user_id'))->toBe($this->user->id);
});

it('creates an account of each type', function (string $type) {
    $data = Account::factory()->make(['type' => $type, 'user_id' => $this->user->id])->toArray();

    $this->postJson('/api/accounts', $data)
        ->assertCreated()
        ->assertJsonFragment(['type' => $type]);

    $this->assertDatabaseHas('accounts', ['name' => $data['name'], 'type' => $type]);
})->with(['cash', 'debit_card', 'credit_card', 'investment', 'bank']);

it('updates an account to each type', function (string $type) {
    $account = Account::factory()->create(['type' => 'cash', 'user_id' => $this->user->id]);

    $this->putJson("/api/accounts/{$account->id}", [
        'name' => $account->name,
        'type' => $type,
        'amount' => $account->amount,
        'hidden' => $account->hidden,
    ])->assertSuccessful()->assertJsonFragment(['type' => $type]);

    $this->assertDatabaseHas('accounts', ['id' => $account->id, 'type' => $type]);
})->with(['investment', 'bank']);

it('rejects an account with an unknown type', function () {
    $data = Account::factory()->make(['type' => 'crypto', 'user_id' => $this->user->id])->toArray();

    $this->postJson('/api/accounts', $data)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['type']);
});

it('returns only the accounts of the authenticated user', function () {
    $otherUser = User::factory()->create();
    Account::factory()->create(['user_id' => $this->user->id, 'name' => 'Mine']);
    Account::factory()->create(['user_id' => $otherUser->id, 'name' => 'Other']);

    $this->getJson('/api/accounts')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonFragment(['name' => 'Mine'])
        ->assertJsonMissing(['name' => 'Other']);
});

it('soft deletes an account', function () {
    $account = Account::factory()->create(['user_id' => $this->user->id]);

    $this->deleteJson("/api/accounts/{$account->id}")->assertNoContent();

    $this->assertSoftDeleted('accounts', ['id' => $account->id]);
});

it('excludes soft deleted accounts from normal queries', function () {
    $account = Account::factory()->create(['user_id' => $this->user->id]);
    $account->delete();

    expect(Account::query()->find($account->id))->toBeNull();
});

it('restores a soft deleted account', function () {
    $account = Account::factory()->create(['user_id' => $this->user->id]);
    $account->delete();

    $this->postJson("/api/accounts/{$account->id}/restore")->assertSuccessful();

    $this->assertNotSoftDeleted('accounts', ['id' => $account->id]);
});

it('returns the restored account in the response', function () {
    $account = Account::factory()->create(['user_id' => $this->user->id]);
    $account->delete();

    $this->postJson("/api/accounts/{$account->id}/restore")
        ->assertSuccessful()
        ->assertJsonFragment(['id' => $account->id]);
});

it('returns 404 when restoring a non-existent account', function () {
    $this->postJson('/api/accounts/999/restore')->assertNotFound();
});

it('returns 404 when restoring another user account', function () {
    $otherUser = User::factory()->create();
    $account = Account::factory()->create(['user_id' => $otherUser->id]);
    $account->delete();

    $this->postJson("/api/accounts/{$account->id}/restore")->assertNotFound();
});

it('transfers an amount between two accounts', function () {
    $from = Account::factory()->create(['amount' => 500, 'user_id' => $this->user->id]);
    $to = Account::factory()->create(['amount' => 100, 'user_id' => $this->user->id]);

    $this->postJson('/api/accounts/transfer', [
        'account_from' => $from->id,
        'account_to' => $to->id,
        'amount' => 150.5,
    ])->assertOk();

    $this->assertDatabaseHas('accounts', ['id' => $from->id, 'amount' => 349.5]);
    $this->assertDatabaseHas('accounts', ['id' => $to->id, 'amount' => 250.5]);
});

it('rejects a transfer with missing fields', function () {
    $this->postJson('/api/accounts/transfer', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['account_from', 'account_to', 'amount']);
});

it('rejects a transfer to the same account', function () {
    $account = Account::factory()->create(['amount' => 500, 'user_id' => $this->user->id]);

    $this->postJson('/api/accounts/transfer', [
        'account_from' => $account->id,
        'account_to' => $account->id,
        'amount' => 50,
    ])->assertUnprocessable()->assertJsonValidationErrors(['account_to']);

    $this->assertDatabaseHas('accounts', ['id' => $account->id, 'amount' => 500]);
});

it('rejects a transfer to an account that does not exist', function () {
    $from = Account::factory()->create(['amount' => 500, 'user_id' => $this->user->id]);

    $this->postJson('/api/accounts/transfer', [
        'account_from' => $from->id,
        'account_to' => 999,
        'amount' => 50,
    ])->assertUnprocessable()->assertJsonValidationErrors(['account_to']);
});

it('rejects a transfer from another user account', function () {
    $otherUser = User::factory()->create();
    $from = Account::factory()->create(['amount' => 500, 'user_id' => $otherUser->id]);
    $to = Account::factory()->create(['amount' => 100, 'user_id' => $this->user->id]);

    $this->postJson('/api/accounts/transfer', [
        'account_from' => $from->id,
        'account_to' => $to->id,
        'amount' => 50,
    ])->assertUnprocessable()->assertJsonValidationErrors(['account_from']);
});

it('forbids updating another user account', function () {
    $otherUser = User::factory()->create();
    $account = Account::factory()->create(['user_id' => $otherUser->id]);

    $this->putJson("/api/accounts/{$account->id}", [
        'name' => $account->name,
        'type' => $account->type,
        'amount' => $account->amount,
        'hidden' => $account->hidden,
    ])->assertForbidden();
});

it('forbids deleting another user account', function () {
    $otherUser = User::factory()->create();
    $account = Account::factory()->create(['user_id' => $otherUser->id]);

    $this->deleteJson("/api/accounts/{$account->id}")->assertForbidden();
});

it('requires authentication for account endpoints', function () {
    auth()->forgetGuards();
    $account = Account::factory()->create();

    $this->getJson('/api/accounts')->assertUnauthorized();
    $this->postJson('/api/accounts', [])->assertUnauthorized();
    $this->putJson("/api/accounts/{$account->id}", [])->assertUnauthorized();
    $this->deleteJson("/api/accounts/{$account->id}")->assertUnauthorized();
    $this->postJson('/api/accounts/transfer', [])->assertUnauthorized();
    $this->postJson("/api/accounts/{$account->id}/restore")->assertUnauthorized();
});
