<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 2 (modules 9-24): menu, POS, orders, kitchen.
 * Every table carries tenant_id - that is our tenant isolation.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('categories')) {
            Schema::create('categories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->string('icon')->nullable();          // emoji shown in POS
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('products')) {
            Schema::create('products', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
                $table->string('name');
                $table->text('description')->nullable();
                $table->string('image')->nullable();
                $table->decimal('price', 10, 2);
                $table->decimal('cost_price', 10, 2)->default(0);
                $table->decimal('tax_percent', 5, 2)->default(5);
                $table->string('food_type')->default('veg'); // veg / non_veg / egg / na
                $table->integer('stock_qty')->nullable();    // null = not tracked
                $table->string('unit')->default('pc');
                $table->boolean('is_available')->default(true);
                $table->boolean('is_featured')->default(false);
                $table->timestamps();
            });
        }

        // 11: size variants, e.g. Cake 500g / 1kg with own price
        if (! Schema::hasTable('product_variants')) {
            Schema::create('product_variants', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('product_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->decimal('price', 10, 2);
                $table->boolean('is_default')->default(false);
                $table->timestamps();
            });
        }

        // 12: add-ons like extra cheese, gift wrap
        if (! Schema::hasTable('addons')) {
            Schema::create('addons', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->decimal('price', 10, 2)->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 13: combos - a product bundle at one price
        if (! Schema::hasTable('combos')) {
            Schema::create('combos', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->text('description')->nullable();
                $table->decimal('price', 10, 2);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('combo_items')) {
            Schema::create('combo_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('combo_id')->constrained()->cascadeOnDelete();
                $table->foreignId('product_id')->constrained()->cascadeOnDelete();
                $table->integer('qty')->default(1);
                $table->timestamps();
            });
        }

        // 14: simple recipe - ingredients stored as json rows
        if (! Schema::hasTable('recipes')) {
            Schema::create('recipes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('product_id')->constrained()->cascadeOnDelete();
                $table->json('ingredients'); // [{name, qty, unit, cost}]
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // 18: dining tables
        if (! Schema::hasTable('dining_tables')) {
            Schema::create('dining_tables', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->integer('capacity')->default(4);
                $table->string('status')->default('free'); // free / occupied / reserved
                $table->timestamps();
            });
        }

        // 24: discount coupons
        if (! Schema::hasTable('coupons')) {
            Schema::create('coupons', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->string('code');
                $table->string('type')->default('percent'); // percent / flat
                $table->decimal('value', 10, 2);
                $table->decimal('min_order', 10, 2)->default(0);
                $table->decimal('max_discount', 10, 2)->nullable();
                $table->date('valid_till')->nullable();
                $table->integer('used_count')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->unique(['tenant_id', 'code']);
            });
        }

        // minimal customers for POS (full CRM is phase 3)
        if (! Schema::hasTable('customers')) {
            Schema::create('customers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->string('phone')->nullable();
                $table->text('address')->nullable();
                $table->integer('total_orders')->default(0);
                $table->decimal('total_spent', 12, 2)->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('orders')) {
            Schema::create('orders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('dining_table_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // cashier
                $table->string('order_no');            // e.g. SB-1042
                $table->string('type')->default('dine_in'); // dine_in / takeaway / delivery
                $table->string('status')->default('pending');
                // held / pending / preparing / ready / served / completed / cancelled
                $table->string('customer_name')->nullable();
                $table->string('customer_phone')->nullable();
                $table->text('delivery_address')->nullable();
                $table->decimal('subtotal', 12, 2)->default(0);
                $table->decimal('discount', 12, 2)->default(0);
                $table->string('coupon_code')->nullable();
                $table->decimal('tax', 12, 2)->default(0);
                $table->decimal('total', 12, 2)->default(0);
                $table->string('payment_method')->nullable(); // cash / upi / card / split
                $table->decimal('paid_amount', 12, 2)->default(0);
                $table->json('split_payments')->nullable();   // 23: [{name, amount, method}]
                $table->string('kot_no')->nullable();          // 19: kitchen ticket no
                $table->text('notes')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('order_items')) {
            Schema::create('order_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained()->cascadeOnDelete();
                $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
                $table->string('name');              // snapshot, menu may change later
                $table->string('variant_name')->nullable();
                $table->json('addons')->nullable();  // [{name, price}]
                $table->decimal('price', 10, 2);
                $table->integer('qty')->default(1);
                $table->decimal('tax_percent', 5, 2)->default(5);
                $table->decimal('total', 12, 2);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        foreach (['order_items', 'orders', 'customers', 'coupons', 'dining_tables',
                  'recipes', 'combo_items', 'combos', 'addons',
                  'product_variants', 'products', 'categories'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
