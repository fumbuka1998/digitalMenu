<?php

namespace App\Models;

use App\Enums\MembershipStatus;
use App\Enums\TenantStatus;
use App\Support\HasPublicId;
use App\Support\Tenancy\TenantScope;
use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    /** @use HasFactory<TenantFactory> */
    use HasFactory, HasPublicId, SoftDeletes;

    protected $fillable = [
        'public_id',
        'name',
        'slug',
        'legal_name',
        'business_type',
        'email',
        'phone',
        'country_code',
        'default_currency',
        'timezone',
        'status',
        'onboarding_completed_at',
        'suspended_at',
        'suspension_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => TenantStatus::class,
            'onboarding_completed_at' => 'datetime',
            'suspended_at' => 'datetime',
        ];
    }

    public function restaurants(): HasMany
    {
        return $this->hasMany(Restaurant::class);
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(TenantMembership::class);
    }

    public function activeMemberships(): HasMany
    {
        return $this->memberships()->where('status', MembershipStatus::Active->value);
    }

    public function settings(): HasMany
    {
        return $this->hasMany(TenantSetting::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class)->withoutGlobalScope(TenantScope::class);
    }

    public function currentSubscription(): ?Subscription
    {
        return $this->subscriptions()->with('plan')->latest('id')->first();
    }

    public function primaryRestaurant(): HasOne
    {
        return $this->hasOne(Restaurant::class)->latest('id');
    }

    /**
     * Tenant must be operationally usable (SS-SRS SS-FR-TEN-003 / SS-BR-018).
     */
    public function isOperational(): bool
    {
        return $this->status->allowsOperations();
    }

    public function scopeOperational($query)
    {
        return $query->whereIn('status', [
            TenantStatus::Trial->value,
            TenantStatus::Active->value,
            TenantStatus::PastDue->value,
        ]);
    }
}
