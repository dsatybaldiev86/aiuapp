<?php

namespace Database\Seeders;

use App\Enums\Department;
use App\Models\Nationality;
use App\Models\Student;
use App\Support\StudentCredentialService;
use App\Support\StudentNumberGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class KyrgyzStudentSeeder extends Seeder
{
    public function run(): void
    {
        $kg = Nationality::firstOrCreate(['name' => 'Kyrgyzstan']);

        // [first, last, gender, date_of_birth]
        $students = [
            ['Aibek', 'Toktogulov', 'male', '2003-03-12'],
            ['Nurlan', 'Abdyldaev', 'male', '2002-07-21'],
            ['Aizada', 'Sydykova', 'female', '2004-01-09'],
            ['Bermet', 'Osmonova', 'female', '2003-11-30'],
            ['Erlan', 'Bekov', 'male', '2002-05-17'],
            ['Cholpon', 'Asanova', 'female', '2003-09-03'],
            ['Talant', 'Usenov', 'male', '2001-12-25'],
            ['Gulnara', 'Mamatova', 'female', '2004-02-14'],
            ['Azamat', 'Kydyrov', 'male', '2002-08-08'],
            ['Jyldyz', 'Sataeva', 'female', '2003-06-19'],
            ['Nurbek', 'Isakov', 'male', '2001-10-05'],
            ['Aiperi', 'Joldosheva', 'female', '2004-04-22'],
        ];

        foreach ($students as [$first, $last, $gender, $dob]) {
            $email = strtolower($first . '.' . $last) . '@example.com';
            if (Student::where('email', $email)->exists()) {
                continue;
            }

            DB::transaction(function () use ($first, $last, $gender, $dob, $email, $kg) {
                $student = new Student([
                    'first_name' => $first,
                    'last_name' => $last,
                    'gender' => $gender,
                    'date_of_birth' => $dob,
                    'nationality_id' => $kg->id,
                    'email' => $email,
                    'department' => Arr::random(Department::values()),
                    'status' => 'active',
                ]);
                $student->student_number = app(StudentNumberGenerator::class)->next();
                app(StudentCredentialService::class)->generateFor($student);
                $student->save();
            });
        }
    }
}
