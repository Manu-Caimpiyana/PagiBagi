<?php

namespace App\Http\Controllers;

use App\Models\Fund;
use App\Services\Funds\PublicCampaignService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicCampaignController extends Controller
{
    public function __construct(
        private readonly PublicCampaignService $publicCampaignService,
    ) {}

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'status' => ['nullable', 'in:active,completed'],
        ]);

        $activeStatus = $validated['status'] ?? 'active';
        $campaigns = $this->publicCampaignService->getPublicCampaigns($activeStatus);

        return view('campaign.index', [
            'campaigns' => $campaigns,
            'metrics' => $this->publicCampaignService->getMetricsForCollection($campaigns->getCollection()),
            'statusCounts' => $this->publicCampaignService->getStatusCounts(),
            'activeStatus' => $activeStatus,
        ]);
    }

    public function show(Fund $fund): View
    {
        if ($fund->type !== 'campaign' || ! in_array($fund->status, ['active', 'completed'], true)) {
            abort(404);
        }

        $expenseData = $this->publicCampaignService->getPublicExpenses($fund);
        $maskedNames = [];
        foreach ($expenseData['expenses'] as $expense) {
            $maskedNames[$expense->id] = $this->publicCampaignService->maskBeneficiaryName(
                $expense->beneficiary_name,
                $expense->purpose_type,
            );
        }

        return view('campaign.show', [
            'fund' => $fund,
            'metrics' => $this->publicCampaignService->getCampaignMetrics($fund),
            'publicExpenses' => $expenseData['expenses'],
            'privateExpenseCount' => $expenseData['private_count'],
            'maskedBeneficiaries' => $maskedNames,
        ]);
    }
}
