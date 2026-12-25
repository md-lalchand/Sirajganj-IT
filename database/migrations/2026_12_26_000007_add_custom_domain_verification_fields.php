<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commercial_tenants', function (Blueprint $table): void {
            $table->string('custom_domain_verification_token', 64)->nullable()->after('custom_domain');
            $table->timestamp('custom_domain_verification_expires_at')->nullable()->after('custom_domain_verification_token');
            $table->timestamp('custom_domain_verified_at')->nullable()->after('custom_domain_verification_expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('commercial_tenants', function (Blueprint $table): void {
            $table->dropColumn([
                'custom_domain_verification_token',
                'custom_domain_verification_expires_at',
                'custom_domain_verified_at',
            ]);
        });
    }
};
