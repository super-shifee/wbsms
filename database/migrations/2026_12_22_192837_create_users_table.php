<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('section_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('name', 150);
            $table->string('username', 100)->unique();
            $table->string('email')->nullable()->unique();
            $table->string('password');
            $table->enum('role', ['administrator', 'department_head', 'instructor', 'student']);
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamp('password_changed_at')->nullable();
            $table->timestamps();
            $table->index(['role', 'department_id', 'is_active']);
            $table->index(['section_id', 'role']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users ADD CONSTRAINT chk_users_role_department CHECK (
                (role IN ('department_head', 'instructor') AND department_id IS NOT NULL AND section_id IS NULL)
                OR (role = 'administrator' AND department_id IS NULL AND section_id IS NULL)
                OR (role = 'student' AND department_id IS NULL AND section_id IS NOT NULL)
            )");
        }

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
