<?php

namespace Tests\Feature\GuruPj;

use App\Models\CollectionSubmission;
use App\Models\Contribution;
use App\Models\Fund;
use App\Models\Rombel;
use App\Models\SubmissionFundTotal;
use App\Models\User;
use App\Services\Funds\FundBalanceService;
use Database\Seeders\FundSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class VerifySubmissionTest extends TestCase
{
    use RefreshDatabase;

    private function createSubmittedContext(bool $handedOver = false): array
    {
        $this->seed(FundSeeder::class);
        $masjid = Fund::where('code', 'MASJID')->firstOrFail();
        $pagiBerbagi = Fund::where('code', 'PAGI-BERBAGI')->firstOrFail();

        $rombel = Rombel::factory()->create(['name' => 'XII PPLG 2']);
        $sekretaris = User::factory()->sekretaris()->create([
            'name' => 'Sekretaris XII-2',
            'rombel_id' => $rombel->id,
            'must_change_password' => false,
        ]);
        $siswa = User::factory()->create([
            'name' => 'Siswa Test',
            'rombel_id' => $rombel->id,
            'is_active' => true,
        ]);
        $guruPj = User::factory()->guruPj()->create([
            'name' => 'Guru PJ Test',
            'must_change_password' => false,
        ]);

        $submission = CollectionSubmission::create([
            'rombel_id' => $rombel->id,
            'collection_date' => '2026-11-27',
            'submitted_by' => $sekretaris->id,
            'submitted_at' => '2026-11-27 08:30:00',
            'status' => 'submitted',
            'physical_form_handed_over' => $handedOver,
            'status_history' => [
                [
                    'status' => 'submitted',
                    'action' => 'submitted',
                    'actor_id' => $sekretaris->id,
                    'actor_name' => $sekretaris->name,
                    'at' => '2026-11-27T08:30:00+07:00',
                    'note' => 'Setoran dikirim',
                ],
            ],
        ]);

        Contribution::create([
            'submission_id' => $submission->id,
            'user_id' => $siswa->id,
            'fund_id' => $masjid->id,
            'amount' => 50000,
        ]);

        SubmissionFundTotal::create([
            'submission_id' => $submission->id,
            'fund_id' => $masjid->id,
            'digital_amount' => 50000,
            'physical_amount' => 50000,
            'cash_breakdown' => ['50000' => 1],
        ]);
        SubmissionFundTotal::create([
            'submission_id' => $submission->id,
            'fund_id' => $pagiBerbagi->id,
            'digital_amount' => 0,
            'physical_amount' => 0,
            'cash_breakdown' => ['50000' => 0],
        ]);

        return compact('rombel', 'sekretaris', 'siswa', 'guruPj', 'submission', 'masjid', 'pagiBerbagi');
    }

    public function test_only_guru_pj_can_access_show_verify_and_revision_routes(): void
    {
        $ctx = $this->createSubmittedContext();
        $kepsek = User::factory()->kepalaSekolah()->create(['must_change_password' => false]);

        foreach ([$ctx['sekretaris'], $kepsek] as $unauthorized) {
            $this->actingAs($unauthorized)
                ->get(route('guru-pj.verifikasi.show', $ctx['submission']))
                ->assertStatus(403);

            $this->actingAs($unauthorized)
                ->post(route('guru-pj.verifikasi.verify', $ctx['submission']), [])
                ->assertStatus(403);

            $this->actingAs($unauthorized)
                ->post(route('guru-pj.verifikasi.revision', $ctx['submission']), ['verification_note' => 'Revisi'])
                ->assertStatus(403);
        }
    }

    public function test_show_marks_guru_pj_notification_read_and_warns_if_physical_form_not_handed_over(): void
    {
        $ctx = $this->createSubmittedContext(handedOver: false);

        $ctx['guruPj']->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\SubmissionSubmittedNotification',
            'data' => [
                'event_key' => "submission.submitted:{$ctx['submission']->id}:1",
                'category' => 'submission',
                'title' => 'Setoran Baru',
                'message' => 'Menunggu verifikasi',
                'target_url' => "/guru-pj/verifikasi/{$ctx['submission']->id}",
                'entity_type' => 'collection_submission',
                'entity_id' => $ctx['submission']->id,
            ],
            'read_at' => null,
        ]);

        $this->assertSame(1, $ctx['guruPj']->unreadNotifications()->count());

        $this->actingAs($ctx['guruPj'])
            ->get(route('guru-pj.verifikasi.show', $ctx['submission']))
            ->assertOk()
            ->assertSee('Sekretaris belum menandai map fisik diserahkan')
            ->assertSee('1 lbr/kpg')
            ->assertSee($ctx['siswa']->name);

        $this->assertSame(0, $ctx['guruPj']->fresh()->unreadNotifications()->count());
    }

    public function test_verify_with_matching_digital_amount_updates_status_balance_and_notifies_secretary(): void
    {
        $ctx = $this->createSubmittedContext(handedOver: true);

        $this->actingAs($ctx['guruPj'])
            ->post(route('guru-pj.verifikasi.verify', $ctx['submission']), [
                'verified_amounts' => [
                    $ctx['masjid']->id => 50000,
                    $ctx['pagiBerbagi']->id => 0,
                ],
                'verification_note' => null,
            ])
            ->assertRedirect(route('guru-pj.verifikasi.show', $ctx['submission']))
            ->assertSessionHas('success');

        $fresh = $ctx['submission']->fresh();
        $this->assertSame('verified', $fresh->status);
        $this->assertSame($ctx['guruPj']->id, $fresh->verified_by);
        $this->assertNotNull($fresh->verified_at);
        $this->assertCount(2, $fresh->status_history);
        $this->assertSame('verified', $fresh->status_history[1]['action']);

        $this->assertDatabaseHas('submission_fund_totals', [
            'submission_id' => $ctx['submission']->id,
            'fund_id' => $ctx['masjid']->id,
            'verified_amount' => 50000,
        ]);

        $this->assertSame(50000, app(FundBalanceService::class)->getTotalVerifiedBalance());
        $this->assertSame(1, $ctx['sekretaris']->notifications()->count());
        $this->assertSame('verified', $ctx['sekretaris']->notifications()->first()->data['action']);
    }

    public function test_verify_with_different_amount_requires_note_and_uses_verified_amount_for_balance(): void
    {
        $ctx = $this->createSubmittedContext();

        // Berbeda dari digital (50000 -> 45000) tanpa catatan -> ditolak
        $this->actingAs($ctx['guruPj'])
            ->post(route('guru-pj.verifikasi.verify', $ctx['submission']), [
                'verified_amounts' => [
                    $ctx['masjid']->id => 45000,
                    $ctx['pagiBerbagi']->id => 0,
                ],
                'verification_note' => '',
            ])
            ->assertSessionHasErrors('verification_note');

        $this->assertSame('submitted', $ctx['submission']->fresh()->status);

        // Dengan catatan -> berhasil & saldo bertambah sebesar verified_amount (45000)
        $this->actingAs($ctx['guruPj'])
            ->post(route('guru-pj.verifikasi.verify', $ctx['submission']), [
                'verified_amounts' => [
                    $ctx['masjid']->id => 45000,
                    $ctx['pagiBerbagi']->id => 0,
                ],
                'verification_note' => 'Ada 1 uang sobek Rp 5.000 tidak layak edar.',
            ])
            ->assertRedirect(route('guru-pj.verifikasi.show', $ctx['submission']));

        $this->assertSame(45000, app(FundBalanceService::class)->getTotalVerifiedBalance());
    }

    public function test_request_revision_requires_note_and_notifies_secretary_without_changing_balance(): void
    {
        $ctx = $this->createSubmittedContext();

        $this->actingAs($ctx['guruPj'])
            ->post(route('guru-pj.verifikasi.revision', $ctx['submission']), [
                'verification_note' => 'Abc', // < 5 karakter
            ])
            ->assertSessionHasErrors('verification_note');

        $this->actingAs($ctx['guruPj'])
            ->post(route('guru-pj.verifikasi.revision', $ctx['submission']), [
                'verification_note' => 'Jumlah uang fisik kurang Rp 10.000.',
            ])
            ->assertRedirect(route('guru-pj.verifikasi.show', $ctx['submission']))
            ->assertSessionHas('success');

        $fresh = $ctx['submission']->fresh();
        $this->assertSame('revision_requested', $fresh->status);
        $this->assertSame('Jumlah uang fisik kurang Rp 10.000.', $fresh->verification_note);
        $this->assertNull($fresh->verified_at);
        $this->assertSame(0, app(FundBalanceService::class)->getTotalVerifiedBalance());
        $this->assertSame(1, $ctx['sekretaris']->notifications()->count());
        $this->assertSame('revision_requested', $ctx['sekretaris']->notifications()->first()->data['action']);
    }

    public function test_immutability_and_status_guard_rejects_non_submitted_submissions(): void
    {
        $ctx = $this->createSubmittedContext();

        foreach (['verified', 'draft', 'revision_requested'] as $lockedStatus) {
            $ctx['submission']->update(['status' => $lockedStatus]);

            $this->actingAs($ctx['guruPj'])
                ->postJson(route('guru-pj.verifikasi.verify', $ctx['submission']), [
                    'verified_amounts' => [
                        $ctx['masjid']->id => 50000,
                        $ctx['pagiBerbagi']->id => 0,
                    ],
                ])
                ->assertStatus(422);

            $this->actingAs($ctx['guruPj'])
                ->postJson(route('guru-pj.verifikasi.revision', $ctx['submission']), [
                    'verification_note' => 'Catatan revisi minimal 5 huruf',
                ])
                ->assertStatus(422);
        }
    }
}
