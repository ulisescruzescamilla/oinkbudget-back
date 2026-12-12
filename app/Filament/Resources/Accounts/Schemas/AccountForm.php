<?php

namespace App\Filament\Resources\Accounts\Schemas;

use App\Enums\AccountTypeEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class AccountForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Select::make('type')
                    ->required()
                    ->options(collect(AccountTypeEnum::cases())
                        ->mapWithKeys(fn (AccountTypeEnum $type): array => [
                            $type->value => str($type->value)->replace('_', ' ')->title()->toString(),
                        ])
                        ->all()),
                TextInput::make('amount')
                    ->required()
                    ->numeric()
                    ->prefix('$'),
                Toggle::make('hidden')
                    ->helperText('Hidden accounts are excluded from the available total.')
                    ->default(false),
            ]);
    }
}
