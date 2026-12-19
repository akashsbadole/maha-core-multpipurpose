<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('invoices')
            ->whereIn('tenant_id', DB::table('tenants')->where('business_type', 'driving_school')->select('id'))
            ->where(function ($query) {
                $query->whereIn('theme', ['default', 'composition'])->orWhereNull('theme');
            })
            ->update(['theme' => 'driving-school']);
    }

    public function down(): void
    {
        DB::table('invoices')
            ->where('theme', 'driving-school')
            ->whereIn('tenant_id', DB::table('tenants')->where('business_type', 'driving_school')->select('id'))
            ->update(['theme' => 'composition']);
    }
};