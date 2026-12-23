<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->role === 'owner';
    }

    public function view(User $actor, User $target): bool
    {
        return $actor->role === 'owner' || $actor->id === $target->id;
    }

    public function create(User $actor): bool
    {
        return $actor->role === 'owner';
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->role === 'owner';
    }

    public function delete(User $actor, User $target): bool
    {
        return $actor->role === 'owner' && $actor->id !== $target->id;
    }
}
