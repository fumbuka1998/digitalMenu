<?php

namespace App\Support\Menu;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\BranchMenuPublication;
use App\Models\MenuItem;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantScope;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class MenuPublicationService
{
    /**
     * @param  array<int, int>  $menuItemIds
     * @param  array<int, int>|null  $branchIds
     * @param  array<string, mixed>  $selectedFields
     * @param  array<string, mixed>  $metadata
     * @return Collection<int, BranchMenuPublication>
     */
    public function publish(
        Tenant $tenant,
        array $menuItemIds,
        ?array $branchIds = null,
        ?User $publishedBy = null,
        array $selectedFields = [],
        array $metadata = [],
    ): Collection {
        return $this->changeStatus(
            tenant: $tenant,
            menuItemIds: $menuItemIds,
            branchIds: $branchIds,
            actor: $publishedBy,
            status: BranchMenuPublication::STATUS_PUBLISHED,
            event: 'menu.published',
            selectedFields: $selectedFields,
            metadata: $metadata,
        );
    }

    /**
     * @param  array<int, int>  $menuItemIds
     * @param  array<int, int>|null  $branchIds
     * @return Collection<int, BranchMenuPublication>
     */
    public function unpublish(Tenant $tenant, array $menuItemIds, ?array $branchIds = null, ?User $actor = null): Collection
    {
        return $this->changeStatus(
            tenant: $tenant,
            menuItemIds: $menuItemIds,
            branchIds: $branchIds,
            actor: $actor,
            status: BranchMenuPublication::STATUS_UNPUBLISHED,
            event: 'menu.unpublished',
        );
    }

    /**
     * @param  array<int, int>|null  $branchIds
     */
    public function ensurePendingForItem(MenuItem $item, ?Tenant $tenant = null, ?array $branchIds = null): void
    {
        $tenant ??= Tenant::query()->findOrFail($item->tenant_id);
        $branches = $this->resolveBranches($tenant, $branchIds);

        foreach ($branches as $branch) {
            $publication = $this->publicationFor($tenant, $branch, $item);

            if ($publication === null) {
                BranchMenuPublication::withoutGlobalScope(TenantScope::class)->create([
                    'tenant_id' => $tenant->id,
                    'branch_id' => $branch->id,
                    'menu_item_id' => $item->id,
                    'publication_status' => BranchMenuPublication::STATUS_DRAFT,
                    'sync_status' => BranchMenuPublication::SYNC_PENDING,
                ]);

                continue;
            }

            if ($publication->sync_status !== BranchMenuPublication::SYNC_PENDING) {
                $publication->update(['sync_status' => BranchMenuPublication::SYNC_PENDING]);
            }
        }
    }

    public function markSynced(BranchMenuPublication $publication): void
    {
        $publication->update(['sync_status' => BranchMenuPublication::SYNC_SYNCED]);
    }

    public function markFailed(BranchMenuPublication $publication): void
    {
        $publication->update(['sync_status' => BranchMenuPublication::SYNC_FAILED]);
    }

    /**
     * @return Collection<int, BranchMenuPublication>
     */
    public function publicationsForBranch(Tenant $tenant, Branch $branch): Collection
    {
        return BranchMenuPublication::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('branch_id', $branch->id)
            ->with('menuItem')
            ->get()
            ->keyBy('menu_item_id');
    }

    /**
     * @return Collection<int, AuditLog>
     */
    public function history(Tenant $tenant, ?int $menuItemId = null, ?int $branchId = null, int $limit = 50): Collection
    {
        return AuditLog::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->whereIn('event', ['menu.published', 'menu.unpublished'])
            ->when($menuItemId !== null, fn ($query) => $query
                ->where('entity_type', MenuItem::class)
                ->where('entity_id', (string) $menuItemId))
            ->when($branchId !== null, fn ($query) => $query->where('branch_id', $branchId))
            ->latest('created_at')
            ->limit($limit)
            ->get();
    }

    /**
     * @param  array<int, int>  $menuItemIds
     * @param  array<int, int>|null  $branchIds
     * @param  array<string, mixed>  $selectedFields
     * @param  array<string, mixed>  $metadata
     * @return Collection<int, BranchMenuPublication>
     */
    private function changeStatus(
        Tenant $tenant,
        array $menuItemIds,
        ?array $branchIds,
        ?User $actor,
        string $status,
        string $event,
        array $selectedFields = [],
        array $metadata = [],
    ): Collection {
        $branches = $this->resolveBranches($tenant, $branchIds);

        $items = MenuItem::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->whereIn('id', $menuItemIds)
            ->get();

        $publications = collect();

        foreach ($items as $item) {
            foreach ($branches as $branch) {
                $existing = $this->publicationFor($tenant, $branch, $item);

                $publication = BranchMenuPublication::withoutGlobalScope(TenantScope::class)->updateOrCreate(
                    [
                        'tenant_id' => $tenant->id,
                        'branch_id' => $branch->id,
                        'menu_item_id' => $item->id,
                    ],
                    [
                        'publication_status' => $status,
                        'published_at' => $status === BranchMenuPublication::STATUS_PUBLISHED ? now() : null,
                        'published_by' => $status === BranchMenuPublication::STATUS_PUBLISHED
                            ? ($actor?->id ?? Auth::id())
                            : null,
                        'sync_status' => BranchMenuPublication::SYNC_PENDING,
                        'selected_fields' => array_replace_recursive($existing?->selected_fields ?? [], $selectedFields),
                        'metadata' => array_replace_recursive($existing?->metadata ?? [], $metadata),
                    ],
                );

                $publications->push($publication);

                $this->logEvent($event, $tenant, $item, [
                    'publication_status' => $status,
                    'branch_ids' => [$branch->id],
                    'selected_fields' => $selectedFields,
                    'metadata' => $metadata,
                ], $actor, $branch->id);
            }
        }

        return $publications;
    }

    /**
     * @param  array<int, int>|null  $branchIds
     * @return Collection<int, Branch>
     */
    private function resolveBranches(Tenant $tenant, ?array $branchIds): Collection
    {
        if ($branchIds === null || $branchIds === []) {
            return Branch::withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $tenant->id)
                ->where('is_active', true)
                ->orderBy('name')
                ->get();
        }

        $ids = array_values(array_unique(array_map('intval', $branchIds)));
        $branches = Branch::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->whereIn('id', $ids)
            ->get();

        abort_unless($branches->count() === count($ids), 422, 'One or more branches do not belong to this tenant.');

        return $branches;
    }

    private function publicationFor(Tenant $tenant, Branch $branch, MenuItem $item): ?BranchMenuPublication
    {
        return BranchMenuPublication::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('branch_id', $branch->id)
            ->where('menu_item_id', $item->id)
            ->first();
    }

    /**
     * @param  array<string, mixed>  $after
     */
    private function logEvent(string $event, Tenant $tenant, MenuItem $item, array $after, ?User $actor, ?int $branchId = null): void
    {
        AuditLog::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branchId,
            'user_id' => $actor?->id ?? Auth::id(),
            'event' => $event,
            'entity_type' => MenuItem::class,
            'entity_id' => (string) $item->id,
            'description' => "Menu item {$item->name} ".($event === 'menu.published' ? 'published' : 'unpublished'),
            'after_values' => $after,
            'ip_address' => Request::ip(),
            'user_agent' => str((string) Request::userAgent())->limit(500, ''),
            'created_at' => now(),
        ]);
    }
}
