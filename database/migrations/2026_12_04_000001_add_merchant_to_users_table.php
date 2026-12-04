<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('merchant_name', 25)->nullable();
            $table->string('merchant_city', 15)->default('SAO PAULO');
            $table->string('webhook_token', 40)->nullable()->unique();
            $table->string('webhook_secret', 64)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['merchant_name', 'merchant_city', 'webhook_token', 'webhook_secret']);
        });
    }
};
