<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $nameColumnExists = DB::table('information_schema.columns')
            ->where('table_schema', DB::getDatabaseName())
            ->where('table_name', 'semesters')
            ->where('column_name', 'name')
            ->exists();

        if (! $nameColumnExists) {
            Schema::table('semesters', function (Blueprint $table) {
                $table->string('name', 40)->nullable()->after('number');
            });
        }

        DB::table('semesters')->where('number', 1)->update(['name' => 'Semester I']);
        DB::table('semesters')->where('number', 2)->update(['name' => 'Semester II']);

        DB::statement('ALTER TABLE semesters DROP CONSTRAINT chk_semesters_number');
        DB::statement('ALTER TABLE semesters ADD CONSTRAINT chk_semesters_number CHECK (number IN (1, 2, 3))');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE semesters DROP CONSTRAINT chk_semesters_number');
        DB::statement('ALTER TABLE semesters ADD CONSTRAINT chk_semesters_number CHECK (number IN (1, 2))');

        Schema::table('semesters', function (Blueprint $table) {
            $table->dropColumn('name');
        });
    }
};
