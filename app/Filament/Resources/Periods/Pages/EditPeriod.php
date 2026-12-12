<?php

namespace App\Filament\Resources\Periods\Pages;

use App\DataTransferObjects\PeriodUpdateData;
use App\Filament\Resources\Periods\PeriodResource;
use App\Filament\Resources\Periods\Tables\PeriodsTable;
use App\Repositories\PeriodRepository;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditPeriod extends EditRecord
{
    protected static string $resource = PeriodResource::class;

    protected function getHeaderActions(): array
    {
        return [
            PeriodsTable::deleteAction(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(PeriodRepository::class)->update($record, PeriodUpdateData::fromValidated($data));
    }
}
