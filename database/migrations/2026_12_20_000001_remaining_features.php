<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---------- Core: credit notes ----------
        Schema::create('credit_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->constrained('invoices');
            $table->string('number', 30);
            $table->date('issue_date');
            $table->unsignedBigInteger('amount_paise');
            $table->string('reason', 255)->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'number']);
            $table->index(['tenant_id', 'invoice_id']);
        });

        Schema::create('credit_note_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('fy', 20);
            $table->unsignedInteger('last')->default(0);

            $table->unique(['tenant_id', 'fy']);
        });

        // ---------- Coaching ----------
        Schema::create('coaching_notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained('coaching_batches')->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('body');
            $table->date('on_date');
            $table->timestamps();
        });

        Schema::create('coaching_homework', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('batch_id')->constrained('coaching_batches')->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->date('due_on')->nullable();
            $table->timestamps();
        });

        // ---------- Gym ----------
        Schema::table('gym_memberships', function (Blueprint $table) {
            $table->foreignId('referred_by_party_id')->nullable()->after('invoice_id')->constrained('parties')->nullOnDelete();
            $table->string('trainer_name', 120)->nullable()->after('referred_by_party_id');
        });

        Schema::create('gym_pt_packs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('party_id')->constrained('parties');
            $table->string('name', 150);
            $table->unsignedInteger('total_sessions');
            $table->unsignedInteger('sessions_used')->default(0);
            $table->unsignedBigInteger('price_paise')->default(0);
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->string('trainer_name', 120)->nullable();
            $table->timestamps();
        });

        Schema::create('gym_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('schedule_text', 200)->nullable();
            $table->unsignedInteger('capacity')->default(20);
            $table->timestamps();
        });

        Schema::create('gym_class_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('gym_classes')->cascadeOnDelete();
            $table->foreignId('membership_id')->constrained('gym_memberships')->cascadeOnDelete();
            $table->date('on_date');
            $table->timestamps();

            $table->unique(['tenant_id', 'class_id', 'membership_id', 'on_date'], 'gym_class_bookings_uniq');
        });

        Schema::create('gym_measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('membership_id')->constrained('gym_memberships')->cascadeOnDelete();
            $table->date('on_date');
            $table->decimal('weight_kg', 6, 2)->nullable();
            $table->decimal('height_cm', 6, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // ---------- Events ----------
        Schema::create('events_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('kind', 30)->default('catering'); // catering|decor|hall
            $table->unsignedBigInteger('price_paise')->default(0); // per plate for catering
            $table->text('includes')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('events_vendor_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained('events_bookings')->cascadeOnDelete();
            $table->foreignId('vendor_party_id')->constrained('parties');
            $table->string('label', 255);
            $table->unsignedBigInteger('amount_paise');
            $table->date('paid_on');
            $table->foreignId('payable_id')->nullable()->constrained('payables')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('events_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained('events_bookings')->cascadeOnDelete();
            $table->string('label', 255);
            $table->boolean('done')->default(false);
            $table->dateTime('done_at')->nullable();
            $table->timestamps();
        });

        // ---------- Photographer ----------
        Schema::create('photo_gear', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('status', 20)->default('available'); // available|issued|maintenance
            $table->foreignId('assigned_booking_id')->nullable()->constrained('photo_bookings')->nullOnDelete();
            $table->string('note', 255)->nullable();
            $table->timestamps();
        });

        // ---------- Salon ----------
        Schema::create('salon_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->unsignedBigInteger('price_paise')->default(0);
            $table->decimal('gst_rate', 5, 2)->default(0);
            $table->decimal('qty_in_stock', 12, 3)->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::table('salon_lines', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable()->after('service_id')->constrained('salon_products')->nullOnDelete();
            $table->decimal('qty', 10, 3)->default(1)->after('product_id');
        });

        Schema::table('salon_settings', function (Blueprint $table) {
            $table->string('review_url', 500)->nullable();
        });

        // ---------- Tailor ----------
        Schema::create('tailor_fabrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->decimal('qty_meters', 12, 3)->default(0);
            $table->unsignedBigInteger('rate_paise_per_meter')->default(0);
            $table->timestamps();
        });

        Schema::table('tailor_orders', function (Blueprint $table) {
            $table->date('trial_on')->nullable()->after('delivery_on');
            $table->string('order_type', 20)->default('standard')->after('trial_on'); // standard|readymade|rental
            $table->unsignedBigInteger('deposit_paise')->default(0)->after('order_type');
        });

        Schema::table('tailor_order_items', function (Blueprint $table) {
            $table->foreignId('fabric_id')->nullable()->after('garment_type')->constrained('tailor_fabrics')->nullOnDelete();
            $table->decimal('fabric_meters', 10, 3)->nullable()->after('fabric_id');
        });

        // ---------- Transport ----------
        Schema::table('transport_lrs', function (Blueprint $table) {
            $table->string('eway_bill_no', 50)->nullable()->after('number');
            $table->string('pod_photo_path', 500)->nullable()->after('eway_bill_no');
        });

        Schema::table('transport_trips', function (Blueprint $table) {
            $table->decimal('distance_km', 10, 2)->nullable()->after('route_note');
            $table->decimal('fuel_litres', 10, 3)->nullable()->after('distance_km');
        });

        Schema::create('transport_vehicle_maintenance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained('transport_vehicles')->cascadeOnDelete();
            $table->date('on_date');
            $table->string('kind', 20)->default('service'); // service|tyre|repair|other
            $table->string('label', 255);
            $table->unsignedBigInteger('cost_paise')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // ---------- Broker ----------
        Schema::table('broker_leads', function (Blueprint $table) {
            $table->string('assigned_agent', 120)->nullable()->after('source');
        });

        Schema::create('broker_rentals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained('broker_properties');
            $table->foreignId('tenant_party_id')->constrained('parties');
            $table->unsignedBigInteger('monthly_rent_paise')->default(0);
            $table->unsignedSmallInteger('due_day')->default(5);
            $table->date('starts_on')->nullable();
            $table->date('last_paid_on')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        // ---------- Agri ----------
        Schema::create('agri_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_party_id')->constrained('parties');
            $table->foreignId('season_id')->nullable()->constrained('agri_seasons')->nullOnDelete();
            $table->string('category', 30)->nullable();
            $table->decimal('target_qty', 12, 3)->nullable();
            $table->unsignedBigInteger('target_amount_paise')->nullable();
            $table->text('scheme_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('agri_advisories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('body');
            $table->date('on_date');
            $table->string('village', 120)->nullable();
            $table->timestamps();
        });

        // ---------- Dairy ----------
        Schema::table('dairy_cycles', function (Blueprint $table) {
            $table->decimal('bonus_pct', 5, 2)->default(0)->after('net_payable_paise');
            $table->unsignedBigInteger('bonus_paise')->default(0)->after('bonus_pct');
        });

        Schema::create('dairy_share_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('farmer_party_id')->constrained('parties');
            $table->string('kind', 20); // buy|dividend|withdraw
            $table->unsignedBigInteger('amount_paise');
            $table->date('on_date');
            $table->string('note', 255)->nullable();
            $table->timestamps();
        });

        // ---------- Builder ----------
        Schema::create('builder_boq_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained('builder_projects')->cascadeOnDelete();
            $table->string('description', 255);
            $table->string('unit', 30)->nullable();
            $table->decimal('qty', 12, 3)->default(0);
            $table->unsignedBigInteger('rate_paise')->default(0);
            $table->string('head', 30)->default('material');
            $table->timestamps();
        });

        Schema::create('builder_running_bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('milestone_id')->constrained('builder_milestones')->cascadeOnDelete();
            $table->date('on_date');
            $table->decimal('qty_done', 12, 3)->default(0);
            $table->unsignedBigInteger('amount_paise')->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('builder_milestones', function (Blueprint $table) {
            $table->decimal('tds_pct', 5, 2)->default(0)->after('amount_paise');
            $table->unsignedBigInteger('tds_paise')->default(0)->after('tds_pct');
        });
    }

    public function down(): void
    {
        Schema::table('builder_milestones', function (Blueprint $table) {
            $table->dropColumn(['tds_pct', 'tds_paise']);
        });
        Schema::dropIfExists('builder_running_bills');
        Schema::dropIfExists('builder_boq_items');
        Schema::dropIfExists('dairy_share_ledger');
        Schema::table('dairy_cycles', function (Blueprint $table) {
            $table->dropColumn(['bonus_pct', 'bonus_paise']);
        });
        Schema::dropIfExists('agri_advisories');
        Schema::dropIfExists('agri_targets');
        Schema::dropIfExists('broker_rentals');
        Schema::table('broker_leads', function (Blueprint $table) {
            $table->dropColumn('assigned_agent');
        });
        Schema::dropIfExists('transport_vehicle_maintenance');
        Schema::table('transport_trips', function (Blueprint $table) {
            $table->dropColumn(['distance_km', 'fuel_litres']);
        });
        Schema::table('transport_lrs', function (Blueprint $table) {
            $table->dropColumn(['eway_bill_no', 'pod_photo_path']);
        });
        Schema::table('tailor_order_items', function (Blueprint $table) {
            $table->dropForeign(['fabric_id']);
            $table->dropColumn(['fabric_id', 'fabric_meters']);
        });
        Schema::table('tailor_orders', function (Blueprint $table) {
            $table->dropColumn(['trial_on', 'order_type', 'deposit_paise']);
        });
        Schema::dropIfExists('tailor_fabrics');
        Schema::table('salon_settings', function (Blueprint $table) {
            $table->dropColumn('review_url');
        });
        Schema::table('salon_lines', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->dropColumn(['product_id', 'qty']);
        });
        Schema::dropIfExists('salon_products');
        Schema::dropIfExists('photo_gear');
        Schema::dropIfExists('events_checklist_items');
        Schema::dropIfExists('events_vendor_payments');
        Schema::dropIfExists('events_packages');
        Schema::dropIfExists('gym_measurements');
        Schema::dropIfExists('gym_class_bookings');
        Schema::dropIfExists('gym_classes');
        Schema::dropIfExists('gym_pt_packs');
        Schema::table('gym_memberships', function (Blueprint $table) {
            $table->dropForeign(['referred_by_party_id']);
            $table->dropColumn(['referred_by_party_id', 'trainer_name']);
        });
        Schema::dropIfExists('coaching_homework');
        Schema::dropIfExists('coaching_notices');
        Schema::dropIfExists('credit_note_sequences');
        Schema::dropIfExists('credit_notes');
    }
};
