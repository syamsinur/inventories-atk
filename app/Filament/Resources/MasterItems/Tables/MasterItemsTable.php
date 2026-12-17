<?php

namespace App\Filament\Resources\MasterItems\Tables;

use App\Models\MasterItem;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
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
    public static function configure(Table $table): Table
    {
        return $table
            ->recordUrl(null)
            ->modifyQueryUsing(function (Builder $query): Builder {
                // Ambil 1 ID perwakilan (terkecil) untuk tiap pasangan name + type
                // Ikuti kondisi soft-delete aktif/terhapus agar TrashedFilter tetap akurat
                $representativeIds = MasterItem::query()
                    ->select(DB::raw('MIN(id) as id'))
                    ->groupBy('name', 'type')
                    ->pluck('id');

                return $query
                    ->whereIn('id', $representativeIds)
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
                    ->state(function (MasterItem $record): string {
                        $unitColors = [
                            'rim' => [
                                'bg' => '#dcfce7',
                                'text' => '#166534',
                                'border' => '#86efac',
                            ],
                            'lembar' => [
                                'bg' => '#e0f2fe',
                                'text' => '#075985',
                                'border' => '#7dd3fc',
                            ],
                            'pak' => [
                                'bg' => '#fef3c7',
                                'text' => '#92400e',
                                'border' => '#fcd34d',
                            ],
                            'pack' => [
                                'bg' => '#fef3c7',
                                'text' => '#92400e',
                                'border' => '#fcd34d',
                            ],
                            'box' => [
                                'bg' => '#ede9fe',
                                'text' => '#5b21b6',
                                'border' => '#c4b5fd',
                            ],
                            'dus' => [
                                'bg' => '#ffe4e6',
                                'text' => '#9f1239',
                                'border' => '#fda4af',
                            ],
                            'pcs' => [
                                'bg' => '#f1f5f9',
                                'text' => '#334155',
                                'border' => '#cbd5e1',
                            ],
                        ];

                        $defaultColor = [
                            'bg' => '#f3f4f6',
                            'text' => '#374151',
                            'border' => '#d1d5db',
                        ];

                        $units = MasterItem::query()
                            ->where('name', $record->name)
                            ->where('type', $record->type)
                            ->orderBy('unit')
                            ->pluck('unit')
                            ->map(fn (?string $unit): string => trim((string) $unit))
                            ->filter()
                            ->unique()
                            ->values();

                        if ($units->isEmpty()) {
                            $units = collect([(string) $record->unit]);
                        }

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
                TrashedFilter::make(),
            ])
            ->recordActionsColumnLabel(new HtmlString('<span style="display: block; width: 100%; text-align: center;">Aksi</span>'))
            ->recordActions([
                // EditAction::make()
                //     ->visible(fn (MasterItem $record): bool => ! $record->trashed() && (auth()->user()?->can('update', $record) ?? false)),
                DeleteAction::make()
                    ->visible(fn (MasterItem $record): bool => auth()->user()?->can('delete', $record) ?? false),
                RestoreAction::make()
                    ->visible(fn (MasterItem $record): bool => $record->trashed() && (auth()->user()?->can('restore', $record) ?? false)),
                ForceDeleteAction::make()
                    ->visible(fn (MasterItem $record): bool => auth()->user()?->can('forceDelete', $record) ?? false),
                Action::make('deleteUnit')
                    ->label('Hapus Satuan')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->visible(fn (MasterItem $record): bool => ! $record->trashed() && (auth()->user()?->can('delete', $record) ?? false))
                    ->schema(function (MasterItem $record): array {
                        $availableUnits = MasterItem::query()
                            ->where('name', $record->name)
                            ->where('type', $record->type)
                            ->withCount('items')
                            ->orderBy('unit')
                            ->get()
                            ->filter(fn (MasterItem $item): bool => $item->items_count === 0 && (auth()->user()?->can('delete', $item) ?? false))
                            ->pluck('unit', 'id')
                            ->all();

                        return [
                            Select::make('master_item_id')
                                ->label('Pilih Satuan yang Akan Dihapus')
                                ->options($availableUnits)
                                ->required()
                                ->helperText('Hanya satuan yang belum dipakai di data barang yang bisa dihapus.'),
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
                                ->body("Satuan \"{$deletedUnit}\" berhasil dihapus.")
                                ->success()
                                ->send();
                        });
                    }),
                    Action::make('addUnit')
                        ->label('Tambah Satuan')
                        ->icon('heroicon-o-plus')
                        ->color('success')
                        ->visible(fn (MasterItem $record): bool => ! $record->trashed() && (auth()->user()?->can('create', MasterItem::class) ?? false))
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
                                // Cek apakah satuan yang sama (case-insensitive) sudah ada pada name + type ini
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
