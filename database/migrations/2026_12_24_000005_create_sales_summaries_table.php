<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Daily sales totals for the dashboard chart. Real POS module (phase 2)
// will fill this table from actual bills; for now the seeder puts demo rows.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sales_summaries')) {
            Schema::create('sales_summaries', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->date('date');
                $table->decimal('amount', 12, 2)->default(0);
                $table->unsignedInteger('orders')->default(0);
                $table->timestamps();

                $table->unique(['tenant_id', 'date']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_summaries');
    }
};
