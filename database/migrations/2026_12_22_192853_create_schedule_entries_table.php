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
        Schema::create('schedule_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained()->restrictOnDelete();
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            $table->foreignId('section_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->foreignId('instructor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('invigilator_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->enum('type', ['class', 'exam']);
            if (DB::getDriverName() === 'sqlite') {
                $table->string('status')->default('draft');
            } else {
                $table->enum('status', [
                    'draft',
                    'in_conflict',
                    'validated',
                    'published',
                    'change_requested',
                    'archived',
                ])->default('draft');
            }
            $table->unsignedTinyInteger('weekday')->nullable();
            $table->date('exam_date')->nullable();
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamp('published_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(
                ['semester_id', 'type', 'status', 'weekday', 'start_time', 'end_time'],
                'sched_class_conflict_idx',
            );
            $table->index(
                ['semester_id', 'type', 'status', 'exam_date', 'start_time', 'end_time'],
                'sched_exam_conflict_idx',
            );
            $table->index(['room_id', 'semester_id'], 'sched_room_sem_idx');
            $table->index(['instructor_id', 'semester_id'], 'sched_teacher_sem_idx');
            $table->index(['invigilator_id', 'semester_id', 'exam_date'], 'sched_invigilator_day_idx');
            $table->index(['section_id', 'semester_id'], 'sched_section_sem_idx');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE schedule_entries
                ADD CONSTRAINT chk_schedule_entry_time CHECK (start_time < end_time),
                ADD CONSTRAINT chk_schedule_entry_type_fields CHECK (
                    (type = 'class' AND weekday BETWEEN 1 AND 7 AND exam_date IS NULL AND instructor_id IS NOT NULL AND invigilator_id IS NULL)
                    OR (type = 'exam' AND weekday IS NULL AND exam_date IS NOT NULL AND instructor_id IS NULL AND invigilator_id IS NOT NULL)
                )");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedule_entries');
    }
};
