<?php

namespace App\Http\Controllers;

use App\Repositories\BalanceRepository;
use App\Repositories\BudgetRepository;
use App\Repositories\ExpenseRepository;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    protected BudgetRepository $budgetRepository;

    protected ExpenseRepository $expenseRepository;

    protected BalanceRepository $balanceRepository;

    public function __construct(
        BudgetRepository $budgetRepository,
        ExpenseRepository $expenseRepository,
        BalanceRepository $balanceRepository
    ) {
        $this->budgetRepository = $budgetRepository;
        $this->expenseRepository = $expenseRepository;
        $this->balanceRepository = $balanceRepository;
    }

    public function index(Request $request)
    {
        $userId = $request->user()->id;

        $totalExpenseToday = $this->expenseRepository->getExpenseToday($userId);

        $lastMoves = $this->balanceRepository->lastMoves($userId);

        $dailyLimit = $this->budgetRepository->getDailyLimit($userId);

        $dailyPct = $this->expenseRepository->getExpensePercentage($userId);

        $last7Days = $this->expenseRepository->last7Days($userId);

        return response()->json([
            'trend' => $last7Days,
            'percentage_expense_today' => $dailyPct,
            'total_expense_today' => $totalExpenseToday,
            'last_moves' => $lastMoves,
            'daily_limit' => $dailyLimit,
        ]);
    }
}
