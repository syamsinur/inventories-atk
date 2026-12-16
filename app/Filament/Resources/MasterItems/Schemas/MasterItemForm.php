<?php

namespace App\Filament\Resources\MasterItems\Schemas;

use App\Models\MasterItem;
use Closure;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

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
                    ->rule(fn (Get $get, ?MasterItem $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                        $name = trim((string) $get('name'));
                        $type = trim((string) $value);
                        $unit = trim((string) $get('unit'));

                        if ($name === '' || $type === '' || $unit === '') {
                            return;
                        }

                        $existing = MasterItem::query()
                            ->withTrashed()
                            ->where('name', $name)
                            ->where('type', $type)
                            ->where('unit', $unit)
                            ->when(
                                $record !== null,
                                fn (Builder $query): Builder => $query->whereKeyNot($record->getKey()),
                            )
                            ->first();

                        if ($existing === null) {
                            return;
                        }

                        if ($existing->trashed()) {
                            $fail('Master barang ini sudah pernah dibuat dan berada di Data Terhapus. Silakan pulihkan melalui filter Data Terhapus.');

                            return;
                        }

                        $fail('Master barang dengan nama, jenis, dan satuan tersebut sudah terdaftar.');
                    })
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
