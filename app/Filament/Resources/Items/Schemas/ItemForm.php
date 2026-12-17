<?php

namespace App\Filament\Resources\Items\Schemas;

use App\Models\Item;
use App\Models\MasterItem;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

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
                    ->afterStateHydrated(function (Select $component, ?string $state, ?Item $record): void {
                        if (blank($state) && $record?->master_item) {
                            $component->state($record->master_item->name);
                        }
                    })
                    ->afterStateUpdated(fn (Set $set) => $set('master_items_id', null))
                    ->required(),

                Select::make('master_items_id')
                    ->label('Jenis Barang')
                    ->options(function (Get $get, ?Item $record): array {
                        $name = $get('name');

                        if (blank($name)) {
                            return [];
                        }

                        return MasterItem::query()
                            ->where('name', $name)
                            ->where(function (Builder $query) use ($record): void {
                                $query->whereNull('deleted_at');

                                if ($record?->master_items_id) {
                                    $query->orWhere('id', $record->master_items_id);
                                }
                            })
                            ->orderBy('type')
                            ->orderBy('unit')
                            ->get()
                            ->mapWithKeys(fn (MasterItem $item): array => [
                                $item->id => "{$item->type} - {$item->unit}" . ($item->trashed() ? ' (Terhapus)' : ''),
                            ])
                            ->all();
                    })
                    ->searchable()
                    ->unique(table: 'items', column: 'master_items_id', ignoreRecord: true)
                    ->validationMessages([
                        'unique' => 'Barang ini sudah terdaftar di Daftar Barang atau berada di Data Terhapus. Silakan pulihkan dari filter Data Terhapus.',
                    ])
                    ->disabled(fn (Get $get): bool => blank($get('name')))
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
