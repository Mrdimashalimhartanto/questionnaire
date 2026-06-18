<?php

namespace App\Policies\Concerns;

use App\Models\Broker;
use App\Models\User;

trait AuthorizesFilamentAccess
{
    /**
     * Broker panel auth uses App\Models\Broker; admin panel uses App\Models\User.
     * Shield-generated policies only type-hint User — this bypass runs first.
     */
    public function before(mixed $user, string $ability): ?bool
    {
        if ($user instanceof Broker) {
            return true;
        }

        if ($user instanceof User && method_exists($user, 'hasRole') && $user->hasRole('super_admin')) {
            return true;
        }

        return null;
    }
}
