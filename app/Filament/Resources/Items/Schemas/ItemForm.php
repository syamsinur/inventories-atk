<?php

namespace App\Filament\Resources\Items\Schemas;

use App\Models\MasterItem;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class ItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('name')
                    ->label('Nama Barang')
                    ->options(fn () => MasterItem::query()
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
                    ->afterStateUpdated(fn (Set $set) => $set('master_items_id', null)) // set master_items_id null jika isi form di update
                    ->required(),
                Select::make('master_items_id')
                    ->label('Jenis Barang')
                    ->options(function (Get $get) {
                        $name = $get('name'); // get name dari field name di atas

                        if (blank($name)) {
                            return [];
                        }

                        return MasterItem::query()
                            ->where('name', $name)
                            ->orderBy('type')
                            ->orderBy('unit')
                            ->get()
                            ->mapWithKeys(fn (MasterItem $item) => [
                                $item->id => "{$item->type} - {$item->unit}",
                            ]);
                    })
                    ->searchable()
                    ->unique(table: 'items', column: 'master_items_id', ignoreRecord: true)
                    ->validationMessages([
                        'unique' => 'Barang ini sudah terdaftar di Daftar Barang atau berada di Data Terhapus. Silakan pulihkan dari filter Data Terhapus.',
                    ])
                    ->disabled(fn (Get $get): bool => blank($get('name'))) // disable ketika name belum diset
                    ->required(),
                TextInput::make('stock')
                    ->label('Stok')
                    ->numeric()
                    ->default(0)
                    ->required(),
            ])
            ->columns(1);
    }
}
