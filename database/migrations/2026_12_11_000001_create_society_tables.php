<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('wing', 10)->default('');   // '' when the society has no wings
            $table->string('number', 10);
            $table->decimal('area_sqft', 8, 2)->nullable();
            $table->foreignId('party_id')->nullable()->constrained('parties'); // the member billed for this flat
            $table->string('occupancy', 10)->default('owner');
            $table->timestamps();

            $table->unique(['tenant_id', 'wing', 'number']);
        });

        Schema::create('charge_heads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('calc_type', 10);                 // fixed | per_sqft
            $table->unsignedBigInteger('amount_paise');      // flat amount, or rate per sq ft
            $table->decimal('gst_rate', 5, 2)->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('bill_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('period', 7);
            $table->unsignedInteger('created_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->unsignedBigInteger('total_paise')->default(0);
            $table->timestamps();

            $table->index(['tenant_id', 'period']);
        });

        Schema::create('maintenance_bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bill_run_id')->constrained('bill_runs')->cascadeOnDelete();
            $table->foreignId('flat_id')->constrained('flats');
            $table->foreignId('invoice_id')->constrained('invoices');
            $table->string('period', 7);
            $table->timestamps();

            // Database-level guarantee: a flat is billed at most once per period.
            $table->unique(['tenant_id', 'flat_id', 'period']);
        });

        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('flat_id')->nullable()->constrained('flats');
            $table->string('category', 20)->default('other');
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('status', 15)->default('open');
            $table->text('resolution_note')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
        });

        Schema::create('notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('title', 150);
            $table->text('body');
            $table->date('posted_on');
            $table->boolean('pinned')->default(false);
            $table->timestamps();

            $table->index(['tenant_id', 'posted_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notices');
        Schema::dropIfExists('complaints');
        Schema::dropIfExists('maintenance_bills');
        Schema::dropIfExists('bill_runs');
        Schema::dropIfExists('charge_heads');
        Schema::dropIfExists('flats');
    }
};
