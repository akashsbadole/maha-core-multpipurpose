<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('broker_leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('phone', 20);
            $table->string('source', 100)->nullable();
            $table->string('intent', 10)->default('buy'); // buy | rent
            $table->unsignedBigInteger('budget_min_paise')->nullable();
            $table->unsignedBigInteger('budget_max_paise')->nullable();
            $table->string('locality', 120)->nullable();
            $table->string('bhk', 20)->nullable();
            $table->text('notes')->nullable();
            $table->string('stage', 20)->default('new'); // new|contacted|visit_scheduled|visited|negotiation|closed|lost
            $table->string('lost_reason', 200)->nullable();
            $table->date('next_follow_up_on')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'stage', 'next_follow_up_on']);
            $table->index(['tenant_id', 'phone']);
        });

        Schema::create('broker_properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('owner_name', 120);
            $table->string('owner_phone', 20)->nullable();
            $table->string('title', 200);
            $table->string('locality', 120)->nullable();
            $table->string('bhk', 20)->nullable();
            $table->decimal('size_sqft', 10, 2)->nullable();
            $table->unsignedBigInteger('price_paise')->default(0);
            $table->string('kind', 10)->default('sale'); // sale | rent
            $table->string('photo_url', 500)->nullable();
            $table->string('status', 20)->default('available'); // available|under_offer|closed
            $table->timestamps();

            $table->index(['tenant_id', 'status', 'kind']);
        });

        Schema::create('broker_lead_properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lead_id')->constrained('broker_leads')->cascadeOnDelete();
            $table->foreignId('property_id')->constrained('broker_properties')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'lead_id', 'property_id']);
        });

        Schema::create('broker_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lead_id')->constrained('broker_leads')->cascadeOnDelete();
            $table->foreignId('property_id')->constrained('broker_properties')->cascadeOnDelete();
            $table->dateTime('scheduled_at');
            $table->dateTime('visited_at')->nullable();
            $table->text('feedback')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'scheduled_at']);
        });

        Schema::create('broker_deals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lead_id')->constrained('broker_leads');
            $table->foreignId('property_id')->nullable()->constrained('broker_properties')->nullOnDelete();
            $table->foreignId('party_id')->constrained('parties'); // who pays commission
            $table->decimal('commission_pct', 8, 2)->default(0);
            $table->unsignedBigInteger('commission_paise')->default(0);
            $table->date('due_on')->nullable();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('broker_deals');
        Schema::dropIfExists('broker_visits');
        Schema::dropIfExists('broker_lead_properties');
        Schema::dropIfExists('broker_properties');
        Schema::dropIfExists('broker_leads');
    }
};
