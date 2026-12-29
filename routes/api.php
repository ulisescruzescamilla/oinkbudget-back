<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\BalanceController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\IncomeController;
use App\Http\Controllers\PeriodController;
use App\Http\Controllers\RecurrentBudgetController;
use App\Http\Controllers\WizardBudgetController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:api')->group(function () {
    // Accounts
    Route::post('accounts', [AccountController::class, 'store']);
    Route::get('accounts', [AccountController::class, 'index']);
    Route::put('accounts/{account}', [AccountController::class, 'update']);
    Route::delete('accounts/{account}', [AccountController::class, 'destroy']);
    Route::post('accounts/transfer', [AccountController::class, 'transfer']);
    Route::post('accounts/{id}/restore', [AccountController::class, 'restore']);

    // Budgets
    Route::get('budgets', [BudgetController::class, 'index']);
    Route::post('budgets', [BudgetController::class, 'store']);
    Route::put('budgets/{budget}', [BudgetController::class, 'update']);
    Route::delete('budgets/{budget}', [BudgetController::class, 'destroy']);

    // Expenses
    Route::get('expenses', [ExpenseController::class, 'index']);
    Route::post('expenses', [ExpenseController::class, 'store']);
    Route::put('expenses/{expense}', [ExpenseController::class, 'update']);
    Route::delete('expenses/{expense}', [ExpenseController::class, 'destroy']);

    // Incomes
    Route::get('incomes', [IncomeController::class, 'index']);
    Route::post('incomes', [IncomeController::class, 'store']);
    Route::put('incomes/{income}', [IncomeController::class, 'update']);
    Route::delete('incomes/{income}', [IncomeController::class, 'destroy']);

    // Categories
    Route::get('categories', [CategoryController::class, 'index']);
    Route::post('categories', [CategoryController::class, 'store']);
    Route::put('categories/{category}', [CategoryController::class, 'update']);
    Route::delete('categories/{category}', [CategoryController::class, 'destroy']);

    // Recurrent budgets
    Route::get('recurrent-budgets', [RecurrentBudgetController::class, 'index']);
    Route::post('recurrent-budgets', [RecurrentBudgetController::class, 'store']);
    Route::put('recurrent-budgets/{recurrentBudget}', [RecurrentBudgetController::class, 'update']);
    Route::delete('recurrent-budgets/{recurrentBudget}', [RecurrentBudgetController::class, 'destroy']);

    // Wizard
    Route::post('wizard-budget', [WizardBudgetController::class, 'store']);

    // Periods
    Route::get('periods', [PeriodController::class, 'index']);
    Route::post('periods', [PeriodController::class, 'store']);
    Route::put('periods/{period}', [PeriodController::class, 'update']);
    Route::delete('periods/{period}', [PeriodController::class, 'destroy']);

    // Dashboard
    Route::get('dashboard', [DashboardController::class, 'index']);

    // Balances
    Route::get('balances', [BalanceController::class, 'index']);
    Route::delete('balances/{balance}', [BalanceController::class, 'destroy']);
});
