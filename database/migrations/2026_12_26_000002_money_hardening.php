<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Money hardening batch.
 *
 * NOTE on the orders unique index: order_no already exists without a
 * unique constraint, and the old generator was count()+1001, so a live
 * database may already contain duplicate (tenant_id, order_no) pairs
 * (e.g. after a held bill was deleted). Dedupe those rows before
 * running this migration in production or index creation will fail.
 * Fresh/demo databases are unaffected.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Each add is guarded so migrate can resume after a partial
        // Postgres schema left by a concurrent-boot race.
        if (! Schema::hasColumn('orders', 'loyalty_points_redeemed')) {
            Schema::table('orders', fn (Blueprint $table) => $table->unsignedInteger('loyalty_points_redeemed')->default(0));
        }
        if (! Schema::hasColumn('orders', 'loyalty_discount')) {
            Schema::table('orders', fn (Blueprint $table) => $table->decimal('loyalty_discount', 12, 2)->default(0));
        }
        if (! Schema::hasColumn('orders', 'loyalty_points_earned')) {
            Schema::table('orders', fn (Blueprint $table) => $table->integer('loyalty_points_earned')->nullable());
        }
        if (! Schema::hasColumn('orders', 'effects_applied')) {
            Schema::table('orders', fn (Blueprint $table) => $table->boolean('effects_applied')->default(false));
        }
        if (! Schema::hasColumn('orders', 'stock_snapshot')) {
            Schema::table('orders', fn (Blueprint $table) => $table->json('stock_snapshot')->nullable());
        }
        if (! Schema::hasIndex('orders', 'orders_tenant_id_order_no_unique')) {
            Schema::table('orders', fn (Blueprint $table) => $table->unique(['tenant_id', 'order_no']));
        }
        if (! Schema::hasColumn('order_items', 'combo_id')) {
            Schema::table('order_items', fn (Blueprint $table) => $table->foreignId('combo_id')->nullable()->constrained()->nullOnDelete());
        }
        if (! Schema::hasColumn('payments', 'invoice_id')) {
            Schema::table('payments', fn (Blueprint $table) => $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete());
        }
        if (! Schema::hasColumn('payments', 'status')) {
            Schema::table('payments', fn (Blueprint $table) => $table->string('status')->default('completed'));
        }
        if (! Schema::hasColumn('salary_advances', 'payroll_id')) {
            Schema::table('salary_advances', fn (Blueprint $table) => $table->foreignId('payroll_id')->nullable()->constrained()->nullOnDelete());
        }
        if (! Schema::hasColumn('salary_advances', 'recovered_amount')) {
            Schema::table('salary_advances', fn (Blueprint $table) => $table->decimal('recovered_amount', 10, 2)->default(0));
        }

        // branch-level stock; products.stock_qty stays the main store
        if (! Schema::hasTable('branch_stocks')) {
            Schema::create('branch_stocks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('product_id')->constrained()->cascadeOnDelete();
                $table->string('branch');
                $table->integer('qty')->default(0);
                $table->timestamps();
                $table->unique(['tenant_id', 'product_id', 'branch']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_stocks');

        Schema::table('salary_advances', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payroll_id');
            $table->dropColumn('recovered_amount');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invoice_id');
            $table->dropColumn('status');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('combo_id');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'order_no']);
            $table->dropColumn([
                'loyalty_points_redeemed', 'loyalty_discount',
                'loyalty_points_earned', 'effects_applied', 'stock_snapshot',
            ]);
        });
    }
};
