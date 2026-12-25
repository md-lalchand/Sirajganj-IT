<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commercial_invoices', function (Blueprint $table): void {
            $table->timestamp('period_starts_at')->nullable()->after('paid_at');
            $table->timestamp('period_ends_at')->nullable()->after('period_starts_at');
            $table->unique(['subscription_id', 'period_starts_at'], 'commercial_invoice_subscription_period_unique');
        });
    }

    public function down(): void
    {
        Schema::table('commercial_invoices', function (Blueprint $table): void {
            $table->dropUnique('commercial_invoice_subscription_period_unique');
            $table->dropColumn(['period_starts_at', 'period_ends_at']);
        });
    }
};
