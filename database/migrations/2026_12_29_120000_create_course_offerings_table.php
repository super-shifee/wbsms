<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_offerings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            $table->foreignId('semester_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('year_of_study');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['course_id', 'semester_id', 'year_of_study'], 'course_offerings_course_semester_year_unique');
            $table->index(['semester_id', 'year_of_study', 'is_active'], 'course_offerings_term_year_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_offerings');
    }
};
