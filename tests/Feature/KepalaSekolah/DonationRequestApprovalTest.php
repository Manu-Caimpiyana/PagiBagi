<?php

namespace Tests\Feature\KepalaSekolah;

use App\Models\CollectionSubmission;
use App\Models\DonationRequest;
use App\Models\Expense;
use App\Models\Fund;
use App\Models\Rombel;
use App\Models\SubmissionFundTotal;
use App\Models\User;
use App\Notifications\DonationRequestDecidedNotification;
use App\Notifications\DonationRequestForwardedNotification;
use App\Services\Funds\FundBalanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class DonationRequestApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function createVerifiedFundWithBalance(string $code, string $name, int $balance, string $type = 'masjid'): Fund
    {
        $fund = Fund::create([
            'code' => $code,
            'name' => $name,
            'type' => $type,
            'status' => 'active',
        ]);

        if ($balance > 0) {
            $rombel = Rombel::firstOrCreate(
                ['name' => 'X RPL 1', 'academic_year' => '2026/2027'],
                ['grade_level' => 10, 'is_active' => true],
            );

            $sekretaris = User::factory()->sekretaris()->create(['must_change_password' => false]);
            $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);

            $submission = CollectionSubmission::create([
                'rombel_id' => $rombel->id,
                'collection_date' => now()->toDateString(),
                'submitted_by' => $sekretaris->id,
                'status' => 'verified',
                'submitted_at' => now()->subHour(),
                'verified_by' => $guruPj->id,
                'verified_at' => now(),
            ]);

            SubmissionFundTotal::create([
                'submission_id' => $submission->id,
                'fund_id' => $fund->id,
                'digital_amount' => 0,
                'verified_amount' => $balance,
            ]);
        }

        return $fund;
    }

    private function createDonationRequest(array $overrides = []): DonationRequest
    {
        $path = UploadedFile::fake()->create('lampiran.pdf', 200, 'application/pdf')
            ->store('donation-requests/2026/11', 'local');

        $reviewer = User::factory()->guruPj()->create(['must_change_password' => false]);

        return DonationRequest::create(array_merge([
            'ticket_code' => 'PB-TIKET-2026-'.strtoupper(Str::random(6)),
            'requester_name' => 'Warga Pemohon',
            'requester_type' => 'warga_sekitar',
            'requester_phone' => '081234567890',
            'title' => 'Bantuan Biaya Sekolah',
            'reason' => 'Membutuhkan bantuan biaya perlengkapan sekolah.',
            'amount_requested' => 350000,
            'status' => 'pending_kepsek',
            'document_path' => $path,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now()->subMinutes(10),
            'review_note' => 'Berkas lengkap dan layak dibantu.',
        ], $overrides));
    }

    public function test_only_kepala_sekolah_can_access_approval_routes(): void
    {
        $fund = $this->createVerifiedFundWithBalance('INF', 'Infak Masjid', 500000);
        $req = $this->createDonationRequest();

        $siswa = User::factory()->create(['must_change_password' => false]);
        $sekretaris = User::factory()->sekretaris()->create(['must_change_password' => false]);
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);

        foreach ([$siswa, $sekretaris, $guruPj] as $unauthorized) {
            $this->actingAs($unauthorized)->get(route('kepala-sekolah.persetujuan.index'))->assertStatus(403);
            $this->actingAs($unauthorized)->get(route('kepala-sekolah.persetujuan.bantuan.show', $req))->assertStatus(403);
            $this->actingAs($unauthorized)->post(route('kepala-sekolah.persetujuan.bantuan.approve', $req), [
                'fund_id' => $fund->id,
                'amount_approved' => 100000,
            ])->assertStatus(403);
            $this->actingAs($unauthorized)->post(route('kepala-sekolah.persetujuan.bantuan.reject', $req), [
                'rejection_note' => 'Alasan penolakan valid',
            ])->assertStatus(403);
        }
    }

    public function test_index_displays_verified_balances_filters_and_show_auto_reads_notification(): void
    {
        $this->createVerifiedFundWithBalance('INF', 'Infak Masjid', 750000);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);

        $reqPending = $this->createDonationRequest([
            'ticket_code' => 'PB-TIKET-2026-KEP001',
            'title' => 'Bantuan Seragam Siswa',
            'review_note' => 'Sudah dicek wali kelas dan Guru PJ.',
        ]);
        $this->createDonationRequest([
            'ticket_code' => 'PB-TIKET-2026-KEP002',
            'title' => 'Bantuan Buku Paket',
            'status' => 'approved',
            'amount_approved' => 200000,
        ]);

        $kepsek->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => DonationRequestForwardedNotification::class,
            'data' => [
                'event_key' => "donation_request.forwarded:{$reqPending->id}:1",
                'category' => 'donation_request',
                'action' => 'forwarded',
                'title' => 'Persetujuan Bantuan',
                'message' => 'Menunggu keputusan Kepsek',
                'target_url' => "/kepala-sekolah/persetujuan/bantuan/{$reqPending->id}",
                'entity_type' => 'donation_request',
                'entity_id' => $reqPending->id,
            ],
        ]);

        $this->actingAs($kepsek)
            ->get(route('kepala-sekolah.persetujuan.index'))
            ->assertOk()
            ->assertSee('750.000');

        $this->actingAs($kepsek)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->getJson(route('kepala-sekolah.persetujuan.index', ['tab' => 'bantuan', 'status' => 'pending_kepsek']))
            ->assertOk()
            ->assertSee('PB-TIKET-2026-KEP001')
            ->assertDontSee('PB-TIKET-2026-KEP002');

        $this->actingAs($kepsek)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->getJson(route('kepala-sekolah.persetujuan.index', ['tab' => 'bantuan', 'status' => 'approved']))
            ->assertOk()
            ->assertSee('PB-TIKET-2026-KEP002');

        $this->actingAs($kepsek)
            ->get(route('kepala-sekolah.persetujuan.bantuan.show', $reqPending))
            ->assertOk()
            ->assertSee('Sudah dicek wali kelas dan Guru PJ.');

        $this->assertEquals(0, $kepsek->fresh()->unreadNotifications()->count());
    }

    public function test_kepala_sekolah_can_approve_within_requested_amount_and_fund_balance(): void
    {
        Notification::fake();

        $fund = $this->createVerifiedFundWithBalance('PGB', 'Dana Pagi Berbagi', 500000, 'pagi_berbagi');
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);
        $activeGuruPj = User::factory()->guruPj()->create(['is_active' => true]);
        $inactiveGuruPj = User::factory()->guruPj()->inactive()->create();

        $req = $this->createDonationRequest([
            'amount_requested' => 350000,
        ]);

        $this->actingAs($kepsek)
            ->post(route('kepala-sekolah.persetujuan.bantuan.approve', $req), [
                'fund_id' => $fund->id,
                'amount_approved' => 250000,
            ])
            ->assertRedirect(route('kepala-sekolah.persetujuan.bantuan.show', $req));

        $req->refresh();
        $this->assertSame('disbursed', $req->status);
        $this->assertSame($fund->id, $req->fund_id);
        $this->assertSame(250000, $req->amount_approved);
        $this->assertSame($kepsek->id, $req->approved_by);
        $this->assertNotNull($req->approved_at);

        // Pengeluaran resmi, rincian item, dan nomor nota otomatis terbuat
        $expense = Expense::query()->where('donation_request_id', $req->id)->first();
        $this->assertNotNull($expense);
        $this->assertSame('approved', $expense->status);
        $this->assertSame($fund->id, $expense->fund_id);
        $this->assertSame(250000, $expense->total_amount);
        $this->assertSame('bantuan_warga', $expense->purpose_type);
        $this->assertSame($req->requester_name, $expense->beneficiary_name);
        $this->assertSame($req->reviewed_by, $expense->created_by);
        $this->assertSame($kepsek->id, $expense->approved_by);
        $this->assertTrue($expense->is_public);
        $this->assertMatchesRegularExpression('/^NOTA\/PB\/\d{4}\/\d{3}$/', (string) $expense->receipt_number);
        $this->assertCount(1, $expense->items);
        $this->assertSame(250000, $expense->items->first()->subtotal);

        // Saldo dana langsung berkurang dari 500.000 menjadi 250.000
        $balanceService = app(FundBalanceService::class);
        $this->assertSame(250000, $balanceService->getAvailableBalance($fund->id));

        // Nota PDF langsung bisa diunduh & tombol tampil di halaman detail + pelacakan tiket
        $this->actingAs($kepsek)
            ->get(route('kepala-sekolah.persetujuan.bantuan.show', $req))
            ->assertOk()
            ->assertSee($expense->receipt_number)
            ->assertSee('Unduh Nota PDF');

        $this->actingAs($kepsek)
            ->get(route('pengeluaran.nota-pdf', $expense))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->get(route('bantuan.track', ['ticket_code' => $req->ticket_code]))
            ->assertOk()
            ->assertSee('Dana Disalurkan')
            ->assertSee($expense->receipt_number)
            ->assertSee('Unduh Nota PDF');

        // Pengaju bantuan (termasuk tamu tanpa login) bisa langsung mengunduh & pratinjau Nota PDF lewat kode tiket
        $this->post(route('logout'));
        $this->get(route('bantuan.nota-pdf', $req->ticket_code))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->get(route('bantuan.nota-pdf', [$req->ticket_code, 'mode' => 'preview']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        // Kode tiket tidak dikenal atau pengajuan belum disetujui mengembalikan 404
        $pendingReq = $this->createDonationRequest(['status' => 'pending_guru']);
        $this->get(route('bantuan.nota-pdf', $pendingReq->ticket_code))->assertNotFound();
        $this->get(route('bantuan.nota-pdf', 'PB-TIKET-2026-TIDAK0'))->assertNotFound();

        Notification::assertSentTo($activeGuruPj, DonationRequestDecidedNotification::class);
        Notification::assertNotSentTo($inactiveGuruPj, DonationRequestDecidedNotification::class);
    }

    public function test_approve_rejects_excess_balance_or_invalid_amount_or_inactive_fund(): void
    {
        Notification::fake();

        $fund = $this->createVerifiedFundWithBalance('INF', 'Infak Masjid', 200000);
        $inactiveFund = Fund::create([
            'code' => 'PGB-OLD',
            'name' => 'Dana Nonaktif',
            'type' => 'pagi_berbagi',
            'status' => 'inactive',
        ]);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);

        $req = $this->createDonationRequest([
            'amount_requested' => 400000,
        ]);

        // Melebihi saldo dana (200.000)
        $this->actingAs($kepsek)
            ->post(route('kepala-sekolah.persetujuan.bantuan.approve', $req), [
                'fund_id' => $fund->id,
                'amount_approved' => 300000,
            ])
            ->assertSessionHasErrors('amount_approved');

        // Melebihi nominal diminta
        $this->actingAs($kepsek)
            ->post(route('kepala-sekolah.persetujuan.bantuan.approve', $req), [
                'fund_id' => $fund->id,
                'amount_approved' => 450000,
            ])
            ->assertSessionHasErrors('amount_approved');

        // Nominal <= 0
        $this->actingAs($kepsek)
            ->post(route('kepala-sekolah.persetujuan.bantuan.approve', $req), [
                'fund_id' => $fund->id,
                'amount_approved' => 0,
            ])
            ->assertSessionHasErrors('amount_approved');

        // Dana tidak aktif
        $this->actingAs($kepsek)
            ->post(route('kepala-sekolah.persetujuan.bantuan.approve', $req), [
                'fund_id' => $inactiveFund->id,
                'amount_approved' => 100000,
            ])
            ->assertSessionHasErrors('fund_id');

        $this->assertSame('pending_kepsek', $req->fresh()->status);
        Notification::assertNothingSent();
    }

    public function test_reject_requires_reason_and_notifies_active_guru_pj(): void
    {
        Notification::fake();

        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);
        $activeGuruPj = User::factory()->guruPj()->create(['is_active' => true]);
        $req = $this->createDonationRequest();

        $this->actingAs($kepsek)
            ->post(route('kepala-sekolah.persetujuan.bantuan.reject', $req), [
                'rejection_note' => 'No',
            ])
            ->assertSessionHasErrors('rejection_note');

        $this->assertSame('pending_kepsek', $req->fresh()->status);

        $this->actingAs($kepsek)
            ->post(route('kepala-sekolah.persetujuan.bantuan.reject', $req), [
                'rejection_note' => 'Anggaran bulan ini diprioritaskan untuk kebutuhan darurat.',
            ])
            ->assertRedirect(route('kepala-sekolah.persetujuan.bantuan.show', $req));

        $req->refresh();
        $this->assertSame('rejected', $req->status);
        $this->assertSame($kepsek->id, $req->approved_by);
        $this->assertSame('Anggaran bulan ini diprioritaskan untuk kebutuhan darurat.', $req->rejection_note);

        Notification::assertSentTo($activeGuruPj, DonationRequestDecidedNotification::class);
    }

    public function test_non_pending_kepsek_requests_cannot_be_approved_or_rejected(): void
    {
        $fund = $this->createVerifiedFundWithBalance('INF', 'Infak Masjid', 500000);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);

        foreach (['pending_guru', 'approved', 'rejected', 'disbursed', 'cancelled'] as $status) {
            $req = $this->createDonationRequest(['status' => $status]);

            $this->actingAs($kepsek)
                ->post(route('kepala-sekolah.persetujuan.bantuan.approve', $req), [
                    'fund_id' => $fund->id,
                    'amount_approved' => 100000,
                ])
                ->assertSessionHasErrors('status');

            $this->actingAs($kepsek)
                ->post(route('kepala-sekolah.persetujuan.bantuan.reject', $req), [
                    'rejection_note' => 'Alasan penolakan yang cukup panjang.',
                ])
                ->assertSessionHasErrors('status');

            $this->assertSame($status, $req->fresh()->status);
        }
    }
}
