<?php

namespace App\Models;

use App\Support\HasPublicId;
use App\Support\Tenancy\BelongsToTenant;
use App\Support\Tenancy\TenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionChange extends Model
{
    use BelongsToTenant, HasPublicId;

    public const TYPE_DOWNGRADE = 'downgrade';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_APPLIED = 'applied';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'public_id',
        'tenant_id',
        'subscription_id',
        'type',
        'status',
        'from_plan_id',
        'to_plan_id',
        'from_plan_version_id',
        'to_plan_version_id',
        'billing_cycle',
        'effective_at',
        'applied_at',
        'cancelled_at',
        'failed_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'effective_at' => 'datetime',
            'applied_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'failed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class)->withoutGlobalScope(TenantScope::class);
    }

    public function fromPlan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'from_plan_id');
    }

    public function toPlan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'to_plan_id');
    }

    public function fromVersion(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlanVersion::class, 'from_plan_version_id');
    }

    public function toVersion(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlanVersion::class, 'to_plan_version_id');
    }

    public function scopeScheduled($query)
    {
        return $query->where('status', self::STATUS_SCHEDULED);
    }
}
