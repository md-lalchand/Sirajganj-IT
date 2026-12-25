<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_addon_products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('type')->default('software');
            $table->text('summary');
            $table->longText('description')->nullable();
            $table->decimal('price', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('cms_addon_service_inquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained('cms_addon_products')->nullOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 40);
            $table->text('message');
            $table->string('status')->default('new');
            $table->timestamps();
        });

        Schema::create('cms_addon_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->foreignId('product_id')->constrained('cms_addon_products')->restrictOnDelete();
            $table->string('customer_name');
            $table->string('customer_email');
            $table->string('customer_phone', 40);
            $table->decimal('amount', 12, 2);
            $table->string('payment_method');
            $table->string('payment_mode');
            $table->string('transaction_reference')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_addon_orders');
        Schema::dropIfExists('cms_addon_service_inquiries');
        Schema::dropIfExists('cms_addon_products');
    }
};
