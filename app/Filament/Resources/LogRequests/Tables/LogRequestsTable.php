<?php

namespace App\Filament\Resources\LogRequests\Tables;

use App\Enums\LogCategory;
use App\Models\Item;
use App\Models\LogRequest;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LogRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('item.master_item.name')
                    ->label('Nama Barang')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('item.master_item.type')
                    ->label('Jenis Barang')
                    ->searchable(),
                TextColumn::make('item.master_item.unit')
                    ->label('Satuan'),
                TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->sortable(),
                TextColumn::make('qty')
                    ->label('Jumlah')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('stock_before')
                    ->label('Stok Sebelum')
                    ->numeric(),
                TextColumn::make('stock_after')
                    ->label('Stok Sesudah')
                    ->numeric(),
                TextColumn::make('request_item.code_request')
                    ->label('Kode Permintaan')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('user.name')
                    ->label('Oleh')
                    ->placeholder('-')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('message')
                    ->label('Keterangan')
                    ->limit(50)
                    ->tooltip(fn (LogRequest $record): string => $record->message)
                    ->searchable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('category')
                    ->label('Kategori')
                    ->options(LogCategory::class),
                SelectFilter::make('item_id')
                    ->label('Barang')
                    ->searchable()
                    ->options(fn (): array => Item::query()
                        ->withTrashed()
                        ->with('master_item')
                        ->get()
                        ->mapWithKeys(function (Item $item): array {
                            $label = $item->master_item !== null
                                ? "{$item->master_item->name} {$item->master_item->type} ({$item->master_item->unit})"
                                : "Item #{$item->id}";

                            if ($item->trashed()) {
                                $label .= ' [Terhapus]';
                            }

                            return [$item->id => $label];
                        })
                        ->all()
                    ),
                Filter::make('created_at')
                    ->label('Tanggal')
                    ->form([
                        DatePicker::make('from')
                            ->label('Dari Tanggal'),
                        DatePicker::make('until')
                            ->label('Sampai Tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'] ?? null,
                                fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['until'] ?? null,
                                fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    }),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
