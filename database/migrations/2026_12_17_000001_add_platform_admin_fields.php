<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
            $table->json('permissions')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->index('role');
            $table->index('is_active');
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropIndex(['is_active']);
            $table->dropColumn(['is_active', 'permissions', 'last_login_at']);
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['is_active']);
        });
    }
};
