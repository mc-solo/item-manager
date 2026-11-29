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

    public const PERMISSION_MANAGE_USERS = 'manage_users';

    public const PERMISSION_MANAGE_PERMISSIONS = 'manage_permissions';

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
        self::PERMISSION_MANAGE_USERS,
        self::PERMISSION_MANAGE_PERMISSIONS,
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
        self::PERMISSION_MANAGE_USERS => 'Manage users',
        self::PERMISSION_MANAGE_PERMISSIONS => 'Manage permissions',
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
        self::PERMISSION_MANAGE_USERS => 'Can open Manage Users and create users, change roles, reset passwords and delete users.',
        self::PERMISSION_MANAGE_PERMISSIONS => 'Can change these permission toggles.',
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
        'Users' => [
            self::PERMISSION_MANAGE_USERS,
            self::PERMISSION_MANAGE_PERMISSIONS,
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
            self::PERMISSION_MANAGE_USERS => false,
            self::PERMISSION_MANAGE_PERMISSIONS => false,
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
            self::PERMISSION_MANAGE_USERS => false,
            self::PERMISSION_MANAGE_PERMISSIONS => false,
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

