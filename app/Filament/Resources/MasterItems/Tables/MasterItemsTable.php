<?php

namespace App\Filament\Resources\MasterItems\Tables;

use App\Models\MasterItem;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class MasterItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withExists([
                'items',
                'items as all_items_exists' => fn (Builder $subQuery): Builder => $subQuery->withTrashed(),
            ]))
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Barang'),
                TextColumn::make('type')
                    ->label('Jenis Barang'),
                TextColumn::make('unit')
                    ->label('Satuan'),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActionsColumnLabel(new HtmlString('<span style="display: block; width: 100%; text-align: center;">Aksi</span>'))
            ->recordActions([
                EditAction::make()
                    ->visible(fn (MasterItem $record): bool => ! $record->trashed() && (auth()->user()?->can('update', $record) ?? false)),
                DeleteAction::make()
                    ->visible(fn (MasterItem $record): bool => auth()->user()?->can('delete', $record) ?? false),
                RestoreAction::make()
                    ->visible(fn (MasterItem $record): bool => $record->trashed() && (auth()->user()?->can('restore', $record) ?? false)),
                ForceDeleteAction::make()
                    ->visible(fn (MasterItem $record): bool => auth()->user()?->can('forceDelete', $record) ?? false),
            ])
            ->toolbarActions([]);
    }
}
