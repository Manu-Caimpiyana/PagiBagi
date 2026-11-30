<?php

namespace App\Http\Controllers;

use App\Exports\InitialCredentialsExport;
use App\Exports\StudentImportTemplateExport;
use App\Models\Rayon;
use App\Models\Rombel;
use App\Models\User;
use App\Services\Accounts\PasswordGeneratorService;
use App\Services\Accounts\StudentImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentAccountController extends Controller
{
    private const IMPORT_PREVIEW_SESSION_KEY = 'student_import_preview';

    private const IMPORT_CREDENTIALS_SESSION_KEY = 'student_import_credentials';

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $rombelId = $request->query('rombel_id');
        $rayonId = $request->query('rayon_id');
        $role = $request->query('role');
        $status = $request->query('status');

        $students = User::query()
            ->with(['rombel', 'rayon'])
            ->whereIn('role', ['siswa', 'sekretaris'])
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(function ($sub) use ($like): void {
                    $sub->where('nis', 'like', $like)
                        ->orWhere('name', 'like', $like);
                });
            })
            ->when($rombelId !== null && $rombelId !== '', fn ($query) => $query->where('rombel_id', (int) $rombelId))
            ->when($rayonId !== null && $rayonId !== '', fn ($query) => $query->where('rayon_id', (int) $rayonId))
            ->when(in_array($role, ['siswa', 'sekretaris'], true), fn ($query) => $query->where('role', $role))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $rombelsWithoutSecretary = Rombel::query()
            ->whereHas('users', function ($query): void {
                $query->whereIn('role', ['siswa', 'sekretaris'])
                    ->where('is_active', true);
            })
            ->whereDoesntHave('users', function ($query): void {
                $query->where('role', 'sekretaris')
                    ->where('is_active', true);
            })
            ->orderByDesc('academic_year')
            ->orderBy('name')
            ->get();

        $rombels = Rombel::query()
            ->orderByDesc('is_active')
            ->orderByDesc('academic_year')
            ->orderBy('name')
            ->get();

        $rayons = Rayon::query()->orderBy('name')->get();

        $totalStudents = User::query()->whereIn('role', ['siswa', 'sekretaris'])->count();
        $activeStudents = User::query()->whereIn('role', ['siswa', 'sekretaris'])->where('is_active', true)->count();
        $secretaryCount = User::query()->where('role', 'sekretaris')->where('is_active', true)->count();

        return view('guru-pj.akun.index', [
            'students' => $students,
            'rombelsWithoutSecretary' => $rombelsWithoutSecretary,
            'rombels' => $rombels,
            'rayons' => $rayons,
            'filters' => [
                'q' => $search,
                'rombel_id' => $rombelId,
                'rayon_id' => $rayonId,
                'role' => $role,
                'status' => $status,
            ],
            'stats' => [
                'total' => $totalStudents,
                'active' => $activeStudents,
                'secretaries' => $secretaryCount,
            ],
            'hasImportCredentials' => $request->session()->has(self::IMPORT_CREDENTIALS_SESSION_KEY),
        ]);
    }

    public function create(): View
    {
        return view('guru-pj.akun.create', [
            'rombels' => Rombel::query()->orderByDesc('is_active')->orderByDesc('academic_year')->orderBy('name')->get(),
            'rayons' => Rayon::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, PasswordGeneratorService $passwordGenerator): RedirectResponse
    {
        $request->merge([
            'nis' => trim((string) $request->input('nis')),
            'name' => trim((string) $request->input('name')),
        ]);

        $validated = $request->validate([
            'nis' => ['required', 'string', 'max:50', 'unique:users,nis'],
            'name' => ['required', 'string', 'max:255'],
            'rombel_id' => ['required', 'integer', 'exists:rombels,id'],
            'rayon_id' => ['required', 'integer', 'exists:rayons,id'],
        ], [
            'nis.required' => 'NIS siswa wajib diisi.',
            'nis.unique' => 'NIS sudah terdaftar di sistem, termasuk pada arsip akun terhapus.',
            'name.required' => 'Nama lengkap siswa wajib diisi.',
            'rombel_id.required' => 'Rombel wajib dipilih.',
            'rombel_id.exists' => 'Rombel yang dipilih tidak valid.',
            'rayon_id.required' => 'Rayon wajib dipilih.',
            'rayon_id.exists' => 'Rayon yang dipilih tidak valid.',
        ]);

        $plainPassword = $passwordGenerator->generate(8);

        $student = User::create([
            'nis' => $validated['nis'],
            'name' => $validated['name'],
            'email' => null,
            'nip' => null,
            'password' => $plainPassword,
            'role' => 'siswa',
            'rombel_id' => $validated['rombel_id'],
            'rayon_id' => $validated['rayon_id'],
            'is_active' => true,
            'must_change_password' => true,
            'show_on_leaderboard' => true,
        ]);

        return redirect()->route('guru-pj.akun.index')
            ->with('success', "Akun siswa {$student->name} berhasil dibuat.")
            ->with('generated_credential', [
                'mode' => 'single',
                'title' => 'Akun Siswa Berhasil Dibuat',
                'nis' => $student->nis,
                'name' => $student->name,
                'password' => $plainPassword,
            ]);
    }

    public function edit(User $user): View
    {
        $this->ensureManageableStudent($user);

        return view('guru-pj.akun.edit', [
            'student' => $user->load(['rombel', 'rayon']),
            'rombels' => Rombel::query()->orderByDesc('is_active')->orderByDesc('academic_year')->orderBy('name')->get(),
            'rayons' => Rayon::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->ensureManageableStudent($user);

        $request->merge([
            'nis' => trim((string) $request->input('nis')),
            'name' => trim((string) $request->input('name')),
        ]);

        $validated = $request->validate([
            'nis' => ['required', 'string', 'max:50', 'unique:users,nis,'.$user->id],
            'name' => ['required', 'string', 'max:255'],
            'rombel_id' => ['required', 'integer', 'exists:rombels,id'],
            'rayon_id' => ['required', 'integer', 'exists:rayons,id'],
        ], [
            'nis.required' => 'NIS siswa wajib diisi.',
            'nis.unique' => 'NIS sudah digunakan oleh akun lain.',
            'name.required' => 'Nama lengkap siswa wajib diisi.',
            'rombel_id.required' => 'Rombel wajib dipilih.',
            'rayon_id.required' => 'Rayon wajib dipilih.',
        ]);

        $demotedFromSecretary = $user->role === 'sekretaris'
            && (int) $validated['rombel_id'] !== (int) $user->rombel_id;

        DB::transaction(function () use ($user, $validated, $demotedFromSecretary): void {
            $payload = [
                'nis' => $validated['nis'],
                'name' => $validated['name'],
                'rombel_id' => (int) $validated['rombel_id'],
                'rayon_id' => (int) $validated['rayon_id'],
            ];

            if ($demotedFromSecretary) {
                $payload['role'] = 'siswa';
            }

            $user->update($payload);
        });

        $message = $demotedFromSecretary
            ? "Data {$user->name} diperbarui dan peran sekretaris otomatis dicabut karena pindah rombel."
            : "Data akun {$user->name} berhasil diperbarui.";

        return redirect()->route('guru-pj.akun.index')->with('success', $message);
    }

    public function appointSecretary(User $user): RedirectResponse
    {
        $this->ensureManageableStudent($user);

        if (! $user->is_active) {
            return back()->with('error', 'Akun siswa nonaktif tidak dapat ditunjuk sebagai sekretaris.');
        }

        if (! $user->rombel_id) {
            return back()->with('error', 'Siswa harus terdaftar pada suatu rombel sebelum ditunjuk sebagai sekretaris.');
        }

        DB::transaction(function () use ($user): void {
            User::query()
                ->where('rombel_id', $user->rombel_id)
                ->where('role', 'sekretaris')
                ->where('id', '!=', $user->id)
                ->update(['role' => 'siswa']);

            $user->update(['role' => 'sekretaris']);
        });

        return back()->with('success', "{$user->name} berhasil ditunjuk sebagai sekretaris rombel.");
    }

    public function revokeSecretary(User $user): RedirectResponse
    {
        $this->ensureManageableStudent($user);

        if ($user->role !== 'sekretaris') {
            return back()->with('info', "{$user->name} saat ini sudah berstatus siswa.");
        }

        $user->update(['role' => 'siswa']);

        return back()->with('success', "Peran sekretaris milik {$user->name} telah dicabut.");
    }

    public function resetPassword(User $user, PasswordGeneratorService $passwordGenerator): RedirectResponse
    {
        $this->ensureManageableStudent($user);

        $plainPassword = $passwordGenerator->generate(8);

        $user->update([
            'password' => $plainPassword,
            'must_change_password' => true,
        ]);

        return redirect()->route('guru-pj.akun.index')
            ->with('success', "Kata sandi akun {$user->name} berhasil direset.")
            ->with('generated_credential', [
                'mode' => 'single',
                'title' => 'Kata Sandi Baru Berhasil Dibuat',
                'nis' => $user->nis,
                'name' => $user->name,
                'password' => $plainPassword,
            ]);
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        $this->ensureManageableStudent($user);

        $willBeActive = ! $user->is_active;
        $demoted = ! $willBeActive && $user->role === 'sekretaris';

        DB::transaction(function () use ($user, $willBeActive, $demoted): void {
            $payload = ['is_active' => $willBeActive];
            if ($demoted) {
                $payload['role'] = 'siswa';
            }

            $user->update($payload);
        });

        if ($willBeActive) {
            return back()->with('success', "Akun {$user->name} berhasil diaktifkan kembali.");
        }

        $message = $demoted
            ? "Akun {$user->name} dinonaktifkan dan peran sekretarisnya otomatis dicabut."
            : "Akun {$user->name} berhasil dinonaktifkan.";

        return back()->with('success', $message);
    }

    public function bulkUpdateStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:activate,deactivate'],
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ], [
            'user_ids.required' => 'Pilih minimal satu akun siswa untuk aksi massal.',
            'user_ids.min' => 'Pilih minimal satu akun siswa untuk aksi massal.',
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['user_ids'])));
        $users = User::query()->whereIn('id', $ids)->get();

        if ($users->count() !== count($ids)) {
            abort(403, 'Terdapat akun yang tidak valid pada pilihan aksi massal.');
        }

        foreach ($users as $target) {
            $this->ensureManageableStudent($target);
        }

        $isActivating = $validated['action'] === 'activate';

        DB::transaction(function () use ($ids, $isActivating): void {
            if ($isActivating) {
                User::query()
                    ->whereIn('id', $ids)
                    ->whereIn('role', ['siswa', 'sekretaris'])
                    ->update(['is_active' => true]);

                return;
            }

            User::query()
                ->whereIn('id', $ids)
                ->whereIn('role', ['siswa', 'sekretaris'])
                ->update([
                    'is_active' => false,
                    'role' => 'siswa',
                ]);
        });

        $count = count($ids);
        $label = $isActivating ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "{$count} akun siswa berhasil {$label}.");
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->ensureManageableStudent($user);

        $hasHistory = $user->contributions()->exists()
            || $user->submittedCollections()->exists();

        if ($hasHistory) {
            return back()->with(
                'error',
                'Akun yang sudah memiliki riwayat infak atau setoran tidak dapat dihapus. Gunakan fitur Nonaktifkan.'
            );
        }

        DB::transaction(function () use ($user): void {
            if ($user->role === 'sekretaris') {
                $user->update(['role' => 'siswa']);
            }

            $user->delete();
        });

        return redirect()->route('guru-pj.akun.index')
            ->with('success', "Akun {$user->name} berhasil dihapus.");
    }

    public function showImportForm(): View
    {
        return view('guru-pj.akun.import');
    }

    public function downloadTemplate(StudentImportTemplateExport $export): StreamedResponse
    {
        return $export->download();
    }

    public function previewImport(Request $request, StudentImportService $importService): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:2048'],
        ], [
            'file.required' => 'Pilih file Excel (.xlsx) untuk diunggah.',
            'file.mimes' => 'Format file harus .xlsx.',
            'file.max' => 'Ukuran file maksimal 2 MB.',
        ]);

        $preview = $importService->parseAndValidate($request->file('file'));
        $request->session()->put(self::IMPORT_PREVIEW_SESSION_KEY, $preview);

        return redirect()->route('guru-pj.akun.import.preview.show');
    }

    public function showImportPreview(Request $request): View|RedirectResponse
    {
        $preview = $request->session()->get(self::IMPORT_PREVIEW_SESSION_KEY);

        if (! is_array($preview) || empty($preview['rows'])) {
            return redirect()->route('guru-pj.akun.import.form')
                ->with('error', 'Data pratinjau impor tidak ditemukan. Silakan unggah file Excel terlebih dahulu.');
        }

        return view('guru-pj.akun.import-preview', [
            'preview' => $preview,
        ]);
    }

    public function confirmImport(Request $request, StudentImportService $importService): RedirectResponse
    {
        $preview = $request->session()->get(self::IMPORT_PREVIEW_SESSION_KEY);

        if (! is_array($preview) || empty($preview['rows']) || ! ($preview['can_confirm'] ?? false)) {
            return redirect()->route('guru-pj.akun.import.form')
                ->with('error', 'Impor tidak dapat dikonfirmasi karena data pratinjau kosong atau masih terdapat baris gagal.');
        }

        try {
            $credentials = $importService->confirm($preview['rows']);
        } catch (ValidationException $e) {
            $request->session()->forget(self::IMPORT_PREVIEW_SESSION_KEY);

            return redirect()->route('guru-pj.akun.import.form')
                ->withErrors($e->errors());
        }

        $request->session()->forget(self::IMPORT_PREVIEW_SESSION_KEY);
        $request->session()->put(self::IMPORT_CREDENTIALS_SESSION_KEY, $credentials);

        $count = count($credentials);

        return redirect()->route('guru-pj.akun.index')
            ->with('success', "{$count} akun siswa berhasil diimpor ke sistem.")
            ->with('generated_credential', [
                'mode' => 'import',
                'title' => "{$count} Akun Siswa Berhasil Diimpor",
                'count' => $count,
            ]);
    }

    public function downloadImportCredentials(Request $request, InitialCredentialsExport $export): StreamedResponse|RedirectResponse
    {
        $credentials = $request->session()->pull(self::IMPORT_CREDENTIALS_SESSION_KEY);

        if (! is_array($credentials) || count($credentials) === 0) {
            return redirect()->route('guru-pj.akun.index')
                ->with('error', 'Daftar kata sandi awal hasil impor sudah diunduh atau tidak tersedia lagi. Gunakan fitur Reset Kata Sandi bila diperlukan.');
        }

        return $export->download($credentials);
    }

    private function ensureManageableStudent(User $user): void
    {
        if (! in_array($user->role, ['siswa', 'sekretaris'], true)) {
            abort(403, 'Guru PJ hanya dapat mengelola akun berperan siswa dan sekretaris.');
        }
    }
}
