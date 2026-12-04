<?php

namespace Tests\Feature;

use App\Models\DonationRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DonationRequestSubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Cache::flush();
    }

    public function test_guest_and_student_can_submit_donation_request_and_store_private_document(): void
    {
        $guruPj = User::factory()->guruPj()->create(['is_active' => true]);
        $inactiveGuru = User::factory()->guruPj()->inactive()->create();

        // 0. Halaman form menampilkan peringatan untuk menyalin & menyimpan kode tiket setelah kirim
        $this->get(route('bantuan.create'))
            ->assertOk()
            ->assertSee('Perhatian: Jangan Lupa Salin & Simpan Kode Tiket Setelah Mengirim');

        // 1. Tamu tanpa login
        $guestDoc = UploadedFile::fake()->create('surat-rt.pdf', 500, 'application/pdf');
        $response = $this->post(route('bantuan.store'), [
            'website_url' => '',
            'requester_name' => 'Siti Aminah',
            'requester_type' => 'warga_sekitar',
            'requester_phone' => '081234567890',
            'title' => 'Bantuan Biaya Pengobatan',
            'reason' => 'Membutuhkan bantuan biaya pengobatan rawat jalan keluarga.',
            'amount_requested' => 500000,
            'document' => $guestDoc,
        ]);

        $response->assertRedirect(route('bantuan.submitted'))
            ->assertSessionHas('submitted_ticket_code');

        $guestRequest = DonationRequest::firstOrFail();

        // Halaman konfirmasi menampilkan kode tiket & warning penting salin dan simpan tiket
        $this->withSession([
            'submitted_ticket_code' => $guestRequest->ticket_code,
            'submitted_title' => $guestRequest->title,
        ])
            ->get(route('bantuan.submitted'))
            ->assertOk()
            ->assertSee($guestRequest->ticket_code)
            ->assertSee('Peringatan Penting: Segera Salin & Simpan Kode Tiket Anda!')
            ->assertSee('Salin Kode Tiket');
        $this->assertMatchesRegularExpression('/^PB-TIKET-\d{4}-[23456789ABCDEFGHJKLMNPQRSTUVWXYZ]{6}$/', $guestRequest->ticket_code);
        $this->assertSame('pending_guru', $guestRequest->status);
        $this->assertNull($guestRequest->requester_user_id);
        Storage::disk('local')->assertExists($guestRequest->document_path);

        $this->assertSame(1, $guruPj->notifications()->count());
        $this->assertSame(0, $inactiveGuru->notifications()->count());

        // 2. Siswa login (prefill otomatis nama & jenis siswa)
        $siswa = User::factory()->create([
            'name' => 'Rizky Pratama',
            'must_change_password' => false,
        ]);
        $studentDoc = UploadedFile::fake()->image('bukti.jpg');

        $this->actingAs($siswa)
            ->post(route('bantuan.store'), [
                'website_url' => '',
                'requester_name' => 'Nama Palsu',
                'requester_type' => 'warga_sekitar',
                'requester_phone' => '089876543210',
                'title' => 'Bantuan Seragam Sekolah',
                'reason' => 'Seragam sekolah rusak dan perlu penggantian segera.',
                'amount_requested' => 250000,
                'document' => $studentDoc,
            ])
            ->assertRedirect(route('bantuan.submitted'));

        $studentRequest = DonationRequest::where('requester_user_id', $siswa->id)->firstOrFail();
        $this->assertSame('Rizky Pratama', $studentRequest->requester_name);
        $this->assertSame('siswa', $studentRequest->requester_type);
    }

    public function test_validation_rejects_missing_or_invalid_document(): void
    {
        $this->postJson(route('bantuan.store'), [
            'requester_name' => 'Budi',
            'requester_type' => 'warga_sekitar',
            'requester_phone' => '081234567890',
            'title' => 'Bantuan Sekolah',
            'reason' => 'Membutuhkan bantuan biaya sekolah semester ini.',
            'amount_requested' => 100000,
        ])->assertStatus(422)->assertJsonValidationErrors('document');

        $badFile = UploadedFile::fake()->create('malware.txt', 100, 'text/plain');
        $this->postJson(route('bantuan.store'), [
            'requester_name' => 'Budi',
            'requester_type' => 'warga_sekitar',
            'requester_phone' => '081234567890',
            'title' => 'Bantuan Sekolah',
            'reason' => 'Membutuhkan bantuan biaya sekolah semester ini.',
            'amount_requested' => 100000,
            'document' => $badFile,
        ])->assertStatus(422)->assertJsonValidationErrors('document');

        $this->assertDatabaseCount('donation_requests', 0);
    }

    public function test_honeypot_and_rate_limiter_block_spam(): void
    {
        $guruPj = User::factory()->guruPj()->create(['is_active' => true]);

        // Honeypot terisi -> ditolak 422 tanpa menyimpan DB
        $this->postJson(route('bantuan.store'), [
            'website_url' => 'https://spam.example',
            'requester_name' => 'Spam Bot',
            'requester_type' => 'warga_sekitar',
            'requester_phone' => '081234567890',
            'title' => 'Spam Bantuan',
            'reason' => 'Pesan spam panjang lebih dari dua puluh karakter.',
            'amount_requested' => 100000,
            'document' => UploadedFile::fake()->image('doc.png'),
        ])->assertStatus(422);

        $this->assertDatabaseCount('donation_requests', 0);
        $this->assertSame(0, $guruPj->notifications()->count());

        Cache::flush();

        // Rate limit throttle:3,10 -> permintaan ke-4 mengembalikan 429
        for ($i = 1; $i <= 3; $i++) {
            $this->post(route('bantuan.store'), [
                'website_url' => '',
                'requester_name' => "Pemohon {$i}",
                'requester_type' => 'warga_sekitar',
                'requester_phone' => '081234567890',
                'title' => "Permohonan Ke {$i}",
                'reason' => 'Membutuhkan bantuan mendesak untuk keperluan keluarga.',
                'amount_requested' => 100000,
                'document' => UploadedFile::fake()->image("doc{$i}.png"),
            ])->assertRedirect(route('bantuan.submitted'));
        }

        $this->post(route('bantuan.store'), [
            'website_url' => '',
            'requester_name' => 'Pemohon 4',
            'requester_type' => 'warga_sekitar',
            'requester_phone' => '081234567890',
            'title' => 'Permohonan Ke 4',
            'reason' => 'Membutuhkan bantuan mendesak untuk keperluan keluarga.',
            'amount_requested' => 100000,
            'document' => UploadedFile::fake()->image('doc4.png'),
        ])->assertStatus(429);
    }

    public function test_public_tracking_masks_name_and_hides_phone_and_document_path(): void
    {
        $request = DonationRequest::create([
            'ticket_code' => 'PB-TIKET-2026-AB3K9M',
            'requester_name' => 'Rizky Pratama',
            'requester_type' => 'warga_sekitar',
            'requester_phone' => '081299998888',
            'title' => 'Bantuan Sembako Warga',
            'reason' => 'Kebutuhan pokok keluarga terdampak.',
            'amount_requested' => 300000,
            'status' => 'pending_kepsek',
            'document_path' => 'donation-requests/2026/11/rahasia-ktp.pdf',
        ]);

        // Case-insensitive & spasi pada query
        $this->get(route('bantuan.track', ['ticket_code' => ' pb-tiket-2026-ab3k9m ']))
            ->assertOk()
            ->assertSee('PB-TIKET-2026-AB3K9M')
            ->assertSee('R**** P******')
            ->assertSee('Bantuan Sembako Warga')
            ->assertDontSee('Rizky Pratama')
            ->assertDontSee('081299998888')
            ->assertDontSee('rahasia-ktp.pdf');

        // Tiket tidak dikenal
        $this->get(route('bantuan.track', ['ticket_code' => 'PB-TIKET-2026-XXXXXX']))
            ->assertOk()
            ->assertSee('Tiket tidak ditemukan');
    }

    public function test_student_can_cancel_own_pending_guru_request_only(): void
    {
        $siswaA = User::factory()->create(['must_change_password' => false]);
        $siswaB = User::factory()->create(['must_change_password' => false]);

        $reqA = DonationRequest::create([
            'ticket_code' => 'PB-TIKET-2026-CANC11',
            'requester_user_id' => $siswaA->id,
            'requester_name' => $siswaA->name,
            'requester_type' => 'siswa',
            'requester_phone' => '08123456789',
            'title' => 'Bantuan Buku',
            'reason' => 'Membeli buku paket pelajaran.',
            'amount_requested' => 150000,
            'status' => 'pending_guru',
            'document_path' => 'donation-requests/2026/11/buku.pdf',
        ]);

        // Siswa B tidak boleh membatalkan pengajuan Siswa A
        $this->actingAs($siswaB)
            ->patch(route('siswa.bantuan.cancel', $reqA))
            ->assertStatus(403);

        // Siswa A berhasil membatalkan saat pending_guru
        $this->actingAs($siswaA)
            ->patch(route('siswa.bantuan.cancel', $reqA))
            ->assertRedirect(route('siswa.bantuan.index'))
            ->assertSessionHas('success');

        $this->assertSame('cancelled', $reqA->fresh()->status);

        // Tidak boleh membatalkan bila status sudah pending_kepsek
        $reqA->update(['status' => 'pending_kepsek']);
        $this->actingAs($siswaA)
            ->patchJson(route('siswa.bantuan.cancel', $reqA))
            ->assertStatus(422);
    }
}
