<?php

namespace App\Filament\Resources\Expenses\Tables;

use App\Models\Expense;
use App\Repositories\ExpenseRepository;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class ExpensesTable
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
                TextColumn::make('budget.name')
                    ->label('Budget'),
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
                SelectFilter::make('budget_id')
                    ->label('Budget')
                    ->relationship('budget', 'name', fn ($query) => $query->where('user_id', (int) filament()->auth()->id())),
                SelectFilter::make('category_id')
                    ->label('Category')
                    ->relationship('category', 'name', fn ($query) => $query->where('user_id', (int) filament()->auth()->id())),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->using(fn (Expense $record) => app(ExpenseRepository::class)->delete($record)),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->using(function (Collection $records): void {
                            $records->each(fn (Expense $record) => app(ExpenseRepository::class)->delete($record));
                        }),
                ]),
            ]);
    }
}
