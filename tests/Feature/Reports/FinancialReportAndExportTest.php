<?php

namespace Tests\Feature\Reports;

use App\Models\CollectionSubmission;
use App\Models\Contribution;
use App\Models\Expense;
use App\Models\Fund;
use App\Models\Rayon;
use App\Models\Rombel;
use App\Models\SubmissionFundTotal;
use App\Models\User;
use Database\Seeders\FundSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

class FinancialReportAndExportTest extends TestCase
{
    use RefreshDatabase;

    private function loadSpreadsheetFromResponse(TestResponse $response): Spreadsheet
    {
        ob_start();
        $response->sendContent();
        $binary = ob_get_clean();

        $tmpPath = tempnam(sys_get_temp_dir(), 'pagibagi_xlsx_');
        file_put_contents($tmpPath, $binary);

        try {
            return IOFactory::load($tmpPath);
        } finally {
            @unlink($tmpPath);
        }
    }

    private function seedReportDataset(): array
    {
        $this->seed(FundSeeder::class);
        $masjid = Fund::where('code', 'MASJID')->firstOrFail();
        $pagiBerbagi = Fund::where('code', 'PAGI-BERBAGI')->firstOrFail();

        $rayon = Rayon::factory()->create(['name' => 'Rayon Cibedug']);
        $rombel = Rombel::factory()->create(['name' => 'XI PPLG 1']);

        $guruPj = User::factory()->guruPj()->create(['name' => 'Guru PJ', 'must_change_password' => false]);
        $kepsek = User::factory()->kepalaSekolah()->create(['name' => 'Kepsek', 'must_change_password' => false]);
        $sekretaris = User::factory()->sekretaris()->create([
            'name' => 'Sekretaris Aktif',
            'rombel_id' => $rombel->id,
            'rayon_id' => $rayon->id,
            'must_change_password' => false,
        ]);
        $siswaZero = User::factory()->create([
            'name' => 'Siswa Zero',
            'rombel_id' => $rombel->id,
            'rayon_id' => $rayon->id,
            'is_active' => true,
        ]);
        $siswaArchived = User::factory()->inactive()->create([
            'name' => '=Siswa Arsip',
            'rombel_id' => $rombel->id,
            'rayon_id' => $rayon->id,
        ]);

        // Setoran Oktober (sebelum periode Nov -> masuk Saldo Awal): verified Rp 100.000
        $octSub = CollectionSubmission::create([
            'rombel_id' => $rombel->id,
            'collection_date' => '2026-10-23',
            'submitted_by' => $sekretaris->id,
            'verified_by' => $guruPj->id,
            'verified_at' => '2026-10-23 10:00:00',
            'status' => 'verified',
        ]);
        SubmissionFundTotal::create([
            'submission_id' => $octSub->id,
            'fund_id' => $masjid->id,
            'digital_amount' => 100000,
            'verified_amount' => 100000,
        ]);

        // Pengeluaran Oktober: approved Rp 30.000 -> Saldo Awal Masjid = 70.000
        Expense::create([
            'fund_id' => $masjid->id,
            'title' => 'Pengeluaran Oktober',
            'purpose_type' => 'operasional',
            'description' => 'Operasional Oktober',
            'beneficiary_name' => 'DKM',
            'expense_date' => '2026-10-25',
            'total_amount' => 30000,
            'status' => 'approved',
            'is_public' => true,
            'created_by' => $guruPj->id,
            'approved_by' => $kepsek->id,
            'approved_at' => '2026-10-25 11:00:00',
            'receipt_number' => 'NOTA/PB/2026/001',
        ]);

        // Setoran November (dalam periode): verified Rp 80.000 (50k sekretaris + 30k siswaArchived)
        $novSub = CollectionSubmission::create([
            'rombel_id' => $rombel->id,
            'collection_date' => '2026-11-13',
            'submitted_by' => $sekretaris->id,
            'verified_by' => $guruPj->id,
            'verified_at' => '2026-11-13 10:00:00',
            'status' => 'verified',
        ]);
        Contribution::create(['submission_id' => $novSub->id, 'user_id' => $sekretaris->id, 'fund_id' => $masjid->id, 'amount' => 50000]);
        Contribution::create(['submission_id' => $novSub->id, 'user_id' => $siswaArchived->id, 'fund_id' => $masjid->id, 'amount' => 30000]);
        SubmissionFundTotal::create([
            'submission_id' => $novSub->id,
            'fund_id' => $masjid->id,
            'digital_amount' => 80000,
            'verified_amount' => 80000,
        ]);

        // Setoran November berstatus submitted -> HARUS diabaikan
        $unverifiedSub = CollectionSubmission::create([
            'rombel_id' => $rombel->id,
            'collection_date' => '2026-11-20',
            'submitted_by' => $sekretaris->id,
            'status' => 'submitted',
        ]);
        Contribution::create(['submission_id' => $unverifiedSub->id, 'user_id' => $siswaZero->id, 'fund_id' => $masjid->id, 'amount' => 999000]);
        SubmissionFundTotal::create([
            'submission_id' => $unverifiedSub->id,
            'fund_id' => $masjid->id,
            'digital_amount' => 999000,
        ]);

        // Pengeluaran November: approved Rp 20.000 -> Saldo Akhir Masjid = 70k + 80k - 20k = 130.000
        Expense::create([
            'fund_id' => $masjid->id,
            'title' => 'Bantuan November',
            'purpose_type' => 'bantuan_siswa',
            'description' => 'Bantuan siswa',
            'beneficiary_name' => 'Siswa A',
            'expense_date' => '2026-11-15',
            'total_amount' => 20000,
            'status' => 'approved',
            'is_public' => true,
            'created_by' => $guruPj->id,
            'approved_by' => $kepsek->id,
            'approved_at' => '2026-11-15 11:00:00',
            'receipt_number' => 'NOTA/PB/2026/002',
        ]);

        // Pengeluaran pending_approval -> HARUS diabaikan
        Expense::create([
            'fund_id' => $masjid->id,
            'title' => 'Pengeluaran Pending',
            'purpose_type' => 'operasional',
            'description' => 'Belum disetujui',
            'beneficiary_name' => 'Vendor',
            'expense_date' => '2026-11-18',
            'total_amount' => 500000,
            'status' => 'pending_approval',
            'is_public' => true,
            'created_by' => $guruPj->id,
            'receipt_number' => 'NOTA/PB/2026/003',
        ]);

        return compact('guruPj', 'kepsek', 'sekretaris', 'siswaZero', 'siswaArchived', 'masjid', 'pagiBerbagi', 'rombel', 'rayon');
    }

    public function test_only_guru_pj_and_kepala_sekolah_can_access_reports_and_export(): void
    {
        $ctx = $this->seedReportDataset();

        foreach ([$ctx['sekretaris'], $ctx['siswaZero']] as $unauthorized) {
            $unauthorized->forceFill(['must_change_password' => false])->save();

            $this->actingAs($unauthorized)->get(route('laporan.index'))->assertStatus(403);
            $this->actingAs($unauthorized)->get(route('laporan.export'))->assertStatus(403);
        }

        foreach ([$ctx['guruPj'], $ctx['kepsek']] as $authorized) {
            $this->actingAs($authorized)->get(route('laporan.index'))->assertOk();
            $this->actingAs($authorized)->get(route('laporan.export'))->assertOk();
        }
    }

    public function test_screen_totals_match_excel_totals_and_four_sheet_workbook_is_accurate(): void
    {
        $ctx = $this->seedReportDataset();
        $params = ['date_from' => '2026-11-01', 'date_to' => '2026-11-30'];

        // 1. Rekap Setoran: Rp 80.000 (submitted Rp 999.000 diabaikan)
        $this->actingAs($ctx['guruPj'])
            ->get(route('laporan.index', ['type' => 'setoran', ...$params]))
            ->assertOk()
            ->assertSee('Rp 80.000')
            ->assertDontSee('999.000');

        // 2. Rekap per Siswa: tampilkan Siswa Zero (Rp 0) & =Siswa Arsip (Rp 30.000), total Rp 80.000
        $this->actingAs($ctx['guruPj'])
            ->get(route('laporan.index', ['type' => 'siswa', ...$params]))
            ->assertOk()
            ->assertSee('Rp 80.000');

        $this->actingAs($ctx['guruPj'])
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->getJson(route('laporan.index', ['type' => 'siswa', ...$params]))
            ->assertOk()
            ->assertSee('Siswa Zero')
            ->assertSee('=Siswa Arsip')
            ->assertSee('Nonaktif\/Arsip');

        // 3. Rekap Pengeluaran: Rp 20.000 (pending Rp 500.000 diabaikan)
        $this->actingAs($ctx['guruPj'])
            ->get(route('laporan.index', ['type' => 'pengeluaran', ...$params]))
            ->assertOk()
            ->assertSee('Rp 20.000')
            ->assertDontSee('Pengeluaran Pending');

        $this->actingAs($ctx['guruPj'])
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->getJson(route('laporan.index', ['type' => 'pengeluaran', ...$params]))
            ->assertOk()
            ->assertSee('Bantuan November')
            ->assertDontSee('Pengeluaran Pending');

        // 4. Saldo Dana: Saldo Awal 70.000, Masuk 80.000, Keluar 20.000, Saldo Akhir 130.000
        $this->actingAs($ctx['kepsek'])
            ->get(route('laporan.index', ['type' => 'saldo', ...$params]))
            ->assertOk()
            ->assertSee('Rp 70.000')
            ->assertSee('Rp 80.000')
            ->assertSee('Rp 20.000')
            ->assertSee('Rp 130.000');

        // 5. Unduh Paket Lengkap 4 Sheet (.xlsx) dan baca ulang via PhpSpreadsheet IOFactory
        $exportResponse = $this->actingAs($ctx['kepsek'])
            ->get(route('laporan.export', ['type' => 'semua', ...$params]))
            ->assertOk();

        $disposition = (string) $exportResponse->headers->get('Content-Disposition');
        $this->assertStringContainsString('rekap-lengkap-pagibagi-2026-11-01-sd-2026-11-30.xlsx', $disposition);

        $spreadsheet = $this->loadSpreadsheetFromResponse($exportResponse);
        $this->assertSame(
            ['Saldo Dana', 'Rekap Setoran', 'Rekap per Siswa', 'Rekap Pengeluaran'],
            $spreadsheet->getSheetNames(),
        );

        // Cek angka numerik murni di sheet Saldo Dana (Masjid di baris 5, Total di baris 7)
        $saldoSheet = $spreadsheet->getSheetByName('Saldo Dana');
        $this->assertSame(70000, (int) $saldoSheet->getCell('D7')->getValue());
        $this->assertSame(80000, (int) $saldoSheet->getCell('E7')->getValue());
        $this->assertSame(20000, (int) $saldoSheet->getCell('F7')->getValue());
        $this->assertSame(130000, (int) $saldoSheet->getCell('G7')->getValue());

        // Cek sheet Rekap per Siswa: sanitasi anti-formula injection pada '=Siswa Arsip'
        $siswaSheet = $spreadsheet->getSheetByName('Rekap per Siswa');
        $cellNames = [];
        for ($r = 5; $r <= 7; $r++) {
            $cellNames[] = (string) $siswaSheet->getCell("C{$r}")->getValue();
        }
        $this->assertContains("'=Siswa Arsip", $cellNames);
        $this->assertSame(80000, (int) $siswaSheet->getCell('H8')->getValue());
    }

    public function test_invalid_date_range_is_rejected(): void
    {
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);

        $this->actingAs($guruPj)
            ->get(route('laporan.index', ['date_from' => '2026-11-30', 'date_to' => '2026-11-01']))
            ->assertSessionHasErrors('date_to');
    }
}
