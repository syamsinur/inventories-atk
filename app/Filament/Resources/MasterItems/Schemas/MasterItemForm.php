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
                    ->required(),
                TextInput::make('type')
                    ->label('Jenis Barang')
                    ->required(),
                TextInput::make('unit')
                    ->label('Satuan')
                    ->required()
            ])
            ->columns(1);
    }
}
