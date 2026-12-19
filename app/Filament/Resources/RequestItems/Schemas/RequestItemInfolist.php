<?php

namespace App\Filament\Resources\RequestItems\Schemas;

use App\Models\RequestItem;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RequestItemInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Permintaan')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('code_request')
                            ->label('Kode Permintaan'),
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge(),
                        TextEntry::make('user.name')
                            ->label('Pengaju')
                            ->placeholder('-'),
                        TextEntry::make('requested_date')
                            ->label('Tanggal Kebutuhan')
                            ->date('d M Y')
                            ->placeholder('-'),
                        TextEntry::make('created_at')
                            ->label('Tanggal Pengajuan')
                            ->dateTime('d M Y H:i'),
                        TextEntry::make('keperluan')
                            ->label('Keperluan')
                            ->columnSpanFull()
                            ->placeholder('-'),
                        TextEntry::make('reviewer.name')
                            ->label('Ditinjau Oleh')
                            ->placeholder('-')
                            ->visible(fn (RequestItem $record): bool => ! $record->isPending()),
                        TextEntry::make('reviewed_at')
                            ->label('Waktu Tinjau')
                            ->dateTime('d M Y H:i')
                            ->placeholder('-')
                            ->visible(fn (RequestItem $record): bool => ! $record->isPending()),
                        TextEntry::make('rejected_reason')
                            ->label('Alasan Penolakan')
                            ->columnSpanFull()
                            ->visible(fn (RequestItem $record): bool => filled($record->rejected_reason)),
                    ]),
                Section::make('Rincian Barang Diminta')
                    ->columnSpanFull()
                    ->schema([
                        RepeatableEntry::make('details')
                            ->hiddenLabel()
                            ->table([
                                TableColumn::make('Nama Barang'),
                                TableColumn::make('Jenis Barang'),
                                TableColumn::make('Satuan'),
                                TableColumn::make('Jumlah Diminta'),
                                TableColumn::make('Jumlah Disetujui'),
                                TableColumn::make('Stok Saat Ini'),
                            ])
                            ->schema([
                                TextEntry::make('item.master_item.name'),
                                TextEntry::make('item.master_item.type'),
                                TextEntry::make('item.master_item.unit'),
                                TextEntry::make('qty')
                                    ->numeric(),
                                TextEntry::make('approved_qty')
                                    ->numeric()
                                    ->placeholder('-'),
                                TextEntry::make('item.stock')
                                    ->numeric(),
                            ]),
                    ]),
            ]);
    }
}
