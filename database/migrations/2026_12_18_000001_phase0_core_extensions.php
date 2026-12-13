<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parties', function (Blueprint $table) {
            $table->date('birth_date')->nullable()->after('gstin');
        });

        // Signed money adjustments on invoices (discount, write-off, cancellation retention).
        Schema::create('invoice_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->bigInteger('amount_paise'); // signed: negative = discount/write-off
            $table->string('reason', 40);
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'invoice_id']);
        });

        // Money out: we owe a Party or a module person (worker/driver/etc).
        Schema::create('payables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('payee_type', 100);
            $table->unsignedBigInteger('payee_id');
            $table->string('source_type', 100)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->unsignedBigInteger('amount_paise');
            $table->unsignedBigInteger('paid_paise')->default(0);
            $table->date('due_on')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'payee_type', 'payee_id']);
            $table->index(['tenant_id', 'due_on']);
            $table->index(['tenant_id', 'source_type', 'source_id']);
        });

        Schema::create('payable_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('payee_type', 100);
            $table->unsignedBigInteger('payee_id');
            $table->string('kind', 20)->default('payable'); // payable | refund (Party advance refund)
            $table->unsignedBigInteger('amount_paise');
            $table->string('method', 20);
            $table->date('paid_on');
            $table->string('reference', 100)->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'payee_type', 'payee_id', 'kind']);
        });

        Schema::create('payable_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payable_payment_id')->constrained('payable_payments')->cascadeOnDelete();
            $table->foreignId('payable_id')->constrained('payables')->cascadeOnDelete();
            $table->unsignedBigInteger('amount_paise');
            $table->timestamps();
        });

        // Stored per-user permission sets override role defaults, so grant the
        // new module key matching each tenant user's business type.
        $moduleTypes = ['coaching', 'gym', 'events', 'tailor', 'salon', 'agri', 'dairy', 'transport', 'builder', 'photographer', 'broker'];
        foreach (DB::table('users')->whereNotNull('permissions')->whereNotNull('tenant_id')->cursor() as $user) {
            $type = DB::table('tenants')->where('id', $user->tenant_id)->value('business_type');
            if (! in_array($type, $moduleTypes, true)) {
                continue;
            }
            $perms = json_decode((string) $user->permissions, true);
            if (! is_array($perms)) {
                continue;
            }
            $key = $type . '.manage';
            if (! in_array($key, $perms, true)) {
                $perms[] = $key;
                DB::table('users')->where('id', $user->id)->update(['permissions' => json_encode($perms)]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payable_allocations');
        Schema::dropIfExists('payable_payments');
        Schema::dropIfExists('payables');
        Schema::dropIfExists('invoice_adjustments');

        Schema::table('parties', function (Blueprint $table) {
            $table->dropColumn('birth_date');
        });
    }
};
