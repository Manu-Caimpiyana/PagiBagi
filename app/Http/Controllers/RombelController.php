<?php

namespace App\Http\Controllers;

use App\Models\Rombel;
use App\Models\User;
use App\Services\MasterData\AcademicTransitionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RombelController extends Controller
{
    public function index(Request $request): View
    {
        $academicYear = trim((string) $request->query('academic_year', ''));
        $gradeLevel = $request->query('grade_level');
        $status = $request->query('status');

        $rombels = Rombel::query()
            ->withCount([
                'users as active_students_count' => fn ($query) => $query
                    ->whereIn('role', ['siswa', 'sekretaris'])
                    ->where('is_active', true),
            ])
            ->with([
                'users' => fn ($query) => $query
                    ->where('role', 'sekretaris')
                    ->where('is_active', true),
            ])
            ->when($academicYear !== '', fn ($query) => $query->where('academic_year', $academicYear))
            ->when(in_array((string) $gradeLevel, ['10', '11', '12'], true), fn ($query) => $query->where('grade_level', (int) $gradeLevel))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderByDesc('is_active')
            ->orderByDesc('academic_year')
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        $academicYears = Rombel::query()
            ->select('academic_year')
            ->distinct()
            ->orderByDesc('academic_year')
            ->pluck('academic_year');

        return view('guru-pj.rombel.index', [
            'rombels' => $rombels,
            'academicYears' => $academicYears,
            'filters' => [
                'academic_year' => $academicYear,
                'grade_level' => $gradeLevel,
                'status' => $status,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'academic_year' => trim((string) $request->input('academic_year')),
        ]);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('rombels', 'name')->where('academic_year', $request->input('academic_year')),
            ],
            'academic_year' => ['required', 'string', 'max:20', 'regex:/^\d{4}\/\d{4}$/'],
            'grade_level' => ['required', 'integer', 'in:10,11,12'],
        ], [
            'name.required' => 'Nama rombel wajib diisi.',
            'name.unique' => 'Nama rombel tersebut sudah terdaftar pada tahun ajaran yang sama.',
            'academic_year.required' => 'Tahun ajaran wajib diisi.',
            'academic_year.regex' => 'Format tahun ajaran harus YYYY/YYYY (contoh: 2026/2027).',
            'grade_level.required' => 'Tingkat kelas wajib dipilih.',
            'grade_level.in' => 'Tingkat kelas harus 10, 11, atau 12.',
        ]);

        $rombel = Rombel::create([
            'name' => $validated['name'],
            'academic_year' => $validated['academic_year'],
            'grade_level' => (int) $validated['grade_level'],
            'is_active' => true,
        ]);

        return redirect()->route('guru-pj.rombel.index')
            ->with('success', "Rombel {$rombel->name} ({$rombel->academic_year}) berhasil ditambahkan.");
    }

    public function update(Request $request, Rombel $rombel): RedirectResponse
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'academic_year' => trim((string) $request->input('academic_year')),
        ]);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('rombels', 'name')
                    ->where('academic_year', $request->input('academic_year'))
                    ->ignore($rombel->id),
            ],
            'academic_year' => ['required', 'string', 'max:20', 'regex:/^\d{4}\/\d{4}$/'],
            'grade_level' => ['required', 'integer', 'in:10,11,12'],
        ], [
            'name.required' => 'Nama rombel wajib diisi.',
            'name.unique' => 'Nama rombel tersebut sudah terdaftar pada tahun ajaran yang sama.',
            'academic_year.required' => 'Tahun ajaran wajib diisi.',
            'academic_year.regex' => 'Format tahun ajaran harus YYYY/YYYY (contoh: 2026/2027).',
            'grade_level.required' => 'Tingkat kelas wajib dipilih.',
            'grade_level.in' => 'Tingkat kelas harus 10, 11, atau 12.',
        ]);

        $rombel->update([
            'name' => $validated['name'],
            'academic_year' => $validated['academic_year'],
            'grade_level' => (int) $validated['grade_level'],
        ]);

        return redirect()->route('guru-pj.rombel.index')
            ->with('success', "Data rombel {$rombel->name} ({$rombel->academic_year}) berhasil diperbarui.");
    }

    public function toggleStatus(Rombel $rombel, AcademicTransitionService $transitionService): RedirectResponse
    {
        if ($rombel->is_active) {
            if (! $transitionService->canDeactivateRombel($rombel)) {
                return back()->with(
                    'error',
                    "Rombel {$rombel->name} tidak dapat dinonaktifkan karena masih memiliki siswa aktif. Pindahkan siswa atau nonaktifkan siswa terlebih dahulu."
                );
            }

            $rombel->update(['is_active' => false]);

            return back()->with('success', "Rombel {$rombel->name} ({$rombel->academic_year}) berhasil dinonaktifkan.");
        }

        $rombel->update(['is_active' => true]);

        return back()->with('success', "Rombel {$rombel->name} ({$rombel->academic_year}) berhasil diaktifkan kembali.");
    }

    public function destroy(Rombel $rombel): RedirectResponse
    {
        $hasUsers = User::withTrashed()->where('rombel_id', $rombel->id)->exists();
        $hasSubmissions = $rombel->collectionSubmissions()->exists();

        if ($hasUsers || $hasSubmissions) {
            return back()->with(
                'error',
                "Rombel {$rombel->name} tidak dapat dihapus karena masih direferensikan oleh data siswa atau riwayat setoran. Gunakan fitur Nonaktifkan."
            );
        }

        $rombel->delete();

        return redirect()->route('guru-pj.rombel.index')
            ->with('success', "Rombel {$rombel->name} ({$rombel->academic_year}) berhasil dihapus.");
    }

    public function bulkMoveForm(Request $request): View
    {
        $sourceRombelId = $request->query('source_rombel_id');

        $allRombels = Rombel::query()
            ->orderByDesc('is_active')
            ->orderByDesc('academic_year')
            ->orderBy('name')
            ->get();

        $activeTargetRombels = $allRombels->where('is_active', true)->values();

        $students = User::query()
            ->with(['rombel', 'rayon'])
            ->whereIn('role', ['siswa', 'sekretaris'])
            ->where('is_active', true)
            ->when($sourceRombelId !== null && $sourceRombelId !== '', fn ($query) => $query->where('rombel_id', (int) $sourceRombelId))
            ->orderBy('name')
            ->get();

        return view('guru-pj.rombel.bulk-move', [
            'allRombels' => $allRombels,
            'activeTargetRombels' => $activeTargetRombels,
            'students' => $students,
            'sourceRombelId' => $sourceRombelId,
        ]);
    }

    public function bulkMove(Request $request, AcademicTransitionService $transitionService): RedirectResponse
    {
        $validated = $request->validate([
            'target_rombel_id' => [
                'required',
                'integer',
                Rule::exists('rombels', 'id')->where('is_active', true),
            ],
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['required', 'integer', 'exists:users,id'],
        ], [
            'target_rombel_id.required' => 'Rombel tujuan wajib dipilih.',
            'target_rombel_id.exists' => 'Rombel tujuan harus berstatus aktif.',
            'user_ids.required' => 'Pilih minimal satu siswa untuk dipindahkan.',
            'user_ids.min' => 'Pilih minimal satu siswa untuk dipindahkan.',
        ]);

        $movedCount = $transitionService->moveStudentsToRombel(
            $validated['user_ids'],
            (int) $validated['target_rombel_id']
        );

        $targetRombel = Rombel::find($validated['target_rombel_id']);

        return redirect()->route('guru-pj.rombel.index')
            ->with('success', "{$movedCount} siswa berhasil dipindahkan ke rombel {$targetRombel?->name} ({$targetRombel?->academic_year}). Sekretaris yang ikut dipindah otomatis kembali menjadi siswa.");
    }
}
