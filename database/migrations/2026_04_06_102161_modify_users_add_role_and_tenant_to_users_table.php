<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'merchant', 'customer'])
                  ->default('customer')
                  ->after('email');

            $table->foreignId('tenant_id')
                  ->nullable()
                  ->after('role')
                  ->constrained('tenants')
                  ->nullOnDelete();

            $table->enum('merchant_status', ['pending', 'approved', 'rejected'])
                  ->nullable()
                  ->after('tenant_id');

            $table->string('phone')->nullable()->after('merchant_status');

            $table->index('role');
            $table->index('tenant_id');
            $table->index(['role', 'merchant_status']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['tenant_id']);
            $table->dropIndex(['role']);
            $table->dropIndex(['tenant_id']);
            $table->dropIndex(['role', 'merchant_status']);
            $table->dropColumn(['role', 'tenant_id', 'merchant_status', 'phone']);
        });
    }
};