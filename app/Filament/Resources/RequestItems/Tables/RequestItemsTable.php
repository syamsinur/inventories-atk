<?php

namespace App\Filament\Resources\RequestItems\Tables;

use App\Enums\RequestStatus;
use App\Models\DetailRequest;
use App\Models\RequestItem;
use App\Services\StockMutationService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use RuntimeException;

class RequestItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(
                fn (Builder $query): Builder => $query->with(['user', 'reviewer', 'details.item.master_item'])
            )
            ->columns([
                TextColumn::make('code_request')
                    ->label('Kode Permintaan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Pengaju')
                    ->placeholder('-')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('barang_diminta')
                    ->label('Barang Diminta')
                    ->state(fn (RequestItem $record): array => $record->details
                        ->map(function (DetailRequest $detail): string {
                            $master = $detail->item?->master_item;

                            if ($master === null) {
                                return "Item #{$detail->item_id} -> {$detail->qty}";
                            }

                            return "{$master->name} {$master->type} -> {$detail->qty} {$master->unit}";
                        })
                        ->all()
                    )
                    ->listWithLineBreaks()
                    // ->bulleted()
                    ->limitList(2)
                    ->expandableLimitedList()
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('details.item.master_item', function (Builder $subQuery) use ($search): void {
                            $subQuery
                                ->where('name', 'like', "%{$search}%")
                                ->orWhere('type', 'like', "%{$search}%")
                                ->orWhere('unit', 'like', "%{$search}%");
                        });
                    }),
                TextColumn::make('keperluan')
                    ->label('Keperluan')
                    ->limit(40)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('rejected_reason')
                    ->label('Alasan Penolakan')
                    ->limit(40)
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('reviewer.name')
                    ->label('Ditinjau Oleh')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('reviewed_at')
                    ->label('Waktu Tinjau')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(RequestStatus::class),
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
            ->recordActionsColumnLabel(new HtmlString('<span style="display: block; width: 100%; text-align: center;">Aksi</span>'))->recordActions([
                        ViewAction::make()
                            ->label('Detail')
                            ->modalHeading(fn (RequestItem $record): string => "Detail Permintaan {$record->code_request}")
                            ->modalWidth('2xl'),
                        Action::make('approve')
                            ->label('Approve')
                            ->icon(Heroicon::OutlinedCheckCircle)
                            ->color('success')
                            ->requiresConfirmation()
                            ->modalHeading('Setujui Permintaan Barang')
                            ->modalDescription(fn (RequestItem $record): string => "Setujui permintaan {$record->code_request}? Stok barang terkait akan otomatis dikurangi dan dicatat di Log Barang.")
                            ->modalSubmitActionLabel('Ya, Setujui')
                            ->visible(fn (RequestItem $record): bool => $record->isPending())
                            ->action(function (RequestItem $record, Component $livewire): void {
                                try {
                                    app(StockMutationService::class)->approveRequest($record);
                                    $livewire->dispatch('refresh-sidebar');

                                    Notification::make()
                                        ->title('Permintaan disetujui')
                                        ->body("Permintaan {$record->code_request} berhasil disetujui dan stok telah diperbarui.")
                                        ->success()
                                        ->send();
                                } catch (RuntimeException $exception) {
                                    Notification::make()
                                        ->title('Gagal menyetujui permintaan')
                                        ->body($exception->getMessage())
                                        ->danger()
                                        ->send();
                                }
                            }),
                        Action::make('reject')
                            ->label('Reject')
                            ->icon(Heroicon::OutlinedXCircle)
                            ->color('danger')
                            ->modalHeading('Tolak Permintaan Barang')
                            ->modalSubmitActionLabel('Tolak Permintaan')
                            ->schema([
                                Textarea::make('rejected_reason')
                                    ->label('Alasan Penolakan')
                                    ->rows(3)
                                    ->required(),
                            ])
                            ->visible(fn (RequestItem $record): bool => $record->isPending())
                            ->action(function (RequestItem $record, array $data, Component $livewire): void {
                                try {
                                    app(StockMutationService::class)->rejectRequest($record, $data['rejected_reason']);
                                    $livewire->dispatch('refresh-sidebar');

                                    Notification::make()
                                        ->title('Permintaan ditolak')
                                        ->body("Permintaan {$record->code_request} telah ditolak.")
                                        ->warning()
                                        ->send();
                                } catch (RuntimeException $exception) {
                                    Notification::make()
                                        ->title('Gagal menolak permintaan')
                                        ->body($exception->getMessage())
                                        ->danger()
                                        ->send();
                                }
                            }),
                        EditAction::make()
                            ->visible(fn (RequestItem $record): bool => $record->isPending()),
                        DeleteAction::make()
                            ->visible(fn (RequestItem $record): bool => $record->isPending())
                            ->after(fn (Component $livewire) => $livewire->dispatch('refresh-sidebar')),
                    ])
            ->toolbarActions([]);
    }
}
