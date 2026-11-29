<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(User::PERMISSION_MANAGE_USERS);
    }

    public function view(User $user, User $target): bool
    {
        return $user->hasPermission(User::PERMISSION_MANAGE_USERS);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(User::PERMISSION_MANAGE_USERS);
    }

    public function delete(User $user, User $target): bool
    {
        return $user->hasPermission(User::PERMISSION_MANAGE_USERS) && ! $user->is($target);
    }

    public function resetPassword(User $user, User $target): bool
    {
        return $user->hasPermission(User::PERMISSION_MANAGE_USERS);
    }

    /**
     * Only a user with manage_users can change roles. An admin
     * cannot demote themselves, that check lives in the
     * controller so the last admin cannot lock the shop out.
     * Changing a role also resets that user's permission
     * overrides to the new role defaults.
     */
    public function updateRole(User $user, User $target): bool
    {
        return $user->hasPermission(User::PERMISSION_MANAGE_USERS);
    }

    /**
     * Changing the toggles themselves needs manage_permissions,
     * separate from manage_users, so a user can be allowed to
     * create users without being allowed to hand out permissions.
     */
    public function updatePermissions(User $user, User $target): bool
    {
        return $user->hasPermission(User::PERMISSION_MANAGE_PERMISSIONS);
    }
}
