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
        Schema::create('semesters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('number');
            $table->date('start_date');
            $table->date('end_date');
            $table->date('class_start_date');
            $table->date('class_end_date');
            $table->date('exam_period_start_date');
            $table->date('exam_period_end_date');
            $table->timestamps();

            $table->unique(['academic_year_id', 'number']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE semesters
                ADD CONSTRAINT chk_semesters_number CHECK (number IN (1, 2)),
                ADD CONSTRAINT chk_semesters_dates CHECK (start_date < end_date),
                ADD CONSTRAINT chk_semesters_class_period CHECK (
                    start_date <= class_start_date AND class_start_date <= class_end_date AND class_end_date <= end_date
                ),
                ADD CONSTRAINT chk_semesters_exam_period CHECK (
                    start_date <= exam_period_start_date AND exam_period_start_date <= exam_period_end_date AND exam_period_end_date <= end_date
                ),
                ADD CONSTRAINT chk_semesters_periods_do_not_overlap CHECK (
                    class_end_date < exam_period_start_date OR exam_period_end_date < class_start_date
                )');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('semesters');
    }
};
