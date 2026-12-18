<?php

namespace App\Filament\Resources\Items\Pages;

use App\Filament\Resources\Items\ItemResource;
use App\Models\Item;
use App\Services\StockMutationService;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EditItem extends EditRecord
{
    protected static string $resource = ItemResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data): Model {
            /** @var Item $record */
            $newStock = (int) ($data['stock'] ?? $record->stock);
            unset($data['stock']);

            if ($data !== []) {
                $record->update($data);
            }

            app(StockMutationService::class)->adjustStock($record, $newStock);

            return $record->refresh();
        });
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->visible(fn (): bool => auth()->user()?->can('delete', $this->record) ?? false),
            RestoreAction::make()
                ->visible(fn (): bool => $this->record instanceof Item && $this->record->trashed() && (auth()->user()?->can('restore', $this->record) ?? false))
                ->before(fn (Item $record) => $record->master_item()->withTrashed()->first()?->restore()),
            ForceDeleteAction::make()
                ->label('Hapus Permanen')
                ->visible(fn (): bool => auth()->user()?->can('forceDelete', $this->record) ?? false)
                ->successNotification(
                    Notification::make()
                        ->title('Dihapus permanen')
                        ->body('Data barang berhasil dihapus permanen.')
                        ->success(),
                )
                ->failureNotification(
                    Notification::make()
                        ->title('Gagal menghapus permanen')
                        ->body('Barang ini sudah memiliki riwayat permintaan.')
                        ->danger(),
                )
                ->using(fn (Item $record): bool => app(StockMutationService::class)->forceDeleteItem($record)),
        ];
    }

    // redirect
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
