<?php

namespace App\Http\Controllers;

use App\Models\DonationRequest;
use App\Services\Donations\DonationRequestReviewService;
use App\Services\Notifications\NotificationDispatcherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DonationRequestReviewController extends Controller
{
    public function __construct(
        private readonly DonationRequestReviewService $reviewService,
        private readonly NotificationDispatcherService $notificationDispatcher,
    ) {}

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'status' => ['nullable', 'in:all,pending_guru,pending_kepsek,approved,disbursed,rejected,cancelled'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $activeStatus = $validated['status'] ?? 'pending_guru';
        $search = $validated['search'] ?? '';

        return view('guru-pj.pengajuan-bantuan.index', [
            'activeStatus' => $activeStatus,
            'search' => $search,
            'statusCounts' => $this->reviewService->getStatusCounts(),
            'requests' => $this->reviewService->getFilteredRequests([
                'status' => $activeStatus,
                'search' => $search,
            ]),
        ]);
    }

    public function show(Request $request, DonationRequest $donationRequest): View
    {
        $this->notificationDispatcher->markEntityNotificationsAsRead(
            $request->user(),
            'donation_request',
            $donationRequest->id,
        );

        $donationRequest->load(['requester', 'reviewer', 'approver', 'fund']);

        return view('guru-pj.pengajuan-bantuan.show', [
            'donationRequest' => $donationRequest,
        ]);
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

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        return $disk->response($path);
    }
}
