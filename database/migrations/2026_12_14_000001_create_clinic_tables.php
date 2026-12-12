<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('party_id')->unique()->constrained('parties'); // name, phone, address, and the fee ledger
            $table->unsignedSmallInteger('birth_year')->nullable();
            $table->string('sex', 10)->nullable();
            $table->text('allergies')->nullable();
            $table->timestamps();
        });

        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients');
            $table->date('appointment_date');
            $table->string('time', 5)->nullable();          // HH:MM, optional — most clinics run on tokens
            $table->unsignedInteger('token');
            $table->string('status', 10)->default('booked');
            $table->string('reason', 200)->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'appointment_date', 'token']);
            $table->index(['tenant_id', 'appointment_date', 'status']);
        });

        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients');
            $table->foreignId('appointment_id')->nullable()->constrained('appointments');
            $table->date('visited_on');
            $table->text('complaints')->nullable();
            $table->text('diagnosis')->nullable();
            $table->text('prescription')->nullable();
            $table->text('advice')->nullable();
            $table->date('follow_up_on')->nullable();
            $table->string('follow_up_status', 10)->nullable(); // pending | reminded | done
            $table->unsignedBigInteger('fee_paise')->default(0);
            $table->foreignId('invoice_id')->nullable()->constrained('invoices');
            $table->timestamps();

            $table->index(['tenant_id', 'patient_id', 'visited_on']);
            $table->index(['tenant_id', 'follow_up_status', 'follow_up_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visits');
        Schema::dropIfExists('appointments');
        Schema::dropIfExists('patients');
    }
};
