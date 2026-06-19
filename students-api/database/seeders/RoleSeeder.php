<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /** slug => display name */
    public const ROLES = [
        'super_admin' => 'Super Admin',
        'admin' => 'Admin',
        'registrar' => 'Registrar',
        'head_of_department' => 'Head of Department',
        'student' => 'Student',
        'bachelor_student' => 'Bachelor Student',
        'postgraduate_student' => 'Postgraduate Student',
        'staff' => 'Staff',
        'academic_staff' => 'Academic Staff',
        'administrative_staff' => 'Administrative Staff',
        'part_time_instructor' => 'Part-Time Instructor',
        'instructor' => 'Instructor',
    ];

    public function run(): void
    {
        foreach (self::ROLES as $slug => $name) {
            Role::updateOrCreate(['slug' => $slug], ['name' => $name]);
        }
    }
}
