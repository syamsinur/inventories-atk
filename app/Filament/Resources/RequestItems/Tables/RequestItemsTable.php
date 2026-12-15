<?php

namespace App\Filament\Resources\RequestItems\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RequestItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code_request')
                    ->label('Kode Permintaan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('details.item.master_item.name')
                    ->label('Nama Barang')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('details.item.master_item.type')
                    ->label('Tipe Barang')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('details.item.master_item.unit')
                    ->label('Satuan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('details.qty')
                    ->label('Jumlah')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('keperluan')
                    ->label('Keperluan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                    })
                    ->searchable()
                    ->sortable(),
                TextColumn::make('rejected_reason')
                    ->label('Alasan Penolakan')
                    ->searchable()
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
