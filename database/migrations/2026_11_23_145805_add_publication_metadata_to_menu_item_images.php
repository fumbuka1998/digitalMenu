<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_item_images', function (Blueprint $table) {
            if (! Schema::hasColumn('menu_item_images', 'alt_text')) {
                $table->string('alt_text', 255)->nullable()->after('path');
            }
            if (! Schema::hasColumn('menu_item_images', 'is_primary')) {
                $table->boolean('is_primary')->default(false)->after('alt_text');
            }
            if (! Schema::hasColumn('menu_item_images', 'sort_order')) {
                $table->integer('sort_order')->default(0)->after('is_primary');
            }
        });
    }

    public function down(): void
    {
        Schema::table('menu_item_images', function (Blueprint $table) {
            foreach (['alt_text', 'is_primary'] as $column) {
                if (Schema::hasColumn('menu_item_images', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
