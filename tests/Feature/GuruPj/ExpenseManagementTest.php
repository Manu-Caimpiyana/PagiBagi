<?php

namespace Tests\Feature\GuruPj;

use App\Models\CollectionSubmission;
use App\Models\DonationRequest;
use App\Models\Expense;
use App\Models\Fund;
use App\Models\Rombel;
use App\Models\SubmissionFundTotal;
use App\Models\User;
use App\Notifications\ExpenseSubmittedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ExpenseManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function createVerifiedFundWithBalance(string $code, string $name, int $balance, string $type = 'masjid'): Fund
    {
        $fund = Fund::create([
            'code' => $code,
            'name' => $name,
            'type' => $type,
            'slug' => Str::slug($name),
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
                'physical_amount' => $balance,
                'verified_amount' => $balance,
            ]);
        }

        return $fund;
    }

    private function createExpenseRecord(Fund $fund, User $creator, array $overrides = []): Expense
    {
        $expense = Expense::create(array_merge([
            'fund_id' => $fund->id,
            'title' => 'Pembelian Perlengkapan',
            'purpose_type' => 'operasional',
            'beneficiary_name' => 'Panitia Sekolah',
            'expense_date' => now()->toDateString(),
            'total_amount' => 150000,
            'status' => 'draft',
            'is_public' => true,
            'created_by' => $creator->id,
        ], $overrides));

        $expense->items()->create([
            'name' => 'Kertas & Alat Tulis',
            'quantity' => 3,
            'unit_price' => 50000,
            'subtotal' => 150000,
        ]);

        return $expense;
    }

    public function test_only_guru_pj_can_access_expense_routes(): void
    {
        $fund = $this->createVerifiedFundWithBalance('INF', 'Infak Masjid', 500000);
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $expense = $this->createExpenseRecord($fund, $guruPj);

        $siswa = User::factory()->create(['must_change_password' => false]);
        $sekretaris = User::factory()->sekretaris()->create(['must_change_password' => false]);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);

        foreach ([$siswa, $sekretaris, $kepsek] as $unauthorized) {
            $this->actingAs($unauthorized)->get(route('guru-pj.pengeluaran.index'))->assertStatus(403);
            $this->actingAs($unauthorized)->get(route('guru-pj.pengeluaran.create'))->assertStatus(403);
            $this->actingAs($unauthorized)->post(route('guru-pj.pengeluaran.store'), [])->assertStatus(403);
            $this->actingAs($unauthorized)->get(route('guru-pj.pengeluaran.show', $expense))->assertStatus(403);
            $this->actingAs($unauthorized)->get(route('guru-pj.pengeluaran.edit', $expense))->assertStatus(403);
            $this->actingAs($unauthorized)->put(route('guru-pj.pengeluaran.update', $expense), [])->assertStatus(403);
            $this->actingAs($unauthorized)->post(route('guru-pj.pengeluaran.submit', $expense))->assertStatus(403);
            $this->actingAs($unauthorized)->patch(route('guru-pj.pengeluaran.cancel', $expense))->assertStatus(403);
        }
    }

    public function test_guru_pj_can_save_draft_without_proof_even_above_balance_and_server_computes_total(): void
    {
        $fund = $this->createVerifiedFundWithBalance('INF', 'Infak Masjid', 100000);
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);

        $this->actingAs($guruPj)
            ->post(route('guru-pj.pengeluaran.store'), [
                'fund_id' => $fund->id,
                'title' => 'Rancangan Perbaikan Sound Masjid',
                'purpose_type' => 'pembangunan_masjid',
                'expense_date' => now()->toDateString(),
                'beneficiary_name' => 'DKM Masjid Sekolah',
                'is_public' => '1',
                'total_amount' => 1, // nilai palsu harus diabaikan server
                'items' => [
                    ['name' => 'Mikrofon Wireless', 'quantity' => 2, 'unit_price' => 175000],
                    ['name' => 'Kabel Audio', 'quantity' => 1, 'unit_price' => 50000],
                ],
                'action' => 'draft',
            ])
            ->assertRedirect();

        $expense = Expense::query()->where('title', 'Rancangan Perbaikan Sound Masjid')->firstOrFail();
        $this->assertSame('draft', $expense->status);
        $this->assertNull($expense->proof_path);
        $this->assertSame(400000, $expense->total_amount);
        $this->assertCount(2, $expense->items);
        $this->assertSame(350000, $expense->items[0]->subtotal);
    }

    public function test_submit_requires_proof_and_sufficient_balance_and_notifies_active_kepala_sekolah(): void
    {
        Notification::fake();

        $fund = $this->createVerifiedFundWithBalance('PGB', 'Dana Pagi Berbagi', 300000, 'pagi_berbagi');
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $activeKepsek = User::factory()->kepalaSekolah()->create(['is_active' => true]);
        $inactiveKepsek = User::factory()->kepalaSekolah()->inactive()->create();

        // Gagal submit tanpa bukti
        $this->actingAs($guruPj)
            ->post(route('guru-pj.pengeluaran.store'), [
                'fund_id' => $fund->id,
                'title' => 'Bantuan Alat Tulis',
                'purpose_type' => 'bantuan_siswa',
                'expense_date' => now()->toDateString(),
                'beneficiary_name' => 'Siswa Kelas X',
                'items' => [['name' => 'Paket Buku', 'quantity' => 2, 'unit_price' => 100000]],
                'action' => 'submit',
            ])
            ->assertSessionHasErrors('proof');

        // Gagal submit melebihi saldo (400.000 > 300.000)
        $this->actingAs($guruPj)
            ->post(route('guru-pj.pengeluaran.store'), [
                'fund_id' => $fund->id,
                'title' => 'Bantuan Alat Tulis',
                'purpose_type' => 'bantuan_siswa',
                'expense_date' => now()->toDateString(),
                'beneficiary_name' => 'Siswa Kelas X',
                'proof' => UploadedFile::fake()->image('nota.jpg'),
                'items' => [['name' => 'Paket Buku', 'quantity' => 4, 'unit_price' => 100000]],
                'action' => 'submit',
            ])
            ->assertSessionHasErrors('total_amount');

        Notification::assertNothingSent();

        // Berhasil submit dengan bukti & saldo cukup (250.000 <= 300.000)
        $this->actingAs($guruPj)
            ->post(route('guru-pj.pengeluaran.store'), [
                'fund_id' => $fund->id,
                'title' => 'Bantuan Alat Tulis',
                'purpose_type' => 'bantuan_siswa',
                'expense_date' => now()->toDateString(),
                'beneficiary_name' => 'Siswa Kelas X',
                'proof' => UploadedFile::fake()->image('nota-valid.jpg'),
                'items' => [['name' => 'Paket Buku', 'quantity' => 5, 'unit_price' => 50000]],
                'action' => 'submit',
            ])
            ->assertRedirect();

        $expense = Expense::query()->where('title', 'Bantuan Alat Tulis')->firstOrFail();
        $this->assertSame('pending_approval', $expense->status);
        $this->assertSame(250000, $expense->total_amount);
        Storage::disk('public')->assertExists($expense->proof_path);

        Notification::assertSentTo($activeKepsek, ExpenseSubmittedNotification::class);
        Notification::assertNotSentTo($inactiveKepsek, ExpenseSubmittedNotification::class);
    }

    public function test_edit_rejected_expense_and_replacing_proof_deletes_old_file(): void
    {
        Notification::fake();

        $fund = $this->createVerifiedFundWithBalance('INF', 'Infak Masjid', 500000);
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $oldProof = UploadedFile::fake()->image('old.jpg')->store('expenses/proofs', 'public');

        $expense = $this->createExpenseRecord($fund, $guruPj, [
            'status' => 'rejected',
            'proof_path' => $oldProof,
            'rejection_note' => 'Foto nota kurang jelas.',
        ]);

        $this->actingAs($guruPj)
            ->get(route('guru-pj.pengeluaran.edit', $expense))
            ->assertOk()
            ->assertSee('Foto nota kurang jelas.');

        $this->actingAs($guruPj)
            ->put(route('guru-pj.pengeluaran.update', $expense), [
                'fund_id' => $fund->id,
                'title' => 'Pembelian Perlengkapan Revisi',
                'purpose_type' => 'operasional',
                'expense_date' => now()->toDateString(),
                'beneficiary_name' => 'Panitia Sekolah',
                'proof' => UploadedFile::fake()->image('new.jpg'),
                'items' => [['name' => 'Kertas A4', 'quantity' => 2, 'unit_price' => 60000]],
                'action' => 'submit',
            ])
            ->assertRedirect(route('guru-pj.pengeluaran.show', $expense));

        $expense->refresh();
        $this->assertSame('pending_approval', $expense->status);
        $this->assertNull($expense->rejection_note);
        $this->assertSame(120000, $expense->total_amount);
        Storage::disk('public')->assertMissing($oldProof);
        Storage::disk('public')->assertExists($expense->proof_path);
    }

    public function test_cancel_and_status_lock_for_non_editable_expenses(): void
    {
        $fund = $this->createVerifiedFundWithBalance('INF', 'Infak Masjid', 500000);
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);

        $draft = $this->createExpenseRecord($fund, $guruPj, ['status' => 'draft']);
        $this->actingAs($guruPj)
            ->patch(route('guru-pj.pengeluaran.cancel', $draft))
            ->assertRedirect(route('guru-pj.pengeluaran.show', $draft));
        $this->assertSame('cancelled', $draft->fresh()->status);

        foreach (['pending_approval', 'approved', 'cancelled'] as $lockedStatus) {
            $locked = $this->createExpenseRecord($fund, $guruPj, [
                'status' => $lockedStatus,
                'proof_path' => 'expenses/proofs/sample.jpg',
            ]);

            $this->actingAs($guruPj)->get(route('guru-pj.pengeluaran.edit', $locked))->assertStatus(403);
            $this->actingAs($guruPj)->post(route('guru-pj.pengeluaran.submit', $locked))->assertSessionHasErrors('status');
            $this->actingAs($guruPj)->patch(route('guru-pj.pengeluaran.cancel', $locked))->assertSessionHasErrors('status');
        }
    }

    public function test_linking_donation_request_accepts_approved_and_rejects_unapproved_or_already_linked(): void
    {
        $fund = $this->createVerifiedFundWithBalance('PGB', 'Dana Pagi Berbagi', 500000, 'pagi_berbagi');
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);

        $approvedReq = DonationRequest::create([
            'ticket_code' => 'PB-TIKET-2026-APP001',
            'requester_name' => 'Siswa Penerima',
            'requester_type' => 'siswa',
            'requester_phone' => '08123456789',
            'title' => 'Bantuan Seragam',
            'reason' => 'Kebutuhan seragam sekolah.',
            'amount_requested' => 200000,
            'amount_approved' => 200000,
            'fund_id' => $fund->id,
            'status' => 'approved',
        ]);

        $pendingReq = DonationRequest::create([
            'ticket_code' => 'PB-TIKET-2026-PEN001',
            'requester_name' => 'Warga Lain',
            'requester_type' => 'warga_sekitar',
            'requester_phone' => '08123456780',
            'title' => 'Bantuan Lain',
            'reason' => 'Belum disetujui Kepsek.',
            'amount_requested' => 200000,
            'status' => 'pending_kepsek',
        ]);

        // Tolak penautan pengajuan belum approved
        $this->actingAs($guruPj)
            ->post(route('guru-pj.pengeluaran.store'), [
                'fund_id' => $fund->id,
                'donation_request_id' => $pendingReq->id,
                'title' => 'Coba Tautkan Pending',
                'purpose_type' => 'bantuan_warga',
                'expense_date' => now()->toDateString(),
                'beneficiary_name' => 'Warga Lain',
                'items' => [['name' => 'Paket', 'quantity' => 1, 'unit_price' => 100000]],
                'action' => 'draft',
            ])
            ->assertSessionHasErrors('donation_request_id');

        // Berhasil menautkan pengajuan approved
        $this->actingAs($guruPj)
            ->post(route('guru-pj.pengeluaran.store'), [
                'fund_id' => $fund->id,
                'donation_request_id' => $approvedReq->id,
                'title' => 'Penyaluran Bantuan Seragam',
                'purpose_type' => 'bantuan_siswa',
                'expense_date' => now()->toDateString(),
                'beneficiary_name' => 'Siswa Penerima',
                'items' => [['name' => 'Seragam', 'quantity' => 1, 'unit_price' => 200000]],
                'action' => 'draft',
            ])
            ->assertRedirect();

        // Tolak penautan ganda ke approvedReq yang sudah dipakai
        $this->actingAs($guruPj)
            ->post(route('guru-pj.pengeluaran.store'), [
                'fund_id' => $fund->id,
                'donation_request_id' => $approvedReq->id,
                'title' => 'Tautan Ganda',
                'purpose_type' => 'bantuan_siswa',
                'expense_date' => now()->toDateString(),
                'beneficiary_name' => 'Siswa Penerima',
                'items' => [['name' => 'Seragam', 'quantity' => 1, 'unit_price' => 100000]],
                'action' => 'draft',
            ])
            ->assertSessionHasErrors('donation_request_id');
    }
}
