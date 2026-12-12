<?php

namespace App\Filament\Resources\Incomes\Pages;

use App\DataTransferObjects\IncomeData;
use App\Filament\Resources\Incomes\IncomeResource;
use App\Repositories\IncomeRepository;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateIncome extends CreateRecord
{
    protected static string $resource = IncomeResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(IncomeRepository::class)->store(IncomeData::fromValidated($data));
    }
}
