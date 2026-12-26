<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_channel_connections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('commercial_tenants')->cascadeOnDelete();
            $table->string('channel', 32);
            $table->string('name', 120);
            $table->string('provider_account_id')->nullable();
            $table->text('access_token')->nullable();
            $table->text('app_secret')->nullable();
            $table->text('webhook_token');
            $table->json('settings')->nullable();
            $table->string('status', 24)->default('pending');
            $table->timestamp('last_verified_at')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'channel', 'status']);
        });

        Schema::create('ai_conversations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('commercial_tenants')->cascadeOnDelete();
            $table->foreignId('channel_connection_id')->constrained('ai_channel_connections')->cascadeOnDelete();
            $table->string('channel', 32);
            $table->string('external_conversation_id', 190);
            $table->string('customer_name', 160)->nullable();
            $table->string('customer_identifier', 190)->nullable();
            $table->string('status', 24)->default('open');
            $table->timestamp('last_message_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->unique(['channel_connection_id', 'external_conversation_id'], 'ai_conversation_external_unique');
            $table->index(['tenant_id', 'status', 'last_message_at']);
        });

        Schema::create('ai_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conversation_id')->constrained('ai_conversations')->cascadeOnDelete();
            $table->string('direction', 12);
            $table->string('sender_type', 20);
            $table->text('body');
            $table->string('external_message_id', 190)->nullable();
            $table->string('status', 24)->default('received');
            $table->boolean('ai_generated')->default(false);
            $table->timestamp('sent_at')->nullable();
            $table->string('failure_reason', 500)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['conversation_id', 'created_at']);
            $table->unique(['conversation_id', 'external_message_id'], 'ai_message_conversation_external_unique');
        });

        Schema::create('ai_knowledge_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('commercial_tenants')->cascadeOnDelete();
            $table->string('title', 180);
            $table->longText('content');
            $table->string('source_type', 24)->default('manual');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['tenant_id', 'is_active']);
        });

        Schema::create('ai_follow_up_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('commercial_tenants')->cascadeOnDelete();
            $table->string('name', 120);
            $table->unsignedInteger('delay_minutes')->default(1440);
            $table->text('message_template');
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->index(['tenant_id', 'is_active']);
        });

        Schema::create('ai_follow_up_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('commercial_tenants')->cascadeOnDelete();
            $table->foreignId('conversation_id')->constrained('ai_conversations')->cascadeOnDelete();
            $table->foreignId('rule_id')->constrained('ai_follow_up_rules')->cascadeOnDelete();
            $table->string('idempotency_key', 190)->unique();
            $table->timestamp('scheduled_at');
            $table->timestamp('sent_at')->nullable();
            $table->string('status', 24)->default('pending');
            $table->timestamps();
            $table->index(['status', 'scheduled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_follow_up_runs');
        Schema::dropIfExists('ai_follow_up_rules');
        Schema::dropIfExists('ai_knowledge_items');
        Schema::dropIfExists('ai_messages');
        Schema::dropIfExists('ai_conversations');
        Schema::dropIfExists('ai_channel_connections');
    }
};
