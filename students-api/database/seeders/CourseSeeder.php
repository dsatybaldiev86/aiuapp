<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;

class CourseSeeder extends Seeder
{
    public function run(): void
    {
        $courses = [
            ['code' => 'CS101', 'credits' => 3, 'title_en' => 'Introduction to Programming', 'department' => 'COM'],
            ['code' => 'CS201', 'credits' => 3, 'title_en' => 'Data Structures', 'department' => 'COM'],
            ['code' => 'CS301', 'credits' => 3, 'title_en' => 'Algorithms', 'department' => 'COM'],
            ['code' => 'CS310', 'credits' => 3, 'title_en' => 'Database Systems', 'department' => 'COM'],
            ['code' => 'MAT101', 'credits' => 4, 'title_en' => 'Calculus I', 'department' => 'MAT'],
            ['code' => 'MAT201', 'credits' => 4, 'title_en' => 'Calculus II', 'department' => 'MAT'],
            ['code' => 'MAT210', 'credits' => 3, 'title_en' => 'Linear Algebra', 'department' => 'MAT'],
            ['code' => 'EE101', 'credits' => 3, 'title_en' => 'Circuit Analysis', 'department' => 'EEAIR'],
            ['code' => 'EE201', 'credits' => 3, 'title_en' => 'Digital Electronics', 'department' => 'EEAIR'],
            ['code' => 'IT201', 'credits' => 3, 'title_en' => 'Information Systems', 'department' => 'IEMIT'],
        ];

        foreach ($courses as $c) {
            Course::updateOrCreate(['code' => $c['code']], $c + [
                'grading_type' => 'regular',
                'manually_entering_grade' => false,
            ]);
        }

        // code => [type => [prerequisite codes]]
        $prereqs = [
            'CS201' => ['all' => ['CS101']],
            'CS301' => ['all' => ['CS201']],
            'CS310' => ['one_of' => ['CS101']],
            'MAT201' => ['all' => ['MAT101']],
            'MAT210' => ['one_of' => ['MAT101']],
            'EE201' => ['all' => ['EE101']],
        ];

        foreach ($prereqs as $code => $sets) {
            $course = Course::where('code', $code)->first();
            if (! $course) {
                continue;
            }
            $course->prerequisites()->detach();
            foreach ($sets as $type => $codes) {
                $ids = Course::whereIn('code', $codes)->pluck('id');
                foreach ($ids as $id) {
                    $course->prerequisites()->attach($id, ['type' => $type]);
                }
            }
        }
    }
}
