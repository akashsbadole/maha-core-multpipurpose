<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_seed_markers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('entity', 80);
            $table->string('seed_key', 120);
            $table->string('ref_type', 80)->nullable();
            $table->unsignedBigInteger('ref_id')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'entity', 'seed_key']);
            $table->index(['tenant_id', 'entity']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_seed_markers');
    }
};