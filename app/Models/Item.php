<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['master_items_id', 'stock'])]
class Item extends Model
{
    // relation to master item
    public function master_item(): BelongsTo
    {
        return $this->belongsTo(MasterItem::class, 'master_items_id');
    }

    // relation to detail request
    public function detail_requests(): HasMany
    {
        return $this->hasMany(DetailRequest::class, 'item_id');
    }

    // relation to log request
    public function logs(): HasMany
    {
        return $this->hasMany(LogRequest::class, 'item_id');
    }
}
