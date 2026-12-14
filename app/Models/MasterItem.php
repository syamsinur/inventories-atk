<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'type'])]
class MasterItem extends Model
{
    public function list_items(): HasMany
    {
        return $this->hasMany(Item::class, 'master_items_id');
    }
}
