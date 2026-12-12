<?php

namespace App\Filament\Resources\Expenses\Schemas;

use App\Enums\BalanceTypeEnum;
use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ExpenseForm
{
    public static function configure(Schema $schema): Schema
    {
        $userId = fn (): int => (int) filament()->auth()->id();

        return $schema
            ->components([
                TextInput::make('amount')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->prefix('$'),
                TextInput::make('description')
                    ->required()
                    ->maxLength(255),
                Select::make('account_id')
                    ->label('Account')
                    ->required()
                    ->options(fn (): array => Account::query()->where('user_id', $userId())->pluck('name', 'id')->all())
                    ->rule(fn () => function (string $attribute, mixed $value, callable $fail) use ($userId): void {
                        if (! Account::query()->where('user_id', $userId())->whereKey($value)->exists()) {
                            $fail('The selected account is invalid.');
                        }
                    }),
                Select::make('budget_id')
                    ->label('Budget')
                    ->required()
                    ->options(fn (): array => Budget::query()->where('user_id', $userId())->pluck('name', 'id')->all())
                    ->rule(fn () => function (string $attribute, mixed $value, callable $fail) use ($userId): void {
                        if (! Budget::query()->where('user_id', $userId())->whereKey($value)->exists()) {
                            $fail('The selected budget is invalid.');
                        }
                    }),
                Select::make('category_id')
                    ->label('Category')
                    ->options(fn (): array => Category::query()
                        ->where('user_id', $userId())
                        ->where('type', BalanceTypeEnum::EXPENSE)
                        ->pluck('name', 'id')
                        ->all())
                    ->rule(fn () => function (string $attribute, mixed $value, callable $fail) use ($userId): void {
                        $isValid = Category::query()
                            ->where('user_id', $userId())
                            ->where('type', BalanceTypeEnum::EXPENSE)
                            ->whereKey($value)
                            ->exists();

                        if (! $isValid) {
                            $fail('The selected category is invalid.');
                        }
                    }),
                DateTimePicker::make('created_at')
                    ->displayFormat(fn (): string => config('app.datetime_format'))
                    ->label('Date')
                    ->default(now())
                    ->required(),
            ]);
    }
}
