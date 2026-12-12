<?php

namespace App\Filament\Resources\Budgets\Schemas;

use App\Enums\BalanceTypeEnum;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Period;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class BudgetForm
{
    public static function configure(Schema $schema): Schema
    {
        $userId = fn (): int => (int) filament()->auth()->id();

        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->minLength(2)
                    ->maxLength(255),
                TextInput::make('max_limit')
                    ->label('Limit')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->prefix('$')
                    ->helperText('The percentage of your available balance is calculated automatically.'),
                Select::make('category_id')
                    ->label('Category')
                    ->options(fn (?Budget $record): array => Category::query()
                        ->where(fn ($query) => $query
                            ->where('user_id', $userId())
                            ->where('type', BalanceTypeEnum::EXPENSE)
                            ->when($record?->category_id, fn ($query, int $categoryId) => $query->orWhere('id', $categoryId)))
                        ->pluck('name', 'id')
                        ->all())
                    ->rule(fn (?Budget $record) => function (string $attribute, mixed $value, callable $fail) use ($userId, $record): void {
                        if ($record !== null && (int) $value === $record->category_id) {
                            return;
                        }

                        $isValid = Category::query()
                            ->where('user_id', $userId())
                            ->where('type', BalanceTypeEnum::EXPENSE)
                            ->whereKey($value)
                            ->exists();

                        if (! $isValid) {
                            $fail('The selected category is invalid.');
                        }
                    }),
                Select::make('period_id')
                    ->label('Period')
                    ->options(fn (): array => Period::query()
                        ->latest('start_date')
                        ->get()
                        ->mapWithKeys(fn (Period $period): array => [
                            $period->id => $period->start_date->format(config('app.date_format')).' – '.$period->end_date->format(config('app.date_format')),
                        ])
                        ->all())
                    ->default(fn (): ?int => Period::query()->where('is_active', true)->value('id'))
                    ->exists('periods', 'id'),
            ]);
    }
}
