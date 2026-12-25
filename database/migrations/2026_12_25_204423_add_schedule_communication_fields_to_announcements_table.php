<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->string('category', 40)->default('general')->after('body');
            $table->json('audience')->nullable()->after('category');
            $table->foreignId('schedule_entry_id')->nullable()->after('audience')->constrained()->nullOnDelete();
            $table->foreignId('course_id')->nullable()->after('schedule_entry_id')->constrained()->nullOnDelete();
            $table->foreignId('section_id')->nullable()->after('course_id')->constrained()->nullOnDelete();
            $table->index(['category', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropIndex(['category', 'status']);
            $table->dropConstrainedForeignId('section_id');
            $table->dropConstrainedForeignId('course_id');
            $table->dropConstrainedForeignId('schedule_entry_id');
            $table->dropColumn(['audience', 'category']);
        });
    }
};
