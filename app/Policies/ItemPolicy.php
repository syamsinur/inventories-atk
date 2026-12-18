<?php

namespace App\Policies;

use App\Models\Item;
use App\Models\User;

/**
 * Policy otorisasi Daftar Barang: Admin CRUD penuh, Pegawai read-only.
 */
class ItemPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Item $item): bool
    {
        // Pegawai hanya dapat melihat barang aktif; data terhapus khusus Admin.
        return $user->isAdmin() || ! $item->trashed();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Item $item): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Item $item): bool
    {
        return $user->isAdmin() && ! $item->trashed();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, Item $item): bool
    {
        return $user->isAdmin();
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, Item $item): bool
    {
        // Hapus permanen hanya diizinkan pada barang terhapus yang belum memiliki riwayat permintaan.
        return $user->isAdmin() && $item->trashed() && $item->canBeForceDeleted();
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }
}
