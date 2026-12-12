<?php

namespace App\Filament\Widgets;

use App\Models\Budget;
use App\Models\Period;
use Filament\Widgets\ChartWidget;

class ExpensesByBudgetChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Expenses by budget';

    protected ?string $description = 'Spent vs. available in each budget of the current period';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '320px';

    /**
     * @return array{datasets: array<int, array<string, mixed>>, labels: array<int, string>}
     */
    protected function getData(): array
    {
        $period = Period::query()->where('is_active', true)->first();

        $budgets = Budget::query()
            ->where('user_id', (int) filament()->auth()->id())
            ->where('period_id', $period?->id)
            ->orderBy('name')
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'Spent',
                    'data' => $budgets->map(fn (Budget $budget): float => (float) $budget->expense_amount)->all(),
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
