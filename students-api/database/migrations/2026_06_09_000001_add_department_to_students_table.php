<?php

use App\Enums\Department;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('department', 10)->nullable()->after('status');
            $table->index('department');
        });

        // Backfill existing rows with a random department.
        DB::statement("UPDATE students SET department = (ARRAY['COM','MAT','EEAIR','IEMIT'])[floor(random()*4+1)::int] WHERE department IS NULL");

        // Enforce NOT NULL + allowed values at the database level.
        DB::statement('ALTER TABLE students ALTER COLUMN department SET NOT NULL');

        $departments = "'" . implode("','", Department::values()) . "'";
        DB::statement("ALTER TABLE students ADD CONSTRAINT students_department_check CHECK (department IN ($departments))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE students DROP CONSTRAINT IF EXISTS students_department_check');

        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex(['department']);
            $table->dropColumn('department');
        });
    }
};
