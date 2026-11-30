<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Services\Transparency\PublicTransparencyService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransparencyController extends Controller
{
    public function __construct(
        private readonly PublicTransparencyService $transparencyService,
    ) {}

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'fund_id' => ['nullable', 'integer', 'exists:funds,id'],
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $filters = [
            'fund_id' => $validated['fund_id'] ?? null,
            'month' => $validated['month'] ?? null,
        ];

        $expenses = $this->transparencyService->getPublicExpenses($filters);
        $maskedBeneficiaries = [];
        foreach ($expenses as $expense) {
            $maskedBeneficiaries[$expense->id] = $this->transparencyService->maskBeneficiaryName(
                $expense->beneficiary_name,
                $expense->purpose_type,
            );
        }

        return view('transparansi.index', [
            'fundSummaries' => $this->transparencyService->getFundSummaries(),
            'privateStats' => $this->transparencyService->getPrivateApprovedExpenseStats(),
            'selectableFunds' => $this->transparencyService->getSelectableFunds(),
            'expenses' => $expenses,
            'maskedBeneficiaries' => $maskedBeneficiaries,
            'filters' => $filters,
        ]);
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

        return view('transparansi.show', [
            'expense' => $expense,
            'maskedBeneficiary' => $maskedBeneficiary,
        ]);
    }
}
