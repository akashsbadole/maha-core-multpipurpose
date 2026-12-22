<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['tenant_id', 'is_active', 'sort_order']);
        });

        Schema::create('doctors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('name', 150);
            $table->string('specialization', 150)->nullable();
            $table->string('qualification', 150)->nullable();
            $table->string('registration_no', 80)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('email', 190)->nullable();
            $table->unsignedSmallInteger('experience_years')->nullable();
            $table->unsignedBigInteger('consultation_fee_paise')->default(0);
            $table->text('bio')->nullable();
            $table->string('availability', 255)->nullable();
            $table->string('photo_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['tenant_id', 'is_active', 'sort_order']);
            $table->index(['tenant_id', 'department_id']);
        });

        Schema::create('clinic_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price_paise')->default(0);
            $table->decimal('gst_rate', 5, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['tenant_id', 'is_active', 'sort_order']);
            $table->index(['tenant_id', 'department_id']);
        });

        Schema::table('patients', function (Blueprint $table) {
            $table->string('blood_group', 8)->nullable()->after('sex');
            $table->string('emergency_contact_name', 120)->nullable()->after('allergies');
            $table->string('emergency_contact_phone', 20)->nullable()->after('emergency_contact_name');
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->foreignId('doctor_id')->nullable()->after('patient_id')->constrained('doctors')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->after('doctor_id')->constrained('departments')->nullOnDelete();
        });

        Schema::table('visits', function (Blueprint $table) {
            $table->foreignId('doctor_id')->nullable()->after('patient_id')->constrained('doctors')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->after('doctor_id')->constrained('departments')->nullOnDelete();
            $table->unsignedBigInteger('consultation_fee_paise')->default(0)->after('fee_paise');
        });

        Schema::create('visit_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('visit_id')->constrained('visits')->cascadeOnDelete();
            $table->foreignId('clinic_service_id')->nullable()->constrained('clinic_services')->nullOnDelete();
            $table->string('name', 150);
            $table->unsignedBigInteger('price_paise')->default(0);
            $table->unsignedInteger('qty')->default(1);
            $table->decimal('gst_rate', 5, 2)->default(0);
            $table->timestamps();

            $table->index(['tenant_id', 'visit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visit_services');
        Schema::table('visits', function (Blueprint $table) {
            $table->dropConstrainedForeignId('doctor_id');
            $table->dropConstrainedForeignId('department_id');
            $table->dropColumn('consultation_fee_paise');
        });
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('doctor_id');
            $table->dropConstrainedForeignId('department_id');
        });
        Schema::table('patients', function (Blueprint $table) {
            $table->dropColumn(['blood_group', 'emergency_contact_name', 'emergency_contact_phone']);
        });
        Schema::dropIfExists('clinic_services');
        Schema::dropIfExists('doctors');
        Schema::dropIfExists('departments');
    }
};
