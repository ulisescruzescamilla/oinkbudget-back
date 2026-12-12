<?php

namespace App\Filament\Resources\Incomes\Pages;

use App\DataTransferObjects\IncomeData;
use App\Filament\Resources\Incomes\IncomeResource;
use App\Models\Income;
use App\Repositories\IncomeRepository;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditIncome extends EditRecord
{
    protected static string $resource = IncomeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->using(fn (Income $record) => app(IncomeRepository::class)->delete($record)),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(IncomeRepository::class)->update($record, IncomeData::fromValidated($data));
    }
}
