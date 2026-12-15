<?php

namespace App\Filament\Resources\RequestItems\Schemas;

use App\Models\Item;
use App\Models\MasterItem;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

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
                Hidden::make('user_id')
                    ->default(1)
                    ->required(),
                Repeater::make('details')
                    ->label('Barang Diminta')
                    ->relationship('details')
                    ->columnSpanFull()
                    ->schema([
                        Select::make('name')
                            ->label('Nama Barang')
                            ->options(fn () => MasterItem::query()
                                ->whereHas('items')
                                ->orderBy('name')
                                ->pluck('name', 'name')
                                ->unique()
                            )
                            ->searchable()
                            ->live()
                            ->dehydrated(false)
                            ->afterStateHydrated(function (Select $component, ?string $state, $record): void {
                                if (blank($state) && $record?->master_item) {
                                    $component->state($record->master_item->name); // set value select
                                }
                            })
                            ->afterStateUpdated(fn (Set $set) => $set('type', null)) // set type null jika isi form di update
                            ->required(),
                        Select::make('item_id')
                            ->label('Jenis Barang')
                            ->options(function (Get $get) {
                                $name = $get('name');

                                if (blank($name)) {
                                    return [];
                                }

                                return Item::query()
                                    ->with('master_item')
                                    ->whereHas('master_item', fn ($q) => $q->where('name', $name))
                                    ->get()
                                    ->mapWithKeys(fn (Item $item) => [
                                        $item->id => "{$item->master_item->type} ({$item->master_item->unit}) - Stok: {$item->stock}"
                                    ]);
                            })
                            ->searchable()
                            ->live()
                            ->disabled(fn (Get $get): bool => blank($get('name'))) // disable ketika name belum diset
                            ->required(),
                        TextInput::make('qty')
                            ->label('Jumlah')
                            ->numeric()
                            ->default(1)
                            ->extraInputAttributes([
                                'min' => 1,
                                'onkeydown' => "if (['-', 'e', 'E'].includes(event.key)) event.preventDefault();",
                                'oninput' => "if (this.value !== '' && Number(this.value) < 0) this.value = 0;",
                            ])
                            ->required(),
                    ])
                    ->columns(3)
                    ->minItems(1),
                TextInput::make('keperluan')
                ->label('Keperluan')
                ->required(),

                Hidden::make('rejected_reason')
                    ->label('Alasan Penolakan')
                    ->default(null),

                Hidden::make('status')
                    ->default('pending'),
            ]);
    }
}
