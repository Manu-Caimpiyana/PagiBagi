<?php

namespace App\Http\Controllers;

use App\Models\DonationRequest;
use App\Services\Donations\DonationRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DonationRequestController extends Controller
{
    public function __construct(
        private readonly DonationRequestService $donationService,
    ) {}

    public function create(Request $request): View
    {
        $user = $request->user();
        $isStudentRole = $user && in_array($user->role, ['siswa', 'sekretaris'], true);

        return view('bantuan.create', [
            'user' => $user,
            'isStudentRole' => $isStudentRole,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $isStudentRole = $user && in_array($user->role, ['siswa', 'sekretaris'], true);

        $validated = $request->validate([
            'website_url' => ['nullable', 'max:0'],
            'requester_name' => $isStudentRole ? ['nullable', 'string', 'max:120'] : ['required', 'string', 'min:3', 'max:120'],
            'requester_type' => $isStudentRole ? ['nullable', 'in:siswa,warga_sekolah,warga_sekitar'] : ['required', 'in:siswa,warga_sekolah,warga_sekitar'],
            'requester_phone' => ['required', 'string', 'min:9', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'reason' => ['required', 'string', 'min:20', 'max:3000'],
            'amount_requested' => ['required', 'integer', 'min:10000', 'max:100000000'],
            'document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'website_url.max' => 'Permintaan tidak valid.',
            'requester_name.required' => 'Nama lengkap pemohon wajib diisi.',
            'requester_type.required' => 'Kategori pemohon wajib dipilih.',
            'requester_phone.required' => 'Nomor HP/WhatsApp aktif wajib diisi.',
            'requester_phone.regex' => 'Format nomor HP/WhatsApp tidak valid.',
            'title.required' => 'Judul permohonan bantuan wajib diisi.',
            'reason.required' => 'Uraian alasan permohonan wajib diisi (minimal 20 karakter).',
            'amount_requested.required' => 'Nominal bantuan yang dibutuhkan wajib diisi.',
            'amount_requested.min' => 'Nominal pengajuan minimal Rp 10.000.',
            'document.required' => 'Dokumen pendukung wajib diunggah.',
            'document.mimes' => 'Dokumen pendukung harus berformat PDF, JPG, JPEG, atau PNG.',
            'document.max' => 'Ukuran dokumen pendukung maksimal 5 MB.',
        ]);

        $donationRequest = $this->donationService->submit(
            $validated,
            $request->file('document'),
            $user,
        );

        return redirect()
            ->route('bantuan.submitted')
            ->with('submitted_ticket_code', $donationRequest->ticket_code)
            ->with('submitted_title', $donationRequest->title);
    }

    public function submitted(Request $request): View|RedirectResponse
    {
        $ticketCode = $request->session()->get('submitted_ticket_code');
        if (! $ticketCode) {
            return redirect()->route('bantuan.create');
        }

        return view('bantuan.submitted', [
            'ticketCode' => $ticketCode,
            'submittedTitle' => $request->session()->get('submitted_title'),
        ]);
    }

    public function track(Request $request): View
    {
        $ticketCode = trim((string) $request->query('ticket_code', ''));
        $donationRequest = $ticketCode !== '' ? $this->donationService->findByTicketCode($ticketCode) : null;

        return view('bantuan.track', [
            'ticketCode' => $ticketCode,
            'donationRequest' => $donationRequest,
            'maskedName' => $donationRequest
                ? $this->donationService->maskRequesterName($donationRequest->requester_name)
                : null,
        ]);
    }

    public function studentIndex(Request $request): View
    {
        $requests = DonationRequest::query()
            ->with('fund')
            ->where('requester_user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('siswa.bantuan.index', [
            'user' => $request->user(),
            'requests' => $requests,
        ]);
    }

    public function cancel(Request $request, DonationRequest $donationRequest): RedirectResponse
    {
        $this->donationService->cancelByRequester($donationRequest, $request->user());

        return redirect()
            ->route('siswa.bantuan.index')
            ->with('success', "Pengajuan {$donationRequest->ticket_code} berhasil dibatalkan.");
    }
}
