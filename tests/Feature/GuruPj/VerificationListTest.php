<?php

namespace Tests\Feature\GuruPj;

use App\Models\CollectionSubmission;
use App\Models\Expense;
use App\Models\Fund;
use App\Models\Rombel;
use App\Models\SubmissionFundTotal;
use App\Models\User;
use Database\Seeders\FundSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class VerificationListTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_guru_pj_can_access_verification_list(): void
    {
        $siswa = User::factory()->create(['must_change_password' => false]);
        $sekretaris = User::factory()->sekretaris()->create(['must_change_password' => false]);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);

        foreach ([$siswa, $sekretaris, $kepsek] as $unauthorized) {
            $this->actingAs($unauthorized)
                ->get(route('guru-pj.verifikasi.index'))
                ->assertStatus(403);
        }

        $this->actingAs($guruPj)
            ->get(route('guru-pj.verifikasi.index'))
            ->assertOk()
            ->assertSee('Verifikasi Setoran Mingguan');
    }

    public function test_filters_by_status_rombel_date_and_verified_fund_balance_summary(): void
    {
        $this->seed(FundSeeder::class);
        $masjid = Fund::where('code', 'MASJID')->firstOrFail();

        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $rombelA = Rombel::factory()->create(['name' => 'X PPLG 1']);
        $rombelB = Rombel::factory()->create(['name' => 'X PPLG 2']);
        $sekA = User::factory()->sekretaris()->create(['rombel_id' => $rombelA->id]);
        $sekB = User::factory()->sekretaris()->create(['rombel_id' => $rombelB->id]);

        $subSubmitted = CollectionSubmission::create([
            'rombel_id' => $rombelA->id,
            'collection_date' => '2026-11-27',
            'submitted_by' => $sekA->id,
            'submitted_at' => '2026-11-27 08:30:00',
            'physical_amount' => 100000,
            'status' => 'submitted',
        ]);
        SubmissionFundTotal::create([
            'submission_id' => $subSubmitted->id,
            'fund_id' => $masjid->id,
            'digital_amount' => 100000,
        ]);

        $subVerified = CollectionSubmission::create([
            'rombel_id' => $rombelB->id,
            'collection_date' => '2026-11-20',
            'submitted_by' => $sekB->id,
            'submitted_at' => '2026-11-20 08:30:00',
            'physical_amount' => 150000,
            'verified_by' => $guruPj->id,
            'verified_at' => '2026-11-20 10:00:00',
            'status' => 'verified',
        ]);
        SubmissionFundTotal::create([
            'submission_id' => $subVerified->id,
            'fund_id' => $masjid->id,
            'digital_amount' => 150000,
            'verified_amount' => 150000,
        ]);

        Expense::create([
            'fund_id' => $masjid->id,
            'title' => 'Operasional Masjid',
            'purpose_type' => 'operasional',
            'description' => 'Beli perlengkapan kebersihan',
            'beneficiary_name' => 'DKM',
            'expense_date' => '2026-11-21',
            'total_amount' => 40000,
            'status' => 'approved',
            'is_public' => true,
            'created_by' => $guruPj->id,
            'approved_by' => $guruPj->id,
            'approved_at' => '2026-11-21 10:00:00',
            'receipt_number' => 'NOTA/PB/2026/001',
        ]);

        // Default view (submitted): hanya X PPLG 1, saldo terverifikasi = 150.000 - 40.000 = 110.000
        $this->actingAs($guruPj)
            ->get(route('guru-pj.verifikasi.index'))
            ->assertOk()
            ->assertViewHas('totalVerifiedBalance', 110000)
            ->assertViewHas('statusCounts', fn (array $counts): bool => $counts['submitted'] === 1 && $counts['verified'] === 1)
            ->assertSee('X PPLG 1')
            ->assertSee('Rp 110.000');

        // Filter verified + rombelB + date range via Yajra DataTables AJAX
        $this->actingAs($guruPj)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->getJson(route('guru-pj.verifikasi.index', [
                'table' => 'submissions',
                'status' => 'verified',
                'rombel_id' => $rombelB->id,
                'date_from' => '2026-11-19',
                'date_to' => '2026-11-21',
            ]))
            ->assertOk()
            ->assertSee('X PPLG 2')
            ->assertSee('Rp 150.000');
    }

    public function test_unsubmitted_rombels_panel_accurately_tracks_active_rombels_only(): void
    {
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $monitorDate = '2026-11-27';

        // 1. Rombel tanpa setoran sama sekali (punya siswa aktif & sekretaris) -> not_started
        $rombelNotStarted = Rombel::factory()->create(['name' => 'X Belum Buka']);
        User::factory()->sekretaris()->create(['name' => 'Sekretaris Satu', 'rombel_id' => $rombelNotStarted->id, 'is_active' => true]);

        // 2. Rombel masih draft -> draft
        $rombelDraft = Rombel::factory()->create(['name' => 'X Masih Draft']);
        $sekDraft = User::factory()->sekretaris()->create(['name' => 'Sekretaris Dua', 'rombel_id' => $rombelDraft->id, 'is_active' => true]);
        CollectionSubmission::create([
            'rombel_id' => $rombelDraft->id,
            'collection_date' => $monitorDate,
            'submitted_by' => $sekDraft->id,
            'status' => 'draft',
        ]);

        // 3. Rombel sudah submitted -> TIDAK boleh muncul di daftar belum menyetor
        $rombelSubmitted = Rombel::factory()->create(['name' => 'X Sudah Kirim']);
        $sekSub = User::factory()->sekretaris()->create(['rombel_id' => $rombelSubmitted->id, 'is_active' => true]);
        CollectionSubmission::create([
            'rombel_id' => $rombelSubmitted->id,
            'collection_date' => $monitorDate,
            'submitted_by' => $sekSub->id,
            'status' => 'submitted',
        ]);

        // 4. Rombel tanpa siswa aktif -> TIDAK boleh muncul di daftar pemantauan
        $rombelEmpty = Rombel::factory()->create(['name' => 'X Tanpa Siswa']);
        User::factory()->inactive()->create(['rombel_id' => $rombelEmpty->id]);

        $response = $this->actingAs($guruPj)
            ->get(route('guru-pj.verifikasi.index', ['monitor_date' => $monitorDate]))
            ->assertOk();

        $unsubmitted = $response->viewData('unsubmittedRombels');
        $names = $unsubmitted->pluck('rombel.name')->all();

        $this->assertContains('X Belum Buka', $names);
        $this->assertContains('X Masih Draft', $names);
        $this->assertNotContains('X Sudah Kirim', $names);
        $this->assertNotContains('X Tanpa Siswa', $names);

        $this->actingAs($guruPj)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->getJson(route('guru-pj.verifikasi.index', ['table' => 'monitor', 'monitor_date' => $monitorDate]))
            ->assertOk()
            ->assertSee('Sekretaris Satu')
            ->assertSee('Belum Membuka Setoran')
            ->assertSee('Masih Draft');
    }

    public function test_notification_id_parameter_marks_only_own_notification_as_read(): void
    {
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $otherGuru = User::factory()->guruPj()->create(['must_change_password' => false]);

        $ownNotifId = (string) Str::uuid();
        $otherNotifId = (string) Str::uuid();

        $guruPj->notifications()->create([
            'id' => $ownNotifId,
            'type' => 'App\\Notifications\\SubmissionSubmittedNotification',
            'data' => ['event_key' => 'k1', 'title' => 'Test'],
            'read_at' => null,
        ]);

        $otherGuru->notifications()->create([
            'id' => $otherNotifId,
            'type' => 'App\\Notifications\\SubmissionSubmittedNotification',
            'data' => ['event_key' => 'k2', 'title' => 'Other'],
            'read_at' => null,
        ]);

        // Akses dengan notification_id milik user lain -> diabaikan
        $this->actingAs($guruPj)
            ->get(route('guru-pj.verifikasi.index', ['notification_id' => $otherNotifId]))
            ->assertOk();

        $this->assertSame(1, $otherGuru->unreadNotifications()->count());
        $this->assertSame(1, $guruPj->unreadNotifications()->count());

        // Akses dengan notification_id milik sendiri -> ditandai dibaca
        $this->actingAs($guruPj)
            ->get(route('guru-pj.verifikasi.index', ['notification_id' => $ownNotifId]))
            ->assertOk();

        $this->assertSame(0, $guruPj->fresh()->unreadNotifications()->count());
    }
}
