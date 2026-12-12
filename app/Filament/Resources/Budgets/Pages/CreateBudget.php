<?php

namespace App\Filament\Resources\Budgets\Pages;

use App\DataTransferObjects\BudgetData;
use App\Filament\Resources\Budgets\BudgetResource;
use App\Repositories\BudgetRepository;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateBudget extends CreateRecord
{
    protected static string $resource = BudgetResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $data['user_id'] = (int) filament()->auth()->id();

        return app(BudgetRepository::class)->store(BudgetData::fromValidated($data));
    }
}
