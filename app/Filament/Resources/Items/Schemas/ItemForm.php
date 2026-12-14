<?php

namespace App\Filament\Resources\Items\Schemas;

use App\Models\MasterItem;
use Filament\Forms\Components\Hidden;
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
                    ->afterStateHydrated(function (Set $set): void {
                        $set('type', null);
                        $set('master_items_id', null);
                    })
                    ->required(),
                Select::make('type')
                    ->label('Jenis Barang')
                    ->options(function (Get $get) {
                        $name = $get('name');

                        if (blank($name)) {
                            return [];
                        }

                        return MasterItem::query()
                            ->where('name', $name)
                            ->orderBy('type')
                            ->pluck('type', 'type');
                    })
                    ->searchable()
                    ->live()
                    ->disabled(fn (Get $get): bool => blank($get('name'))) // disable when name not set
                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                        $name = $get('name');

                        // set master items id
                        if (blank($name) || blank($state)) {
                            $set('master_items_id', null);
                            return;
                        }
                        $masterId = MasterItem::query()
                            ->where('name', $name)
                            ->where('type', $state)
                            ->value('id');

                        $set('master_items_id', $masterId);
                    })
                    ->required(),
                Hidden::make('master_items_id')
                    ->required(),
                TextInput::make('unit')
                    ->label('Satuan')
                    ->required(),

                TextInput::make('stock')
                    ->label('Stok')
                    ->numeric()
                    ->default(0)
                    ->required(),

                Hidden::make('status')
                    ->default('wait'),
            ])
            ->columns(1);
    }
}
