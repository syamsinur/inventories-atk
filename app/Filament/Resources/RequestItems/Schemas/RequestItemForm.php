<?php

namespace App\Filament\Resources\RequestItems\Schemas;

use App\Models\DetailRequest;
use App\Models\Item;
use App\Models\MasterItem;
use App\Models\RequestItem;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Exists;

class RequestItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code_request')
                    ->label('Kode Permintaan')
                    ->disabled()
                    ->dehydrated(false)
                    ->hiddenOn('create'),
                DatePicker::make('requested_date')
                    ->label('Tanggal Kebutuhan')
                    ->helperText('Pilih hari ini jika dibutuhkan segera, atau pilih tanggal mendatang untuk menjadwalkan permintaan.')
                    ->displayFormat('d M Y')
                    ->default(fn () => today())
                    // Cegah penjadwalan mundur saat buat baru, tanpa memblokir edit permintaan pending yang sudah lewat tanggal.
                    ->minDate(fn (?RequestItem $record) => $record?->requested_date !== null && $record->requested_date->lt(today())
                        ? $record->requested_date
                        : today()
                    )
                    ->required(),
                Repeater::make('details')
                    ->label('Barang Diminta')
                    ->helperText('Barang yang sama tidak dapat dipilih dua kali dalam satu permintaan, ubah kolom Jumlah jika ingin menambah.')
                    ->relationship(
                        'details',
                        modifyQueryUsing: fn (Builder $query): Builder => $query->with('item.master_item'),
                    )
                    ->columnSpanFull()
                    ->schema([
                        Select::make('name')
                            ->label('Nama Barang')
                            ->options(fn () => MasterItem::query()
                                ->whereHas('items')
                                ->distinct()
                                ->orderBy('name')
                                ->pluck('name', 'name')
                            )
                            ->searchable()
                            ->live()
                            ->dehydrated(false)
                            ->afterStateHydrated(function (Select $component, ?string $state, ?DetailRequest $record): void {
                                $masterName = $record?->item?->master_item?->name;

                                if (blank($state) && filled($masterName)) {
                                    $component->state($masterName);
                                }
                            })
                            ->afterStateUpdated(fn (Set $set): mixed => $set('item_id', null))
                            ->required(),
                        Select::make('item_id')
                            ->label('Jenis Barang')
                            ->options(function (Get $get, Select $component) {
                                $name = $get('name');

                                if (blank($name)) {
                                    return [];
                                }

                                $repeater = $component->getParentRepeater();
                                $currentValue = $component->getRawState();

                                $selectedSiblingIds = $repeater
                                    ? collect($repeater->getRawState())
                                        ->pluck('item_id')
                                        ->filter(fn (mixed $id): bool => filled($id) && (string) $id !== (string) $currentValue)
                                        ->map(fn (mixed $id): int => (int) $id)
                                        ->all()
                                    : [];

                                return Item::query()
                                    ->with('master_item')
                                    ->whereHas('master_item', fn (Builder $query): Builder => $query->where('name', $name))
                                    ->get()
                                    ->sortBy(fn (Item $item): string => "{$item->master_item?->type}-{$item->master_item?->unit}")
                                    ->mapWithKeys(function (Item $item) use ($selectedSiblingIds): array {
                                        $label = "{$item->master_item?->type} ({$item->master_item?->unit}) - Stok: {$item->stock}";

                                        if ((int) $item->stock <= 0) {
                                            $label .= ' (Stok habis)';
                                        } elseif (in_array($item->id, $selectedSiblingIds, true)) {
                                            $label .= ' (Sudah dipilih)';
                                        }

                                        return [$item->id => $label];
                                    });
                            })
                            ->searchable()
                            ->live()
                            ->distinct()
                            ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                            // merge: true agar penonaktifan item duplikat sibling pada baris di atas tetap dipertahankan.
                            ->disableOptionWhen(fn (string $label): bool => str_contains($label, '(Stok habis)'), merge: true)
                            ->exists(
                                table: 'items',
                                column: 'id',
                                modifyRuleUsing: fn (Exists $rule): Exists => $rule->whereNull('deleted_at'),
                            )
                            ->disabled(fn (Get $get): bool => blank($get('name')))
                            ->required(),
                        TextInput::make('qty')
                            ->label('Jumlah')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(fn (Get $get): ?int => filled($get('item_id'))
                                ? (int) Item::query()->whereKey($get('item_id'))->value('stock')
                                : null
                            )
                            ->validationMessages([
                                'max' => 'Jumlah melebihi stok yang tersedia (:max).',
                            ])
                            ->default(1)
                            ->extraInputAttributes([
                                'min' => 1,
                                'onkeydown' => "if (['-', '+', 'e', 'E', '.', ','].includes(event.key)) event.preventDefault();",
                                'oninput' => "if (this.value !== '' && Number(this.value) < 1) this.value = 1;",
                            ])
                            ->required(),
                    ])
                    ->columns(3)
                    ->minItems(1),
                Textarea::make('keperluan')
                    ->label('Keperluan')
                    ->rows(3)
                    ->columnSpanFull()
                    ->required(),
            ]);
    }
}
