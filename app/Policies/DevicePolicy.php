<?php

namespace App\Policies;

use App\Models\Device;
use App\Models\User;

class DevicePolicy
{
    /**
     * Per-user permissions, from User::hasPermission(). The role is
     * only the default: a toggle in Manage Users can grant or take
     * away any one of these without changing the role. With no
     * overrides stored, these are exactly the old fixed rules.
     *
     * A user without view_all_orders only ever touches orders
     * assigned to them, even when they hold the action permission.
     * The list itself is also scoped in Device::scopeForUser, this
     * is the direct-URL guard.
     */
    private function canSee(User $user, Device $device): bool
    {
        return $user->hasPermission(User::PERMISSION_VIEW_ALL_ORDERS)
            || $device->assigned_to === $user->id;
    }

    public function viewAny(User $user): bool
    {
        return $user->hasPermission(User::PERMISSION_VIEW_ORDERS);
    }

    public function view(User $user, Device $device): bool
    {
        return $user->hasPermission(User::PERMISSION_VIEW_ORDERS)
            && $this->canSee($user, $device);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(User::PERMISSION_CREATE_ORDERS);
    }

    public function update(User $user, Device $device): bool
    {
        return $user->hasPermission(User::PERMISSION_EDIT_ORDERS)
            && $this->canSee($user, $device);
    }

    public function complete(User $user, Device $device): bool
    {
        return $user->hasPermission(User::PERMISSION_COMPLETE_ORDERS)
            && $this->canSee($user, $device);
    }

    public function export(User $user): bool
    {
        return $user->hasPermission(User::PERMISSION_EXPORT_ORDERS);
    }

    public function bulkUpdate(User $user): bool
    {
        return $user->hasPermission(User::PERMISSION_BULK_UPDATE_ORDERS);
    }

    /**
     * Only a user with delete_orders can delete. Others get a 403,
     * they do not just lose the button in the UI.
     */
    public function delete(User $user, Device $device): bool
    {
        return $user->hasPermission(User::PERMISSION_DELETE_ORDERS)
            && $this->canSee($user, $device);
    }

    public function bulkDelete(User $user): bool
    {
        return $user->hasPermission(User::PERMISSION_BULK_DELETE_ORDERS);
    }
}
