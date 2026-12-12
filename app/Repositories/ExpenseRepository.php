<?php

namespace App\Repositories;

use App\DataTransferObjects\BalanceData;
use App\DataTransferObjects\ExpenseData;
use App\Enums\BalanceTypeEnum;
use App\Models\Expense;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

class ExpenseRepository
{
    public function __construct(
        private readonly BudgetRepository $budgetRepository,
        private readonly BalanceRepository $balanceRepository,
        private readonly AccountRepository $accountRepository,
    ) {}

    public function store(ExpenseData $data): Expense
    {
        if ($data->client_id) {
            $existing = Expense::query()->where('client_id', $data->client_id)->first();

            if ($existing) {
                return $existing->fresh('balance');
            }
        }

        return DB::transaction(function () use ($data) {
            // save expense
            $expense = Expense::query()->create($data->toArray());
            // update budget expenses amount
            $this->budgetRepository->updateBudgetExpenses($expense);
            // subtract the expense from the account
            $this->accountRepository->withdraw($expense->account_id, $data->amount);

            // create balance record
            $account = $expense->account;

            $balanceData = new BalanceData(
                description: $data->description,
                amount: $data->amount,
                type: BalanceTypeEnum::EXPENSE,
                account_name: $account->name,
                account_id: $data->account_id,
                balanceable_type: $expense::class,
                balanceable_id: $expense->id,
                created_at: $data->created_at,
            );

            $this->balanceRepository->store($balanceData);

            return $expense->fresh('balance');
        });
    }

    /**
     * Calculate expense from the last 7 days
     *
     * @return array<int, float>
     */
    public function last7Days(int $userId): array
    {
        // calc period of dates
        $startDate = now()->subDays(6)->startOfDay();
        $endDate = now()->endOfDay();
        $period = CarbonPeriod::create($startDate, $endDate);

        // create an array of total expenses by date ['2026-01-01' => 120, ...]
        $totalsByDate = Expense::query()
            ->whereHas('account', fn ($query) => $query->where('user_id', $userId))
            ->selectRaw('DATE(created_at) as date, SUM(amount) as total')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('date')
            ->pluck('total', 'date');

        // frontend needs specific format [{d,v},...] for graphs
        return collect($period)
            ->map(function (Carbon $date) use ($totalsByDate) {
                return [
                    'd' => strtoupper(substr($date->format('D'), 0, 1)),
                    'v' => (float) ($totalsByDate[$date->toDateString()] ?? 0),
                ];
            })
            ->all();
    }

    public function update(Expense $expense, ExpenseData $data): Expense
    {
        return DB::transaction(function () use ($expense, $data) {
            $budget = $expense->budget;

            // remove old amount form this sum
            $budget->expense_amount = round($budget->expense_amount - $expense->amount, 2);
            $budget->save();

            // give the old amount back to the account it was withdrawn from
            $this->accountRepository->deposit($expense->account_id, (float) $expense->amount);

            // update
            $expense->update($data->toArray());
            $expense = $expense->fresh(); // refresh collection
            $this->budgetRepository->updateBudgetExpenses($expense);
            $this->accountRepository->withdraw($expense->account_id, $data->amount);

            // update balance record
            $account = $expense->account;

            $balanceData = new BalanceData(
                description: $data->description,
                amount: $data->amount,
                type: BalanceTypeEnum::EXPENSE,
                account_name: $account->name,
                account_id: $data->account_id,
                balanceable_type: $expense::class,
                balanceable_id: $expense->id,
            );

            if ($expense->balance) {
                $this->balanceRepository->update($expense->balance, $balanceData);
            } else {
                $balance = $this->balanceRepository->store($balanceData);
                $expense->balance()->save($balance);
            }

            return $expense->fresh('balance');
        });
    }

    public function delete(Expense $expense): void
    {
        DB::transaction(function () use ($expense) {
            $budget = $expense->budget;
            $budget->expense_amount = round($budget->expense_amount - $expense->amount, 2);
            $budget->save();

            $this->accountRepository->deposit($expense->account_id, (float) $expense->amount);

            $expense->balance?->delete();
            $expense->delete();
        });
    }

    public function getExpenseToday(int $userId): float
    {
        return (float) Expense::query()
            ->whereHas('account', fn ($query) => $query->where('user_id', $userId))
            ->whereBetween('created_at', [now()->startOfDay(), now()->endOfDay()])
            ->sum('amount');
    }

    public function getExpensePercentage(int $userId): float
    {
        $totalExpenseToday = $this->getExpenseToday($userId);

        $dailyLimit = $this->budgetRepository->getDailyLimit($userId);

        if (! $totalExpenseToday || ! $dailyLimit) {
            return 0;
        }

        $dailyPct = round(($totalExpenseToday * 100) / $dailyLimit, 2) ?? 0;

        return $dailyPct;
    }
}
