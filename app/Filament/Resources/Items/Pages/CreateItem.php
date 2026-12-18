<?php

namespace App\Filament\Resources\Items\Pages;

use App\Filament\Resources\Items\ItemResource;
use App\Models\Item;
use App\Services\StockMutationService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateItem extends CreateRecord
{
    protected static string $resource = ItemResource::class;

    protected function beforeCreate(): void
    {
        $masterItemId = $this->data['master_items_id'] ?? null;

        if (blank($masterItemId)) {
            return;
        }

        // Cek duplikasi dengan lockForUpdate sebelum simpan agar error tampil sebagai notifikasi toast yang ramah.
        $existing = Item::query()
            ->withTrashed()
            ->where('master_items_id', $masterItemId)
            ->lockForUpdate()
            ->first();

        if ($existing === null) {
            return;
        }

        if ($existing->trashed()) {
            Notification::make()
                ->warning()
                ->title('Barang ada di Data Terhapus')
                ->body('Barang ini sudah pernah terdaftar dan berada di Data Terhapus. Silakan pulihkan melalui filter Data Terhapus.')
                ->send();
        } else {
            Notification::make()
                ->warning()
                ->title('Barang sudah terdaftar')
                ->body('Barang ini sudah terdaftar di Daftar Barang.')
                ->send();
        }

        $this->halt();
    }

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): Model {
            /** @var Item $record */
            $record = parent::handleRecordCreation($data);

            app(StockMutationService::class)->recordInitialStock($record);

            return $record;
        });
    }

    // redirect
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
