<?php

namespace App\Filament\Resources\MasterItems\Schemas;

use Filament\Forms\Components\TagsInput;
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
                    ->dehydrateStateUsing(fn (?string $state): ?string => $state !== null ? trim($state) : null)
                    ->required(),

                TextInput::make('type')
                    ->label('Jenis Barang')
                    ->placeholder('Contoh: A4, F4, Hitam Gel 1.0, Biru Gel 1.0, 664, 774')
                    ->maxLength(255)
                    ->dehydrateStateUsing(fn (?string $state): ?string => $state !== null ? trim($state) : null)
                    ->required(),

                TagsInput::make('units')
                    ->label('Satuan')
                    ->placeholder('Ketik satuan lalu tekan Enter atau koma (contoh: Rim, Pak, Box)')
                    ->helperText('Bisa memasukkan 1 atau beberapa satuan sekaligus.')
                    ->splitKeys([',', 'Tab'])
                    ->suggestions(['Rim', 'Pak', 'Box', 'Dus', 'Pcs', 'Lembar', 'Unit', 'Set'])
                    ->nestedRecursiveRules(['max:100'])
                    ->required(),
            ])
            ->columns(1);
    }
}
