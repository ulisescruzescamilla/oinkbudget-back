<?php

namespace App\Filament\Resources\Categories\Pages;

use App\DataTransferObjects\CategoryUpdateData;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Categories\Tables\CategoriesTable;
use App\Repositories\CategoryRepository;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditCategory extends EditRecord
{
    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CategoriesTable::deleteAction(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(CategoryRepository::class)->update($record, CategoryUpdateData::fromValidated($data));
    }
}
