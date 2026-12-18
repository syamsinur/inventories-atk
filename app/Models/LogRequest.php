<?php

namespace App\Models;

use App\Enums\LogCategory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'item_id',
    'item_name',
    'item_type',
    'item_unit',
    'user_id',
    'request_id',
    'category',
    'qty',
    'stock_before',
    'stock_after',
    'message',
    'created_at',
])]
class LogRequest extends Model
{
    public const UPDATED_AT = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => LogCategory::class,
            'qty' => 'integer',
            'stock_before' => 'integer',
            'stock_after' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id')->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function request_item(): BelongsTo
    {
        return $this->belongsTo(RequestItem::class, 'request_id');
    }
}
