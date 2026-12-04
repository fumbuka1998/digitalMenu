<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Concerns\AuthorizesWorkspacePermissions;
use App\Http\Controllers\Controller;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    use AuthorizesWorkspacePermissions;

    public function edit(TenantContext $context): View
    {
        $this->authorizePermission('settings.view');

        $tenant = $context->tenant();

        return view('restaurant.profile', [
            'tenant' => $tenant,
            'restaurant' => $tenant->restaurants()->first(),
        ]);
    }

    public function update(Request $request, TenantContext $context): RedirectResponse
    {
        $this->authorizePermission('settings.manage');

        $tenant = $context->tenant();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $before = $tenant->only(array_keys($data));

        $tenant->update($data);

        $restaurant = $tenant->restaurants()->first();
        if ($restaurant) {
            $restaurant->update([
                'name' => $data['name'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
            ]);
        }

        AuditLogger::log(
            event: 'tenant.profile_updated',
            entityType: get_class($tenant),
            entityId: (string) $tenant->id,
            before: $before,
            after: $tenant->refresh()->only(array_keys($data)),
            description: 'Restaurant profile updated',
        );

        return back()->with('status', 'Profile updated.');
    }
}
