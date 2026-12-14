<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->boolean('catalog_published')->default(false)->after('is_active');
        });

        Schema::create('catalogue_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('profile_name', 150);
            $table->string('company_name', 150);
            $table->string('url', 500)->nullable();
            $table->text('description')->nullable();
            $table->bigInteger('price_paise')->nullable();
            $table->string('photo_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->index(['tenant_id', 'is_active', 'sort_order']);
        });

        Schema::create('catalogue_enquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('catalogue_entry_id')->nullable()->constrained('catalogue_entries')->nullOnDelete();
            $table->string('entry_title', 150)->nullable();
            $table->enum('source', ['public_form', 'manual']);
            $table->enum('kind', ['enquiry', 'message', 'call', 'other'])->default('enquiry');
            $table->string('name', 150);
            $table->string('phone');
            $table->text('message');
            $table->enum('status', ['new', 'contacted', 'follow_up', 'converted', 'closed'])->default('new');
            $table->date('follow_up_on')->nullable();
            $table->foreignId('party_id')->nullable()->constrained('parties')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'follow_up_on']);
        });

        DB::table('users')->whereIn('role', ['owner', 'staff'])->orderBy('id')->chunkById(200, function ($users) {
            foreach ($users as $user) {
                $perms = json_decode((string) $user->permissions, true);
                if (! is_array($perms) || in_array('catalogue.manage', $perms, true)) {
                    continue;
                }
                $perms[] = 'catalogue.manage';
                DB::table('users')->where('id', $user->id)->update(['permissions' => json_encode($perms)]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalogue_enquiries');
        Schema::dropIfExists('catalogue_entries');
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn('catalog_published');
        });
    }
};
