<?php

namespace App\Filament\Resources\RequestItems\Pages;

use App\Filament\Resources\RequestItems\RequestItemResource;
use App\Models\RequestItem;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Arr;

class EditRequestItem extends EditRecord
{
    protected static string $resource = RequestItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->visible(fn (): bool => $this->record instanceof RequestItem && $this->record->isPending()),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return Arr::only($data, ['keperluan']);
    }

    // redirect
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
