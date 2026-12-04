<?php

namespace App\Http\Controllers;

use App\Models\DonationRequest;
use App\Services\Donations\DonationRequestReviewService;
use App\Services\Notifications\NotificationDispatcherService;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Yajra\DataTables\Facades\DataTables;

class DonationRequestReviewController extends Controller
{
    public function __construct(
        private readonly DonationRequestReviewService $reviewService,
        private readonly NotificationDispatcherService $notificationDispatcher,
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', 'in:all,pending_guru,pending_kepsek,approved,disbursed,rejected,cancelled'],
            'search' => ['nullable'],
        ]);

        $activeStatus = $validated['status'] ?? 'pending_guru';
        $searchFilter = is_string($request->query('search')) ? trim((string) $request->query('search')) : '';

        if ($request->ajax()) {
            $statusBadges = [
                'pending_guru' => ['label' => 'Menunggu Guru PJ', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
                'pending_kepsek' => ['label' => 'Menunggu Kepsek', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
                'approved' => ['label' => 'Disetujui', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
                'disbursed' => ['label' => 'Dicairkan', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
                'rejected' => ['label' => 'Ditolak', 'class' => 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]'],
                'cancelled' => ['label' => 'Dibatalkan', 'class' => 'border-[#D6CFC0] bg-[#EFE8D8] text-[#5C584F]'],
            ];

            $typeLabels = [
                'siswa' => 'Siswa',
                'warga_sekolah' => 'Warga Sekolah',
                'warga_sekitar' => 'Warga Sekitar',
            ];

            $customSearch = trim((string) $request->query('q', ''));
            $query = $this->reviewService->getFilteredRequestsQuery([
                'status' => $activeStatus,
                'search' => $customSearch,
            ]);

            return DataTables::eloquent($query)
                ->setRowId(fn (DonationRequest $item): string => 'guru-bantuan-row-'.$item->id)
                ->setRowClass('hover:bg-[#FAF5EB]/45')
                ->editColumn('ticket_code', fn (DonationRequest $item): string => '<span class="tabular-nums whitespace-nowrap font-mono font-bold text-[#1E252B]">'.e($item->ticket_code).'</span>')
                ->editColumn('requester_name', function (DonationRequest $item) use ($typeLabels): string {
                    $type = e($typeLabels[$item->requester_type] ?? $item->requester_type);

                    return '<span id="guru-bantuan-requester-name-'.$item->id.'" class="font-bold text-[#1E252B]">'.e($item->requester_name).'</span>'
                        .'<span id="guru-bantuan-requester-type-'.$item->id.'" class="block text-[11px] text-[#7C7A72]">'.$type.'</span>';
                })
                ->editColumn('title', fn (DonationRequest $item): string => '<span class="font-semibold text-[#1E252B]">'.e($item->title).'</span>')
                ->editColumn('amount_requested', fn (DonationRequest $item): string => '<span class="tabular-nums font-extrabold text-[#1E252B]">Rp '.number_format((int) $item->amount_requested, 0, ',', '.').'</span>')
                ->editColumn('created_at', fn (DonationRequest $item): string => '<span class="tabular-nums whitespace-nowrap text-[#4E565E]">'.e($item->created_at?->translatedFormat('d M Y') ?? '-').'</span>')
                ->editColumn('status', function (DonationRequest $item) use ($statusBadges): string {
                    $badge = $statusBadges[$item->status] ?? $statusBadges['pending_guru'];

                    return '<span id="guru-bantuan-status-'.$item->id.'" class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold '.$badge['class'].'">'.e($badge['label']).'</span>';
                })
                ->addColumn('action', function (DonationRequest $item): string {
                    return '<a id="guru-bantuan-btn-show-'.$item->id.'" href="'.e(route('guru-pj.pengajuan-bantuan.show', $item)).'" class="inline-flex items-center gap-1 rounded-full bg-[#E87B5A] px-3.5 py-1.5 text-[11px] font-bold text-white transition hover:bg-[#D66A4A]"><span>Periksa</span><span aria-hidden="true">&rarr;</span></a>';
                })
                ->rawColumns(['ticket_code', 'requester_name', 'title', 'amount_requested', 'created_at', 'status', 'action'])
                ->toJson();
        }

        $search = $searchFilter;
        $statusCounts = $this->reviewService->getStatusCounts();

        return view('guru-pj.pengajuan-bantuan.index', compact(
            'activeStatus',
            'search',
            'statusCounts',
        ));
    }

    public function show(Request $request, DonationRequest $donationRequest): View
    {
        $this->notificationDispatcher->markEntityNotificationsAsRead(
            $request->user(),
            'donation_request',
            $donationRequest->id,
        );

        $donationRequest->load(['requester', 'reviewer', 'approver', 'fund', 'expenses']);

        $approvedExpense = $donationRequest->expenses->firstWhere('status', 'approved');

        return view('guru-pj.pengajuan-bantuan.show', compact(
            'donationRequest',
            'approvedExpense',
        ));
    }

    public function forward(Request $request, DonationRequest $donationRequest): RedirectResponse
    {
        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->reviewService->forwardToKepalaSekolah(
            $donationRequest,
            $request->user(),
            $validated['review_note'] ?? null,
        );

        return redirect()
            ->route('guru-pj.pengajuan-bantuan.show', $donationRequest)
            ->with('success', "Pengajuan {$donationRequest->ticket_code} berhasil diteruskan ke Kepala Sekolah.");
    }

    public function reject(Request $request, DonationRequest $donationRequest): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_note' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'rejection_note.required' => 'Alasan penolakan pengajuan wajib diisi.',
            'rejection_note.min' => 'Alasan penolakan pengajuan minimal 5 karakter.',
        ]);

        $this->reviewService->rejectByGuruPj(
            $donationRequest,
            $request->user(),
            $validated['rejection_note'],
        );

        return redirect()
            ->route('guru-pj.pengajuan-bantuan.show', $donationRequest)
            ->with('success', "Pengajuan {$donationRequest->ticket_code} telah ditolak.");
    }

    public function document(Request $request, DonationRequest $donationRequest): StreamedResponse
    {
        $user = $request->user();
        $isPrivileged = in_array($user->role, ['guru_pj', 'kepala_sekolah'], true);
        $isOwner = $donationRequest->requester_user_id !== null
            && (int) $donationRequest->requester_user_id === (int) $user->id;

        if (! $isPrivileged && ! $isOwner) {
            abort(403, 'Anda tidak berwenang mengakses dokumen pengajuan ini.');
        }

        $path = (string) $donationRequest->document_path;
        if ($path === '' || ! Storage::disk('local')->exists($path)) {
            abort(404, 'Dokumen pendukung tidak ditemukan.');
        }

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        return $disk->response($path);
    }
}
