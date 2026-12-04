<?php

namespace App\Http\Controllers;

use App\Models\Rayon;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class RayonController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            $csrf = csrf_token();
            $query = Rayon::query()
                ->select('rayons.*')
                ->withCount([
                    'users as active_students_count' => fn ($q) => $q
                        ->whereIn('role', ['siswa', 'sekretaris'])
                        ->where('is_active', true),
                ]);

            return DataTables::eloquent($query)
                ->setRowId(fn (Rayon $rayon): string => 'rayon-row-'.$rayon->id)
                ->setRowClass('transition hover:bg-[#FAF5EB]/55')
                ->editColumn('code', fn (Rayon $rayon): string => '<span id="rayon-code-'.$rayon->id.'" class="whitespace-nowrap font-mono text-xs font-bold text-[#346392]">'.e($rayon->code).'</span>')
                ->editColumn('name', fn (Rayon $rayon): string => '<span id="rayon-name-'.$rayon->id.'" class="font-bold text-[#1E252B]">'.e($rayon->name).'</span>')
                ->editColumn('mentor_name', fn (Rayon $rayon): string => '<span id="rayon-mentor-'.$rayon->id.'" class="text-xs text-[#4E565E]">'.e($rayon->mentor_name).'</span>')
                ->editColumn('active_students_count', fn (Rayon $rayon): string => '<span id="rayon-students-count-'.$rayon->id.'" class="tabular-nums whitespace-nowrap text-xs font-bold text-[#1E252B]">'.(int) $rayon->active_students_count.' siswa</span>')
                ->addColumn('action', function (Rayon $rayon) use ($csrf): string {
                    $id = $rayon->id;
                    $safeNameJs = e(addslashes($rayon->name));
                    $csrfInput = '<input type="hidden" name="_token" value="'.e($csrf).'">';

                    return '<div class="flex flex-wrap justify-end gap-1.5 text-[11px] font-semibold">'
                        .'<button id="rayon-btn-edit-'.$id.'" type="button" data-edit-rayon="'.$id.'" data-update-url="'.e(route('guru-pj.rayon.update', $rayon)).'" data-code="'.e($rayon->code).'" data-name="'.e($rayon->name).'" data-mentor-name="'.e($rayon->mentor_name).'" class="cursor-pointer rounded-lg border border-[#DDD5C7] bg-white px-2.5 py-1 text-[#1E252B] transition hover:bg-[#FAF5EB]">Edit</button>'
                        .'<form id="rayon-form-delete-'.$id.'" method="POST" action="'.e(route('guru-pj.rayon.destroy', $rayon)).'" class="inline" onsubmit="return confirm(\'Hapus rayon '.$safeNameJs.'? Hanya berhasil jika tidak direferensikan siswa.\');">'.$csrfInput.'<input type="hidden" name="_method" value="DELETE"><button id="rayon-btn-delete-'.$id.'" type="submit" class="cursor-pointer rounded-lg border border-[#F2C2B0] bg-white px-2.5 py-1 text-[#A84628] transition hover:bg-[#FCEAE3]">Hapus</button></form>'
                        .'</div>';
                })
                ->rawColumns(['code', 'name', 'mentor_name', 'active_students_count', 'action'])
                ->toJson();
        }

        return view('guru-pj.rayon.index');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'code' => mb_strtoupper(trim((string) $request->input('code'))),
            'mentor_name' => trim((string) $request->input('mentor_name')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:50', 'unique:rayons,code'],
            'mentor_name' => ['required', 'string', 'max:120'],
        ], [
            'name.required' => 'Nama rayon wajib diisi.',
            'code.required' => 'Kode rayon wajib diisi.',
            'code.unique' => 'Kode rayon sudah digunakan.',
            'mentor_name.required' => 'Nama pembina rayon wajib diisi.',
        ]);

        $rayon = Rayon::create($validated);

        return redirect()->route('guru-pj.rayon.index')
            ->with('success', "Rayon {$rayon->name} ({$rayon->code}) berhasil ditambahkan.");
    }

    public function update(Request $request, Rayon $rayon): RedirectResponse
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'code' => mb_strtoupper(trim((string) $request->input('code'))),
            'mentor_name' => trim((string) $request->input('mentor_name')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:50', Rule::unique('rayons', 'code')->ignore($rayon->id)],
            'mentor_name' => ['required', 'string', 'max:120'],
        ], [
            'name.required' => 'Nama rayon wajib diisi.',
            'code.required' => 'Kode rayon wajib diisi.',
            'code.unique' => 'Kode rayon sudah digunakan.',
            'mentor_name.required' => 'Nama pembina rayon wajib diisi.',
        ]);

        $rayon->update($validated);

        return redirect()->route('guru-pj.rayon.index')
            ->with('success', "Data rayon {$rayon->name} ({$rayon->code}) berhasil diperbarui.");
    }

    public function destroy(Rayon $rayon): RedirectResponse
    {
        if (User::withTrashed()->where('rayon_id', $rayon->id)->exists()) {
            return back()->with(
                'error',
                "Rayon {$rayon->name} tidak dapat dihapus karena masih direferensikan oleh akun siswa."
            );
        }

        $rayon->delete();

        return redirect()->route('guru-pj.rayon.index')
            ->with('success', "Rayon {$rayon->name} ({$rayon->code}) berhasil dihapus.");
    }
}
