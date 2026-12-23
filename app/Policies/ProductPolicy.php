<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function viewAny(User $actor): bool
    {
        return in_array($actor->role, ['owner', 'cashier', 'kitchen', 'waiter'], true);
    }

    public function create(User $actor): bool
    {
        return $actor->role === 'owner';
    }

    public function update(User $actor, Product $product): bool
    {
        return $actor->role === 'owner';
    }

    public function delete(User $actor, Product $product): bool
    {
        return $actor->role === 'owner';
    }
}
