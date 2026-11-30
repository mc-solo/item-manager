<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-users');

        return view('admin.users.index', [
            'users' => User::orderBy('name')->paginate(20),
            'permissions' => User::PERMISSIONS,
            'permissionLabels' => User::PERMISSION_LABELS,
            'permissionDescriptions' => User::PERMISSION_DESCRIPTIONS,
            'permissionGroups' => User::PERMISSION_GROUPS,
            'canManagePermissions' => request()->user()?->can('manage-permissions') ?? false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-users');
        Gate::authorize('create', User::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'lowercase', 'min:3', 'max:30', 'regex:/^[a-z0-9._-]+$/', 'unique:users,username'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'string', 'in:'.implode(',', User::ROLES)],
        ]);

        $validated['password'] = Hash::make($validated['password']);

        $user = User::create($validated);

        return back()->with('success', "{$user->name} created as {$user->role}. They can log in with username {$user->username} and their password.");
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-users');
        Gate::authorize('updateRole', $user);

        $validated = $request->validate([
            'role' => 'required|string|in:' . implode(',', User::ROLES),
        ]);

        if ($error = $user->roleChangeError($request->user(), $validated['role'])) {
            return back()->withErrors(['role' => $error]);
        }

        // A role change resets the toggles to the new role defaults,
        // so a stale override is never silently kept after a move.
        $user->update(['role' => $validated['role'], 'permissions' => null]);

        return back()->with('success', "{$user->name} is now {$validated['role']}. Permissions reset to the {$validated['role']} defaults.");
    }

    public function updatePermissions(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-permissions');
        Gate::authorize('updatePermissions', $user);

        $validated = $request->validate([
            'permissions' => ['required', 'array'],
            'permissions.*' => ['boolean'],
        ]);

        $incoming = array_intersect_key($validated['permissions'], array_flip(User::PERMISSIONS));
        $effective = array_merge($user->effectivePermissions(), array_map(fn ($value) => (bool) $value, $incoming));

        if ($error = $user->permissionChangeError($request->user(), $effective)) {
            return back()->withErrors(['permissions' => $error]);
        }

        $user->update(['permissions' => $effective]);

        return back()->with('success', "Permissions updated for {$user->name}.");
    }

    /**
     * Reset a user's toggles to their role defaults, by clearing
     * the stored overrides. The user keeps their role.
     */
    public function resetPermissions(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-permissions');
        Gate::authorize('updatePermissions', $user);

        if ($error = $user->permissionResetError($request->user())) {
            return back()->withErrors(['permissions' => $error]);
        }

        $user->update(['permissions' => null]);

        return back()->with('success', "Permissions reset to the {$user->role} defaults for {$user->name}.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-users');
        Gate::authorize('resetPassword', $user);

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user->update(['password' => Hash::make($validated['password'])]);

        return back()->with('success', "Password reset for {$user->name}. Tell them their new password.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manage-users');
        Gate::authorize('delete', $user);

        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'You cannot delete your own account.']);
        }

        if ($user->isAdmin() && User::where('role', User::ROLE_ADMIN)->count() <= 1) {
            return back()->withErrors(['user' => 'You cannot delete the last admin.']);
        }

        $user->delete();

        return back()->with('success', "{$user->name} deleted.");
    }
}
