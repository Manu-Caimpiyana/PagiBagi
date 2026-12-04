<?php

namespace Tests\Feature\DataTables;

use App\Models\CollectionSubmission;
use App\Models\Contribution;
use App\Models\DonationRequest;
use App\Models\Expense;
use App\Models\Fund;
use App\Models\Rayon;
use App\Models\Rombel;
use App\Models\SubmissionFundTotal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardDataTablesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_dashboard_summary_tables_serve_yajra_datatables_json_and_exclude_secretary_input_matrix(): void
    {
        $rayon = Rayon::factory()->create(['code' => 'CIA-1', 'name' => 'Ciawi 1', 'mentor_name' => 'Pak Pembina']);
        $rombel = Rombel::factory()->create(['name' => 'PPLG XI-1', 'academic_year' => '2026/2027', 'grade_level' => 11, 'is_active' => true]);

        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);
        $sekretaris = User::factory()->sekretaris()->create([
            'rombel_id' => $rombel->id,
            'rayon_id' => $rayon->id,
            'must_change_password' => false,
        ]);
        $siswa = User::factory()->create([
            'name' => 'Siswa Uji DataTables',
            'rombel_id' => $rombel->id,
            'rayon_id' => $rayon->id,
            'must_change_password' => false,
        ]);

        $masjid = Fund::create([
            'code' => 'INF-MSJ',
            'name' => 'Infak Masjid',
            'type' => 'masjid',
            'status' => 'active',
        ]);

        $submission = CollectionSubmission::create([
            'rombel_id' => $rombel->id,
            'collection_date' => '2026-12-04',
            'submitted_by' => $sekretaris->id,
            'status' => 'verified',
            'physical_amount' => 50000,
            'submitted_at' => now()->subHour(),
            'verified_by' => $guruPj->id,
            'verified_at' => now(),
        ]);

        SubmissionFundTotal::create([
            'submission_id' => $submission->id,
            'fund_id' => $masjid->id,
            'digital_amount' => 50000,
            'verified_amount' => 50000,
        ]);

        Contribution::create([
            'submission_id' => $submission->id,
            'user_id' => $siswa->id,
            'fund_id' => $masjid->id,
            'amount' => 50000,
        ]);

        DonationRequest::create([
            'ticket_code' => 'PB-TIKET-2026-DT0001',
            'requester_user_id' => $siswa->id,
            'requester_name' => $siswa->name,
            'requester_type' => 'siswa',
            'requester_phone' => '08123456789',
            'title' => 'Bantuan Uji DataTables',
            'reason' => 'Alasan uji',
            'amount_requested' => 25000,
            'status' => 'pending_guru',
            'document_path' => 'donation-requests/sample.pdf',
        ]);

        Expense::create([
            'fund_id' => $masjid->id,
            'title' => 'Pengeluaran Uji DataTables',
            'purpose_type' => 'pembangunan_masjid',
            'description' => 'Pembelian perlengkapan masjid',
            'beneficiary_name' => 'DKM Masjid',
            'expense_date' => '2026-12-04',
            'total_amount' => 20000,
            'status' => 'approved',
            'is_public' => true,
            'created_by' => $guruPj->id,
            'approved_by' => $kepsek->id,
            'approved_at' => now(),
            'receipt_number' => 'NOTA/PB/2026/001',
        ]);

        $ajax = ['X-Requested-With' => 'XMLHttpRequest'];

        // 1. Guru PJ endpoints
        $this->actingAs($guruPj)->withHeaders($ajax)
            ->getJson(route('guru-pj.verifikasi.index', ['table' => 'submissions', 'status' => 'all']))
            ->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data'])
            ->assertJsonPath('recordsTotal', 1);

        $this->actingAs($guruPj)->withHeaders($ajax)
            ->getJson(route('guru-pj.verifikasi.index', ['table' => 'monitor', 'monitor_date' => '2026-12-04']))
            ->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);

        $this->actingAs($guruPj)->withHeaders($ajax)
            ->getJson(route('guru-pj.akun.index'))
            ->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data'])
            ->assertJsonPath('recordsTotal', 2);

        $this->actingAs($guruPj)->withHeaders($ajax)
            ->getJson(route('guru-pj.rombel.index'))
            ->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data'])
            ->assertJsonPath('recordsTotal', 1);

        $this->actingAs($guruPj)->withHeaders($ajax)
            ->getJson(route('guru-pj.rayon.index'))
            ->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data'])
            ->assertJsonPath('recordsTotal', 1);

        $this->actingAs($guruPj)->withHeaders($ajax)
            ->getJson(route('guru-pj.pengajuan-bantuan.index', ['status' => 'all']))
            ->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data'])
            ->assertJsonPath('recordsTotal', 1);

        $this->actingAs($guruPj)->withHeaders($ajax)
            ->getJson(route('guru-pj.pengeluaran.index', ['status' => 'all']))
            ->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data'])
            ->assertJsonPath('recordsTotal', 1);

        // 2. Kepala Sekolah endpoints
        $this->actingAs($kepsek)->withHeaders($ajax)
            ->getJson(route('kepala-sekolah.persetujuan.index', ['tab' => 'bantuan', 'status' => 'all']))
            ->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);

        $this->actingAs($kepsek)->withHeaders($ajax)
            ->getJson(route('kepala-sekolah.persetujuan.index', ['tab' => 'pengeluaran', 'status' => 'all']))
            ->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data'])
            ->assertJsonPath('recordsTotal', 1);

        // 3. Rekap Keuangan (/laporan) 4 tabs
        foreach (['setoran', 'siswa', 'pengeluaran', 'saldo'] as $type) {
            $this->actingAs($guruPj)->withHeaders($ajax)
                ->getJson(route('laporan.index', ['type' => $type, 'date_from' => '2026-12-01', 'date_to' => '2026-12-31']))
                ->assertOk()
                ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);
        }

        // 4. Sekretaris riwayat setoran (index) memakai Yajra DataTables,
        //    tetapi pengisian laporan rombel (show) TIDAK memakai DataTables
        $this->actingAs($sekretaris)->withHeaders($ajax)
            ->getJson(route('sekretaris.setoran.index'))
            ->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data'])
            ->assertJsonPath('recordsTotal', 1);

        $this->actingAs($sekretaris)
            ->get(route('sekretaris.setoran.show', $submission))
            ->assertOk()
            ->assertDontSee('initPagiBagiDataTable');

        // 5. Siswa (Profil & Pengajuan Bantuan)
        $this->actingAs($siswa)->withHeaders($ajax)
            ->getJson(route('siswa.profil.index'))
            ->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data'])
            ->assertJsonPath('recordsTotal', 1);

        $this->actingAs($siswa)->withHeaders($ajax)
            ->getJson(route('siswa.bantuan.index'))
            ->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data'])
            ->assertJsonPath('recordsTotal', 1);

        // 6. Gamifikasi (Rombel & Rayon)
        foreach (['rombel', 'rayon'] as $table) {
            $this->actingAs($siswa)->withHeaders($ajax)
                ->getJson(route('gamifikasi.index', ['table' => $table]))
                ->assertOk()
                ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data'])
                ->assertJsonPath('recordsTotal', 1);
        }

        // 7. Transparansi Publik
        $this->withHeaders($ajax)
            ->getJson(route('transparansi.index'))
            ->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data'])
            ->assertJsonPath('recordsTotal', 1);
    }
}
