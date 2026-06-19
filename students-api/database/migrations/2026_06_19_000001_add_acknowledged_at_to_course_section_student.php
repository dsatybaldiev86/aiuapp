<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_section_student', function (Blueprint $table) {
            // When the student has seen (dismissed) the supervisor's decision.
            // Reset to null whenever a new decision is made, so it re-notifies.
            $table->timestamp('acknowledged_at')->nullable()->after('reviewed_at');
        });
    }

    public function down(): void
    {
        Schema::table('course_section_student', function (Blueprint $table) {
            $table->dropColumn('acknowledged_at');
        });
    }
};
