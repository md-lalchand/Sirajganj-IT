<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cms_addon_products', function (Blueprint $table) {
            $table->string('download_path')->nullable();
            $table->string('download_filename')->nullable();
        });

        Schema::table('cms_addon_orders', function (Blueprint $table) {
            $table->string('download_path')->nullable();
            $table->string('download_filename')->nullable();
            $table->longText('license_key')->nullable();
            $table->string('download_token_hash', 64)->nullable();
            $table->timestamp('delivery_email_sent_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cms_addon_orders', function (Blueprint $table) {
            $table->dropColumn([
                'download_path',
                'download_filename',
                'license_key',
                'download_token_hash',
                'delivery_email_sent_at',
            ]);
        });

        Schema::table('cms_addon_products', function (Blueprint $table) {
            $table->dropColumn(['download_path', 'download_filename']);
        });
    }
};
