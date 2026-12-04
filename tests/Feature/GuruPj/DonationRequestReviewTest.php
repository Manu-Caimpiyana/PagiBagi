<?php

namespace Tests\Feature\GuruPj;

use App\Models\DonationRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class DonationRequestReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function createPendingRequest(array $overrides = []): DonationRequest
    {
        $path = UploadedFile::fake()->create('lampiran.pdf', 200, 'application/pdf')
            ->store('donation-requests/2026/11', 'local');

        return DonationRequest::create(array_merge([
            'ticket_code' => 'PB-TIKET-2026-'.strtoupper(Str::random(6)),
            'requester_name' => 'Warga Pemohon',
            'requester_type' => 'warga_sekitar',
            'requester_phone' => '081234567890',
            'title' => 'Bantuan Biaya Sekolah',
            'reason' => 'Membutuhkan bantuan biaya perlengkapan sekolah.',
            'amount_requested' => 350000,
            'status' => 'pending_guru',
            'document_path' => $path,
        ], $overrides));
    }

    public function test_only_guru_pj_can_access_review_routes(): void
    {
        $req = $this->createPendingRequest();

        $siswa = User::factory()->create(['must_change_password' => false]);
        $sekretaris = User::factory()->sekretaris()->create(['must_change_password' => false]);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);

        foreach ([$siswa, $sekretaris, $kepsek] as $unauthorized) {
            $this->actingAs($unauthorized)->get(route('guru-pj.pengajuan-bantuan.index'))->assertStatus(403);
            $this->actingAs($unauthorized)->get(route('guru-pj.pengajuan-bantuan.show', $req))->assertStatus(403);
            $this->actingAs($unauthorized)->post(route('guru-pj.pengajuan-bantuan.forward', $req))->assertStatus(403);
            $this->actingAs($unauthorized)->post(route('guru-pj.pengajuan-bantuan.reject', $req), ['rejection_note' => 'Alasan ditolak'])->assertStatus(403);
        }
    }

    public function test_index_filters_search_and_show_auto_reads_notification(): void
    {
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $reqA = $this->createPendingRequest(['ticket_code' => 'PB-TIKET-2026-AAAAAA', 'title' => 'Bantuan Obat']);
        $reqB = $this->createPendingRequest(['ticket_code' => 'PB-TIKET-2026-BBBBBB', 'title' => 'Bantuan Buku', 'status' => 'pending_kepsek']);

        $guruPj->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\DonationRequestCreatedNotification',
            'data' => [
                'event_key' => "donation_request.created:{$reqA->id}",
                'category' => 'donation_request',
                'title' => 'Pengajuan Baru',
                'message' => 'Test',
                'target_url' => "/guru-pj/pengajuan-bantuan/{$reqA->id}",
                'entity_type' => 'donation_request',
                'entity_id' => $reqA->id,
            ],
            'read_at' => null,
        ]);

        $this->actingAs($guruPj)
            ->get(route('guru-pj.pengajuan-bantuan.index', ['status' => 'pending_guru', 'search' => 'AAAAAA']))
            ->assertOk();

        $this->actingAs($guruPj)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->getJson(route('guru-pj.pengajuan-bantuan.index', ['status' => 'pending_guru', 'q' => 'AAAAAA']))
            ->assertOk()
            ->assertSee('PB-TIKET-2026-AAAAAA')
            ->assertDontSee('PB-TIKET-2026-BBBBBB');

        $this->actingAs($guruPj)
            ->get(route('guru-pj.pengajuan-bantuan.show', $reqA))
            ->assertOk()
            ->assertSee('081234567890')
            ->assertSee('Bantuan Obat');

        $this->assertSame(0, $guruPj->fresh()->unreadNotifications()->count());
    }

    public function test_forward_to_kepsek_works_with_or_without_note_and_notifies_active_kepsek(): void
    {
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $activeKepsek = User::factory()->kepalaSekolah()->create(['is_active' => true]);
        $inactiveKepsek = User::factory()->kepalaSekolah()->inactive()->create();

        // 1. Tanpa review_note (opsional)
        $req1 = $this->createPendingRequest();
        $this->actingAs($guruPj)
            ->post(route('guru-pj.pengajuan-bantuan.forward', $req1), ['review_note' => ''])
            ->assertRedirect(route('guru-pj.pengajuan-bantuan.show', $req1))
            ->assertSessionHas('success');

        $fresh1 = $req1->fresh();
        $this->assertSame('pending_kepsek', $fresh1->status);
        $this->assertSame($guruPj->id, $fresh1->reviewed_by);
        $this->assertNotNull($fresh1->reviewed_at);
        $this->assertNull($fresh1->review_note);
        $this->assertSame(1, $activeKepsek->notifications()->count());
        $this->assertSame(0, $inactiveKepsek->notifications()->count());

        // 2. Dengan review_note
        $req2 = $this->createPendingRequest();
        $this->actingAs($guruPj)
            ->post(route('guru-pj.pengajuan-bantuan.forward', $req2), ['review_note' => 'Sudah dikonfirmasi wali kelas.'])
            ->assertRedirect();

        $this->assertSame('Sudah dikonfirmasi wali kelas.', $req2->fresh()->review_note);
        $this->assertSame(2, $activeKepsek->notifications()->count());
    }

    public function test_reject_requires_reason_and_does_not_notify_kepsek(): void
    {
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $kepsek = User::factory()->kepalaSekolah()->create(['is_active' => true]);
        $req = $this->createPendingRequest();

        $this->actingAs($guruPj)
            ->post(route('guru-pj.pengajuan-bantuan.reject', $req), ['rejection_note' => 'abc'])
            ->assertSessionHasErrors('rejection_note');

        $this->actingAs($guruPj)
            ->post(route('guru-pj.pengajuan-bantuan.reject', $req), ['rejection_note' => 'Dokumen tidak valid.'])
            ->assertRedirect(route('guru-pj.pengajuan-bantuan.show', $req));

        $fresh = $req->fresh();
        $this->assertSame('rejected', $fresh->status);
        $this->assertSame('Dokumen tidak valid.', $fresh->rejection_note);
        $this->assertSame(0, $kepsek->notifications()->count());
    }

    public function test_non_pending_guru_requests_reject_forward_and_reject(): void
    {
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);

        foreach (['pending_kepsek', 'approved', 'rejected', 'disbursed', 'cancelled'] as $lockedStatus) {
            $req = $this->createPendingRequest(['status' => $lockedStatus]);

            $this->actingAs($guruPj)
                ->postJson(route('guru-pj.pengajuan-bantuan.forward', $req), [])
                ->assertStatus(422);

            $this->actingAs($guruPj)
                ->postJson(route('guru-pj.pengajuan-bantuan.reject', $req), ['rejection_note' => 'Ditolak minimal 5 karakter'])
                ->assertStatus(422);
        }
    }

    public function test_private_document_download_authorization(): void
    {
        $owner = User::factory()->create(['must_change_password' => false]);
        $otherStudent = User::factory()->create(['must_change_password' => false]);
        $guruPj = User::factory()->guruPj()->create(['must_change_password' => false]);
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);

        $req = $this->createPendingRequest(['requester_user_id' => $owner->id]);

        $this->get(route('bantuan.document', $req))->assertRedirect(route('login'));
        $this->actingAs($otherStudent)->get(route('bantuan.document', $req))->assertStatus(403);

        $this->actingAs($owner)->get(route('bantuan.document', $req))->assertOk();
        $this->actingAs($guruPj)->get(route('bantuan.document', $req))->assertOk();
        $this->actingAs($kepsek)->get(route('bantuan.document', $req))->assertOk();
    }
}
