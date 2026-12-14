<?php

namespace App\Filament\Resources\MasterItems\Pages;

use App\Filament\Resources\MasterItems\MasterItemResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMasterItem extends EditRecord
{
    protected static string $resource = MasterItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    // redirect
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
