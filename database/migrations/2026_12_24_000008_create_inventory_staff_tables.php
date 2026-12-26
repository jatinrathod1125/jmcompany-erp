<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Phase 4 (41-54): inventory + staff. tenant_id everywhere. */
return new class extends Migration {
 public function up(): void {
  if (! Schema::hasColumn('products', 'low_stock_alert')) {
      Schema::table('products', function (Blueprint $t) {
          $t->integer('low_stock_alert')->default(5);
      });
  }
  if (! Schema::hasColumn('products', 'barcode')) {
      Schema::table('products', function (Blueprint $t) {
          $t->string('barcode')->nullable();
      });
  }
  if (! Schema::hasColumn('users', 'monthly_salary')) {
      Schema::table('users', function (Blueprint $t) {
          $t->decimal('monthly_salary',10,2)->default(0);
      });
  }
  if (! Schema::hasColumn('users', 'joining_date')) {
      Schema::table('users', function (Blueprint $t) {
          $t->date('joining_date')->nullable();
      });
  }
  if (! Schema::hasTable('suppliers')) {
      Schema::create('suppliers', function (Blueprint $t) {
       $t->id(); $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
       $t->string('name'); $t->string('contact_person')->nullable(); $t->string('phone')->nullable();
       $t->string('email')->nullable(); $t->string('gst_number')->nullable(); $t->text('address')->nullable();
       $t->boolean('is_active')->default(true); $t->timestamps();
      });
  }
  if (! Schema::hasTable('purchase_orders')) {
      Schema::create('purchase_orders', function (Blueprint $t) {
       $t->id(); $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
       $t->foreignId('supplier_id')->constrained()->cascadeOnDelete();
       $t->string('po_no'); $t->string('status')->default('ordered'); // draft/ordered/received/cancelled
       $t->decimal('total',12,2)->default(0); $t->date('expected_date')->nullable();
       $t->timestamp('received_at')->nullable(); $t->text('notes')->nullable(); $t->timestamps();
      });
  }
  if (! Schema::hasTable('purchase_order_items')) {
      Schema::create('purchase_order_items', function (Blueprint $t) {
       $t->id(); $t->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
       $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
       $t->string('name'); $t->integer('qty'); $t->integer('received_qty')->default(0);
       $t->decimal('cost_price',10,2)->default(0); $t->timestamps();
      });
  }
  if (! Schema::hasTable('stock_movements')) {
      Schema::create('stock_movements', function (Blueprint $t) {
       $t->id(); $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
       $t->foreignId('product_id')->constrained()->cascadeOnDelete();
       $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
       $t->string('type'); // in/out/adjust/wastage/transfer/purchase
       $t->integer('qty'); // signed: + in, - out
       $t->integer('balance_after')->nullable(); $t->string('reason')->nullable(); $t->timestamps();
      });
  }
  if (! Schema::hasTable('wastage_logs')) {
      Schema::create('wastage_logs', function (Blueprint $t) {
       $t->id(); $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
       $t->foreignId('product_id')->constrained()->cascadeOnDelete();
       $t->integer('qty'); $t->string('reason'); $t->decimal('cost_loss',10,2)->default(0); $t->timestamps();
      });
  }
  if (! Schema::hasTable('stock_transfers')) {
      Schema::create('stock_transfers', function (Blueprint $t) {
       $t->id(); $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
       $t->foreignId('product_id')->constrained()->cascadeOnDelete();
       $t->string('from_branch'); $t->string('to_branch'); $t->integer('qty');
       $t->string('status')->default('completed'); $t->timestamps();
      });
  }
  if (! Schema::hasTable('attendances')) {
      Schema::create('attendances', function (Blueprint $t) {
       $t->id(); $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
       $t->foreignId('user_id')->constrained()->cascadeOnDelete();
       $t->date('date'); $t->string('status')->default('present'); // present/absent/half/leave
       $t->time('check_in')->nullable(); $t->time('check_out')->nullable(); $t->timestamps();
       $t->unique(['tenant_id','user_id','date']);
      });
  }
  if (! Schema::hasTable('shifts')) {
      Schema::create('shifts', function (Blueprint $t) {
       $t->id(); $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
       $t->string('name'); $t->time('start_time'); $t->time('end_time'); $t->timestamps();
      });
  }
  if (! Schema::hasTable('shift_assignments')) {
      Schema::create('shift_assignments', function (Blueprint $t) {
       $t->id(); $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
       $t->foreignId('shift_id')->constrained()->cascadeOnDelete();
       $t->foreignId('user_id')->constrained()->cascadeOnDelete();
       $t->date('date'); $t->timestamps(); $t->unique(['tenant_id','user_id','date']);
      });
  }
  if (! Schema::hasTable('salary_advances')) {
      Schema::create('salary_advances', function (Blueprint $t) {
       $t->id(); $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
       $t->foreignId('user_id')->constrained()->cascadeOnDelete();
       $t->decimal('amount',10,2); $t->date('date'); $t->string('reason')->nullable();
       $t->string('status')->default('approved'); $t->timestamps();
      });
  }
  if (! Schema::hasTable('payrolls')) {
      Schema::create('payrolls', function (Blueprint $t) {
       $t->id(); $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
       $t->foreignId('user_id')->constrained()->cascadeOnDelete();
       $t->string('month'); // 2026-12
       $t->decimal('basic_salary',10,2); $t->decimal('present_days',5,1)->default(0);
       $t->integer('total_days')->default(30); $t->decimal('advance_deducted',10,2)->default(0);
       $t->decimal('bonus',10,2)->default(0); $t->decimal('net_salary',10,2);
       $t->string('status')->default('generated'); $t->timestamps();
       $t->unique(['tenant_id','user_id','month']);
      });
  }
 }
 public function down(): void {
  foreach (['payrolls','salary_advances','shift_assignments','shifts','attendances','stock_transfers','wastage_logs','stock_movements','purchase_order_items','purchase_orders','suppliers'] as $table) Schema::dropIfExists($table);
  Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['monthly_salary','joining_date']));
  Schema::table('products', fn (Blueprint $t) => $t->dropColumn(['low_stock_alert','barcode']));
 }
};
