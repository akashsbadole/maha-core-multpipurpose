<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transport_vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('registration', 20);
            $table->string('kind', 80)->nullable();
            $table->date('insurance_on')->nullable();
            $table->date('fitness_on')->nullable();
            $table->date('permit_on')->nullable();
            $table->date('puc_on')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'registration']);
        });

        Schema::create('transport_drivers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('phone', 20);
            $table->string('licence_no', 50)->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'name']);
        });

        Schema::create('transport_trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained('transport_vehicles');
            $table->foreignId('driver_id')->nullable()->constrained('transport_drivers')->nullOnDelete();
            $table->date('started_on');
            $table->string('status', 15)->default('loading'); // loading | in_transit | empty | completed
            $table->string('route_note', 255)->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'started_on']);
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('transport_lr_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('fy', 10);
            $table->unsignedInteger('last')->default(0);

            $table->unique(['tenant_id', 'fy']);
        });

        Schema::create('transport_lrs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('number', 30);
            $table->date('lr_date');
            $table->foreignId('trip_id')->nullable()->constrained('transport_trips')->nullOnDelete();
            $table->foreignId('consignor_party_id')->constrained('parties');
            $table->string('consignee_name', 150);
            $table->foreignId('consignee_party_id')->nullable()->constrained('parties')->nullOnDelete();
            $table->string('from_place', 100);
            $table->string('to_place', 100);
            $table->string('goods_desc', 255);
            $table->unsignedInteger('packages')->default(0);
            $table->decimal('weight_kg', 10, 3)->default(0);
            $table->unsignedBigInteger('freight_paise')->default(0);
            $table->string('freight_type', 15); // paid | to_pay | to_be_billed
            $table->unsignedBigInteger('loading_paise')->default(0);
            $table->unsignedBigInteger('detention_paise')->default(0);
            $table->date('delivered_on')->nullable();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'number']);
            $table->index(['tenant_id', 'lr_date']);
            $table->index(['tenant_id', 'freight_type', 'delivered_on']);
            $table->index(['tenant_id', 'consignor_party_id', 'freight_type']);
        });

        Schema::create('transport_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('trip_id')->constrained('transport_trips')->cascadeOnDelete();
            $table->string('kind', 15); // diesel | toll | other | loading
            $table->string('label', 150);
            $table->unsignedBigInteger('amount_paise');
            $table->date('spent_on');
            $table->foreignId('payable_id')->nullable()->constrained('payables')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'trip_id', 'spent_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_expenses');
        Schema::dropIfExists('transport_lrs');
        Schema::dropIfExists('transport_lr_sequences');
        Schema::dropIfExists('transport_trips');
        Schema::dropIfExists('transport_drivers');
        Schema::dropIfExists('transport_vehicles');
    }
};
