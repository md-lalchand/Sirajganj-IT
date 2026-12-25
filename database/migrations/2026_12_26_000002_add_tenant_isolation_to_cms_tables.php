<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['cms_addon_products', 'cms_addon_orders', 'cms_addon_service_inquiries'] as $tableName) {
            if (! Schema::hasTable($tableName) || Schema::hasColumn($tableName, 'tenant_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->foreignId('tenant_id')->nullable()->after('id')->constrained('commercial_tenants')->nullOnDelete();
                $table->index(['tenant_id', 'id']);
                if ($tableName === 'cms_addon_products') {
                    $table->dropUnique(['slug']);
                    $table->unique(['tenant_id', 'slug']);
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['cms_addon_service_inquiries', 'cms_addon_orders', 'cms_addon_products'] as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'tenant_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                if ($tableName === 'cms_addon_products') {
                    $table->dropUnique(['tenant_id', 'slug']);
                    $table->unique('slug');
                }
                $table->dropForeign(['tenant_id']);
                $table->dropIndex(['tenant_id', 'id']);
                $table->dropColumn('tenant_id');
            });
        }
    }
};
