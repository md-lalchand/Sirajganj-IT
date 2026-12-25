<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commercial_subscriptions', function (Blueprint $table): void {
            $table->boolean('cancel_at_period_end')->default(false)->after('cancelled_at');
            $table->timestamp('cancellation_requested_at')->nullable()->after('cancel_at_period_end');
            $table->string('cancellation_reason', 500)->nullable()->after('cancellation_requested_at');
            $table->index(['cancel_at_period_end', 'status', 'current_period_ends_at'], 'commercial_subscriptions_cancellation_due_idx');
        });
    }

    public function down(): void
    {
        Schema::table('commercial_subscriptions', function (Blueprint $table): void {
            $table->dropIndex('commercial_subscriptions_cancellation_due_idx');
            $table->dropColumn(['cancel_at_period_end', 'cancellation_requested_at', 'cancellation_reason']);
        });
    }
};
