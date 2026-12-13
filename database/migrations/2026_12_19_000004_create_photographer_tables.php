<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('photo_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->unsignedBigInteger('price_paise')->default(0);
            $table->text('includes')->nullable();
            $table->decimal('gst_rate', 5, 2)->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'active']);
        });

        Schema::create('photo_crew', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('phone', 30)->nullable();
            $table->string('role_note', 120)->nullable();
            $table->timestamps();
        });

        Schema::create('photo_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('party_id')->constrained('parties');
            $table->foreignId('package_id')->nullable()->constrained('photo_packages')->nullOnDelete();
            $table->string('event_kind', 20)->default('other'); // wedding|pre_wedding|birthday|other
            $table->date('event_on');
            $table->time('time_from')->nullable();
            $table->time('time_to')->nullable();
            $table->string('venue', 255)->nullable();
            $table->string('stage', 20)->default('enquiry'); // enquiry|confirmed|delivered|cancelled
            $table->string('gallery_url', 500)->nullable();
            $table->string('approval_status', 100)->nullable();
            $table->text('revision_notes')->nullable();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'event_on']);
            $table->index(['tenant_id', 'stage']);
            $table->index(['tenant_id', 'party_id']);
        });

        Schema::create('photo_quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained('photo_bookings')->cascadeOnDelete();
            $table->string('status', 20)->default('draft'); // draft|sent|accepted
            $table->timestamps();

            $table->index(['tenant_id', 'booking_id']);
        });

        Schema::create('photo_quote_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('quote_id')->constrained('photo_quotes')->cascadeOnDelete();
            $table->string('description', 255);
            $table->decimal('qty', 10, 3)->default(1);
            $table->unsignedBigInteger('rate_paise');
            $table->decimal('gst_rate', 5, 2)->default(0);
            $table->timestamps();

            $table->index(['tenant_id', 'quote_id']);
        });

        Schema::create('photo_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained('photo_bookings')->cascadeOnDelete();
            $table->foreignId('crew_id')->constrained('photo_crew')->cascadeOnDelete();
            $table->string('role', 80);
            $table->unsignedBigInteger('payout_paise')->default(0);
            $table->timestamps();

            $table->index(['tenant_id', 'booking_id']);
            $table->index(['tenant_id', 'crew_id']);
        });

        Schema::create('photo_deliverables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained('photo_bookings')->cascadeOnDelete();
            $table->string('stage', 30); // shortlist|edit|album_design|client_approval|print|delivered
            $table->date('due_on')->nullable();
            $table->date('done_on')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->unique(['booking_id', 'stage']);
            $table->index(['tenant_id', 'due_on']);
        });

        Schema::create('photo_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained('photo_bookings')->cascadeOnDelete();
            $table->string('label', 255);
            $table->unsignedBigInteger('amount_paise');
            $table->foreignId('payable_id')->nullable()->constrained('payables')->nullOnDelete();
            $table->date('spent_on');
            $table->timestamps();

            $table->index(['tenant_id', 'booking_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('photo_expenses');
        Schema::dropIfExists('photo_deliverables');
        Schema::dropIfExists('photo_assignments');
        Schema::dropIfExists('photo_quote_lines');
        Schema::dropIfExists('photo_quotes');
        Schema::dropIfExists('photo_bookings');
        Schema::dropIfExists('photo_crew');
        Schema::dropIfExists('photo_packages');
    }
};
