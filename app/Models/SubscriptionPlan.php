<?php

namespace App\Models;

use App\Support\HasPublicId;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    use HasFactory, HasPublicId;

    protected $fillable = [
        'public_id',
        'code',
        'name',
        'description',
        'monthly_price',
        'annual_price',
        'currency',
        'trial_days',
        'is_active',
        'is_public',
        'current_version_id',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'monthly_price' => 'decimal:2',
            'annual_price' => 'decimal:2',
            'trial_days' => 'integer',
            'is_active' => 'boolean',
            'is_public' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function features(): BelongsToMany
    {
        return $this->belongsToMany(SubscriptionFeature::class, 'plan_features', 'plan_id', 'subscription_feature_id')
            ->withPivot(['feature_value'])
            ->withTimestamps();
    }

    public function planFeatures(): HasMany
    {
        return $this->hasMany(PlanFeature::class, 'plan_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'plan_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(SubscriptionPlanVersion::class, 'subscription_plan_id');
    }

    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlanVersion::class, 'current_version_id');
    }

    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        if ($field) {
            return parent::resolveRouteBindingQuery($query, $value, $field);
        }

        return is_numeric($value)
            ? $query->where('id', $value)
            : $query->where('public_id', $value);
    }

    public function scopePublic($query)
    {
        return $query->where('is_public', true);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function featureValue(string $code, mixed $default = null): mixed
    {
        $feature = $this->planFeatures()
            ->whereHas('feature', fn ($q) => $q->where('code', $code))
            ->with('feature')
            ->first();

        if (! $feature) {
            return $default;
        }

        $value = $feature->feature_value;

        return match ($feature->feature?->value_type) {
            'boolean' => (bool) $value,
            'integer' => is_numeric($value) ? (int) $value : $default,
            default => $value ?? $default,
        };
    }
}
