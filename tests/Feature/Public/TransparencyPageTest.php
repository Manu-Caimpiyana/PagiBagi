<?php

namespace Tests\Feature\Public;

use App\Models\CollectionSubmission;
use App\Models\Contribution;
use App\Models\Expense;
use App\Models\Fund;
use App\Models\Rombel;
use App\Models\SubmissionFundTotal;
use App\Models\User;
use App\Services\Funds\FundBalanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransparencyPageTest extends TestCase
{
    use RefreshDatabase;

    private function seedFundsAndBalances(): array
    {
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

        $rombel = Rombel::create(['name' => 'X RPL 1', 'academic_year' => '2026/2027', 'grade_level' => 10, 'is_active' => true]);
        $sekretaris = User::factory()->sekretaris()->create(['must_change_password' => false]);
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);
        $siswa = User::factory()->create([
            'name' => 'Siswa Rahasia',
            'rombel_id' => $rombel->id,
            'must_change_password' => false,
        ]);

        $submission = CollectionSubmission::create([
            'rombel_id' => $rombel->id,
            'collection_date' => '2026-11-27',
            'submitted_by' => $sekretaris->id,
            'status' => 'verified',
            'submitted_at' => now()->subDay(),
            'verified_by' => $guruPj->id,
            'verified_at' => now()->subDay(),
        ]);

        Contribution::create([
            'submission_id' => $submission->id,
            'user_id' => $siswa->id,
            'fund_id' => $pagiBerbagi->id,
            'amount' => 12500,
        ]);

        SubmissionFundTotal::create([
            'submission_id' => $submission->id,
            'fund_id' => $masjid->id,
            'digital_amount' => 0,
            'verified_amount' => 1000000,
        ]);

        SubmissionFundTotal::create([
            'submission_id' => $submission->id,
            'fund_id' => $pagiBerbagi->id,
            'digital_amount' => 12500,
            'verified_amount' => 800000,
        ]);

        return compact('masjid', 'pagiBerbagi', 'guruPj', 'kepsek', 'siswa');
    }

    public function test_public_routes_accessible_without_login(): void
    {
        $data = $this->seedFundsAndBalances();

        $publicExpense = Expense::create([
            'fund_id' => $data['masjid']->id,
            'title' => 'Renovasi Tempat Wudhu',
            'purpose_type' => 'pembangunan_masjid',
            'beneficiary_name' => 'DKM Masjid Sekolah',
            'expense_date' => '2026-11-28',
            'total_amount' => 300000,
            'status' => 'approved',
            'is_public' => true,
            'created_by' => $data['guruPj']->id,
            'approved_by' => $data['kepsek']->id,
            'approved_at' => now(),
            'receipt_number' => 'NOTA/PB/2026/001',
        ]);

        $this->get(route('home'))->assertOk();
        $this->get(route('transparansi.index'))->assertOk();
        $this->get(route('transparansi.show', $publicExpense))
            ->assertOk()
            ->assertDontSee('nota-pdf');

        $this->actingAs($data['siswa'])->get(route('transparansi.index'))->assertOk();
        $this->actingAs($data['siswa'])->get(route('transparansi.show', $publicExpense))->assertOk();
    }

    public function test_only_approved_public_expenses_are_listed_and_private_or_unapproved_return_404(): void
    {
        $data = $this->seedFundsAndBalances();

        $privateApproved = Expense::create([
            'fund_id' => $data['pagiBerbagi']->id,
            'title' => 'Bantuan Medis Privat',
            'purpose_type' => 'bantuan_siswa',
            'beneficiary_name' => 'Rizky Privat',
            'expense_date' => '2026-11-28',
            'total_amount' => 200000,
            'status' => 'approved',
            'is_public' => false,
            'created_by' => $data['guruPj']->id,
            'approved_by' => $data['kepsek']->id,
            'approved_at' => now(),
            'receipt_number' => 'NOTA/PB/2026/002',
        ]);

        $pending = Expense::create([
            'fund_id' => $data['masjid']->id,
            'title' => 'Pengeluaran Pending',
            'purpose_type' => 'operasional',
            'beneficiary_name' => 'Panitia',
            'expense_date' => '2026-11-28',
            'total_amount' => 100000,
            'status' => 'pending_approval',
            'is_public' => true,
            'created_by' => $data['guruPj']->id,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Bantuan Medis Privat')
            ->assertDontSee('Pengeluaran Pending');

        $this->get(route('transparansi.index'))
            ->assertOk()
            ->assertDontSee('Bantuan Medis Privat')
            ->assertDontSee('Pengeluaran Pending');

        $this->get(route('transparansi.show', $privateApproved))->assertStatus(404);
        $this->get(route('transparansi.show', $pending))->assertStatus(404);
    }

    public function test_summary_balances_match_fund_balance_service_and_show_private_note(): void
    {
        $data = $this->seedFundsAndBalances();

        Expense::create([
            'fund_id' => $data['pagiBerbagi']->id,
            'title' => 'Bantuan Privat',
            'purpose_type' => 'bantuan_siswa',
            'beneficiary_name' => 'Siswa A',
            'expense_date' => '2026-11-28',
            'total_amount' => 250000,
            'status' => 'approved',
            'is_public' => false,
            'created_by' => $data['guruPj']->id,
            'approved_by' => $data['kepsek']->id,
            'approved_at' => now(),
            'receipt_number' => 'NOTA/PB/2026/003',
        ]);

        $balances = app(FundBalanceService::class)->getActiveFundBalances()->keyBy(fn ($row) => $row['fund']->id);
        $this->assertSame(550000, $balances[$data['pagiBerbagi']->id]['balance']);

        $this->get(route('transparansi.index'))
            ->assertOk()
            ->assertSee('550.000')
            ->assertSee('250.000')
            ->assertSee('Catatan Transparansi');
    }

    public function test_filters_by_fund_and_month_work_accurately(): void
    {
        $data = $this->seedFundsAndBalances();

        Expense::create([
            'fund_id' => $data['masjid']->id,
            'title' => 'Lampu Masjid November',
            'purpose_type' => 'pembangunan_masjid',
            'beneficiary_name' => 'DKM Masjid',
            'expense_date' => '2026-11-15',
            'total_amount' => 100000,
            'status' => 'approved',
            'is_public' => true,
            'created_by' => $data['guruPj']->id,
            'approved_by' => $data['kepsek']->id,
            'approved_at' => now(),
            'receipt_number' => 'NOTA/PB/2026/004',
        ]);

        Expense::create([
            'fund_id' => $data['pagiBerbagi']->id,
            'title' => 'Santunan Oktober',
            'purpose_type' => 'bantuan_warga',
            'beneficiary_name' => 'Ahmad Fauzi',
            'expense_date' => '2026-10-20',
            'total_amount' => 150000,
            'status' => 'approved',
            'is_public' => true,
            'created_by' => $data['guruPj']->id,
            'approved_by' => $data['kepsek']->id,
            'approved_at' => now(),
            'receipt_number' => 'NOTA/PB/2026/005',
        ]);

        $this->get(route('transparansi.index', ['fund_id' => $data['masjid']->id, 'month' => '2026-11']))
            ->assertOk();

        $this->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->getJson(route('transparansi.index', ['fund_id' => $data['masjid']->id, 'month' => '2026-11']))
            ->assertOk()
            ->assertSee('Lampu Masjid November')
            ->assertDontSee('Santunan Oktober');
    }

    public function test_beneficiary_masking_and_student_contribution_privacy(): void
    {
        $data = $this->seedFundsAndBalances();

        $personal = Expense::create([
            'fund_id' => $data['pagiBerbagi']->id,
            'title' => 'Bantuan Perlengkapan Sekolah',
            'purpose_type' => 'bantuan_siswa',
            'beneficiary_name' => 'Ahmad   Fauzi',
            'expense_date' => '2026-11-28',
            'total_amount' => 200000,
            'status' => 'approved',
            'is_public' => true,
            'created_by' => $data['guruPj']->id,
            'approved_by' => $data['kepsek']->id,
            'approved_at' => now(),
            'receipt_number' => 'NOTA/PB/2026/006',
        ]);

        Expense::create([
            'fund_id' => $data['masjid']->id,
            'title' => 'Renovasi Karpet Masjid',
            'purpose_type' => 'pembangunan_masjid',
            'beneficiary_name' => 'Renovasi Masjid',
            'expense_date' => '2026-11-28',
            'total_amount' => 150000,
            'status' => 'approved',
            'is_public' => true,
            'created_by' => $data['guruPj']->id,
            'approved_by' => $data['kepsek']->id,
            'approved_at' => now(),
            'receipt_number' => 'NOTA/PB/2026/007',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('A. F.')
            ->assertSee('Renovasi Masjid')
            ->assertDontSee('Ahmad   Fauzi')
            ->assertDontSee('Siswa Rahasia')
            ->assertDontSee('12.500');

        $this->get(route('transparansi.index'))
            ->assertOk()
            ->assertDontSee('Siswa Rahasia')
            ->assertDontSee('12.500');

        $this->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->getJson(route('transparansi.index'))
            ->assertOk()
            ->assertSee('A. F.')
            ->assertSee('Renovasi Masjid')
            ->assertDontSee('Siswa Rahasia')
            ->assertDontSee('12.500');

        $this->get(route('transparansi.show', $personal))
            ->assertOk()
            ->assertSee('A. F.')
            ->assertDontSee('Ahmad');
    }
}
