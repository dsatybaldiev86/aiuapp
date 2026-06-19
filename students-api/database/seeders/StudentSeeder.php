<?php

namespace Database\Seeders;

use App\Enums\Department;
use App\Models\Student;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class StudentSeeder extends Seeder
{
    public function run(): void
    {
        // Ported from the frontend local dummy data (app/data/students.ts).
        $students = [
            ['student_number' => '24000001', 'first_name' => 'Alex', 'last_name' => 'Smith', 'gender' => 'male', 'date_of_birth' => '2002-03-14', 'nationality_id' => 1, 'email' => 'alex.smith@example.com', 'phone' => '+1 202 555 0114', 'photo_url' => 'https://i.pravatar.cc/128?u=s1', 'status' => 'active', 'created_at' => '2024-09-01T08:30:00Z', 'updated_at' => '2025-01-12T10:15:00Z'],
            ['student_number' => '24000002', 'first_name' => 'Jordan', 'last_name' => 'Brown', 'gender' => 'female', 'date_of_birth' => '2001-07-22', 'nationality_id' => 2, 'email' => 'jordan.brown@example.com', 'phone' => '+44 20 7946 0958', 'photo_url' => 'https://i.pravatar.cc/128?u=s2', 'status' => 'active', 'created_at' => '2024-09-01T09:05:00Z', 'updated_at' => '2025-02-03T14:20:00Z'],
            ['student_number' => '24000003', 'first_name' => 'Taylor', 'last_name' => 'Green', 'gender' => 'other', 'date_of_birth' => '2003-11-30', 'nationality_id' => 3, 'email' => 'taylor.green@example.com', 'phone' => '+33 1 70 18 99 00', 'photo_url' => 'https://i.pravatar.cc/128?u=s3', 'status' => 'suspended', 'created_at' => '2024-09-02T11:45:00Z', 'updated_at' => '2025-03-18T09:50:00Z'],
            ['student_number' => '23000001', 'first_name' => 'Morgan', 'last_name' => 'White', 'gender' => 'male', 'date_of_birth' => '2000-01-09', 'nationality_id' => 4, 'email' => 'morgan.white@example.com', 'phone' => '+49 30 901820', 'photo_url' => 'https://i.pravatar.cc/128?u=s4', 'status' => 'graduated', 'created_at' => '2023-09-01T08:00:00Z', 'updated_at' => '2024-06-30T16:00:00Z'],
            ['student_number' => '24000004', 'first_name' => 'Casey', 'last_name' => 'Gray', 'gender' => 'female', 'date_of_birth' => '2002-05-17', 'nationality_id' => 5, 'email' => 'casey.gray@example.com', 'phone' => '+81 3 3224 9999', 'photo_url' => 'https://i.pravatar.cc/128?u=s5', 'status' => 'active', 'created_at' => '2024-09-01T07:55:00Z', 'updated_at' => '2025-01-29T12:10:00Z'],
            ['student_number' => '24000005', 'first_name' => 'Jamie', 'last_name' => 'Johnson', 'gender' => 'male', 'date_of_birth' => '2001-09-03', 'nationality_id' => 6, 'email' => 'jamie.johnson@example.com', 'phone' => '+61 2 9374 4000', 'photo_url' => 'https://i.pravatar.cc/128?u=s6', 'status' => 'active', 'created_at' => '2024-09-03T10:20:00Z', 'updated_at' => '2025-02-14T08:40:00Z'],
            ['student_number' => '24000006', 'first_name' => 'Riley', 'last_name' => 'Davis', 'gender' => 'female', 'date_of_birth' => '2003-02-25', 'nationality_id' => 7, 'email' => 'riley.davis@example.com', 'phone' => '+1 416 555 0186', 'photo_url' => 'https://i.pravatar.cc/128?u=s7', 'status' => 'inactive', 'created_at' => '2024-09-01T13:15:00Z', 'updated_at' => '2025-04-01T11:05:00Z'],
            ['student_number' => '23000002', 'first_name' => 'Kelly', 'last_name' => 'Wilson', 'gender' => 'female', 'date_of_birth' => '2000-12-11', 'nationality_id' => 8, 'email' => 'kelly.wilson@example.com', 'phone' => '+55 11 4002 8922', 'photo_url' => 'https://i.pravatar.cc/128?u=s8', 'status' => 'graduated', 'created_at' => '2023-09-01T08:00:00Z', 'updated_at' => '2024-06-30T16:00:00Z'],
            ['student_number' => '24000007', 'first_name' => 'Drew', 'last_name' => 'Moore', 'gender' => 'male', 'date_of_birth' => '2002-08-19', 'nationality_id' => 9, 'email' => 'drew.moore@example.com', 'phone' => '+91 22 6789 0000', 'photo_url' => 'https://i.pravatar.cc/128?u=s9', 'status' => 'active', 'created_at' => '2024-09-02T09:30:00Z', 'updated_at' => '2025-03-22T15:45:00Z'],
            ['student_number' => '24000008', 'first_name' => 'Jordan', 'last_name' => 'Taylor', 'gender' => 'other', 'date_of_birth' => '2001-04-07', 'nationality_id' => 10, 'email' => 'jordan.taylor@example.com', 'phone' => '+34 91 123 4567', 'photo_url' => 'https://i.pravatar.cc/128?u=s10', 'status' => 'active', 'created_at' => '2024-09-01T08:45:00Z', 'updated_at' => '2025-01-18T10:30:00Z'],
            ['student_number' => '24000009', 'first_name' => 'Morgan', 'last_name' => 'Anderson', 'gender' => 'female', 'date_of_birth' => '2003-06-28', 'nationality_id' => 5, 'email' => 'morgan.anderson@example.com', 'phone' => '+81 6 6263 1010', 'photo_url' => 'https://i.pravatar.cc/128?u=s11', 'status' => 'active', 'created_at' => '2024-09-04T11:00:00Z', 'updated_at' => '2025-02-26T09:15:00Z'],
            ['student_number' => '24000010', 'first_name' => 'Casey', 'last_name' => 'Thomas', 'gender' => 'male', 'date_of_birth' => '2000-10-15', 'nationality_id' => 6, 'email' => 'casey.thomas@example.com', 'phone' => '+61 3 9001 2233', 'photo_url' => 'https://i.pravatar.cc/128?u=s12', 'status' => 'inactive', 'created_at' => '2024-09-01T07:40:00Z', 'updated_at' => '2025-03-30T13:25:00Z'],
            ['student_number' => '24000011', 'first_name' => 'Jamie', 'last_name' => 'Jackson', 'gender' => 'male', 'date_of_birth' => '2002-01-21', 'nationality_id' => 1, 'email' => 'jamie.jackson@example.com', 'phone' => '+1 312 555 0143', 'photo_url' => 'https://i.pravatar.cc/128?u=s13', 'status' => 'inactive', 'created_at' => '2024-09-02T10:10:00Z', 'updated_at' => '2025-04-05T16:50:00Z'],
            ['student_number' => '24000012', 'first_name' => 'Riley', 'last_name' => 'White', 'gender' => 'female', 'date_of_birth' => '2001-11-12', 'nationality_id' => 2, 'email' => 'riley.white@example.com', 'phone' => '+44 161 496 0000', 'photo_url' => 'https://i.pravatar.cc/128?u=s14', 'status' => 'suspended', 'created_at' => '2024-09-01T09:50:00Z', 'updated_at' => '2025-03-11T08:05:00Z'],
            ['student_number' => '24000013', 'first_name' => 'Kelly', 'last_name' => 'Harris', 'gender' => 'female', 'date_of_birth' => '2003-09-05', 'nationality_id' => 3, 'email' => 'kelly.harris@example.com', 'phone' => '+33 4 91 00 11 22', 'photo_url' => 'https://i.pravatar.cc/128?u=s15', 'status' => 'active', 'created_at' => '2024-09-03T12:35:00Z', 'updated_at' => '2025-02-08T11:40:00Z'],
            ['student_number' => '23000003', 'first_name' => 'Drew', 'last_name' => 'Martin', 'gender' => 'male', 'date_of_birth' => '2000-07-08', 'nationality_id' => 4, 'email' => 'drew.martin@example.com', 'phone' => '+49 89 12345678', 'photo_url' => 'https://i.pravatar.cc/128?u=s16', 'status' => 'graduated', 'created_at' => '2023-09-01T08:00:00Z', 'updated_at' => '2024-06-30T16:00:00Z'],
            ['student_number' => '24000014', 'first_name' => 'Alex', 'last_name' => 'Thompson', 'gender' => 'male', 'date_of_birth' => '2002-12-02', 'nationality_id' => 5, 'email' => 'alex.thompson@example.com', 'phone' => '+81 75 343 0000', 'photo_url' => 'https://i.pravatar.cc/128?u=s17', 'status' => 'inactive', 'created_at' => '2024-09-01T08:25:00Z', 'updated_at' => '2025-01-24T14:55:00Z'],
            ['student_number' => '24000015', 'first_name' => 'Jordan', 'last_name' => 'Garcia', 'gender' => 'female', 'date_of_birth' => '2001-03-29', 'nationality_id' => 6, 'email' => 'jordan.garcia@example.com', 'phone' => '+61 7 3000 4000', 'photo_url' => 'https://i.pravatar.cc/128?u=s18', 'status' => 'active', 'created_at' => '2024-09-02T09:00:00Z', 'updated_at' => '2025-03-02T10:20:00Z'],
            ['student_number' => '24000016', 'first_name' => 'Taylor', 'last_name' => 'Rodriguez', 'gender' => 'other', 'date_of_birth' => '2003-05-16', 'nationality_id' => 1, 'email' => 'taylor.rodriguez@example.com', 'phone' => '+1 213 555 0190', 'photo_url' => 'https://i.pravatar.cc/128?u=s19', 'status' => 'suspended', 'created_at' => '2024-09-04T13:45:00Z', 'updated_at' => '2025-04-09T09:35:00Z'],
            ['student_number' => '23000004', 'first_name' => 'Morgan', 'last_name' => 'Lopez', 'gender' => 'female', 'date_of_birth' => '2000-08-23', 'nationality_id' => 2, 'email' => 'morgan.lopez@example.com', 'phone' => '+44 113 200 0000', 'photo_url' => 'https://i.pravatar.cc/128?u=s20', 'status' => 'graduated', 'created_at' => '2023-09-01T08:00:00Z', 'updated_at' => '2024-06-30T16:00:00Z'],
        ];

        foreach ($students as $student) {
            $student['department'] = Arr::random(Department::values());

            Student::updateOrCreate(
                ['student_number' => $student['student_number']],
                $student
            );
        }
    }
}
