<?php

use App\Enums\Gender;
use App\Enums\StudentStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('student_number', 20)->unique();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('gender', 10);
            $table->date('date_of_birth');
            $table->foreignId('nationality_id')
                ->constrained('nationalities')
                ->restrictOnDelete();
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('photo_url')->nullable();
            $table->string('status', 20)->default(StudentStatus::Active->value);
            $table->timestamps();

            // FK columns are NOT auto-indexed in Postgres — index it for joins/filters.
            $table->index('nationality_id');
            $table->index('status');
            $table->index('last_name');
        });

        // Enforce allowed enum values at the database level.
        $genders = "'" . implode("','", Gender::values()) . "'";
        $statuses = "'" . implode("','", StudentStatus::values()) . "'";
        DB::statement("ALTER TABLE students ADD CONSTRAINT students_gender_check CHECK (gender IN ($genders))");
        DB::statement("ALTER TABLE students ADD CONSTRAINT students_status_check CHECK (status IN ($statuses))");

        // Trigram GIN index for fast case-insensitive partial name search (ILIKE '%term%').
        DB::statement("CREATE INDEX students_full_name_trgm_idx ON students USING gin (lower(first_name || ' ' || last_name) gin_trgm_ops)");
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
