<?php

namespace App\Filament\Resources\RequestItems\Pages;

use App\Enums\RequestStatus;
use App\Filament\Resources\RequestItems\RequestItemResource;
use Filament\Resources\Pages\CreateRecord;

class CreateRequestItem extends CreateRecord
{
    protected static string $resource = RequestItemResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Wajib ada user yang terautentikasi sebagai pemilik pengajuan.
        abort_unless(auth()->check(), 403);

        unset($data['reviewed_by'], $data['reviewed_at'], $data['rejected_reason']);

        $data['user_id'] = auth()->id();
        $data['status'] = RequestStatus::Pending->value;
        $data['requested_date'] = $data['requested_date'] ?? today()->toDateString();

        return $data;
    }

    // redirect
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
