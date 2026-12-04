<?php

namespace App\Models;

use App\Enums\UserStatus;
use App\Support\HasPublicId;
use App\Support\Tenancy\TenantScope;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasPublicId, Notifiable;

    protected $fillable = [
        'public_id',
        'name',
        'email',
        'phone',
        'password',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'status' => UserStatus::class,
        ];
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(TenantMembership::class);
    }

    /**
     * Active memberships across tenants.
     *
     * These lookups intentionally run BEFORE any tenant context exists
     * (login redirect, workspace resolution), so they bypass the fail-closed
     * tenant scope — access is still constrained to this user's own rows.
     */
    public function activeMemberships(): HasMany
    {
        return $this->memberships()
            ->withoutGlobalScope(TenantScope::class)
            ->active();
    }

    /**
     * Platform-scoped roles only (roles.tenant_id IS NULL), e.g. Platform Super Admin.
     * Tenant staff roles are resolved through the membership, never directly.
     */
    public function platformRoles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    /**
     * Verified active membership for the given tenant, if any.
     * This is the ONLY source of tenant access (SS-SATD-002 §6.3).
     * Bypasses the fail-closed scope because it runs before the tenant
     * context is set — it is itself the step that establishes the context.
     */
    public function membershipFor(int $tenantId): ?TenantMembership
    {
        return $this->memberships()
            ->withoutGlobalScope(TenantScope::class)
            ->active()
            ->where('tenant_id', $tenantId)
            ->first();
    }

    /**
     * Any platform-scoped role grants access to the /platform area
     * (Platform Super Admin, Platform Support, ...).
     */
    public function isPlatformAdmin(): bool
    {
        return $this->platformRoles()->exists();
    }

    /**
     * Full platform administration only (SS-SRS §5.2 Platform Super Admin).
     */
    public function isPlatformSuperAdmin(): bool
    {
        return $this->platformRoles()->where('slug', 'platform-super-admin')->exists();
    }

    public function canLogin(): bool
    {
        return $this->status->allowsLogin();
    }

    /**
     * Branches reachable across all active memberships.
     * Reads bypass the fail-closed tenant scope because this helper is used
     * outside a tenant context (e.g. right after login) — access is still
     * constrained to the user's own active membership rows.
     *
     * @return Collection<int, Branch>
     */
    public function accessibleBranches()
    {
        return Branch::withoutGlobalScope(TenantScope::class)
            ->whereIn('id', function ($query) {
                $query->select('branch_id')
                    ->from('membership_branches')
                    ->whereIn('membership_id', function ($q) {
                        $q->select('id')
                            ->from('tenant_memberships')
                            ->where('user_id', $this->id)
                            ->where('status', 'active');
                    });
            })->get();
    }
}
