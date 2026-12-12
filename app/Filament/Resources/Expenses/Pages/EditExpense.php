<?php

namespace App\Filament\Resources\Expenses\Pages;

use App\DataTransferObjects\ExpenseData;
use App\Filament\Resources\Expenses\ExpenseResource;
use App\Models\Expense;
use App\Repositories\ExpenseRepository;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditExpense extends EditRecord
{
    protected static string $resource = ExpenseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->using(fn (Expense $record) => app(ExpenseRepository::class)->delete($record)),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(ExpenseRepository::class)->update($record, ExpenseData::fromValidated($data));
    }
}
