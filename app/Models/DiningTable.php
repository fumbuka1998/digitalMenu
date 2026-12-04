<?php

namespace App\Models;

use App\Enums\QrTokenStatus;
use App\Enums\TableSessionStatus;
use App\Enums\TableStatus;
use App\Support\HasPublicId;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class DiningTable extends Model
{
    use BelongsToTenant, HasFactory, HasPublicId, SoftDeletes;

    protected $fillable = [
        'public_id',
        'tenant_id',
        'branch_id',
        'table_number',
        'name',
        'capacity',
        'area',
        'status',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'status' => TableStatus::class,
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function qrTokens(): HasMany
    {
        return $this->hasMany(QrToken::class, 'dining_table_id');
    }

    public function activeQrToken(): HasOne
    {
        return $this->hasOne(QrToken::class, 'dining_table_id')
            ->where('status', QrTokenStatus::Active->value)
            ->latestOfMany();
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'dining_table_id');
    }

    public function activeSession(): HasOne
    {
        return $this->hasOne(TableSession::class, 'dining_table_id')
            ->where('status', TableSessionStatus::Open->value)
            ->latestOfMany();
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(TableSession::class, 'dining_table_id');
    }
}
