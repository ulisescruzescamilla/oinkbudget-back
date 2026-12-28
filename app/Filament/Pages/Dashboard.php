<?php

namespace App\Filament\Pages;

use App\Models\Period;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    public const TODAY = 'today';

    /**
     * Keep "Today" as the selection every time the dashboard is opened.
     */
    public function persistsFiltersInSession(): bool
    {
        return false;
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->schema([
                    Select::make('period')
                        ->options(fn (): array => $this->getPeriodOptions())
                        ->default(self::TODAY)
                        ->selectablePlaceholder(false),
                ])
                ->columns(3)
                ->columnSpanFull(),
        ]);
    }

    /**
     * @return array<int|string, string>
     */
    protected function getPeriodOptions(): array
    {
        $format = config('app.date_format');

        $periods = Period::query()
            ->orderByDesc('start_date')
            ->get()
            ->mapWithKeys(fn (Period $period): array => [
                $period->id => $period->start_date->format($format).' - '.$period->end_date->format($format)
                    .($period->is_active ? ' (active)' : ''),
            ])
            ->all();

        return [self::TODAY => 'Today'] + $periods;
    }
}
