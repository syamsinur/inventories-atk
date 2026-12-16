<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'type', 'unit'])]
class MasterItem extends Model
{
    use SoftDeletes;

    // relation to item
    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'master_items_id');
    }

    public function canBeDeleted(): bool
    {
        if (array_key_exists('items_exists', $this->attributes)) {
            return ! (bool) $this->attributes['items_exists'];
        }

        return ! $this->items()->exists();
    }

    public function canBeForceDeleted(): bool
    {
        if (array_key_exists('all_items_exists', $this->attributes)) {
            return ! (bool) $this->attributes['all_items_exists'];
        }

        return ! $this->items()->withTrashed()->exists();
    }
}
