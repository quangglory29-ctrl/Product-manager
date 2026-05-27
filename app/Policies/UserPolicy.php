<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isSuperAdmin();
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->isSuperAdmin();
    }

    public function delete(User $actor, User $target): bool
    {
        return $actor->isSuperAdmin();
    }
}
