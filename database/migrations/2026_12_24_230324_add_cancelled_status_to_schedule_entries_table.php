<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE schedule_entries MODIFY COLUMN status ENUM('draft', 'in_conflict', 'validated', 'published', 'change_requested', 'archived', 'cancelled') NOT NULL DEFAULT 'draft'");
        }
    }

    public function down(): void
    {
        DB::table('schedule_entries')
            ->where('status', 'cancelled')
            ->update(['status' => 'archived']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE schedule_entries MODIFY COLUMN status ENUM('draft', 'in_conflict', 'validated', 'published', 'change_requested', 'archived') NOT NULL DEFAULT 'draft'");
        }
    }
};
