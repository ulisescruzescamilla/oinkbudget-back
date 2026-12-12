<?php

namespace App\Filament\Resources\Categories\Pages;

use App\DataTransferObjects\CategoryData;
use App\Filament\Resources\Categories\CategoryResource;
use App\Repositories\CategoryRepository;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateCategory extends CreateRecord
{
    protected static string $resource = CategoryResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $data['user_id'] = (int) filament()->auth()->id();

        return app(CategoryRepository::class)->store(CategoryData::fromValidated($data));
    }
}
