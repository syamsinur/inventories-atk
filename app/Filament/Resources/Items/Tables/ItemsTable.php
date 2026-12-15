<?php

namespace App\Filament\Resources\Items\Tables;

use App\Models\Item;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class ItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(
                fn (Builder $query): Builder => $query
                    ->with('master_item')
                    ->withExists(['detail_requests', 'logs'])
            )
            ->columns([
                TextColumn::make('master_item.name')
                    ->label('Nama Barang'),
                TextColumn::make('master_item.type')
                    ->label('Jenis Barang'),
                TextColumn::make('master_item.unit')
                    ->label('Satuan'),
                TextColumn::make('stock')
                    ->label('Stok'),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActionsColumnLabel(new HtmlString('<span style="display: block; width: 100%; text-align: center;">Aksi</span>'))
            ->recordActions([
                EditAction::make()
                    ->visible(fn (Item $record): bool => ! $record->trashed()),
                DeleteAction::make()
                    ->visible(fn (Item $record): bool => ! $record->trashed()),
                RestoreAction::make()
                    ->before(fn (Item $record) => $record->master_item()->withTrashed()->first()?->restore()),
                ForceDeleteAction::make()
                    ->visible(fn (Item $record): bool => $record->trashed() && $record->canBeForceDeleted()),
            ])
            ->toolbarActions([]);
    }
}
