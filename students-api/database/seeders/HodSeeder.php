<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use App\Support\UserCodeGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HodSeeder extends Seeder
{
    public function run(): void
    {
        $hodRole = Role::where('slug', 'head_of_department')->first();
        if (! $hodRole) {
            return;
        }

        $hods = [
            ['first' => 'Daniiar', 'last' => 'Satybaldiev', 'username' => 'dsatybaldiev', 'department' => 'COM'],
            ['first' => 'Sherali', 'last' => 'Matanov', 'username' => 'smatanov', 'department' => 'MAT'],
        ];

        foreach ($hods as $h) {
            DB::transaction(function () use ($h, $hodRole) {
                $user = User::firstOrNew(['username' => $h['username']]);
                $user->fill([
                    'first_name' => $h['first'],
                    'last_name' => $h['last'],
                    'email' => $h['username'] . '@aiu.edu.kg',
                    'password' => 'password', // hashed by the model cast
                    'status' => 'active',
                    'department' => $h['department'],
                ]);
                if (empty($user->code)) {
                    $user->code = app(UserCodeGenerator::class)->next();
                }
                $user->save();
                $user->roles()->syncWithoutDetaching([$hodRole->id]);
            });
        }
    }
}
