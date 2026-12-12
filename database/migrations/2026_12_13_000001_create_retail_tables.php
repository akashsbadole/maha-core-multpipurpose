<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('retail_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('unit', 15)->default('pcs');
            $table->unsignedBigInteger('rate_paise');
            $table->decimal('gst_rate', 5, 2)->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'name']);
        });

        Schema::create('promises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('party_id')->constrained('parties');
            $table->date('promised_on');
            $table->string('note', 200)->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'party_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promises');
        Schema::dropIfExists('retail_items');
    }
};
