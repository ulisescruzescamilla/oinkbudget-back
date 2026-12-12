<?php

namespace App\Filament\Widgets;

use App\Enums\BalanceTypeEnum;
use App\Models\Balance;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class LastMovementsTable extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Last 15 movements';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Balance::query()
                ->whereHas('account', fn (Builder $query) => $query->where('user_id', (int) filament()->auth()->id()))
                ->latest('created_at')
                ->latest('id')
                ->limit(15))
            ->columns([
                TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime(),
                TextColumn::make('description')
                    ->limit(40),
                TextColumn::make('account_name')
                    ->label('Account'),
                TextColumn::make('type')
                    ->badge()
                    ->color(fn (string $state): string => $state === BalanceTypeEnum::INCOME->value ? 'success' : 'danger'),
                TextColumn::make('amount')
                    ->money('USD')
                    ->alignEnd(),
            ])
            ->paginated(false);
    }
}
