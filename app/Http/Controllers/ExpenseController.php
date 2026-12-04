<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Services\Expenses\ExpenseService;
use App\Services\Funds\FundBalanceService;
use App\Services\Pdf\ExpenseReceiptPdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class ExpenseController extends Controller
{
    public function __construct(
        private readonly ExpenseService $expenseService,
        private readonly FundBalanceService $fundBalanceService,
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $validated = $request->validate([
            'fund_id' => ['nullable', 'integer', 'exists:funds,id'],
            'status' => ['nullable', 'in:all,draft,pending_approval,approved,rejected,cancelled'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $activeStatus = $validated['status'] ?? 'all';
        $searchFilter = is_string($request->query('search')) ? trim((string) $request->query('search')) : '';
        $filters = [
            'fund_id' => $validated['fund_id'] ?? null,
            'status' => $activeStatus,
            'date_from' => $validated['date_from'] ?? null,
            'date_to' => $validated['date_to'] ?? null,
            'search' => $searchFilter,
        ];

        if ($request->ajax()) {
            $statusBadges = [
                'draft' => ['label' => 'Draft', 'class' => 'border-[#D6CFC0] bg-[#EFE8D8] text-[#5C584F]'],
                'pending_approval' => ['label' => 'Menunggu Kepsek', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
                'approved' => ['label' => 'Disetujui', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
                'rejected' => ['label' => 'Ditolak', 'class' => 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]'],
                'cancelled' => ['label' => 'Dibatalkan', 'class' => 'border-[#D6CFC0] bg-[#EFE8D8] text-[#5C584F]'],
            ];

            $purposeLabels = [
                'bantuan_siswa' => 'Bantuan Siswa',
                'bantuan_warga' => 'Bantuan Warga',
                'kegiatan' => 'Kegiatan Sekolah',
                'pembangunan_masjid' => 'Pembangunan Masjid',
                'operasional' => 'Operasional',
                'lainnya' => 'Lainnya',
            ];

            $ajaxFilters = $filters;
            $ajaxFilters['search'] = trim((string) $request->query('q', ''));
            $query = $this->expenseService->getFilteredExpensesQuery($ajaxFilters);

            return DataTables::eloquent($query)
                ->setRowId(fn (Expense $item): string => 'guru-pengeluaran-row-'.$item->id)
                ->setRowClass('transition hover:bg-[#FAF5EB]/55')
                ->editColumn('expense_date', fn (Expense $item): string => '<span class="tabular-nums whitespace-nowrap font-semibold text-[#4E565E]">'.e($item->expense_date?->translatedFormat('d M Y') ?? '-').'</span>')
                ->editColumn('title', function (Expense $item): string {
                    return '<p id="guru-pengeluaran-title-'.$item->id.'" class="font-bold text-[#1E252B]">'.e($item->title).'</p>'
                        .'<p id="guru-pengeluaran-beneficiary-'.$item->id.'" class="text-[11px] text-[#7C7A72]">Penerima: '.e($item->beneficiary_name).'</p>';
                })
                ->filterColumn('title', function ($q, $keyword): void {
                    $like = '%'.$keyword.'%';
                    $q->where(function ($sub) use ($like): void {
                        $sub->where('title', 'like', $like)
                            ->orWhere('beneficiary_name', 'like', $like)
                            ->orWhere('receipt_number', 'like', $like);
                    });
                })
                ->addColumn('fund_purpose', function (Expense $item) use ($purposeLabels): string {
                    $fundName = e($item->fund?->name ?? '-');
                    $purpose = e($purposeLabels[$item->purpose_type] ?? $item->purpose_type);

                    return '<p class="font-semibold text-[#1E252B]">'.$fundName.'</p>'
                        .'<p class="text-[11px] text-[#7C7A72]">'.$purpose.'</p>';
                })
                ->filterColumn('fund_purpose', function ($q, $keyword): void {
                    $like = '%'.$keyword.'%';
                    $q->where(function ($sub) use ($like): void {
                        $sub->whereHas('fund', fn ($f) => $f->where('name', 'like', $like))
                            ->orWhere('purpose_type', 'like', $like);
                    });
                })
                ->editColumn('total_amount', fn (Expense $item): string => '<span class="tabular-nums whitespace-nowrap font-extrabold text-[#1E252B]">Rp '.number_format((int) $item->total_amount, 0, ',', '.').'</span>')
                ->editColumn('status', function (Expense $item) use ($statusBadges): string {
                    $badge = $statusBadges[$item->status] ?? $statusBadges['draft'];

                    return '<span id="guru-pengeluaran-status-'.$item->id.'" class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold '.$badge['class'].'">'.e($badge['label']).'</span>';
                })
                ->editColumn('receipt_number', fn (Expense $item): string => '<span class="tabular-nums whitespace-nowrap font-mono text-[11px] font-bold text-[#4E565E]">'.e($item->receipt_number ?? '-').'</span>')
                ->addColumn('action', function (Expense $item): string {
                    return '<a id="guru-pengeluaran-btn-show-'.$item->id.'" href="'.e(route('guru-pj.pengeluaran.show', $item)).'" class="inline-flex items-center rounded-full border border-[#2C343C] bg-white px-3.5 py-1.5 text-[11px] font-extrabold text-[#1E252B] transition hover:bg-[#232F3A] hover:text-white">Detail &rarr;</a>';
                })
                ->rawColumns(['expense_date', 'title', 'fund_purpose', 'total_amount', 'status', 'receipt_number', 'action'])
                ->toJson();
        }

        $statusCounts = $this->expenseService->getStatusCounts();
        $fundBalances = $this->fundBalanceService->getActiveFundBalances();
        $selectableFunds = $this->expenseService->getSelectableFunds();

        return view('guru-pj.pengeluaran.index', compact(
            'statusCounts',
            'fundBalances',
            'selectableFunds',
            'filters',
            'activeStatus',
        ));
    }

    public function create(Request $request): View
    {
        $donationRequestId = $request->integer('donation_request_id') ?: null;
        $linkableRequests = $this->expenseService->getLinkableDonationRequests($donationRequestId);

        if ($donationRequestId !== null && ! $linkableRequests->contains('id', $donationRequestId)) {
            $donationRequestId = null;
        }

        $expense = null;
        $funds = $this->expenseService->getSelectableFunds();
        $fundBalanceMap = $this->buildFundBalanceMap();
        $linkableDonationRequests = $linkableRequests;
        $selectedDonationRequestId = $donationRequestId;

        return view('guru-pj.pengeluaran.create', compact(
            'expense',
            'funds',
            'fundBalanceMap',
            'linkableDonationRequests',
            'selectedDonationRequestId',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateExpensePayload($request, false);

        $expense = $this->expenseService->saveExpense(
            null,
            $request->user(),
            $validated,
            $request->file('proof'),
            $validated['action'],
        );

        $message = $expense->status === 'pending_approval'
            ? "Laporan pengeluaran \"{$expense->title}\" berhasil diajukan ke Kepala Sekolah."
            : "Laporan pengeluaran \"{$expense->title}\" berhasil disimpan sebagai draft.";

        return redirect()
            ->route('guru-pj.pengeluaran.show', $expense)
            ->with('success', $message);
    }

    public function show(Expense $expense): View
    {
        $expense->load(['fund', 'donationRequest', 'creator', 'approver', 'items']);

        $availableBalance = $this->fundBalanceService->getAvailableBalance((int) $expense->fund_id);

        return view('guru-pj.pengeluaran.show', compact('expense', 'availableBalance'));
    }

    public function edit(Expense $expense): View
    {
        if (! in_array($expense->status, ['draft', 'rejected'], true)) {
            abort(403, 'Laporan pengeluaran ini sudah tidak dapat diedit.');
        }

        $expense->load(['items', 'fund', 'donationRequest']);

        $funds = $this->expenseService->getSelectableFunds();
        $fundBalanceMap = $this->buildFundBalanceMap();
        $linkableDonationRequests = $this->expenseService->getLinkableDonationRequests($expense->donation_request_id);
        $selectedDonationRequestId = $expense->donation_request_id;

        return view('guru-pj.pengeluaran.edit', compact(
            'expense',
            'funds',
            'fundBalanceMap',
            'linkableDonationRequests',
            'selectedDonationRequestId',
        ));
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $validated = $this->validateExpensePayload($request, filled($expense->proof_path));

        $updated = $this->expenseService->saveExpense(
            $expense,
            $request->user(),
            $validated,
            $request->file('proof'),
            $validated['action'],
        );

        $message = $updated->status === 'pending_approval'
            ? "Laporan pengeluaran \"{$updated->title}\" berhasil diajukan ke Kepala Sekolah."
            : "Perubahan laporan pengeluaran \"{$updated->title}\" berhasil disimpan.";

        return redirect()
            ->route('guru-pj.pengeluaran.show', $updated)
            ->with('success', $message);
    }

    public function submit(Expense $expense): RedirectResponse
    {
        $submitted = $this->expenseService->submitExisting($expense);

        return redirect()
            ->route('guru-pj.pengeluaran.show', $submitted)
            ->with('success', "Laporan pengeluaran \"{$submitted->title}\" berhasil diajukan ke Kepala Sekolah.");
    }

    public function cancel(Expense $expense): RedirectResponse
    {
        $cancelled = $this->expenseService->cancelExpense($expense);

        return redirect()
            ->route('guru-pj.pengeluaran.show', $cancelled)
            ->with('success', "Laporan pengeluaran \"{$cancelled->title}\" telah dibatalkan.");
    }

    public function downloadReceiptPdf(
        Request $request,
        Expense $expense,
        ExpenseReceiptPdfService $pdfService,
    ): Response {
        if ($expense->status !== 'approved' || empty($expense->receipt_number)) {
            abort(403, 'Nota PDF hanya tersedia untuk laporan pengeluaran yang telah disetujui.');
        }

        $binaryPdf = $pdfService->render($expense);
        $filename = $pdfService->buildFilename($expense);
        $disposition = $request->query('mode') === 'preview' ? 'inline' : 'attachment';

        return response($binaryPdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$filename}\"",
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateExpensePayload(Request $request, bool $hasExistingProof): array
    {
        $action = $request->input('action', 'draft');
        $proofRules = ($action === 'submit' && ! $hasExistingProof)
            ? ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120']
            : ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'];

        return $request->validate([
            'fund_id' => ['required', 'integer', 'exists:funds,id'],
            'donation_request_id' => ['nullable', 'integer', 'exists:donation_requests,id'],
            'title' => ['required', 'string', 'max:255'],
            'purpose_type' => ['required', 'in:bantuan_siswa,bantuan_warga,kegiatan,pembangunan_masjid,operasional,lainnya'],
            'expense_date' => ['required', 'date'],
            'beneficiary_name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_public' => ['nullable', 'boolean'],
            'proof' => $proofRules,
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.unit_price' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'action' => ['required', 'in:draft,submit'],
        ], [
            'fund_id.required' => 'Dana sumber wajib dipilih.',
            'title.required' => 'Judul laporan pengeluaran wajib diisi.',
            'purpose_type.required' => 'Kategori tujuan pengeluaran wajib dipilih.',
            'expense_date.required' => 'Tanggal pengeluaran wajib diisi.',
            'beneficiary_name.required' => 'Nama penerima manfaat wajib diisi.',
            'proof.required' => 'Foto atau dokumen bukti pengeluaran wajib diunggah sebelum diajukan.',
            'proof.mimes' => 'File bukti harus berformat JPG, JPEG, PNG, atau PDF.',
            'proof.max' => 'Ukuran file bukti maksimal 5 MB.',
            'items.required' => 'Minimal harus ada 1 rincian barang.',
            'items.min' => 'Minimal harus ada 1 rincian barang.',
            'items.*.name.required' => 'Nama barang/komponen wajib diisi.',
            'items.*.quantity.min' => 'Jumlah barang minimal 1.',
            'items.*.unit_price.min' => 'Harga satuan minimal Rp 1.',
        ]);
    }

    /**
     * @return array<int, int>
     */
    private function buildFundBalanceMap(): array
    {
        $map = [];
        foreach ($this->expenseService->getSelectableFunds() as $fund) {
            $map[$fund->id] = $this->fundBalanceService->getAvailableBalance($fund->id);
        }

        return $map;
    }
}
