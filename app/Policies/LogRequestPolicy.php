<?php

namespace App\Policies;

use App\Models\LogRequest;
use App\Models\User;

/**
 * Policy otorisasi Log Barang: append-only dan hanya dapat dilihat oleh Admin.
 */
class LogRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, LogRequest $logRequest): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, LogRequest $logRequest): bool
    {
        return false;
    }

    public function delete(User $user, LogRequest $logRequest): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, LogRequest $logRequest): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, LogRequest $logRequest): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }
}
