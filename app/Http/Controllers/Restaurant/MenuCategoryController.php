<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Concerns\AuthorizesWorkspacePermissions;
use App\Http\Controllers\Controller;
use App\Models\MenuCategory;
use App\Models\Tenant;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MenuCategoryController extends Controller
{
    use AuthorizesWorkspacePermissions;

    public function index(TenantContext $context): View
    {
        $this->authorizePermission('menu.view');

        $categories = MenuCategory::query()
            ->withCount(['items' => fn ($q) => $q->withoutGlobalScope(TenantScope::class)])
            ->ordered()
            ->get();

        return view('restaurant.menu.categories.index', [
            'tenant' => $context->tenant(),
            'categories' => $categories,
        ]);
    }

    public function create(TenantContext $context): View
    {
        $this->authorizePermission('menu.manage');

        return view('restaurant.menu.categories.create', [
            'tenant' => $context->tenant(),
        ]);
    }

    public function store(Request $request, TenantContext $context): RedirectResponse
    {
        $this->authorizePermission('menu.manage');

        $data = $this->validated($request, $context);

        $category = MenuCategory::create($data + [
            'tenant_id' => $context->tenantId(),
            'restaurant_id' => $context->tenant()->restaurants()->value('id'),
            'slug' => $this->uniqueSlug($context, $data['name']),
        ]);

        $this->storeImage($request, $category);

        AuditLogger::log(
            event: 'menu.category_created',
            entityType: MenuCategory::class,
            entityId: (string) $category->id,
            after: $category->only(['name', 'slug', 'sort_order', 'is_active']),
            description: "Menu category {$category->name} created",
        );

        return redirect()
            ->route('menu.categories.index', ['tenant' => $context->tenant()->slug])
            ->with('status', "Category {$category->name} created.");
    }

    public function edit(Tenant $tenant, MenuCategory $category, TenantContext $context): View
    {
        $this->authorizePermission('menu.manage');

        return view('restaurant.menu.categories.edit', [
            'tenant' => $context->tenant(),
            'category' => $category,
        ]);
    }

    public function update(Request $request, Tenant $tenant, MenuCategory $category, TenantContext $context): RedirectResponse
    {
        $this->authorizePermission('menu.manage');

        $data = $this->validated($request, $context, $category);

        $before = $category->only(array_keys($data));

        $category->update($data + [
            'slug' => $category->slug === Str::slug($data['name'])
                ? $category->slug
                : $this->uniqueSlug($context, $data['name'], $category->id),
        ]);

        $this->storeImage($request, $category);

        AuditLogger::log(
            event: 'menu.category_updated',
            entityType: MenuCategory::class,
            entityId: (string) $category->id,
            before: $before,
            after: $category->refresh()->only(array_keys($data)),
            description: "Menu category {$category->name} updated",
        );

        return redirect()
            ->route('menu.categories.index', ['tenant' => $context->tenant()->slug])
            ->with('status', 'Category updated.');
    }

    public function destroy(Tenant $tenant, MenuCategory $category, TenantContext $context): RedirectResponse
    {
        $this->authorizePermission('menu.manage');

        if ($category->items()->exists()) {
            return redirect()
                ->route('menu.categories.index', ['tenant' => $context->tenant()->slug])
                ->with('error', "Category {$category->name} still has items. Move or delete them first, or set the category inactive instead.");
        }

        $before = $category->only(['name', 'slug', 'is_active']);

        $category->delete();

        AuditLogger::log(
            event: 'menu.category_deleted',
            entityType: MenuCategory::class,
            entityId: (string) $category->id,
            before: $before,
            description: "Menu category {$category->name} deleted",
        );

        return redirect()
            ->route('menu.categories.index', ['tenant' => $context->tenant()->slug])
            ->with('status', 'Category deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, TenantContext $context, ?MenuCategory $category = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120',
                Rule::unique('menu_categories', 'name')
                    ->where(fn ($q) => $q->where('tenant_id', $context->tenantId()))
                    ->ignore($category?->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'max:2048'],
        ]);

        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active', $category?->is_active ?? true);

        return $data;
    }

    private function uniqueSlug(TenantContext $context, string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $n = 2;

        while (MenuCategory::query()
            ->withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $context->tenantId())
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }

    private function storeImage(Request $request, MenuCategory $category): void
    {
        if ($request->hasFile('image')) {
            $old = $category->image_path;
            $path = $request->file('image')->store('menu/categories/'.$category->tenant_id, 'public');

            if ($old && Storage::disk('public')->exists($old)) {
                Storage::disk('public')->delete($old);
            }

            $category->update(['image_path' => $path]);
        }
    }
}
