<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('semesters', function (Blueprint $table) {
            $table->id();
            $table->string('term', 10); // spring | summer | fall
            $table->unsignedSmallInteger('year');
            $table->boolean('is_current')->default(false);
            $table->timestamps();

            $table->unique(['term', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('semesters');
    }
};
