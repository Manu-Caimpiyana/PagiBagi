@extends('layouts.app')

@section('title', 'Kelola Akun Siswa & Sekretaris — Pagi Berbagi')

@section('nav_links')
    <a id="akun-nav-verifikasi" href="{{ route('guru-pj.verifikasi.index') }}" class="text-white/85 transition hover:text-white">Verifikasi Setoran</a>
    <a id="akun-nav-akun" href="{{ route('guru-pj.akun.index') }}" class="border-b-2 border-white pb-1 font-semibold text-white">Kelola Akun</a>
    <a id="akun-nav-rombel" href="{{ route('guru-pj.rombel.index') }}" class="text-white/85 transition hover:text-white">Rombel &amp; Rayon</a>
    <span id="akun-nav-pengeluaran" class="cursor-default text-white/75" title="Hadir di US-16">Pengeluaran</span>
    <span id="akun-nav-campaign" class="cursor-default text-white/75" title="Hadir di US-19">Campaign</span>
@endsection

@section('hero_eyebrow', 'MANAJEMEN AKUN')
@section('hero_title', 'Daftar Akun Siswa & Sekretaris')
@section('hero_subtitle')
    <span id="akun-stats-total" class="tabular-nums">{{ $stats['total'] }} Total Akun</span>
    &middot; <span id="akun-stats-active" class="tabular-nums">{{ $stats['active'] }} Aktif</span>
    &middot; <span id="akun-stats-secretaries" class="tabular-nums">{{ $stats['secretaries'] }} Sekretaris Rombel</span>
@endsection

@section('hero_actions')
    <a id="akun-btn-import" href="{{ route('guru-pj.akun.import.form') }}" class="inline-flex items-center gap-2 rounded-full border border-[#E5DEC9] bg-white px-5 py-2.5 text-sm font-bold text-[#1E252B] shadow-xs transition hover:bg-[#FAF5EB]">
        <span>Impor Excel</span>
    </a>
    <a id="akun-btn-create" href="{{ route('guru-pj.akun.create') }}" class="inline-flex items-center gap-2 rounded-full bg-[#E87B5A] px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-[#D66A4A]">
        <span>+ Tambah Siswa</span>
    </a>
@endsection

@section('content')
    <div id="akun-container" class="space-y-6">
        {{-- Banner Peringatan Rombel Aktif Tanpa Sekretaris --}}
        @if ($rombelsWithoutSecretary->isNotEmpty())
            <section id="akun-no-secretary-alert" class="rounded-2xl border border-[#F2C2B0] bg-[#FCEAE3] px-5 py-4 text-[#A84628]" role="alert">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#E87B5A] text-xs font-bold text-white">!</span>
                    <div>
                        <h2 id="akun-no-secretary-heading" class="text-sm font-extrabold">
                            {{ $rombelsWithoutSecretary->count() }} Rombel Belum Memiliki Sekretaris Aktif
                        </h2>
                        <p id="akun-no-secretary-desc" class="mt-1 text-xs leading-relaxed">
                            Setiap rombel dengan siswa aktif perlu memiliki satu sekretaris agar setoran Jumat dapat dicatat. Rombel yang belum memiliki sekretaris:
                        </p>
                        <div id="akun-no-secretary-links" class="mt-2.5 flex flex-wrap gap-2">
                            @foreach ($rombelsWithoutSecretary as $rombelWarn)
                                <a
                                    id="akun-no-secretary-rombel-{{ $rombelWarn->id }}"
                                    href="{{ route('guru-pj.akun.index', ['rombel_id' => $rombelWarn->id]) }}"
                                    class="inline-flex items-center rounded-full border border-[#F2C2B0] bg-white px-3 py-1 text-xs font-bold text-[#A84628] transition hover:bg-[#FAF5EB]"
                                >
                                    {{ $rombelWarn->name }} ({{ $rombelWarn->academic_year }})
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- Kartu Kredensial Sekali Tampil (Satuan / Reset / Impor) --}}
        @include('guru-pj.akun.partials.credential-banner', ['hasImportCredentials' => $hasImportCredentials])

        {{-- Filter & Pencarian --}}
        <section id="akun-filter-section" class="pb-dashboard-card p-5 sm:p-6">
            <form id="akun-filter-form" method="GET" action="{{ route('guru-pj.akun.index') }}" class="grid gap-3 md:grid-cols-12 md:items-end">
                <div class="md:col-span-4">
                    <label for="q" class="block text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">
                        Cari NIS atau Nama
                    </label>
                    <input
                        id="q"
                        name="q"
                        type="text"
                        value="{{ $filters['q'] }}"
                        placeholder="Ketik NIS atau nama siswa..."
                        class="mt-1.5 w-full rounded-xl border border-[#DDD5C7] bg-white px-3.5 py-2.5 text-sm text-[#1E252B] placeholder-[#9B968C] focus:border-[#5A90C2] focus:outline-none"
                    >
                </div>

                <div class="md:col-span-2">
                    <label for="rombel_id" class="block text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">
                        Rombel
                    </label>
                    <select id="rombel_id" name="rombel_id" class="mt-1.5 w-full rounded-xl border border-[#DDD5C7] bg-white px-3 py-2.5 text-sm text-[#1E252B] focus:border-[#5A90C2] focus:outline-none">
                        <option value="">Semua Rombel</option>
                        @foreach ($rombels as $rombel)
                            <option value="{{ $rombel->id }}" @selected((string) $filters['rombel_id'] === (string) $rombel->id)>
                                {{ $rombel->name }} ({{ $rombel->academic_year }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label for="rayon_id" class="block text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">
                        Rayon
                    </label>
                    <select id="rayon_id" name="rayon_id" class="mt-1.5 w-full rounded-xl border border-[#DDD5C7] bg-white px-3 py-2.5 text-sm text-[#1E252B] focus:border-[#5A90C2] focus:outline-none">
                        <option value="">Semua Rayon</option>
                        @foreach ($rayons as $rayon)
                            <option value="{{ $rayon->id }}" @selected((string) $filters['rayon_id'] === (string) $rayon->id)>
                                {{ $rayon->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label for="role" class="block text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">
                        Peran
                    </label>
                    <select id="role" name="role" class="mt-1.5 w-full rounded-xl border border-[#DDD5C7] bg-white px-3 py-2.5 text-sm text-[#1E252B] focus:border-[#5A90C2] focus:outline-none">
                        <option value="">Semua Peran</option>
                        <option value="siswa" @selected($filters['role'] === 'siswa')>Siswa</option>
                        <option value="sekretaris" @selected($filters['role'] === 'sekretaris')>Sekretaris</option>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label for="status" class="block text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">
                        Status
                    </label>
                    <select id="status" name="status" class="mt-1.5 w-full rounded-xl border border-[#DDD5C7] bg-white px-3 py-2.5 text-sm text-[#1E252B] focus:border-[#5A90C2] focus:outline-none">
                        <option value="">Semua Status</option>
                        <option value="active" @selected($filters['status'] === 'active')>Aktif</option>
                        <option value="inactive" @selected($filters['status'] === 'inactive')>Nonaktif</option>
                    </select>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 md:col-span-12">
                    <button id="akun-filter-submit" type="submit" class="cursor-pointer rounded-full bg-[#232F3A] px-5 py-2 text-xs font-bold text-white transition hover:bg-[#161F27]">
                        Terapkan Filter
                    </button>
                    @if ($filters['q'] !== '' || $filters['rombel_id'] || $filters['rayon_id'] || $filters['role'] || $filters['status'])
                        <a id="akun-filter-reset" href="{{ route('guru-pj.akun.index') }}" class="rounded-full border border-[#DDD5C7] bg-[#FAF5EB] px-4 py-2 text-xs font-semibold text-[#4E565E] transition hover:bg-[#EFE8D8]">
                            Reset Filter
                        </a>
                    @endif
                </div>
            </form>
        </section>

        {{-- Daftar Akun Siswa & Sekretaris (Tabel Editorial + Aksi Massal) --}}
        <section id="akun-list-section" class="pb-dashboard-card overflow-hidden">
            {{-- Form terpisah untuk aksi massal menggunakan HTML5 form="bulk-status-form" --}}
            <form id="bulk-status-form" method="POST" action="{{ route('guru-pj.akun.bulk-status') }}" class="hidden">
                @csrf
                @method('PATCH')
                <input type="hidden" name="action" id="bulk-action-input" value="">
            </form>

            <div id="bulk-toolbar" class="hidden flex-wrap items-center justify-between gap-3 border-b border-[#B9D4F1] bg-[#E7F1FC] px-6 py-3.5">
                <p id="akun-bulk-selected-text" class="text-xs font-bold text-[#346392]">
                    <span id="bulk-selected-count" class="tabular-nums">0</span> akun siswa terpilih
                </p>
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        id="akun-bulk-btn-activate"
                        type="button"
                        data-bulk-submit="activate"
                        class="cursor-pointer rounded-full border border-[#C5D6B0] bg-[#EDF3E4] px-4 py-1.5 text-xs font-bold text-[#4E6330] transition hover:bg-[#DFECCF]"
                    >
                        Aktifkan Terpilih
                    </button>
                    <button
                        id="akun-bulk-btn-deactivate"
                        type="button"
                        data-bulk-submit="deactivate"
                        class="cursor-pointer rounded-full border border-[#F2C2B0] bg-[#FCEAE3] px-4 py-1.5 text-xs font-bold text-[#A84628] transition hover:bg-[#F8D7CA]"
                    >
                        Nonaktifkan Terpilih
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto px-6 py-4">
                <table id="akun-table" class="w-full border-collapse text-left">
                    <thead id="akun-table-head">
                        <tr id="akun-table-head-row" class="border-b border-[#DDD5C7] text-[11px] font-semibold uppercase tracking-[0.06em] text-[#7C7A72]">
                            <th class="w-10 py-3 pr-3">
                                <input type="checkbox" id="select-all-students" class="h-4 w-4 rounded border-[#DDD5C7] text-[#E87B5A] focus:ring-[#E87B5A]" aria-label="Pilih semua siswa">
                            </th>
                            <th class="py-3 pr-4">NIS</th>
                            <th class="py-3 pr-4">Nama Siswa</th>
                            <th class="py-3 pr-4">Rombel &amp; Rayon</th>
                            <th class="py-3 pr-4">Peran</th>
                            <th class="py-3 pr-4">Status</th>
                            <th class="py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="akun-table-body" class="divide-y divide-[#DDD5C7] text-sm">
                        @forelse ($students as $student)
                            <tr id="akun-row-{{ $student->id }}" class="align-top transition hover:bg-[#FAF5EB]/55">
                                <td class="py-4 pr-3">
                                    <input
                                        id="akun-checkbox-{{ $student->id }}"
                                        type="checkbox"
                                        form="bulk-status-form"
                                        name="user_ids[]"
                                        value="{{ $student->id }}"
                                        class="student-row-checkbox h-4 w-4 rounded border-[#DDD5C7] text-[#E87B5A] focus:ring-[#E87B5A]"
                                        aria-label="Pilih {{ $student->name }}"
                                    >
                                </td>
                                <td id="akun-nis-{{ $student->id }}" class="tabular-nums whitespace-nowrap py-4 pr-4 font-mono text-xs font-bold text-[#1E252B]">
                                    {{ $student->nis ?? '-' }}
                                </td>
                                <td class="py-4 pr-4">
                                    <p id="akun-name-{{ $student->id }}" class="font-bold text-[#1E252B]">{{ $student->name }}</p>
                                    @if ($student->must_change_password)
                                        <span id="akun-must-change-{{ $student->id }}" class="mt-1 inline-block text-[11px] font-medium text-[#4A80B0]">
                                            Belum ganti sandi awal
                                        </span>
                                    @endif
                                </td>
                                <td class="py-4 pr-4 text-xs text-[#4E565E]">
                                    <p id="akun-rombel-{{ $student->id }}" class="font-semibold text-[#1E252B]">
                                        {{ $student->rombel ? "{$student->rombel->name} ({$student->rombel->academic_year})" : 'Belum ada rombel' }}
                                    </p>
                                    <p id="akun-rayon-{{ $student->id }}" class="mt-0.5 text-[#7C7A72]">
                                        Rayon: {{ $student->rayon?->name ?? '-' }}
                                    </p>
                                </td>
                                <td class="whitespace-nowrap py-4 pr-4">
                                    @if ($student->role === 'sekretaris')
                                        <span id="akun-role-badge-{{ $student->id }}" class="inline-flex items-center rounded-full border border-[#B9D4F1] bg-[#E7F1FC] px-2.5 py-0.5 text-[11px] font-bold text-[#346392]">
                                            Sekretaris
                                        </span>
                                    @else
                                        <span id="akun-role-badge-{{ $student->id }}" class="inline-flex items-center rounded-full border border-[#D6CFC0] bg-[#EFE8D8] px-2.5 py-0.5 text-[11px] font-semibold text-[#5C584F]">
                                            Siswa
                                        </span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap py-4 pr-4">
                                    @if ($student->is_active)
                                        <span id="akun-status-badge-{{ $student->id }}" class="inline-flex items-center rounded-full border border-[#C5D6B0] bg-[#EDF3E4] px-2.5 py-0.5 text-[11px] font-bold text-[#4E6330]">
                                            Aktif
                                        </span>
                                    @else
                                        <span id="akun-status-badge-{{ $student->id }}" class="inline-flex items-center rounded-full border border-[#D6CFC0] bg-[#EFE8D8] px-2.5 py-0.5 text-[11px] font-semibold text-[#5C584F]">
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="py-4 text-right">
                                    <div class="flex flex-wrap justify-end gap-1.5 text-[11px] font-semibold">
                                        <a id="akun-btn-edit-{{ $student->id }}" href="{{ route('guru-pj.akun.edit', $student) }}" class="rounded-lg border border-[#DDD5C7] bg-white px-2.5 py-1 text-[#1E252B] transition hover:bg-[#FAF5EB]">
                                            Edit
                                        </a>

                                        @if ($student->role === 'sekretaris')
                                            <form id="akun-form-revoke-{{ $student->id }}" method="POST" action="{{ route('guru-pj.akun.revoke-secretary', $student) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button id="akun-btn-revoke-{{ $student->id }}" type="submit" class="cursor-pointer rounded-lg border border-[#D6CFC0] bg-[#EFE8D8] px-2.5 py-1 text-[#5C584F] transition hover:bg-[#E5DEC9]">
                                                    Cabut Sekretaris
                                                </button>
                                            </form>
                                        @elseif ($student->is_active && $student->rombel_id)
                                            <form id="akun-form-appoint-{{ $student->id }}" method="POST" action="{{ route('guru-pj.akun.appoint-secretary', $student) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button id="akun-btn-appoint-{{ $student->id }}" type="submit" class="cursor-pointer rounded-lg border border-[#B9D4F1] bg-[#E7F1FC] px-2.5 py-1 text-[#346392] transition hover:bg-[#D5E6FA]">
                                                    Jadikan Sekretaris
                                                </button>
                                            </form>
                                        @endif

                                        <form id="akun-form-reset-password-{{ $student->id }}" method="POST" action="{{ route('guru-pj.akun.reset-password', $student) }}" class="inline" onsubmit="return confirm('Reset kata sandi akun {{ addslashes($student->name) }}?');">
                                            @csrf
                                            @method('PATCH')
                                            <button id="akun-btn-reset-password-{{ $student->id }}" type="submit" class="cursor-pointer rounded-lg border border-[#DDD5C7] bg-white px-2.5 py-1 text-[#4E565E] transition hover:bg-[#FAF5EB]">
                                                Reset Sandi
                                            </button>
                                        </form>

                                        <form id="akun-form-toggle-status-{{ $student->id }}" method="POST" action="{{ route('guru-pj.akun.toggle-status', $student) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button id="akun-btn-toggle-status-{{ $student->id }}" type="submit" class="cursor-pointer rounded-lg border px-2.5 py-1 transition {{ $student->is_active ? 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628] hover:bg-[#F8D7CA]' : 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330] hover:bg-[#DFECCF]' }}">
                                                {{ $student->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>

                                        <form id="akun-form-delete-{{ $student->id }}" method="POST" action="{{ route('guru-pj.akun.destroy', $student) }}" class="inline" onsubmit="return confirm('Hapus akun {{ addslashes($student->name) }}? Hanya berlaku untuk akun tanpa riwayat setoran/infak.');">
                                            @csrf
                                            @method('DELETE')
                                            <button id="akun-btn-delete-{{ $student->id }}" type="submit" class="cursor-pointer rounded-lg border border-[#F2C2B0] bg-white px-2.5 py-1 text-[#A84628] transition hover:bg-[#FCEAE3]">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr id="akun-table-empty-row">
                                <td colspan="7" class="py-12 text-center text-sm text-[#7C7A72]">
                                    Tidak ada akun siswa atau sekretaris yang sesuai dengan filter saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($students->hasPages())
                <div id="akun-pagination" class="border-t border-[#EFE8D8] bg-[#FFFDF9] px-6 py-4">
                    {{ $students->links() }}
                </div>
            @endif
        </section>
    </div>
@endsection

@push('scripts')
<script>
    const copyBtn = document.getElementById('copy-credential-btn');
    if (copyBtn && navigator.clipboard) {
        copyBtn.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(copyBtn.dataset.copyText || '');
                const label = copyBtn.querySelector('span');
                if (label) {
                    const prev = label.textContent;
                    label.textContent = 'Tersalin!';
                    setTimeout(() => { label.textContent = prev; }, 1800);
                }
            } catch (_) {
                // Abaikan jika browser membatasi clipboard
            }
        });
    }

    const selectAll = document.getElementById('select-all-students');
    const rowCheckboxes = Array.from(document.querySelectorAll('.student-row-checkbox'));
    const bulkToolbar = document.getElementById('bulk-toolbar');
    const bulkCount = document.getElementById('bulk-selected-count');
    const bulkForm = document.getElementById('bulk-status-form');
    const bulkActionInput = document.getElementById('bulk-action-input');

    function syncBulkToolbar() {
        const checked = rowCheckboxes.filter((cb) => cb.checked).length;
        if (bulkCount) bulkCount.textContent = String(checked);
        if (bulkToolbar) {
            bulkToolbar.classList.toggle('hidden', checked === 0);
            bulkToolbar.classList.toggle('flex', checked > 0);
        }
        if (selectAll && rowCheckboxes.length > 0) {
            selectAll.checked = checked === rowCheckboxes.length;
        }
    }

    if (selectAll) {
        selectAll.addEventListener('change', () => {
            rowCheckboxes.forEach((cb) => { cb.checked = selectAll.checked; });
            syncBulkToolbar();
        });
    }

    rowCheckboxes.forEach((cb) => cb.addEventListener('change', syncBulkToolbar));

    document.querySelectorAll('[data-bulk-submit]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!bulkForm || !bulkActionInput) return;
            bulkActionInput.value = btn.dataset.bulkSubmit;
            bulkForm.submit();
        });
    });
</script>
@endpush
