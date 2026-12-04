<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItemModifier extends Model
{
    use BelongsToTenant, HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'tenant_id',
        'order_item_id',
        'modifier_group_id',
        'modifier_option_id',
        'group_name',
        'option_name',
        'price_adjustment',
        'quantity',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'price_adjustment' => 'decimal:2',
            'quantity' => 'decimal:3',
            'created_at' => 'datetime',
        ];
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }
}
