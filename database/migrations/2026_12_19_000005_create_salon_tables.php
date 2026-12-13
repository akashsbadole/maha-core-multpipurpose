<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salon_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->unsignedInteger('duration_minutes')->default(0);
            $table->unsignedBigInteger('price_paise')->default(0);
            $table->decimal('gst_rate', 5, 2)->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'active']);
        });

        Schema::create('salon_staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('phone', 20)->nullable();
            $table->decimal('commission_pct', 5, 2)->default(0);
            $table->text('working_hours')->nullable();
            $table->timestamps();
        });

        Schema::create('salon_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('party_id')->constrained('parties');
            $table->string('name', 150);
            $table->unsignedInteger('total_sessions');
            $table->unsignedInteger('sessions_used')->default(0);
            $table->unsignedBigInteger('price_paise')->default(0);
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'party_id']);
        });

        Schema::create('salon_appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('party_id')->constrained('parties');
            $table->foreignId('staff_id')->nullable()->constrained('salon_staff')->nullOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('status', 15)->default('booked'); // booked|waiting|in_chair|done|no_show|cancelled
            $table->boolean('walkin')->default(false);
            $table->unsignedInteger('queue_seq')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'starts_at', 'status']);
            $table->index(['tenant_id', 'party_id', 'starts_at']);
        });

        Schema::create('salon_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('appointment_id')->constrained('salon_appointments')->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('salon_services')->nullOnDelete();
            $table->string('description', 255);
            $table->unsignedBigInteger('price_paise')->default(0);
            $table->decimal('gst_rate', 5, 2)->default(0);
            $table->foreignId('staff_id')->nullable()->constrained('salon_staff')->nullOnDelete();
            $table->foreignId('prepaid_package_id')->nullable()->constrained('salon_packages')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'appointment_id']);
            $table->index(['tenant_id', 'staff_id']);
        });

        Schema::create('salon_customer_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('party_id')->constrained('parties')->cascadeOnDelete();
            $table->text('body');
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'party_id']);
        });

        Schema::create('salon_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('earn_points_per_rupee')->default(1);
            $table->unsignedBigInteger('redeem_paise_per_point')->default(100);
            $table->timestamps();
        });

        Schema::create('salon_job_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('party_id')->constrained('parties');
            $table->string('item_desc', 255);
            $table->date('received_on');
            $table->unsignedBigInteger('estimate_paise')->default(0);
            $table->dateTime('approved_at')->nullable();
            $table->date('warranty_until')->nullable();
            $table->string('status', 15)->default('received'); // received|ready|delivered
            $table->date('delivered_on')->nullable();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'party_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salon_job_cards');
        Schema::dropIfExists('salon_settings');
        Schema::dropIfExists('salon_customer_notes');
        Schema::dropIfExists('salon_lines');
        Schema::dropIfExists('salon_appointments');
        Schema::dropIfExists('salon_packages');
        Schema::dropIfExists('salon_staff');
        Schema::dropIfExists('salon_services');
    }
};
