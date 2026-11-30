<?php

namespace App\Http\Controllers;

use App\Models\CollectionSubmission;
use App\Models\Fund;
use App\Models\User;
use App\Services\Collections\CollectionSubmissionService;
use App\Services\Notifications\NotificationDispatcherService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CollectionSubmissionController extends Controller
{
    public function __construct(
        private readonly CollectionSubmissionService $collectionService,
        private readonly NotificationDispatcherService $notificationDispatcher,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user()->load(['rombel', 'rayon']);
        $today = Carbon::today();
        $isFriday = $today->isFriday();
        $nextFridayDate = $isFriday ? $today->copy() : $today->copy()->next(Carbon::FRIDAY);

        $rombelStudentCount = 0;
        $todaySubmission = null;
        $submissions = collect();
        $totalVerifiedAmount = 0;

        if ($user->rombel_id) {
            $rombelStudentCount = $this->collectionService
                ->getActiveStudentsForRombel((int) $user->rombel_id)
                ->count();

            if ($isFriday) {
                $todaySubmission = CollectionSubmission::query()
                    ->with(['fundTotals.fund'])
                    ->where('rombel_id', $user->rombel_id)
                    ->whereDate('collection_date', $today->toDateString())
                    ->first();
            }

            $submissions = CollectionSubmission::query()
                ->with(['fundTotals.fund', 'verifier'])
                ->where('rombel_id', $user->rombel_id)
                ->orderByDesc('collection_date')
                ->paginate(10);

            $totalVerifiedAmount = (int) CollectionSubmission::query()
                ->where('rombel_id', $user->rombel_id)
                ->where('status', 'verified')
                ->withSum('fundTotals', 'verified_amount')
                ->get()
                ->sum('fund_totals_sum_verified_amount');
        }

        $activeFunds = Fund::query()->where('status', 'active')->orderBy('id')->get();

        return view('sekretaris.setoran.index', [
            'user' => $user,
            'isFriday' => $isFriday,
            'todayDate' => $today,
            'nextFridayDate' => $nextFridayDate,
            'todaySubmission' => $todaySubmission,
            'submissions' => $submissions,
            'rombelStudentCount' => $rombelStudentCount,
            'activeFunds' => $activeFunds,
            'totalVerifiedAmount' => $totalVerifiedAmount,
        ]);
    }

    public function start(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->rombel_id) {
            return redirect()->route('sekretaris.setoran.index')
                ->with('error', 'Akun Anda belum terhubung ke rombel mana pun. Hubungi Guru PJ.');
        }

        if (! Carbon::today()->isFriday()) {
            return redirect()->route('sekretaris.setoran.index')
                ->with('error', 'Setoran mingguan hanya dapat dibuka pada hari Jumat.');
        }

        $submission = $this->collectionService->openTodayDraftForSecretary($user);

        return redirect()->route('sekretaris.setoran.show', $submission);
    }

    public function show(Request $request, CollectionSubmission $submission): View
    {
        $user = $request->user()->load(['rombel', 'rayon']);

        if ((int) $submission->rombel_id !== (int) $user->rombel_id) {
            abort(403, 'Anda tidak berwenang mengakses setoran rombel lain.');
        }

        $this->notificationDispatcher->markEntityNotificationsAsRead(
            $user,
            ['collection_submission', 'submission'],
            $submission->id,
        );

        if ($submission->status === 'draft') {
            $this->collectionService->syncActiveFundsForDraft($submission);
        }

        $submission->load(['rombel', 'submitter', 'verifier', 'fundTotals.fund']);

        $displayFundTotals = $submission->status === 'draft'
            ? $submission->fundTotals->filter(fn ($fundTotal) => $fundTotal->fund?->status === 'active')->values()
            : $submission->fundTotals->sortBy('fund_id')->values();

        $students = $this->collectionService->getActiveStudentsForRombel((int) $submission->rombel_id);
        $contributionsMap = $this->collectionService->getContributionsMap($submission);
        $isEditable = $submission->status === 'draft';

        return view('sekretaris.setoran.show', [
            'user' => $user,
            'submission' => $submission,
            'displayFundTotals' => $displayFundTotals,
            'students' => $students,
            'contributionsMap' => $contributionsMap,
            'isEditable' => $isEditable,
        ]);
    }

    public function upsertContribution(Request $request, CollectionSubmission $submission): JsonResponse
    {
        if ((int) $submission->rombel_id !== (int) $request->user()->rombel_id) {
            abort(403, 'Anda tidak berwenang mengubah setoran rombel lain.');
        }

        if ($submission->status !== 'draft') {
            return response()->json([
                'message' => 'Setoran sudah dikirim atau diverifikasi sehingga tidak dapat diubah.',
            ], 422);
        }

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.user_id' => ['required', 'integer'],
            'items.*.fund_id' => ['required', 'integer'],
            'items.*.amount' => ['nullable', 'integer', 'min:0', 'max:100000000'],
        ], [
            'items.required' => 'Daftar item infak wajib diisi.',
            'items.array' => 'Format daftar item infak tidak valid.',
            'items.*.user_id.required' => 'ID siswa wajib diisi.',
            'items.*.user_id.integer' => 'ID siswa harus berupa angka.',
            'items.*.fund_id.required' => 'ID dana wajib diisi.',
            'items.*.fund_id.integer' => 'ID dana harus berupa angka.',
            'items.*.amount.integer' => 'Nominal infak harus berupa bilangan bulat rupiah.',
            'items.*.amount.min' => 'Nominal infak tidak boleh bernilai negatif.',
            'items.*.amount.max' => 'Nominal infak maksimal Rp 100.000.000 per siswa.',
        ]);

        $validStudentIds = User::query()
            ->where('rombel_id', $submission->rombel_id)
            ->whereIn('role', ['siswa', 'sekretaris'])
            ->where('is_active', true)
            ->pluck('id')
            ->flip();

        $activeFundIds = Fund::query()
            ->where('status', 'active')
            ->pluck('id')
            ->flip();

        foreach ($validated['items'] as $index => $item) {
            if (! $validStudentIds->has((int) $item['user_id'])) {
                return response()->json([
                    'message' => 'Siswa pada baris ke-'.($index + 1).' bukan anggota aktif rombel ini.',
                    'errors' => [
                        "items.{$index}.user_id" => ['Siswa bukan anggota aktif rombel ini.'],
                    ],
                ], 422);
            }

            if (! $activeFundIds->has((int) $item['fund_id'])) {
                return response()->json([
                    'message' => 'Dana pada baris ke-'.($index + 1).' tidak berstatus aktif.',
                    'errors' => [
                        "items.{$index}.fund_id" => ['Dana tidak berstatus aktif.'],
                    ],
                ], 422);
            }
        }

        $summary = $this->collectionService->upsertContributions($submission, $validated['items']);

        return response()->json([
            'status' => 'saved',
            'saved_at' => now()->toIso8601String(),
            ...$summary,
        ]);
    }

    public function applyQuickFill(Request $request, CollectionSubmission $submission): JsonResponse|RedirectResponse
    {
        if ($guardResponse = $this->guardMutableDraftSubmission($request, $submission)) {
            return $guardResponse;
        }

        $validated = $request->validate([
            'fund_id' => ['required', 'integer'],
            'amount' => ['required', 'integer', 'min:0', 'max:100000000'],
            'excluded_user_ids' => ['nullable', 'array'],
            'excluded_user_ids.*' => ['integer'],
            'overwrite' => ['nullable', 'boolean'],
        ], [
            'fund_id.required' => 'Pilih dana tujuan terlebih dahulu.',
            'amount.required' => 'Nominal Quick Fill wajib diisi.',
            'amount.integer' => 'Nominal Quick Fill harus berupa bilangan bulat rupiah.',
            'amount.min' => 'Nominal Quick Fill tidak boleh negatif.',
            'amount.max' => 'Nominal Quick Fill maksimal Rp 100.000.000.',
        ]);

        $fund = Fund::query()->where('status', 'active')->find((int) $validated['fund_id']);
        if (! $fund) {
            return $this->validationFailure($request, 'Dana tujuan tidak ditemukan atau tidak berstatus aktif.', 'fund_id');
        }

        $excludedUserIds = array_map('intval', $validated['excluded_user_ids'] ?? []);
        if ($excludedUserIds !== []) {
            $validStudentIds = $this->collectionService
                ->getActiveStudentsForRombel((int) $submission->rombel_id)
                ->pluck('id')
                ->flip();

            foreach ($excludedUserIds as $excludedId) {
                if (! $validStudentIds->has($excludedId)) {
                    return $this->validationFailure($request, 'Daftar pengecualian berisi siswa di luar rombel aktif ini.', 'excluded_user_ids');
                }
            }
        }

        $overwrite = (bool) ($validated['overwrite'] ?? false);
        $amount = (int) $validated['amount'];

        $targets = $this->collectionService->resolveQuickFillTargets(
            $submission,
            $fund->id,
            $amount,
            $excludedUserIds,
            $overwrite,
        );

        $summary = $this->collectionService->applyBulkAmounts(
            $submission,
            $fund->id,
            $targets,
            "Quick Fill {$fund->name} (Rp ".number_format($amount, 0, ',', '.').')',
        );

        $message = count($targets) > 0
            ? 'Quick Fill berhasil diterapkan ke '.count($targets).' siswa.'
            : 'Tidak ada nominal siswa yang berubah (siswa yang sudah terisi tidak ditimpa).';

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'applied',
                'affected_count' => count($targets),
                'message' => $message,
                ...$summary,
            ]);
        }

        return redirect()->route('sekretaris.setoran.show', $submission)->with('success', $message);
    }

    public function applyBulkFill(Request $request, CollectionSubmission $submission): JsonResponse|RedirectResponse
    {
        if ($guardResponse = $this->guardMutableDraftSubmission($request, $submission)) {
            return $guardResponse;
        }

        $validated = $request->validate([
            'fund_id' => ['required', 'integer'],
            'overwrite' => ['nullable', 'boolean'],
            'user_ids' => ['nullable', 'array', 'min:1'],
            'user_ids.*' => ['integer'],
            'amount' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'items' => ['nullable', 'array', 'min:1', 'max:200'],
            'items.*.user_id' => ['required_with:items', 'integer'],
            'items.*.amount' => ['required_with:items', 'integer', 'min:0', 'max:100000000'],
        ], [
            'fund_id.required' => 'Pilih dana tujuan terlebih dahulu.',
            'amount.integer' => 'Nominal harus berupa bilangan bulat rupiah.',
            'amount.min' => 'Nominal tidak boleh bernilai negatif.',
            'items.*.amount.integer' => 'Nominal tempelan harus berupa bilangan bulat rupiah.',
            'items.*.amount.min' => 'Nominal tempelan tidak boleh bernilai negatif.',
        ]);

        $fund = Fund::query()->where('status', 'active')->find((int) $validated['fund_id']);
        if (! $fund) {
            return $this->validationFailure($request, 'Dana tujuan tidak ditemukan atau tidak berstatus aktif.', 'fund_id');
        }

        $validStudentIds = $this->collectionService
            ->getActiveStudentsForRombel((int) $submission->rombel_id)
            ->pluck('id')
            ->flip();

        $requestedMap = [];
        $labelPrefix = 'Bulk Fill';

        if (! empty($validated['items'])) {
            $labelPrefix = 'Tempel Spreadsheet';
            foreach ($validated['items'] as $item) {
                $userId = (int) $item['user_id'];
                if (! $validStudentIds->has($userId)) {
                    return $this->validationFailure($request, 'Terdapat siswa yang bukan anggota aktif rombel ini.', 'items');
                }
                $requestedMap[$userId] = (int) $item['amount'];
            }
        } elseif (! empty($validated['user_ids']) && array_key_exists('amount', $validated) && $validated['amount'] !== null) {
            $amount = (int) $validated['amount'];
            foreach ($validated['user_ids'] as $rawUserId) {
                $userId = (int) $rawUserId;
                if (! $validStudentIds->has($userId)) {
                    return $this->validationFailure($request, 'Terdapat siswa yang bukan anggota aktif rombel ini.', 'user_ids');
                }
                $requestedMap[$userId] = $amount;
            }
        } else {
            return $this->validationFailure($request, 'Pilih minimal satu siswa beserta nominal, atau gunakan hasil tempelan spreadsheet yang valid.', 'user_ids');
        }

        $overwrite = (bool) ($validated['overwrite'] ?? false);
        $targets = $this->collectionService->resolveBulkTargetsWithOverwrite(
            $submission,
            $fund->id,
            $requestedMap,
            $overwrite,
        );

        $summary = $this->collectionService->applyBulkAmounts(
            $submission,
            $fund->id,
            $targets,
            "{$labelPrefix} {$fund->name} (".count($targets).' siswa)',
        );

        $message = count($targets) > 0
            ? "{$labelPrefix} berhasil diterapkan ke ".count($targets).' siswa.'
            : 'Tidak ada nominal siswa yang berubah (siswa yang sudah terisi tidak ditimpa).';

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'applied',
                'affected_count' => count($targets),
                'message' => $message,
                ...$summary,
            ]);
        }

        return redirect()->route('sekretaris.setoran.show', $submission)->with('success', $message);
    }

    public function previewSpreadsheetPaste(Request $request, CollectionSubmission $submission): JsonResponse
    {
        if ($guardResponse = $this->guardMutableDraftSubmission($request, $submission)) {
            return $guardResponse;
        }

        $validated = $request->validate([
            'fund_id' => ['required', 'integer'],
            'raw_text' => ['required', 'string', 'max:50000'],
            'overwrite' => ['nullable', 'boolean'],
        ], [
            'fund_id.required' => 'Pilih dana tujuan terlebih dahulu.',
            'raw_text.required' => 'Tempelkan data 2 kolom (NIS/Nama dan Nominal) terlebih dahulu.',
        ]);

        $fund = Fund::query()->where('status', 'active')->find((int) $validated['fund_id']);
        if (! $fund) {
            return response()->json([
                'valid' => false,
                'errors' => ['Dana tujuan tidak ditemukan atau tidak berstatus aktif.'],
            ], 422);
        }

        $preview = $this->collectionService->previewPaste(
            $submission,
            $fund->id,
            $validated['raw_text'],
            (bool) ($validated['overwrite'] ?? false),
        );

        return response()->json($preview, 200);
    }

    public function undoLastBulkAction(Request $request, CollectionSubmission $submission): JsonResponse|RedirectResponse
    {
        if ($guardResponse = $this->guardMutableDraftSubmission($request, $submission)) {
            return $guardResponse;
        }

        $restored = $this->collectionService->undoLastBulkAction($submission);
        if (! $restored) {
            $message = 'Tidak ada langkah Isi Cepat yang dapat diurungkan.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return redirect()->route('sekretaris.setoran.show', $submission)->with('error', $message);
        }

        $message = 'Langkah Isi Cepat terakhir berhasil diurungkan.';

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'undone',
                'message' => $message,
                ...$this->collectionService->buildFundSummaryPayload($submission),
            ]);
        }

        return redirect()->route('sekretaris.setoran.show', $submission)->with('success', $message);
    }

    public function updateCashCounter(Request $request, CollectionSubmission $submission): JsonResponse
    {
        if ($guardResponse = $this->guardMutableDraftSubmission($request, $submission)) {
            return $guardResponse;
        }

        $rules = [
            'fund_id' => ['required', 'integer'],
            'breakdown' => ['required', 'array'],
        ];

        $messages = [
            'fund_id.required' => 'Pilih dana yang akan dihitung.',
            'breakdown.required' => 'Rincian pecahan uang wajib diisi.',
            'breakdown.array' => 'Format rincian pecahan tidak valid.',
        ];

        foreach (CollectionSubmissionService::CASH_DENOMINATIONS as $denomination) {
            $rules["breakdown.{$denomination}"] = ['nullable', 'integer', 'min:0', 'max:100000'];
            $messages["breakdown.{$denomination}.integer"] = "Jumlah pecahan Rp {$denomination} harus berupa bilangan bulat.";
            $messages["breakdown.{$denomination}.min"] = "Jumlah pecahan Rp {$denomination} tidak boleh negatif.";
            $messages["breakdown.{$denomination}.max"] = "Jumlah pecahan Rp {$denomination} melebihi batas maksimum.";
        }

        $validated = $request->validate($rules, $messages);

        $allowedKeys = array_map('strval', CollectionSubmissionService::CASH_DENOMINATIONS);
        $providedKeys = array_map('strval', array_keys((array) $request->input('breakdown', [])));
        $unknownKeys = array_diff($providedKeys, $allowedKeys);

        if ($unknownKeys !== []) {
            return response()->json([
                'message' => 'Terdapat pecahan uang yang tidak valid.',
                'errors' => [
                    'breakdown' => ['Hanya 8 pecahan resmi (100000, 50000, 20000, 10000, 5000, 2000, 1000, 500) yang diizinkan.'],
                ],
            ], 422);
        }

        $fundId = (int) $validated['fund_id'];
        $isActiveFund = Fund::query()
            ->where('id', $fundId)
            ->where('status', 'active')
            ->exists();

        if (! $isActiveFund) {
            return response()->json([
                'message' => 'Dana yang dipilih tidak berstatus aktif.',
                'errors' => ['fund_id' => ['Dana tidak berstatus aktif.']],
            ], 422);
        }

        $result = $this->collectionService->updateCashCounter(
            $submission,
            $fundId,
            $validated['breakdown'] ?? [],
        );

        return response()->json([
            'status' => 'saved',
            ...$result,
        ]);
    }

    public function submit(Request $request, CollectionSubmission $submission): JsonResponse|RedirectResponse
    {
        if ((int) $submission->rombel_id !== (int) $request->user()->rombel_id) {
            abort(403, 'Anda tidak berwenang mengirim setoran rombel lain.');
        }

        $validated = $request->validate([
            'physical_form_handed_over' => ['nullable', 'boolean'],
        ]);

        $handedOver = (bool) ($validated['physical_form_handed_over'] ?? false);

        $this->collectionService->submitToGuruPj($submission, $request->user(), $handedOver);

        $message = 'Setoran berhasil dikirim ke Guru PJ dan sekarang terkunci (mode baca-saja).';

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'submitted',
                'message' => $message,
            ]);
        }

        return redirect()->route('sekretaris.setoran.show', $submission)->with('success', $message);
    }

    public function markPhysicalFormHandedOver(Request $request, CollectionSubmission $submission): JsonResponse|RedirectResponse
    {
        if ((int) $submission->rombel_id !== (int) $request->user()->rombel_id) {
            abort(403, 'Anda tidak berwenang memperbarui setoran rombel lain.');
        }

        $validated = $request->validate([
            'physical_form_handed_over' => ['required', 'boolean'],
        ]);

        $handedOver = (bool) $validated['physical_form_handed_over'];
        $updated = $this->collectionService->markPhysicalHandover($submission, $handedOver);

        $message = $updated->physical_form_handed_over
            ? 'Map fisik & uang tunai ditandai sudah diserahkan ke Guru PJ.'
            : 'Status penyerahan map fisik dikembalikan ke belum diserahkan.';

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'updated',
                'physical_form_handed_over' => $updated->physical_form_handed_over,
                'message' => $message,
            ]);
        }

        return redirect()->route('sekretaris.setoran.show', $submission)->with('success', $message);
    }

    public function startRevision(Request $request, CollectionSubmission $submission): JsonResponse|RedirectResponse
    {
        if ((int) $submission->rombel_id !== (int) $request->user()->rombel_id) {
            abort(403, 'Anda tidak berwenang membuka kembali setoran rombel lain.');
        }

        $this->collectionService->reopenForRevision($submission, $request->user());

        $message = 'Lembar setoran dibuka kembali ke mode draft. Silakan perbaiki data lalu kirim ulang ke Guru PJ.';

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'draft',
                'message' => $message,
            ]);
        }

        return redirect()->route('sekretaris.setoran.show', $submission)->with('success', $message);
    }

    private function guardMutableDraftSubmission(Request $request, CollectionSubmission $submission): ?JsonResponse
    {
        if ((int) $submission->rombel_id !== (int) $request->user()->rombel_id) {
            abort(403, 'Anda tidak berwenang mengubah setoran rombel lain.');
        }

        if ($submission->status !== 'draft') {
            return response()->json([
                'message' => 'Setoran sudah dikirim atau diverifikasi sehingga tidak dapat diubah.',
            ], 422);
        }

        return null;
    }

    private function validationFailure(Request $request, string $message, string $field): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'errors' => [$field => [$message]],
            ], 422);
        }

        return redirect()->route('sekretaris.setoran.show', $request->route('submission'))
            ->withErrors([$field => $message])
            ->with('error', $message);
    }
}
