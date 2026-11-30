<?php

namespace Database\Seeders;

use App\Models\Rayon;
use App\Models\Rombel;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed initial accounts for all 4 application roles.
     */
    public function run(): void
    {
        $rayon = Rayon::where('code', 'CIA-1')->first();
        $rombel = Rombel::where('name', 'PPLG XI-1')->where('academic_year', '2026/2027')->first();

        User::updateOrCreate(
            ['nip' => '198501012010011001'],
            [
                'name' => 'Guru PJ Pagi Berbagi',
                'email' => 'gurupj@pagibagi.sch.id',
                'nis' => null,
                'password' => 'password123',
                'role' => 'guru_pj',
                'is_active' => true,
                'must_change_password' => false,
                'show_on_leaderboard' => false,
            ]
        );

        User::updateOrCreate(
            ['nip' => '197805122005011002'],
            [
                'name' => 'Kepala Sekolah',
                'email' => 'kepsek@pagibagi.sch.id',
                'nis' => null,
                'password' => 'password123',
                'role' => 'kepala_sekolah',
                'is_active' => true,
                'must_change_password' => false,
                'show_on_leaderboard' => false,
            ]
        );

        User::updateOrCreate(
            ['nis' => '12345601'],
            [
                'name' => 'Sekretaris Kelas',
                'email' => null,
                'nip' => null,
                'password' => 'password123',
                'role' => 'sekretaris',
                'rayon_id' => $rayon?->id,
                'rombel_id' => $rombel?->id,
                'is_active' => true,
                'must_change_password' => false,
                'show_on_leaderboard' => true,
            ]
        );

        User::updateOrCreate(
            ['nis' => '12345602'],
            [
                'name' => 'Siswa Contoh',
                'email' => null,
                'nip' => null,
                'password' => 'password123',
                'role' => 'siswa',
                'rayon_id' => $rayon?->id,
                'rombel_id' => $rombel?->id,
                'is_active' => true,
                'must_change_password' => false,
                'show_on_leaderboard' => true,
            ]
        );
    }
}
