<?php

namespace App\Services;

use App\DataTransferObjects\BudgetData;
use App\DataTransferObjects\BudgetUpdateData;
use App\DataTransferObjects\IncomeData;
use App\Models\Budget;
use App\Models\Income;
use App\Models\RecurrentBudget;
use App\Repositories\BudgetRepository;
use App\Repositories\IncomeRepository;
use Illuminate\Support\Facades\DB;

final class BudgetWizard
{
    public function __construct(
        private readonly IncomeRepository $incomeRepository,
        private readonly BudgetRepository $budgetRepository,
    ) {}

    /**
     * Save the income and then the budgets of the period, all or nothing. The income goes
     * first so the budget percentages are relative to the amount that includes it.
     *
     * A budget of the period with the same name as the recurrent budget gets its limit
     * updated instead of being created again.
     *
     * @param  array{period_id: int|string, income: array<string, mixed>, budgets: list<array{recurrent_budget_id: int|string, max_limit: int|float|string}>}  $data
     * @return array{income: Income, budgets: list<Budget>}
     */
    public function store(array $data, int $userId): array
    {
        return DB::transaction(function () use ($data, $userId) {
            $periodId = (int) $data['period_id'];

            $income = $this->incomeRepository->store(IncomeData::fromValidated($data['income']), $periodId);

            $names = RecurrentBudget::query()
                ->whereKey(array_column($data['budgets'], 'recurrent_budget_id'))
                ->pluck('name', 'id');

            $existingBudgets = Budget::query()
                ->where('user_id', $userId)
                ->where('period_id', $periodId)
                ->whereIn('name', $names->values())
                ->get()
                ->keyBy(fn (Budget $budget): string => mb_strtolower($budget->name));

            $budgets = [];

            foreach ($data['budgets'] as $item) {
                $name = $names[(int) $item['recurrent_budget_id']];
                $maxLimit = (float) $item['max_limit'];
                $existing = $existingBudgets->get(mb_strtolower($name));

                $budgets[] = $existing
                    ? $this->budgetRepository->update($existing, new BudgetUpdateData(max_limit: $maxLimit))
                    : $this->budgetRepository->store(new BudgetData(
                        name: $name,
                        max_limit: $maxLimit,
                        expense_amount: 0,
                        percentage_value: null,
                        user_id: $userId,
                        period_id: $periodId,
                    ));
            }

            return ['income' => $income, 'budgets' => $budgets];
        });
    }
}
