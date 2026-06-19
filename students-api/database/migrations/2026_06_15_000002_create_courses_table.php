<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->decimal('credits', 4, 1);
            $table->string('title_en');
            $table->string('title_km')->nullable();
            $table->string('department', 10);
            $table->string('grading_type', 30)->default('regular');
            $table->boolean('manually_entering_grade')->default(false);
            $table->timestamps();

            $table->index('department');
        });

        // Self-referential prerequisites. type = 'one_of' | 'all'.
        Schema::create('course_prerequisite', function (Blueprint $table) {
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('prerequisite_id')->constrained('courses')->cascadeOnDelete();
            $table->string('type', 10);
            $table->primary(['course_id', 'prerequisite_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_prerequisite');
        Schema::dropIfExists('courses');
    }
};
