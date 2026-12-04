<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Concerns\AuthorizesWorkspacePermissions;
use App\Http\Controllers\Controller;
use App\Support\Audit\AuditLogger;
use App\Support\Settings\RestaurantSettings;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    use AuthorizesWorkspacePermissions;

    public function edit(TenantContext $context): View
    {
        $this->authorizePermission('settings.view');

        $tenant = $context->tenant();

        return view('restaurant.settings.edit', [
            'tenant' => $tenant,
            'settings' => RestaurantSettings::for($tenant)->all(),
            'canManage' => auth()->user()?->can('settings.manage') ?? false,
        ]);
    }

    public function update(Request $request, TenantContext $context): RedirectResponse
    {
        $this->authorizePermission('settings.manage');

        $tenant = $context->tenant();

        $data = $request->validate([
            'address_line' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'website' => ['nullable', 'url', 'max:190'],
            'currency' => ['required', 'string', 'size:3'],
            'business_hours' => ['required', 'array'],
            'business_hours.*.closed' => ['nullable', 'boolean'],
            'business_hours.*.open' => ['nullable', 'date_format:H:i'],
            'business_hours.*.close' => ['nullable', 'date_format:H:i'],
            'tax_enabled' => ['nullable', 'boolean'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'tax_inclusive' => ['nullable', 'boolean'],
            'service_charge_enabled' => ['nullable', 'boolean'],
            'service_charge_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'default_order_type' => ['required', Rule::in(['dine_in', 'takeaway', 'delivery'])],
            'locale' => ['required', Rule::in(['en', 'sw'])],
            'logo' => ['nullable', 'image', 'max:2048'],
            'cover' => ['nullable', 'image', 'max:4096'],
        ]);

        $before = RestaurantSettings::for($tenant)->all();

        $hours = [];
        foreach ($data['business_hours'] as $day => $row) {
            $closed = (bool) ($row['closed'] ?? false);

            if (! $closed && (blank($row['open'] ?? null) || blank($row['close'] ?? null))) {
                return back()
                    ->withErrors(["business_hours.{$day}" => 'Opening and closing times are required when the day is open.'])
                    ->withInput();
            }

            $hours[$day] = [
                'closed' => $closed,
                'open' => $closed ? null : $row['open'],
                'close' => $closed ? null : $row['close'],
            ];
        }

        $settings = [
            'address_line' => $data['address_line'] ?? null,
            'city' => $data['city'] ?? null,
            'website' => $data['website'] ?? null,
            'business_hours' => $hours,
            'tax_enabled' => (bool) ($data['tax_enabled'] ?? false),
            'tax_rate' => (float) $data['tax_rate'],
            'tax_inclusive' => (bool) ($data['tax_inclusive'] ?? false),
            'service_charge_enabled' => (bool) ($data['service_charge_enabled'] ?? false),
            'service_charge_rate' => (float) $data['service_charge_rate'],
            'default_order_type' => $data['default_order_type'],
            'locale' => $data['locale'],
        ];

        foreach (['logo', 'cover'] as $upload) {
            if ($request->hasFile($upload)) {
                $old = $before[$upload.'_path'] ?? null;
                $path = $request->file($upload)->store('settings/'.$tenant->id, 'public');

                if ($old && Storage::disk('public')->exists($old)) {
                    Storage::disk('public')->delete($old);
                }

                $settings[$upload.'_path'] = $path;
            }
        }

        RestaurantSettings::for($tenant)->putMany($settings, $request->user()?->id);

        $tenant->update([
            'default_currency' => strtoupper($data['currency']),
        ]);

        $after = RestaurantSettings::for($tenant)->all();

        AuditLogger::log(
            event: 'tenant.settings_updated',
            entityType: get_class($tenant),
            entityId: (string) $tenant->id,
            before: array_intersect_key($before, $settings),
            after: array_intersect_key($after, $settings),
            description: 'Restaurant settings updated',
        );

        return redirect()
            ->route('settings.edit', ['tenant' => $tenant->slug])
            ->with('status', 'Settings saved.');
    }
}
