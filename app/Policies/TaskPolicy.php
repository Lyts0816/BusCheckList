<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessTaskModule();
    }

    public function view(User $user, Task $task): bool
    {
        return $user->canAccessTaskModule();
    }

    public function create(User $user): bool
    {
        return $user->canAccessTaskModule();
    }

    public function update(User $user, Task $task): bool
    {
        return $user->canAccessTaskModule();
    }

    public function delete(User $user, Task $task): bool
    {
        return $user->isAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user, Task $task): bool
    {
        return $user->isAdmin();
    }

    public function restoreAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function forceDelete(User $user, Task $task): bool
    {
        return $user->isAdmin();
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->isAdmin();
    }
}