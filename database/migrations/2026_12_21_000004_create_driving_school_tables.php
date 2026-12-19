<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('driving_courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->unsignedSmallInteger('included_lessons');
            $table->unsignedSmallInteger('validity_days')->default(0);
            $table->unsignedBigInteger('price_paise');
            $table->decimal('gst_rate', 5, 2)->default(0);
            $table->string('sac_code', 8);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'active', 'name']);
        });

        Schema::create('driving_students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('party_id')->constrained('parties')->restrictOnDelete();
            $table->date('registered_on');
            $table->timestamps();

            $table->unique(['tenant_id', 'party_id']);
        });

        Schema::create('driving_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('driving_students')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('driving_courses')->restrictOnDelete();
            $table->foreignId('invoice_id')->unique()->constrained('invoices')->restrictOnDelete();
            $table->string('enrollment_key', 36);
            $table->date('enrolled_on');
            $table->date('ends_on')->nullable();
            $table->unsignedSmallInteger('included_lessons');
            $table->string('status', 16)->default('active');
            $table->timestamps();

            $table->index(['tenant_id', 'student_id', 'status']);
            $table->unique(['tenant_id', 'enrollment_key']);
        });

        Schema::create('driving_instructors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 120);
            $table->string('phone', 20)->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'user_id']);
            $table->index(['tenant_id', 'active', 'name']);
        });

        Schema::create('driving_vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('registration_number', 20);
            $table->string('description', 120)->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'registration_number']);
        });

        Schema::create('driving_lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enrollment_id')->constrained('driving_enrollments')->restrictOnDelete();
            $table->foreignId('instructor_id')->constrained('driving_instructors')->restrictOnDelete();
            $table->foreignId('vehicle_id')->constrained('driving_vehicles')->restrictOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('status', 16)->default('scheduled');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'starts_at', 'status']);
            $table->index(['tenant_id', 'instructor_id', 'starts_at', 'ends_at']);
            $table->index(['tenant_id', 'vehicle_id', 'starts_at', 'ends_at']);
        });

        Schema::create('driving_lesson_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->unique()->constrained('driving_lessons')->cascadeOnDelete();
            $table->string('status', 16);
            $table->foreignId('marked_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('marked_at');
            $table->timestamps();
        });

        Schema::create('driving_license_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('driving_students')->cascadeOnDelete();
            $table->string('kind', 16);
            $table->string('status', 16)->default('not_started');
            $table->date('target_on')->nullable();
            $table->date('completed_on')->nullable();
            $table->string('reference', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'student_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driving_license_milestones');
        Schema::dropIfExists('driving_lesson_attendances');
        Schema::dropIfExists('driving_lessons');
        Schema::dropIfExists('driving_vehicles');
        Schema::dropIfExists('driving_instructors');
        Schema::dropIfExists('driving_enrollments');
        Schema::dropIfExists('driving_students');
        Schema::dropIfExists('driving_courses');
    }
};
