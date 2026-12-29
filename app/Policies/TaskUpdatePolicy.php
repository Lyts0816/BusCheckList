<?php

namespace App\Policies;

use App\Models\TaskUpdate;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TaskUpdatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessTaskModule();
    }

    public function view(User $user, TaskUpdate $taskUpdate): bool
    {
        return $user->canAccessTaskModule();
    }

    public function create(User $user): bool
    {
        return $user->canAccessTaskModule();
    }

    public function update(User $user, TaskUpdate $taskUpdate): bool
    {
        return $user->canAccessTaskModule();
    }

    public function delete(User $user, TaskUpdate $taskUpdate): bool
    {
        return $user->isAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user, TaskUpdate $taskUpdate): bool
    {
        return $user->isAdmin();
    }

    public function restoreAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function forceDelete(User $user, TaskUpdate $taskUpdate): bool
    {
        return $user->isAdmin();
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->isAdmin();
    }
}
