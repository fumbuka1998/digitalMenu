<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Concerns\AuthorizesWorkspacePermissions;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\BranchMenuAvailability;
use App\Models\BranchMenuPublication;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\MenuItemImage;
use App\Models\ModifierGroup;
use App\Models\Tenant;
use App\Support\Audit\AuditLogger;
use App\Support\Menu\MenuPublicationService;
use App\Support\Subscriptions\SubscriptionEnforcer;
use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MenuItemController extends Controller
{
    use AuthorizesWorkspacePermissions;

    public function __construct(protected MenuPublicationService $publications) {}

    public function index(TenantContext $context): View
    {
        $this->authorizePermission('menu.view');

        $items = MenuItem::query()
            ->with('category')
            ->ordered()
            ->get()
            ->groupBy(fn (MenuItem $item) => $item->category?->name ?? 'Uncategorised');

        $categories = MenuCategory::query()->ordered()->get();
        $publications = BranchMenuPublication::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $context->tenantId())
            ->get()
            ->groupBy('menu_item_id');

        return view('restaurant.menu.items.index', [
            'tenant' => $context->tenant(),
            'items' => $items,
            'categories' => $categories,
            'publications' => $publications,
            'publicationHistory' => $this->publications->history($context->tenant(), limit: 10),
        ]);
    }

    public function create(TenantContext $context): View
    {
        $this->authorizePermission('menu.manage');

        return view('restaurant.menu.items.create', [
            'tenant' => $context->tenant(),
            'categories' => MenuCategory::query()->ordered()->get(),
            'modifierGroups' => ModifierGroup::query()->with('options')->active()->ordered()->get(),
            'branches' => Branch::query()->active()->orderBy('name')->get(),
            'branchAvailability' => collect(),
            'images' => collect(),
            'publications' => collect(),
            'publicationHistory' => collect(),
        ]);
    }

    public function store(Request $request, TenantContext $context, SubscriptionEnforcer $enforcer): RedirectResponse
    {
        $this->authorizePermission('menu.manage');

        $enforcer->ensureCanCreateMenuItem($context->tenant());

        $data = $this->validated($request, $context);

        $item = MenuItem::create($data + [
            'tenant_id' => $context->tenantId(),
            'restaurant_id' => $context->tenant()->restaurants()->value('id'),
            'slug' => $this->uniqueSlug($context, $data['name']),
            'currency' => $context->tenant()->default_currency,
        ]);

        $this->syncModifierGroups($request, $item, $context);
        $this->syncBranchAvailability($data['branch_availability'] ?? [], $item, $context);
        $this->syncImages($request, $item, $context);
        $this->publications->ensurePendingForItem($item, $context->tenant());

        AuditLogger::log(
            event: 'menu.item_created',
            entityType: MenuItem::class,
            entityId: (string) $item->id,
            after: $item->only(['name', 'category_id', 'base_price', 'is_available', 'is_active']),
            description: "Menu item {$item->name} created",
        );

        return redirect()
            ->route('menu.items.index', ['tenant' => $context->tenant()->slug])
            ->with('status', "Item {$item->name} created.");
    }

    public function edit(Tenant $tenant, MenuItem $item, TenantContext $context): View
    {
        $this->authorizePermission('menu.manage');

        return view('restaurant.menu.items.edit', [
            'tenant' => $context->tenant(),
            'item' => $item,
            'categories' => MenuCategory::query()->ordered()->get(),
            'modifierGroups' => ModifierGroup::query()->with('options')->active()->ordered()->get(),
            'assignedGroupIds' => $item->modifierGroups()->pluck('modifier_groups.id'),
            'branches' => Branch::query()->active()->orderBy('name')->get(),
            'branchAvailability' => $item->branchAvailability()
                ->withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $context->tenantId())
                ->get()
                ->keyBy('branch_id'),
            'images' => $item->images()
                ->withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $context->tenantId())
                ->get(),
            'publications' => $item->publications()
                ->withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $context->tenantId())
                ->get(),
            'publicationHistory' => $this->publications->history($context->tenant(), $item->id, limit: 10),
        ]);
    }

    public function update(Request $request, Tenant $tenant, MenuItem $item, TenantContext $context): RedirectResponse
    {
        $this->authorizePermission('menu.manage');

        $data = $this->validated($request, $context, $item);

        $before = $item->only(array_keys($data));

        $item->update($data + [
            'slug' => Str::slug($data['name']) === $item->slug
                ? $item->slug
                : $this->uniqueSlug($context, $data['name'], $item->id),
        ]);

        $this->syncModifierGroups($request, $item, $context);
        $this->syncBranchAvailability($data['branch_availability'] ?? [], $item, $context);
        $this->syncImages($request, $item, $context);
        $this->publications->ensurePendingForItem($item, $context->tenant());

        AuditLogger::log(
            event: 'menu.item_updated',
            entityType: MenuItem::class,
            entityId: (string) $item->id,
            before: $before,
            after: $item->refresh()->only(array_keys($data)),
            description: "Menu item {$item->name} updated",
        );

        return redirect()
            ->route('menu.items.index', ['tenant' => $context->tenant()->slug])
            ->with('status', 'Item updated.');
    }

    public function publish(Request $request, Tenant $tenant, MenuItem $item, TenantContext $context): RedirectResponse
    {
        $this->authorizePermission('menu.publish');

        $data = $request->validate([
            'publish_all' => ['nullable', 'boolean'],
            'branch_ids' => ['nullable', 'array'],
            'branch_ids.*' => ['integer',
                Rule::exists('branches', 'id')->where(fn ($q) => $q->where('tenant_id', $context->tenantId()))],
            'selected_fields' => ['nullable', 'array'],
        ]);

        $branchIds = ! empty($data['publish_all'])
            ? null
            : ($data['branch_ids'] ?? []);

        $this->publications->publish(
            tenant: $context->tenant(),
            menuItemIds: [$item->id],
            branchIds: $branchIds,
            publishedBy: $request->user(),
            selectedFields: $data['selected_fields'] ?? [],
        );

        return redirect()
            ->route('menu.items.edit', ['tenant' => $tenant->slug, 'item' => $item->public_id])
            ->with('status', "Item {$item->name} published.");
    }

    public function reorderGallery(Request $request, Tenant $tenant, MenuItem $item, TenantContext $context): RedirectResponse|JsonResponse
    {
        $this->authorizePermission('menu.manage');

        $data = $request->validate([
            'image_ids' => ['required', 'array', 'min:1'],
            'image_ids.*' => ['string',
                Rule::exists('menu_item_images', 'public_id')
                    ->where(fn ($q) => $q->where('tenant_id', $context->tenantId())
                        ->where('menu_item_id', $item->id))],
        ]);

        $imageIds = array_values($data['image_ids']);
        $images = MenuItemImage::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $context->tenantId())
            ->where('menu_item_id', $item->id)
            ->whereIn('public_id', $imageIds)
            ->get()
            ->keyBy('public_id');

        foreach ($imageIds as $position => $publicId) {
            $images->get($publicId)?->update(['sort_order' => $position + 1]);
        }

        $nextOrder = count($imageIds) + 1;
        foreach ($item->images()->withoutGlobalScope(TenantScope::class)
            ->whereNotIn('public_id', $imageIds)
            ->orderBy('sort_order')
            ->get() as $remainingImage) {
            $remainingImage->update(['sort_order' => $nextOrder++]);
        }

        AuditLogger::log(
            event: 'menu.gallery_reordered',
            entityType: MenuItem::class,
            entityId: (string) $item->id,
            after: ['image_ids' => $imageIds],
            description: "Gallery for {$item->name} reordered",
        );

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'images' => $item->images()->withoutGlobalScope(TenantScope::class)->get()
                    ->map(fn (MenuItemImage $image) => [
                        'public_id' => $image->public_id,
                        'sort_order' => $image->sort_order,
                    ])->values(),
            ]);
        }

        return back()->with('status', 'Gallery order updated.');
    }

    public function setPrimaryImage(
        Request $request,
        Tenant $tenant,
        MenuItem $item,
        MenuItemImage|string $image,
        TenantContext $context,
    ): RedirectResponse|JsonResponse {
        $this->authorizePermission('menu.manage');

        $galleryImage = $image instanceof MenuItemImage
            ? $image
            : MenuItemImage::withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $context->tenantId())
                ->where('menu_item_id', $item->id)
                ->where('public_id', $image)
                ->firstOrFail();

        abort_unless(
            $galleryImage->tenant_id === $context->tenantId() && $galleryImage->menu_item_id === $item->id,
            404,
        );

        MenuItemImage::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $context->tenantId())
            ->where('menu_item_id', $item->id)
            ->update(['is_primary' => false]);

        $galleryImage->update(['is_primary' => true]);
        $item->update(['image_path' => $galleryImage->path]);

        AuditLogger::log(
            event: 'menu.gallery_primary_changed',
            entityType: MenuItem::class,
            entityId: (string) $item->id,
            after: ['image_path' => $galleryImage->path, 'gallery_public_id' => $galleryImage->public_id],
            description: "Primary image for {$item->name} changed",
        );

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'image_path' => $item->image_path,
                'gallery_public_id' => $galleryImage->public_id,
            ]);
        }

        return back()->with('status', 'Primary image updated.');
    }

    public function destroy(Tenant $tenant, MenuItem $item, TenantContext $context): RedirectResponse
    {
        $this->authorizePermission('menu.manage');

        $before = $item->only(['name', 'base_price', 'is_active']);

        $item->delete();

        AuditLogger::log(
            event: 'menu.item_deleted',
            entityType: MenuItem::class,
            entityId: (string) $item->id,
            before: $before,
            description: "Menu item {$item->name} archived",
        );

        return redirect()
            ->route('menu.items.index', ['tenant' => $context->tenant()->slug])
            ->with('status', 'Item archived.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, TenantContext $context, ?MenuItem $item = null): array
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer',
                Rule::exists('menu_categories', 'id')->where(fn ($q) => $q->where('tenant_id', $context->tenantId()))],
            'name' => ['required', 'string', 'max:180',
                Rule::unique('menu_items', 'name')
                    ->where(fn ($q) => $q->where('tenant_id', $context->tenantId()))
                    ->ignore($item?->id)],
            'sku' => ['nullable', 'string', 'max:80',
                Rule::unique('menu_items', 'sku')
                    ->where(fn ($q) => $q->where('tenant_id', $context->tenantId()))
                    ->ignore($item?->id)],
            'description' => ['nullable', 'string', 'max:4000'],
            'base_price' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'preparation_time_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'is_available' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'modifier_group_ids' => ['nullable', 'array'],
            'modifier_group_ids.*' => ['integer',
                Rule::exists('modifier_groups', 'id')->where(fn ($q) => $q->where('tenant_id', $context->tenantId()))],
            'branch_availability' => ['nullable', 'array'],
            'branch_availability.*.branch_id' => ['required', 'integer',
                Rule::exists('branches', 'id')->where(fn ($q) => $q->where('tenant_id', $context->tenantId()))],
            'branch_availability.*.override' => ['nullable', 'boolean'],
            'branch_availability.*.is_available' => ['nullable', 'boolean'],
            'branch_availability.*.price_override' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'branch_availability.*.available_from' => ['nullable', 'date_format:H:i'],
            'branch_availability.*.available_until' => ['nullable', 'date_format:H:i'],
            'image' => ['nullable', 'image', 'max:2048'],
            'images' => ['nullable', 'array', 'max:8'],
            'images.*' => ['image', 'max:2048'],
            'gallery_alt_text' => ['nullable', 'array'],
            'gallery_alt_text.*' => ['nullable', 'string', 'max:255'],
            'gallery_alt_text_new' => ['nullable', 'array'],
            'gallery_alt_text_new.*' => ['nullable', 'string', 'max:255'],
            'removed_image_ids' => ['nullable', 'array'],
            'removed_image_ids.*' => ['string',
                Rule::exists('menu_item_images', 'public_id')
                    ->where(fn ($q) => $q->where('tenant_id', $context->tenantId())
                        ->when($item, fn ($query) => $query->where('menu_item_id', $item->id)))],
        ]);

        // Price changes additionally require the price permission (SS-SRS §19.1).
        if ($item !== null && (float) $data['base_price'] !== (float) $item->base_price) {
            abort_unless($request->user()?->can('menu.price.manage') ?? false, 403, 'Missing permission: menu.price.manage');
        }

        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_available'] = $request->boolean('is_available', $item?->is_available ?? true);
        $data['is_active'] = $request->boolean('is_active', $item?->is_active ?? true);
        $data['is_featured'] = $request->boolean('is_featured', $item?->is_featured ?? false);
        $data['preparation_time_minutes'] = isset($data['preparation_time_minutes']) && $data['preparation_time_minutes'] !== null
            ? (int) $data['preparation_time_minutes']
            : null;
        $data['base_price'] = number_format((float) $data['base_price'], 2, '.', '');

        return $data;
    }

    private function syncModifierGroups(Request $request, MenuItem $item, TenantContext $context): void
    {
        $ids = collect($request->input('modifier_group_ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->values();

        $item->modifierGroups()->sync(
            $ids->mapWithKeys(fn ($id) => [$id => [
                'tenant_id' => $context->tenantId(),
                'sort_order' => 0,
            ]])->all(),
        );
    }

    /**
     * @param  array<int, array{branch_id:int,override:mixed,is_available:mixed,price_override:mixed,available_from:mixed,available_until:mixed}>  $rows
     */
    private function syncBranchAvailability(array $rows, MenuItem $item, TenantContext $context): void
    {
        $activeOverrides = collect($rows)
            ->filter(fn (array $row) => ! empty($row['override']))
            ->keyBy(fn (array $row) => (int) $row['branch_id']);

        BranchMenuAvailability::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $context->tenantId())
            ->where('menu_item_id', $item->id)
            ->whereNotIn('branch_id', $activeOverrides->keys()->all())
            ->delete();

        foreach ($activeOverrides as $branchId => $row) {
            BranchMenuAvailability::withoutGlobalScope(TenantScope::class)->updateOrCreate(
                [
                    'tenant_id' => $context->tenantId(),
                    'branch_id' => $branchId,
                    'menu_item_id' => $item->id,
                ],
                [
                    'is_available' => ! empty($row['is_available']),
                    'price_override' => $row['price_override'] !== null && $row['price_override'] !== ''
                        ? number_format((float) $row['price_override'], 2, '.', '')
                        : null,
                    'available_from' => $row['available_from'] ?: null,
                    'available_until' => $row['available_until'] ?: null,
                ],
            );
        }
    }

    private function uniqueSlug(TenantContext $context, string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'item';
        $slug = $base;
        $n = 2;

        while (MenuItem::query()
            ->withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $context->tenantId())
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }

    private function syncImages(Request $request, MenuItem $item, TenantContext $context): void
    {
        $removedIds = $request->input('removed_image_ids', []);

        if (! empty($removedIds)) {
            $removed = MenuItemImage::withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $context->tenantId())
                ->where('menu_item_id', $item->id)
                ->whereIn('public_id', $removedIds)
                ->get();

            foreach ($removed as $image) {
                if ($image->path && Storage::disk('public')->exists($image->path)) {
                    Storage::disk('public')->delete($image->path);
                }
                if ($image->path === $item->image_path) {
                    $item->update(['image_path' => null]);
                }
                $image->delete();
            }
        }

        if ($request->hasFile('image')) {
            $old = $item->image_path;
            $path = $request->file('image')->store('menu/items/'.$item->tenant_id, 'public');

            if ($old && Storage::disk('public')->exists($old)) {
                Storage::disk('public')->delete($old);
            }

            $item->update(['image_path' => $path]);
        }

        $this->mirrorPrimaryGalleryImage($item, $context);

        $files = $request->file('images', []);
        $sortOrder = (int) ($item->images()->max('sort_order') ?? 0);

        foreach ($files as $index => $file) {
            $sortOrder++;
            $item->images()->create([
                'tenant_id' => $context->tenantId(),
                'path' => $file->store('menu/items/'.$item->tenant_id.'/gallery', 'public'),
                'alt_text' => $request->input("gallery_alt_text_new.{$index}"),
                'sort_order' => $sortOrder,
            ]);
        }

        foreach ($request->input('gallery_alt_text', []) as $publicId => $altText) {
            MenuItemImage::withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $context->tenantId())
                ->where('menu_item_id', $item->id)
                ->where('public_id', (string) $publicId)
                ->update(['alt_text' => $altText]);
        }
    }

    private function mirrorPrimaryGalleryImage(MenuItem $item, TenantContext $context): void
    {
        $images = MenuItemImage::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $context->tenantId())
            ->where('menu_item_id', $item->id)
            ->get();

        foreach ($images as $image) {
            $isPrimary = $item->image_path !== null && $image->path === $item->image_path;

            if ($image->is_primary !== $isPrimary) {
                $image->update(['is_primary' => $isPrimary]);
            }
        }
    }
}
