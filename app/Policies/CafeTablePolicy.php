<?php

namespace App\Policies;

use App\Models\CafeTable;
use App\Models\User;

class CafeTablePolicy
{
    public function viewAny(User $actor): bool
    {
        return in_array($actor->role, ['owner', 'cashier', 'kitchen', 'waiter'], true);
    }

    public function create(User $actor): bool
    {
        return $actor->role === 'owner';
    }

    public function updateStatus(User $actor, CafeTable $table): bool
    {
        return in_array($actor->role, ['owner', 'cashier', 'waiter'], true);
    }

    public function delete(User $actor, CafeTable $table): bool
    {
        return $actor->role === 'owner';
    }
}
