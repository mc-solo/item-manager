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
    }
}
