<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commercial_invoices', function (Blueprint $table): void {
            $table->timestamp('receipt_email_sent_at')->nullable()->after('paid_at');
        });

        Schema::table('commercial_subscriptions', function (Blueprint $table): void {
            $table->timestamp('renewal_reminder_sent_at')->nullable()->after('cancelled_at');
        });
    }

    public function down(): void
    {
        Schema::table('commercial_subscriptions', function (Blueprint $table): void {
            $table->dropColumn('renewal_reminder_sent_at');
        });

        Schema::table('commercial_invoices', function (Blueprint $table): void {
            $table->dropColumn('receipt_email_sent_at');
        });
    }
};
