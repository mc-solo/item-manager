@component('components.layouts.app')
@section('title', __('Manage Users'))

<style>
.perm-toggle { position: absolute; opacity: 0; width: 1px; height: 1px; }
.perm-switch { width: 44px; height: 26px; border-radius: 9999px; background: #d4d4d4; display: inline-flex; align-items: center; flex-shrink: 0; transition: background .15s; }
.perm-knob { width: 20px; height: 20px; border-radius: 9999px; background: #fff; margin-left: 3px; transition: transform .15s; box-shadow: 0 1px 2px rgba(0, 0, 0, .2); }
.perm-toggle:checked + .perm-switch { background: #171717; }
.perm-toggle:checked + .perm-switch .perm-knob { transform: translateX(18px); }
.perm-toggle:focus-visible + .perm-switch { outline: 2px solid #171717; outline-offset: 2px; }
.perm-toggle:disabled + .perm-switch { opacity: .45; }
.dark .perm-toggle:checked + .perm-switch { background: #fafafa; }
.dark .perm-toggle:checked + .perm-switch .perm-knob { background: #171717; }
.dark .perm-toggle:focus-visible + .perm-switch { outline-color: #fafafa; }
.disclosure summary { list-style: none; }
.disclosure summary::-webkit-details-marker { display: none; }
.disclosure summary::marker { content: ''; }
.disclosure .chev { transition: transform .15s; }
.disclosure[open] .chev { transform: rotate(90deg); }
</style>

<div class="mx-auto max-w-4xl p-4 sm:p-6">
    <h1 class="mb-2 text-2xl font-bold text-neutral-900 dark:text-neutral-100">Manage Users</h1>
    <p class="mb-6 text-sm text-neutral-500">Roles are the defaults. Use the permission toggles below to grant or take away one permission at a time, without changing a role. Changing a role resets that user's toggles to the new role defaults.</p>

    @if (session('success'))
        <div class="mb-4 rounded-lg border border-neutral-300 bg-neutral-100 px-3 py-2 text-sm text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-neutral-300 bg-neutral-100 px-3 py-2 text-sm text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">{{ $errors->first() }}</div>
    @endif

    <details @if($errors->any()) open @endif class="disclosure mb-8 rounded-xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-700 dark:bg-neutral-900">
        <summary class="flex cursor-pointer items-center gap-2 p-4 text-lg font-semibold text-neutral-900 sm:p-6 dark:text-neutral-100"><flux:icon.chevron-right class="chev size-5 shrink-0 text-neutral-500" />Add user</summary>
        <div class="px-4 pb-4 sm:px-6 sm:pb-6">
            <p class="mb-4 text-sm text-neutral-500">Create a user account. Give them the username and password, they log in with those.</p>
            <form method="POST" action="{{ route('admin.users.store') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                @csrf
                <div>
                    <label for="name" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Name</label>
                    <input type="text" name="name" id="name" value="{{ old('name') }}" placeholder="Miki" required maxlength="255"
                        class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                </div>
                <div>
                    <label for="username" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Username</label>
                    <input type="text" name="username" id="username" value="{{ old('username') }}" placeholder="miki" required minlength="3" maxlength="30" pattern="[a-z0-9._-]+"
                        class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                    <p class="mt-1 text-xs text-neutral-500">Lowercase letters, numbers, dot, dash and underscore only.</p>
                </div>
                <div>
                    <label for="email" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Email</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" placeholder="miki@example.com" required maxlength="255"
                        class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                </div>
                <div>
                    <label for="role" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Role</label>
                    <select name="role" id="role" required
                        class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                        <option value="hardware_technician" @selected(old('role', 'hardware_technician') === 'hardware_technician')>Hardware technician</option>
                        <option value="software_technician" @selected(old('role') === 'software_technician')>Software technician</option>
                        <option value="reception" @selected(old('role') === 'reception')>Reception</option>
                        <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                    </select>
                </div>
                <div>
                    <label for="password" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Password</label>
                    <input type="password" name="password" id="password" required minlength="8" autocomplete="new-password"
                        class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                </div>
                <div>
                    <label for="password_confirmation" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Confirm password</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" required minlength="8" autocomplete="new-password"
                        class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-neutral-900 px-4 py-2 text-sm font-semibold text-white hover:bg-neutral-700 sm:w-auto dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-neutral-200">
                        <flux:icon.user-plus class="size-5" />
                        Create user
                    </button>
                </div>
            </form>
        </div>
    </details>

    {{-- User list as a table on tablet and up. --}}
    <div class="hidden overflow-x-auto rounded-xl border border-neutral-200 bg-white md:block dark:border-neutral-700 dark:bg-neutral-900">
        <table class="min-w-full divide-y divide-neutral-200 text-sm dark:divide-neutral-700">
            <thead class="bg-neutral-50 dark:bg-neutral-800">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Name</th>
                    <th class="hidden px-4 py-3 text-left text-xs font-semibold uppercase lg:table-cell">Username</th>
                    <th class="hidden px-4 py-3 text-left text-xs font-semibold uppercase md:table-cell">Email</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Role</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                @foreach ($users as $user)
                    <tr class="align-top">
                        <td class="px-4 py-3 font-medium whitespace-nowrap">{{ $user->name }}</td>
                        <td class="hidden px-4 py-3 whitespace-nowrap lg:table-cell">{{ $user->username ?? '-' }}</td>
                        <td class="hidden px-4 py-3 md:table-cell">{{ $user->email }}</td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('admin.users.role', $user) }}" class="flex items-center gap-2" @if ($user->permissions !== null) onsubmit="return confirm('Saving a new role will reset the custom permissions for this user to the new role defaults. Continue?');" @endif>
                                @csrf
                                @method('PUT')
                                <select name="role" aria-label="Role for {{ $user->name }}" class="rounded-lg border border-neutral-300 bg-white px-2 py-1 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                                    <option value="admin" @selected($user->role === 'admin')>Admin</option>
                                    <option value="hardware_technician" @selected($user->role === 'hardware_technician')>Hardware technician</option>
                                    <option value="software_technician" @selected($user->role === 'software_technician')>Software technician</option>
                                    <option value="reception" @selected($user->role === 'reception')>Reception</option>
                                </select>
                                <button type="submit" aria-label="Save role for {{ $user->name }}" class="inline-flex h-8 shrink-0 items-center gap-1.5 rounded-lg bg-neutral-900 px-3 text-sm font-semibold text-white hover:bg-neutral-700 dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-neutral-200">
                                    <flux:icon.check class="size-4" />
                                    Save role
                                </button>
                            </form>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-col items-end gap-2">
                                <form method="POST" action="{{ route('admin.users.reset-password', $user) }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PUT')
                                    <input type="password" name="password" placeholder="New password" required minlength="8" aria-label="New password for {{ $user->name }}"
                                        class="w-32 rounded-lg border border-neutral-300 bg-white px-2 py-1 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                                    <button type="submit" title="Reset password" aria-label="Reset password for {{ $user->name }}" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-neutral-700 hover:bg-neutral-100 focus:outline-none dark:text-neutral-200 dark:hover:bg-neutral-800">
                                        <flux:icon.key class="size-5" />
                                        <span class="sr-only">Reset password</span>
                                    </button>
                                </form>
                                @if (! $user->is(auth()->user()))
                                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Delete {{ $user->name }}? This cannot be undone.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" title="Delete user" aria-label="Delete user {{ $user->name }}" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-neutral-700 hover:bg-neutral-100 focus:outline-none dark:text-neutral-200 dark:hover:bg-neutral-800">
                                        <flux:icon.trash class="size-5" />
                                        <span class="sr-only">Delete user</span>
                                    </button>
                                </form>
                                @else
                                <span class="text-xs text-neutral-400" title="You cannot delete your own account">You</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Same user list as cards on a phone, no sideways scroll. --}}
    <div class="md:hidden">
        @foreach ($users as $user)
            <div class="mb-4 rounded-xl border border-neutral-200 bg-white p-4 shadow-sm dark:border-neutral-700 dark:bg-neutral-900">
                <h3 class="text-base font-semibold text-neutral-900 dark:text-neutral-100">{{ $user->name }}</h3>
                <p class="mb-4 text-sm text-neutral-500">{{ $user->username ?? '-' }} &middot; {{ $user->email }}</p>
                <form method="POST" action="{{ route('admin.users.role', $user) }}" class="mb-4" @if ($user->permissions !== null) onsubmit="return confirm('Saving a new role will reset the custom permissions for this user to the new role defaults. Continue?');" @endif>
                    @csrf
                    @method('PUT')
                    <label class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Role</label>
                    <select name="role" aria-label="Role for {{ $user->name }}" class="mb-2 w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                        <option value="admin" @selected($user->role === 'admin')>Admin</option>
                        <option value="hardware_technician" @selected($user->role === 'hardware_technician')>Hardware technician</option>
                        <option value="software_technician" @selected($user->role === 'software_technician')>Software technician</option>
                        <option value="reception" @selected($user->role === 'reception')>Reception</option>
                    </select>
                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-neutral-900 px-4 py-2 text-sm font-semibold text-white hover:bg-neutral-700 dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-neutral-200">Save role</button>
                </form>
                <form method="POST" action="{{ route('admin.users.reset-password', $user) }}" class="mb-4">
                    @csrf
                    @method('PUT')
                    <label class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">New password</label>
                    <input type="password" name="password" placeholder="New password" required minlength="8" aria-label="New password for {{ $user->name }}"
                        class="mb-2 w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-900 hover:bg-neutral-100 dark:border-neutral-700 dark:text-neutral-100 dark:hover:bg-neutral-800">Reset password</button>
                </form>
                @if (! $user->is(auth()->user()))
                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Delete {{ $user->name }}? This cannot be undone.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-900 hover:bg-neutral-100 dark:border-neutral-700 dark:text-neutral-100 dark:hover:bg-neutral-800">Delete user</button>
                </form>
                @else
                <p class="text-xs text-neutral-400">This is you. You cannot delete your own account.</p>
                @endif
            </div>
        @endforeach
    </div>
    <div class="mt-4">{{ $users->links() }}</div>

    <div class="mt-8">
        <h2 class="mb-1 text-lg font-semibold text-neutral-900 dark:text-neutral-100">Permissions</h2>
        @if ($canManagePermissions)
            <p class="mb-4 text-sm text-neutral-500">Tap a user to open their toggles. A switch on is black. Saving takes effect on the next request, no deploy needed. You cannot remove your own Manage users or Manage permissions toggle.</p>
            @foreach ($users as $user)
                <details class="disclosure mb-4 rounded-xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-700 dark:bg-neutral-900">
                    <summary class="flex cursor-pointer items-start gap-2 p-4 sm:p-6">
                        <flux:icon.chevron-right class="chev mt-1 size-5 shrink-0 text-neutral-500" />
                        <span class="min-w-0">
                            <span class="text-base font-semibold text-neutral-900 dark:text-neutral-100">{{ $user->name }}</span>
                            <span class="text-sm text-neutral-500">({{ $user->role }})</span>
                            @if ($user->permissions !== null)
                                <span class="ml-2 inline-flex items-center rounded-lg bg-neutral-900 px-2 py-1 text-xs font-semibold text-white dark:bg-neutral-100 dark:text-neutral-900">Custom</span>
                            @else
                                <span class="ml-2 inline-flex items-center rounded-lg border border-neutral-300 px-2 py-1 text-xs font-semibold text-neutral-500 dark:border-neutral-700">Role default</span>
                            @endif
                            <span class="block text-sm text-neutral-500">{{ $user->username ?? $user->email }} &middot; Edit permissions</span>
                        </span>
                    </summary>
                    <div class="px-4 pb-4 sm:px-6 sm:pb-6">
                        <form method="POST" action="{{ route('admin.users.permissions', $user) }}" data-permissions-form>
                            @csrf
                            @method('PUT')
                            @foreach ($permissionGroups as $groupName => $groupPermissions)
                                <h3 class="mb-2 mt-4 text-sm font-semibold uppercase text-neutral-500 first:mt-0">{{ $groupName }}</h3>
                                <div class="divide-y divide-neutral-200 dark:divide-neutral-800">
                                    @foreach ($groupPermissions as $permission)
                                        <label style="display: flex; align-items: center; justify-content: space-between; gap: 1rem; min-height: 3rem; padding: 0.5rem 0; cursor: pointer;">
                                            <span style="flex: 1 1 auto; min-width: 0;">
                                                <span class="block text-sm font-medium text-neutral-700 dark:text-neutral-200">{{ $permissionLabels[$permission] ?? $permission }}</span>
                                                <span class="block text-xs text-neutral-500">{{ $permissionDescriptions[$permission] ?? '' }}</span>
                                            </span>
                                            <input type="checkbox" class="perm-toggle" name="permissions[{{ $permission }}]" value="1" @checked($user->effectivePermissions()[$permission] ?? false) @disabled($user->is(auth()->user()) && in_array($permission, ['manage_users', 'manage_permissions'], true))>
                                            <span class="perm-switch" aria-hidden="true"><span class="perm-knob"></span></span>
                                            @if (! ($user->is(auth()->user()) && in_array($permission, ['manage_users', 'manage_permissions'], true)))
                                                <input type="hidden" name="permissions[{{ $permission }}]" value="0">
                                            @endif
                                        </label>
                                    @endforeach
                                </div>
                            @endforeach
                            <p class="mt-4 text-sm font-medium text-neutral-900 dark:text-neutral-100" data-unsaved hidden>Unsaved changes. Save below.</p>
                            <div class="mt-4 flex flex-col gap-2 sm:flex-row">
                                <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-neutral-900 px-4 py-2 text-sm font-semibold text-white hover:bg-neutral-700 sm:w-auto dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-neutral-200">
                                    Save permissions for {{ $user->name }}
                                </button>
                            </div>
                        </form>
                        @if ($user->permissions !== null)
                            <form method="POST" action="{{ route('admin.users.permissions.reset', $user) }}" class="mt-2" onsubmit="return confirm('Reset {{ $user->name }} permissions to the {{ $user->role }} defaults?');">
                                @csrf
                                @method('PUT')
                                <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-900 hover:bg-neutral-100 sm:w-auto dark:border-neutral-700 dark:text-neutral-100 dark:hover:bg-neutral-800">Reset to role defaults</button>
                            </form>
                        @endif
                    </div>
                </details>
            @endforeach
            <script>
                document.querySelectorAll('[data-permissions-form]').forEach(function (form) {
                    form.addEventListener('change', function () {
                        var note = form.querySelector('[data-unsaved]');
                        if (note) note.hidden = false;
                    });
                });
            </script>
        @else
            <p class="text-sm text-neutral-500">Permission toggles can only be changed by a user with the Manage permissions permission.</p>
        @endif
    </div>
</div>
@endcomponent
