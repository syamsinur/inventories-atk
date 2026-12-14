<?php

namespace App\Filament\Resources\MasterItems\Pages;

use App\Filament\Resources\MasterItems\MasterItemResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMasterItems extends ListRecords
{
    protected static string $resource = MasterItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
