<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Module 62: notifications are generated from live conditions
// (low stock, dues, birthdays, feedback); this table only
// remembers which ones the owner has already read.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('app_notifications')) {
            Schema::create('app_notifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->string('type'); // low_stock, due, birthday, feedback
                $table->string('ref_key'); // stable key like low_stock:12
                $table->string('title');
                $table->string('message')->nullable();
                $table->string('url')->nullable();
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
                $table->unique(['tenant_id', 'ref_key']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_notifications');
    }
};
