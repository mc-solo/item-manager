<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    public const ROLE_ADMIN = 'admin';

    public const ROLE_HARDWARE_TECHNICIAN = 'hardware_technician';

    public const ROLE_SOFTWARE_TECHNICIAN = 'software_technician';

    public const ROLE_RECEPTION = 'reception';

    public const ROLES = [self::ROLE_ADMIN, self::ROLE_HARDWARE_TECHNICIAN, self::ROLE_SOFTWARE_TECHNICIAN, self::ROLE_RECEPTION];

    public const TECHNICIAN_ROLES = [self::ROLE_HARDWARE_TECHNICIAN, self::ROLE_SOFTWARE_TECHNICIAN];

    /** One toggle per permission in Manage Users. */
    public const PERMISSION_VIEW_ORDERS = 'view_orders';

    public const PERMISSION_VIEW_ALL_ORDERS = 'view_all_orders';

    public const PERMISSION_CREATE_ORDERS = 'create_orders';

    public const PERMISSION_EDIT_ORDERS = 'edit_orders';

    public const PERMISSION_ASSIGN_ORDERS = 'assign_orders';

    public const PERMISSION_COMPLETE_ORDERS = 'complete_orders';

    public const PERMISSION_DELETE_ORDERS = 'delete_orders';

    public const PERMISSION_EXPORT_ORDERS = 'export_orders';

    public const PERMISSION_BULK_UPDATE_ORDERS = 'bulk_update_orders';

    public const PERMISSION_BULK_DELETE_ORDERS = 'bulk_delete_orders';

    public const PERMISSION_VIEW_QUICK_ORDERS = 'view_quick_orders';

    public const PERMISSION_CREATE_QUICK_ORDERS = 'create_quick_orders';

    public const PERMISSION_DELETE_QUICK_ORDERS = 'delete_quick_orders';

    public const PERMISSION_MANAGE_USERS = 'manage_users';

    public const PERMISSION_MANAGE_PERMISSIONS = 'manage_permissions';

    public const PERMISSION_USE_ATTENDANCE = 'use_attendance';

    public const PERMISSION_VIEW_ALL_ATTENDANCE = 'view_all_attendance';

    public const PERMISSION_MANAGE_ATTENDANCE = 'manage_attendance';

    public const PERMISSION_VIEW_INVENTORY = 'view_inventory';

    public const PERMISSION_MANAGE_INVENTORY = 'manage_inventory';

    public const PERMISSIONS = [
        self::PERMISSION_VIEW_ORDERS,
        self::PERMISSION_VIEW_ALL_ORDERS,
        self::PERMISSION_CREATE_ORDERS,
        self::PERMISSION_EDIT_ORDERS,
        self::PERMISSION_ASSIGN_ORDERS,
        self::PERMISSION_COMPLETE_ORDERS,
        self::PERMISSION_DELETE_ORDERS,
        self::PERMISSION_EXPORT_ORDERS,
        self::PERMISSION_BULK_UPDATE_ORDERS,
        self::PERMISSION_BULK_DELETE_ORDERS,
        self::PERMISSION_VIEW_QUICK_ORDERS,
        self::PERMISSION_CREATE_QUICK_ORDERS,
        self::PERMISSION_DELETE_QUICK_ORDERS,
        self::PERMISSION_MANAGE_USERS,
        self::PERMISSION_MANAGE_PERMISSIONS,
        self::PERMISSION_USE_ATTENDANCE,
        self::PERMISSION_VIEW_ALL_ATTENDANCE,
        self::PERMISSION_MANAGE_ATTENDANCE,
        self::PERMISSION_VIEW_INVENTORY,
        self::PERMISSION_MANAGE_INVENTORY,
    ];

    public const PERMISSION_LABELS = [
        self::PERMISSION_VIEW_ORDERS => 'View orders',
        self::PERMISSION_VIEW_ALL_ORDERS => 'View all orders',
        self::PERMISSION_CREATE_ORDERS => 'Create orders',
        self::PERMISSION_EDIT_ORDERS => 'Edit orders',
        self::PERMISSION_ASSIGN_ORDERS => 'Assign orders',
        self::PERMISSION_COMPLETE_ORDERS => 'Complete orders',
        self::PERMISSION_DELETE_ORDERS => 'Delete orders',
        self::PERMISSION_EXPORT_ORDERS => 'Export orders (CSV)',
        self::PERMISSION_BULK_UPDATE_ORDERS => 'Bulk update orders',
        self::PERMISSION_BULK_DELETE_ORDERS => 'Bulk delete orders',
        self::PERMISSION_VIEW_QUICK_ORDERS => 'View quick orders',
        self::PERMISSION_CREATE_QUICK_ORDERS => 'Register quick orders',
        self::PERMISSION_DELETE_QUICK_ORDERS => 'Delete quick orders',
        self::PERMISSION_MANAGE_USERS => 'Manage users',
        self::PERMISSION_MANAGE_PERMISSIONS => 'Manage permissions',
        self::PERMISSION_USE_ATTENDANCE => 'Use attendance',
        self::PERMISSION_VIEW_ALL_ATTENDANCE => 'View all attendance',
        self::PERMISSION_MANAGE_ATTENDANCE => 'Manage attendance',
        self::PERMISSION_VIEW_INVENTORY => 'View inventory',
        self::PERMISSION_MANAGE_INVENTORY => 'Manage inventory',
    ];

    public const PERMISSION_DESCRIPTIONS = [
        self::PERMISSION_VIEW_ORDERS => 'Can open the orders list and view orders they can see.',
        self::PERMISSION_VIEW_ALL_ORDERS => 'Can see every order, not only orders assigned to them.',
        self::PERMISSION_CREATE_ORDERS => 'Can add new orders.',
        self::PERMISSION_EDIT_ORDERS => 'Can edit orders they can see.',
        self::PERMISSION_ASSIGN_ORDERS => 'Can assign orders to a technician.',
        self::PERMISSION_COMPLETE_ORDERS => 'Can mark orders they can see as completed.',
        self::PERMISSION_DELETE_ORDERS => 'Can delete orders they can see.',
        self::PERMISSION_EXPORT_ORDERS => 'Can export the orders list as CSV.',
        self::PERMISSION_BULK_UPDATE_ORDERS => 'Can change the status of many orders at once.',
        self::PERMISSION_BULK_DELETE_ORDERS => 'Can delete many orders at once.',
        self::PERMISSION_VIEW_QUICK_ORDERS => 'Can open the Quick orders tab and see quick orders.',
        self::PERMISSION_CREATE_QUICK_ORDERS => 'Can register a quick order.',
        self::PERMISSION_DELETE_QUICK_ORDERS => 'Can delete quick orders.',
        self::PERMISSION_MANAGE_USERS => 'Can open Manage Users and create users, change roles, reset passwords and delete users.',
        self::PERMISSION_MANAGE_PERMISSIONS => 'Can change these permission toggles.',
        self::PERMISSION_USE_ATTENDANCE => 'Can clock in and out and view their own attendance.',
        self::PERMISSION_VIEW_ALL_ATTENDANCE => 'Can view and export attendance for every employee.',
        self::PERMISSION_MANAGE_ATTENDANCE => 'Can manage attendance locations and correct attendance records.',
        self::PERMISSION_VIEW_INVENTORY => 'Can open the Inventory tab and see received customer items.',
        self::PERMISSION_MANAGE_INVENTORY => 'Can add and edit inventory items and mark them returned. Deleting stays admin only.',
    ];

    /** Groups shown in Manage Users, in order. */
    public const PERMISSION_GROUPS = [
        'Orders' => [
            self::PERMISSION_VIEW_ORDERS,
            self::PERMISSION_VIEW_ALL_ORDERS,
            self::PERMISSION_CREATE_ORDERS,
            self::PERMISSION_EDIT_ORDERS,
            self::PERMISSION_ASSIGN_ORDERS,
            self::PERMISSION_COMPLETE_ORDERS,
            self::PERMISSION_DELETE_ORDERS,
            self::PERMISSION_EXPORT_ORDERS,
            self::PERMISSION_BULK_UPDATE_ORDERS,
            self::PERMISSION_BULK_DELETE_ORDERS,
        ],
        'Quick orders' => [
            self::PERMISSION_VIEW_QUICK_ORDERS,
            self::PERMISSION_CREATE_QUICK_ORDERS,
            self::PERMISSION_DELETE_QUICK_ORDERS,
        ],
        'Users' => [
            self::PERMISSION_MANAGE_USERS,
            self::PERMISSION_MANAGE_PERMISSIONS,
        ],
        'Attendance' => [
            self::PERMISSION_USE_ATTENDANCE,
            self::PERMISSION_VIEW_ALL_ATTENDANCE,
            self::PERMISSION_MANAGE_ATTENDANCE,
        ],
        'Inventory' => [
            self::PERMISSION_VIEW_INVENTORY,
            self::PERMISSION_MANAGE_INVENTORY,
        ],
    ];

    /**
     * The role defaults. These are exactly the old fixed rules:
     * admin can do everything, a technician can create, edit and
     * complete only their assigned orders, reception can add and
     * assign orders and view read-only. A null `permissions`
     * column means these defaults, so existing users are unchanged.
     */
    public static function rolePermissions(?string $role): array
    {
        $all = array_fill_keys(self::PERMISSIONS, true);

        $technician = [
            self::PERMISSION_VIEW_ORDERS => true,
            self::PERMISSION_VIEW_ALL_ORDERS => false,
            self::PERMISSION_CREATE_ORDERS => true,
            self::PERMISSION_EDIT_ORDERS => true,
            self::PERMISSION_ASSIGN_ORDERS => false,
            self::PERMISSION_COMPLETE_ORDERS => true,
            self::PERMISSION_DELETE_ORDERS => false,
            self::PERMISSION_EXPORT_ORDERS => false,
            self::PERMISSION_BULK_UPDATE_ORDERS => true,
            self::PERMISSION_BULK_DELETE_ORDERS => false,
            self::PERMISSION_VIEW_QUICK_ORDERS => true,
            self::PERMISSION_CREATE_QUICK_ORDERS => true,
            self::PERMISSION_DELETE_QUICK_ORDERS => false,
            self::PERMISSION_MANAGE_USERS => false,
            self::PERMISSION_MANAGE_PERMISSIONS => false,
            self::PERMISSION_USE_ATTENDANCE => true,
            self::PERMISSION_VIEW_ALL_ATTENDANCE => false,
            self::PERMISSION_MANAGE_ATTENDANCE => false,
            self::PERMISSION_VIEW_INVENTORY => true,
            self::PERMISSION_MANAGE_INVENTORY => false,
        ];

        $reception = [
            self::PERMISSION_VIEW_ORDERS => true,
            self::PERMISSION_VIEW_ALL_ORDERS => true,
            self::PERMISSION_CREATE_ORDERS => true,
            self::PERMISSION_EDIT_ORDERS => false,
            self::PERMISSION_ASSIGN_ORDERS => true,
            self::PERMISSION_COMPLETE_ORDERS => false,
            self::PERMISSION_DELETE_ORDERS => false,
            self::PERMISSION_EXPORT_ORDERS => false,
            self::PERMISSION_BULK_UPDATE_ORDERS => false,
            self::PERMISSION_BULK_DELETE_ORDERS => false,
            self::PERMISSION_VIEW_QUICK_ORDERS => true,
            self::PERMISSION_CREATE_QUICK_ORDERS => true,
            self::PERMISSION_DELETE_QUICK_ORDERS => false,
            self::PERMISSION_MANAGE_USERS => false,
            self::PERMISSION_MANAGE_PERMISSIONS => false,
            self::PERMISSION_USE_ATTENDANCE => true,
            self::PERMISSION_VIEW_ALL_ATTENDANCE => false,
            self::PERMISSION_MANAGE_ATTENDANCE => false,
            self::PERMISSION_VIEW_INVENTORY => true,
            self::PERMISSION_MANAGE_INVENTORY => true,
        ];

        return match ($role) {
            self::ROLE_ADMIN => $all,
            self::ROLE_HARDWARE_TECHNICIAN, self::ROLE_SOFTWARE_TECHNICIAN => $technician,
            self::ROLE_RECEPTION => $reception,
            default => array_fill_keys(self::PERMISSIONS, false),
        };
    }

    public static function roleLabel(string $role): string
    {
        return match ($role) {
            self::ROLE_ADMIN => 'Admin',
            self::ROLE_HARDWARE_TECHNICIAN => 'Hardware technician',
            self::ROLE_SOFTWARE_TECHNICIAN => 'Software technician',
            self::ROLE_RECEPTION => 'Reception',
            default => $role,
        };
    }

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'permissions',
    ];

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isTechnician(): bool
    {
        return in_array($this->role, self::TECHNICIAN_ROLES, true);
    }

    public function isHardwareTechnician(): bool
    {
        return $this->role === self::ROLE_HARDWARE_TECHNICIAN;
    }

    public function isSoftwareTechnician(): bool
    {
        return $this->role === self::ROLE_SOFTWARE_TECHNICIAN;
    }

    public function isReception(): bool
    {
        return $this->role === self::ROLE_RECEPTION;
    }

    public function assignedDevices()
    {
        return $this->hasMany(Device::class, 'assigned_to');
    }

    public function attendanceRecords()
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    /**
     * Effective permissions: role defaults, with the stored
     * per-user overrides on top. Unknown keys are ignored, so a
     * stale key can never grant anything.
     */
    public function effectivePermissions(): array
    {
        $permissions = self::rolePermissions($this->role);

        foreach ((array) ($this->permissions ?? []) as $key => $value) {
            if (in_array($key, self::PERMISSIONS, true)) {
                $permissions[$key] = (bool) $value;
            }
        }

        return $permissions;
    }

    public function hasPermission(string $permission): bool
    {
        return $this->effectivePermissions()[$permission] ?? false;
    }

    public function canManageUsers(): bool
    {
        return $this->hasPermission(self::PERMISSION_MANAGE_USERS);
    }

    public function canManagePermissions(): bool
    {
        return $this->hasPermission(self::PERMISSION_MANAGE_PERMISSIONS);
    }

    public function canUseAttendance(): bool
    {
        return $this->hasPermission(self::PERMISSION_USE_ATTENDANCE);
    }

    public function canViewAllAttendance(): bool
    {
        return $this->hasPermission(self::PERMISSION_VIEW_ALL_ATTENDANCE);
    }

    public function canManageAttendance(): bool
    {
        return $this->hasPermission(self::PERMISSION_MANAGE_ATTENDANCE);
    }

    public function canViewInventory(): bool
    {
        return $this->hasPermission(self::PERMISSION_VIEW_INVENTORY);
    }

    public function canManageInventory(): bool
    {
        return $this->hasPermission(self::PERMISSION_MANAGE_INVENTORY);
    }

    /** The user shape the API returns, for login, /user and /users. */
    public function apiPayload(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'email' => $this->email,
            'role' => $this->role,
            'permissions' => $this->effectivePermissions(),
            'has_custom_permissions' => $this->permissions !== null,
        ];
    }

    public static function countUsersWithPermission(string $permission, ?User $except = null): int
    {
        $query = self::query();

        if ($except) {
            $query->where('id', '!=', $except->id);
        }

        return $query->get()->filter(fn (User $other) => $other->hasPermission($permission))->count();
    }

    /**
     * Shared lockout guards for changing this user's toggles,
     * used by both the web and the API controllers so the two
     * can never drift apart. Returns an error message, or null
     * when the change is allowed.
     */
    public function permissionChangeError(User $actor, array $effective): ?string
    {
        if ($this->is($actor) && (! ($effective[self::PERMISSION_MANAGE_USERS] ?? false) || ! ($effective[self::PERMISSION_MANAGE_PERMISSIONS] ?? false))) {
            return 'You cannot remove your own manage users or manage permissions permission.';
        }

        foreach ([self::PERMISSION_MANAGE_USERS, self::PERMISSION_MANAGE_PERMISSIONS] as $permission) {
            if (! ($effective[$permission] ?? false) && self::countUsersWithPermission($permission, $this) < 1) {
                return 'You cannot remove the last user with the ' . self::PERMISSION_LABELS[$permission] . ' permission.';
            }
        }

        return null;
    }

    /** Same shared guards for resetting this user's toggles to their role defaults. */
    public function permissionResetError(User $actor): ?string
    {
        foreach ([self::PERMISSION_MANAGE_USERS, self::PERMISSION_MANAGE_PERMISSIONS] as $permission) {
            $roleDefault = self::rolePermissions($this->role)[$permission] ?? false;

            if ($this->is($actor) && $this->hasPermission($permission) && ! $roleDefault) {
                return 'You cannot reset your own ' . self::PERMISSION_LABELS[$permission] . ' permission away.';
            }

            if ($this->hasPermission($permission) && ! $roleDefault && self::countUsersWithPermission($permission, $this) < 1) {
                return 'You cannot reset the last user with the ' . self::PERMISSION_LABELS[$permission] . ' permission.';
            }
        }

        return null;
    }

    /** Shared guards for changing this user's role. */
    public function roleChangeError(User $actor, string $newRole): ?string
    {
        if ($this->is($actor) && $newRole !== self::ROLE_ADMIN) {
            return 'You cannot remove your own admin role.';
        }

        if ($this->isAdmin() && $newRole !== self::ROLE_ADMIN && self::where('role', self::ROLE_ADMIN)->count() <= 1) {
            return 'You cannot demote the last admin.';
        }

        return null;
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'permissions' => 'array',
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => Str::substr($word, 0, 1))
            ->implode('');
    }
}

