<?php

namespace App\Http\Controllers;

use App\Models\DonationRequest;
use App\Models\Expense;
use App\Services\Donations\DonationRequestApprovalService;
use App\Services\Expenses\ExpenseApprovalService;
use App\Services\Funds\FundBalanceService;
use App\Services\Notifications\NotificationDispatcherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class ApprovalController extends Controller
{
    public function __construct(
        private readonly DonationRequestApprovalService $approvalService,
        private readonly ExpenseApprovalService $expenseApprovalService,
        private readonly FundBalanceService $fundBalanceService,
        private readonly NotificationDispatcherService $notificationDispatcher,
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $tab = $request->input('tab', 'bantuan');
        if (! in_array($tab, ['bantuan', 'pengeluaran'], true)) {
            $tab = 'bantuan';
        }

        $allowedStatuses = match ($tab) {
            'pengeluaran' => 'all,pending_approval,approved,rejected',
            default => 'all,pending_kepsek,approved,disbursed,rejected',
        };

        $validated = $request->validate([
            'status' => ['nullable', "in:{$allowedStatuses}"],
        ]);

        $defaultStatus = $tab === 'bantuan' ? 'pending_kepsek' : 'pending_approval';
        $activeStatus = $validated['status'] ?? $defaultStatus;
        $searchFilter = is_string($request->query('search')) ? trim((string) $request->query('search')) : '';

        if ($request->ajax()) {
            $customSearch = trim((string) $request->query('q', ''));
            if ($tab === 'pengeluaran') {
                return $this->expensesDataTable($activeStatus, $customSearch);
            }

            return $this->donationRequestsDataTable($activeStatus, $customSearch);
        }

        $fundBalances = $this->fundBalanceService->getActiveFundBalances();
        $totalBalance = (int) $fundBalances->sum('balance');
        $donationStatusCounts = $this->approvalService->getStatusCounts();
        $expenseStatusCounts = $this->expenseApprovalService->getStatusCounts();

        $user = $request->user();
        $activeTab = $tab;
        $search = $searchFilter;
        $expensesPendingCount = $expenseStatusCounts['pending_approval'];

        return view('kepala-sekolah.persetujuan.index', compact(
            'user',
            'fundBalances',
            'totalBalance',
            'activeTab',
            'activeStatus',
            'search',
            'donationStatusCounts',
            'expenseStatusCounts',
            'expensesPendingCount',
        ));
    }

    private function donationRequestsDataTable(string $status, string $customSearch): JsonResponse
    {
        $statusBadges = [
            'pending_kepsek' => ['label' => 'Menunggu Kepsek', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
            'approved' => ['label' => 'Disetujui', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
            'disbursed' => ['label' => 'Dicairkan', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
            'rejected' => ['label' => 'Ditolak', 'class' => 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]'],
        ];

        $typeLabels = [
            'siswa' => 'Siswa',
            'warga_sekolah' => 'Warga Sekolah',
            'warga_sekitar' => 'Warga Sekitar',
        ];

        $query = $this->approvalService->getFilteredRequestsQuery([
            'status' => $status,
            'search' => $customSearch,
        ]);

        return DataTables::eloquent($query)
            ->setRowId(fn (DonationRequest $item): string => 'kepsek-persetujuan-bantuan-row-'.$item->id)
            ->setRowClass('transition hover:bg-[#FAF5EB]/55')
            ->editColumn('ticket_code', fn (DonationRequest $item): string => '<span class="tabular-nums whitespace-nowrap font-mono font-bold text-[#1E252B]">'.e($item->ticket_code).'</span>')
            ->editColumn('requester_name', function (DonationRequest $item) use ($typeLabels): string {
                return '<p id="kepsek-persetujuan-bantuan-requester-name-'.$item->id.'" class="font-bold text-[#1E252B]">'.e($item->requester_name).'</p>'
                    .'<p id="kepsek-persetujuan-bantuan-requester-type-'.$item->id.'" class="text-[11px] text-[#7C7A72]">'.e($typeLabels[$item->requester_type] ?? $item->requester_type).'</p>';
            })
            ->editColumn('title', function (DonationRequest $item): string {
                $approvedHtml = '';
                if ($item->amount_approved) {
                    $fundPart = $item->fund ? ' &middot; '.e($item->fund->name) : '';
                    $approvedHtml = '<p id="kepsek-persetujuan-bantuan-approved-'.$item->id.'" class="tabular-nums text-[11px] font-semibold text-[#4E6330]">Disetujui: Rp '.number_format((int) $item->amount_approved, 0, ',', '.').$fundPart.'</p>';
                }

                return '<p id="kepsek-persetujuan-bantuan-title-'.$item->id.'" class="font-semibold text-[#1E252B]">'.e($item->title).'</p>'.$approvedHtml;
            })
            ->editColumn('amount_requested', fn (DonationRequest $item): string => '<span class="tabular-nums whitespace-nowrap font-bold text-[#1E252B]">Rp '.number_format((int) $item->amount_requested, 0, ',', '.').'</span>')
            ->editColumn('reviewed_at', function (DonationRequest $item): string {
                return '<p class="font-semibold text-[#1E252B]">'.e($item->reviewer?->name ?? '-').'</p>'
                    .'<p class="tabular-nums text-[11px] text-[#7C7A72]">'.e($item->reviewed_at?->translatedFormat('d M Y, H:i') ?? '-').'</p>';
            })
            ->editColumn('status', function (DonationRequest $item) use ($statusBadges): string {
                $badge = $statusBadges[$item->status] ?? $statusBadges['pending_kepsek'];

                return '<span id="kepsek-persetujuan-bantuan-status-'.$item->id.'" class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold '.$badge['class'].'">'.e($badge['label']).'</span>';
            })
            ->addColumn('action', function (DonationRequest $item): string {
                return '<a id="kepsek-persetujuan-bantuan-btn-show-'.$item->id.'" href="'.e(route('kepala-sekolah.persetujuan.bantuan.show', $item)).'" class="inline-flex items-center rounded-full border border-[#2C343C] bg-white px-3.5 py-1.5 text-[11px] font-extrabold text-[#1E252B] transition hover:bg-[#232F3A] hover:text-white">Tinjau &rarr;</a>';
            })
            ->rawColumns(['ticket_code', 'requester_name', 'title', 'amount_requested', 'reviewed_at', 'status', 'action'])
            ->toJson();
    }

    private function expensesDataTable(string $status, string $customSearch): JsonResponse
    {
        $statusBadges = [
            'pending_approval' => ['label' => 'Menunggu Kepsek', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
            'approved' => ['label' => 'Disetujui', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
            'rejected' => ['label' => 'Ditolak', 'class' => 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]'],
        ];

        $query = $this->expenseApprovalService->getFilteredExpensesQuery([
            'status' => $status,
            'search' => $customSearch,
        ]);

        return DataTables::eloquent($query)
            ->setRowId(fn (Expense $item): string => 'kepsek-persetujuan-pengeluaran-row-'.$item->id)
            ->setRowClass('transition hover:bg-[#FAF5EB]/55')
            ->editColumn('title', fn (Expense $item): string => '<span class="font-bold text-[#1E252B]">'.e($item->title).'</span>')
            ->addColumn('fund_name', fn (Expense $item): string => '<span class="font-semibold text-[#4E565E]">'.e($item->fund?->name ?? '-').'</span>')
            ->filterColumn('fund_name', fn ($q, $keyword) => $q->whereHas('fund', fn ($f) => $f->where('name', 'like', '%'.$keyword.'%')))
            ->editColumn('beneficiary_name', fn (Expense $item): string => '<span class="text-[#4E565E]">'.e($item->beneficiary_name).'</span>')
            ->editColumn('expense_date', fn (Expense $item): string => '<span class="tabular-nums whitespace-nowrap text-[#4E565E]">'.e($item->expense_date?->translatedFormat('d M Y') ?? '-').'</span>')
            ->editColumn('total_amount', fn (Expense $item): string => '<span class="tabular-nums whitespace-nowrap font-extrabold text-[#1E252B]">Rp '.number_format((int) $item->total_amount, 0, ',', '.').'</span>')
            ->editColumn('status', function (Expense $item) use ($statusBadges): string {
                $badge = $statusBadges[$item->status] ?? $statusBadges['pending_approval'];

                return '<span id="kepsek-persetujuan-pengeluaran-status-'.$item->id.'" class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold '.$badge['class'].'">'.e($badge['label']).'</span>';
            })
            ->editColumn('receipt_number', fn (Expense $item): string => '<span class="tabular-nums whitespace-nowrap font-mono text-[11px] font-bold text-[#4E565E]">'.e($item->receipt_number ?? '-').'</span>')
            ->addColumn('action', function (Expense $item): string {
                return '<a id="kepsek-persetujuan-pengeluaran-btn-show-'.$item->id.'" href="'.e(route('kepala-sekolah.persetujuan.pengeluaran.show', $item)).'" class="inline-flex items-center rounded-full border border-[#2C343C] bg-white px-3.5 py-1.5 text-[11px] font-extrabold text-[#1E252B] transition hover:bg-[#232F3A] hover:text-white">Tinjau &rarr;</a>';
            })
            ->rawColumns(['title', 'fund_name', 'beneficiary_name', 'expense_date', 'total_amount', 'status', 'receipt_number', 'action'])
            ->toJson();
    }

    public function showDonationRequest(Request $request, DonationRequest $donationRequest): View
    {
        $this->notificationDispatcher->markEntityNotificationsAsRead(
            $request->user(),
            'donation_request',
            $donationRequest->id,
        );

        $donationRequest->load(['requester', 'reviewer', 'approver', 'fund', 'expenses']);

        $approvedExpense = $donationRequest->expenses->firstWhere('status', 'approved');
        $fundBalances = $this->fundBalanceService->getActiveFundBalances();

        return view('kepala-sekolah.persetujuan.bantuan-show', compact(
            'donationRequest',
            'approvedExpense',
            'fundBalances',
        ));
    }

    public function approveDonationRequest(Request $request, DonationRequest $donationRequest): RedirectResponse
    {
        $maxAmount = max(1, (int) $donationRequest->amount_requested);

        $validated = $request->validate([
            'fund_id' => ['required', 'integer', 'exists:funds,id'],
            'amount_approved' => ['required', 'integer', 'min:1', "max:{$maxAmount}"],
        ], [
            'fund_id.required' => 'Dana sumber wajib dipilih.',
            'fund_id.exists' => 'Dana sumber yang dipilih tidak valid.',
            'amount_approved.required' => 'Nominal yang disetujui wajib diisi.',
            'amount_approved.integer' => 'Nominal yang disetujui harus berupa angka bulat.',
            'amount_approved.min' => 'Nominal yang disetujui minimal Rp 1.',
            'amount_approved.max' => 'Nominal yang disetujui tidak boleh melebihi nominal yang diminta.',
        ]);

        $approved = $this->approvalService->approve(
            $donationRequest,
            $request->user(),
            (int) $validated['fund_id'],
            (int) $validated['amount_approved'],
        );

        $receiptNumber = $approved->expenses->firstWhere('status', 'approved')?->receipt_number;
        $successMessage = $receiptNumber
            ? "Pengajuan {$approved->ticket_code} disetujui, pengeluaran tercatat otomatis, dan nota {$receiptNumber} telah terbit."
            : "Pengajuan {$approved->ticket_code} berhasil disetujui.";

        return redirect()
            ->route('kepala-sekolah.persetujuan.bantuan.show', $approved)
            ->with('success', $successMessage);
    }

    public function rejectDonationRequest(Request $request, DonationRequest $donationRequest): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_note' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'rejection_note.required' => 'Alasan penolakan pengajuan wajib diisi.',
            'rejection_note.min' => 'Alasan penolakan pengajuan minimal 5 karakter.',
        ]);

        $this->approvalService->reject(
            $donationRequest,
            $request->user(),
            $validated['rejection_note'],
        );

        return redirect()
            ->route('kepala-sekolah.persetujuan.bantuan.show', $donationRequest)
            ->with('success', "Pengajuan {$donationRequest->ticket_code} telah ditolak.");
    }

    public function showExpense(Request $request, Expense $expense): View
    {
        $this->notificationDispatcher->markEntityNotificationsAsRead(
            $request->user(),
            'expense',
            $expense->id,
        );

        $expense->load(['fund', 'items', 'creator', 'approver', 'donationRequest']);

        $availableBalance = $this->fundBalanceService->getAvailableBalance((int) $expense->fund_id);

        return view('kepala-sekolah.persetujuan.pengeluaran-show', compact(
            'expense',
            'availableBalance',
        ));
    }

    public function approveExpense(Request $request, Expense $expense): RedirectResponse
    {
        $approved = $this->expenseApprovalService->approve($expense, $request->user());

        return redirect()
            ->route('kepala-sekolah.persetujuan.pengeluaran.show', $approved)
            ->with('success', "Laporan pengeluaran \"{$approved->title}\" disetujui dengan nomor nota {$approved->receipt_number}.");
    }

    public function rejectExpense(Request $request, Expense $expense): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_note' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'rejection_note.required' => 'Alasan penolakan laporan pengeluaran wajib diisi.',
            'rejection_note.min' => 'Alasan penolakan laporan pengeluaran minimal 5 karakter.',
        ]);

        $rejected = $this->expenseApprovalService->reject(
            $expense,
            $request->user(),
            $validated['rejection_note'],
        );

        return redirect()
            ->route('kepala-sekolah.persetujuan.pengeluaran.show', $rejected)
            ->with('success', "Laporan pengeluaran \"{$rejected->title}\" telah ditolak.");
    }
}
