<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tailor_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('party_id')->constrained('parties');
            $table->string('garment_type', 20);
            $table->json('fields')->nullable();
            $table->text('design_notes')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'party_id', 'garment_type']);
        });

        Schema::create('tailor_workers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('phone', 20)->nullable();
            $table->unsignedBigInteger('piece_rate_paise')->default(0);
            $table->timestamps();
        });

        Schema::create('tailor_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('party_id')->constrained('parties');
            $table->string('garment_type', 20);
            $table->string('fabric_source', 10)->default('customer'); // customer | shop
            $table->date('delivery_on');
            $table->string('status', 12)->default('received'); // received|cutting|stitching|finishing|ready|delivered
            $table->decimal('rush_pct', 8, 2)->default(0);
            $table->foreignId('worker_id')->nullable()->constrained('tailor_workers')->nullOnDelete();
            $table->foreignId('original_order_id')->nullable()->constrained('tailor_orders')->nullOnDelete();
            $table->foreignId('profile_id')->nullable()->constrained('tailor_profiles')->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'status', 'delivery_on']);
            $table->index(['tenant_id', 'delivery_on']);
        });

        Schema::create('tailor_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('tailor_orders')->cascadeOnDelete();
            $table->string('garment_type', 20)->nullable();
            $table->string('description', 255);
            $table->unsignedBigInteger('charge_paise')->default(0);
            $table->foreignId('worker_id')->nullable()->constrained('tailor_workers')->nullOnDelete();
            $table->unsignedBigInteger('piece_rate_paise')->default(0);
            $table->date('completed_on')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'completed_on']);
            $table->index(['tenant_id', 'order_id']);
        });

        Schema::create('tailor_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('daily_capacity')->default(10);
            $table->timestamps();

            $table->unique(['tenant_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tailor_settings');
        Schema::dropIfExists('tailor_order_items');
        Schema::dropIfExists('tailor_orders');
        Schema::dropIfExists('tailor_workers');
        Schema::dropIfExists('tailor_profiles');
    }
};
