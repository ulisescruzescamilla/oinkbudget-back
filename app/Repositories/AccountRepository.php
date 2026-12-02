<?php

namespace App\Repositories;

use App\DataTransferObjects\AccountData;
use App\Models\Account;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class AccountRepository
{
    public function get(int $userId): Collection
    {
        return Account::query()->where('user_id', $userId)->get();
    }

    public function transfer(Account $accountFrom, Account $accountTo, float $amount): void
    {
        DB::transaction(function () use ($accountFrom, $accountTo, $amount) {
            $accountFrom->amount = $accountFrom->amount - $amount;
            $accountTo->amount = $accountTo->amount + $amount;

            $accountFrom->save();
            $accountTo->save();
        });
    }

    /**
     * Add the given amount to the account, including soft-deleted accounts
     * so their amount is still correct if they are restored.
     */
    public function deposit(int $accountId, float $amount): void
    {
        Account::query()->withTrashed()->whereKey($accountId)->increment('amount', $amount);
    }

    /**
     * Subtract the given amount from the account, including soft-deleted accounts
     * so their amount is still correct if they are restored.
     */
    public function withdraw(int $accountId, float $amount): void
    {
        Account::query()->withTrashed()->whereKey($accountId)->decrement('amount', $amount);
    }

    public function store(AccountData $data): Account
    {
        return Account::query()->create($data->toArray());
    }

    public function update(Account $account, AccountData $data): Account
    {
        $account->update($data->toArray());

        return $account->fresh();
    }

    public function delete(Account $account): void
    {
        $account->delete();
    }

    public function restore(Account $account): Account
    {
        $account->restore();

        return $account->fresh();
    }

    public function amountAvailable(int $userId): float
    {
        return (float) Account::query()
            ->where('user_id', $userId)
            ->where('hidden', false)
            ->sum('amount');
    }
}
