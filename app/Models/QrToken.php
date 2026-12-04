<?php

namespace App\Models;

use App\Enums\QrTokenStatus;
use App\Support\HasPublicId;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class QrToken extends Model
{
    use BelongsToTenant, HasFactory, HasPublicId;

    protected $fillable = [
        'public_id',
        'tenant_id',
        'branch_id',
        'dining_table_id',
        'token_hash',
        'token_type',
        'status',
        'expires_at',
        'revoked_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => QrTokenStatus::class,
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function hashToken(string $rawToken): string
    {
        return hash('sha256', $rawToken);
    }

    /**
     * Issue a new active token and return [model, rawToken].
     *
     * @return array{0: self, 1: string}
     */
    public static function issue(array $attributes): array
    {
        $raw = Str::random(48);
        $model = self::create($attributes + [
            'token_hash' => self::hashToken($raw),
            'status' => QrTokenStatus::Active->value,
        ]);

        return [$model, $raw];
    }

    public function revoke(): void
    {
        $this->update([
            'status' => QrTokenStatus::Revoked->value,
            'revoked_at' => now(),
        ]);
    }

    public function isUsable(): bool
    {
        if ($this->status !== QrTokenStatus::Active) {
            return false;
        }

        return $this->expires_at === null || $this->expires_at->isFuture();
    }
}
