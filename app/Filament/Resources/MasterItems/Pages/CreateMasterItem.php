<?php

namespace App\Filament\Resources\MasterItems\Pages;

use App\Filament\Resources\MasterItems\MasterItemResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMasterItem extends CreateRecord
{
    protected static string $resource = MasterItemResource::class;

    // redirect
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
