<?php

namespace Database\Seeders;

use App\Models\Rayon;
use App\Models\Rombel;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    /**
     * Seed initial rayons and active rombels.
     */
    public function run(): void
    {
        $rayons = [
            ['code' => 'CIA-1', 'name' => 'Ciawi 1', 'mentor_name' => 'Ust. Ahmad Fauzi'],
            ['code' => 'CIS-1', 'name' => 'Cisarua 1', 'mentor_name' => 'Ibu Siti Rahmawati'],
            ['code' => 'TAJ-1', 'name' => 'Tajur 1', 'mentor_name' => 'Bpk. Hendra Wijaya'],
        ];

        foreach ($rayons as $rayon) {
            Rayon::updateOrCreate(
                ['code' => $rayon['code']],
                ['name' => $rayon['name'], 'mentor_name' => $rayon['mentor_name']]
            );
        }

        $rombels = [
            ['name' => 'PPLG XI-1', 'academic_year' => '2026/2027', 'grade_level' => 11, 'is_active' => true],
            ['name' => 'PPLG XI-2', 'academic_year' => '2026/2027', 'grade_level' => 11, 'is_active' => true],
            ['name' => 'TJKT X-1', 'academic_year' => '2026/2027', 'grade_level' => 10, 'is_active' => true],
        ];

        foreach ($rombels as $rombel) {
            Rombel::updateOrCreate(
                ['name' => $rombel['name'], 'academic_year' => $rombel['academic_year']],
                ['grade_level' => $rombel['grade_level'], 'is_active' => $rombel['is_active']]
            );
        }
    }
}
