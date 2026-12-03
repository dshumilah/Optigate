<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'role',
        'erp_person_id',
        'member_group_id',
        'role_group',
        'password',
        'phone',
        'mfa_enabled',
        'fingerprint_hash',
    ];

    public function person()
    {
        return $this->belongsTo(ErpPerson::class, 'erp_person_id');
    }

    public function memberGroup()
    {
        return $this->belongsTo(MemberGroup::class, 'member_group_id');
    }

    public static function roleGroups(): array
    {
        return [
            'admin_it' => [
                'name' => 'System Administration & IT',
                'code' => 'GRP_SYSTEM_ADMIN',
                'badge_color' => 'blue',
                'description' => 'Unrestricted administration, core security rules, hardware sync, and API integration management.',
                'roles' => [
                    'super_admin' => 'Super Administrator',
                    'admin' => 'System Administrator',
                    'it_admin' => 'IT & Infrastructure Admin',
                ],
            ],
            'operations' => [
                'name' => 'Gate Operations & Physical Security',
                'code' => 'GRP_GATE_OPS',
                'badge_color' => 'emerald',
                'description' => 'Turnstiles, live gate hardware control, override management, and student verification.',
                'roles' => [
                    'gate_officer' => 'Gate & Turnstile Officer',
                ],
            ],
            'finance' => [
                'name' => 'Finance & Bursary Clearance',
                'code' => 'GRP_FIN_BURSAR',
                'badge_color' => 'purple',
                'description' => 'Fee clearance policies, financial compliance reports, and bursary temporary overrides.',
                'roles' => [
                    'finance_officer' => 'Finance Bursar',
                ],
            ],
            'academic' => [
                'name' => 'Academic Affairs & Admissions',
                'code' => 'GRP_REGISTRAR',
                'badge_color' => 'indigo',
                'description' => 'Academic term reporting verification, student directory, class cohorts, and enrolment statuses.',
                'roles' => [
                    'registrar' => 'Registrar / Admissions Officer',
                    'staff' => 'Academic Faculty & Staff Member',
                ],
            ],
            'compliance' => [
                'name' => 'Audit & Institutional Compliance',
                'code' => 'GRP_AUDIT_COMPLIANCE',
                'badge_color' => 'amber',
                'description' => 'Comprehensive immutable audit trails, access transaction monitoring, and exportable reports.',
                'roles' => [
                    'auditor' => 'Compliance & Audit Officer',
                ],
            ],
        ];
    }

    public function getResolvedRoleGroupAttribute(): string
    {
        if (!empty($this->role_group)) {
            $groups = static::roleGroups();
            return $groups[$this->role_group]['name'] ?? $this->role_group;
        }
        return match ($this->role) {
            'super_admin', 'admin', 'it_admin' => 'System Administration & IT',
            'gate_officer' => 'Gate Operations & Physical Security',
            'finance_officer' => 'Finance & Bursary Clearance',
            'registrar', 'staff' => 'Academic Affairs & Admissions',
            'auditor' => 'Audit & Institutional Compliance',
            default => 'General System Operator',
        };
    }

    protected $hidden = [
        'password',
        'remember_token',
        'fingerprint_hash',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'mfa_enabled' => 'boolean',
    ];

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'admin', 'it_admin']);
    }

    public function isItAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'admin', 'it_admin']);
    }

    public function isStaff(): bool
    {
        return in_array($this->role, ['super_admin', 'admin', 'staff', 'finance_officer', 'registrar', 'gate_officer', 'auditor']);
    }

    public function isFinance(): bool
    {
        return in_array($this->role, ['super_admin', 'finance_officer']);
    }

    public function isRegistrar(): bool
    {
        return in_array($this->role, ['super_admin', 'registrar']);
    }

    public function isGateOfficer(): bool
    {
        return in_array($this->role, ['super_admin', 'gate_officer']);
    }

    public function isAuditor(): bool
    {
        return in_array($this->role, ['super_admin', 'auditor']);
    }

    /**
     * All 28 system permissions across OptiGate feature modules.
     */
    public const ALL_PERMISSIONS = [
        'users.view',
        'users.create',
        'users.edit',
        'users.delete',
        'roles.view',
        'roles.create',
        'roles.edit',
        'roles.delete',
        'settings.view',
        'settings.edit',
        'api.view',
        'api.edit',
        'api.test',
        'modules.manage',
        'audit.view',
        'students.view',
        'students.create',
        'students.edit',
        'students.delete',
        'attendance.view',
        'overrides.manage',
        'hardware.control',
        'devices.manage',
        'reports.export',
        'sync.execute',
        'credentials.manage',
        'system.reboot',
        'system.backup',
    ];

    /**
     * Role-based permission matrix mapping each role to its enabled features and permissions.
     */
    public static function rolePermissions(): array
    {
        return [
            'super_admin' => [
                // All 28 core system permissions
                'users.view', 'users.create', 'users.edit', 'users.delete',
                'roles.view', 'roles.create', 'roles.edit', 'roles.delete',
                'settings.view', 'settings.edit',
                'api.view', 'api.edit', 'api.test',
                'modules.manage', 'audit.view',
                'students.view', 'students.create', 'students.edit', 'students.delete',
                'attendance.view', 'overrides.manage',
                'hardware.control', 'devices.manage',
                'reports.export', 'sync.execute',
                'credentials.manage', 'system.reboot', 'system.backup',
                // Backwards-compatible legacy access.* permission aliases
                'access.settings.view', 'access.settings.edit', 'access.credentials.edit', 'access.connection.test',
                'access.sync.run', 'access.sync.dryrun_toggle', 'access.person.view', 'access.person.push',
                'access.status.view', 'access.status.override', 'access.override.approve', 'access.policy.view',
                'access.policy.edit', 'access.transactions.view', 'access.audit.view', 'access.roles.manage',
            ],
            'admin' => [
                'users.view', 'users.create', 'users.edit',
                'roles.view',
                'settings.view', 'settings.edit',
                'api.view', 'api.test',
                'modules.manage', 'audit.view',
                'students.view', 'students.create', 'students.edit', 'students.delete',
                'attendance.view', 'overrides.manage',
                'hardware.control', 'devices.manage',
                'reports.export', 'sync.execute',
                'credentials.manage', 'system.backup',
                // Legacy aliases
                'access.settings.view', 'access.settings.edit', 'access.credentials.edit', 'access.connection.test',
                'access.sync.run', 'access.sync.dryrun_toggle', 'access.person.view', 'access.person.push',
                'access.status.view', 'access.policy.view', 'access.transactions.view', 'access.audit.view',
            ],
            'it_admin' => [
                'users.view',
                'settings.view', 'settings.edit',
                'api.view', 'api.edit', 'api.test',
                'modules.manage', 'audit.view',
                'attendance.view', 'devices.manage',
                'hardware.control', 'reports.export',
                'sync.execute', 'credentials.manage',
                'system.reboot', 'system.backup',
                // Legacy aliases
                'access.settings.view', 'access.settings.edit', 'access.credentials.edit', 'access.connection.test',
                'access.sync.run', 'access.sync.dryrun_toggle', 'access.person.view', 'access.person.push',
                'access.status.view', 'access.policy.view', 'access.transactions.view', 'access.audit.view',
            ],
            'staff' => [
                'users.view',
                'students.view', 'students.create',
                'attendance.view',
                'reports.export',
                // Legacy aliases
                'access.person.view', 'access.status.view',
            ],
            'finance_officer' => [
                'students.view',
                'attendance.view',
                'overrides.manage',
                'reports.export',
                'audit.view',
                'settings.view',
                // Legacy aliases
                'access.person.view', 'access.status.view', 'access.status.override', 'access.override.approve',
                'access.policy.view', 'access.policy.edit', 'access.transactions.view', 'access.audit.view',
            ],
            'registrar' => [
                'students.view', 'students.create', 'students.edit',
                'attendance.view',
                'reports.export',
                'audit.view',
                // Legacy aliases
                'access.person.view', 'access.status.view', 'access.policy.view', 'access.transactions.view',
            ],
            'gate_officer' => [
                'students.view',
                'attendance.view',
                'overrides.manage',
                'hardware.control',
                'credentials.manage',
                // Legacy aliases
                'access.person.view', 'access.status.view', 'access.status.override', 'access.transactions.view',
            ],
            'auditor' => [
                'users.view',
                'roles.view',
                'settings.view',
                'api.view',
                'audit.view',
                'students.view',
                'attendance.view',
                'reports.export',
                // Legacy aliases
                'access.settings.view', 'access.person.view', 'access.status.view', 'access.policy.view',
                'access.transactions.view', 'access.audit.view',
            ],
            'integration_service' => [
                'api.view', 'api.test',
                'sync.execute',
                'devices.manage',
                'hardware.control',
                'students.view',
                'attendance.view',
                // Legacy aliases
                'access.sync.run', 'access.person.view', 'access.person.push', 'access.status.view', 'access.policy.view',
            ],
        ];
    }

    /**
     * Get the active permission list for this user based on their assigned role.
     */
    public function getPermissions(): array
    {
        if ($this->role === 'super_admin') {
            return static::ALL_PERMISSIONS;
        }

        $all = static::rolePermissions();
        $perms = $all[$this->role] ?? [];
        // Filter out legacy keys to return clean 28-permission subset
        return array_values(array_intersect($perms, static::ALL_PERMISSIONS));
    }

    /**
     * Determine if the user has a specific permission.
     */
    public function hasPermission(string $permission): bool
    {
        if ($this->role === 'super_admin') {
            return true;
        }

        $matrix = static::rolePermissions();
        $assigned = $matrix[$this->role] ?? [];

        return in_array($permission, $assigned, true);
    }

    /**
     * Check if user has at least one of the given permissions.
     */
    public function hasAnyPermission(array $permissions): bool
    {
        if ($this->role === 'super_admin') {
            return true;
        }

        foreach ($permissions as $perm) {
            if ($this->hasPermission($perm)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if user has all of the given permissions.
     */
    public function hasAllPermissions(array $permissions): bool
    {
        if ($this->role === 'super_admin') {
            return true;
        }

        foreach ($permissions as $perm) {
            if (!$this->hasPermission($perm)) {
                return false;
            }
        }

        return true;
    }
}
