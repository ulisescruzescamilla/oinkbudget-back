<?php

namespace App\Filament\Widgets\Concerns;

use App\Filament\Pages\Dashboard;
use App\Models\Budget;
use App\Models\Expense;
use App\Models\Period;
use Carbon\CarbonInterface;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

trait InteractsWithPeriodFilter
{
    use InteractsWithPageFilters;

    /**
     * Today is the default, and the fallback for any unexpected filter value.
     */
    protected function isTodaySelected(): bool
    {
        return ! is_numeric($this->pageFilters['period'] ?? Dashboard::TODAY);
    }

    /**
     * The user's budgets for the selected filter, each with a `spent` attribute
     * holding the expenses made within the selected date range. These are the
     * budgets of the selected period (the active one for "Today"), plus any
     * other budget with expenses in the range.
     *
     * @return Collection<int, Budget>
     */
    protected function getFilteredBudgets(): Collection
    {
        $period = $this->isTodaySelected()
            ? Period::query()->where('is_active', true)->first()
            : Period::query()->find((int) $this->pageFilters['period']);

        if (! $this->isTodaySelected() && ! $period) {
            return new Collection;
        }

        [$from, $to] = $this->getDateRange($period);
        $userId = (int) filament()->auth()->id();

        $spent = Expense::query()
            ->whereHas('account', fn (Builder $query) => $query->where('user_id', $userId))
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('budget_id, SUM(amount) as total')
            ->groupBy('budget_id')
            ->pluck('total', 'budget_id');

        return Budget::query()
            ->with('category')
            ->where('user_id', $userId)
            ->where(fn (Builder $query) => $query
                ->where('period_id', $period?->id)
                ->orWhereIn('id', $spent->keys()))
            ->orderBy('name')
            ->get()
            ->each(fn (Budget $budget) => $budget->setAttribute('spent', round((float) ($spent[$budget->id] ?? 0), 2)));
    }

    /**
     * The first and last moment covered by the selected filter.
     *
     * @return array{0: CarbonInterface, 1: CarbonInterface}
     */
    private function getDateRange(?Period $period): array
    {
        return $this->isTodaySelected()
            ? [now()->startOfDay(), now()->endOfDay()]
            : [$period->start_date->startOfDay(), $period->end_date->endOfDay()];
    }
}
