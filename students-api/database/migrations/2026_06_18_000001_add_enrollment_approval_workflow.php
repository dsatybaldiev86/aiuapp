<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Each student has an academic supervisor (a staff user) who reviews requests.
        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('supervisor_id')->nullable()->after('nationality_id')->constrained('users')->nullOnDelete();
        });

        // Enrollment becomes an approval request.
        Schema::table('course_section_student', function (Blueprint $table) {
            $table->string('status', 20)->default('pending')->after('student_id'); // pending | supervisor_approved | approved | rejected
            $table->foreignId('reviewed_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->text('remarks')->nullable()->after('reviewed_by');
            $table->timestamp('reviewed_at')->nullable()->after('remarks');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::table('course_section_student', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropIndex(['status']);
            $table->dropColumn(['status', 'remarks', 'reviewed_at']);
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supervisor_id');
        });
    }
};
