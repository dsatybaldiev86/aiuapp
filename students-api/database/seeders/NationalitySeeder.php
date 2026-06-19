<?php

namespace Database\Seeders;

use App\Models\Nationality;
use Illuminate\Database\Seeder;

class NationalitySeeder extends Seeder
{
    public function run(): void
    {
        // ids match the frontend nationality_id mapping.
        $nationalities = [
            1 => 'United States',
            2 => 'United Kingdom',
            3 => 'France',
            4 => 'Germany',
            5 => 'Japan',
            6 => 'Australia',
            7 => 'Canada',
            8 => 'Brazil',
            9 => 'India',
            10 => 'Spain',
            11 => 'Kyrgyzstan',
        ];

        foreach ($nationalities as $id => $name) {
            Nationality::updateOrCreate(['id' => $id], ['name' => $name]);
        }
    }
}
