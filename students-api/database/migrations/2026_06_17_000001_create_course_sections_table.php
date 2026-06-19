<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
            $table->unsignedSmallInteger('section_number')->default(1);
            $table->string('instructor')->nullable();
            $table->string('supervisor')->nullable();
            $table->string('restrict_group')->nullable();
            $table->string('suggestion_group')->nullable();
            $table->string('faculty')->nullable();
            $table->unsignedInteger('available_seats')->default(0);
            $table->timestamps();

            $table->unique(['course_id', 'semester_id', 'section_number']);
            $table->index('semester_id');
        });

        // Enrollments: which students registered for which section.
        Schema::create('course_section_student', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_section_id')->constrained('course_sections')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['course_section_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_section_student');
        Schema::dropIfExists('course_sections');
    }
};
