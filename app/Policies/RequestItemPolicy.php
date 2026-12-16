<?php

namespace App\Policies;

use App\Models\RequestItem;
use App\Models\User;

/**
 * Policy otorisasi Permintaan Barang:
 * - Admin dapat melihat semua pengajuan dan memproses Approve/Reject selama pending.
 * - Pegawai hanya dapat melihat, mengubah, atau membatalkan pengajuannya sendiri yang masih pending.
 */
class RequestItemPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, RequestItem $requestItem): bool
    {
        return $user->isAdmin() || $requestItem->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, RequestItem $requestItem): bool
    {
        return $requestItem->isPending() && ($user->isAdmin() || $requestItem->user_id === $user->id);
    }

    public function delete(User $user, RequestItem $requestItem): bool
    {
        return $requestItem->isPending() && ($user->isAdmin() || $requestItem->user_id === $user->id);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function approve(User $user, RequestItem $requestItem): bool
    {
        return $user->isAdmin() && $requestItem->isPending();
    }

    public function reject(User $user, RequestItem $requestItem): bool
    {
        return $user->isAdmin() && $requestItem->isPending();
    }
}
