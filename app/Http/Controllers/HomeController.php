<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Fund;
use App\Models\Rombel;
use App\Models\SubmissionFundTotal;
use App\Services\Gamification\GamificationService;
use App\Services\Transparency\PublicTransparencyService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        private readonly PublicTransparencyService $transparencyService,
        private readonly GamificationService $gamificationService,
    ) {}

    public function index(): View
    {
        $totalVerifiedIn = (int) SubmissionFundTotal::query()
            ->whereHas('submission', fn ($query) => $query->where('status', 'verified'))
            ->sum('verified_amount');

        $totalApprovedOut = (int) Expense::query()
            ->where('status', 'approved')
            ->sum('total_amount');

        $activeRombelCount = Rombel::query()
            ->where('is_active', true)
            ->count();

        $publicExpenses = Expense::query()
            ->with('fund')
            ->where('status', 'approved')
            ->where('is_public', true)
            ->latest('expense_date')
            ->take(5)
            ->get();

        $activeCampaigns = Fund::query()
            ->where('type', 'campaign')
            ->where('status', 'active')
            ->latest()
            ->take(2)
            ->get();

        $maskedBeneficiaries = [];
        foreach ($publicExpenses as $expense) {
            $maskedBeneficiaries[$expense->id] = $this->transparencyService->maskBeneficiaryName(
                $expense->beneficiary_name,
                $expense->purpose_type,
            );
        }

        $leaderboards = $this->gamificationService->getLeaderboards();

        return view('home', [
            'totalVerifiedIn' => $totalVerifiedIn,
            'totalApprovedOut' => $totalApprovedOut,
            'activeRombelCount' => $activeRombelCount,
            'publicExpenses' => $publicExpenses,
            'maskedBeneficiaries' => $maskedBeneficiaries,
            'activeCampaigns' => $activeCampaigns,
            'rombelLeaderboard' => array_slice($leaderboards['rombels'], 0, 3),
            'rayonLeaderboard' => array_slice($leaderboards['rayons'], 0, 3),
        ]);
    }
}
