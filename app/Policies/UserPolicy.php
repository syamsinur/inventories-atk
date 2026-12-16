<?php

namespace App\Policies;

use App\Models\User;

/**
 * Policy otorisasi Manajemen User (khusus Admin).
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, User $model): bool
    {
        // Admin dilarang menghapus akunnya sendiri maupun akun yang sudah memiliki riwayat transaksi.
        return $user->isAdmin() && $user->id !== $model->id && $model->canBeDeleted();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
