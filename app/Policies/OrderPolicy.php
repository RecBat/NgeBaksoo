<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Order;

class OrderPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return $admin->canAccessSeller();
    }

    public function view(Admin $admin, Order $order): bool
    {
        return $admin->canAccessSeller();
    }

    public function advance(Admin $admin, Order $order): bool
    {
        return in_array($admin->role, ['owner', 'staff'], true);
    }

    public function confirmCash(Admin $admin, Order $order): bool
    {
        return in_array($admin->role, ['owner', 'cashier'], true);
    }
}
