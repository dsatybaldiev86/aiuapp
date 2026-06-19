<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Roles (many-to-many).
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('role_user', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->primary(['user_id', 'role_id']);
        });

        // Extended profile fields on users.
        Schema::table('users', function (Blueprint $table) {
            $table->string('first_name')->nullable()->after('id');
            $table->string('middle_name')->nullable()->after('first_name');
            $table->string('last_name')->nullable()->after('middle_name');
            $table->string('username')->nullable()->unique()->after('last_name');
            $table->string('gender', 10)->nullable()->after('email');
            $table->date('date_of_birth')->nullable()->after('gender');
            $table->foreignId('nationality_id')->nullable()->after('date_of_birth')->constrained('nationalities')->nullOnDelete();
            $table->boolean('is_married')->default(false)->after('nationality_id');
            $table->string('phone')->nullable()->after('is_married');
            $table->string('status', 20)->default('active')->after('phone');
            $table->index('status');
        });

        // Best-effort backfill of name parts for existing rows (username is set by seeders).
        DB::statement("UPDATE users SET first_name = split_part(name, ' ', 1) WHERE first_name IS NULL");
        DB::statement("UPDATE users SET last_name = NULLIF(trim(substring(name from position(' ' in name) + 1)), '') WHERE last_name IS NULL");
        DB::statement("UPDATE users SET last_name = first_name WHERE last_name IS NULL");

        // NOTE: the legacy single `role` column is kept (vestigial) so existing data
        // isn't lost; the roles() relation is now the source of truth. It can be
        // dropped in a later cleanup migration once all data is on the pivot.
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('nationality_id');
            $table->dropIndex(['status']);
            $table->dropUnique(['username']);
            $table->dropColumn([
                'first_name', 'middle_name', 'last_name', 'username',
                'gender', 'date_of_birth', 'is_married', 'phone', 'status',
            ]);
        });

        Schema::dropIfExists('role_user');
        Schema::dropIfExists('roles');
    }
};
