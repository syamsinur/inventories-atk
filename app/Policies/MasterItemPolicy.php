<?php

namespace App\Policies;

use App\Models\MasterItem;
use App\Models\User;

/**
 * Policy otorisasi Master Barang (khusus Admin).
 */
class MasterItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, MasterItem $masterItem): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, MasterItem $masterItem): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, MasterItem $masterItem): bool
    {
        // Master Barang hanya boleh di-soft-delete jika tidak ada barang aktif yang merujuk kepadanya.
        return $user->isAdmin() && ! $masterItem->trashed() && $masterItem->canBeDeleted();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, MasterItem $masterItem): bool
    {
        return $user->isAdmin();
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, MasterItem $masterItem): bool
    {
        // Hapus permanen hanya diizinkan jika sudah di-soft-delete dan bebas dari semua relasi Item.
        return $user->isAdmin() && $masterItem->trashed() && $masterItem->canBeForceDeleted();
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }
}
