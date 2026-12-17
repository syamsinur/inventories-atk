<?php

namespace App\Filament\Resources\Items\Tables;

use App\Models\Item;
use App\Models\User;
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
                    ->using(function (Item $record): bool {
                        $deleted = false;

                        DB::transaction(function () use ($record, &$deleted): void {
                            /** @var Item|null $item */
                            $item = Item::query()
                                ->withTrashed()
                                ->withExists(['detail_requests', 'logs'])
                                ->whereKey($record->getKey())
                                ->lockForUpdate()
                                ->first();

                            if (! $item) {
                                return;
                            }

                            if (! $item->canBeForceDeleted()) {
                                Notification::make()
                                    ->title('Gagal menghapus permanen')
                                    ->body('Barang ini sudah memiliki riwayat permintaan atau log mutasi.')
                                    ->danger()
                                    ->send();

                                return;
                            }

                            $deleted = $item->forceDelete();
                        });

                        if ($deleted) {
                            Notification::make()
                                ->title('Dihapus permanen')
                                ->body('Data barang berhasil dihapus permanen.')
                                ->success()
                                ->send();
                        }

                        return $deleted;
                    }),
            ])
            ->toolbarActions([]);
    }
}
