<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['request_id', 'item_id', 'qty', 'approved_qty'])]
class DetailRequest extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'approved_qty' => 'integer',
        ];
    }

    // relation to request item
    public function request_item(): BelongsTo
    {
        return $this->belongsTo(RequestItem::class, 'request_id');
    }

    // relation to items
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id')->withTrashed();
    }
}
