<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->string('phone', 15)->nullable()->unique();
            $table->string('role', 20)->default('owner');
        });

        // Shop owners log in with a mobile number; email becomes optional.
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['phone']);
            $table->dropIndex(['tenant_id']);
            $table->dropColumn(['tenant_id', 'phone', 'role']);
        });
    }
};
