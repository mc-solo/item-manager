<?php

namespace App\Providers;

use App\Models\Device;
use App\Models\User;
use App\Policies\DevicePolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Device::class, DevicePolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        // Admin-only area: the user list and role changes. A user
        // granted manage_users without the admin role can use it too.
        Gate::define('manage-users', fn (User $user) => $user->hasPermission(User::PERMISSION_MANAGE_USERS));

        // Changing the permission toggles themselves, separate from
        // managing users, so the two can be handed out separately.
        Gate::define('manage-permissions', fn (User $user) => $user->hasPermission(User::PERMISSION_MANAGE_PERMISSIONS));

        // Attendance: own clock in/out, the admin report, and
        // managing locations or correcting records are separate
        // toggles so they can be handed out separately.
        Gate::define('use-attendance', fn (User $user) => $user->hasPermission(User::PERMISSION_USE_ATTENDANCE));
        Gate::define('view-all-attendance', fn (User $user) => $user->hasPermission(User::PERMISSION_VIEW_ALL_ATTENDANCE));
        Gate::define('manage-attendance', fn (User $user) => $user->hasPermission(User::PERMISSION_MANAGE_ATTENDANCE));

        // Inventory custody log: viewing and managing are separate
        // toggles; deleting an item stays admin only in the controller.
        Gate::define('view-inventory', fn (User $user) => $user->hasPermission(User::PERMISSION_VIEW_INVENTORY));
        Gate::define('manage-inventory', fn (User $user) => $user->hasPermission(User::PERMISSION_MANAGE_INVENTORY));
    }
}
