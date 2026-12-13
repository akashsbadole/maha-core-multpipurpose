<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coaching_teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('phone', 20)->nullable();
            $table->string('pay_type', 20)->default('salary'); // salary | per_lecture
            $table->unsignedBigInteger('pay_paise')->default(0); // monthly salary, or per-lecture rate
            $table->timestamps();
        });

        Schema::create('coaching_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->unsignedBigInteger('fee_paise')->default(0); // monthly fee
            $table->string('timing', 100)->nullable();
            $table->foreignId('teacher_id')->nullable()->constrained('coaching_teachers')->nullOnDelete();
            $table->decimal('gst_rate', 5, 2)->default(0);
            $table->timestamps();

            $table->index(['tenant_id', 'name']);
        });

        Schema::create('coaching_students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('party_id')->constrained('parties'); // guardian billed for this student
            $table->string('name', 120);
            $table->string('phone', 20)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('class_name', 50)->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'party_id']);
            $table->index(['tenant_id', 'name']);
        });

        Schema::create('coaching_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('coaching_students')->cascadeOnDelete();
            $table->foreignId('batch_id')->constrained('coaching_batches')->cascadeOnDelete();
            $table->date('joined_on');
            $table->date('ended_on')->nullable();
            $table->unsignedBigInteger('discount_paise')->default(0); // scholarship / sibling discount per month
            $table->unsignedSmallInteger('fee_due_day')->nullable(); // day of month fees are due, e.g. 10
            $table->timestamps();

            $table->index(['tenant_id', 'batch_id']);
            $table->index(['tenant_id', 'student_id']);
            $table->index(['tenant_id', 'joined_on', 'ended_on']);
        });

        Schema::create('coaching_bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('party_id')->constrained('parties'); // guardian
            $table->string('period', 7); // Y-m
            $table->foreignId('invoice_id')->constrained('invoices');
            $table->timestamps();

            // Database-level guarantee: a guardian is billed at most once per period.
            $table->unique(['tenant_id', 'party_id', 'period']);
        });

        Schema::create('coaching_attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('coaching_students')->cascadeOnDelete();
            $table->foreignId('batch_id')->constrained('coaching_batches')->cascadeOnDelete();
            $table->date('on_date');
            $table->boolean('present')->default(false);
            $table->timestamps();

            $table->unique(['tenant_id', 'student_id', 'on_date']);
            $table->index(['tenant_id', 'batch_id', 'on_date']);
        });

        Schema::create('coaching_tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('batch_id')->constrained('coaching_batches')->cascadeOnDelete();
            $table->string('name', 150);
            $table->date('on_date');
            $table->decimal('max_marks', 6, 2);
            $table->timestamps();

            $table->index(['tenant_id', 'batch_id', 'on_date']);
        });

        Schema::create('coaching_test_marks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('test_id')->constrained('coaching_tests')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('coaching_students')->cascadeOnDelete();
            $table->decimal('marks_obtained', 6, 2);
            $table->timestamps();

            $table->unique(['tenant_id', 'test_id', 'student_id']);
        });

        Schema::create('coaching_lectures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('coaching_teachers')->cascadeOnDelete();
            $table->foreignId('batch_id')->constrained('coaching_batches')->cascadeOnDelete();
            $table->date('on_date');
            $table->timestamps();

            $table->index(['tenant_id', 'teacher_id', 'on_date']);
            $table->index(['tenant_id', 'batch_id', 'on_date']);
        });

        Schema::create('coaching_enquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('phone', 20)->nullable();
            $table->string('class_name', 50)->nullable();
            $table->string('source', 100)->nullable();
            $table->string('status', 20)->default('new');
            $table->date('follow_up_on')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status', 'follow_up_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coaching_enquiries');
        Schema::dropIfExists('coaching_lectures');
        Schema::dropIfExists('coaching_test_marks');
        Schema::dropIfExists('coaching_tests');
        Schema::dropIfExists('coaching_attendance');
        Schema::dropIfExists('coaching_bills');
        Schema::dropIfExists('coaching_enrollments');
        Schema::dropIfExists('coaching_students');
        Schema::dropIfExists('coaching_batches');
        Schema::dropIfExists('coaching_teachers');
    }
};
