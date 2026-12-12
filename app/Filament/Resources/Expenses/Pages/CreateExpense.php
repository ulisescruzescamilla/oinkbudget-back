<?php

namespace App\Filament\Resources\Expenses\Pages;

use App\DataTransferObjects\ExpenseData;
use App\Filament\Resources\Expenses\ExpenseResource;
use App\Repositories\ExpenseRepository;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateExpense extends CreateRecord
{
    protected static string $resource = ExpenseResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(ExpenseRepository::class)->store(ExpenseData::fromValidated($data));
    }
}
