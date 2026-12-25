<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commercial_tenant_content_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('commercial_tenants')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('cms_addon_products')->nullOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 32);
            $table->json('before_values')->nullable();
            $table->json('after_values')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commercial_tenant_content_events');
    }
};
