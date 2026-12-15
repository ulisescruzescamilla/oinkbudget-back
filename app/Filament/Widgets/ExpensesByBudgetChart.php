<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithPeriodFilter;
use App\Models\Budget;
use Filament\Widgets\ChartWidget;

class ExpensesByBudgetChart extends ChartWidget
{
    use InteractsWithPeriodFilter;

    protected static ?int $sort = 2;

    protected ?string $heading = 'Expenses by budget';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '320px';

    public function getDescription(): ?string
    {
        return $this->isTodaySelected()
            ? "Today's spending vs. available in each budget"
            : 'Spent vs. available in each budget of the selected period';
    }

    /**
     * @return array{datasets: array<int, array<string, mixed>>, labels: array<int, string>}
     */
    protected function getData(): array
    {
        $budgets = $this->getFilteredBudgets();

        return [
            'datasets' => [
                [
                    'label' => 'Spent',
                    'data' => $budgets->map(fn (Budget $budget): float => (float) $budget->spent)->all(),
                    'backgroundColor' => '#ef4444',
                ],
                [
                    'label' => 'Available',
                    'data' => $budgets
                        ->map(fn (Budget $budget): float => max((float) $budget->max_limit - (float) $budget->expense_amount, 0))
                        ->all(),
                    'backgroundColor' => '#22c55e',
                ],
            ],
            'labels' => $budgets->pluck('name')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'scales' => [
                'x' => ['stacked' => true],
                'y' => ['stacked' => true, 'beginAtZero' => true],
            ],
        ];
    }
}
