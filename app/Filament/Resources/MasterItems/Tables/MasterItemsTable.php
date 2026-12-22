<?php

namespace App\Filament\Resources\MasterItems\Tables;

use App\Models\MasterItem;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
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

class MasterItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->recordUrl(null)
            ->extraAttributes(['class' => 'table-toolbar-split'])
            ->searchPlaceholder('Cari nama, jenis, atau satuan...')
            ->filtersTriggerAction(fn (Action $action): Action => $action->button()->label('Filter'))
            ->modifyQueryUsing(function (Builder $query): Builder {
                $tableName = $query->getModel()->getTable();
                $sameDeletedState = "(({$tableName}.deleted_at IS NULL AND u.deleted_at IS NULL) OR ({$tableName}.deleted_at IS NOT NULL AND u.deleted_at IS NOT NULL))";

                // Hitung agregasi satuan dan status relasi dalam 1 query agar tabel bebas N+1 query.
                return $query
                    ->selectRaw("
                        {$tableName}.*,
                        (
                            SELECT GROUP_CONCAT(DISTINCT TRIM(u.unit) ORDER BY u.unit SEPARATOR '|||')
                            FROM {$tableName} AS u
                            WHERE u.name = {$tableName}.name
                              AND u.type = {$tableName}.type
                              AND {$sameDeletedState}
                        ) AS group_units,
                        (
                            SELECT COUNT(*)
                            FROM {$tableName} AS u
                            WHERE u.name = {$tableName}.name
                              AND u.type = {$tableName}.type
                              AND {$sameDeletedState}
                        ) AS group_units_count,
                        (
                            SELECT COUNT(*)
                            FROM {$tableName} AS u
                            WHERE u.name = {$tableName}.name
                              AND u.type = {$tableName}.type
                              AND u.deleted_at IS NULL
                              AND NOT EXISTS (
                                  SELECT 1
                                  FROM items AS i
                                  WHERE i.master_items_id = u.id
                                    AND i.deleted_at IS NULL
                              )
                        ) AS group_deletable_units_count,
                        EXISTS (
                            SELECT 1
                            FROM {$tableName} AS u
                            INNER JOIN items AS i ON i.master_items_id = u.id
                            WHERE u.name = {$tableName}.name
                              AND u.type = {$tableName}.type
                              AND u.deleted_at IS NOT NULL
                        ) AS group_has_any_items
                    ")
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
                    ");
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
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $tableName = $query->getModel()->getTable();

                        return $query->whereRaw(
                            "EXISTS (
                                SELECT 1
                                FROM {$tableName} AS u_search
                                WHERE u_search.name = {$tableName}.name
                                  AND u_search.type = {$tableName}.type
                                  AND (({$tableName}.deleted_at IS NULL AND u_search.deleted_at IS NULL) OR ({$tableName}.deleted_at IS NOT NULL AND u_search.deleted_at IS NOT NULL))
                                  AND u_search.unit LIKE ?
                            )",
                            ["%{$search}%"]
                        );
                    })
                    ->state(function (MasterItem $record): string {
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

                        $rawGroupUnits = $record->getAttribute('group_units');
                        $units = is_string($rawGroupUnits) && $rawGroupUnits !== ''
                            ? collect(explode('|||', $rawGroupUnits))
                            : collect([$record->unit]);

                        return $units
                            ->map(fn (?string $unit): string => trim((string) $unit))
                            ->filter()
                            ->unique()
                            ->values()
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
                SelectFilter::make('unit_filter')
                    ->label('Satuan')
                    ->placeholder('Semua Satuan')
                    ->searchable()
                    ->options(fn (): array => MasterItem::query()
                        ->withTrashed()
                        ->orderBy('unit')
                        ->pluck('unit')
                        ->map(fn (?string $unit): string => trim((string) $unit))
                        ->filter()
                        ->unique(fn (string $unit): string => mb_strtolower($unit))
                        ->mapWithKeys(fn (string $unit): array => [$unit => $unit])
                        ->all()
                    )
                    ->query(function (Builder $query, array $data): Builder {
                        $unit = trim((string) ($data['value'] ?? ''));

                        if ($unit === '') {
                            return $query;
                        }

                        $tableName = $query->getModel()->getTable();

                        return $query->whereRaw(
                            "EXISTS (
                                SELECT 1
                                FROM {$tableName} AS u_filter
                                WHERE u_filter.name = {$tableName}.name
                                  AND u_filter.type = {$tableName}.type
                                  AND (({$tableName}.deleted_at IS NULL AND u_filter.deleted_at IS NULL) OR ({$tableName}.deleted_at IS NOT NULL AND u_filter.deleted_at IS NOT NULL))
                                  AND LOWER(TRIM(u_filter.unit)) = ?
                            )",
                            [mb_strtolower($unit)]
                        );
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
                ActionGroup::make([
                    // Ubah nama dan jenis seluruh satuan pada grup name + type yang sama secara atomik.
                    Action::make('editGroup')
                        ->label('Ubah Nama & Jenis')
                        ->icon('heroicon-o-pencil-square')
                        ->color('warning')
                    ->visible(function (?MasterItem $record): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        return $record !== null && ! $record->trashed() && ($user?->can('update', $record) ?? false);
                    })
                    ->modalHeading(fn (MasterItem $record): string => "Ubah Master Barang — {$record->name} ({$record->type})")
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Barang')
                            ->default(fn (MasterItem $record): string => $record->name)
                            ->maxLength(255)
                            ->dehydrateStateUsing(fn (?string $state): ?string => $state !== null ? trim($state) : null)
                            ->required(),
                        TextInput::make('type')
                            ->label('Jenis Barang')
                            ->default(fn (MasterItem $record): string => $record->type)
                            ->maxLength(255)
                            ->dehydrateStateUsing(fn (?string $state): ?string => $state !== null ? trim($state) : null)
                            ->required(),
                    ])
                    ->action(function (array $data, MasterItem $record): void {
                        /** @var User|null $user */
                        $user = Auth::user();
                        abort_unless($user?->can('update', $record) ?? false, 403);

                        $newName = trim((string) ($data['name'] ?? ''));
                        $newType = trim((string) ($data['type'] ?? ''));

                        if ($newName === '' || $newType === '') {
                            Notification::make()
                                ->title('Data tidak valid')
                                ->body('Nama barang dan jenis barang tidak boleh kosong.')
                                ->danger()
                                ->send();

                            return;
                        }

                        if ($newName === $record->name && $newType === $record->type) {
                            Notification::make()
                                ->title('Tidak ada perubahan')
                                ->body('Nama dan jenis barang masih sama.')
                                ->info()
                                ->send();

                            return;
                        }

                        DB::transaction(function () use ($record, $newName, $newType): void {
                            $groupRecords = MasterItem::query()
                                ->withTrashed()
                                ->where('name', $record->name)
                                ->where('type', $record->type)
                                ->lockForUpdate()
                                ->get();

                            if ($groupRecords->isEmpty()) {
                                return;
                            }

                            $groupIds = $groupRecords->pluck('id')->all();

                            // Cegah duplikasi kombinasi nama + jenis milik grup lain (termasuk yang terhapus).
                            $conflictExists = MasterItem::query()
                                ->withTrashed()
                                ->whereNotIn('id', $groupIds)
                                ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($newName)])
                                ->whereRaw('LOWER(TRIM(type)) = ?', [mb_strtolower($newType)])
                                ->lockForUpdate()
                                ->exists();

                            if ($conflictExists) {
                                Notification::make()
                                    ->title('Gagal memperbarui')
                                    ->body("Master barang \"{$newName} ({$newType})\" sudah terdaftar.")
                                    ->warning()
                                    ->send();

                                return;
                            }

                            MasterItem::query()
                                ->withTrashed()
                                ->whereIn('id', $groupIds)
                                ->update([
                                    'name' => $newName,
                                    'type' => $newType,
                                ]);

                            Notification::make()
                                ->title('Master barang diperbarui')
                                ->body("Nama dan jenis barang \"{$record->name} ({$record->type})\" berhasil diubah menjadi \"{$newName} ({$newType})\".")
                                ->success()
                                ->send();
                        });
                    }),

                // Tambah 1 satuan baru pada name + type yang sama.
                Action::make('addUnit')
                    ->label('Tambah Satuan')
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->visible(function (?MasterItem $record): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        return $record !== null && ! $record->trashed() && ($user?->can('create', MasterItem::class) ?? false);
                    })
                    ->modalHeading(fn (MasterItem $record): string => "Tambah Satuan — {$record->name} ({$record->type})")
                    ->schema([
                        TextInput::make('unit')
                            ->label('Satuan Baru')
                            ->placeholder('Contoh: Rim, Lembar, Box, Pcs')
                            ->required()
                            ->maxLength(100),
                    ])
                    ->action(function (array $data, MasterItem $record): void {
                        /** @var User|null $user */
                        $user = Auth::user();

                        abort_unless($user?->can('create', MasterItem::class) ?? false, 403);

                        $newUnit = trim((string) ($data['unit'] ?? ''));

                        if ($newUnit === '') {
                            Notification::make()
                                ->title('Satuan tidak valid')
                                ->body('Nama satuan tidak boleh kosong.')
                                ->danger()
                                ->send();

                            return;
                        }

                        DB::transaction(function () use ($newUnit, $record): void {
                            $existing = MasterItem::query()
                                ->withTrashed()
                                ->where('name', $record->name)
                                ->where('type', $record->type)
                                ->whereRaw('LOWER(TRIM(unit)) = ?', [mb_strtolower($newUnit)])
                                ->lockForUpdate()
                                ->first();

                            if ($existing !== null) {
                                if ($existing->trashed()) {
                                    Notification::make()
                                        ->title('Satuan ada di Data Terhapus')
                                        ->body("Satuan \"{$newUnit}\" untuk {$record->name} ({$record->type}) berada di Data Terhapus. Silakan pulihkan melalui filter Status Data.")
                                        ->warning()
                                        ->send();
                                } else {
                                    Notification::make()
                                        ->title('Satuan sudah ada')
                                        ->body("Satuan \"{$newUnit}\" sudah terdaftar untuk {$record->name} ({$record->type}).")
                                        ->warning()
                                        ->send();
                                }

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

                // Ubah nama 1 satuan pada grup aktif (berguna untuk memperbaiki typo walau sudah dipakai di Daftar Barang).
                Action::make('editUnit')
                    ->label('Ubah Satuan')
                    ->icon('heroicon-o-tag')
                    ->color('info')
                    ->visible(function (?MasterItem $record): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        return $record !== null && ! $record->trashed() && ($user?->can('update', $record) ?? false);
                    })
                    ->modalHeading(fn (MasterItem $record): string => "Ubah Satuan — {$record->name} ({$record->type})")
                    ->schema(function (MasterItem $record): array {
                        $activeUnits = MasterItem::query()
                            ->where('name', $record->name)
                            ->where('type', $record->type)
                            ->orderBy('unit')
                            ->pluck('unit', 'id')
                            ->all();

                        $defaultId = count($activeUnits) === 1 ? array_key_first($activeUnits) : null;

                        return [
                            Select::make('master_item_id')
                                ->label('Pilih Satuan yang Akan Diubah')
                                ->options($activeUnits)
                                ->default($defaultId)
                                ->required(),
                            TextInput::make('unit')
                                ->label('Nama Satuan Baru')
                                ->placeholder('Contoh: Rim, Pak, Box, Pcs')
                                ->maxLength(100)
                                ->dehydrateStateUsing(fn (?string $state): ?string => $state !== null ? trim($state) : null)
                                ->required(),
                        ];
                    })
                    ->action(function (array $data, MasterItem $record): void {
                        /** @var User|null $user */
                        $user = Auth::user();

                        abort_unless($user?->can('update', $record) ?? false, 403);

                        $newUnit = trim((string) ($data['unit'] ?? ''));

                        if ($newUnit === '') {
                            Notification::make()
                                ->title('Satuan tidak valid')
                                ->body('Nama satuan baru tidak boleh kosong.')
                                ->danger()
                                ->send();

                            return;
                        }

                        DB::transaction(function () use ($data, $record, $newUnit): void {
                            /** @var MasterItem|null $target */
                            $target = MasterItem::query()
                                ->where('id', $data['master_item_id'])
                                ->where('name', $record->name)
                                ->where('type', $record->type)
                                ->lockForUpdate()
                                ->first();

                            if ($target === null) {
                                Notification::make()
                                    ->title('Satuan tidak ditemukan')
                                    ->danger()
                                    ->send();

                                return;
                            }

                            if ($target->unit === $newUnit) {
                                Notification::make()
                                    ->title('Tidak ada perubahan')
                                    ->body('Nama satuan masih sama.')
                                    ->info()
                                    ->send();

                                return;
                            }

                            $conflict = MasterItem::query()
                                ->withTrashed()
                                ->where('name', $record->name)
                                ->where('type', $record->type)
                                ->whereKeyNot($target->getKey())
                                ->whereRaw('LOWER(TRIM(unit)) = ?', [mb_strtolower($newUnit)])
                                ->lockForUpdate()
                                ->first();

                            if ($conflict !== null) {
                                if ($conflict->trashed()) {
                                    Notification::make()
                                        ->title('Satuan ada di Data Terhapus')
                                        ->body("Satuan \"{$newUnit}\" sudah ada di Data Terhapus untuk {$record->name} ({$record->type}).")
                                        ->warning()
                                        ->send();
                                } else {
                                    Notification::make()
                                        ->title('Satuan sudah ada')
                                        ->body("Satuan \"{$newUnit}\" sudah terdaftar untuk {$record->name} ({$record->type}).")
                                        ->warning()
                                        ->send();
                                }

                                return;
                            }

                            $oldUnit = $target->unit;
                            $target->update(['unit' => $newUnit]);

                            Notification::make()
                                ->title('Satuan diperbarui')
                                ->body("Satuan \"{$oldUnit}\" berhasil diubah menjadi \"{$newUnit}\".")
                                ->success()
                                ->send();
                        });
                    }),

                // Hapus 1 satuan saja (hanya tampil jika grup memiliki > 1 satuan aktif).
                Action::make('deleteUnit')
                    ->label('Hapus 1 Satuan')
                    ->icon('heroicon-o-minus-circle')
                    ->color('danger')
                    ->visible(function (?MasterItem $record): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        if ($record === null || ! ($user?->isAdmin() ?? false) || $record->trashed()) {
                            return false;
                        }

                        if (array_key_exists('group_units_count', $record->getAttributes()) && array_key_exists('group_deletable_units_count', $record->getAttributes())) {
                            return (int) $record->getAttribute('group_units_count') > 1
                                && (int) $record->getAttribute('group_deletable_units_count') > 0;
                        }

                        $groupQuery = MasterItem::query()
                            ->where('name', $record->name)
                            ->where('type', $record->type);

                        return (clone $groupQuery)->count() > 1
                            && (clone $groupQuery)->whereDoesntHave('items')->exists();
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
                        /** @var User|null $user */
                        $user = Auth::user();
                        abort_unless($user?->isAdmin() ?? false, 403);

                        DB::transaction(function () use ($data, $record, $user): void {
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

                            if ($target->items_count > 0 || ! $user->can('delete', $target)) {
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
                                ->body("Satuan \"{$deletedUnit}\" berhasil dihapus dari {$record->name} ({$record->type}).")
                                ->success()
                                ->send();
                        });
                    }),

                // Hapus 1 grup penuh = soft-delete semua satuan pada name + type yang sama.
                DeleteAction::make()
                    ->label('Hapus Barang')
                    ->icon('heroicon-o-trash')
                    ->successNotification(null)
                    ->visible(function (?MasterItem $record): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        if ($record === null || ! ($user?->isAdmin() ?? false) || $record->trashed()) {
                            return false;
                        }

                        if (array_key_exists('group_units_count', $record->getAttributes()) && array_key_exists('group_deletable_units_count', $record->getAttributes())) {
                            $unitCount = (int) $record->getAttribute('group_units_count');

                            return $unitCount > 0 && (int) $record->getAttribute('group_deletable_units_count') === $unitCount;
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
                                ->body("\"{$record->name} ({$record->type})\" ({$deletedCount} satuan) berhasil dipindahkan ke Data Terhapus.")
                                ->success()
                                ->send();

                            return true;
                        }

                        return false;
                    }),

                // Pulihkan semua satuan terhapus pada name + type yang sama.
                RestoreAction::make()
                    ->label('Pulihkan')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->successNotification(null)
                    ->visible(function (?MasterItem $record): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        return $record !== null && $record->trashed() && ($user?->can('restore', $record) ?? false);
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
                                ->body("\"{$record->name} ({$record->type})\" ({$restoredCount} satuan) berhasil dipulihkan.")
                                ->success()
                                ->send();

                            return true;
                        }

                        return false;
                    }),

                // Hapus permanen seluruh record terhapus pada name + type yang sama.
                ForceDeleteAction::make()
                    ->label('Hapus Permanen')
                    ->icon('heroicon-o-trash')
                    ->successNotification(null)
                    ->visible(function (?MasterItem $record): bool {
                        /** @var User|null $user */
                        $user = Auth::user();

                        if ($record === null || ! ($user?->isAdmin() ?? false) || ! $record->trashed()) {
                            return false;
                        }

                        if (array_key_exists('group_has_any_items', $record->getAttributes())) {
                            return ! (bool) $record->getAttribute('group_has_any_items');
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
                                fn (MasterItem $item): bool => $user->can('forceDelete', $item)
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
                                ->body("\"{$record->name} ({$record->type})\" ({$forceDeletedCount} satuan terhapus) berhasil dihapus permanen.")
                                ->success()
                                ->send();

                            return true;
                        }

                        return false;
                    }),
                ])
                    ->label('Kelola')
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->size('sm')
                    ->color('gray')
                    ->button(),
            ])
            ->toolbarActions([]);
    }
}
