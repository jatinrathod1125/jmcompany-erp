<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'last_login_at')) {
            Schema::table('users', fn (Blueprint $t) => $t->timestamp('last_login_at')->nullable());
        }
        if (Schema::hasTable('plans')) {
            if (! Schema::hasColumn('plans', 'feature_flags')) {
                Schema::table('plans', fn (Blueprint $t) => $t->json('feature_flags')->nullable());
            }
            if (! Schema::hasColumn('plans', 'is_active')) {
                Schema::table('plans', fn (Blueprint $t) => $t->boolean('is_active')->default(true));
            }
        }
        if (! Schema::hasTable('subscription_payments')) {
            Schema::create('subscription_payments', function (Blueprint $t) {
                $t->id();
                $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $t->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
                $t->decimal('amount', 10, 2)->default(0);
                $t->decimal('discount', 10, 2)->default(0);
                $t->string('status')->default('paid'); // paid/failed/pending/refunded
                $t->string('method')->default('demo'); // demo/upi/card/manual
                $t->string('reference')->unique();
                $t->string('coupon_code')->nullable();
                $t->date('period_start')->nullable();
                $t->date('period_end')->nullable();
                $t->timestamp('paid_at')->nullable();
                $t->timestamp('refunded_at')->nullable();
                $t->string('notes')->nullable();
                $t->timestamps();
                $t->index(['tenant_id', 'status', 'created_at'], 'sub_pay_tenant_status_idx');
                $t->index(['status', 'paid_at'], 'sub_pay_status_paid_idx');
            });
        }
        if (! Schema::hasTable('announcements')) {
            Schema::create('announcements', function (Blueprint $t) {
                $t->id();
                $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $t->string('title');
                $t->text('body');
                $t->string('audience')->default('all'); // all/plan/business_type/tenant
                $t->string('audience_value')->nullable();
                $t->timestamp('starts_at')->nullable();
                $t->timestamp('ends_at')->nullable();
                $t->boolean('is_active')->default(true);
                $t->timestamps();
                $t->index(['is_active', 'starts_at', 'ends_at'], 'announce_active_idx');
            });
        }
        if (! Schema::hasTable('platform_settings')) {
            Schema::create('platform_settings', function (Blueprint $t) {
                $t->id();
                $t->string('key')->unique();
                $t->text('value')->nullable();
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('support_notes')) {
            Schema::create('support_notes', function (Blueprint $t) {
                $t->id();
                $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $t->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
                $t->text('body');
                $t->timestamps();
                $t->index(['tenant_id', 'created_at'], 'support_notes_tenant_idx');
            });
        }
        if (! Schema::hasTable('leads')) {
            Schema::create('leads', function (Blueprint $t) {
                $t->id();
                $t->string('name');
                $t->string('business_name')->nullable();
                $t->string('email')->nullable();
                $t->string('phone');
                $t->string('business_type')->nullable();
                $t->string('city')->nullable();
                $t->text('message')->nullable();
                $t->string('status')->default('new'); // new/contacted/demo_done/converted/lost
                $t->string('source')->default('landing');
                $t->timestamps();
                $t->index(['status', 'created_at'], 'leads_status_idx');
            });
        }
        if (! Schema::hasTable('platform_coupons')) {
            Schema::create('platform_coupons', function (Blueprint $t) {
                $t->id();
                $t->string('code')->unique();
                $t->string('type')->default('percent'); // percent/flat
                $t->decimal('value', 10, 2)->default(0);
                $t->string('plan_slug')->nullable();
                $t->unsignedInteger('max_uses')->nullable();
                $t->unsignedInteger('used_count')->default(0);
                $t->date('expires_at')->nullable();
                $t->boolean('is_active')->default(true);
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $t) {
                $t->id();
                $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $t->foreignId('tenant_id')->nullable()->constrained()->cascadeOnDelete();
                $t->string('action');
                $t->string('description')->nullable();
                $t->string('ip_address', 45)->nullable();
                $t->string('user_agent')->nullable();
                $t->json('meta')->nullable();
                $t->timestamps();
                $t->index(['action', 'created_at'], 'audit_action_idx');
                $t->index(['tenant_id', 'created_at'], 'audit_tenant_idx');
            });
        }
    }
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('platform_coupons');
        Schema::dropIfExists('leads');
        Schema::dropIfExists('support_notes');
        Schema::dropIfExists('platform_settings');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('subscription_payments');
    }
};
