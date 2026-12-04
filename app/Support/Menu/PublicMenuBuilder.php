<?php

namespace App\Support\Menu;

use App\Models\Branch;
use App\Models\BranchMenuAvailability;
use App\Models\BranchMenuPublication;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\ModifierGroup;
use App\Models\ModifierOption;
use App\Models\Tenant;
use App\Support\Tenancy\TenantScope;
use Illuminate\Support\Collection;

class PublicMenuBuilder
{
    /**
     * @return array{categories: Collection, settings: array}
     */
    public function build(Tenant $tenant, Branch $branch): array
    {
        $availability = BranchMenuAvailability::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('branch_id', $branch->id)
            ->get()
            ->keyBy('menu_item_id');

        $publications = BranchMenuPublication::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('branch_id', $branch->id)
            ->get()
            ->keyBy('menu_item_id');

        $categories = MenuCategory::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->ordered()
            ->get();

        $items = MenuItem::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->with([
                'modifierGroups' => function ($q) use ($tenant) {
                    $q->withoutGlobalScope(TenantScope::class)
                        ->where('modifier_groups.tenant_id', $tenant->id)
                        ->where('is_active', true)
                        ->orderBy('modifier_groups.sort_order')
                        ->with(['options' => function ($oq) use ($tenant) {
                            $oq->withoutGlobalScope(TenantScope::class)
                                ->where('tenant_id', $tenant->id)
                                ->where('is_available', true)
                                ->orderBy('sort_order');
                        }]);
                },
                'images' => function ($q) use ($tenant) {
                    $q->withoutGlobalScope(TenantScope::class)
                        ->where('menu_item_images.tenant_id', $tenant->id)
                        ->orderBy('sort_order');
                },
            ])
            ->ordered()
            ->get()
            ->filter(fn (MenuItem $item) => $this->isPublished($publications->get($item->id)))
            ->values();

        $itemsByCategory = $items->groupBy('category_id');

        $result = $categories->map(function (MenuCategory $category) use ($itemsByCategory, $availability) {
            $catItems = ($itemsByCategory->get($category->id) ?? collect())->map(function (MenuItem $item) use ($availability) {
                $override = $availability->get($item->id);
                $effective = $this->effectiveItem($item, $override);

                return (object) [
                    'model' => $item,
                    'available' => $effective['available'],
                    'price' => $effective['price'],
                ];
            });

            return (object) [
                'model' => $category,
                'items' => $catItems,
            ];
        })->filter(fn ($c) => $c->items->isNotEmpty())->values();

        return ['categories' => $result];
    }

    /**
     * @return array{available: bool, price: string}
     */
    public function effectiveItem(MenuItem $item, ?BranchMenuAvailability $override): array
    {
        $available = (bool) $item->is_available;
        $price = (string) $item->base_price;

        if ($override) {
            $available = (bool) $override->is_available;
            if ($override->price_override !== null) {
                $price = (string) $override->price_override;
            }
            if ($available && ($override->available_from || $override->available_until)) {
                $now = now()->format('H:i:s');
                if ($override->available_from && $now < $override->available_from) {
                    $available = false;
                }
                if ($override->available_until && $now > $override->available_until) {
                    $available = false;
                }
            }
        }

        return ['available' => $available, 'price' => $price];
    }

    /**
     * Resolve a single item for ordering (scoped off, tenant-checked).
     */
    public function findItem(Tenant $tenant, Branch $branch, int $itemId): ?MenuItem
    {
        $item = MenuItem::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->whereKey($itemId)
            ->where('is_active', true)
            ->first();

        if ($item === null || ! $this->isPublished($this->publicationFor($tenant, $branch, $itemId))) {
            return null;
        }

        return $item;
    }

    public function publicationStatusFor(Tenant $tenant, Branch $branch, int $itemId): string
    {
        return $this->publicationFor($tenant, $branch, $itemId)?->publication_status
            ?? BranchMenuPublication::STATUS_PUBLISHED;
    }

    public function availabilityFor(Tenant $tenant, Branch $branch, int $itemId): ?BranchMenuAvailability
    {
        return BranchMenuAvailability::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('branch_id', $branch->id)
            ->where('menu_item_id', $itemId)
            ->first();
    }

    private function publicationFor(Tenant $tenant, Branch $branch, int $itemId): ?BranchMenuPublication
    {
        return BranchMenuPublication::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('branch_id', $branch->id)
            ->where('menu_item_id', $itemId)
            ->first();
    }

    private function isPublished(?BranchMenuPublication $publication): bool
    {
        return $publication === null || $publication->publication_status === BranchMenuPublication::STATUS_PUBLISHED;
    }

    /**
     * @return array{group: ModifierGroup, option: ModifierOption}
     */
    public function resolveModifierSelection(Tenant $tenant, MenuItem $item, int $groupId, int $optionId): array
    {
        $group = ModifierGroup::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->whereKey($groupId)
            ->where('is_active', true)
            ->firstOrFail();

        $attached = $item->modifierGroups()
            ->withoutGlobalScope(TenantScope::class)
            ->where('modifier_groups.id', $groupId)
            ->exists();

        abort_unless($attached, 422, 'Invalid modifier group for item.');

        $option = ModifierOption::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('modifier_group_id', $groupId)
            ->whereKey($optionId)
            ->where('is_available', true)
            ->firstOrFail();

        return ['group' => $group, 'option' => $option];
    }
}
