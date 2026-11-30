<?php

namespace App\Http\Controllers;

use App\Models\Rayon;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RayonController extends Controller
{
    public function index(): View
    {
        $rayons = Rayon::query()
            ->withCount([
                'users as active_students_count' => fn ($query) => $query
                    ->whereIn('role', ['siswa', 'sekretaris'])
                    ->where('is_active', true),
            ])
            ->orderBy('name')
            ->get();

        return view('guru-pj.rayon.index', [
            'rayons' => $rayons,
        ]);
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
