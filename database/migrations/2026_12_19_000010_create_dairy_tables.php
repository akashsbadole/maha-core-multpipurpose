<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dairy_farmers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('party_id')->constrained('parties');
            $table->string('code', 30);
            $table->string('village', 120)->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'code']);
            $table->unique(['tenant_id', 'party_id']);
        });

        Schema::create('dairy_rate_charts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('label', 120)->nullable();
            $table->date('effective_from');
            $table->timestamps();

            $table->index(['tenant_id', 'effective_from']);
        });

        Schema::create('dairy_rate_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('chart_id')->constrained('dairy_rate_charts')->cascadeOnDelete();
            $table->decimal('fat_min', 5, 2);
            $table->decimal('fat_max', 5, 2);
            $table->decimal('snf_min', 5, 2)->nullable();
            $table->decimal('snf_max', 5, 2)->nullable();
            $table->unsignedBigInteger('rate_paise_per_litre');
            $table->timestamps();
        });

        Schema::create('dairy_collections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('farmer_party_id')->constrained('parties');
            $table->date('on_date');
            $table->string('session', 10); // morning | evening
            $table->decimal('litres', 8, 3);
            $table->decimal('fat_pct', 5, 2);
            $table->decimal('snf_pct', 5, 2);
            $table->unsignedBigInteger('rate_paise_per_litre')->default(0);
            $table->unsignedBigInteger('amount_paise')->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'farmer_party_id', 'on_date', 'session'], 'dairy_collections_uniq');
            $table->index(['tenant_id', 'on_date']);
        });

        Schema::create('dairy_cycles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('farmer_party_id')->constrained('parties');
            $table->date('from_on');
            $table->date('to_on');
            $table->unsignedBigInteger('gross_paise')->default(0);
            $table->unsignedBigInteger('net_payable_paise')->default(0);
            $table->foreignId('payable_id')->nullable()->constrained('payables')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'farmer_party_id', 'from_on']);
        });

        Schema::create('dairy_deductions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cycle_id')->constrained('dairy_cycles')->cascadeOnDelete();
            $table->string('kind', 30); // feed|advance|vet|other
            $table->string('label', 150)->nullable();
            $table->unsignedBigInteger('amount_paise')->default(0);
            $table->timestamps();
        });

        Schema::create('dairy_commodities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->timestamps();

            $table->unique(['tenant_id', 'name']);
        });

        Schema::create('dairy_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->date('on_date');
            $table->foreignId('commodity_id')->constrained('dairy_commodities')->cascadeOnDelete();
            $table->unsignedBigInteger('rate_paise_per_kg')->default(0);
            $table->unsignedBigInteger('hamali_paise_per_kg')->default(0);
            $table->decimal('commission_pct', 5, 2)->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'on_date', 'commodity_id']);
        });

        Schema::create('dairy_slips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('farmer_party_id')->constrained('parties');
            $table->foreignId('buyer_party_id')->nullable()->constrained('parties')->nullOnDelete();
            $table->foreignId('commodity_id')->constrained('dairy_commodities');
            $table->date('on_date');
            $table->decimal('gross_kg', 10, 3);
            $table->decimal('tare_kg', 10, 3)->default(0);
            $table->decimal('net_kg', 10, 3);
            $table->unsignedBigInteger('rate_paise_per_kg')->default(0);
            $table->unsignedBigInteger('amount_paise')->default(0);
            $table->unsignedBigInteger('hamali_paise')->default(0);
            $table->unsignedBigInteger('commission_paise')->default(0);
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'on_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dairy_slips');
        Schema::dropIfExists('dairy_rates');
        Schema::dropIfExists('dairy_commodities');
        Schema::dropIfExists('dairy_deductions');
        Schema::dropIfExists('dairy_cycles');
        Schema::dropIfExists('dairy_collections');
        Schema::dropIfExists('dairy_rate_lines');
        Schema::dropIfExists('dairy_rate_charts');
        Schema::dropIfExists('dairy_farmers');
    }
};
