<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Credits are whole numbers only.
        DB::statement('ALTER TABLE courses ALTER COLUMN credits TYPE integer USING round(credits)::integer');

        // Khmer title removed.
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('title_km');
        });
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE courses ALTER COLUMN credits TYPE numeric(4,1) USING credits::numeric');

        Schema::table('courses', function (Blueprint $table) {
            $table->string('title_km')->nullable();
        });
    }
};
