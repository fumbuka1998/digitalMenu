<?php

namespace App\Models;

use App\Enums\KitchenStatus;
use App\Support\HasPublicId;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderItem extends Model
{
    use BelongsToTenant, HasFactory, HasPublicId;

    protected $fillable = [
        'public_id',
        'tenant_id',
        'order_id',
        'menu_item_id',
        'category_id',
        'category_name',
        'item_name',
        'item_description',
        'sku_snapshot',
        'quantity',
        'unit_price',
        'modifier_total',
        'discount_total',
        'tax_total',
        'line_total',
        'currency',
        'kitchen_status',
        'special_instructions',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'category_id' => 'integer',
            'unit_price' => 'decimal:2',
            'modifier_total' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'line_total' => 'decimal:2',
            'kitchen_status' => KitchenStatus::class,
            'sort_order' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class, 'menu_item_id');
    }

    public function modifiers(): HasMany
    {
        return $this->hasMany(OrderItemModifier::class);
    }
}
