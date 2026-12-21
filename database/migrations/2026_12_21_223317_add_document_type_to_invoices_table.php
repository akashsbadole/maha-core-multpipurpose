<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('document_type', 20)->default('invoice')->after('status'); // invoice, estimate, proforma
            $table->foreignId('converted_from_id')->nullable()->after('document_type')->constrained('invoices')->nullOnDelete();
            $table->foreignId('converted_to_id')->nullable()->after('converted_from_id')->constrained('invoices')->nullOnDelete();
            $table->index(['tenant_id', 'document_type']);
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('converted_to_id');
            $table->dropConstrainedForeignId('converted_from_id');
            $table->dropIndex(['tenant_id', 'document_type']);
            $table->dropColumn('document_type');
        });
    }
};
