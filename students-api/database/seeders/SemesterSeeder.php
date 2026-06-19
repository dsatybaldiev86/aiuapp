<?php

namespace Database\Seeders;

use App\Models\Semester;
use Illuminate\Database\Seeder;

class SemesterSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([2025, 2026, 2027] as $year) {
            foreach (['spring', 'summer', 'fall'] as $term) {
                Semester::updateOrCreate(['term' => $term, 'year' => $year], []);
            }
        }

        // Default the current semester if none is set yet.
        if (! Semester::where('is_current', true)->exists()) {
            Semester::where('term', 'summer')->where('year', 2026)->update(['is_current' => true]);
        }
    }
}
