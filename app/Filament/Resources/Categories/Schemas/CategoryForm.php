<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\DataTransferObjects\CategoryData;
use App\Enums\BalanceTypeEnum;
use App\Models\Category;
use App\Rules\UniqueCaseInsensitive;
use Closure;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->dehydrateStateUsing(fn (?string $state): string => trim((string) $state))
                    ->rule(fn (?Category $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                        (new UniqueCaseInsensitive(
                            Category::class,
                            'name',
                            'Ya existe una categoría con ese nombre.',
                            ignore: $record,
                            where: ['user_id' => (int) filament()->auth()->id()],
                        ))->validate($attribute, is_string($value) ? trim($value) : $value, $fail);
                    }),
                Select::make('type')
                    ->required()
                    ->default(BalanceTypeEnum::EXPENSE->value)
                    ->options(collect(BalanceTypeEnum::cases())
                        ->mapWithKeys(fn (BalanceTypeEnum $type): array => [
                            $type->value => str($type->value)->title()->toString(),
                        ])
                        ->all()),
                ColorPicker::make('color')
                    ->required()
                    ->default(CategoryData::DEFAULT_COLOR)
                    ->regex('/^#[0-9A-Fa-f]{6}$/'),
                TextInput::make('icon_code')
                    ->required()
                    ->default(CategoryData::DEFAULT_ICON_CODE)
                    ->maxLength(10),
            ]);
    }
}
