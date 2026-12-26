<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Password reset tokens (hashed, 60 minute expiry in AuthController).
// The stock Laravel 12 skeleton already creates this table in its
// users migration, so this overlay migration only creates it when
// it is missing and never drops a skeleton-owned table on rollback.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Intentionally empty: the table normally belongs to the
        // skeleton's users migration, dropping it here would break
        // a rollback that keeps the users table.
    }
};
