<?php

namespace App\Models;

use App\Enums\MembershipStatus;
use App\Support\HasPublicId;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\TenantMembershipFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * The verified link between a global user and a tenant.
 * Tenant context is resolved from this membership, never from client input
 * (SS-SATD-002 §6.3, SS-SEC-006 zero trust for client-supplied identifiers).
 */
class TenantMembership extends Model
{
    /** @use HasFactory<TenantMembershipFactory> */
    use BelongsToTenant, HasFactory, HasPublicId;

    protected $fillable = [
        'public_id',
        'tenant_id',
        'user_id',
        'display_name',
        'status',
        'invited_by',
        'invited_at',
        'joined_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => MembershipStatus::class,
            'invited_at' => 'datetime',
            'joined_at' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'membership_branches', 'membership_id', 'branch_id')
            ->withPivot('tenant_id');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'membership_roles', 'membership_id', 'role_id')
            ->withPivot('tenant_id');
    }

    /**
     * Distinct permission slugs granted through any assigned role.
     */
    public function permissionSlugs(): array
    {
        return $this->roles()
            ->with('permissions:id,name')
            ->get()
            ->pluck('permissions')
            ->flatten()
            ->pluck('name')
            ->unique()
            ->values()
            ->all();
    }

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->permissionSlugs(), true);
    }

    /**
     * Owner/administrator scope: all branches (SS-DDD-003 §6.2 requires this
     * to be explicit rather than inferred from an empty assignment list).
     */
    public function hasAllBranchesScope(): bool
    {
        return $this->roles()
            ->whereIn('slug', ['owner', 'restaurant-administrator', 'restaurant-manager'])
            ->exists();
    }

    public function scopeActive($query)
    {
        return $query->where('status', MembershipStatus::Active->value);
    }
}
