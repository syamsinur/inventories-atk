<?php

namespace App\Filament\Resources\MasterItems\Pages;

use App\Filament\Resources\MasterItems\MasterItemResource;
use App\Models\MasterItem;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditMasterItem extends EditRecord
{
    protected static string $resource = MasterItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->visible(fn (): bool => $this->record instanceof MasterItem && ! $this->record->trashed() && $this->record->canBeDeleted()),
            RestoreAction::make(),
            ForceDeleteAction::make()
                ->visible(fn (): bool => $this->record instanceof MasterItem && $this->record->trashed() && $this->record->canBeForceDeleted()),
        ];
    }

    // redirect
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
