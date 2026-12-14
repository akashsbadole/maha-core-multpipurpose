<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('subject', 150);
            $table->enum('category', ['general', 'billing', 'bug', 'how_to', 'account']);
            $table->enum('priority', ['low', 'normal', 'high'])->default('normal');
            $table->enum('status', ['open', 'answered', 'closed'])->default('open');
            $table->timestamp('last_reply_at')->nullable();
            $table->timestamp('tenant_read_at')->nullable();
            $table->timestamp('admin_read_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status']);
            $table->index(['status', 'last_reply_at']);
        });

        Schema::create('support_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('support_tickets')->cascadeOnDelete();
            $table->enum('author_type', ['tenant', 'admin']);
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->boolean('is_internal_note')->default(false);
            $table->timestamps();
            $table->index('ticket_id');
        });

        Schema::create('error_issues', function (Blueprint $table) {
            $table->id();
            $table->char('fingerprint', 40)->unique();
            $table->string('exception_class');
            $table->string('message', 1000);
            $table->json('context')->nullable();
            $table->json('trace')->nullable();
            $table->enum('status', ['unresolved', 'resolved', 'ignored'])->default('unresolved');
            $table->unsignedBigInteger('occurrences')->default(1);
            $table->timestamp('first_seen_at');
            $table->timestamp('last_seen_at');
            $table->foreignId('last_tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->foreignId('last_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('route_name')->nullable();
            $table->timestamps();
            $table->index(['status', 'last_seen_at']);
        });

        DB::table('users')->where('role', '!=', 'super_admin')->orderBy('id')->chunkById(200, function ($users) {
            foreach ($users as $user) {
                $perms = json_decode((string) $user->permissions, true);
                if (! is_array($perms) || in_array('support.use', $perms, true)) {
                    continue;
                }
                $perms[] = 'support.use';
                DB::table('users')->where('id', $user->id)->update(['permissions' => json_encode($perms)]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('error_issues');
        Schema::dropIfExists('support_replies');
        Schema::dropIfExists('support_tickets');
    }
};
