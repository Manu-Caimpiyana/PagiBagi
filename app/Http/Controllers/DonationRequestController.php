<?php

namespace App\Http\Controllers;

use App\Models\DonationRequest;
use App\Services\Donations\DonationRequestService;
use App\Services\Pdf\ExpenseReceiptPdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class DonationRequestController extends Controller
{
    public function __construct(
        private readonly DonationRequestService $donationService,
    ) {}

    public function create(Request $request): View
    {
        $user = $request->user();
        $isStudentRole = $user && in_array($user->role, ['siswa', 'sekretaris'], true);

        return view('bantuan.create', compact('user', 'isStudentRole'));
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

        $submittedTitle = $request->session()->get('submitted_title');

        return view('bantuan.submitted', compact('ticketCode', 'submittedTitle'));
    }

    public function track(Request $request): View
    {
        $ticketCode = trim((string) $request->query('ticket_code', ''));
        $donationRequest = $ticketCode !== '' ? $this->donationService->findByTicketCode($ticketCode) : null;

        $maskedName = $donationRequest
            ? $this->donationService->maskRequesterName($donationRequest->requester_name)
            : null;

        return view('bantuan.track', compact('ticketCode', 'donationRequest', 'maskedName'));
    }

    public function downloadReceiptPdf(
        Request $request,
        string $ticketCode,
        ExpenseReceiptPdfService $pdfService,
    ): Response {
        $donationRequest = $this->donationService->findByTicketCode($ticketCode);
        $expense = $donationRequest?->expenses->firstWhere('status', 'approved');

        if (! $donationRequest || ! $expense || empty($expense->receipt_number)) {
            abort(404, 'Nota PDF belum tersedia untuk kode tiket tersebut.');
        }

        $binaryPdf = $pdfService->render($expense);
        $filename = $pdfService->buildFilename($expense);
        $disposition = $request->query('mode') === 'preview' ? 'inline' : 'attachment';

        return response($binaryPdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$filename}\"",
        ]);
    }

    public function studentIndex(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            $statusBadges = [
                'pending_guru' => ['label' => 'Menunggu Guru PJ', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
                'pending_kepsek' => ['label' => 'Menunggu Kepsek', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
                'approved' => ['label' => 'Disetujui', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
                'disbursed' => ['label' => 'Disalurkan', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
                'rejected' => ['label' => 'Ditolak', 'class' => 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]'],
                'cancelled' => ['label' => 'Dibatalkan', 'class' => 'border-[#D6CFC0] bg-[#EFE8D8] text-[#5C584F]'],
            ];

            $csrf = csrf_token();
            $query = DonationRequest::query()
                ->with(['fund', 'expenses'])
                ->select('donation_requests.*')
                ->where('requester_user_id', $request->user()->id);

            return DataTables::eloquent($query)
                ->setRowId(fn (DonationRequest $item): string => 'siswa-bantuan-row-'.$item->id)
                ->editColumn('ticket_code', function (DonationRequest $item): string {
                    $url = e(route('bantuan.track', ['ticket_code' => $item->ticket_code]));

                    return '<a id="siswa-bantuan-link-ticket-'.$item->id.'" href="'.$url.'" class="tabular-nums whitespace-nowrap font-mono font-bold text-[#4A80B0] hover:underline">'.e($item->ticket_code).'</a>';
                })
                ->editColumn('created_at', fn (DonationRequest $item): string => '<span class="tabular-nums whitespace-nowrap text-[#4E565E]">'.e($item->created_at?->translatedFormat('d M Y') ?? '-').'</span>')
                ->editColumn('title', fn (DonationRequest $item): string => '<span class="font-bold text-[#1E252B]">'.e($item->title).'</span>')
                ->editColumn('amount_requested', fn (DonationRequest $item): string => '<span class="tabular-nums font-bold text-[#1E252B]">Rp '.number_format((int) $item->amount_requested, 0, ',', '.').'</span>')
                ->editColumn('status', function (DonationRequest $item) use ($statusBadges): string {
                    $badge = $statusBadges[$item->status] ?? $statusBadges['pending_guru'];

                    return '<span id="siswa-bantuan-status-badge-'.$item->id.'" class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold '.$badge['class'].'">'.e($badge['label']).'</span>';
                })
                ->addColumn('action', function (DonationRequest $item) use ($csrf): string {
                    $approvedExpense = $item->expenses->firstWhere('status', 'approved');
                    $html = '<a id="siswa-bantuan-link-document-'.$item->id.'" href="'.e(route('bantuan.document', $item)).'" target="_blank" class="mr-2 text-[11px] font-bold text-[#4E565E] hover:underline">Dokumen</a>';

                    if ($approvedExpense?->receipt_number) {
                        $html .= '<a id="siswa-bantuan-btn-download-nota-'.$item->id.'" href="'.e(route('bantuan.nota-pdf', $item->ticket_code)).'" class="mr-2 inline-flex items-center rounded-full bg-[#E87B5A] px-3 py-1 text-[11px] font-bold text-white transition hover:bg-[#D66A4A]">Nota PDF</a>';
                    }

                    if ($item->status === 'pending_guru') {
                        $html .= '<form id="siswa-bantuan-form-cancel-'.$item->id.'" method="POST" action="'.e(route('siswa.bantuan.cancel', $item)).'" onsubmit="return confirm(\'Batalkan pengajuan bantuan ini?\');" class="inline">'
                            .'<input type="hidden" name="_token" value="'.e($csrf).'"><input type="hidden" name="_method" value="PATCH">'
                            .'<button id="siswa-bantuan-btn-cancel-'.$item->id.'" type="submit" class="cursor-pointer rounded-full border border-[#F2C2B0] bg-[#FCEAE3] px-3 py-1 text-[11px] font-bold text-[#A84628] hover:bg-[#F8D8CB]">Batalkan</button></form>';
                    } else {
                        $html .= '<a id="siswa-bantuan-link-track-'.$item->id.'" href="'.e(route('bantuan.track', ['ticket_code' => $item->ticket_code])).'" class="text-[11px] font-bold text-[#4A80B0] hover:underline">Lacak &rarr;</a>';
                    }

                    return $html;
                })
                ->rawColumns(['ticket_code', 'created_at', 'title', 'amount_requested', 'status', 'action'])
                ->toJson();
        }

        $user = $request->user();

        return view('siswa.bantuan.index', compact('user'));
    }

    public function cancel(Request $request, DonationRequest $donationRequest): RedirectResponse
    {
        $this->donationService->cancelByRequester($donationRequest, $request->user());

        return redirect()
            ->route('siswa.bantuan.index')
            ->with('success', "Pengajuan {$donationRequest->ticket_code} berhasil dibatalkan.");
    }
}
