<?php

namespace Tests\Feature\Sekretaris;

use App\Models\CollectionSubmission;
use App\Models\Fund;
use App\Models\Rombel;
use App\Models\SubmissionFundTotal;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\FundSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OpenWeeklySubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_only_sekretaris_can_access_submission_routes_and_own_rombel_only(): void
    {
        $rombelA = Rombel::factory()->create();
        $rombelB = Rombel::factory()->create();

        $siswa = User::factory()->create(['rombel_id' => $rombelA->id, 'must_change_password' => false]);
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);
        $sekretarisA = User::factory()->sekretaris()->create(['rombel_id' => $rombelA->id, 'must_change_password' => false]);
        $sekretarisB = User::factory()->sekretaris()->create(['rombel_id' => $rombelB->id, 'must_change_password' => false]);

        $submissionB = CollectionSubmission::create([
            'rombel_id' => $rombelB->id,
            'collection_date' => '2026-11-27',
            'submitted_by' => $sekretarisB->id,
            'status' => 'draft',
        ]);

        foreach ([$siswa, $guruPj, $kepsek] as $unauthorized) {
            $this->actingAs($unauthorized)->get(route('sekretaris.setoran.index'))->assertStatus(403);
            $this->actingAs($unauthorized)->post(route('sekretaris.setoran.start'))->assertStatus(403);
        }

        $this->actingAs($sekretarisA)
            ->get(route('sekretaris.setoran.show', $submissionB))
            ->assertStatus(403);

        $this->actingAs($sekretarisB)
            ->get(route('sekretaris.setoran.show', $submissionB))
            ->assertOk();
    }

    public function test_opening_submission_is_blocked_on_non_friday(): void
    {
        Carbon::setTestNow('2026-11-26 09:00:00'); // Kamis

        $rombel = Rombel::factory()->create();
        $sekretaris = User::factory()->sekretaris()->create([
            'rombel_id' => $rombel->id,
            'must_change_password' => false,
        ]);

        $this->actingAs($sekretaris)
            ->get(route('sekretaris.setoran.index'))
            ->assertOk()
            ->assertSee('Pembukaan setoran baru hanya tersedia pada hari');

        $this->actingAs($sekretaris)
            ->post(route('sekretaris.setoran.start'))
            ->assertRedirect(route('sekretaris.setoran.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('collection_submissions', 0);
    }

    public function test_opening_submission_on_friday_creates_draft_and_initializes_active_fund_totals_idempotently(): void
    {
        Carbon::setTestNow('2026-11-27 08:30:00'); // Jumat

        $this->seed(FundSeeder::class);
        $extraActiveFund = Fund::factory()->create(['status' => 'active']);
        Fund::factory()->create(['status' => 'inactive']); // harus diabaikan

        $rombel = Rombel::factory()->create();
        $sekretaris = User::factory()->sekretaris()->create([
            'rombel_id' => $rombel->id,
            'must_change_password' => false,
        ]);

        $firstResponse = $this->actingAs($sekretaris)
            ->post(route('sekretaris.setoran.start'));

        $submission = CollectionSubmission::where('rombel_id', $rombel->id)
            ->whereDate('collection_date', '2026-11-27')
            ->firstOrFail();

        $firstResponse->assertRedirect(route('sekretaris.setoran.show', $submission));
        $this->assertSame('draft', $submission->status);
        $this->assertFalse($submission->physical_form_handed_over);
        $this->assertSame($sekretaris->id, $submission->submitted_by);

        // Only 3 active funds initialized (Masjid, Pagi Berbagi, extraActiveFund)
        $this->assertSame(3, SubmissionFundTotal::where('submission_id', $submission->id)->count());
        $this->assertDatabaseHas('submission_fund_totals', [
            'submission_id' => $submission->id,
            'fund_id' => $extraActiveFund->id,
            'digital_amount' => 0,
        ]);

        // Second start call on same Friday reuses existing draft without duplicating
        $secondResponse = $this->actingAs($sekretaris)
            ->post(route('sekretaris.setoran.start'));

        $secondResponse->assertRedirect(route('sekretaris.setoran.show', $submission));
        $this->assertDatabaseCount('collection_submissions', 1);
    }

    public function test_submission_sheet_shows_only_active_students_of_that_rombel(): void
    {
        Carbon::setTestNow('2026-11-27 08:30:00');

        $this->seed(FundSeeder::class);
        $rombelA = Rombel::factory()->create();
        $rombelB = Rombel::factory()->create();

        $sekretaris = User::factory()->sekretaris()->create([
            'name' => 'Sekretaris Aktif',
            'rombel_id' => $rombelA->id,
            'must_change_password' => false,
        ]);
        $activeSiswa = User::factory()->create([
            'name' => 'Siswa Aktif Rombel A',
            'rombel_id' => $rombelA->id,
            'is_active' => true,
        ]);
        User::factory()->inactive()->create([
            'name' => 'Siswa Nonaktif Rombel A',
            'rombel_id' => $rombelA->id,
        ]);
        $trashedSiswa = User::factory()->create([
            'name' => 'Siswa Terhapus Rombel A',
            'rombel_id' => $rombelA->id,
        ]);
        $trashedSiswa->delete();

        User::factory()->create([
            'name' => 'Siswa Rombel B',
            'rombel_id' => $rombelB->id,
            'is_active' => true,
        ]);

        $this->actingAs($sekretaris)->post(route('sekretaris.setoran.start'));
        $submission = CollectionSubmission::firstOrFail();

        $this->actingAs($sekretaris)
            ->get(route('sekretaris.setoran.show', $submission))
            ->assertOk()
            ->assertSee($sekretaris->name)
            ->assertSee($activeSiswa->name)
            ->assertDontSee('Siswa Nonaktif Rombel A')
            ->assertDontSee('Siswa Terhapus Rombel A')
            ->assertDontSee('Siswa Rombel B');
    }

    public function test_submitted_and_verified_submissions_render_in_read_only_mode(): void
    {
        $rombel = Rombel::factory()->create();
        $sekretaris = User::factory()->sekretaris()->create([
            'rombel_id' => $rombel->id,
            'must_change_password' => false,
        ]);

        $submitted = CollectionSubmission::create([
            'rombel_id' => $rombel->id,
            'collection_date' => '2026-11-13',
            'submitted_by' => $sekretaris->id,
            'status' => 'submitted',
        ]);

        $verified = CollectionSubmission::create([
            'rombel_id' => $rombel->id,
            'collection_date' => '2026-11-20',
            'submitted_by' => $sekretaris->id,
            'status' => 'verified',
        ]);

        $this->actingAs($sekretaris)
            ->get(route('sekretaris.setoran.show', $submitted))
            ->assertOk()
            ->assertViewHas('isEditable', false)
            ->assertSee('Mode Baca-Saja');

        $this->actingAs($sekretaris)
            ->get(route('sekretaris.setoran.show', $verified))
            ->assertOk()
            ->assertViewHas('isEditable', false)
            ->assertSee('Setoran Telah Terverifikasi');
    }

    public function test_secretary_without_rombel_sees_warning_and_cannot_start_submission(): void
    {
        Carbon::setTestNow('2026-11-27 08:30:00');

        $orphanSecretary = User::factory()->sekretaris()->create([
            'rombel_id' => null,
            'must_change_password' => false,
        ]);

        $this->actingAs($orphanSecretary)
            ->get(route('sekretaris.setoran.index'))
            ->assertOk()
            ->assertSee('Akun Belum Terhubung ke Rombel');

        $this->actingAs($orphanSecretary)
            ->post(route('sekretaris.setoran.start'))
            ->assertRedirect(route('sekretaris.setoran.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('collection_submissions', 0);
    }

    public function test_testing_mode_allows_opening_and_inputting_submission_on_non_friday(): void
    {
        Carbon::setTestNow('2026-11-26 09:00:00'); // Kamis
        config(['pagibagi.testing.allow_non_friday_submission' => true]);

        $this->seed(FundSeeder::class);
        $fund = Fund::where('status', 'active')->orderBy('id')->firstOrFail();

        $rombel = Rombel::factory()->create();
        $sekretaris = User::factory()->sekretaris()->create([
            'rombel_id' => $rombel->id,
            'must_change_password' => false,
        ]);

        $this->actingAs($sekretaris)
            ->get(route('sekretaris.setoran.index'))
            ->assertOk()
            ->assertSee('Mode Testing Aktif')
            ->assertSee('Mulai Setoran Hari Ini');

        $startResponse = $this->actingAs($sekretaris)
            ->post(route('sekretaris.setoran.start'));

        $submission = CollectionSubmission::where('rombel_id', $rombel->id)
            ->whereDate('collection_date', '2026-11-26')
            ->firstOrFail();

        $startResponse->assertRedirect(route('sekretaris.setoran.show', $submission));
        $this->assertSame('draft', $submission->status);

        $this->actingAs($sekretaris)
            ->patchJson(route('sekretaris.setoran.contributions.upsert', $submission), [
                'items' => [
                    [
                        'user_id' => $sekretaris->id,
                        'fund_id' => $fund->id,
                        'amount' => 10000,
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('grand_digital_total', 10000);

        $this->actingAs($sekretaris)
            ->patchJson(route('sekretaris.setoran.cash-counter.update', $submission), [
                'breakdown' => [
                    '10000' => 1,
                ],
            ])
            ->assertOk()
            ->assertJsonPath('physical_amount', 10000);

        $this->actingAs($sekretaris)
            ->post(route('sekretaris.setoran.submit', $submission))
            ->assertRedirect(route('sekretaris.setoran.show', $submission));

        $this->assertSame('submitted', $submission->fresh()->status);
    }
}
