<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Broker;
use Spatie\Permission\Models\Role;
use Illuminate\Auth\Access\HandlesAuthorization;

class RolePolicy
{
    use HandlesAuthorization;

    public function viewAny(User|Broker $actor): bool
    {
        return $actor->can('view_any_role');
    }

    public function view(User|Broker $actor, Role $role): bool
    {
        return $actor->can('view_role');
    }

    public function create(User|Broker $actor): bool
    {
        return $actor->can('create_role');
    }

    public function update(User|Broker $actor, Role $role): bool
    {
        return $actor->can('update_role');
    }

    public function delete(User|Broker $actor, Role $role): bool
    {
        return $actor->can('delete_role');
    }

    public function deleteAny(User|Broker $actor): bool
    {
        return $actor->can('delete_any_role');
    }

    public function forceDelete(User|Broker $actor, Role $role): bool
    {
        return $actor->can('force_delete_role');
    }

    public function forceDeleteAny(User|Broker $actor): bool
    {
        return $actor->can('force_delete_any_role');
    }

    public function restore(User|Broker $actor, Role $role): bool
    {
        return $actor->can('restore_role');
    }

    public function restoreAny(User|Broker $actor): bool
    {
        return $actor->can('restore_any_role');
    }

    public function replicate(User|Broker $actor, Role $role): bool
    {
        return $actor->can('replicate_role');
    }

    public function reorder(User|Broker $actor): bool
    {
        return $actor->can('reorder_role');
    }
}
