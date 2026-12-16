<?php

namespace App\Filament\Resources\LogRequests\Pages;

use App\Filament\Resources\LogRequests\LogRequestResource;
use Filament\Resources\Pages\ListRecords;

class ListLogRequests extends ListRecords
{
    protected static string $resource = LogRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
