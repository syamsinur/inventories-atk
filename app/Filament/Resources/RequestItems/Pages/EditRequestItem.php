<?php

namespace App\Filament\Resources\RequestItems\Pages;

use App\Filament\Resources\RequestItems\RequestItemResource;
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
                ->visible(fn (): bool => auth()->user()?->can('delete', $this->record) ?? false),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return Arr::only($data, ['requested_date', 'keperluan']);
    }

    // redirect
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
