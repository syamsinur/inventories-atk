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
                'message' => $message,
            ]);
        });
    }

    public function approveRequest(RequestItem $requestItem, ?int $reviewerId = null): RequestItem
    {
        return DB::transaction(function () use ($requestItem, $reviewerId): RequestItem {
            $lockedRequest = RequestItem::query()
                ->with('details')
                ->lockForUpdate()
                ->findOrFail($requestItem->id);

            if (! $lockedRequest->isPending()) {
                throw new RuntimeException('Permintaan sudah diproses sebelumnya.');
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

            foreach ($lockedRequest->details as $detail) {
                $item = $items->get($detail->item_id);

                if ($item === null) {
                    throw new RuntimeException("Barang dengan ID {$detail->item_id} tidak ditemukan.");
                }

                if ($item->trashed()) {
                    $label = $this->formatItemLabel($item);
                    throw new RuntimeException("Barang {$label} sudah dihapus/dinonaktifkan sehingga tidak dapat disetujui.");
                }

                if ((int) $item->stock < (int) $detail->qty) {
                    $label = $this->formatItemLabel($item);
                    throw new RuntimeException("Stok {$label} tidak mencukupi (tersedia: {$item->stock}, diminta: {$detail->qty}).");
                }
            }

            $actorId = $reviewerId ?? auth()->id();

            foreach ($lockedRequest->details as $detail) {
                /** @var Item $item */
                $item = $items->get($detail->item_id);
                $stockBefore = (int) $item->stock;
                $qty = (int) $detail->qty;
                $stockAfter = $stockBefore - $qty;

                $item->stock = $stockAfter;
                $item->save();

                $label = $this->formatItemLabel($item);

                LogRequest::create([
                    'item_id' => $item->id,
                    ...$this->extractItemSnapshot($item),
                    'user_id' => $actorId,
                    'request_id' => $lockedRequest->id,
                    'category' => LogCategory::Keluar,
                    'qty' => $qty,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                    'message' => "Barang {$label} keluar sebanyak {$qty} untuk {$lockedRequest->code_request}",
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
