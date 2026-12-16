<?php

namespace App\Filament\Resources\RequestItems\Pages;

use App\Enums\RequestStatus;
use App\Filament\Resources\RequestItems\RequestItemResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use RuntimeException;

class CreateRequestItem extends CreateRecord
{
    protected static string $resource = RequestItemResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $userId = auth()->id() ?? User::query()->value('id');

        if ($userId === null) {
            throw new RuntimeException('Tidak ada akun user yang tersedia sebagai pengaju.');
        }

        unset($data['reviewed_by'], $data['reviewed_at'], $data['rejected_reason']);

        $data['user_id'] = $userId;
        $data['status'] = RequestStatus::Pending->value;

        return $data;
    }

    // redirect
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
