<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_sections', function (Blueprint $table) {
            $table->dropColumn(['instructor', 'supervisor']);
        });

        Schema::table('course_sections', function (Blueprint $table) {
            $table->foreignId('instructor_id')->nullable()->after('section_number')->constrained('users')->nullOnDelete();
            $table->foreignId('supervisor_id')->nullable()->after('instructor_id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('course_sections', function (Blueprint $table) {
            $table->dropConstrainedForeignId('instructor_id');
            $table->dropConstrainedForeignId('supervisor_id');
            $table->string('instructor')->nullable();
            $table->string('supervisor')->nullable();
        });
    }
};
