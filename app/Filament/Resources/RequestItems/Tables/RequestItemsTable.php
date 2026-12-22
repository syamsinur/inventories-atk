<?php

namespace App\Filament\Resources\RequestItems\Tables;

use App\Enums\RequestStatus;
use App\Models\DetailRequest;
use App\Models\RequestItem;
use App\Models\User;
use App\Services\StockMutationService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Livewire\Component;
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
                TextColumn::make('requested_date')
                    ->label('Tgl Kebutuhan')
                    ->date('d M Y')
                    ->description(fn (RequestItem $record): ?string => $record->isPending() && $record->isScheduledForFuture() ? 'Terjadwal' : null)
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Tgl Pengajuan')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('user.name')
                    ->label('Pengaju')
                    ->placeholder('-')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('barang_diminta')
                    ->label('Barang Diminta')
                    ->state(fn (RequestItem $record): array => $record->details
                        ->map(function (DetailRequest $detail) use ($record): string {
                            $master = $detail->item?->master_item;
                            $qtyLabel = ($record->status === RequestStatus::Approved && $detail->approved_qty !== null && $detail->approved_qty !== $detail->qty)
                                ? "{$detail->approved_qty}/{$detail->qty}"
                                : (string) $detail->qty;

                            if ($master === null) {
                                return "Item #{$detail->item_id} -> {$qtyLabel}";
                            }

                            return "{$master->name} {$master->type} -> {$qtyLabel} {$master->unit}";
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
                Filter::make('requested_date')
                    ->label('Tanggal Kebutuhan')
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
                                fn (Builder $query, string $date): Builder => $query->whereDate('requested_date', '>=', $date),
                            )
                            ->when(
                                $data['until'] ?? null,
                                fn (Builder $query, string $date): Builder => $query->whereDate('requested_date', '<=', $date),
                            );
                    }),
                Filter::make('created_at')
                    ->label('Tanggal Pengajuan')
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
            ->recordActionsColumnLabel(new HtmlString('<span style="display: block; width: 100%; text-align: center;">Aksi</span>'))
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make()
                        ->label('Detail')
                        ->modalHeading(fn (RequestItem $record): string => "Detail Permintaan {$record->code_request}")
                        ->modalWidth('4xl'),
                    Action::make('approve')
                        ->label('Approve')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->color('success')
                        ->modalWidth('3xl')
                        ->modalHeading(fn (RequestItem $record): string => "Setujui Permintaan {$record->code_request}")
                        ->modalDescription('Sesuaikan jumlah yang disetujui untuk tiap barang (boleh lebih kecil dari jumlah diminta).')
                        ->modalSubmitActionLabel('Ya, Setujui')
                        ->visible(function (RequestItem $record): bool {
                            /** @var User|null $user */
                            $user = Auth::user();

                            return $user?->can('approve', $record) ?? false;
                        })
                        ->disabled(fn (RequestItem $record): bool => $record->isScheduledForFuture())
                        ->tooltip(fn (RequestItem $record): ?string => $record->isScheduledForFuture()
                            ? 'Baru dapat disetujui mulai '.$record->requested_date->translatedFormat('d M Y')
                            : null
                        )
                        ->fillForm(fn (RequestItem $record): array => [
                            'approvals' => $record->details
                                ->map(function (DetailRequest $detail): array {
                                    $master = $detail->item?->master_item;
                                    $stock = (int) ($detail->item?->stock ?? 0);
                                    $requested = (int) $detail->qty;
                                    $label = $master !== null
                                        ? "{$master->name} {$master->type} ({$master->unit})"
                                        : "Item #{$detail->item_id}";

                                    return [
                                        'detail_id' => $detail->id,
                                        'item_label' => $label,
                                        'requested_qty' => $requested,
                                        'available_stock' => $stock,
                                        // Default otomatis diset ke jumlah maksimal yang bisa dipenuhi stok saat ini.
                                        'approved_qty' => min($requested, $stock),
                                    ];
                                })
                                ->values()
                                ->all(),
                        ])
                        ->schema([
                            Repeater::make('approvals')
                                ->label('Daftar Barang yang Disetujui')
                                ->addable(false)
                                ->deletable(false)
                                ->reorderable(false)
                                ->columns(4)
                                ->schema([
                                    Hidden::make('detail_id')
                                        ->required(),
                                    TextInput::make('item_label')
                                        ->label('Barang')
                                        ->disabled()
                                        ->dehydrated(false)
                                        ->columnSpan(1),
                                    TextInput::make('requested_qty')
                                        ->label('Diminta')
                                        ->disabled()
                                        ->dehydrated(false),
                                    TextInput::make('available_stock')
                                        ->label('Stok')
                                        ->disabled()
                                        ->dehydrated(false),
                                    TextInput::make('approved_qty')
                                        ->label('Disetujui')
                                        ->numeric()
                                        ->integer()
                                        ->minValue(0)
                                        ->maxValue(fn (Get $get): int => min((int) $get('requested_qty'), (int) $get('available_stock')))
                                        ->extraInputAttributes([
                                            'min' => 0,
                                            'step' => 1,
                                            'onkeydown' => "if (['-', '+', 'e', 'E', '.', ','].includes(event.key)) event.preventDefault();",
                                            'oninput' => "if (this.value !== '' && Number(this.value) < 0) this.value = 0;",
                                        ])
                                        ->required(),
                                ]),
                        ])
                        ->action(function (RequestItem $record, array $data, Component $livewire): void {
                            /** @var User|null $user */
                            $user = Auth::user();
                            abort_unless($user?->can('approve', $record), 403);

                            $approvedMap = [];

                            foreach ($data['approvals'] ?? [] as $row) {
                                if (isset($row['detail_id'])) {
                                    $approvedMap[(int) $row['detail_id']] = (int) ($row['approved_qty'] ?? 0);
                                }
                            }

                            try {
                                $approvedRequest = app(StockMutationService::class)->approveRequest($record, approvedQuantities: $approvedMap);
                                $approvedRequest->load('details');
                                $isPartial = $approvedRequest->details->contains(
                                    fn (DetailRequest $detail): bool => $detail->approved_qty !== null && $detail->approved_qty < $detail->qty
                                );

                                $livewire->dispatch('refresh-sidebar');

                                Notification::make()
                                    ->title($isPartial ? 'Permintaan disetujui sebagian' : 'Permintaan disetujui')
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
                        ->visible(function (RequestItem $record): bool {
                            /** @var User|null $user */
                            $user = Auth::user();
                            return $user?->can('reject', $record) ?? false;
                        })
                        ->action(function (RequestItem $record, array $data, Component $livewire): void {
                            /** @var User|null $user */
                            $user = Auth::user();
                            abort_unless($user?->can('reject', $record), 403);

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
                        ->visible(function (RequestItem $record): bool {
                            /** @var User|null $user */
                            $user = Auth::user();
                            return $user?->can('update', $record) ?? false;
                        }),
                    DeleteAction::make()
                        ->visible(function (RequestItem $record): bool {
                            /** @var User|null $user */
                            $user = Auth::user();
                            return $user?->can('delete', $record) ?? false;
                        })
                        ->after(fn (Component $livewire) => $livewire->dispatch('refresh-sidebar')),
                ])

                    ->label('Kelola')
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->size('sm')
                    ->color('gray')
                    ->button(),
                
            ])
            ->toolbarActions([]);
    }
}
