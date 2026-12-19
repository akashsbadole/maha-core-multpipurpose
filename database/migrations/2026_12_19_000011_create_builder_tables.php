<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('builder_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 200);
            $table->foreignId('client_party_id')->nullable()->constrained('parties')->nullOnDelete();
            $table->unsignedBigInteger('contract_paise')->default(0);
            $table->timestamps();

            $table->index(['tenant_id', 'name']);
        });

        Schema::create('builder_budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained('builder_projects')->cascadeOnDelete();
            $table->string('head', 30); // material|labour|subcontractor|machinery
            $table->unsignedBigInteger('budget_paise')->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'project_id', 'head']);
        });

        Schema::create('builder_workers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('phone', 20)->nullable();
            $table->unsignedBigInteger('default_rate_paise')->default(0);
            $table->timestamps();
        });

        Schema::create('builder_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained('builder_projects')->cascadeOnDelete();
            $table->string('head', 30);
            $table->foreignId('vendor_party_id')->nullable()->constrained('parties')->nullOnDelete();
            $table->string('label', 255);
            $table->unsignedBigInteger('amount_paise')->default(0);
            $table->date('spent_on');
            $table->foreignId('payable_id')->nullable()->constrained('payables')->nullOnDelete();
            $table->string('bill_photo_path', 500)->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'project_id', 'head']);
        });

        Schema::create('builder_attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('worker_id')->constrained('builder_workers')->cascadeOnDelete();
            $table->foreignId('project_id')->constrained('builder_projects')->cascadeOnDelete();
            $table->date('on_date');
            $table->string('kind', 10)->default('day'); // day|piece
            $table->decimal('qty', 10, 3)->default(1);
            $table->unsignedBigInteger('rate_paise')->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'worker_id', 'project_id', 'on_date'], 'builder_attendance_uniq');
        });

        Schema::create('builder_stock_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained('builder_projects')->cascadeOnDelete();
            $table->string('item_name', 120);
            $table->string('direction', 10); // in|out
            $table->decimal('qty', 12, 3);
            $table->string('unit', 30)->nullable();
            $table->date('on_date');
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'project_id', 'item_name']);
        });

        Schema::create('builder_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained('builder_projects')->cascadeOnDelete();
            $table->string('label', 255);
            $table->unsignedBigInteger('amount_paise')->default(0);
            $table->date('due_on')->nullable();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('builder_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained('builder_projects')->cascadeOnDelete();
            $table->date('on_date');
            $table->text('notes')->nullable();
            $table->json('photo_paths')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'project_id', 'on_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('builder_reports');
        Schema::dropIfExists('builder_milestones');
        Schema::dropIfExists('builder_stock_entries');
        Schema::dropIfExists('builder_attendance');
        Schema::dropIfExists('builder_expenses');
        Schema::dropIfExists('builder_workers');
        Schema::dropIfExists('builder_budgets');
        Schema::dropIfExists('builder_projects');
    }
};
