<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commercial_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('deployment_type');
            $table->string('billing_cycle')->default('one_time');
            $table->decimal('price', 12, 2)->default(0);
            $table->char('currency', 3)->default('BDT');
            $table->unsignedSmallInteger('trial_days')->default(0);
            $table->json('limits')->nullable();
            $table->json('features')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('commercial_customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone', 40)->nullable();
            $table->string('company')->nullable();
            $table->timestamps();
        });

        Schema::create('commercial_licenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('commercial_customers')->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('commercial_plans')->restrictOnDelete();
            $table->string('key_hash', 64)->unique();
            $table->string('key_prefix', 16);
            $table->string('deployment_type')->default('self_hosted');
            $table->string('status')->default('active');
            $table->string('licensed_domain')->nullable();
            $table->unsignedSmallInteger('max_activations')->default(1);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('last_validated_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['status', 'expires_at']);
        });

        Schema::create('commercial_license_activations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('license_id')->constrained('commercial_licenses')->cascadeOnDelete();
            $table->string('instance_id', 100);
            $table->string('domain');
            $table->timestamp('activated_at');
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('deactivated_at')->nullable();
            $table->timestamps();
            $table->unique(['license_id', 'instance_id']);
            $table->index(['license_id', 'deactivated_at']);
        });

        Schema::create('commercial_tenants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained('commercial_plans')->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('status')->default('trial');
            $table->string('custom_domain')->nullable()->unique();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'trial_ends_at']);
        });

        Schema::create('commercial_tenant_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('commercial_tenants')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role')->default('member');
            $table->timestamps();
            $table->unique(['tenant_id', 'user_id']);
        });

        Schema::create('commercial_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('commercial_customers')->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('commercial_plans')->restrictOnDelete();
            $table->foreignId('tenant_id')->nullable()->constrained('commercial_tenants')->nullOnDelete();
            $table->foreignId('license_id')->nullable()->constrained('commercial_licenses')->nullOnDelete();
            $table->string('gateway')->nullable();
            $table->string('provider_reference')->nullable()->unique();
            $table->string('status')->default('pending');
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('current_period_starts_at')->nullable();
            $table->timestamp('current_period_ends_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['status', 'current_period_ends_at']);
        });

        Schema::create('commercial_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('commercial_customers')->cascadeOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained('commercial_subscriptions')->nullOnDelete();
            $table->foreignId('license_id')->nullable()->constrained('commercial_licenses')->nullOnDelete();
            $table->string('invoice_number')->unique();
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3)->default('BDT');
            $table->string('status')->default('draft');
            $table->timestamp('due_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->json('line_items')->nullable();
            $table->timestamps();
        });

        DB::table('commercial_plans')->insert([
            ['name' => 'Self-Hosted Standard', 'slug' => 'self-hosted-standard', 'deployment_type' => 'self_hosted', 'billing_cycle' => 'one_time', 'price' => 0, 'currency' => 'BDT', 'trial_days' => 0, 'limits' => json_encode(['activations' => 1]), 'features' => json_encode(['core_cms', 'software_store', 'signed_updates']), 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Self-Hosted Business', 'slug' => 'self-hosted-business', 'deployment_type' => 'self_hosted', 'billing_cycle' => 'yearly', 'price' => 0, 'currency' => 'BDT', 'trial_days' => 0, 'limits' => json_encode(['activations' => 3]), 'features' => json_encode(['core_cms', 'software_store', 'signed_updates', 'priority_support']), 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'SaaS Starter', 'slug' => 'saas-starter', 'deployment_type' => 'saas', 'billing_cycle' => 'monthly', 'price' => 0, 'currency' => 'BDT', 'trial_days' => 14, 'limits' => json_encode(['workspaces' => 1, 'users' => 3]), 'features' => json_encode(['core_cms', 'software_store']), 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'SaaS Growth', 'slug' => 'saas-growth', 'deployment_type' => 'saas', 'billing_cycle' => 'monthly', 'price' => 0, 'currency' => 'BDT', 'trial_days' => 14, 'limits' => json_encode(['workspaces' => 3, 'users' => 15]), 'features' => json_encode(['core_cms', 'software_store', 'custom_domain', 'priority_support']), 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('commercial_invoices');
        Schema::dropIfExists('commercial_subscriptions');
        Schema::dropIfExists('commercial_tenant_user');
        Schema::dropIfExists('commercial_tenants');
        Schema::dropIfExists('commercial_license_activations');
        Schema::dropIfExists('commercial_licenses');
        Schema::dropIfExists('commercial_customers');
        Schema::dropIfExists('commercial_plans');
    }
};
