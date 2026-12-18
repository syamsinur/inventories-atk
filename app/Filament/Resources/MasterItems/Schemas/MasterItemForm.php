<?php

namespace App\Filament\Resources\MasterItems\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class MasterItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Barang')
                    ->placeholder('Contoh: Kertas, Pena, Tinta')
                    ->maxLength(255)
                    ->dehydrateStateUsing(fn(?string $state): ?string => $state !== null ? trim($state) : null)
                    ->required(),

                TextInput::make('type')
                    ->label('Jenis Barang')
                    ->placeholder('Contoh: A4, F4, Hitam Gel 1.0, Biru Gel 1.0, 664, 774')
                    ->maxLength(255)
                    ->dehydrateStateUsing(fn(?string $state): ?string => $state !== null ? trim($state) : null)
                    ->required(),

                TextInput::make('unit')
                    ->label('Satuan')
                    ->placeholder('Contoh: Pak, Rim, Unit, Set')
                    ->maxLength(255)
                    ->dehydrateStateUsing(fn(?string $state): ?string => $state !== null ? trim($state) : null)
                    ->required(),
            ])
            ->columns(1);
    }
}
