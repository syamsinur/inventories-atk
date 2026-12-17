<?php

namespace App\Filament\Resources\MasterItems\Tables;

use App\Models\MasterItem;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;

class MasterItemsTable
{
    private static function getTrashedFilterValue(mixed $livewire = null): ?string
    {
        if (! is_object($livewire) || ! method_exists($livewire, 'getTableFilterState')) {
            return null;
        }

        $value = data_get($livewire->getTableFilterState('trashed'), 'value');

        return is_string($value) && $value !== '' ? $value : null;
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->recordUrl(null)
            ->modifyQueryUsing(function (Builder $query): Builder {
                $tableName = $query->getModel()->getTable();

                return $query
                    ->whereRaw("
                        {$tableName}.id = (
                            SELECT MIN(m2.id)
                            FROM {$tableName} AS m2
                            WHERE m2.name = {$tableName}.name
                            AND m2.type = {$tableName}.type
                            AND (
                                ({$tableName}.deleted_at IS NULL AND m2.deleted_at IS NULL)
                                OR ({$tableName}.deleted_at IS NOT NULL AND m2.deleted_at IS NOT NULL)
                            )
                        )
                    ")
                    ->withExists([
                        'items',
                        'items as all_items_exists' => fn (Builder $subQuery): Builder => $subQuery->withTrashed(),
                    ]);
            })

            ->columns([
                TextColumn::make('name')
                    ->label('Nama Barang')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('type')
                    ->label('Jenis Barang')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('unit')
                    ->label('Satuan')
                    ->html()
                    ->state(function (MasterItem $record, $livewire): string {
                        $unitColors = [
                            'rim' => ['bg' => '#dcfce7', 'text' => '#166534', 'border' => '#86efac'],
                            'lembar' => ['bg' => '#e0f2fe', 'text' => '#075985', 'border' => '#7dd3fc'],
                            'pak' => ['bg' => '#fef3c7', 'text' => '#92400e', 'border' => '#fcd34d'],
                            'pack' => ['bg' => '#fef3c7', 'text' => '#92400e', 'border' => '#fcd34d'],
                            'box' => ['bg' => '#ede9fe', 'text' => '#5b21b6', 'border' => '#c4b5fd'],
                            'dus' => ['bg' => '#ffe4e6', 'text' => '#9f1239', 'border' => '#fda4af'],
                            'pcs' => ['bg' => '#f1f5f9', 'text' => '#334155', 'border' => '#cbd5e1'],
                        ];

                        $defaultColor = ['bg' => '#f3f4f6', 'text' => '#374151', 'border' => '#d1d5db'];

                        $rawState = is_object($livewire) && method_exists($livewire, 'getTableFilterState')
                            ? $livewire->getTableFilterState('trashed')
                            : null;
                        $trashedValue = is_array($rawState) ? ($rawState['value'] ?? null) : $rawState;

                        $unitQuery = MasterItem::query()
                            ->withTrashed()
                            ->where('name', $record->name)
                            ->where('type', $record->type)
                            ->orderBy('unit');

                        if ($trashedValue === 'withTrashed') {
                            // Tampilkan semua satuan (aktif & terhapus)
                        } elseif ($trashedValue === 'onlyTrashed' || $record->trashed()) {
                            $unitQuery->onlyTrashed();
                        } else {
                            $unitQuery->withoutTrashed();
                        }

                        $units = $unitQuery
                            ->pluck('unit')
                            ->map(fn (?string $unit): string => trim((string) $unit))
                            ->filter()
                            ->unique()
                            ->values();

                        return $units
                            ->map(function (string $unit) use ($unitColors, $defaultColor): string {
                                $key = mb_strtolower($unit);
                                $palette = $unitColors[$key] ?? $defaultColor;
                                $safeUnit = e($unit);

                                return sprintf(
                                    '<span style="display: inline-flex; align-items: center; border-radius: 9999px; padding: 2px 10px; font-size: 12px; font-weight: 600; line-height: 1.25; margin-right: 4px; margin-bottom: 4px; background-color: %s; color: %s; border: 1px solid %s;">%s</span>',
                                    $palette['bg'],
                                    $palette['text'],
                                    $palette['border'],
                                    $safeUnit
                                );
                            })
                            ->implode('');
                    }),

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
                // Hapus 1 grup penuh = soft-delete semua satuan pada name + type yang sama
                DeleteAction::make()
                    ->visible(function (MasterItem $record): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        if (! ($user?->isAdmin() ?? false) || $record->trashed()) {
                            return false;
                        }

                        $groupItems = MasterItem::query()
                            ->where('name', $record->name)
                            ->where('type', $record->type)
                            ->withExists('items')
                            ->get();

                        return $groupItems->isNotEmpty()
                            && $groupItems->every(
                                fn (MasterItem $item): bool => ! (bool) $item->items_exists && $user->can('delete', $item)
                            );
                    })
                    ->using(function (MasterItem $record): bool {
                        $deletedCount = 0;

                        DB::transaction(function () use ($record, &$deletedCount): void {
                            $records = MasterItem::query()
                                ->where('name', $record->name)
                                ->where('type', $record->type)
                                ->withExists('items')
                                ->lockForUpdate()
                                ->get();

                            if ($records->contains(fn (MasterItem $item): bool => (bool) $item->items_exists)) {
                                Notification::make()
                                    ->title('Gagal menghapus baris')
                                    ->body("Salah satu satuan pada \"{$record->name} ({$record->type})\" sudah digunakan pada data barang.")
                                    ->danger()
                                    ->send();

                                return;
                            }

                            foreach ($records as $item) {
                                if ($item->delete()) {
                                    $deletedCount++;
                                }
                            }
                        });

                        if ($deletedCount > 0) {
                            Notification::make()
                                ->title('Baris dihapus')
                                ->body("{$deletedCount} satuan untuk \"{$record->name} ({$record->type})\" berhasil dipindahkan ke Data Terhapus.")
                                ->success()
                                ->send();

                            return true;
                        }

                        return false;
                    }),

                // Pulihkan semua satuan terhapus pada name + type yang sama
                RestoreAction::make()
                    ->visible(function (MasterItem $record): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        return $record->trashed() && ($user?->can('restore', $record) ?? false);
                    })
                    ->using(function (MasterItem $record): bool {
                        $restoredCount = 0;

                        DB::transaction(function () use ($record, &$restoredCount): void {
                            $trashedRecords = MasterItem::query()
                                ->onlyTrashed()
                                ->where('name', $record->name)
                                ->where('type', $record->type)
                                ->lockForUpdate()
                                ->get();

                            foreach ($trashedRecords as $item) {
                                if ($item->restore()) {
                                    $restoredCount++;
                                }
                            }
                        });

                        if ($restoredCount > 0) {
                            Notification::make()
                                ->title('Baris dipulihkan')
                                ->body("{$restoredCount} satuan untuk \"{$record->name} ({$record->type})\" berhasil dipulihkan.")
                                ->success()
                                ->send();

                            return true;
                        }

                        return false;
                    }),

                // Hapus permanen seluruh record terhapus pada name + type yang sama
                // Hapus permanen record terhapus pada name + type yang sama
                ForceDeleteAction::make()
                    ->visible(function (MasterItem $record): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        if (! ($user?->isAdmin() ?? false)) {
                            return false;
                        }

                        $trashedGroupRecords = MasterItem::query()
                            ->onlyTrashed()
                            ->where('name', $record->name)
                            ->where('type', $record->type)
                            ->withExists([
                                'items as all_items_exists' => fn (Builder $subQuery): Builder => $subQuery->withTrashed(),
                            ])
                            ->get();

                        return $trashedGroupRecords->isNotEmpty()
                            && $trashedGroupRecords->every(
                                fn (MasterItem $item): bool => ! (bool) $item->all_items_exists
                            );
                    })
                    ->using(function (MasterItem $record): bool {
                        $forceDeletedCount = 0;

                        DB::transaction(function () use ($record, &$forceDeletedCount): void {
                            $trashedGroupRecords = MasterItem::query()
                                ->onlyTrashed()
                                ->where('name', $record->name)
                                ->where('type', $record->type)
                                ->withExists([
                                    'items as all_items_exists' => fn (Builder $subQuery): Builder => $subQuery->withTrashed(),
                                ])
                                ->lockForUpdate()
                                ->get();

                            if ($trashedGroupRecords->isEmpty()) {
                                return;
                            }

                            if ($trashedGroupRecords->contains(fn (MasterItem $item): bool => (bool) $item->all_items_exists)) {
                                Notification::make()
                                    ->title('Gagal menghapus permanen')
                                    ->body("Salah satu satuan terhapus pada \"{$record->name} ({$record->type})\" masih memiliki riwayat data barang.")
                                    ->danger()
                                    ->send();

                                return;
                            }

                            foreach ($trashedGroupRecords as $item) {
                                if ($item->forceDelete()) {
                                    $forceDeletedCount++;
                                }
                            }
                        });

                        if ($forceDeletedCount > 0) {
                            Notification::make()
                                ->title('Dihapus permanen')
                                ->body("{$forceDeletedCount} satuan terhapus untuk \"{$record->name} ({$record->type})\" berhasil dihapus permanen.")
                                ->success()
                                ->send();

                            return true;
                        }

                        return false;
                    }),

                // Hapus 1 satuan saja pada name + type yang sama
                Action::make('deleteUnit')
                    ->label('Hapus Satuan')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->visible(function (MasterItem $record): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        if (! ($user?->isAdmin() ?? false) || $record->trashed()) {
                            return false;
                        }

                        return MasterItem::query()
                            ->where('name', $record->name)
                            ->where('type', $record->type)
                            ->whereDoesntHave('items')
                            ->exists();
                    })
                    ->schema(function (MasterItem $record): array {
                        /** @var User|null $user */
                        $user = Auth::user();

                        $availableUnits = MasterItem::query()
                            ->where('name', $record->name)
                            ->where('type', $record->type)
                            ->withCount('items')
                            ->orderBy('unit')
                            ->get()
                            ->filter(fn (MasterItem $item): bool => $item->items_count === 0 && ($user?->can('delete', $item) ?? false))
                            ->pluck('unit', 'id')
                            ->all();

                        return [
                            Select::make('master_item_id')
                                ->label('Pilih 1 Satuan yang Akan Dihapus')
                                ->options($availableUnits)
                                ->required()
                                ->helperText('Hanya satuan yang dipilih yang akan dihapus; satuan lain tetap dipertahankan.'),
                        ];
                    })
                    ->requiresConfirmation()
                    ->modalHeading(fn (MasterItem $record): string => "Hapus Satuan — {$record->name} ({$record->type})")
                    ->action(function (array $data, MasterItem $record): void {
                        DB::transaction(function () use ($data, $record): void {
                            /** @var MasterItem|null $target */
                            $target = MasterItem::query()
                                ->where('id', $data['master_item_id'])
                                ->where('name', $record->name)
                                ->where('type', $record->type)
                                ->withCount('items')
                                ->lockForUpdate()
                                ->first();

                            if (! $target) {
                                Notification::make()
                                    ->title('Satuan tidak ditemukan')
                                    ->danger()
                                    ->send();

                                return;
                            }

                            if ($target->items_count > 0) {
                                Notification::make()
                                    ->title('Gagal menghapus satuan')
                                    ->body("Satuan \"{$target->unit}\" sudah digunakan pada data barang.")
                                    ->danger()
                                    ->send();

                                return;
                            }

                            $deletedUnit = $target->unit;
                            $target->delete();

                            Notification::make()
                                ->title('Satuan dihapus')
                                ->body("Satuan \"{$deletedUnit}\" saja yang dihapus dari {$record->name} ({$record->type}).")
                                ->success()
                                ->send();
                        });
                    }),

                // Tambah 1 satuan baru pada name + type yang sama
                Action::make('addUnit')
                    ->label('Tambah Satuan')
                    ->icon('heroicon-o-plus')
                    ->color('success')
                    ->visible(function (MasterItem $record): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        return ! $record->trashed() && ($user?->can('create', MasterItem::class) ?? false);
                    })
                    ->modalHeading(fn (MasterItem $record): string => "Tambah Satuan — {$record->name} ({$record->type})")
                    ->schema([
                        TextInput::make('unit')
                            ->label('Satuan Baru')
                            ->placeholder('Contoh: rim, lembar, box, pcs')
                            ->required()
                            ->maxLength(100),
                    ])
                    ->action(function (array $data, MasterItem $record): void {
                        $newUnit = trim((string) $data['unit']);

                        if ($newUnit === '') {
                            Notification::make()
                                ->title('Satuan tidak valid')
                                ->body('Nama satuan tidak boleh kosong.')
                                ->danger()
                                ->send();

                            return;
                        }

                        DB::transaction(function () use ($newUnit, $record): void {
                            $exists = MasterItem::query()
                                ->withTrashed()
                                ->where('name', $record->name)
                                ->where('type', $record->type)
                                ->whereRaw('LOWER(TRIM(unit)) = ?', [mb_strtolower($newUnit)])
                                ->lockForUpdate()
                                ->exists();

                            if ($exists) {
                                Notification::make()
                                    ->title('Satuan sudah ada')
                                    ->body("Satuan \"{$newUnit}\" sudah terdaftar untuk {$record->name} ({$record->type}).")
                                    ->warning()
                                    ->send();

                                return;
                            }

                            MasterItem::query()->create([
                                'name' => $record->name,
                                'type' => $record->type,
                                'unit' => $newUnit,
                            ]);

                            Notification::make()
                                ->title('Satuan ditambahkan')
                                ->body("Satuan \"{$newUnit}\" berhasil ditambahkan ke {$record->name} ({$record->type}).")
                                ->success()
                                ->send();
                        });
                    }),
            ])
            ->toolbarActions([]);
    }
}
