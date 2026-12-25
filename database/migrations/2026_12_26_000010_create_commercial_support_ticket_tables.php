<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commercial_support_tickets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('commercial_customers')->cascadeOnDelete();
            $table->foreignId('tenant_id')->nullable()->constrained('commercial_tenants')->nullOnDelete();
            $table->foreignId('license_id')->nullable()->constrained('commercial_licenses')->nullOnDelete();
            $table->string('subject', 180);
            $table->string('status', 24)->default('open');
            $table->string('priority', 16)->default('normal');
            $table->foreignId('assigned_admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_reply_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'priority', 'last_reply_at']);
            $table->index(['customer_id', 'created_at']);
        });

        Schema::create('commercial_support_ticket_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ticket_id')->constrained('commercial_support_tickets')->cascadeOnDelete();
            $table->foreignId('author_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('author_type', 16);
            $table->text('body');
            $table->boolean('is_internal')->default(false);
            $table->timestamps();
            $table->index(['ticket_id', 'is_internal', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commercial_support_ticket_messages');
        Schema::dropIfExists('commercial_support_tickets');
    }
};
