<?php

namespace App\Filament\Resources\Periods\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PeriodForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('start_date')
                    ->native(false)
                    ->displayFormat(fn (): string => config('app.date_format'))
                    ->required()
                    ->format('Y-m-d'),
                DatePicker::make('end_date')
                    ->displayFormat(fn (): string => config('app.date_format'))
                    ->required()
                    ->format('Y-m-d')
                    ->after('start_date'),
                Toggle::make('is_active')
                    ->label('Active')
                    ->helperText('Activating this period deactivates any other active period.')
                    ->default(false),
            ]);
    }
}
