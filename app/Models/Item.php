<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['master_items_id', 'name', 'type', 'unit', 'stock', 'status'])]
class Item extends Model
{
    public function master_item(): BelongsTo
    {
        return $this->belongsTo(MasterItem::class, 'master_items_id');
    }
}
