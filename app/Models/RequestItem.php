<?php

namespace App\Models;

use App\Enums\RequestStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use RuntimeException;

#[Fillable([
    'code_request',
    'user_id',
    'requested_date',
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
        'status' => RequestStatus::Pending->value,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requested_date' => 'date',
            'status' => RequestStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function isPending(): bool
    {
        return $this->status === RequestStatus::Pending;
    }

    /**
     * Mengecek apakah tanggal kebutuhan permintaan dijadwalkan setelah hari ini (untuk label info).
     */
    public function isScheduledForFuture(): bool
    {
        return $this->requested_date !== null && $this->requested_date->copy()->startOfDay()->gt(today());
    }

    /**
     * Mengecek apakah permintaan dapat disetujui (tetap diizinkan kapan saja selama berstatus pending).
     */
    public function canBeApprovedNow(): bool
    {
        return $this->isPending();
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
            if (blank($model->user_id)) {
                $userId = auth()->id() ?? User::query()->value('id');

                if ($userId === null) {
                    throw new RuntimeException('Tidak ada akun user yang tersedia sebagai pengaju.');
                }

                $model->user_id = $userId;
            }

            if (blank($model->status)) {
                $model->status = RequestStatus::Pending;
            }

            if (blank($model->requested_date)) {
                $model->requested_date = today();
            }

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
            ->orderByDesc('code_request')
            ->lockForUpdate()
            ->value('code_request');

        $lastNumber = $lastCode ? (int) substr($lastCode, strlen($prefix)) : 0;

        return $prefix.str_pad((string) ($lastNumber + 1), 4, '0', STR_PAD_LEFT);
    }
}
