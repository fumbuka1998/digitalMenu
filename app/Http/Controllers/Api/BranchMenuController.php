<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\AuthorizesWorkspacePermissions;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\BranchMenuPublication;
use App\Models\MenuItem;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Menu\MenuPublicationService;
use App\Support\Menu\PublicMenuBuilder;
use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class BranchMenuController extends Controller
{
    use AuthorizesWorkspacePermissions;

    public function __construct(
        protected PublicMenuBuilder $menuBuilder,
        protected MenuPublicationService $publications,
    ) {}

    public function show(Request $request, TenantContext $context, Branch|string $branch): JsonResponse
    {
        [$tenant, $branchModel] = $this->resolveTenantAndBranch($request, $context, $branch);
        $this->authorizePermission('menu.view');

        $menu = $this->menuBuilder->build($tenant, $branchModel);
        $publications = $this->publications->publicationsForBranch($tenant, $branchModel);

        return response()->json([
            'tenant' => $this->serializeTenant($tenant),
            'branch' => $this->serializeBranch($branchModel),
            'categories' => $menu['categories']->map(function ($category) use ($publications) {
                return [
                    'id' => $category->model->id,
                    'name' => $category->model->name,
                    'items' => $category->items->map(function ($entry) use ($publications) {
                        $item = $entry->model;
                        $publication = $publications->get($item->id);

                        return [
                            'id' => $item->id,
                            'public_id' => $item->public_id,
                            'name' => $item->name,
                            'sku' => $item->sku,
                            'description' => $item->description,
                            'price' => $entry->price,
                            'currency' => $item->currency,
                            'available' => $entry->available,
                            'image_url' => $item->image_path ? Storage::url($item->image_path) : null,
                            'publication_status' => $publication?->publication_status
                                ?? BranchMenuPublication::STATUS_PUBLISHED,
                            'sync_status' => $publication?->sync_status
                                ?? BranchMenuPublication::SYNC_SYNCED,
                        ];
                    })->values(),
                ];
            })->values(),
            'publication' => [
                'status' => $publications->contains(
                    fn (BranchMenuPublication $publication) => $publication->publication_status
                        === BranchMenuPublication::STATUS_PUBLISHED,
                ) ? BranchMenuPublication::STATUS_PUBLISHED : BranchMenuPublication::STATUS_DRAFT,
                'published_items' => $publications->where('publication_status', BranchMenuPublication::STATUS_PUBLISHED)->count(),
                'pending_sync' => $publications->where('sync_status', BranchMenuPublication::SYNC_PENDING)->count(),
            ],
        ]);
    }

    public function publish(Request $request, TenantContext $context, Branch|string $branch): JsonResponse
    {
        [$tenant, $branchModel] = $this->resolveTenantAndBranch($request, $context, $branch);
        $this->authorizePermission('menu.publish');

        $data = $request->validate([
            'all' => ['nullable', 'boolean'],
            'menu_item_ids' => ['nullable', 'array'],
            'menu_item_ids.*' => ['integer',
                Rule::exists('menu_items', 'id')->where(fn ($q) => $q->where('tenant_id', $tenant->id))],
            'selected_fields' => ['nullable', 'array'],
        ]);

        abort_unless(
            ! empty($data['all']) || ! empty($data['menu_item_ids']),
            422,
            'Provide menu_item_ids or all=true.',
        );

        $menuItemIds = ! empty($data['all'])
            ? MenuItem::withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $tenant->id)
                ->where('is_active', true)
                ->pluck('id')
                ->map('intval')
                ->all()
            : array_map('intval', $data['menu_item_ids']);

        $publications = $this->publications->publish(
            tenant: $tenant,
            menuItemIds: $menuItemIds,
            branchIds: [$branchModel->id],
            publishedBy: $request->user(),
            selectedFields: $data['selected_fields'] ?? [],
        );

        return response()->json([
            'ok' => true,
            'branch' => $this->serializeBranch($branchModel),
            'published' => $publications->count(),
            'publications' => $publications->map(fn (BranchMenuPublication $publication) => $this->serializePublication($publication))->values(),
        ]);
    }

    public function publications(Request $request, TenantContext $context, Branch|string $branch): JsonResponse
    {
        [$tenant, $branchModel] = $this->resolveTenantAndBranch($request, $context, $branch);
        $this->authorizePermission('menu.view');

        $publications = $this->publications->publicationsForBranch($tenant, $branchModel);

        return response()->json([
            'branch' => $this->serializeBranch($branchModel),
            'publications' => $publications->values()
                ->map(fn (BranchMenuPublication $publication) => $this->serializePublication($publication)),
            'history' => $this->publications->history($tenant, branchId: $branchModel->id, limit: 50)
                ->map(fn (AuditLog $log) => [
                    'event' => $log->event,
                    'menu_item_id' => $log->entity_id,
                    'description' => $log->description,
                    'user_id' => $log->user_id,
                    'created_at' => $log->created_at?->toISOString(),
                ]),
        ]);
    }

    /**
     * @return array{0: Tenant, 1: Branch}
     */
    private function resolveTenantAndBranch(Request $request, TenantContext $context, Branch|string $branch): array
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $branchModel = $branch instanceof Branch
            ? $branch
            : Branch::withoutGlobalScope(TenantScope::class)
                ->where('public_id', $branch)
                ->firstOrFail();

        $tenant = $context->hasTenant()
            ? $context->tenant()
            : Tenant::query()->findOrFail($branchModel->tenant_id);

        abort_unless($tenant->id === $branchModel->tenant_id, 404, 'Branch not found.');

        $membership = $context->hasTenant()
            ? $context->membership()
            : $user->membershipFor($branchModel->tenant_id);

        abort_unless($membership !== null && $membership->tenant_id === $tenant->id, 404, 'Branch not found.');

        if (! $context->hasTenant()) {
            $context->set($tenant, $membership);
        }

        if (! $membership->hasAllBranchesScope()) {
            abort_unless(
                $membership->branches()->whereKey($branchModel->id)->exists(),
                403,
                'Membership is not assigned to this branch.',
            );
        }

        return [$tenant, $branchModel];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeTenant(Tenant $tenant): array
    {
        return [
            'id' => $tenant->id,
            'public_id' => $tenant->public_id,
            'name' => $tenant->name,
            'slug' => $tenant->slug,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeBranch(Branch $branch): array
    {
        return [
            'id' => $branch->id,
            'public_id' => $branch->public_id,
            'name' => $branch->name,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializePublication(BranchMenuPublication $publication): array
    {
        return [
            'menu_item_id' => $publication->menu_item_id,
            'item_name' => $publication->menuItem?->name,
            'publication_status' => $publication->publication_status,
            'published_at' => $publication->published_at?->toISOString(),
            'published_by' => $publication->publisher?->name,
            'sync_status' => $publication->sync_status,
            'selected_fields' => $publication->selected_fields,
            'metadata' => $publication->metadata,
        ];
    }
}
