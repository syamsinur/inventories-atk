<?php

namespace App\Filament\Resources\MasterItems\Pages;

use App\Filament\Resources\MasterItems\MasterItemResource;
use App\Models\MasterItem;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateMasterItem extends CreateRecord
{
    protected static string $resource = MasterItemResource::class;

    protected function beforeCreate(): void
    {
        $name = trim((string) ($this->data['name'] ?? ''));
        $type = trim((string) ($this->data['type'] ?? ''));
        $unit = trim((string) ($this->data['unit'] ?? ''));

        if ($name === '' || $type === '' || $unit === '') {
            return;
        }

        // Kunci baris agar pengecekan duplikat kombinasi nama, jenis, dan satuan tetap aman dari race condition.
        $existing = MasterItem::query()
            ->withTrashed()
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])
            ->whereRaw('LOWER(TRIM(type)) = ?', [mb_strtolower($type)])
            ->whereRaw('LOWER(TRIM(unit)) = ?', [mb_strtolower($unit)])
            ->lockForUpdate()
            ->first();

        if ($existing === null) {
            return;
        }

        if ($existing->trashed()) {
            Notification::make()
                ->warning()
                ->title('Master barang ada di Data Terhapus')
                ->body("Master barang \"{$name} ({$type} - {$unit})\" sudah pernah dibuat dan berada di Data Terhapus. Silakan pulihkan melalui filter Data Terhapus.")
                ->send();
        } else {
            Notification::make()
                ->warning()
                ->title('Master barang sudah terdaftar')
                ->body("Master barang \"{$name} ({$type} - {$unit})\" sudah terdaftar.")
                ->send();
        }

        $this->halt();
    }

    // redirect
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
