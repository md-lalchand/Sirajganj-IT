<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commercial_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('commercial_invoices')->cascadeOnDelete();
            $table->string('gateway', 40);
            $table->string('transaction_id', 80)->unique();
            $table->string('validation_id', 120)->nullable()->unique();
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3)->default('BDT');
            $table->string('status', 24)->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->json('gateway_response')->nullable();
            $table->timestamps();
            $table->index(['invoice_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commercial_payments');
    }
};
