<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recurring_invoices', function (Blueprint $table) {
            $table->foreignId('last_invoice_id')->nullable()->after('last_run_on')->constrained('invoices')->nullOnDelete();
            $table->text('last_error')->nullable()->after('last_invoice_id');
            $table->timestamp('last_generated_at')->nullable()->after('last_error');
        });
    }

    public function down(): void
    {
        Schema::table('recurring_invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('last_invoice_id');
            $table->dropColumn(['last_error', 'last_generated_at']);
        });
    }
};
