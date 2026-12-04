<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branch_menu_publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('menu_item_id')->constrained()->cascadeOnDelete();
            $table->string('publication_status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sync_status', 20)->default('pending');
            $table->json('selected_fields')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['branch_id', 'menu_item_id']);
            $table->index(['tenant_id', 'branch_id', 'publication_status'], 'branch_menu_pub_tenant_branch_status_idx');
            $table->index(['tenant_id', 'menu_item_id'], 'branch_menu_pub_tenant_item_idx');
            $table->index(['sync_status'], 'branch_menu_pub_sync_status_idx');
            $table->index(['published_at'], 'branch_menu_pub_published_at_idx');
        });

        $publishedAt = now()->toDateTimeString();

        DB::table('menu_items')
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->chunkById(500, function (Collection $items) use ($publishedAt): void {
                foreach ($items as $item) {
                    $branchIds = DB::table('branches')
                        ->where('tenant_id', $item->tenant_id)
                        ->whereNull('deleted_at')
                        ->pluck('id');

                    $rows = $branchIds->map(fn (int $branchId): array => [
                        'tenant_id' => $item->tenant_id,
                        'branch_id' => $branchId,
                        'menu_item_id' => $item->id,
                        'publication_status' => 'published',
                        'published_at' => $publishedAt,
                        'published_by' => null,
                        'sync_status' => 'synced',
                        'selected_fields' => null,
                        'metadata' => null,
                        'created_at' => $publishedAt,
                        'updated_at' => $publishedAt,
                    ])->all();

                    if ($rows !== []) {
                        DB::table('branch_menu_publications')->insertOrIgnore($rows);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_menu_publications');
    }
};
