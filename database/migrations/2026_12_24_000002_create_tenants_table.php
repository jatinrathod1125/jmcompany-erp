<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tenants')) {
            Schema::create('tenants', function (Blueprint $table) {
                $table->id();
                $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
                $table->string('name');
                $table->string('slug')->unique(); // used in URL like /sweet-bakery/dashboard
                $table->string('business_type')->default('bakery');
                $table->string('email')->nullable();
                $table->string('phone')->nullable();
                $table->string('address')->nullable();
                $table->string('city')->nullable();
                $table->string('gst_number')->nullable();
                $table->string('logo')->nullable();
                $table->string('theme_color')->default('#4f46e5');
                $table->decimal('tax_percent', 5, 2)->default(5);
                $table->string('status')->default('active'); // active / suspended
                $table->json('settings')->nullable(); // invoice design, sample data, etc.
                $table->timestamp('setup_completed_at')->nullable();
                $table->timestamp('trial_ends_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
