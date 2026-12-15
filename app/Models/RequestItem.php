<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

#[Fillable([
    'code_request',
    'user_id',
    'keperluan',
    'status',
    'reviewed_by',
    'reviewed_at',
    'rejected_reason',
])]
class RequestItem extends Model
{
    // casting
    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    // relation to user
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // relation to user (as reviewer)
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    // relation to detail request
    public function details(): HasMany
    {
        return $this->hasMany(DetailRequest::class, 'request_id');
    }

    // relation to log request
    public function logs(): HasMany
    {
        return $this->hasMany(LogRequest::class, 'request_id');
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

        $lastNumber = $lastCode ? (int) substr($lastCode, strlen($prefix)) : 0;

        return $prefix.str_pad((string) ($lastNumber + 1), 4, '0', STR_PAD_LEFT);
    }
}
