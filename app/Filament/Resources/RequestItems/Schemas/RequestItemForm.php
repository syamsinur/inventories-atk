<?php

namespace App\Filament\Resources\RequestItems\Schemas;

use App\Models\Item;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Set;
use Filament\Schemas\Schema;

class RequestItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code_request')
                    ->label('Kode Permintaan')
                    ->hiddenOn('create'),
                Select::make('name')
                    ->label('Nama Barang')
                    ->options(
                        fn () => Item::query()
                            ->orderBy('name')
                            ->pluck('name', 'name')
                            ->unique()
                    )
                    ->searchable()
                    ->live()
                    // ->afterStateHydrated(function (Set $set): void {
                    //     $set('type', null);
                    // })
                    ->required(),
                Select::make('type')
                    ->label('Jenis Barang')
                    ->options(
                        fn () => Item::query()
                            ->orderBy('type')
                            ->pluck('type', 'type')
                            ->unique()
                    )
                    ->searchable()
                    ->live(),
                Select::make('unit')
                    ->label('Satuan')
                    ->options(
                        fn () => Item::query()
                            ->orderBy('unit')
                            ->pluck('unit', 'unit')
                            ->unique()
                    )
                    ->searchable()
                    ->live(),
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
                TextInput::make('keperluan')
                    ->label('Keperluan')
                    ->required(),
                Hidden::make('rejected_reason')
                    ->label('Alasan Penolakan')
                    ->default(null),
                Hidden::make('status')
                    ->default('approved'),
            ]);
    }
}
