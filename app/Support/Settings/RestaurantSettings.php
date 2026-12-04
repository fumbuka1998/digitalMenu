<?php

namespace App\Support\Settings;

use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Support\Tenancy\TenantScope;

/**
 * Typed accessors for tenant-level restaurant settings stored in
 * tenant_settings (SS-DDD-003 §5.1.5). Keys are flat; complex values
 * (business hours) are JSON columns on the setting row.
 */
class RestaurantSettings
{
    public const DEFAULT_HOURS = [
        'mon' => ['open' => '08:00', 'close' => '22:00', 'closed' => false],
        'tue' => ['open' => '08:00', 'close' => '22:00', 'closed' => false],
        'wed' => ['open' => '08:00', 'close' => '22:00', 'closed' => false],
        'thu' => ['open' => '08:00', 'close' => '22:00', 'closed' => false],
        'fri' => ['open' => '08:00', 'close' => '23:00', 'closed' => false],
        'sat' => ['open' => '09:00', 'close' => '23:00', 'closed' => false],
        'sun' => ['open' => '09:00', 'close' => '21:00', 'closed' => false],
    ];

    public const DEFAULTS = [
        'address_line' => null,
        'city' => null,
        'website' => null,
        'business_hours' => self::DEFAULT_HOURS,
        'tax_enabled' => false,
        'tax_rate' => 0.0,
        'tax_inclusive' => false,
        'service_charge_enabled' => false,
        'service_charge_rate' => 0.0,
        'default_order_type' => 'dine_in',
        'locale' => 'en',
        'logo_path' => null,
        'cover_path' => null,
    ];

    public function __construct(protected Tenant $tenant) {}

    public static function for(Tenant $tenant): self
    {
        return new self($tenant);
    }

    /**
     * All settings merged over defaults.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $stored = TenantSetting::query()
            ->withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $this->tenant->id)
            ->get()
            ->mapWithKeys(fn (TenantSetting $s) => [$s->setting_key => $s->setting_value])
            ->all();

        return array_merge(self::DEFAULTS, $stored);
    }

    public function get(string $key): mixed
    {
        return $this->all()[$key] ?? (self::DEFAULTS[$key] ?? null);
    }

    /**
     * Persist a batch of settings (flat keys → one row each).
     *
     * @param  array<string, mixed>  $values
     */
    public function putMany(array $values, ?int $updatedBy = null): void
    {
        foreach ($values as $key => $value) {
            TenantSetting::query()
                ->withoutGlobalScope(TenantScope::class)
                ->updateOrCreate(
                    ['tenant_id' => $this->tenant->id, 'setting_key' => $key],
                    ['setting_value' => $value, 'updated_by' => $updatedBy],
                );
        }
    }

    /**
     * Remove a stored setting so the default applies again.
     */
    public function forget(string $key): void
    {
        TenantSetting::query()
            ->withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $this->tenant->id)
            ->where('setting_key', $key)
            ->delete();
    }
}
