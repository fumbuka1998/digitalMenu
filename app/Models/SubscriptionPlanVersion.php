<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlanVersion extends Model
{
    use HasFactory;

    protected $fillable = [
        'subscription_plan_id',
        'version_number',
        'monthly_price',
        'annual_price',
        'currency',
        'trial_days',
        'feature_configuration',
        'effective_from',
        'effective_until',
        'created_by_user_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'monthly_price' => 'decimal:2',
            'annual_price' => 'decimal:2',
            'trial_days' => 'integer',
            'feature_configuration' => 'array',
            'effective_from' => 'datetime',
            'effective_until' => 'datetime',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'plan_version_id');
    }
}
