<?php

namespace Database\Seeders;

use App\Models\Fund;
use Illuminate\Database\Seeder;

class FundSeeder extends Seeder
{
    /**
     * Seed the two permanent active funds (Masjid & Pagi Berbagi).
     */
    public function run(): void
    {
        Fund::updateOrCreate(
            ['code' => 'MASJID'],
            [
                'name' => 'Infak Masjid',
                'type' => 'masjid',
                'slug' => 'infak-masjid',
                'description' => 'Dana rutin pembangunan dan kemakmuran masjid sekolah.',
                'status' => 'active',
            ]
        );

        Fund::updateOrCreate(
            ['code' => 'PAGI-BERBAGI'],
            [
                'name' => 'Dana Pagi Berbagi',
                'type' => 'pagi_berbagi',
                'slug' => 'dana-pagi-berbagi',
                'description' => 'Dana bantuan sosial untuk siswa dan warga sekitar sekolah.',
                'status' => 'active',
            ]
        );
    }
}
