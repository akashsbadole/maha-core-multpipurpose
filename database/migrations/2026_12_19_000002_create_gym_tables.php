<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gym_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->unsignedSmallInteger('duration_months');
            $table->unsignedBigInteger('price_paise');
            $table->unsignedBigInteger('joining_fee_paise')->default(0);
            $table->decimal('gst_rate', 5, 2)->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'active']);
        });

        Schema::create('gym_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('party_id')->constrained('parties');
            $table->foreignId('plan_id')->constrained('gym_plans');
            $table->unsignedBigInteger('price_paise');        // snapshot of the plan price at join / last renewal
            $table->unsignedBigInteger('joining_fee_paise');  // snapshot of the joining fee at join
            $table->decimal('gst_rate', 5, 2)->default(0);    // snapshot
            $table->date('start_on');
            $table->date('end_on');
            $table->unsignedInteger('frozen_days_total')->default(0);
            $table->foreignId('invoice_id')->nullable()->constrained('invoices'); // most recent membership invoice
            $table->timestamps();

            $table->index(['tenant_id', 'party_id']);
            $table->index(['tenant_id', 'plan_id']);
            $table->index(['tenant_id', 'end_on']);
        });

        Schema::create('gym_freezes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('membership_id')->constrained('gym_memberships')->cascadeOnDelete();
            $table->date('from_on');
            $table->unsignedInteger('days');
            $table->timestamps();

            $table->index(['tenant_id', 'membership_id']);
        });

        Schema::create('gym_checkins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('membership_id')->constrained('gym_memberships')->cascadeOnDelete();
            $table->dateTime('checked_in_at');
            $table->date('checked_in_on'); // date(checked_in_at), stored so the unique index is portable
            $table->timestamps();

            // Database-level guarantee: at most one check-in per membership per day.
            $table->unique(['tenant_id', 'membership_id', 'checked_in_on']);
            $table->index(['tenant_id', 'checked_in_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gym_checkins');
        Schema::dropIfExists('gym_freezes');
        Schema::dropIfExists('gym_memberships');
        Schema::dropIfExists('gym_plans');
    }
};
