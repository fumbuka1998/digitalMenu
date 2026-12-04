<?php

namespace App\Models;

use App\Enums\TableSessionStatus;
use App\Support\HasPublicId;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TableSession extends Model
{
    use BelongsToTenant, HasFactory, HasPublicId;

    protected $fillable = [
        'public_id',
        'tenant_id',
        'branch_id',
        'dining_table_id',
        'session_number',
        'status',
        'guest_count',
        'opened_by',
        'opened_at',
        'closed_by',
        'closed_at',
        'notes',
        'transferred_from_session_id',
        'transferred_to_session_id',
        'merged_from_session_id',
        'transferred_by_user_id',
        'transferred_at',
    ];

    protected function casts(): array
    {
        return [
            'guest_count' => 'integer',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'transferred_at' => 'datetime',
        ];
    }

    public function isOpen(): bool
    {
        return $this->status === TableSessionStatus::Open->value;
    }

    public function isSettled(): bool
    {
        return in_array($this->status, [TableSessionStatus::Closed->value, TableSessionStatus::Cancelled->value], true);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function diningTable(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class, 'dining_table_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'table_session_id');
    }
}
