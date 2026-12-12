<?php

namespace App\Filament\Resources\Budgets\Pages;

use App\DataTransferObjects\BudgetUpdateData;
use App\Filament\Resources\Budgets\BudgetResource;
use App\Filament\Resources\Budgets\Tables\BudgetsTable;
use App\Repositories\BudgetRepository;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditBudget extends EditRecord
{
    protected static string $resource = BudgetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            BudgetsTable::deleteAction(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(BudgetRepository::class)->update($record, BudgetUpdateData::fromValidated($data));
    }
}
