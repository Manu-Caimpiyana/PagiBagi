<?php

namespace App\Http\Controllers;

use App\Models\DonationRequest;
use App\Models\Expense;
use App\Models\Fund;
use App\Services\Donations\DonationRequestApprovalService;
use App\Services\Expenses\ExpenseApprovalService;
use App\Services\Funds\CampaignApprovalService;
use App\Services\Funds\FundBalanceService;
use App\Services\Notifications\NotificationDispatcherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function __construct(
        private readonly DonationRequestApprovalService $approvalService,
        private readonly ExpenseApprovalService $expenseApprovalService,
        private readonly CampaignApprovalService $campaignApprovalService,
        private readonly FundBalanceService $fundBalanceService,
        private readonly NotificationDispatcherService $notificationDispatcher,
    ) {}

    public function index(Request $request): View
    {
        $tab = $request->input('tab', 'bantuan');
        if (! in_array($tab, ['bantuan', 'pengeluaran', 'campaign'], true)) {
            $tab = 'bantuan';
        }

        $allowedStatuses = match ($tab) {
            'pengeluaran' => 'all,pending_approval,approved,rejected',
            'campaign' => 'all,pending_approval,active,rejected,completed',
            default => 'all,pending_kepsek,approved,disbursed,rejected',
        };

        $validated = $request->validate([
            'status' => ['nullable', "in:{$allowedStatuses}"],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $defaultStatus = $tab === 'bantuan' ? 'pending_kepsek' : 'pending_approval';
        $activeStatus = $validated['status'] ?? $defaultStatus;
        $search = $validated['search'] ?? '';

        $fundBalances = $this->fundBalanceService->getActiveFundBalances();
        $totalBalance = (int) $fundBalances->sum('balance');
        $donationStatusCounts = $this->approvalService->getStatusCounts();
        $expenseStatusCounts = $this->expenseApprovalService->getStatusCounts();
        $campaignStatusCounts = $this->campaignApprovalService->getStatusCounts();

        return view('kepala-sekolah.persetujuan.index', [
            'user' => $request->user(),
            'fundBalances' => $fundBalances,
            'totalBalance' => $totalBalance,
            'activeTab' => $tab,
            'activeStatus' => $activeStatus,
            'search' => $search,
            'donationStatusCounts' => $donationStatusCounts,
            'expenseStatusCounts' => $expenseStatusCounts,
            'campaignStatusCounts' => $campaignStatusCounts,
            'expensesPendingCount' => $expenseStatusCounts['pending_approval'],
            'campaignsPendingCount' => $campaignStatusCounts['pending_approval'],
            'donationRequests' => $this->approvalService->getFilteredRequests([
                'status' => $tab === 'bantuan' ? $activeStatus : 'pending_kepsek',
                'search' => $tab === 'bantuan' ? $search : '',
            ]),
            'expenses' => $this->expenseApprovalService->getFilteredExpenses([
                'status' => $tab === 'pengeluaran' ? $activeStatus : 'pending_approval',
                'search' => $tab === 'pengeluaran' ? $search : '',
            ]),
            'campaigns' => $this->campaignApprovalService->getFilteredCampaigns([
                'status' => $tab === 'campaign' ? $activeStatus : 'pending_approval',
                'search' => $tab === 'campaign' ? $search : '',
            ]),
        ]);
    }

    public function showDonationRequest(Request $request, DonationRequest $donationRequest): View
    {
        $this->notificationDispatcher->markEntityNotificationsAsRead(
            $request->user(),
            'donation_request',
            $donationRequest->id,
        );

        $donationRequest->load(['requester', 'reviewer', 'approver', 'fund']);

        return view('kepala-sekolah.persetujuan.bantuan-show', [
            'donationRequest' => $donationRequest,
            'fundBalances' => $this->fundBalanceService->getActiveFundBalances(),
        ]);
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

        $this->approvalService->approve(
            $donationRequest,
            $request->user(),
            (int) $validated['fund_id'],
            (int) $validated['amount_approved'],
        );

        return redirect()
            ->route('kepala-sekolah.persetujuan.bantuan.show', $donationRequest)
            ->with('success', "Pengajuan {$donationRequest->ticket_code} berhasil disetujui dan diteruskan ke Guru PJ.");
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

        return view('kepala-sekolah.persetujuan.pengeluaran-show', [
            'expense' => $expense,
            'availableBalance' => $this->fundBalanceService->getAvailableBalance((int) $expense->fund_id),
        ]);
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

    public function showCampaign(Request $request, Fund $fund): View
    {
        $this->ensureCampaignFund($fund);

        $this->notificationDispatcher->markEntityNotificationsAsRead(
            $request->user(),
            'fund',
            $fund->id,
        );

        $fund->load(['creator', 'approver']);

        return view('kepala-sekolah.persetujuan.campaign-show', [
            'fund' => $fund,
        ]);
    }

    public function approveCampaign(Request $request, Fund $fund): RedirectResponse
    {
        $this->ensureCampaignFund($fund);
        $approved = $this->campaignApprovalService->approve($fund, $request->user());

        return redirect()
            ->route('kepala-sekolah.persetujuan.campaign.show', $approved)
            ->with('success', "Campaign \"{$approved->name}\" berhasil disetujui dan kini aktif menerima infak.");
    }

    public function rejectCampaign(Request $request, Fund $fund): RedirectResponse
    {
        $this->ensureCampaignFund($fund);

        $validated = $request->validate([
            'rejection_note' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'rejection_note.required' => 'Alasan penolakan campaign wajib diisi.',
            'rejection_note.min' => 'Alasan penolakan campaign minimal 5 karakter.',
        ]);

        $rejected = $this->campaignApprovalService->reject(
            $fund,
            $request->user(),
            $validated['rejection_note'],
        );

        return redirect()
            ->route('kepala-sekolah.persetujuan.campaign.show', $rejected)
            ->with('success', "Campaign \"{$rejected->name}\" telah ditolak.");
    }

    private function ensureCampaignFund(Fund $fund): void
    {
        if ($fund->type !== 'campaign') {
            abort(404);
        }
    }
}
