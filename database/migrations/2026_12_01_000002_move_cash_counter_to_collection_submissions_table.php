<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('collection_submissions', function (Blueprint $table) {
            $table->bigInteger('physical_amount')->default(0)->after('physical_form_handed_over');
            $table->json('cash_breakdown')->nullable()->after('physical_amount');
        });

        // Migrasikan data hitungan fisik lama (per dana) menjadi 1 total gabungan per setoran rombel
        if (
            Schema::hasColumn('submission_fund_totals', 'physical_amount')
            && Schema::hasColumn('submission_fund_totals', 'cash_breakdown')
        ) {
            $denominations = ['100000', '50000', '20000', '10000', '5000', '2000', '1000', '500'];

            $rowsBySubmission = DB::table('submission_fund_totals')
                ->select(['submission_id', 'physical_amount', 'cash_breakdown'])
                ->get()
                ->groupBy('submission_id');

            foreach ($rowsBySubmission as $submissionId => $rows) {
                $totalPhysical = 0;
                $mergedBreakdown = array_fill_keys($denominations, 0);
                $hasBreakdown = false;

                foreach ($rows as $row) {
                    $totalPhysical += (int) ($row->physical_amount ?? 0);

                    $decoded = is_string($row->cash_breakdown)
                        ? json_decode($row->cash_breakdown, true)
                        : (is_array($row->cash_breakdown) ? $row->cash_breakdown : null);

                    if (is_array($decoded) && $decoded !== []) {
                        $hasBreakdown = true;
                        foreach ($denominations as $denom) {
                            $mergedBreakdown[$denom] += max(0, (int) ($decoded[$denom] ?? 0));
                        }
                    }
                }

                DB::table('collection_submissions')
                    ->where('id', $submissionId)
                    ->update([
                        'physical_amount' => $totalPhysical,
                        'cash_breakdown' => $hasBreakdown ? json_encode($mergedBreakdown) : null,
                    ]);
            }

            Schema::table('submission_fund_totals', function (Blueprint $table) {
                $table->dropColumn(['physical_amount', 'cash_breakdown']);
            });
        }
    }

    public function down(): void
    {
        Schema::table('submission_fund_totals', function (Blueprint $table) {
            $table->bigInteger('physical_amount')->default(0)->after('digital_amount');
            $table->json('cash_breakdown')->nullable()->after('verified_amount');
        });

        Schema::table('collection_submissions', function (Blueprint $table) {
            $table->dropColumn(['physical_amount', 'cash_breakdown']);
        });
    }
};
