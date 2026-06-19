<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'superadmin@example.com'],
            [
                'first_name' => 'Super',
                'last_name' => 'Admin',
                'username' => 'superadmin',
                'password' => Hash::make('password'),
                'status' => 'active',
            ]
        );

        $superAdmin = Role::where('slug', 'super_admin')->first();
        if ($superAdmin) {
            $user->roles()->syncWithoutDetaching([$superAdmin->id]);
        }
    }
}
