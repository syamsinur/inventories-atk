<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['master_items_id', 'stock'])]
class Item extends Model
{
    use SoftDeletes;

    // relation to master item
    public function master_item(): BelongsTo
    {
        return $this->belongsTo(MasterItem::class, 'master_items_id')->withTrashed();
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

    public function canBeDeleted(): bool
    {
        return ! $this->trashed();
    }

    public function canBeForceDeleted(): bool
    {
        $hasDetails = array_key_exists('detail_requests_exists', $this->attributes)
            ? (bool) $this->attributes['detail_requests_exists']
            : $this->detail_requests()->exists();

        $hasLogs = array_key_exists('logs_exists', $this->attributes)
            ? (bool) $this->attributes['logs_exists']
            : $this->logs()->exists();

        return ! $hasDetails && ! $hasLogs;
    }
}
