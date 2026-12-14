<?php

namespace App\Filament\Resources\RequestItems\Pages;

use App\Filament\Resources\RequestItems\RequestItemResource;
use Filament\Resources\Pages\CreateRecord;

class CreateRequestItem extends CreateRecord
{
    protected static string $resource = RequestItemResource::class;

    // redirect
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
