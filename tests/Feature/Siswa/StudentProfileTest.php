<?php

namespace Tests\Feature\Siswa;

use App\Models\CollectionSubmission;
use App\Models\Contribution;
use App\Models\Fund;
use App\Models\Rayon;
use App\Models\Rombel;
use App\Models\User;
use App\Services\Students\StudentContributionSummaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function createSetup(): array
    {
        $rombel = Rombel::create(['name' => 'X PPLG 1', 'academic_year' => '2026/2027', 'grade_level' => 10, 'is_active' => true]);
        $rayon = Rayon::create(['code' => 'TJR-1', 'name' => 'Rayon Tajur 1', 'mentor_name' => 'Bu Pembina', 'is_active' => true]);

        $siswa = User::factory()->create([
            'name' => 'Siswa Uji',
            'nis' => '12400001',
            'rombel_id' => $rombel->id,
            'rayon_id' => $rayon->id,
            'must_change_password' => false,
        ]);

        $otherSiswa = User::factory()->create([
            'name' => 'Siswa Tetangga',
            'nis' => '12400002',
            'rombel_id' => $rombel->id,
            'rayon_id' => $rayon->id,
            'must_change_password' => false,
        ]);

        $sekretaris = User::factory()->sekretaris()->create([
            'rombel_id' => $rombel->id,
            'rayon_id' => $rayon->id,
            'must_change_password' => false,
        ]);

        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);

        $masjid = Fund::create([
            'code' => 'INF',
            'name' => 'Infak Masjid',
            'type' => 'masjid',
            'status' => 'active',
        ]);

        $pagiBerbagi = Fund::create([
            'code' => 'PGB',
            'name' => 'Dana Pagi Berbagi',
            'type' => 'pagi_berbagi',
            'status' => 'active',
        ]);

        return compact('rombel', 'rayon', 'siswa', 'otherSiswa', 'sekretaris', 'guruPj', 'kepsek', 'masjid', 'pagiBerbagi');
    }

    public function test_siswa_and_sekretaris_can_access_profile_while_guru_pj_and_kepala_sekolah_get_403(): void
    {
        $data = $this->createSetup();

        $this->actingAs($data['siswa'])->get(route('siswa.profil.index'))->assertOk();
        $this->actingAs($data['sekretaris'])->get(route('siswa.profil.index'))->assertOk();

        foreach ([$data['guruPj'], $data['kepsek']] as $unauthorized) {
            $this->actingAs($unauthorized)->get(route('siswa.profil.index'))->assertStatus(403);
            $this->actingAs($unauthorized)->patch(route('siswa.profil.avatar.update'), [])->assertStatus(403);
            $this->actingAs($unauthorized)->delete(route('siswa.profil.avatar.destroy'))->assertStatus(403);
        }
    }

    public function test_profile_isolates_student_data_from_other_students(): void
    {
        $data = $this->createSetup();

        $submission = CollectionSubmission::create([
            'rombel_id' => $data['rombel']->id,
            'collection_date' => '2026-11-27',
            'submitted_by' => $data['sekretaris']->id,
            'status' => 'verified',
            'submitted_at' => now(),
            'verified_by' => $data['guruPj']->id,
            'verified_at' => now(),
        ]);

        Contribution::create([
            'submission_id' => $submission->id,
            'user_id' => $data['siswa']->id,
            'fund_id' => $data['masjid']->id,
            'amount' => 10000,
        ]);

        Contribution::create([
            'submission_id' => $submission->id,
            'user_id' => $data['otherSiswa']->id,
            'fund_id' => $data['masjid']->id,
            'amount' => 99000,
        ]);

        $this->actingAs($data['siswa'])
            ->get(route('siswa.profil.index'))
            ->assertOk()
            ->assertSee('10.000')
            ->assertDontSee('99.000');
    }

    public function test_verified_vs_pending_verification_separation(): void
    {
        $data = $this->createSetup();

        $verifiedSub = CollectionSubmission::create([
            'rombel_id' => $data['rombel']->id,
            'collection_date' => '2026-11-20',
            'submitted_by' => $data['sekretaris']->id,
            'status' => 'verified',
            'submitted_at' => now()->subWeek(),
            'verified_by' => $data['guruPj']->id,
            'verified_at' => now()->subWeek(),
        ]);

        $submittedSub = CollectionSubmission::create([
            'rombel_id' => $data['rombel']->id,
            'collection_date' => '2026-11-27',
            'submitted_by' => $data['sekretaris']->id,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        Contribution::create([
            'submission_id' => $verifiedSub->id,
            'user_id' => $data['siswa']->id,
            'fund_id' => $data['masjid']->id,
            'amount' => 15000,
        ]);

        Contribution::create([
            'submission_id' => $submittedSub->id,
            'user_id' => $data['siswa']->id,
            'fund_id' => $data['pagiBerbagi']->id,
            'amount' => 25000,
        ]);

        $metrics = app(StudentContributionSummaryService::class)->getMetricsForStudent($data['siswa']);
        $this->assertSame(15000, $metrics['grand_verified_total']);
        $this->assertSame(1, $metrics['verified_fridays_count']);
        $this->assertSame(1, $metrics['current_streak']);

        $this->actingAs($data['siswa'])
            ->get(route('siswa.profil.index'))
            ->assertOk();

        $this->actingAs($data['siswa'])
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->getJson(route('siswa.profil.index'))
            ->assertOk()
            ->assertSee('Terverifikasi')
            ->assertSee('Menunggu Verifikasi')
            ->assertSee('25.000');
    }

    public function test_streak_and_multi_fund_same_friday_accuracy(): void
    {
        $data = $this->createSetup();

        $sub1 = CollectionSubmission::create([
            'rombel_id' => $data['rombel']->id,
            'collection_date' => '2026-11-06',
            'submitted_by' => $data['sekretaris']->id,
            'status' => 'verified',
            'submitted_at' => now(),
            'verified_by' => $data['guruPj']->id,
            'verified_at' => now(),
        ]);
        $sub2 = CollectionSubmission::create([
            'rombel_id' => $data['rombel']->id,
            'collection_date' => '2026-11-13',
            'submitted_by' => $data['sekretaris']->id,
            'status' => 'verified',
            'submitted_at' => now(),
            'verified_by' => $data['guruPj']->id,
            'verified_at' => now(),
        ]);
        $sub3 = CollectionSubmission::create([
            'rombel_id' => $data['rombel']->id,
            'collection_date' => '2026-11-20',
            'submitted_by' => $data['sekretaris']->id,
            'status' => 'verified',
            'submitted_at' => now(),
            'verified_by' => $data['guruPj']->id,
            'verified_at' => now(),
        ]);
        $sub4 = CollectionSubmission::create([
            'rombel_id' => $data['rombel']->id,
            'collection_date' => '2026-11-27',
            'submitted_by' => $data['sekretaris']->id,
            'status' => 'verified',
            'submitted_at' => now(),
            'verified_by' => $data['guruPj']->id,
            'verified_at' => now(),
        ]);

        // Jumat 1: 2 dana sekaligus -> dihitung 1 Jumat
        Contribution::create(['submission_id' => $sub1->id, 'user_id' => $data['siswa']->id, 'fund_id' => $data['masjid']->id, 'amount' => 5000]);
        Contribution::create(['submission_id' => $sub1->id, 'user_id' => $data['siswa']->id, 'fund_id' => $data['pagiBerbagi']->id, 'amount' => 5000]);
        // Jumat 2: hadir
        Contribution::create(['submission_id' => $sub2->id, 'user_id' => $data['siswa']->id, 'fund_id' => $data['masjid']->id, 'amount' => 5000]);
        // Jumat 3: absen (tidak ada kontribusi -> streak putus, best_streak = 2)
        // Jumat 4: hadir -> current_streak = 1
        Contribution::create(['submission_id' => $sub4->id, 'user_id' => $data['siswa']->id, 'fund_id' => $data['masjid']->id, 'amount' => 10000]);

        $metrics = app(StudentContributionSummaryService::class)->getMetricsForStudent($data['siswa']);
        $this->assertSame(25000, $metrics['grand_verified_total']);
        $this->assertSame(3, $metrics['verified_fridays_count']);
        $this->assertSame(1, $metrics['current_streak']);
        $this->assertSame(2, $metrics['best_streak']);
    }

    public function test_history_filters_by_fund_and_month(): void
    {
        $data = $this->createSetup();

        $novSub = CollectionSubmission::create([
            'rombel_id' => $data['rombel']->id,
            'collection_date' => '2026-11-20',
            'submitted_by' => $data['sekretaris']->id,
            'status' => 'verified',
            'submitted_at' => now(),
            'verified_by' => $data['guruPj']->id,
            'verified_at' => now(),
        ]);

        $octSub = CollectionSubmission::create([
            'rombel_id' => $data['rombel']->id,
            'collection_date' => '2026-10-23',
            'submitted_by' => $data['sekretaris']->id,
            'status' => 'verified',
            'submitted_at' => now(),
            'verified_by' => $data['guruPj']->id,
            'verified_at' => now(),
        ]);

        Contribution::create(['submission_id' => $novSub->id, 'user_id' => $data['siswa']->id, 'fund_id' => $data['masjid']->id, 'amount' => 11000]);
        Contribution::create(['submission_id' => $octSub->id, 'user_id' => $data['siswa']->id, 'fund_id' => $data['pagiBerbagi']->id, 'amount' => 22000]);

        $this->actingAs($data['siswa'])
            ->get(route('siswa.profil.index', ['fund_id' => $data['masjid']->id, 'month' => '2026-11']))
            ->assertOk();

        $this->actingAs($data['siswa'])
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->getJson(route('siswa.profil.index', ['fund_id' => $data['masjid']->id, 'month' => '2026-11']))
            ->assertOk()
            ->assertSee('20 November 2026')
            ->assertDontSee('23 Oktober 2026');
    }

    public function test_avatar_upload_replaces_old_file_rejects_invalid_and_delete_clears_avatar(): void
    {
        $data = $this->createSetup();
        $siswa = $data['siswa'];

        // Tolak file bukan gambar
        $this->actingAs($siswa)
            ->patch(route('siswa.profil.avatar.update'), [
                'avatar' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('avatar');

        // Unggah foto pertama
        $this->actingAs($siswa)
            ->patch(route('siswa.profil.avatar.update'), [
                'avatar' => UploadedFile::fake()->image('avatar1.jpg'),
            ])
            ->assertRedirect(route('siswa.profil.index'));

        $firstPath = $siswa->fresh()->avatar_path;
        $this->assertNotNull($firstPath);
        Storage::disk('public')->assertExists($firstPath);

        // Ganti dengan foto kedua -> foto pertama terhapus
        $this->actingAs($siswa)
            ->patch(route('siswa.profil.avatar.update'), [
                'avatar' => UploadedFile::fake()->image('avatar2.png'),
            ])
            ->assertRedirect(route('siswa.profil.index'));

        $secondPath = $siswa->fresh()->avatar_path;
        $this->assertNotNull($secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        // Hapus foto -> avatar_path null & file terhapus
        $this->actingAs($siswa)
            ->delete(route('siswa.profil.avatar.destroy'))
            ->assertRedirect(route('siswa.profil.index'));

        $this->assertNull($siswa->fresh()->avatar_path);
        Storage::disk('public')->assertMissing($secondPath);
    }
}
