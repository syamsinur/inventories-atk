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
                    ->maxLength(255)
                    ->dehydrateStateUsing(fn (?string $state): ?string => $state !== null ? trim($state) : null)
                    ->required(),
                TextInput::make('type')
                    ->label('Jenis Barang')
                    ->maxLength(255)
                    ->dehydrateStateUsing(fn (?string $state): ?string => $state !== null ? trim($state) : null)
                    ->required(),
                TextInput::make('unit')
                    ->label('Satuan')
                    ->maxLength(255)
                    ->dehydrateStateUsing(fn (?string $state): ?string => $state !== null ? trim($state) : null)
                    ->required(),
            ])
            ->columns(1);
    }
}
