<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events_resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('kind', 20); // hall | lawn | room
            $table->unsignedInteger('capacity')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'active']);
        });

        // Bookings are created before quotes in this migration so quotes can
        // carry a real FK to bookings; bookings.quote_id is a plain nullable
        // index (the circular FK bookings <-> quotes is avoided on purpose).
        Schema::create('events_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('party_id')->constrained('parties');
            $table->foreignId('resource_id')->constrained('events_resources');
            $table->unsignedBigInteger('quote_id')->nullable();
            $table->string('title', 200);
            $table->string('event_kind', 60)->nullable();
            $table->date('date_from');
            $table->date('date_to');
            $table->string('slot', 20)->default('full_day'); // morning | evening | full_day
            $table->string('stage', 20)->default('enquiry'); // enquiry|tentative|confirmed|completed|cancelled
            $table->date('hold_expires_on')->nullable();
            $table->unsignedBigInteger('deposit_paise')->default(0);
            $table->unsignedBigInteger('deposit_received_paise')->default(0);
            $table->decimal('retained_pct', 5, 2)->default(0);
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'resource_id', 'stage', 'date_from']);
            $table->index(['tenant_id', 'date_from', 'stage']);
            $table->index('quote_id');
        });

        Schema::create('events_quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('events_bookings')->nullOnDelete();
            $table->string('status', 20)->default('draft'); // draft | sent | accepted
            $table->timestamps();

            $table->index(['tenant_id', 'booking_id', 'status']);
        });

        Schema::create('events_quote_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('quote_id')->constrained('events_quotes')->cascadeOnDelete();
            $table->string('description', 255);
            $table->decimal('qty', 12, 3);
            $table->unsignedBigInteger('rate_paise');
            $table->string('gst_rate', 10)->default('0');
            $table->timestamps();

            $table->index(['tenant_id', 'quote_id']);
        });

        Schema::create('events_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained('events_bookings')->cascadeOnDelete();
            $table->date('due_on');
            $table->unsignedBigInteger('amount_paise');
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->string('label', 200)->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'booking_id', 'due_on']);
        });

        Schema::create('events_auspicious_dates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->date('on_date');
            $table->string('label', 120)->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'on_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events_auspicious_dates');
        Schema::dropIfExists('events_schedules');
        Schema::dropIfExists('events_quote_lines');
        Schema::dropIfExists('events_quotes');
        Schema::dropIfExists('events_bookings');
        Schema::dropIfExists('events_resources');
    }
};
