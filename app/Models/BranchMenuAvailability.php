<?php

namespace App\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BranchMenuAvailability extends Model
{
    use BelongsToTenant, HasFactory;

    protected $table = 'branch_menu_availability';

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'menu_item_id',
        'is_available',
        'price_override',
        'available_from',
        'available_until',
    ];

    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
            'price_override' => 'decimal:2',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class, 'menu_item_id');
    }
}
