<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The retail promises table created by 2026_12_13_000001 is named
     * "promises" (the Promise model's default table). Support the
     * "retail_promises" name as a fallback so this migration stays
     * portable if the table is ever renamed.
     */
    private function promisesTable(): ?string
    {
        if (Schema::hasTable('promises')) {
            return 'promises';
        }

        return Schema::hasTable('retail_promises') ? 'retail_promises' : null;
    }

    public function up(): void
    {
        $tableName = $this->promisesTable();

        if ($tableName === null) {
            return;
        }

        $hasStatus = Schema::hasColumn($tableName, 'status');
        $hasFulfilledAt = Schema::hasColumn($tableName, 'fulfilled_at');

        if ($hasStatus && $hasFulfilledAt) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($hasStatus, $hasFulfilledAt) {
            if (! $hasStatus) {
                // Existing rows are backfilled with the default 'pending'.
                $table->string('status', 20)->default('pending');
            }
            if (! $hasFulfilledAt) {
                $table->timestamp('fulfilled_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        $tableName = $this->promisesTable();

        if ($tableName === null) {
            return;
        }

        $columns = array_values(array_filter(
            ['status', 'fulfilled_at'],
            fn (string $column) => Schema::hasColumn($tableName, $column)
        ));

        if ($columns !== []) {
            Schema::table($tableName, function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
