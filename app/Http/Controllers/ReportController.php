<?php

namespace App\Http\Controllers;

use App\Exports\FinancialReportWorkbookExport;
use App\Models\Fund;
use App\Models\Rayon;
use App\Models\Rombel;
use App\Services\Reports\FinancialReportService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Yajra\DataTables\Facades\DataTables;

class ReportController extends Controller
{
    public function __construct(
        private readonly FinancialReportService $reportService,
        private readonly FinancialReportWorkbookExport $workbookExport,
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $filters = $this->validateFilters($request);
        $activeType = $filters['type'] === 'semua' ? 'setoran' : $filters['type'];

        $report = match ($activeType) {
            'siswa' => $this->reportService->getStudentContributionsReport($filters),
            'pengeluaran' => $this->reportService->getExpensesReport($filters),
            'saldo' => $this->reportService->getFundBalancesReport($filters['date_from'], $filters['date_to']),
            default => $this->reportService->getSubmissionsReport($filters),
        };

        if ($request->ajax()) {
            return $this->reportDataTable($activeType, $report);
        }

        $rombels = Rombel::query()->orderByDesc('is_active')->orderByDesc('academic_year')->orderBy('name')->get();
        $rayons = Rayon::query()->orderBy('name')->get();
        $funds = Fund::query()->orderBy('id')->get();

        return view('laporan.index', compact(
            'activeType',
            'filters',
            'report',
            'rombels',
            'rayons',
            'funds',
        ));
    }

    /**
     * @param  array{rows: Collection<int, array<string, mixed>>, totals: array<string, int>}  $report
     */
    private function reportDataTable(string $activeType, array $report): JsonResponse
    {
        if ($activeType === 'siswa') {
            return DataTables::collection($report['rows'])
                ->addIndexColumn()
                ->setRowClass('hover:bg-[#FAF5EB]/45')
                ->editColumn('nis', fn (array $row): string => '<span class="tabular-nums whitespace-nowrap font-mono font-bold text-[#1E252B]">'.e($row['nis']).'</span>')
                ->editColumn('name', fn (array $row): string => '<span class="font-bold text-[#1E252B]">'.e($row['name']).'</span>')
                ->addColumn('rombel_rayon', fn (array $row): string => '<span class="text-[#4E565E]">'.e($row['rombel_name']).' &middot; '.e($row['rayon_name']).'</span>')
                ->editColumn('account_status', function (array $row): string {
                    $badgeClass = $row['is_archived']
                        ? 'border-[#D6CFC0] bg-[#EFE8D8] text-[#5C584F]'
                        : 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]';

                    return '<span class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-bold '.$badgeClass.'">'.e($row['account_status']).'</span>';
                })
                ->addColumn('submission_count_display', fn (array $row): string => '<span class="tabular-nums text-[#4E565E]">'.(int) $row['submission_count'].'x</span>')
                ->addColumn('total_amount_display', function (array $row): string {
                    $color = $row['total_amount'] > 0 ? 'text-[#1E252B]' : 'text-[#7C7A72]';

                    return '<span class="tabular-nums font-extrabold '.$color.'">Rp '.number_format((int) $row['total_amount'], 0, ',', '.').'</span>';
                })
                ->rawColumns(['nis', 'name', 'rombel_rayon', 'account_status', 'submission_count_display', 'total_amount_display'])
                ->toJson();
        }

        if ($activeType === 'pengeluaran') {
            return DataTables::collection($report['rows'])
                ->addIndexColumn()
                ->setRowClass('hover:bg-[#FAF5EB]/45')
                ->addColumn('expense_date_display', fn (array $row): string => '<span class="tabular-nums whitespace-nowrap font-semibold text-[#1E252B]">'.e($row['expense_date_formatted']).'</span>')
                ->editColumn('receipt_number', fn (array $row): string => '<span class="tabular-nums whitespace-nowrap font-mono font-bold text-[#1E252B]">'.e($row['receipt_number']).'</span>')
                ->addColumn('title_purpose', function (array $row): string {
                    return '<span class="font-bold text-[#1E252B]">'.e($row['title']).'</span>'
                        .'<span class="block text-[11px] text-[#7C7A72]">'.e($row['purpose_label']).'</span>';
                })
                ->editColumn('fund_name', fn (array $row): string => '<span class="font-semibold text-[#4E565E]">'.e($row['fund_name']).'</span>')
                ->editColumn('beneficiary_name', fn (array $row): string => '<span class="text-[#4E565E]">'.e($row['beneficiary_name']).'</span>')
                ->addColumn('total_amount_display', fn (array $row): string => '<span class="tabular-nums font-extrabold text-[#1E252B]">Rp '.number_format((int) $row['total_amount'], 0, ',', '.').'</span>')
                ->rawColumns(['expense_date_display', 'receipt_number', 'title_purpose', 'fund_name', 'beneficiary_name', 'total_amount_display'])
                ->toJson();
        }

        if ($activeType === 'saldo') {
            return DataTables::collection($report['rows'])
                ->addIndexColumn()
                ->setRowClass('hover:bg-[#FAF5EB]/45')
                ->editColumn('fund_code', fn (array $row): string => '<span class="tabular-nums whitespace-nowrap font-mono font-bold text-[#7C7A72]">'.e($row['fund_code']).'</span>')
                ->editColumn('fund_name', fn (array $row): string => '<span class="font-bold text-[#1E252B]">'.e($row['fund_name']).'</span>')
                ->addColumn('opening_balance_display', fn (array $row): string => '<span class="tabular-nums text-[#4E565E]">Rp '.number_format((int) $row['opening_balance'], 0, ',', '.').'</span>')
                ->addColumn('period_in_display', fn (array $row): string => '<span class="tabular-nums font-semibold text-[#4E6330]">+Rp '.number_format((int) $row['period_in'], 0, ',', '.').'</span>')
                ->addColumn('period_out_display', fn (array $row): string => '<span class="tabular-nums font-semibold text-[#A84628]">-Rp '.number_format((int) $row['period_out'], 0, ',', '.').'</span>')
                ->addColumn('closing_balance_display', fn (array $row): string => '<span class="tabular-nums font-extrabold text-[#1E252B]">Rp '.number_format((int) $row['closing_balance'], 0, ',', '.').'</span>')
                ->rawColumns(['fund_code', 'fund_name', 'opening_balance_display', 'period_in_display', 'period_out_display', 'closing_balance_display'])
                ->toJson();
        }

        return DataTables::collection($report['rows'])
            ->addIndexColumn()
            ->setRowClass('hover:bg-[#FAF5EB]/45')
            ->addColumn('collection_date_display', fn (array $row): string => '<span class="tabular-nums whitespace-nowrap font-semibold text-[#1E252B]">'.e($row['collection_date_formatted']).'</span>')
            ->addColumn('rombel_display', function (array $row): string {
                return '<span class="font-bold text-[#1E252B]">'.e($row['rombel_name']).'</span>'
                    .'<span class="block text-[11px] text-[#7C7A72]">TA '.e($row['academic_year']).'</span>';
            })
            ->editColumn('verifier_name', fn (array $row): string => '<span class="text-[#4E565E]">'.e($row['verifier_name']).'</span>')
            ->editColumn('breakdown_summary', fn (array $row): string => '<span class="text-[#4E565E]">'.e($row['breakdown_summary']).'</span>')
            ->addColumn('digital_total_display', fn (array $row): string => '<span class="tabular-nums text-[#7C7A72]">Rp '.number_format((int) $row['digital_total'], 0, ',', '.').'</span>')
            ->addColumn('verified_total_display', fn (array $row): string => '<span class="tabular-nums font-extrabold text-[#1E252B]">Rp '.number_format((int) $row['verified_total'], 0, ',', '.').'</span>')
            ->rawColumns(['collection_date_display', 'rombel_display', 'verifier_name', 'breakdown_summary', 'digital_total_display', 'verified_total_display'])
            ->toJson();
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validateFilters($request);

        return $this->workbookExport->download(
            $filters['type'],
            $filters,
            $this->reportService,
        );
    }

    /**
     * @return array{type: string, date_from: string, date_to: string, rombel_id: ?int, rayon_id: ?int, fund_id: ?int, purpose_type: ?string}
     */
    private function validateFilters(Request $request): array
    {
        $validated = $request->validate([
            'type' => ['nullable', 'in:setoran,siswa,pengeluaran,saldo,semua'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'rombel_id' => ['nullable', 'integer', 'exists:rombels,id'],
            'rayon_id' => ['nullable', 'integer', 'exists:rayons,id'],
            'fund_id' => ['nullable', 'integer', 'exists:funds,id'],
            'purpose_type' => ['nullable', 'in:bantuan_siswa,bantuan_warga,kegiatan,pembangunan_masjid,operasional,lainnya'],
        ]);

        return [
            'type' => $validated['type'] ?? 'setoran',
            'date_from' => $validated['date_from'] ?? Carbon::today()->startOfMonth()->toDateString(),
            'date_to' => $validated['date_to'] ?? Carbon::today()->toDateString(),
            'rombel_id' => isset($validated['rombel_id']) ? (int) $validated['rombel_id'] : null,
            'rayon_id' => isset($validated['rayon_id']) ? (int) $validated['rayon_id'] : null,
            'fund_id' => isset($validated['fund_id']) ? (int) $validated['fund_id'] : null,
            'purpose_type' => $validated['purpose_type'] ?? null,
        ];
    }
}
