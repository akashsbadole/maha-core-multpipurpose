<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agri_seasons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60); // Kharif, Rabi, custom label
            $table->string('year_label', 30)->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'name']);
        });

        Schema::create('agri_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('party_id')->constrained('parties');
            $table->string('village', 120);
            $table->string('taluka', 120)->nullable();
            $table->decimal('acres', 10, 2)->nullable();
            $table->string('crops', 500)->nullable();
            $table->string('guarantor_name', 120)->nullable();
            $table->string('guarantor_phone', 20)->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'party_id']);
            $table->index(['tenant_id', 'village']);
        });

        Schema::create('agri_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('category', 30); // seed|fertiliser|pesticide|equipment
            $table->string('batch_no', 80);
            $table->date('expiry_on')->nullable();
            $table->decimal('gst_rate', 5, 2)->default(0);
            $table->unsignedBigInteger('rate_paise')->default(0);
            $table->decimal('qty_in_stock', 12, 3)->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'name', 'batch_no']);
            $table->index(['tenant_id', 'expiry_on']);
        });

        Schema::create('agri_credit_sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->constrained('invoices');
            $table->foreignId('season_id')->nullable()->constrained('agri_seasons')->nullOnDelete();
            $table->date('expected_recovery_on')->nullable();
            $table->decimal('discount_pct', 5, 2)->default(0);
            $table->date('discount_until_on')->nullable();
            $table->date('promised_on')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'season_id']);
            $table->index(['tenant_id', 'expected_recovery_on']);
        });

        Schema::create('agri_purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_party_id')->constrained('parties');
            $table->foreignId('product_id')->constrained('agri_products');
            $table->decimal('qty', 12, 3);
            $table->unsignedBigInteger('rate_paise')->default(0);
            $table->string('company_invoice_no', 100)->nullable();
            $table->date('received_on');
            $table->foreignId('payable_id')->nullable()->constrained('payables')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agri_purchases');
        Schema::dropIfExists('agri_credit_sales');
        Schema::dropIfExists('agri_products');
        Schema::dropIfExists('agri_profiles');
        Schema::dropIfExists('agri_seasons');
    }
};
