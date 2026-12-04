<?php

namespace App\Models;

use App\Enums\PaymentTransactionStatus;
use App\Support\HasPublicId;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    use BelongsToTenant, HasFactory, HasPublicId;

    protected $fillable = [
        'public_id',
        'tenant_id',
        'branch_id',
        'order_id',
        'cashier_shift_id',
        'payment_method_id',
        'payment_number',
        'provider',
        'provider_transaction_id',
        'internal_reference',
        'amount',
        'currency',
        'status',
        'payment_source',
        'received_by_user_id',
        'initiated_at',
        'confirmed_at',
        'failure_reason',
        'provider_metadata',
    ];

    protected function casts(): array
    {
        return [
            'status' => PaymentTransactionStatus::class,
            'amount' => 'decimal:2',
            'initiated_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'provider_metadata' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(CashierShift::class, 'cashier_shift_id');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by_user_id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }
}
