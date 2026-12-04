<?php

namespace App\Models;

use App\Support\HasPublicId;
use App\Support\Tenancy\BelongsToTenant;
use App\Support\Tenancy\TenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionCreditLedgerEntry extends Model
{
    use BelongsToTenant, HasFactory, HasPublicId;

    protected $fillable = [
        'public_id',
        'tenant_id',
        'subscription_id',
        'subscription_invoice_id',
        'subscription_credit_note_id',
        'subscription_transaction_id',
        'entry_type',
        'amount',
        'currency',
        'balance_after',
        'description',
        'metadata',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'balance_after' => 'decimal:2',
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

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(SubscriptionInvoice::class, 'subscription_invoice_id')->withoutGlobalScope(TenantScope::class);
    }

    public function creditNote(): BelongsTo
    {
        return $this->belongsTo(SubscriptionCreditNote::class, 'subscription_credit_note_id')->withoutGlobalScope(TenantScope::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(SubscriptionTransaction::class, 'subscription_transaction_id')->withoutGlobalScope(TenantScope::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
