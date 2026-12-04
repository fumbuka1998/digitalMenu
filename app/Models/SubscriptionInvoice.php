<?php

namespace App\Models;

use App\Enums\SubscriptionInvoiceStatus;
use App\Support\HasPublicId;
use App\Support\Tenancy\BelongsToTenant;
use App\Support\Tenancy\TenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionInvoice extends Model
{
    use BelongsToTenant, HasFactory, HasPublicId;

    protected $fillable = [
        'public_id',
        'tenant_id',
        'subscription_id',
        'invoice_number',
        'status',
        'currency',
        'issue_date',
        'due_date',
        'billing_period_start',
        'billing_period_end',
        'subtotal',
        'discount_total',
        'tax_total',
        'total',
        'amount_paid',
        'balance_due',
        'notes',
        'metadata',
        'issued_at',
        'paid_at',
        'voided_at',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => SubscriptionInvoiceStatus::class,
            'issue_date' => 'date',
            'due_date' => 'date',
            'billing_period_start' => 'date',
            'billing_period_end' => 'date',
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'total' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'balance_due' => 'decimal:2',
            'metadata' => 'array',
            'issued_at' => 'datetime',
            'paid_at' => 'datetime',
            'voided_at' => 'datetime',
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

    public function items(): HasMany
    {
        return $this->hasMany(SubscriptionInvoiceItem::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function creditNotes(): HasMany
    {
        return $this->hasMany(SubscriptionCreditNote::class)->withoutGlobalScope(TenantScope::class);
    }
}
