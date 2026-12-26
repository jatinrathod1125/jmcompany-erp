<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pharmacy: prescriptions (with the uploaded prescription scan),
 * their medicine lines, and product batches with expiry dates.
 *
 * Every table is guarded with hasTable so the migration is safe on a
 * partially-migrated overlay (same pattern as the phase migrations).
 * Expiry alerts are computed from product_batches.expiry_date at
 * read time - there is no alerts table to keep in sync.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('prescriptions')) {
            Schema::create('prescriptions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('prescription_no');
                $table->string('patient_name');
                $table->string('patient_phone')->nullable();
                $table->unsignedSmallInteger('patient_age')->nullable();
                $table->string('patient_gender')->nullable(); // male / female / other
                $table->string('doctor_name')->nullable();
                $table->string('doctor_reg_no')->nullable();
                $table->date('prescribed_on')->nullable();
                // uploaded scan on the public disk (prescriptions/...)
                $table->string('file_path')->nullable();
                $table->string('status')->default('pending'); // pending / ready / dispensed / cancelled
                $table->text('notes')->nullable();
                $table->timestamp('dispensed_at')->nullable();
                $table->timestamps();
                $table->unique(['tenant_id', 'prescription_no']);
                $table->index(['tenant_id', 'status', 'created_at'], 'pharmacy_rx_tenant_status_idx');
                $table->index(['tenant_id', 'customer_id', 'created_at'], 'pharmacy_rx_tenant_customer_idx');
            });
        }

        if (! Schema::hasTable('product_batches')) {
            Schema::create('product_batches', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('product_id')->constrained()->cascadeOnDelete();
                $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
                $table->string('batch_no');
                $table->date('mfg_date')->nullable();
                $table->date('expiry_date');
                $table->integer('qty')->default(0); // units on hand in this batch
                $table->decimal('mrp', 10, 2)->default(0);
                $table->decimal('cost_price', 10, 2)->default(0);
                $table->string('notes')->nullable();
                $table->timestamps();
                $table->unique(['tenant_id', 'product_id', 'batch_no'], 'pharmacy_batch_unique_idx');
                // expiry-alert queries: tenant + expiry window, FEFO order
                $table->index(['tenant_id', 'expiry_date'], 'pharmacy_batch_tenant_expiry_idx');
                $table->index(['tenant_id', 'product_id', 'expiry_date'], 'pharmacy_batch_product_expiry_idx');
            });
        }

        if (! Schema::hasTable('prescription_items')) {
            Schema::create('prescription_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('prescription_id')->constrained()->cascadeOnDelete();
                $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('product_batch_id')->nullable()->constrained()->nullOnDelete();
                $table->string('name'); // medicine name snapshot
                $table->string('dosage')->nullable(); // e.g. 1-0-1 after food
                $table->unsignedSmallInteger('duration_days')->nullable();
                $table->integer('qty')->default(1);
                $table->string('unit')->nullable(); // strip / tablet / bottle...
                $table->string('instructions')->nullable();
                $table->decimal('price', 10, 2)->default(0); // per-unit snapshot
                $table->timestamps();
                $table->index(['prescription_id'], 'pharmacy_rx_items_rx_idx');
                $table->index(['tenant_id', 'product_id'], 'pharmacy_rx_items_product_idx');
                $table->index(['product_batch_id'], 'pharmacy_rx_items_batch_idx');
            });
        }
    }

    public function down(): void
    {
        // items first: they reference both prescriptions and batches
        Schema::dropIfExists('prescription_items');
        Schema::dropIfExists('product_batches');
        Schema::dropIfExists('prescriptions');
    }
};
