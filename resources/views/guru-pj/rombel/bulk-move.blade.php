@extends('layouts.app')

@section('title', 'Pindah Rombel Massal — Pagi Berbagi')

@section('nav_links')
    <a id="bulk-move-nav-verifikasi" href="{{ route('guru-pj.verifikasi.index') }}" class="text-white/85 transition hover:text-white">Verifikasi Setoran</a>
    <a id="bulk-move-nav-akun" href="{{ route('guru-pj.akun.index') }}" class="text-white/85 transition hover:text-white">Kelola Akun</a>
    <a id="bulk-move-nav-rombel" href="{{ route('guru-pj.rombel.index') }}" class="border-b-2 border-white pb-1 font-semibold text-white">Rombel &amp; Rayon</a>
@endsection

@section('hero_eyebrow', 'TRANSISI TAHUN AJARAN')
@section('hero_title', 'Pindah Rombel Massal')
@section('hero_subtitle', 'Pindahkan siswa aktif terpilih dari rombel lama ke rombel tujuan berstatus aktif dalam satu transaksi.')

@section('hero_actions')
    <a id="bulk-move-btn-back" href="{{ route('guru-pj.rombel.index') }}" class="inline-flex items-center gap-1.5 rounded-full bg-white px-5 py-2.5 text-sm font-bold text-[#1E252B] shadow-xs transition hover:bg-[#FAF5EB]">
        <span aria-hidden="true">&larr;</span>
        <span>Kembali ke Rombel</span>
    </a>
@endsection

@section('content')
    <div id="bulk-move-container" class="space-y-6">
        <div id="bulk-move-info-banner" class="rounded-2xl border border-[#B9D4F1] bg-[#E7F1FC] px-5 py-4 text-xs leading-relaxed text-[#346392]">
            <strong>Aturan Sekretaris Saat Pindah Rombel:</strong> Apabila akun yang ber-peran <strong>Sekretaris</strong> ikut dipindahkan ke rombel baru, perannya otomatis diturunkan kembali menjadi <strong>Siswa</strong> agar Guru PJ dapat menunjuk sekretaris baru di rombel tujuan.
        </div>

        @if ($errors->any())
            <div id="bulk-move-errors" class="rounded-2xl border border-[#F2C2B0] bg-[#FCEAE3] px-5 py-4 text-xs font-medium text-[#A84628]" role="alert">
                <ul class="list-disc space-y-1 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Filter Rombel Asal --}}
        <section id="bulk-move-filter-section" class="pb-dashboard-card p-5 sm:p-6">
            <form id="bulk-move-filter-form" method="GET" action="{{ route('guru-pj.rombel.bulk-move.form') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="flex-1">
                    <label for="source_rombel_id" class="block text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">
                        Filter Rombel Asal Siswa
                    </label>
                    <select id="source_rombel_id" name="source_rombel_id" class="mt-1.5 w-full rounded-xl border border-[#DDD5C7] bg-white px-3.5 py-2.5 text-sm text-[#1E252B]">
                        <option value="">Tampilkan Semua Siswa Aktif</option>
                        @foreach ($allRombels as $rombel)
                            <option value="{{ $rombel->id }}" @selected((string) $sourceRombelId === (string) $rombel->id)>
                                {{ $rombel->name }} ({{ $rombel->academic_year }}){{ $rombel->is_active ? '' : ' [Nonaktif]' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <button id="bulk-move-filter-submit" type="submit" class="cursor-pointer rounded-full bg-[#232F3A] px-5 py-2.5 text-xs font-bold text-white transition hover:bg-[#161F27]">
                    Tampilkan Siswa
                </button>
            </form>
        </section>

        {{-- Form Eksekusi Pindah Rombel Massal --}}
        <section id="bulk-move-form-section" class="pb-notebook-card overflow-hidden">
            <form id="bulk-move-form" method="POST" action="{{ route('guru-pj.rombel.bulk-move') }}">
                @csrf

                <div class="flex flex-col justify-between gap-4 border-b border-[#DDD5C7] bg-[#FAF3E5] px-6 py-5 sm:flex-row sm:items-end">
                    <div class="flex-1">
                        <label for="target_rombel_id" class="block text-xs font-bold text-[#1E252B]">
                            Rombel Tujuan (Hanya Rombel Aktif)
                        </label>
                        <select id="target_rombel_id" name="target_rombel_id" required class="mt-1.5 w-full max-w-md rounded-xl border border-[#DDD5C7] bg-white px-3.5 py-2.5 text-sm text-[#1E252B]">
                            <option value="">-- Pilih Rombel Tujuan Aktif --</option>
                            @foreach ($activeTargetRombels as $target)
                                <option value="{{ $target->id }}" @selected((string) old('target_rombel_id') === (string) $target->id)>
                                    {{ $target->name }} ({{ $target->academic_year }}) — Kelas {{ $target->grade_level }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <button id="bulk-move-submit" type="submit" class="cursor-pointer rounded-full bg-[#E87B5A] px-6 py-2.5 text-sm font-bold text-white transition hover:bg-[#D66A4A]">
                        Pindahkan Siswa Terpilih &rarr;
                    </button>
                </div>

                <div class="overflow-x-auto px-6 py-4">
                    <table id="bulk-move-table" class="w-full border-collapse text-left">
                        <thead id="bulk-move-table-head">
                            <tr id="bulk-move-table-head-row" class="border-b border-[#DDD5C7] text-[11px] font-semibold uppercase tracking-[0.06em] text-[#7C7A72]">
                                <th class="w-10 py-3 pr-3">
                                    <input type="checkbox" id="bulk-move-select-all" class="h-4 w-4 rounded border-[#DDD5C7] text-[#E87B5A] focus:ring-[#E87B5A]" aria-label="Pilih semua siswa">
                                </th>
                                <th class="py-3 pr-4">NIS</th>
                                <th class="py-3 pr-4">Nama Siswa</th>
                                <th class="py-3 pr-4">Rombel Saat Ini</th>
                                <th class="py-3 pr-4">Rayon</th>
                                <th class="py-3">Peran</th>
                            </tr>
                        </thead>
                        <tbody id="bulk-move-table-body" class="divide-y divide-[#DDD5C7] text-sm">
                            @forelse ($students as $student)
                                <tr id="bulk-move-row-{{ $student->id }}" class="transition hover:bg-[#FAF5EB]/60">
                                    <td class="py-3.5 pr-3">
                                        <input
                                            id="bulk-move-checkbox-{{ $student->id }}"
                                            type="checkbox"
                                            name="user_ids[]"
                                            value="{{ $student->id }}"
                                            class="bulk-move-checkbox h-4 w-4 rounded border-[#DDD5C7] text-[#E87B5A] focus:ring-[#E87B5A]"
                                        >
                                    </td>
                                    <td id="bulk-move-nis-{{ $student->id }}" class="tabular-nums py-3.5 pr-4 font-mono text-xs font-bold text-[#1E252B]">
                                        {{ $student->nis ?? '-' }}
                                    </td>
                                    <td id="bulk-move-name-{{ $student->id }}" class="py-3.5 pr-4 font-bold text-[#1E252B]">
                                        {{ $student->name }}
                                    </td>
                                    <td id="bulk-move-rombel-{{ $student->id }}" class="py-3.5 pr-4 text-xs text-[#4E565E]">
                                        {{ $student->rombel ? "{$student->rombel->name} ({$student->rombel->academic_year})" : 'Belum ada rombel' }}
                                    </td>
                                    <td id="bulk-move-rayon-{{ $student->id }}" class="py-3.5 pr-4 text-xs text-[#7C7A72]">
                                        {{ $student->rayon?->name ?? '-' }}
                                    </td>
                                    <td class="py-3.5">
                                        @if ($student->role === 'sekretaris')
                                            <span id="bulk-move-role-{{ $student->id }}" class="inline-flex rounded-full border border-[#B9D4F1] bg-[#E7F1FC] px-2.5 py-0.5 text-[11px] font-bold text-[#346392]">
                                                Sekretaris
                                            </span>
                                        @else
                                            <span id="bulk-move-role-{{ $student->id }}" class="inline-flex rounded-full border border-[#D6CFC0] bg-[#EFE8D8] px-2.5 py-0.5 text-[11px] font-semibold text-[#5C584F]">
                                                Siswa
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr id="bulk-move-table-empty-row">
                                    <td colspan="6" class="py-10 text-center text-sm text-[#7C7A72]">
                                        Tidak ada siswa aktif pada filter rombel asal ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </form>
        </section>
    </div>
@endsection

@push('scripts')
<script>
    const selectAll = document.getElementById('bulk-move-select-all');
    const boxes = Array.from(document.querySelectorAll('.bulk-move-checkbox'));

    if (selectAll) {
        selectAll.addEventListener('change', () => {
            boxes.forEach((box) => { box.checked = selectAll.checked; });
        });
    }
</script>
@endpush
