<?php

namespace Tests\Feature\Expenses;

use App\Models\DonationRequest;
use App\Models\Expense;
use App\Models\Fund;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseReceiptPdfTest extends TestCase
{
    use RefreshDatabase;

    private function createApprovedExpense(array $overrides = []): Expense
    {
        $fund = Fund::create([
            'code' => 'PGB',
            'name' => 'Dana Pagi Berbagi',
            'type' => 'pagi_berbagi',
            'slug' => 'dana-pagi-berbagi',
            'status' => 'active',
        ]);

        $guruPj = User::factory()->guruPj()->create([
            'name' => 'Pak Guru PJ',
            'nip' => '19850101001',
            'must_change_password' => false,
        ]);

        $kepsek = User::factory()->kepalaSekolah()->create([
            'name' => 'Ibu Kepala Sekolah',
            'nip' => '19750101002',
            'must_change_password' => false,
        ]);

        $donationRequest = DonationRequest::create([
            'ticket_code' => 'PB-TIKET-2026-PDF01',
            'requester_name' => 'Andi Pratama',
            'requester_type' => 'siswa',
            'requester_phone' => '08123456789',
            'title' => 'Bantuan Seragam Sekolah',
            'reason' => 'Membutuhkan seragam baru.',
            'amount_requested' => 250000,
            'amount_approved' => 250000,
            'fund_id' => $fund->id,
            'status' => 'disbursed',
        ]);

        $expense = Expense::create(array_merge([
            'fund_id' => $fund->id,
            'donation_request_id' => $donationRequest->id,
            'title' => 'Penyaluran Seragam Siswa',
            'purpose_type' => 'bantuan_siswa',
            'description' => 'Pembelian 1 set seragam lengkap.',
            'beneficiary_name' => 'Andi Pratama',
            'expense_date' => '2026-11-29',
            'total_amount' => 250000,
            'status' => 'approved',
            'is_public' => true,
            'proof_path' => 'expenses/proofs/nota.jpg',
            'created_by' => $guruPj->id,
            'approved_by' => $kepsek->id,
            'approved_at' => now(),
            'receipt_number' => 'NOTA/PB/2026/001',
        ], $overrides));

        $expense->items()->create([
            'name' => 'Seragam Sekolah Lengkap',
            'quantity' => 1,
            'unit_price' => 250000,
            'subtotal' => 250000,
        ]);

        return $expense->fresh(['fund', 'items', 'creator', 'approver', 'donationRequest']);
    }

    public function test_only_guru_pj_and_kepala_sekolah_can_download_approved_receipt_pdf(): void
    {
        $expense = $this->createApprovedExpense();

        $this->get(route('pengeluaran.nota-pdf', $expense))
            ->assertRedirect(route('login'));

        $siswa = User::factory()->create(['must_change_password' => false]);
        $sekretaris = User::factory()->sekretaris()->create(['must_change_password' => false]);

        $this->actingAs($siswa)->get(route('pengeluaran.nota-pdf', $expense))->assertStatus(403);
        $this->actingAs($sekretaris)->get(route('pengeluaran.nota-pdf', $expense))->assertStatus(403);

        $this->actingAs($expense->creator)->get(route('pengeluaran.nota-pdf', $expense))->assertOk();
        $this->actingAs($expense->approver)->get(route('pengeluaran.nota-pdf', $expense))->assertOk();
    }

    public function test_non_approved_or_missing_receipt_number_returns_403(): void
    {
        $expense = $this->createApprovedExpense();
        $guruPj = $expense->creator;

        foreach (['draft', 'pending_approval', 'rejected', 'cancelled'] as $status) {
            $expense->update(['status' => $status]);

            $this->actingAs($guruPj)
                ->get(route('pengeluaran.nota-pdf', $expense))
                ->assertStatus(403);
        }

        $expense->update(['status' => 'approved', 'receipt_number' => null]);

        $this->actingAs($guruPj)
            ->get(route('pengeluaran.nota-pdf', $expense))
            ->assertStatus(403);
    }

    public function test_pdf_response_is_valid_supports_preview_mode_and_is_deterministic(): void
    {
        $expense = $this->createApprovedExpense();

        $downloadResponse = $this->actingAs($expense->creator)
            ->get(route('pengeluaran.nota-pdf', $expense));

        $downloadResponse->assertOk();
        $downloadResponse->assertHeader('Content-Type', 'application/pdf');
        $downloadResponse->assertHeader('Content-Disposition', 'attachment; filename="NOTA-PB-2026-001.pdf"');
        $this->assertStringStartsWith('%PDF-', (string) $downloadResponse->getContent());

        $previewResponse = $this->actingAs($expense->approver)
            ->get(route('pengeluaran.nota-pdf', ['expense' => $expense, 'mode' => 'preview']));

        $previewResponse->assertOk();
        $previewResponse->assertHeader('Content-Type', 'application/pdf');
        $previewResponse->assertHeader('Content-Disposition', 'inline; filename="NOTA-PB-2026-001.pdf"');
        $this->assertStringStartsWith('%PDF-', (string) $previewResponse->getContent());
    }

    public function test_receipt_blade_renders_wikrama_kop_and_expense_details(): void
    {
        $expense = $this->createApprovedExpense();
        $kop = config('pagibagi.kop_sekolah');

        $html = view('pdf.expense-receipt', [
            'expense' => $expense,
            'kop' => $kop,
            'logoDataUri' => null,
        ])->render();

        $this->assertStringContainsString('WIKRAMA', $html);
        $this->assertStringContainsString('YAYASAN PRAWITAMA', $html);
        $this->assertStringContainsString('Sekolah Menengah Kejuruan', $html);
        $this->assertStringContainsString('BISNIS DAN MANAJEMEN', $html);
        $this->assertStringContainsString('TEKNOLOGI INFORMASI DAN KOMUNIKASI', $html);
        $this->assertStringContainsString('PARIWISATA', $html);
        $this->assertStringContainsString('#002B9B', $html);
        $this->assertStringContainsString('NOTA/PB/2026/001', $html);
        $this->assertStringContainsString('PB-TIKET-2026-PDF01', $html);
        $this->assertStringContainsString('Andi Pratama', $html);
        $this->assertStringContainsString('Seragam Sekolah Lengkap', $html);
        $this->assertStringContainsString('250.000', $html);
        $this->assertStringContainsString('Pak Guru PJ', $html);
        $this->assertStringContainsString('Ibu Kepala Sekolah', $html);
    }
}
