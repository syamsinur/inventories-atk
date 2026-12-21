<?php

namespace App\Filament\Resources\Items\Tables;

use App\Models\Item;
use App\Models\User;
use App\Services\StockMutationService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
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
            ->extraAttributes(['class' => 'table-toolbar-split'])
            ->searchPlaceholder('Cari nama, jenis, atau satuan...')
            ->filtersTriggerAction(fn (Action $action): Action => $action->button()->label('Filter'))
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
                    ->label('Satuan')
                    ->searchable(),

                TextColumn::make('stock')
                    ->label('Stok')
                    ->numeric()
                    ->badge()
                    ->color(fn (int $state): string => match (true) {
                        $state === 0 => 'danger',
                        $state <= 5 => 'warning',
                        default => 'success',
                    })
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('stock_status')
                    ->label('Status Stok')
                    ->placeholder('Semua Stok')
                    ->options([
                        'low' => 'Stok Menipis (≤ 5)',
                        'out' => 'Stok Habis (0)',
                        'available' => 'Tersedia (> 0)',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'low' => $query->where('stock', '<=', 5),
                            'out' => $query->where('stock', 0),
                            'available' => $query->where('stock', '>', 0),
                            default => $query,
                        };
                    }),
                TrashedFilter::make()
                    ->label('Status Data')
                    ->visible(function (): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        return $user?->isAdmin() ?? false;
                    }),
            ])
            ->recordActionsColumnLabel(new HtmlString('<span style="display: block; width: 100%; text-align: center;">Aksi</span>'))
            ->recordActionsAlignment('center')
            ->recordActions([
                Action::make('addStock')
                    ->label('Tambah Stok')
                    ->iconButton()
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->tooltip('Tambah Stok')
                    ->visible(function (Item $record): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        return ! $record->trashed() && ($user?->can('update', $record) ?? false);
                    })
                    ->modalWidth('md')
                    ->modalHeading(fn (Item $record): string => 'Tambah Stok — '.trim("{$record->master_item?->name} {$record->master_item?->type}"))
                    ->modalDescription(fn (Item $record): string => "Stok saat ini: {$record->stock} {$record->master_item?->unit}.")
                    ->modalSubmitActionLabel('Simpan Penambahan')
                    ->schema([
                        TextInput::make('qty')
                            ->label('Jumlah Tambah')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->suffix(fn (Item $record): ?string => $record->master_item?->unit)
                            ->extraInputAttributes([
                                'min' => 1,
                                'step' => 1,
                                'onkeydown' => "if (['-', '+', 'e', 'E', '.', ','].includes(event.key)) event.preventDefault();",
                                'oninput' => "if (this.value !== '' && Number(this.value) < 1) this.value = 1;",
                            ])
                            ->required(),
                        Textarea::make('note')
                            ->label('Catatan (Opsional)')
                            ->placeholder('Contoh: Pengadaan ATK bulan Desember / Restock gudang')
                            ->rows(2)
                            ->maxLength(150),
                    ])
                    ->action(function (array $data, Item $record): void {
                        abort_unless(Auth::user()?->can('update', $record) ?? false, 403);

                        $addedQty = (int) $data['qty'];
                        app(StockMutationService::class)->addStock($record, $addedQty, note: $data['note'] ?? null);

                        $freshStock = (int) $record->fresh()->stock;
                        $unit = $record->master_item?->unit;

                        Notification::make()
                            ->title('Stok berhasil ditambahkan')
                            ->body("Stok bertambah +{$addedQty} {$unit}. Total stok sekarang: {$freshStock} {$unit}.")
                            ->success()
                            ->send();
                    }),
                EditAction::make()
                    ->iconButton()
                    ->icon('heroicon-o-pencil-square')
                    ->color('warning')
                    ->tooltip('Ubah Stok')
                    ->visible(function (Item $record): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        return ! $record->trashed() && ($user?->can('update', $record) ?? false);
                    }),

                DeleteAction::make()
                    ->iconButton()
                    ->icon('heroicon-o-trash')
                    ->tooltip('Hapus')
                    ->visible(function (Item $record): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        return ! $record->trashed() && ($user?->can('delete', $record) ?? false);
                    }),

                RestoreAction::make()
                    ->iconButton()
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->tooltip('Pulihkan')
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
                    ->iconButton()
                    ->icon('heroicon-o-trash')
                    ->tooltip('Hapus Permanen')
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
