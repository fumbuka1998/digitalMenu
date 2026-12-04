<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionCreditNoteItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'subscription_credit_note_id',
        'subscription_invoice_item_id',
        'description',
        'item_type',
        'quantity',
        'unit_price',
        'line_total',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
            'metadata' => 'array',
        ];
    }

    public function creditNote(): BelongsTo
    {
        return $this->belongsTo(SubscriptionCreditNote::class, 'subscription_credit_note_id');
    }

    public function invoiceItem(): BelongsTo
    {
        return $this->belongsTo(SubscriptionInvoiceItem::class, 'subscription_invoice_item_id');
    }
}
