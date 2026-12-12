<?php

namespace App\Filament\Widgets;

use App\Models\Budget;
use App\Models\Period;
use App\Repositories\ExpenseRepository;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PeriodExpensesOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $userId = (int) filament()->auth()->id();

        $period = Period::query()->where('is_active', true)->first();

        $budgets = Budget::query()
            ->where('user_id', $userId)
            ->where('period_id', $period?->id)
            ->get();

        $periodLimit = (float) $budgets->sum('max_limit');
        $periodSpent = (float) $budgets->sum('expense_amount');
        $periodAvailable = max($periodLimit - $periodSpent, 0);
        $todaySpent = app(ExpenseRepository::class)->getExpenseToday($userId);

        $periodLabel = $period
            ? $period->start_date->format(config('app.date_format')).' - '.$period->end_date->format(config('app.date_format'))
            : 'No active period';

        return [
            Stat::make('Spent this period', $this->money($periodSpent))
                ->description($periodLabel)
                ->descriptionIcon('heroicon-m-calendar-days')
                ->color('danger'),
            Stat::make('Available this period', $this->money($periodAvailable))
                ->description('of '.$this->money($periodLimit).' budgeted')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),
            Stat::make("Today's expenses", $this->money($todaySpent))
                ->description(now()->format(config('app.date_format')))
                ->descriptionIcon('heroicon-m-sun')
                ->color('warning'),
        ];
    }

    private function money(float $amount): string
    {
        return '$'.number_format($amount, 2);
    }
}
