<?php

namespace App\Filament\Resources\LogRequests\Tables;

use App\Enums\LogCategory;
use App\Models\Item;
use App\Models\LogRequest;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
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
            ->modifyQueryUsing(
                fn (Builder $query): Builder => $query->with(['item.master_item', 'request_item', 'user'])
            )
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('item_name')
                    ->label('Nama Barang')
                    ->state(fn (LogRequest $record): string => $record->item?->master_item?->name ?? $record->item_name ?? '-')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $subQuery) use ($search): void {
                            $subQuery
                                ->where('item_name', 'like', "%{$search}%")
                                ->orWhereHas('item.master_item', fn (Builder $masterQuery): Builder => $masterQuery->where('name', 'like', "%{$search}%"));
                        });
                    })
                    ->sortable(),
                TextColumn::make('item_type')
                    ->label('Jenis Barang')
                    ->state(fn (LogRequest $record): string => $record->item?->master_item?->type ?? $record->item_type ?? '-')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $subQuery) use ($search): void {
                            $subQuery
                                ->where('item_type', 'like', "%{$search}%")
                                ->orWhereHas('item.master_item', fn (Builder $masterQuery): Builder => $masterQuery->where('type', 'like', "%{$search}%"));
                        });
                    }),
                TextColumn::make('item_unit')
                    ->label('Satuan')
                    ->state(fn (LogRequest $record): string => $record->item?->master_item?->unit ?? $record->item_unit ?? '-'),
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
                    ->tooltip('Klik untuk melihat keterangan lengkap')
                    ->extraAttributes(['class' => 'cursor-pointer hover:underline'])
                    ->searchable()
                    ->action(
                        Action::make('viewMessage')
                            ->modalHeading('Detail Keterangan Log')
                            ->modalWidth('lg')
                            ->modalSubmitAction(false)
                            ->modalCancelActionLabel('Tutup')
                            ->schema([
                                Section::make()
                                    ->columns(2)
                                    ->schema([
                                        TextEntry::make('created_at')
                                            ->label('Waktu')
                                            ->dateTime('d M Y H:i'),
                                        TextEntry::make('category')
                                            ->label('Kategori')
                                            ->badge(),
                                        TextEntry::make('barang')
                                            ->label('Barang')
                                            ->state(function (LogRequest $record): string {
                                                $name = $record->item?->master_item?->name ?? $record->item_name;
                                                $type = $record->item?->master_item?->type ?? $record->item_type;
                                                $unit = $record->item?->master_item?->unit ?? $record->item_unit;

                                                if (blank($name)) {
                                                    return '-';
                                                }

                                                $label = trim("{$name} {$type}");

                                                return filled($unit) ? "{$label} ({$unit})" : $label;
                                            }),
                                        TextEntry::make('user.name')
                                            ->label('Oleh')
                                            ->placeholder('-'),
                                        TextEntry::make('mutasi_stok')
                                            ->label('Mutasi Stok')
                                            ->state(fn (LogRequest $record): string => "{$record->stock_before} -> {$record->stock_after} (Jumlah: {$record->qty})"),
                                        TextEntry::make('request_item.code_request')
                                            ->label('Kode Permintaan')
                                            ->placeholder('-'),
                                        TextEntry::make('message')
                                            ->label('Keterangan')
                                            ->columnSpanFull()
                                            ->copyable(),
                                    ]),
                            ]),
                    ),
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
