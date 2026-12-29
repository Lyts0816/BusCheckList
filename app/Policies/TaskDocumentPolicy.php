<?php

namespace App\Policies;

use App\Models\TaskDocument;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TaskDocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessTaskModule();
    }

    public function view(User $user, TaskDocument $document): bool
    {
        return $user->canAccessTaskModule();
    }

    public function create(User $user): bool
    {
        return $user->canAccessTaskModule();
    }

    public function update(User $user, TaskDocument $document): bool
    {
        return $user->canAccessTaskModule();
    }

    public function delete(User $user, TaskDocument $document): bool
    {
        return $user->isAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user, TaskDocument $document): bool
    {
        return $user->isAdmin();
    }

    public function restoreAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function forceDelete(User $user, TaskDocument $document): bool
    {
        return $user->isAdmin();
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->isAdmin();
    }
}
