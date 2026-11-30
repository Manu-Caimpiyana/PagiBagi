<?php

namespace Tests\Feature\Database;

use App\Models\CollectionSubmission;
use App\Models\Contribution;
use App\Models\DonationRequest;
use App\Models\Expense;
use App\Models\ExpenseItem;
use App\Models\Fund;
use App\Models\Rayon;
use App\Models\Rombel;
use App\Models\SubmissionFundTotal;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class SchemaAndRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_eleven_erd_tables_and_columns_exist(): void
    {
        $expectedTables = [
            'rayons' => ['id', 'name', 'code', 'mentor_name', 'created_at', 'updated_at'],
            'rombels' => ['id', 'name', 'academic_year', 'grade_level', 'is_active', 'created_at', 'updated_at'],
            'users' => [
                'id', 'name', 'email', 'nis', 'nip', 'password', 'role', 'phone',
                'avatar_path', 'rayon_id', 'rombel_id', 'is_active', 'must_change_password',
                'show_on_leaderboard', 'remember_token', 'created_at', 'updated_at', 'deleted_at',
            ],
            'funds' => [
                'id', 'code', 'name', 'type', 'slug', 'description', 'target_amount',
                'start_date', 'end_date', 'status', 'cover_path', 'created_by',
                'approved_by', 'approved_at', 'rejection_note', 'created_at', 'updated_at',
            ],
            'collection_submissions' => [
                'id', 'rombel_id', 'collection_date', 'submitted_by', 'status',
                'physical_form_handed_over', 'submitted_at', 'verified_by', 'verified_at',
                'verification_note', 'status_history', 'created_at', 'updated_at',
            ],
            'contributions' => ['id', 'submission_id', 'user_id', 'fund_id', 'amount', 'created_at', 'updated_at'],
            'submission_fund_totals' => [
                'id', 'submission_id', 'fund_id', 'digital_amount', 'physical_amount',
                'verified_amount', 'cash_breakdown', 'created_at', 'updated_at',
            ],
            'donation_requests' => [
                'id', 'ticket_code', 'requester_user_id', 'requester_name', 'requester_type',
                'requester_phone', 'title', 'reason', 'amount_requested', 'amount_approved',
                'fund_id', 'status', 'document_path', 'reviewed_by', 'reviewed_at',
                'review_note', 'approved_by', 'approved_at', 'rejection_note',
                'created_at', 'updated_at',
            ],
            'expenses' => [
                'id', 'fund_id', 'donation_request_id', 'title', 'purpose_type',
                'description', 'beneficiary_name', 'expense_date', 'total_amount', 'status',
                'is_public', 'proof_path', 'created_by', 'approved_by', 'approved_at',
                'rejection_note', 'receipt_number', 'created_at', 'updated_at',
            ],
            'expense_items' => ['id', 'expense_id', 'name', 'quantity', 'unit_price', 'subtotal', 'created_at', 'updated_at'],
            'notifications' => ['id', 'type', 'notifiable_type', 'notifiable_id', 'data', 'read_at', 'created_at', 'updated_at'],
        ];

        foreach ($expectedTables as $table => $columns) {
            $this->assertTrue(Schema::hasTable($table), "Table [{$table}] does not exist.");
            $this->assertTrue(
                Schema::hasColumns($table, $columns),
                "Table [{$table}] is missing expected columns."
            );
        }
    }

    public function test_database_seeder_is_idempotent_and_seeds_initial_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('funds', 2);
        $this->assertDatabaseHas('funds', [
            'code' => 'MASJID',
            'type' => 'masjid',
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('funds', [
            'code' => 'PAGI-BERBAGI',
            'type' => 'pagi_berbagi',
            'status' => 'active',
        ]);

        $this->assertDatabaseCount('rayons', 3);
        $this->assertDatabaseCount('rombels', 3);
        $this->assertDatabaseCount('users', 4);

        foreach (['guru_pj', 'kepala_sekolah', 'sekretaris', 'siswa'] as $role) {
            $user = User::where('role', $role)->first();
            $this->assertNotNull($user, "Missing seeded user for role [{$role}].");
            $this->assertTrue(Hash::check('password123', $user->password));
        }
    }

    public function test_users_nullability_allows_multiple_students_without_email_or_nip(): void
    {
        $studentA = User::factory()->create(['nis' => '12600001', 'email' => null, 'nip' => null]);
        $studentB = User::factory()->create(['nis' => '12600002', 'email' => null, 'nip' => null]);
        $guru = User::factory()->guruPj()->create();

        $this->assertNull($studentA->email);
        $this->assertNull($studentB->nip);
        $this->assertNull($guru->nis);
        $this->assertNotNull($guru->nip);
        $this->assertNotNull($guru->email);
    }

    public function test_composite_unique_constraints_throw_query_exception_on_duplicates(): void
    {
        $rombel = Rombel::factory()->create([
            'name' => 'PPLG XI-1',
            'academic_year' => '2026/2027',
        ]);

        $this->expectException(QueryException::class);
        Rombel::factory()->create([
            'name' => 'PPLG XI-1',
            'academic_year' => '2026/2027',
        ]);
    }

    public function test_submission_contribution_and_fund_total_composite_uniques(): void
    {
        $rombel = Rombel::factory()->create();
        $sekretaris = User::factory()->sekretaris()->create(['rombel_id' => $rombel->id]);
        $siswa = User::factory()->create(['rombel_id' => $rombel->id]);
        $fund = Fund::factory()->create();

        $submission = CollectionSubmission::create([
            'rombel_id' => $rombel->id,
            'collection_date' => '2026-11-27',
            'submitted_by' => $sekretaris->id,
            'status' => 'draft',
        ]);

        try {
            CollectionSubmission::create([
                'rombel_id' => $rombel->id,
                'collection_date' => '2026-11-27',
                'submitted_by' => $sekretaris->id,
                'status' => 'draft',
            ]);
            $this->fail('Expected QueryException for duplicate collection_submissions(rombel_id, collection_date).');
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }

        Contribution::create([
            'submission_id' => $submission->id,
            'user_id' => $siswa->id,
            'fund_id' => $fund->id,
            'amount' => 5000,
        ]);

        try {
            Contribution::create([
                'submission_id' => $submission->id,
                'user_id' => $siswa->id,
                'fund_id' => $fund->id,
                'amount' => 10000,
            ]);
            $this->fail('Expected QueryException for duplicate contributions(submission_id, user_id, fund_id).');
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }

        SubmissionFundTotal::create([
            'submission_id' => $submission->id,
            'fund_id' => $fund->id,
            'digital_amount' => 5000,
            'physical_amount' => 5000,
        ]);

        try {
            SubmissionFundTotal::create([
                'submission_id' => $submission->id,
                'fund_id' => $fund->id,
                'digital_amount' => 5000,
                'physical_amount' => 5000,
            ]);
            $this->fail('Expected QueryException for duplicate submission_fund_totals(submission_id, fund_id).');
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_eloquent_relationships_on_delete_behaviors_and_soft_deletes(): void
    {
        $rayon = Rayon::factory()->create();
        $rombel = Rombel::factory()->create();
        $guru = User::factory()->guruPj()->create();
        $kepsek = User::factory()->kepalaSekolah()->create();
        $sekretaris = User::factory()->sekretaris()->create([
            'rayon_id' => $rayon->id,
            'rombel_id' => $rombel->id,
        ]);
        $siswa = User::factory()->create([
            'rayon_id' => $rayon->id,
            'rombel_id' => $rombel->id,
        ]);

        $fund = Fund::factory()->create([
            'created_by' => $guru->id,
            'approved_by' => $kepsek->id,
            'approved_at' => now(),
        ]);

        $submission = CollectionSubmission::create([
            'rombel_id' => $rombel->id,
            'collection_date' => '2026-11-27',
            'submitted_by' => $sekretaris->id,
            'status' => 'verified',
            'verified_by' => $guru->id,
            'verified_at' => now(),
            'status_history' => [['status' => 'draft', 'at' => now()->toIso8601String()]],
        ]);

        Contribution::create([
            'submission_id' => $submission->id,
            'user_id' => $siswa->id,
            'fund_id' => $fund->id,
            'amount' => 10000,
        ]);

        SubmissionFundTotal::create([
            'submission_id' => $submission->id,
            'fund_id' => $fund->id,
            'digital_amount' => 10000,
            'physical_amount' => 10000,
            'verified_amount' => 10000,
            'cash_breakdown' => ['10000' => 1],
        ]);

        $donationRequest = DonationRequest::create([
            'ticket_code' => 'PB-TIKET-2026-0001',
            'requester_user_id' => $siswa->id,
            'requester_name' => $siswa->name,
            'requester_type' => 'siswa',
            'requester_phone' => '081234567890',
            'title' => 'Bantuan Seragam',
            'reason' => 'Membutuhkan seragam sekolah.',
            'amount_requested' => 250000,
            'amount_approved' => 250000,
            'fund_id' => $fund->id,
            'status' => 'approved',
            'reviewed_by' => $guru->id,
            'reviewed_at' => now(),
            'review_note' => 'Layak dibantu',
            'approved_by' => $kepsek->id,
            'approved_at' => now(),
        ]);

        $expense = Expense::create([
            'fund_id' => $fund->id,
            'donation_request_id' => $donationRequest->id,
            'title' => 'Penyaluran Bantuan Seragam',
            'purpose_type' => 'bantuan_siswa',
            'beneficiary_name' => $siswa->name,
            'expense_date' => '2026-11-28',
            'total_amount' => 250000,
            'status' => 'approved',
            'is_public' => true,
            'created_by' => $guru->id,
            'approved_by' => $kepsek->id,
            'approved_at' => now(),
            'receipt_number' => 'NOTA/PB/2026/001',
        ]);

        ExpenseItem::create([
            'expense_id' => $expense->id,
            'name' => 'Paket Seragam',
            'quantity' => 1,
            'unit_price' => 250000,
            'subtotal' => 250000,
        ]);

        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\TestNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $guru->id,
            'data' => json_encode(['message' => 'Setoran masuk']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Assert relationships resolve cleanly
        $this->assertCount(2, $rayon->users);
        $this->assertCount(1, $rombel->collectionSubmissions);
        $this->assertTrue($sekretaris->rayon->is($rayon));
        $this->assertTrue($sekretaris->rombel->is($rombel));
        $this->assertTrue($fund->creator->is($guru));
        $this->assertTrue($fund->approver->is($kepsek));
        $this->assertCount(1, $submission->contributions);
        $this->assertCount(1, $submission->fundTotals);
        $this->assertTrue($donationRequest->requester->is($siswa));
        $this->assertTrue($donationRequest->reviewer->is($guru));
        $this->assertTrue($donationRequest->approver->is($kepsek));
        $this->assertCount(1, $donationRequest->expenses);
        $this->assertCount(1, $expense->items);
        $this->assertTrue($expense->donationRequest->is($donationRequest));
        $this->assertCount(1, $guru->notifications);

        // ON DELETE RESTRICT on rombels -> collection_submissions
        try {
            $rombel->delete();
            $this->fail('Expected QueryException when deleting Rombel with CollectionSubmissions.');
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }

        // ON DELETE CASCADE on collection_submissions -> contributions & submission_fund_totals
        $submission->delete();
        $this->assertDatabaseCount('contributions', 0);
        $this->assertDatabaseCount('submission_fund_totals', 0);

        // ON DELETE CASCADE on expenses -> expense_items
        $expense->delete();
        $this->assertDatabaseCount('expense_items', 0);

        // ON DELETE SET NULL on rayons -> users.rayon_id
        $rayon->delete();
        $this->assertNull($siswa->fresh()->rayon_id);

        // Soft delete on users
        $siswa->delete();
        $this->assertSoftDeleted('users', ['id' => $siswa->id]);
        $this->assertNotNull(User::withTrashed()->find($siswa->id)->deleted_at);
    }
}
