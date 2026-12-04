<?php

namespace App\Models;

use App\Enums\ReceiptType;
use App\Support\HasPublicId;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Receipt extends Model
{
    use BelongsToTenant, HasFactory, HasPublicId;

    public $timestamps = false;

    protected $fillable = [
        'public_id',
        'tenant_id',
        'branch_id',
        'order_id',
        'receipt_number',
        'receipt_type',
        'content_snapshot',
        'issued_by_user_id',
        'issued_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'receipt_type' => ReceiptType::class,
            'content_snapshot' => 'array',
            'issued_at' => 'datetime',
            'created_at' => 'datetime',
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
}
