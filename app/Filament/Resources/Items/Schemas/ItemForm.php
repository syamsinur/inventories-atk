<?php

namespace App\Filament\Resources\Items\Schemas;

use App\Models\Item;
use App\Models\MasterItem;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class ItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('name')
                    ->label('Nama Barang')
                    ->options(
                        fn(?Item $record) => MasterItem::query()
                            ->when(
                                $record?->master_item?->trashed(),
                                fn(Builder $query): Builder => $query->withTrashed(),
                            )
                            ->distinct()
                            ->orderBy('name')
                            ->pluck('name', 'name')
                    )
                    ->searchable()
                    ->live()
                    ->dehydrated(false)
                    // Identitas barang dikunci saat edit agar riwayat stok dan permintaan tetap konsisten.
                    ->disabledOn('edit')
                    ->afterStateHydrated(function (Select $component, ?string $state, ?Item $record): void {
                        if (blank($state) && $record?->master_item) {
                            $component->state($record->master_item->name);
                        }
                    })
                    ->afterStateUpdated(fn(Set $set) => $set('master_items_id', null))
                    ->required(),

                Select::make('master_items_id')
                    ->label('Jenis Barang')
                    ->options(function (Get $get, ?Item $record): array {
                        $name = $get('name');

                        if (blank($name)) {
                            return [];
                        }

                        return MasterItem::query()
                            ->where('name', $name)
                            ->where(function (Builder $query) use ($record): void {
                                $query->whereNull('deleted_at');

                                if ($record?->master_items_id) {
                                    $query->orWhere('id', $record->master_items_id);
                                }
                            })
                            ->withExists([
                                'items as active_item_exists' => fn(Builder $subQuery): Builder => $subQuery
                                    ->when($record !== null, fn(Builder $q): Builder => $q->whereKeyNot($record->getKey())),
                                'items as trashed_item_exists' => fn(Builder $subQuery): Builder => $subQuery
                                    ->onlyTrashed()
                                    ->when($record !== null, fn(Builder $q): Builder => $q->whereKeyNot($record->getKey())),
                            ])
                            ->orderBy('type')
                            ->orderBy('unit')
                            ->get()
                            ->mapWithKeys(function (MasterItem $item): array {
                                $label = "{$item->type} - {$item->unit}";

                                if ($item->trashed()) {
                                    $label .= ' (Terhapus)';
                                } elseif ((bool) $item->active_item_exists) {
                                    $label .= ' (Sudah terdaftar)';
                                } elseif ((bool) $item->trashed_item_exists) {
                                    $label .= ' (Di Data Terhapus)';
                                }

                                return [$item->id => $label];
                            })
                            ->all();
                    })
                    ->searchable()
                    ->disableOptionWhen(fn(string $label): bool => str_contains($label, '(Sudah terdaftar)') || str_contains($label, '(Di Data Terhapus)'))
                    ->disabled(fn(Get $get, string $operation): bool => $operation === 'edit' || blank($get('name')))
                    ->dehydrated(fn(string $operation): bool => $operation === 'create')
                    ->required(),

                TextInput::make('stock')
                    ->label('Stok')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->default(0)
                    ->extraInputAttributes([
                        'min' => 0,
                        'step' => 1,
                        'onkeydown' => "if (['-', '+', 'e', 'E', '.', ','].includes(event.key)) event.preventDefault();",
                        'oninput' => "if (this.value !== '' && Number(this.value) < 0) this.value = 0;",
                    ])
                    ->required(),
            ])
            ->columns(1);
    }
}
