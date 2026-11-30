<?php

namespace App\Http\Controllers;

use App\Models\Fund;
use App\Services\Funds\CampaignManagementService;
use App\Services\Funds\FundBalanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CampaignManagementController extends Controller
{
    public function __construct(
        private readonly CampaignManagementService $campaignService,
        private readonly FundBalanceService $fundBalanceService,
    ) {}

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'status' => ['nullable', 'in:all,draft,pending_approval,active,rejected,completed,cancelled'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $activeStatus = $validated['status'] ?? 'all';
        $search = $validated['search'] ?? '';

        $campaigns = $this->campaignService->getFilteredCampaigns([
            'status' => $activeStatus,
            'search' => $search,
        ]);

        $fundStats = $this->fundBalanceService->getFundStatsByIds(
            $campaigns->getCollection()->pluck('id')->all(),
        );

        return view('guru-pj.campaign.index', [
            'campaigns' => $campaigns,
            'fundStats' => $fundStats,
            'statusCounts' => $this->campaignService->getStatusCounts(),
            'activeStatus' => $activeStatus,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('guru-pj.campaign.form', [
            'fund' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:5', 'max:150'],
            'description' => ['required', 'string', 'min:20', 'max:5000'],
            'target_amount' => ['required', 'integer', 'min:10000', 'max:1000000000'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'action' => ['nullable', 'in:draft,submit'],
        ], [
            'name.required' => 'Nama campaign wajib diisi.',
            'name.min' => 'Nama campaign minimal 5 karakter.',
            'description.required' => 'Deskripsi campaign wajib diisi.',
            'description.min' => 'Deskripsi campaign minimal 20 karakter.',
            'target_amount.required' => 'Target dana wajib diisi.',
            'target_amount.min' => 'Target dana minimal Rp 10.000.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'end_date.required' => 'Tanggal selesai wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'cover.image' => 'File sampul harus berupa gambar.',
            'cover.max' => 'Ukuran gambar sampul maksimal 3 MB.',
        ]);

        $action = $validated['action'] ?? 'draft';
        $fund = $this->campaignService->createCampaign(
            $request->user(),
            $validated,
            $request->file('cover'),
            $action,
        );

        $message = $fund->status === 'pending_approval'
            ? "Campaign \"{$fund->name}\" berhasil diajukan ke Kepala Sekolah."
            : "Campaign \"{$fund->name}\" berhasil disimpan sebagai draft.";

        return redirect()
            ->route('guru-pj.campaign.show', $fund)
            ->with('success', $message);
    }

    public function show(Fund $fund): View
    {
        $this->ensureCampaign($fund);
        $fund->load(['creator', 'approver']);
        $stats = $this->fundBalanceService->getFundStatsByIds([$fund->id])[$fund->id] ?? [
            'verified_in' => 0,
            'approved_out' => 0,
            'balance' => 0,
        ];

        return view('guru-pj.campaign.show', [
            'fund' => $fund,
            'stats' => $stats,
        ]);
    }

    public function edit(Fund $fund): View
    {
        $this->ensureCampaign($fund);

        if (! in_array($fund->status, ['draft', 'rejected', 'active'], true)) {
            abort(403, 'Campaign pada status ini tidak dapat diedit.');
        }

        return view('guru-pj.campaign.form', [
            'fund' => $fund,
        ]);
    }

    public function update(Request $request, Fund $fund): RedirectResponse
    {
        $this->ensureCampaign($fund);

        if ($fund->status === 'active') {
            $validated = $request->validate([
                'description' => ['required', 'string', 'min:20', 'max:5000'],
                'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            ], [
                'description.required' => 'Deskripsi campaign wajib diisi.',
                'description.min' => 'Deskripsi campaign minimal 20 karakter.',
                'cover.image' => 'File sampul harus berupa gambar.',
                'cover.max' => 'Ukuran gambar sampul maksimal 3 MB.',
            ]);

            $updated = $this->campaignService->updateCampaign(
                $fund,
                $request->user(),
                $validated,
                $request->file('cover'),
                'draft',
            );

            return redirect()
                ->route('guru-pj.campaign.show', $updated)
                ->with('success', "Deskripsi dan sampul campaign \"{$updated->name}\" berhasil diperbarui.");
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:5', 'max:150'],
            'description' => ['required', 'string', 'min:20', 'max:5000'],
            'target_amount' => ['required', 'integer', 'min:10000', 'max:1000000000'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'action' => ['nullable', 'in:draft,submit'],
        ]);

        $action = $validated['action'] ?? 'draft';
        $updated = $this->campaignService->updateCampaign(
            $fund,
            $request->user(),
            $validated,
            $request->file('cover'),
            $action,
        );

        $message = $updated->status === 'pending_approval'
            ? "Campaign \"{$updated->name}\" berhasil diajukan ke Kepala Sekolah."
            : "Perubahan campaign \"{$updated->name}\" berhasil disimpan.";

        return redirect()
            ->route('guru-pj.campaign.show', $updated)
            ->with('success', $message);
    }

    public function submit(Request $request, Fund $fund): RedirectResponse
    {
        $this->ensureCampaign($fund);
        $submitted = $this->campaignService->submitForApproval($fund, $request->user());

        return redirect()
            ->route('guru-pj.campaign.show', $submitted)
            ->with('success', "Campaign \"{$submitted->name}\" berhasil diajukan ke Kepala Sekolah.");
    }

    public function close(Fund $fund): RedirectResponse
    {
        $this->ensureCampaign($fund);
        $closed = $this->campaignService->closeCampaign($fund);

        return redirect()
            ->route('guru-pj.campaign.show', $closed)
            ->with('success', "Campaign \"{$closed->name}\" telah ditutup (Selesai).");
    }

    public function cancel(Fund $fund): RedirectResponse
    {
        $this->ensureCampaign($fund);
        $cancelled = $this->campaignService->cancelCampaign($fund);

        return redirect()
            ->route('guru-pj.campaign.show', $cancelled)
            ->with('success', "Campaign \"{$cancelled->name}\" telah dibatalkan.");
    }

    private function ensureCampaign(Fund $fund): void
    {
        if ($fund->type !== 'campaign') {
            abort(404);
        }
    }
}
