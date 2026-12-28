<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\InteractsWithPeriodFilter;
use App\Models\Budget;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Collection;

class PeriodExpensesByCategoryChart extends ChartWidget
{
    use InteractsWithPeriodFilter;

    private const FALLBACK_COLOR = '#9ca3af';

    protected static ?int $sort = 3;

    protected ?string $heading = 'Expenses by category';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '320px';

    public function getDescription(): ?string
    {
        return $this->isTodaySelected()
            ? "Share of today's spending in each category"
            : "Share of the selected period's spending in each category";
    }

    public function getEmptyStateHeading(): string
    {
        return $this->isTodaySelected() ? 'No expenses today' : 'No expenses in this period';
    }

    public function isEmpty(): bool
    {
        return empty($this->getCachedData()['datasets'][0]['data']);
    }

    /**
     * @return array{datasets: array<int, array<string, mixed>>, labels: array<int, string>}
     */
    protected function getData(): array
    {
        $categories = $this->getFilteredBudgets()
            ->toBase()
            ->where('spent', '>', 0)
            ->groupBy(fn (Budget $budget): string => $budget->category?->name ?? 'Uncategorized')
            ->map(fn (Collection $budgets): array => [
                'spent' => round((float) $budgets->sum('spent'), 2),
                'color' => $budgets->first()->category?->color ?: self::FALLBACK_COLOR,
            ])
            ->sortByDesc('spent');

        return [
            'datasets' => [
                [
                    'label' => 'Spent',
                    'data' => $categories->pluck('spent')->all(),
                    'backgroundColor' => $categories->pluck('color')->all(),
                ],
            ],
            'labels' => $categories->keys()->all(),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'scales' => [
                'x' => ['display' => false],
                'y' => ['display' => false],
            ],
        ];
    }
}
