<?php 

namespace App\Services;

use App\Models\Item;
use App\Models\RequestItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RequestItemService
{
    public function approve(RequestItem $requestItem, ?int $reviewerId = null): RequestItem
    {
        return DB::transaction(function () use ($requestItem, $reviewerId): RequestItem {
            /** @var RequestItem $request */
            $request = RequestItem::query()
                ->with('details.item.masterItem')
                ->lockForUpdate()
                ->findOrFail($requestItem->getKey());

            if ($request->status !== 'pending') {
                throw new RuntimeException("Permintaan {$request->code_request} sudah diproses sebelumnya.");
            }

            if ($request->details->isEmpty()) {
                throw new RuntimeException('Permintaan tidak memiliki detail barang.');
            }

            foreach ($request->details as $detail) {
                /** @var Item|null $item */
                $item = Item::query()
                    ->with('masterItem')
                    ->lockForUpdate()
                    ->find($detail->item_id);

                if (! $item) {
                    throw new RuntimeException("Barang dengan ID #{$detail->item_id} tidak ditemukan.");
                }

                if ($item->stock < $detail->qty) {
                    $label = $item->masterItem
                        ? "{$item->masterItem->name} {$item->masterItem->type}"
                        : "Item #{$item->id}";

                    throw new RuntimeException(
                        "Stok {$label} tidak cukup (tersedia: {$item->stock}, diminta: {$detail->qty})."
                    );
                }

                $item->decrement('stock', $detail->qty);
            }

            $request->update([
                'status' => 'approved',
                'reviewed_by' => $reviewerId ?? Auth::id(),
                'reviewed_at' => now(),
                'rejected_reason' => null,
            ]);

            return $request->fresh(['user', 'reviewer', 'details.item.masterItem']);
        });
    }

    public function reject(RequestItem $requestItem, string $reason, ?int $reviewerId = null): RequestItem
    {
        return DB::transaction(function () use ($requestItem, $reason, $reviewerId): RequestItem {
            /** @var RequestItem $request */
            $request = RequestItem::query()
                ->lockForUpdate()
                ->findOrFail($requestItem->getKey());

            if ($request->status !== 'pending') {
                throw new RuntimeException("Permintaan {$request->code_request} sudah diproses sebelumnya.");
            }

            $request->update([
                'status' => 'rejected',
                'reviewed_by' => $reviewerId ?? Auth::id(),
                'reviewed_at' => now(),
                'rejected_reason' => $reason,
            ]);

            return $request->fresh(['user', 'reviewer', 'details.item.masterItem']);
        });
    }
}