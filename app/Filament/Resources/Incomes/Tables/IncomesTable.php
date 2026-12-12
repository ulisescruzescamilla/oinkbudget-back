<?php

namespace App\Filament\Resources\Incomes\Tables;

use App\Models\Income;
use App\Repositories\IncomeRepository;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class IncomesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('description')
                    ->searchable()
                    ->limit(40),
                TextColumn::make('account.name')
                    ->label('Account'),
                TextColumn::make('category.name')
                    ->label('Category')
                    ->placeholder('—'),
                TextColumn::make('amount')
                    ->money('USD')
                    ->alignEnd()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('account_id')
                    ->label('Account')
                    ->relationship('account', 'name', fn ($query) => $query->where('user_id', (int) filament()->auth()->id())),
                SelectFilter::make('category_id')
                    ->label('Category')
                    ->relationship('category', 'name', fn ($query) => $query->where('user_id', (int) filament()->auth()->id())),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->using(fn (Income $record) => app(IncomeRepository::class)->delete($record)),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->using(function (Collection $records): void {
                            $records->each(fn (Income $record) => app(IncomeRepository::class)->delete($record));
                        }),
                ]),
            ]);
    }
}
