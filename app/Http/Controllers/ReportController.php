<?php

namespace App\Http\Controllers;

use App\Exports\FinancialReportWorkbookExport;
use App\Models\Fund;
use App\Models\Rayon;
use App\Models\Rombel;
use App\Services\Reports\FinancialReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly FinancialReportService $reportService,
        private readonly FinancialReportWorkbookExport $workbookExport,
    ) {}

    public function index(Request $request): View
    {
        $filters = $this->validateFilters($request);
        $activeType = $filters['type'] === 'semua' ? 'setoran' : $filters['type'];

        $report = match ($activeType) {
            'siswa' => $this->reportService->getStudentContributionsReport($filters),
            'pengeluaran' => $this->reportService->getExpensesReport($filters),
            'saldo' => $this->reportService->getFundBalancesReport($filters['date_from'], $filters['date_to']),
            default => $this->reportService->getSubmissionsReport($filters),
        };

        return view('laporan.index', [
            'activeType' => $activeType,
            'filters' => $filters,
            'report' => $report,
            'rombels' => Rombel::query()->orderByDesc('is_active')->orderByDesc('academic_year')->orderBy('name')->get(),
            'rayons' => Rayon::query()->orderBy('name')->get(),
            'funds' => Fund::query()->orderBy('id')->get(),
        ]);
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
