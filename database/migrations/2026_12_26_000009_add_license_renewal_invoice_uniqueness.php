<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commercial_invoices', function (Blueprint $table): void {
            $table->unique(['license_id', 'period_starts_at'], 'commercial_license_invoice_period_unique');
        });
    }

    public function down(): void
    {
        Schema::table('commercial_invoices', function (Blueprint $table): void {
            $table->dropUnique('commercial_license_invoice_period_unique');
        });
    }
};
