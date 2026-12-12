<?php

namespace App\Filament\Resources\Categories\Tables;

use App\Enums\BalanceTypeEnum;
use App\Models\Category;
use App\Repositories\CategoryRepository;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn (BalanceTypeEnum $state): string => str($state->value)->title()->toString())
                    ->color(fn (BalanceTypeEnum $state): string => $state === BalanceTypeEnum::INCOME ? 'success' : 'danger'),
                ColorColumn::make('color'),
                TextColumn::make('icon_code')
                    ->label('Icon'),
            ])
            ->defaultSort('name')
            ->filters([
                SelectFilter::make('type')
                    ->options(collect(BalanceTypeEnum::cases())
                        ->mapWithKeys(fn (BalanceTypeEnum $type): array => [
                            $type->value => str($type->value)->title()->toString(),
                        ])
                        ->all()),
            ])
            ->recordActions([
                EditAction::make(),
                self::deleteAction(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->using(function (Collection $records): void {
                            $records->each(fn (Category $record) => app(CategoryRepository::class)->delete($record));
                        }),
                ]),
            ]);
    }

    /**
     * Soft deletes when budgets reference the category, otherwise deletes permanently.
     */
    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->using(function (Category $record): bool {
                app(CategoryRepository::class)->delete($record);

                return true;
            });
    }
}
