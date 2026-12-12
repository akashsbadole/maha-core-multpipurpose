<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('unit', 15)->default('strip');
            $table->decimal('gst_rate', 5, 2)->default(0);
            $table->unsignedInteger('reorder_level')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'name']);
        });

        Schema::create('batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products');
            $table->string('batch_no', 30);
            $table->date('expiry_date');
            $table->unsignedBigInteger('mrp_paise');            // MRP is printed per batch, and includes GST
            $table->unsignedBigInteger('purchase_paise')->nullable();
            $table->unsignedInteger('qty_in_stock')->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'product_id', 'batch_no']);
            $table->index(['tenant_id', 'expiry_date']);
        });

        Schema::create('sale_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->constrained('invoices');
            $table->foreignId('batch_id')->constrained('batches');
            $table->foreignId('product_id')->constrained('products');
            $table->unsignedInteger('qty');
            $table->unsignedBigInteger('mrp_paise');
            $table->timestamps();

            $table->index('invoice_id');
        });

        Schema::create('refills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('party_id')->constrained('parties');
            $table->foreignId('product_id')->constrained('products');
            $table->date('due_on');
            $table->string('status', 10)->default('pending'); // pending | reminded | done
            $table->timestamp('reminded_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status', 'due_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refills');
        Schema::dropIfExists('sale_lines');
        Schema::dropIfExists('batches');
        Schema::dropIfExists('products');
    }
};
