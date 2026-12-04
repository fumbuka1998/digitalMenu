<?php

namespace App\Support\Subscriptions;

use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\Tenancy\TenantScope;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class SubscriptionNotificationService
{
    /**
     * Active tenant users who should receive billing/subscription notifications.
     *
     * @return Collection<int, User>
     */
    public function recipients(Tenant $tenant): Collection
    {
        $memberships = TenantMembership::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('status', 'active')
            ->with(['user', 'roles.permissions'])
            ->get();

        return $memberships
            ->filter(fn (TenantMembership $m) => $m->user && $m->hasPermission('subscriptions.manage'))
            ->pluck('user')
            ->unique('id')
            ->values();
    }

    public function notifyRecipients(Tenant $tenant, Notification $notification): void
    {
        foreach ($this->recipients($tenant) as $user) {
            $user->notify($notification);
        }
    }

    public function notifyOnce(Tenant $tenant, Notification $notification, string $dedupeKey): void
    {
        if (property_exists($notification, 'dedupeKey')) {
            $notification->dedupeKey = $dedupeKey;
        }

        foreach ($this->recipients($tenant) as $user) {
            $exists = $user->notifications()
                ->where('type', $notification::class)
                ->get()
                ->contains(fn ($n) => (string) data_get($n->data, 'dedupe_key') === $dedupeKey);

            if (! $exists) {
                $user->notify($notification);
            }
        }
    }
}
