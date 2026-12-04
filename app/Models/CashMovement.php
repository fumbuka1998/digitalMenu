<?php

namespace App\Models;

use App\Enums\CashMovementType;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashMovement extends Model
{
    use BelongsToTenant, HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'cashier_shift_id',
        'movement_type',
        'amount',
        'reason',
        'recorded_by_user_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'movement_type' => CashMovementType::class,
            'amount' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(CashierShift::class, 'cashier_shift_id');
    }
}
