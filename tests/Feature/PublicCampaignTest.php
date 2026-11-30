<?php

namespace Tests\Feature;

use App\Models\CollectionSubmission;
use App\Models\Contribution;
use App\Models\Expense;
use App\Models\Fund;
use App\Models\Rombel;
use App\Models\SubmissionFundTotal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicCampaignTest extends TestCase
{
    use RefreshDatabase;

    private function createCampaign(array $overrides = []): Fund
    {
        return Fund::create(array_merge([
            'code' => 'CMP-2026-'.strtoupper(Str::random(3)),
            'name' => 'Peduli Pendidikan Sekolah',
            'type' => 'campaign',
            'slug' => 'peduli-pendidikan-'.strtolower(Str::random(6)),
            'description' => 'Program penggalangan dana untuk perlengkapan belajar siswa.',
            'target_amount' => 1000000,
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
            'status' => 'active',
        ], $overrides));
    }

    public function test_public_access_and_status_guards(): void
    {
        $active = $this->createCampaign(['name' => 'Campaign Aktif Publik', 'status' => 'active']);
        $completed = $this->createCampaign(['name' => 'Campaign Arsip Selesai', 'status' => 'completed']);

        $this->get(route('campaign.index'))
            ->assertOk()
            ->assertSee('Campaign Aktif Publik')
            ->assertDontSee('Campaign Arsip Selesai');

        $this->get(route('campaign.index', ['status' => 'completed']))
            ->assertOk()
            ->assertSee('Campaign Arsip Selesai')
            ->assertDontSee('Campaign Aktif Publik');

        $this->get(route('campaign.show', $active))->assertOk()->assertSee('CARA BERINFAK KE CAMPAIGN INI');
        $this->get(route('campaign.show', $completed))->assertOk()->assertDontSee('CARA BERINFAK KE CAMPAIGN INI');

        foreach (['draft', 'pending_approval', 'rejected', 'cancelled'] as $hiddenStatus) {
            $hidden = $this->createCampaign(['status' => $hiddenStatus]);
            $this->get(route('campaign.show', $hidden))->assertStatus(404);
        }

        $coreFund = Fund::create([
            'code' => 'INF',
            'name' => 'Infak Masjid',
            'type' => 'masjid',
            'slug' => 'infak-masjid',
            'status' => 'active',
        ]);

        $this->get(route('campaign.show', $coreFund))->assertStatus(404);
    }

    public function test_collected_amount_counts_only_verified_submissions_and_supports_over_target(): void
    {
        $campaign = $this->createCampaign([
            'target_amount' => 500000,
            'status' => 'active',
        ]);

        $rombel = Rombel::create(['name' => 'X RPL 1', 'academic_year' => '2026/2027', 'grade_level' => 10, 'is_active' => true]);
        $sekretaris = User::factory()->sekretaris()->create(['must_change_password' => false]);
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);

        $verifiedSubmission = CollectionSubmission::create([
            'rombel_id' => $rombel->id,
            'collection_date' => now()->subDays(7)->toDateString(),
            'submitted_by' => $sekretaris->id,
            'status' => 'verified',
            'submitted_at' => now()->subDays(7),
            'verified_by' => $guruPj->id,
            'verified_at' => now()->subDays(7),
        ]);
        SubmissionFundTotal::create([
            'submission_id' => $verifiedSubmission->id,
            'fund_id' => $campaign->id,
            'digital_amount' => 0,
            'physical_amount' => 600000,
            'verified_amount' => 600000,
        ]);

        $submittedSubmission = CollectionSubmission::create([
            'rombel_id' => $rombel->id,
            'collection_date' => now()->toDateString(),
            'submitted_by' => $sekretaris->id,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);
        SubmissionFundTotal::create([
            'submission_id' => $submittedSubmission->id,
            'fund_id' => $campaign->id,
            'digital_amount' => 0,
            'physical_amount' => 400000,
            'verified_amount' => 0,
        ]);

        $this->get(route('campaign.show', $campaign))
            ->assertOk()
            ->assertSee('600.000')
            ->assertSee('120%')
            ->assertSee('Target Tercapai!');
    }

    public function test_student_privacy_never_exposes_names_or_per_student_amounts(): void
    {
        $campaign = $this->createCampaign(['target_amount' => 1000000]);
        $rombel = Rombel::create(['name' => 'XI TKJ 1', 'academic_year' => '2026/2027', 'grade_level' => 11, 'is_active' => true]);
        $sekretaris = User::factory()->sekretaris()->create(['must_change_password' => false]);
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $student = User::factory()->create([
            'name' => 'Budi Rahasia Siswa',
            'rombel_id' => $rombel->id,
            'must_change_password' => false,
        ]);

        $submission = CollectionSubmission::create([
            'rombel_id' => $rombel->id,
            'collection_date' => now()->toDateString(),
            'submitted_by' => $sekretaris->id,
            'status' => 'verified',
            'submitted_at' => now(),
            'verified_by' => $guruPj->id,
            'verified_at' => now(),
        ]);

        Contribution::create([
            'submission_id' => $submission->id,
            'user_id' => $student->id,
            'fund_id' => $campaign->id,
            'amount' => 17500,
        ]);

        SubmissionFundTotal::create([
            'submission_id' => $submission->id,
            'fund_id' => $campaign->id,
            'digital_amount' => 17500,
            'physical_amount' => 17500,
            'verified_amount' => 100000,
        ]);

        $this->get(route('campaign.show', $campaign))
            ->assertOk()
            ->assertSee('1 siswa')
            ->assertSee('1 rombel')
            ->assertDontSee('Budi Rahasia Siswa')
            ->assertDontSee('17.500');
    }

    public function test_public_expenses_display_masked_beneficiaries_and_hide_private_or_pending_expenses(): void
    {
        $campaign = $this->createCampaign();
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);

        Expense::create([
            'fund_id' => $campaign->id,
            'title' => 'Penyaluran Beasiswa Publik',
            'purpose_type' => 'bantuan_siswa',
            'beneficiary_name' => 'Andi Pratama',
            'expense_date' => now()->toDateString(),
            'total_amount' => 250000,
            'status' => 'approved',
            'is_public' => true,
            'created_by' => $guruPj->id,
            'approved_by' => $kepsek->id,
            'approved_at' => now(),
            'receipt_number' => 'NOTA/PB/2026/001',
        ]);

        Expense::create([
            'fund_id' => $campaign->id,
            'title' => 'Bantuan Privat Sensitif',
            'purpose_type' => 'bantuan_warga',
            'beneficiary_name' => 'Siti Rahasia',
            'expense_date' => now()->toDateString(),
            'total_amount' => 150000,
            'status' => 'approved',
            'is_public' => false,
            'created_by' => $guruPj->id,
            'approved_by' => $kepsek->id,
            'approved_at' => now(),
            'receipt_number' => 'NOTA/PB/2026/002',
        ]);

        Expense::create([
            'fund_id' => $campaign->id,
            'title' => 'Pengeluaran Belum Disetujui',
            'purpose_type' => 'operasional',
            'beneficiary_name' => 'Panitia',
            'expense_date' => now()->toDateString(),
            'total_amount' => 90000,
            'status' => 'pending_approval',
            'is_public' => true,
            'created_by' => $guruPj->id,
        ]);

        $this->get(route('campaign.show', $campaign))
            ->assertOk()
            ->assertSee('Penyaluran Beasiswa Publik')
            ->assertSee('A*** P***')
            ->assertDontSee('Andi Pratama')
            ->assertDontSee('Bantuan Privat Sensitif')
            ->assertDontSee('Siti Rahasia')
            ->assertDontSee('Pengeluaran Belum Disetujui')
            ->assertSee('transaksi penyaluran bersifat privat/sensitif');
    }
}
