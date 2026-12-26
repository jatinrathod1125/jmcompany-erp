<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Phase 3 (25-40): payments, invoices, refunds, dues + CRM. */
return new class extends Migration
{
    public function up(): void
    {
        // CRM fields on the POS customer table
        if (! Schema::hasColumn('customers', 'email')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->string('email')->nullable();
            });
        }
        if (! Schema::hasColumn('customers', 'birthday')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->date('birthday')->nullable();
            });
        }
        if (! Schema::hasColumn('customers', 'group_name')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->string('group_name')->default('Regular');
            });
        }
        if (! Schema::hasColumn('customers', 'tags')) {
            Schema::table('customers', function (Blueprint $table) {
                // VIP / Regular / Wholesale...
            $table->string('tags')->nullable();
            });
        }
        if (! Schema::hasColumn('customers', 'loyalty_points')) {
            Schema::table('customers', function (Blueprint $table) {
                // comma separated
            $table->integer('loyalty_points')->default(0);
            });
        }
        if (! Schema::hasColumn('customers', 'notes')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->text('notes')->nullable();
            });
        }

        // 25: every money-in entry (full, partial, due collection)
        if (! Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->decimal('amount', 12, 2);
                $table->string('method')->default('cash'); // cash / upi / card / bank
                $table->string('reference')->nullable();   // UPI txn id etc
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // 27: invoices - from a POS order or made manually
        if (! Schema::hasTable('invoices')) {
            Schema::create('invoices', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
                $table->string('invoice_no');
                $table->string('customer_name')->nullable();
                $table->string('customer_phone')->nullable();
                $table->string('customer_gst')->nullable();
                $table->json('items'); // [{name, qty, price, tax_percent, total}]
                $table->decimal('subtotal', 12, 2)->default(0);
                $table->decimal('discount', 12, 2)->default(0);
                $table->decimal('tax', 12, 2)->default(0);
                $table->decimal('total', 12, 2)->default(0);
                $table->decimal('paid_amount', 12, 2)->default(0);
                $table->string('status')->default('unpaid'); // paid / partial / unpaid / refunded
                $table->date('due_date')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->unique(['tenant_id', 'invoice_no']);
            });
        }

        // 31: credit notes / refunds against an invoice or order
        if (! Schema::hasTable('credit_notes')) {
            Schema::create('credit_notes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
                $table->string('credit_no');
                $table->decimal('amount', 12, 2);
                $table->string('method')->default('cash');
                $table->string('reason')->nullable();
                $table->timestamps();
            });
        }

        // 26: day close / register closing
        if (! Schema::hasTable('day_closes')) {
            Schema::create('day_closes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->date('date');
                $table->integer('orders_count')->default(0);
                $table->decimal('total_sales', 12, 2)->default(0);
                $table->decimal('cash_sales', 12, 2)->default(0);
                $table->decimal('upi_sales', 12, 2)->default(0);
                $table->decimal('card_sales', 12, 2)->default(0);
                $table->decimal('refunds', 12, 2)->default(0);
                $table->decimal('expected_cash', 12, 2)->default(0);
                $table->decimal('actual_cash', 12, 2)->default(0);
                $table->decimal('difference', 12, 2)->default(0);
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->unique(['tenant_id', 'date']);
            });
        }

        // 35: loyalty earn / redeem history
        if (! Schema::hasTable('loyalty_transactions')) {
            Schema::create('loyalty_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
                $table->integer('points'); // + earn, - redeem
                $table->string('reason')->nullable();
                $table->timestamps();
            });
        }

        // 36: customer feedback (public form)
        if (! Schema::hasTable('feedbacks')) {
            Schema::create('feedbacks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
                $table->string('name')->nullable();
                $table->string('phone')->nullable();
                $table->unsignedTinyInteger('rating')->default(5);
                $table->text('message')->nullable();
                $table->boolean('is_read')->default(false);
                $table->timestamps();
            });
        }

        // 38: offer campaigns sent on WhatsApp
        if (! Schema::hasTable('campaigns')) {
            Schema::create('campaigns', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->string('title');
                $table->string('coupon_code')->nullable();
                $table->string('group_name')->nullable(); // null = all customers
                $table->text('message');
                $table->integer('recipients')->default(0);
                $table->string('status')->default('draft'); // draft / sent
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        foreach (['campaigns','feedbacks','loyalty_transactions','day_closes','credit_notes','invoices','payments'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('customers', fn (Blueprint $table) =>
            $table->dropColumn(['email','birthday','group_name','tags','loyalty_points','notes']));
    }
};
