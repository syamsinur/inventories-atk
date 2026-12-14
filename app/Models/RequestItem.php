<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

#[Fillable([
    'code_request',
    'user_id',
    'name',
    'type',
    'unit',
    'qty',
    'keperluan',
    'status',
    'reviewed_by',
    'reviewed_at',
    'rejected_reason',
])]
class RequestItem extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (filled($model->code_request)) {
                return;
            }

            $model->code_request = DB::transaction(
                fn (): string => static::generateCodeRequest()
            );
        });
    }

    public static function generateCodeRequest(): string
    {
        $prefix = 'REQ-'.now()->format('Ym').'-';

        $lastCode = static::query()
            ->where('code_request', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('code_request');

        $lastNumber = $lastCode
            ? (int) substr($lastCode, strlen($prefix))
            : 0;

        return $prefix.str_pad((string) ($lastNumber + 1), 4, '0', STR_PAD_LEFT);
    }
}
