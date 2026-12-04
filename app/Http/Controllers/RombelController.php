<?php

namespace App\Http\Controllers;

use App\Models\Rombel;
use App\Models\User;
use App\Services\MasterData\AcademicTransitionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class RombelController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $academicYear = trim((string) $request->query('academic_year', ''));
        $gradeLevel = $request->query('grade_level');
        $status = $request->query('status');

        $query = Rombel::query()
            ->select('rombels.*')
            ->withCount([
                'users as active_students_count' => fn ($q) => $q
                    ->whereIn('role', ['siswa', 'sekretaris'])
                    ->where('is_active', true),
            ])
            ->with([
                'users' => fn ($q) => $q
                    ->where('role', 'sekretaris')
                    ->where('is_active', true),
            ])
            ->when($academicYear !== '', fn ($q) => $q->where('academic_year', $academicYear))
            ->when(in_array((string) $gradeLevel, ['10', '11', '12'], true), fn ($q) => $q->where('grade_level', (int) $gradeLevel))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false));

        if ($request->ajax()) {
            $csrf = csrf_token();

            return DataTables::eloquent($query)
                ->setRowId(fn (Rombel $rombel): string => 'rombel-row-'.$rombel->id)
                ->setRowClass('align-top transition hover:bg-[#FAF5EB]/55')
                ->editColumn('name', fn (Rombel $rombel): string => '<span id="rombel-name-'.$rombel->id.'" class="font-bold text-[#1E252B]">'.e($rombel->name).'</span>')
                ->editColumn('academic_year', fn (Rombel $rombel): string => '<span id="rombel-year-'.$rombel->id.'" class="tabular-nums whitespace-nowrap text-xs font-semibold text-[#4E565E]">'.e($rombel->academic_year).'</span>')
                ->editColumn('grade_level', fn (Rombel $rombel): string => '<span id="rombel-grade-'.$rombel->id.'" class="tabular-nums whitespace-nowrap text-xs text-[#4E565E]">Kelas '.(int) $rombel->grade_level.'</span>')
                ->editColumn('active_students_count', fn (Rombel $rombel): string => '<span id="rombel-students-count-'.$rombel->id.'" class="tabular-nums whitespace-nowrap text-xs font-bold text-[#1E252B]">'.(int) $rombel->active_students_count.' siswa</span>')
                ->addColumn('secretary', function (Rombel $rombel): string {
                    $secretary = $rombel->users->first();
                    if ($secretary) {
                        return '<span id="rombel-secretary-'.$rombel->id.'" class="inline-flex items-center rounded-full border border-[#B9D4F1] bg-[#E7F1FC] px-2.5 py-0.5 text-xs font-semibold text-[#346392]">'.e($secretary->name).'</span>';
                    }
                    if ($rombel->active_students_count > 0) {
                        return '<span id="rombel-secretary-'.$rombel->id.'" class="inline-flex items-center rounded-full border border-[#F2C2B0] bg-[#FCEAE3] px-2.5 py-0.5 text-xs font-semibold text-[#A84628]">Belum ada</span>';
                    }

                    return '<span id="rombel-secretary-'.$rombel->id.'" class="text-xs text-[#7C7A72]">&mdash;</span>';
                })
                ->editColumn('is_active', function (Rombel $rombel): string {
                    if ($rombel->is_active) {
                        return '<span id="rombel-status-'.$rombel->id.'" class="inline-flex rounded-full border border-[#C5D6B0] bg-[#EDF3E4] px-2.5 py-0.5 text-[11px] font-bold text-[#4E6330]">Aktif</span>';
                    }

                    return '<span id="rombel-status-'.$rombel->id.'" class="inline-flex rounded-full border border-[#D6CFC0] bg-[#EFE8D8] px-2.5 py-0.5 text-[11px] font-semibold text-[#5C584F]">Nonaktif</span>';
                })
                ->addColumn('action', function (Rombel $rombel) use ($csrf): string {
                    $id = $rombel->id;
                    $csrfInput = '<input type="hidden" name="_token" value="'.e($csrf).'">';
                    $safeNameJs = e(addslashes($rombel->name));
                    $toggleClass = $rombel->is_active
                        ? 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628] hover:bg-[#F8D7CA]'
                        : 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330] hover:bg-[#DFECCF]';
                    $toggleLabel = $rombel->is_active ? 'Nonaktifkan' : 'Aktifkan';

                    return '<div class="flex flex-wrap justify-end gap-1.5 text-[11px] font-semibold">'
                        .'<button id="rombel-btn-edit-'.$id.'" type="button" data-edit-rombel="'.$id.'" data-update-url="'.e(route('guru-pj.rombel.update', $rombel)).'" data-name="'.e($rombel->name).'" data-academic-year="'.e($rombel->academic_year).'" data-grade-level="'.(int) $rombel->grade_level.'" class="cursor-pointer rounded-lg border border-[#DDD5C7] bg-white px-2.5 py-1 text-[#1E252B] transition hover:bg-[#FAF5EB]">Edit</button>'
                        .'<form id="rombel-form-toggle-'.$id.'" method="POST" action="'.e(route('guru-pj.rombel.toggle-status', $rombel)).'" class="inline">'.$csrfInput.'<input type="hidden" name="_method" value="PATCH"><button id="rombel-btn-toggle-'.$id.'" type="submit" class="cursor-pointer rounded-lg border px-2.5 py-1 transition '.$toggleClass.'">'.$toggleLabel.'</button></form>'
                        .'<form id="rombel-form-delete-'.$id.'" method="POST" action="'.e(route('guru-pj.rombel.destroy', $rombel)).'" class="inline" onsubmit="return confirm(\'Hapus rombel '.$safeNameJs.'? Hanya berhasil jika belum pernah dipakai siswa atau setoran.\');">'.$csrfInput.'<input type="hidden" name="_method" value="DELETE"><button id="rombel-btn-delete-'.$id.'" type="submit" class="cursor-pointer rounded-lg border border-[#F2C2B0] bg-white px-2.5 py-1 text-[#A84628] transition hover:bg-[#FCEAE3]">Hapus</button></form>'
                        .'</div>';
                })
                ->rawColumns(['name', 'academic_year', 'grade_level', 'active_students_count', 'secretary', 'is_active', 'action'])
                ->toJson();
        }

        $academicYears = Rombel::query()
            ->select('academic_year')
            ->distinct()
            ->orderByDesc('academic_year')
            ->pluck('academic_year');

        $filters = [
            'academic_year' => $academicYear,
            'grade_level' => $gradeLevel,
            'status' => $status,
        ];

        return view('guru-pj.rombel.index', compact('academicYears', 'filters'));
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

        return view('guru-pj.rombel.bulk-move', compact(
            'allRombels',
            'activeTargetRombels',
            'students',
            'sourceRombelId',
        ));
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
