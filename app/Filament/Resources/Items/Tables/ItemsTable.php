<?php

namespace App\Filament\Resources\Items\Tables;

use App\Models\Item;
use App\Models\User;
use App\Services\StockMutationService;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;

class ItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(
                fn (Builder $query): Builder => $query
                    ->with('master_item')
                    ->withExists('detail_requests')
            )
            ->columns([
                TextColumn::make('master_item.name')
                    ->label('Nama Barang')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('master_item.type')
                    ->label('Jenis Barang')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('master_item.unit')
                    ->label('Satuan'),

                TextColumn::make('stock')
                    ->label('Stok')
                    ->sortable(),
            ])
            ->filters([
                TrashedFilter::make()
                    ->visible(function (): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        return $user?->isAdmin() ?? false;
                    }),
            ])
            ->recordActionsColumnLabel(new HtmlString('<span style="display: block; width: 100%; text-align: center;">Aksi</span>'))
            ->recordActions([
                EditAction::make()
                    ->visible(function (Item $record): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        return ! $record->trashed() && ($user?->can('update', $record) ?? false);
                    }),

                DeleteAction::make()
                    ->visible(function (Item $record): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        return ! $record->trashed() && ($user?->can('delete', $record) ?? false);
                    }),

                RestoreAction::make()
                    ->successNotification(null)
                    ->visible(function (Item $record): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        return $record->trashed() && ($user?->can('restore', $record) ?? false);
                    })
                    ->using(function (Item $record): bool {
                        $restored = false;

                        DB::transaction(function () use ($record, &$restored): void {
                            /** @var Item|null $item */
                            $item = Item::query()
                                ->withTrashed()
                                ->whereKey($record->getKey())
                                ->lockForUpdate()
                                ->first();

                            if (! $item) {
                                return;
                            }

                            $master = $item->master_item()->withTrashed()->lockForUpdate()->first();
                            if ($master?->trashed()) {
                                $master->restore();
                            }

                            $restored = $item->restore();
                        });

                        if ($restored) {
                            Notification::make()
                                ->title('Barang dipulihkan')
                                ->body('Data barang berhasil dipulihkan.')
                                ->success()
                                ->send();
                        }

                        return $restored;
                    }),

                ForceDeleteAction::make()
                    ->label('Hapus Permanen')
                    ->visible(function (Item $record): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        if (! ($user?->isAdmin() ?? false) || ! $record->trashed()) {
                            return false;
                        }

                        return $user->can('forceDelete', $record);
                    })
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
            ])
            ->toolbarActions([]);
    }
}
