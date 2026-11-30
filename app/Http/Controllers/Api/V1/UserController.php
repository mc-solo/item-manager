<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    /**
     * List users for Manage Users in the Flutter app. Same rules
     * as the web list: only a user with manage_users can open it,
     * and each user comes with their effective permissions so the
     * app can show the toggles and the Custom / Role default badge.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('manage-users');

        $users = User::orderBy('name')->paginate(20);

        return response()->json([
            'data' => $users->getCollection()->map(fn (User $user) => $user->apiPayload())->values()->all(),
            'meta' => [
                'current_page' => $users->currentPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
                'last_page' => $users->lastPage(),
            ],
        ]);
    }

    /**
     * Change a user's role. Same guards as the web: an admin
     * cannot demote themselves or the last admin, and the change
     * resets that user's toggles to the new role defaults.
     */
    public function updateRole(Request $request, User $user): JsonResponse
    {
        Gate::authorize('manage-users');
        Gate::authorize('updateRole', $user);

        $validated = $request->validate([
            'role' => 'required|string|in:' . implode(',', User::ROLES),
        ]);

        if ($error = $user->roleChangeError($request->user(), $validated['role'])) {
            return response()->json(['message' => $error, 'errors' => ['role' => [$error]]], 422);
        }

        $user->update(['role' => $validated['role'], 'permissions' => null]);

        return response()->json(['data' => $user->fresh()->apiPayload()]);
    }

    /**
     * Update one user's permission toggles. Same guards as the
     * web: only a user with manage_permissions, no removing your
     * own manage_users / manage_permissions, and no removing the
     * last holder of either.
     */
    public function updatePermissions(Request $request, User $user): JsonResponse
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
            return response()->json(['message' => $error, 'errors' => ['permissions' => [$error]]], 422);
        }

        $user->update(['permissions' => $effective]);

        return response()->json(['data' => $user->fresh()->apiPayload()]);
    }

    /** Reset one user's toggles to their role defaults. */
    public function resetPermissions(Request $request, User $user): JsonResponse
    {
        Gate::authorize('manage-permissions');
        Gate::authorize('updatePermissions', $user);

        if ($error = $user->permissionResetError($request->user())) {
            return response()->json(['message' => $error, 'errors' => ['permissions' => [$error]]], 422);
        }

        $user->update(['permissions' => null]);

        return response()->json(['data' => $user->fresh()->apiPayload()]);
    }
}
