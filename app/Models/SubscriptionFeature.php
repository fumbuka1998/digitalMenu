<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionFeature extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'value_type',
        'description',
    ];

    public function planFeatures(): HasMany
    {
        return $this->hasMany(PlanFeature::class, 'subscription_feature_id');
    }
}
