<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            // One visit per appointment. Nullable, so visits without an appointment are unaffected
            // (MySQL/SQLite allow multiple NULLs in a unique index).
            $table->unique('appointment_id');
        });
    }

    public function down(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->dropUnique(['appointment_id']);
        });
    }
};
