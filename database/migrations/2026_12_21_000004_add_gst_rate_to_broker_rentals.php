<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('broker_rentals', function (Blueprint $table) {
            $table->decimal('gst_rate', 5, 2)->default(0)->after('monthly_rent_paise');
        });
    }

    public function down(): void
    {
        Schema::table('broker_rentals', function (Blueprint $table) {
            $table->dropColumn('gst_rate');
        });
    }
};
