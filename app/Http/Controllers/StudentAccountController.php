<?php

namespace App\Http\Controllers;

use App\Models\Rayon;
use App\Models\Rombel;
use App\Models\User;
use App\Services\Accounts\PasswordGeneratorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class StudentAccountController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->query('q', ''));
        $rombelId = $request->query('rombel_id');
        $rayonId = $request->query('rayon_id');
        $role = $request->query('role');
        $status = $request->query('status');

        $query = User::query()
            ->with(['rombel', 'rayon'])
            ->select('users.*')
            ->whereIn('role', ['siswa', 'sekretaris'])
            ->when($search !== '', function ($q) use ($search): void {
                $like = '%'.$search.'%';
                $q->where(function ($sub) use ($like): void {
                    $sub->where('nis', 'like', $like)
                        ->orWhere('name', 'like', $like);
                });
            })
            ->when($rombelId !== null && $rombelId !== '', fn ($q) => $q->where('rombel_id', (int) $rombelId))
            ->when($rayonId !== null && $rayonId !== '', fn ($q) => $q->where('rayon_id', (int) $rayonId))
            ->when(in_array($role, ['siswa', 'sekretaris'], true), fn ($q) => $q->where('role', $role))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false));

        if ($request->ajax()) {
            $csrf = csrf_token();

            return DataTables::eloquent($query)
                ->setRowId(fn (User $student): string => 'akun-row-'.$student->id)
                ->setRowClass('align-top transition hover:bg-[#FAF5EB]/55')
                ->addColumn('checkbox', function (User $student): string {
                    return '<input id="akun-checkbox-'.$student->id.'" type="checkbox" form="bulk-status-form" name="user_ids[]" value="'.$student->id.'" class="student-row-checkbox h-4 w-4 rounded border-[#DDD5C7] text-[#E87B5A] focus:ring-[#E87B5A]" aria-label="Pilih '.e($student->name).'">';
                })
                ->editColumn('nis', function (User $student): string {
                    return '<span id="akun-nis-'.$student->id.'" class="tabular-nums whitespace-nowrap font-mono text-xs font-bold text-[#1E252B]">'.e($student->nis ?? '-').'</span>';
                })
                ->editColumn('name', function (User $student): string {
                    $badge = $student->must_change_password
                        ? '<span id="akun-must-change-'.$student->id.'" class="mt-1 inline-block text-[11px] font-medium text-[#4A80B0]">Belum ganti sandi awal</span>'
                        : '';

                    return '<p id="akun-name-'.$student->id.'" class="font-bold text-[#1E252B]">'.e($student->name).'</p>'.$badge;
                })
                ->addColumn('rombel_rayon', function (User $student): string {
                    $rombelText = $student->rombel
                        ? e("{$student->rombel->name} ({$student->rombel->academic_year})")
                        : 'Belum ada rombel';
                    $rayonText = e($student->rayon?->name ?? '-');

                    return '<p id="akun-rombel-'.$student->id.'" class="font-semibold text-[#1E252B]">'.$rombelText.'</p>'
                        .'<p id="akun-rayon-'.$student->id.'" class="mt-0.5 text-[#7C7A72]">Rayon: '.$rayonText.'</p>';
                })
                ->filterColumn('rombel_rayon', function ($q, $keyword): void {
                    $like = '%'.$keyword.'%';
                    $q->where(function ($sub) use ($like): void {
                        $sub->whereHas('rombel', fn ($r) => $r->where('name', 'like', $like)->orWhere('academic_year', 'like', $like))
                            ->orWhereHas('rayon', fn ($r) => $r->where('name', 'like', $like));
                    });
                })
                ->editColumn('role', function (User $student): string {
                    if ($student->role === 'sekretaris') {
                        return '<span id="akun-role-badge-'.$student->id.'" class="inline-flex items-center rounded-full border border-[#B9D4F1] bg-[#E7F1FC] px-2.5 py-0.5 text-[11px] font-bold text-[#346392]">Sekretaris</span>';
                    }

                    return '<span id="akun-role-badge-'.$student->id.'" class="inline-flex items-center rounded-full border border-[#D6CFC0] bg-[#EFE8D8] px-2.5 py-0.5 text-[11px] font-semibold text-[#5C584F]">Siswa</span>';
                })
                ->editColumn('is_active', function (User $student): string {
                    if ($student->is_active) {
                        return '<span id="akun-status-badge-'.$student->id.'" class="inline-flex items-center rounded-full border border-[#C5D6B0] bg-[#EDF3E4] px-2.5 py-0.5 text-[11px] font-bold text-[#4E6330]">Aktif</span>';
                    }

                    return '<span id="akun-status-badge-'.$student->id.'" class="inline-flex items-center rounded-full border border-[#D6CFC0] bg-[#EFE8D8] px-2.5 py-0.5 text-[11px] font-semibold text-[#5C584F]">Nonaktif</span>';
                })
                ->addColumn('action', function (User $student) use ($csrf): string {
                    $id = $student->id;
                    $safeNameJs = e(addslashes($student->name));
                    $csrfInput = '<input type="hidden" name="_token" value="'.e($csrf).'">';

                    $html = '<div class="flex flex-wrap justify-end gap-1.5 text-[11px] font-semibold">';
                    $html .= '<a id="akun-btn-edit-'.$id.'" href="'.e(route('guru-pj.akun.edit', $student)).'" class="rounded-lg border border-[#DDD5C7] bg-white px-2.5 py-1 text-[#1E252B] transition hover:bg-[#FAF5EB]">Edit</a>';

                    if ($student->role === 'sekretaris') {
                        $html .= '<form id="akun-form-revoke-'.$id.'" method="POST" action="'.e(route('guru-pj.akun.revoke-secretary', $student)).'" class="inline">'
                            .$csrfInput.'<input type="hidden" name="_method" value="PATCH">'
                            .'<button id="akun-btn-revoke-'.$id.'" type="submit" class="cursor-pointer rounded-lg border border-[#D6CFC0] bg-[#EFE8D8] px-2.5 py-1 text-[#5C584F] transition hover:bg-[#E5DEC9]">Cabut Sekretaris</button></form>';
                    } elseif ($student->is_active && $student->rombel_id) {
                        $html .= '<form id="akun-form-appoint-'.$id.'" method="POST" action="'.e(route('guru-pj.akun.appoint-secretary', $student)).'" class="inline">'
                            .$csrfInput.'<input type="hidden" name="_method" value="PATCH">'
                            .'<button id="akun-btn-appoint-'.$id.'" type="submit" class="cursor-pointer rounded-lg border border-[#B9D4F1] bg-[#E7F1FC] px-2.5 py-1 text-[#346392] transition hover:bg-[#D5E6FA]">Jadikan Sekretaris</button></form>';
                    }

                    $html .= '<form id="akun-form-reset-password-'.$id.'" method="POST" action="'.e(route('guru-pj.akun.reset-password', $student)).'" class="inline" onsubmit="return confirm(\'Reset kata sandi akun '.$safeNameJs.'?\');">'
                        .$csrfInput.'<input type="hidden" name="_method" value="PATCH">'
                        .'<button id="akun-btn-reset-password-'.$id.'" type="submit" class="cursor-pointer rounded-lg border border-[#DDD5C7] bg-white px-2.5 py-1 text-[#4E565E] transition hover:bg-[#FAF5EB]">Reset Sandi</button></form>';

                    $toggleClass = $student->is_active
                        ? 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628] hover:bg-[#F8D7CA]'
                        : 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330] hover:bg-[#DFECCF]';
                    $toggleLabel = $student->is_active ? 'Nonaktifkan' : 'Aktifkan';

                    $html .= '<form id="akun-form-toggle-status-'.$id.'" method="POST" action="'.e(route('guru-pj.akun.toggle-status', $student)).'" class="inline">'
                        .$csrfInput.'<input type="hidden" name="_method" value="PATCH">'
                        .'<button id="akun-btn-toggle-status-'.$id.'" type="submit" class="cursor-pointer rounded-lg border px-2.5 py-1 transition '.$toggleClass.'">'.$toggleLabel.'</button></form>';

                    $html .= '<form id="akun-form-delete-'.$id.'" method="POST" action="'.e(route('guru-pj.akun.destroy', $student)).'" class="inline" onsubmit="return confirm(\'Hapus akun '.$safeNameJs.'? Hanya berlaku untuk akun tanpa riwayat setoran/infak.\');">'
                        .$csrfInput.'<input type="hidden" name="_method" value="DELETE">'
                        .'<button id="akun-btn-delete-'.$id.'" type="submit" class="cursor-pointer rounded-lg border border-[#F2C2B0] bg-white px-2.5 py-1 text-[#A84628] transition hover:bg-[#FCEAE3]">Hapus</button></form>';

                    $html .= '</div>';

                    return $html;
                })
                ->rawColumns(['checkbox', 'nis', 'name', 'rombel_rayon', 'role', 'is_active', 'action'])
                ->toJson();
        }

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

        $filters = [
            'q' => $search,
            'rombel_id' => $rombelId,
            'rayon_id' => $rayonId,
            'role' => $role,
            'status' => $status,
        ];

        $stats = [
            'total' => $totalStudents,
            'active' => $activeStudents,
            'secretaries' => $secretaryCount,
        ];

        return view('guru-pj.akun.index', compact(
            'rombelsWithoutSecretary',
            'rombels',
            'rayons',
            'filters',
            'stats',
        ));
    }

    public function create(): View
    {
        $rombels = Rombel::query()->orderByDesc('is_active')->orderByDesc('academic_year')->orderBy('name')->get();
        $rayons = Rayon::query()->orderBy('name')->get();

        return view('guru-pj.akun.create', compact('rombels', 'rayons'));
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

        $student = $user->load(['rombel', 'rayon']);
        $rombels = Rombel::query()->orderByDesc('is_active')->orderByDesc('academic_year')->orderBy('name')->get();
        $rayons = Rayon::query()->orderBy('name')->get();

        return view('guru-pj.akun.edit', compact('student', 'rombels', 'rayons'));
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

    private function ensureManageableStudent(User $user): void
    {
        if (! in_array($user->role, ['siswa', 'sekretaris'], true)) {
            abort(403, 'Guru PJ hanya dapat mengelola akun berperan siswa dan sekretaris.');
        }
    }
}
