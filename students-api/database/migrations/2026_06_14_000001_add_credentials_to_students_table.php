<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('username')->nullable()->unique()->after('email');
            $table->string('password_hash')->nullable()->after('username');
            $table->boolean('is_temporary_password')->default(true)->after('password_hash');
            $table->timestamp('credentials_generated_at')->nullable()->after('is_temporary_password');
            $table->timestamp('last_login')->nullable()->after('credentials_generated_at');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn([
                'username',
                'password_hash',
                'is_temporary_password',
                'credentials_generated_at',
                'last_login',
            ]);
        });
    }
};
