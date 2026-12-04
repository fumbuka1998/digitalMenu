<?php

namespace App\Models;

use App\Enums\SubscriptionCreditNoteStatus;
use App\Support\HasPublicId;
use App\Support\Tenancy\BelongsToTenant;
use App\Support\Tenancy\TenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionCreditNote extends Model
{
    use BelongsToTenant, HasFactory, HasPublicId;

    protected $fillable = [
        'public_id',
        'tenant_id',
        'subscription_id',
        'subscription_invoice_id',
        'credit_note_number',
        'status',
        'currency',
        'issue_date',
        'total',
        'reason',
        'notes',
        'metadata',
        'issued_at',
        'voided_at',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => SubscriptionCreditNoteStatus::class,
            'issue_date' => 'date',
            'total' => 'decimal:2',
            'metadata' => 'array',
            'issued_at' => 'datetime',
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

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(SubscriptionInvoice::class, 'subscription_invoice_id')->withoutGlobalScope(TenantScope::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SubscriptionCreditNoteItem::class);
    }
}
