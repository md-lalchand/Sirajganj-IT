<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cms_addon_orders', function (Blueprint $table) {
            $table->string('gateway_transaction_id')->nullable()->unique();
            $table->string('gateway_validation_id')->nullable()->unique();
            $table->timestamp('paid_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cms_addon_orders', function (Blueprint $table) {
            $table->dropUnique(['gateway_transaction_id']);
            $table->dropUnique(['gateway_validation_id']);
            $table->dropColumn(['gateway_transaction_id', 'gateway_validation_id', 'paid_at']);
        });
    }
};
