<?php

namespace App\Services;

use App\Enums\LogCategory;
use App\Enums\RequestStatus;
use App\Models\Item;
use App\Models\LogRequest;
use App\Models\RequestItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class StockMutationService
{
    public function recordInitialStock(Item $item, ?int $userId = null): ?LogRequest
    {
        if ((int) $item->stock <= 0) {
            return null;
        }

        $item->loadMissing('master_item');
        $label = $this->formatItemLabel($item);
        $stock = (int) $item->stock;

        return LogRequest::create([
            'item_id' => $item->id,
            ...$this->extractItemSnapshot($item),
            'user_id' => $userId ?? auth()->id(),
            'request_id' => null,
            'category' => LogCategory::Masuk,
            'qty' => $stock,
            'stock_before' => 0,
            'stock_after' => $stock,
            'message' => "Stok awal {$label} masuk sebanyak {$stock}",
        ]);
    }

    public function adjustStock(Item $item, int $newStock, ?int $userId = null, ?string $note = null): ?LogRequest
    {
        if ($newStock < 0) {
            throw new InvalidArgumentException('Stok tidak boleh bernilai negatif.');
        }

        return DB::transaction(function () use ($item, $newStock, $userId, $note): ?LogRequest {
            $lockedItem = Item::query()
                ->with('master_item')
                ->lockForUpdate()
                ->findOrFail($item->id);

            $stockBefore = (int) $lockedItem->stock;

            if ($newStock === $stockBefore) {
                return null;
            }

            $lockedItem->stock = $newStock;
            $lockedItem->save();

            $category = $newStock > $stockBefore ? LogCategory::Masuk : LogCategory::Keluar;
            $qty = abs($newStock - $stockBefore);
            $label = $this->formatItemLabel($lockedItem);
            $message = "Barang {$label} {$category->value} sebanyak {$qty} ({$stockBefore} -> {$newStock})";

            if (filled($note)) {
                $message .= " - {$note}";
            }

            return LogRequest::create([
                'item_id' => $lockedItem->id,
                ...$this->extractItemSnapshot($lockedItem),
                'user_id' => $userId ?? auth()->id(),
                'request_id' => null,
                'category' => $category,
                'qty' => $qty,
                'stock_before' => $stockBefore,
                'stock_after' => $newStock,
                'message' => Str::limit($message, 252),
            ]);
        });
    }

    /**
     * Menambahkan stok secara inkremental (+qty) dalam transaksi terkunci agar aman dari race condition.
     */
    public function addStock(Item $item, int $qty, ?int $userId = null, ?string $note = null): LogRequest
    {
        if ($qty <= 0) {
            throw new InvalidArgumentException('Jumlah penambahan stok harus lebih dari 0.');
        }

        return DB::transaction(function () use ($item, $qty, $userId, $note): LogRequest {
            $lockedItem = Item::query()
                ->with('master_item')
                ->lockForUpdate()
                ->findOrFail($item->id);

            $stockBefore = (int) $lockedItem->stock;
            $stockAfter = $stockBefore + $qty;

            $lockedItem->stock = $stockAfter;
            $lockedItem->save();

            $label = $this->formatItemLabel($lockedItem);
            $message = "Stok {$label} ditambah sebanyak {$qty} ({$stockBefore} -> {$stockAfter})";

            if (filled($note)) {
                $message .= ' - '.trim($note);
            }

            return LogRequest::create([
                'item_id' => $lockedItem->id,
                ...$this->extractItemSnapshot($lockedItem),
                'user_id' => $userId ?? auth()->id(),
                'request_id' => null,
                'category' => LogCategory::Masuk,
                'qty' => $qty,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'message' => Str::limit($message, 252),
            ]);
        });
    }

    /**
     * Menyetujui permintaan secara penuh atau sebagian.
     *
     * @param  array<int, int|string>  $approvedQuantities  Map [detail_request_id => approved_qty]
     */
    public function approveRequest(RequestItem $requestItem, ?int $reviewerId = null, array $approvedQuantities = []): RequestItem
    {
        return DB::transaction(function () use ($requestItem, $reviewerId, $approvedQuantities): RequestItem {
            $lockedRequest = RequestItem::query()
                ->with('details')
                ->lockForUpdate()
                ->findOrFail($requestItem->id);

            if (! $lockedRequest->isPending()) {
                throw new RuntimeException('Permintaan sudah diproses sebelumnya.');
            }

            if ($lockedRequest->isScheduledForFuture()) {
                $availableDate = $lockedRequest->requested_date->translatedFormat('d M Y');
                throw new RuntimeException("Permintaan terjadwal untuk {$availableDate}. Baru dapat disetujui mulai tanggal tersebut.");
            }

            if ($lockedRequest->details->isEmpty()) {
                throw new RuntimeException('Permintaan tidak memiliki rincian barang.');
            }

            $itemIds = $lockedRequest->details
                ->pluck('item_id')
                ->unique()
                ->sort()
                ->values();

            $items = Item::query()
                ->withTrashed()
                ->with('master_item')
                ->whereIn('id', $itemIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $resolvedApprovals = [];
            $totalApproved = 0;

            foreach ($lockedRequest->details as $detail) {
                $item = $items->get($detail->item_id);

                if ($item === null) {
                    throw new RuntimeException("Barang dengan ID {$detail->item_id} tidak ditemukan.");
                }

                $requestedQty = (int) $detail->qty;
                $rawApproved = array_key_exists($detail->id, $approvedQuantities)
                    ? $approvedQuantities[$detail->id]
                    : $requestedQty;

                if (! is_numeric($rawApproved) || (int) $rawApproved != $rawApproved) {
                    throw new RuntimeException('Jumlah yang disetujui harus berupa bilangan bulat.');
                }

                $approvedQty = (int) $rawApproved;

                if ($approvedQty < 0 || $approvedQty > $requestedQty) {
                    $label = $this->formatItemLabel($item);
                    throw new RuntimeException("Jumlah disetujui untuk {$label} harus antara 0 sampai {$requestedQty}.");
                }

                if ($approvedQty > 0) {
                    if ($item->trashed()) {
                        $label = $this->formatItemLabel($item);
                        throw new RuntimeException("Barang {$label} sudah dihapus/dinonaktifkan sehingga tidak dapat disetujui.");
                    }

                    if ((int) $item->stock < $approvedQty) {
                        $label = $this->formatItemLabel($item);
                        throw new RuntimeException("Stok {$label} tidak mencukupi (tersedia: {$item->stock}, disetujui: {$approvedQty}).");
                    }
                }

                $resolvedApprovals[$detail->id] = $approvedQty;
                $totalApproved += $approvedQty;
            }

            if ($totalApproved <= 0) {
                throw new RuntimeException('Minimal satu barang harus memiliki jumlah disetujui lebih dari 0. Gunakan tombol Reject jika ingin menolak seluruh permintaan.');
            }

            $actorId = $reviewerId ?? auth()->id();

            foreach ($lockedRequest->details as $detail) {
                /** @var Item $item */
                $item = $items->get($detail->item_id);
                $stockBefore = (int) $item->stock;
                $requestedQty = (int) $detail->qty;
                $approvedQty = $resolvedApprovals[$detail->id];
                $label = $this->formatItemLabel($item);

                $detail->approved_qty = $approvedQty;
                $detail->save();

                if ($approvedQty === 0) {
                    // Catat item yang tidak disetujui (0) pada persetujuan sebagian agar riwayat tetap transparan.
                    LogRequest::create([
                        'item_id' => $item->id,
                        ...$this->extractItemSnapshot($item),
                        'user_id' => $actorId,
                        'request_id' => $lockedRequest->id,
                        'category' => LogCategory::Ditolak,
                        'qty' => $requestedQty,
                        'stock_before' => $stockBefore,
                        'stock_after' => $stockBefore,
                        'message' => Str::limit(
                            "Permintaan {$label} sebanyak {$requestedQty} untuk {$lockedRequest->code_request} tidak disetujui (0 dari {$requestedQty})",
                            252,
                        ),
                    ]);

                    continue;
                }

                $stockAfter = $stockBefore - $approvedQty;
                $item->stock = $stockAfter;
                $item->save();

                $message = $approvedQty < $requestedQty
                    ? "Barang {$label} keluar sebanyak {$approvedQty} untuk {$lockedRequest->code_request} (disetujui sebagian: {$approvedQty} dari {$requestedQty})"
                    : "Barang {$label} keluar sebanyak {$approvedQty} untuk {$lockedRequest->code_request}";

                LogRequest::create([
                    'item_id' => $item->id,
                    ...$this->extractItemSnapshot($item),
                    'user_id' => $actorId,
                    'request_id' => $lockedRequest->id,
                    'category' => LogCategory::Keluar,
                    'qty' => $approvedQty,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                    'message' => Str::limit($message, 252),
                ]);
            }

            $lockedRequest->status = RequestStatus::Approved;
            $lockedRequest->reviewed_by = $actorId;
            $lockedRequest->reviewed_at = now();
            $lockedRequest->save();

            return $lockedRequest;
        });
    }

    public function rejectRequest(RequestItem $requestItem, string $reason, ?int $reviewerId = null): RequestItem
    {
        return DB::transaction(function () use ($requestItem, $reason, $reviewerId): RequestItem {
            $lockedRequest = RequestItem::query()
                ->with('details.item.master_item')
                ->lockForUpdate()
                ->findOrFail($requestItem->id);

            if (! $lockedRequest->isPending()) {
                throw new RuntimeException('Permintaan sudah diproses sebelumnya.');
            }

            $actorId = $reviewerId ?? auth()->id();

            $lockedRequest->status = RequestStatus::Rejected;
            $lockedRequest->rejected_reason = $reason;
            $lockedRequest->reviewed_by = $actorId;
            $lockedRequest->reviewed_at = now();
            $lockedRequest->save();

            foreach ($lockedRequest->details as $detail) {
                if ($detail->item === null) {
                    continue;
                }

                $currentStock = (int) $detail->item->stock;
                $qty = (int) $detail->qty;
                $label = $this->formatItemLabel($detail->item);
                $message = Str::limit(
                    "Permintaan {$label} sebanyak {$qty} untuk {$lockedRequest->code_request} ditolak: {$reason}",
                    252,
                );

                LogRequest::create([
                    'item_id' => $detail->item->id,
                    ...$this->extractItemSnapshot($detail->item),
                    'user_id' => $actorId,
                    'request_id' => $lockedRequest->id,
                    'category' => LogCategory::Ditolak,
                    'qty' => $qty,
                    'stock_before' => $currentStock,
                    'stock_after' => $currentStock,
                    'message' => $message,
                ]);
            }

            return $lockedRequest;
        });
    }

    /**
     * Menghapus permanen barang yang belum memiliki riwayat permintaan sekaligus mencatat log penutup.
     */
    public function forceDeleteItem(Item $item, ?int $userId = null): bool
    {
        return DB::transaction(function () use ($item, $userId): bool {
            /** @var Item|null $lockedItem */
            $lockedItem = Item::query()
                ->withTrashed()
                ->with('master_item')
                ->withExists('detail_requests')
                ->whereKey($item->getKey())
                ->lockForUpdate()
                ->first();

            if ($lockedItem === null || ! $lockedItem->canBeForceDeleted()) {
                return false;
            }

            $stockBefore = (int) $lockedItem->stock;
            $snapshot = $this->extractItemSnapshot($lockedItem);
            $label = $this->formatItemLabel($lockedItem);
            $message = Str::limit("Barang {$label} dihapus permanen dari daftar barang", 252);

            $deleted = (bool) $lockedItem->forceDelete();

            if (! $deleted) {
                return false;
            }

            LogRequest::create([
                'item_id' => null,
                ...$snapshot,
                'user_id' => $userId ?? auth()->id(),
                'request_id' => null,
                'category' => LogCategory::Dihapus,
                'qty' => $stockBefore,
                'stock_before' => $stockBefore,
                'stock_after' => 0,
                'message' => $message,
            ]);

            return true;
        });
    }

    /**
     * Mengambil snapshot nama, jenis, dan satuan barang agar log tetap utuh walau barang di-force delete.
     *
     * @return array{item_name: ?string, item_type: ?string, item_unit: ?string}
     */
    private function extractItemSnapshot(Item $item): array
    {
        $master = $item->master_item;

        return [
            'item_name' => $master?->name,
            'item_type' => $master?->type,
            'item_unit' => $master?->unit,
        ];
    }

    private function formatItemLabel(Item $item): string
    {
        if ($item->master_item !== null) {
            return "{$item->master_item->name} {$item->master_item->type} ({$item->master_item->unit})";
        }

        return "Item #{$item->id}";
    }
}
