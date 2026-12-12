<?php

namespace App\Filament\Resources\Periods\Pages;

use App\DataTransferObjects\PeriodData;
use App\Filament\Resources\Periods\PeriodResource;
use App\Repositories\PeriodRepository;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreatePeriod extends CreateRecord
{
    protected static string $resource = PeriodResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(PeriodRepository::class)->store(PeriodData::fromValidated($data));
    }
}
