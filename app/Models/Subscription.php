<?php

namespace App\Models;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionStatus;
use App\Support\HasPublicId;
use App\Support\Tenancy\BelongsToTenant;
use App\Support\Tenancy\TenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subscription extends Model
{
    use BelongsToTenant, HasFactory, HasPublicId;

    protected $fillable = [
        'public_id',
        'tenant_id',
        'is_current',
        'plan_id',
        'plan_version_id',
        'status',
        'billing_cycle',
        'change_type',
        'currency',
        'price_amount',
        'trial_starts_at',
        'trial_ends_at',
        'current_period_starts_at',
        'current_period_ends_at',
        'grace_ends_at',
        'cancel_at_period_end',
        'cancelled_at',
        'cancellation_effective_at',
        'metadata',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $subscription): void {
            if ($subscription->is_current === null) {
                $subscription->is_current = true;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'is_current' => 'boolean',
            'status' => SubscriptionStatus::class,
            'billing_cycle' => BillingCycle::class,
            'price_amount' => 'decimal:2',
            'trial_starts_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'current_period_starts_at' => 'datetime',
            'current_period_ends_at' => 'datetime',
            'grace_ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'cancellation_effective_at' => 'datetime',
            'cancel_at_period_end' => 'boolean',
            'metadata' => 'array',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    public function planVersion(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlanVersion::class, 'plan_version_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(SubscriptionTransaction::class);
    }

    public function changes(): HasMany
    {
        return $this->hasMany(SubscriptionChange::class)->withoutGlobalScope(TenantScope::class);
    }

    public function scopeCanonical(Builder $query): Builder
    {
        return $query->where('is_current', true);
    }

    public function scopeCurrentForTenant(Builder $query, int $tenantId): Builder
    {
        return $query->withoutGlobalScope(TenantScope::class)
            ->canonical()
            ->where('tenant_id', $tenantId)
            ->orderByDesc('id');
    }
}
