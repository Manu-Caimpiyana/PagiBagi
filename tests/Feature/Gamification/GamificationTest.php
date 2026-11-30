<?php

namespace Tests\Feature\Gamification;

use App\Models\CollectionSubmission;
use App\Models\Contribution;
use App\Models\Fund;
use App\Models\Rayon;
use App\Models\Rombel;
use App\Models\User;
use App\Services\Gamification\GamificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GamificationTest extends TestCase
{
    use RefreshDatabase;

    private function createFunds(): array
    {
        $masjid = Fund::create([
            'code' => 'INF',
            'name' => 'Infak Masjid',
            'type' => 'masjid',
            'slug' => 'infak-masjid',
            'status' => 'active',
        ]);

        $pagiBerbagi = Fund::create([
            'code' => 'PGB',
            'name' => 'Dana Pagi Berbagi',
            'type' => 'pagi_berbagi',
            'slug' => 'dana-pagi-berbagi',
            'status' => 'active',
        ]);

        return [$masjid, $pagiBerbagi];
    }

    public function test_gamification_authorization_and_public_home_visibility(): void
    {
        $this->get(route('gamifikasi.index'))->assertRedirect(route('login'));

        $siswa = User::factory()->create(['must_change_password' => false]);
        $sekretaris = User::factory()->sekretaris()->create(['must_change_password' => false]);
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);

        foreach ([$siswa, $sekretaris, $guruPj, $kepsek] as $user) {
            $this->actingAs($user)->get(route('gamifikasi.index'))->assertOk();
        }

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-lb-panel="rombel"', false)
            ->assertSee('data-lb-panel="rayon"', false)
            ->assertDontSee('data-lb-panel="siswa"', false);
    }

    public function test_points_and_streak_bonus_calculation(): void
    {
        [$masjid, $pagiBerbagi] = $this->createFunds();
        $rombel = Rombel::create(['name' => 'X RPL 1', 'academic_year' => '2026/2027', 'grade_level' => 10, 'is_active' => true]);
        $sekretaris = User::factory()->sekretaris()->create(['rombel_id' => $rombel->id, 'must_change_password' => false]);
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $siswa = User::factory()->create(['rombel_id' => $rombel->id, 'must_change_password' => false]);

        $dates = ['2026-11-06', '2026-11-13', '2026-11-20', '2026-11-27'];
        foreach ($dates as $index => $date) {
            $sub = CollectionSubmission::create([
                'rombel_id' => $rombel->id,
                'collection_date' => $date,
                'submitted_by' => $sekretaris->id,
                'status' => 'verified',
                'submitted_at' => now(),
                'verified_by' => $guruPj->id,
                'verified_at' => now(),
            ]);

            Contribution::create([
                'submission_id' => $sub->id,
                'user_id' => $siswa->id,
                'fund_id' => $masjid->id,
                'amount' => 2000,
            ]);

            // Multi-dana di hari yang sama tetap dihitung 10 poin untuk hari tersebut
            if ($index === 0) {
                Contribution::create([
                    'submission_id' => $sub->id,
                    'user_id' => $siswa->id,
                    'fund_id' => $pagiBerbagi->id,
                    'amount' => 3000,
                ]);
            }
        }

        // Setoran draft tidak menambah poin
        $draftSub = CollectionSubmission::create([
            'rombel_id' => $rombel->id,
            'collection_date' => '2026-12-04',
            'submitted_by' => $sekretaris->id,
            'status' => 'draft',
        ]);
        Contribution::create([
            'submission_id' => $draftSub->id,
            'user_id' => $siswa->id,
            'fund_id' => $masjid->id,
            'amount' => 50000,
        ]);

        $stats = app(GamificationService::class)->calculateStudentPointsAndStreaks($siswa->id, $rombel->id);
        $this->assertSame(4, $stats['verified_fridays_count']);
        $this->assertSame(4, $stats['current_streak']);
        $this->assertSame(4, $stats['best_streak']);
        $this->assertSame(40, $stats['base_points']);
        $this->assertSame(5, $stats['bonus_points']);
        $this->assertSame(45, $stats['total_points']);
        $this->assertTrue($stats['badges']['infak_pertama']);
        $this->assertTrue($stats['badges']['konsisten_4_minggu']);
    }

    public function test_four_automatic_badges_and_fair_rombel_rayon_ranking(): void
    {
        [$masjid] = $this->createFunds();

        $rayonA = Rayon::create(['code' => 'CIA-1', 'name' => 'Ciawi 1', 'mentor_name' => 'Pembina A']);
        $rayonB = Rayon::create(['code' => 'TJR-1', 'name' => 'Tajur 1', 'mentor_name' => 'Pembina B']);

        $rombelKecil = Rombel::create(['name' => 'X Kecil', 'academic_year' => '2026/2027', 'grade_level' => 10, 'is_active' => true]);
        $rombelBesar = Rombel::create(['name' => 'X Besar', 'academic_year' => '2026/2027', 'grade_level' => 10, 'is_active' => true]);

        $sekKecil = User::factory()->sekretaris()->create(['rombel_id' => $rombelKecil->id, 'rayon_id' => $rayonA->id, 'must_change_password' => false]);
        $siswaKecil = User::factory()->create(['rombel_id' => $rombelKecil->id, 'rayon_id' => $rayonA->id, 'must_change_password' => false]);

        $sekBesar = User::factory()->sekretaris()->create(['rombel_id' => $rombelBesar->id, 'rayon_id' => $rayonB->id, 'must_change_password' => false]);
        $siswaBesar1 = User::factory()->create(['rombel_id' => $rombelBesar->id, 'rayon_id' => $rayonB->id, 'must_change_password' => false]);
        $siswaBesar2 = User::factory()->create(['rombel_id' => $rombelBesar->id, 'rayon_id' => $rayonB->id, 'must_change_password' => false]);
        $siswaBesar3 = User::factory()->create(['rombel_id' => $rombelBesar->id, 'rayon_id' => $rayonB->id, 'must_change_password' => false]);

        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);

        $subKecil = CollectionSubmission::create([
            'rombel_id' => $rombelKecil->id,
            'collection_date' => '2026-11-27',
            'submitted_by' => $sekKecil->id,
            'status' => 'verified',
            'submitted_at' => now(),
            'verified_by' => $guruPj->id,
            'verified_at' => now(),
        ]);
        // 100% anggota aktif rombelKecil berinfak -> Satu Kelas Kompak & 100.0 pts
        Contribution::create(['submission_id' => $subKecil->id, 'user_id' => $sekKecil->id, 'fund_id' => $masjid->id, 'amount' => 2000]);
        Contribution::create(['submission_id' => $subKecil->id, 'user_id' => $siswaKecil->id, 'fund_id' => $masjid->id, 'amount' => 2000]);

        $subBesar = CollectionSubmission::create([
            'rombel_id' => $rombelBesar->id,
            'collection_date' => '2026-11-27',
            'submitted_by' => $sekBesar->id,
            'status' => 'verified',
            'submitted_at' => now(),
            'verified_by' => $guruPj->id,
            'verified_at' => now(),
        ]);
        // Hanya 2 dari 4 anggota rombelBesar berinfak (meski nominal lebih besar) -> 50.0 pts
        Contribution::create(['submission_id' => $subBesar->id, 'user_id' => $sekBesar->id, 'fund_id' => $masjid->id, 'amount' => 50000]);
        Contribution::create(['submission_id' => $subBesar->id, 'user_id' => $siswaBesar1->id, 'fund_id' => $masjid->id, 'amount' => 50000]);

        $service = app(GamificationService::class);
        $service->invalidateCache();
        $leaderboards = $service->getLeaderboards();

        $this->assertSame('X Kecil', $leaderboards['rombels'][0]['name']);
        $this->assertSame(100.0, $leaderboards['rombels'][0]['total_points']);
        $this->assertSame(100, $leaderboards['rombels'][0]['consistency_pct']);
        $this->assertTrue($leaderboards['rombels'][0]['satu_kelas_kompak']);
        $this->assertSame(50.0, $leaderboards['rombels'][1]['total_points']);
        $this->assertSame(50, $leaderboards['rombels'][1]['consistency_pct']);
        $this->assertFalse($leaderboards['rombels'][1]['satu_kelas_kompak']);

        $this->assertSame('Ciawi 1', $leaderboards['rayons'][0]['name']);
        $this->assertSame(100.0, $leaderboards['rayons'][0]['total_points']);
        $this->assertTrue($leaderboards['rayons'][0]['rayon_teraktif']);
        $this->assertSame(50.0, $leaderboards['rayons'][1]['total_points']);
        $this->assertFalse($leaderboards['rayons'][1]['rayon_teraktif']);
        $this->assertSame([], $leaderboards['students']);
    }

    public function test_leaderboard_only_shows_rombel_and_rayon_without_individual_students(): void
    {
        [$masjid] = $this->createFunds();
        $rombel = Rombel::create(['name' => 'XI RPL 1', 'academic_year' => '2026/2027', 'grade_level' => 11, 'is_active' => true]);
        $sekretaris = User::factory()->sekretaris()->create(['rombel_id' => $rombel->id, 'must_change_password' => false]);
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);

        $siswaNominalBesar = User::factory()->create(['name' => 'Siswa Nominal Besar', 'rombel_id' => $rombel->id, 'must_change_password' => false]);
        $siswaKonsisten = User::factory()->create(['name' => 'Siswa Konsisten', 'rombel_id' => $rombel->id, 'must_change_password' => false]);

        foreach (['2026-11-06', '2026-11-13', '2026-11-20', '2026-11-27'] as $idx => $date) {
            $sub = CollectionSubmission::create([
                'rombel_id' => $rombel->id,
                'collection_date' => $date,
                'submitted_by' => $sekretaris->id,
                'status' => 'verified',
                'submitted_at' => now(),
                'verified_by' => $guruPj->id,
                'verified_at' => now(),
            ]);

            Contribution::create([
                'submission_id' => $sub->id,
                'user_id' => $siswaKonsisten->id,
                'fund_id' => $masjid->id,
                'amount' => 1000,
            ]);

            if ($idx === 0) {
                Contribution::create([
                    'submission_id' => $sub->id,
                    'user_id' => $siswaNominalBesar->id,
                    'fund_id' => $masjid->id,
                    'amount' => 50000,
                ]);
            }
        }

        app(GamificationService::class)->invalidateCache();

        // Tab Siswa tidak ada di papan peringkat, nama siswa lain & nominal tidak tampil, kartu pribadi tetap ada
        $this->actingAs($siswaKonsisten)
            ->get(route('gamifikasi.index'))
            ->assertOk()
            ->assertSee('data-folder-tab="rombel"', false)
            ->assertSee('data-folder-tab="rayon"', false)
            ->assertDontSee('data-folder-tab="siswa"', false)
            ->assertDontSee('data-folder-panel="siswa"', false)
            ->assertDontSee('Siswa Nominal Besar')
            ->assertDontSee('50.000')
            ->assertDontSee('1.000')
            ->assertSee('45 Poin Partisipasi');
    }
}
