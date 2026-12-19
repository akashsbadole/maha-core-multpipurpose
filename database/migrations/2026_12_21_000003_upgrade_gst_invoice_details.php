<?php

use App\Support\Gstin;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parties', function (Blueprint $table) {
            $table->string('state_code', 2)->nullable();
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->string('supplier_name', 120)->nullable();
            $table->text('supplier_address')->nullable();
            $table->string('supplier_phone', 15)->nullable();
            $table->string('supplier_gstin', 15)->nullable();
            $table->string('recipient_name', 120)->nullable();
            $table->text('recipient_address')->nullable();
            $table->string('recipient_phone', 15)->nullable();
            $table->string('recipient_gstin', 15)->nullable();
            $table->string('place_of_supply_code', 2)->nullable();
            $table->string('supply_type', 16)->default('intra_state');
            $table->boolean('reverse_charge')->default(false);
            $table->unsignedBigInteger('cgst_paise')->default(0);
            $table->unsignedBigInteger('sgst_paise')->default(0);
            $table->unsignedBigInteger('igst_paise')->default(0);
        });

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->string('hsn_sac_code', 8)->nullable();
            $table->unsignedBigInteger('cgst_paise')->default(0);
            $table->unsignedBigInteger('sgst_paise')->default(0);
            $table->unsignedBigInteger('igst_paise')->default(0);
        });

        DB::table('parties')->orderBy('id')->chunkById(500, function ($parties): void {
            foreach ($parties as $party) {
                if ($party->gstin && Gstin::isValid((string) $party->gstin)) {
                    DB::table('parties')->where('id', $party->id)
                        ->whereNull('state_code')
                        ->update(['state_code' => Gstin::stateCode((string) $party->gstin)]);
                }
            }
        });

        DB::table('invoices')->orderBy('id')->chunkById(500, function ($invoices): void {
            foreach ($invoices as $invoice) {
                $tenant = DB::table('tenants')->where('id', $invoice->tenant_id)->first();
                $party = DB::table('parties')->where('id', $invoice->party_id)->first();
                if (! $tenant || ! $party) {
                    continue;
                }

                $supplierCode = $tenant->gstin && Gstin::isValid((string) $tenant->gstin)
                    ? Gstin::stateCode((string) $tenant->gstin)
                    : null;
                $recipientCode = $party->state_code ?: ($party->gstin && Gstin::isValid((string) $party->gstin)
                    ? Gstin::stateCode((string) $party->gstin)
                    : null);

                DB::table('invoices')->where('id', $invoice->id)->update([
                    'supplier_name' => $tenant->name,
                    'supplier_address' => $tenant->address,
                    'supplier_phone' => $tenant->phone,
                    'supplier_gstin' => $tenant->gstin,
                    'recipient_name' => $party->name,
                    'recipient_address' => $party->address,
                    'recipient_phone' => $party->phone,
                    'recipient_gstin' => $party->gstin,
                    'place_of_supply_code' => $recipientCode ?: $supplierCode,
                    'supply_type' => 'intra_state',
                    'cgst_paise' => intdiv((int) $invoice->tax_paise, 2),
                    'sgst_paise' => (int) $invoice->tax_paise - intdiv((int) $invoice->tax_paise, 2),
                    'igst_paise' => 0,
                ]);
            }
        });

        DB::table('invoice_items')->orderBy('id')->chunkById(500, function ($items): void {
            foreach ($items as $item) {
                DB::table('invoice_items')->where('id', $item->id)->update([
                    'cgst_paise' => intdiv((int) $item->tax_paise, 2),
                    'sgst_paise' => (int) $item->tax_paise - intdiv((int) $item->tax_paise, 2),
                    'igst_paise' => 0,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropColumn(['hsn_sac_code', 'cgst_paise', 'sgst_paise', 'igst_paise']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn([
                'supplier_name', 'supplier_address', 'supplier_phone', 'supplier_gstin',
                'recipient_name', 'recipient_address', 'recipient_phone', 'recipient_gstin',
                'place_of_supply_code', 'supply_type', 'reverse_charge',
                'cgst_paise', 'sgst_paise', 'igst_paise',
            ]);
        });

        Schema::table('parties', function (Blueprint $table) {
            $table->dropColumn('state_code');
        });
    }
};
