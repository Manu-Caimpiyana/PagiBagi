<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Services\Transparency\PublicTransparencyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class TransparencyController extends Controller
{
    public function __construct(
        private readonly PublicTransparencyService $transparencyService,
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $validated = $request->validate([
            'fund_id' => ['nullable', 'integer', 'exists:funds,id'],
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $filters = [
            'fund_id' => $validated['fund_id'] ?? null,
            'month' => $validated['month'] ?? null,
        ];

        if ($request->ajax()) {
            $query = $this->transparencyService->getPublicExpensesQuery($filters);

            return DataTables::eloquent($query)
                ->setRowId(fn (Expense $expense): string => 'transparansi-expense-row-'.$expense->id)
                ->setRowClass('transition hover:bg-[#FAF5EB]/55')
                ->editColumn('expense_date', fn (Expense $expense): string => '<span class="tabular-nums whitespace-nowrap font-semibold text-[#4E565E]">'.e($expense->expense_date?->translatedFormat('d M Y') ?? '-').'</span>')
                ->editColumn('title', function (Expense $expense): string {
                    $masked = $this->transparencyService->maskBeneficiaryName(
                        $expense->beneficiary_name,
                        $expense->purpose_type,
                    );

                    return '<p id="transparansi-expense-title-'.$expense->id.'" class="font-bold text-[#1E252B]">'.e($expense->title).'</p>'
                        .'<p id="transparansi-expense-beneficiary-'.$expense->id.'" class="text-[11px] text-[#7C7A72]">Penerima: '.e($masked).'</p>';
                })
                ->addColumn('fund_name', fn (Expense $expense): string => '<span class="font-semibold text-[#4E565E]">'.e($expense->fund?->name ?? '-').'</span>')
                ->filterColumn('fund_name', fn ($q, $keyword) => $q->whereHas('fund', fn ($f) => $f->where('name', 'like', '%'.$keyword.'%')))
                ->editColumn('receipt_number', fn (Expense $expense): string => '<span class="tabular-nums whitespace-nowrap font-mono text-[11px] font-bold text-[#4E6330]">'.e($expense->receipt_number ?? '-').'</span>')
                ->editColumn('total_amount', fn (Expense $expense): string => '<span class="tabular-nums whitespace-nowrap font-extrabold text-[#1E252B]">Rp '.number_format((int) $expense->total_amount, 0, ',', '.').'</span>')
                ->addColumn('action', function (Expense $expense): string {
                    return '<a id="transparansi-expense-detail-'.$expense->id.'" href="'.e(route('transparansi.show', $expense)).'" class="inline-flex items-center rounded-full border border-[#2C343C] bg-white px-3.5 py-1.5 text-[11px] font-extrabold text-[#1E252B] transition hover:bg-[#232F3A] hover:text-white">Detail &rarr;</a>';
                })
                ->rawColumns(['expense_date', 'title', 'fund_name', 'receipt_number', 'total_amount', 'action'])
                ->toJson();
        }

        $fundSummaries = $this->transparencyService->getFundSummaries();
        $privateStats = $this->transparencyService->getPrivateApprovedExpenseStats();
        $selectableFunds = $this->transparencyService->getSelectableFunds();

        return view('transparansi.index', compact(
            'fundSummaries',
            'privateStats',
            'selectableFunds',
            'filters',
        ));
    }

    public function show(Expense $expense): View
    {
        if ($expense->status !== 'approved' || ! $expense->is_public) {
            abort(404);
        }

        $expense->load(['fund', 'items']);
        $maskedBeneficiary = $this->transparencyService->maskBeneficiaryName(
            $expense->beneficiary_name,
            $expense->purpose_type,
        );

        return view('transparansi.show', compact('expense', 'maskedBeneficiary'));
    }
}
