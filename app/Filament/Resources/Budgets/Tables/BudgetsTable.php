<?php

namespace App\Filament\Resources\Budgets\Tables;

use App\Models\Budget;
use App\Models\Expense;
use App\Repositories\BudgetRepository;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class BudgetsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category.name')
                    ->label('Category')
                    ->placeholder('—'),
                TextColumn::make('period.start_date')
                    ->label('Period')
                    ->formatStateUsing(fn (Budget $record): string => $record->period
                        ? $record->period->start_date->format(config('app.date_format')).' – '.$record->period->end_date->format(config('app.date_format'))
                        : '—'),
                TextColumn::make('expense_amount')
                    ->label('Spent')
                    ->money('USD')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('max_limit')
                    ->label('Limit')
                    ->money('USD')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('percentage_value')
                    ->label('%')
                    ->suffix('%')
                    ->alignEnd(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('period_id')
                    ->label('Period')
                    ->relationship('period', 'start_date'),
                SelectFilter::make('category_id')
                    ->label('Category')
                    ->relationship('category', 'name', fn ($query) => $query->where('user_id', (int) filament()->auth()->id())),
            ])
            ->recordActions([
                EditAction::make(),
                self::deleteAction(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->using(function (Collection $records): void {
                            $records->each(fn (Budget $record) => self::deleteBudget($record));
                        }),
                ]),
            ]);
    }

    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->using(fn (Budget $record) => self::deleteBudget($record));
    }

    /**
     * A budget that has expenses (even soft-deleted ones) cannot be removed.
     */
    private static function deleteBudget(Budget $budget): bool
    {
        if (Expense::query()->withTrashed()->where('budget_id', $budget->id)->exists()) {
            Notification::make()
                ->title('Budget has expenses')
                ->body("\"{$budget->name}\" cannot be deleted because it has expenses.")
                ->danger()
                ->send();

            return false;
        }

        app(BudgetRepository::class)->delete($budget);

        return true;
    }
}
