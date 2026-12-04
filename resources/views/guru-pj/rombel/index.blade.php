@extends('layouts.app')

@section('title', 'Kelola Rombel & Tahun Ajaran — Pagi Berbagi')

@section('nav_links')
    <a id="rombel-nav-verifikasi" href="{{ route('guru-pj.verifikasi.index') }}" class="text-white/85 transition hover:text-white">Verifikasi Setoran</a>
    <a id="rombel-nav-akun" href="{{ route('guru-pj.akun.index') }}" class="text-white/85 transition hover:text-white">Kelola Akun</a>
    <a id="rombel-nav-rombel" href="{{ route('guru-pj.rombel.index') }}" class="border-b-2 border-white pb-1 font-semibold text-white">Rombel &amp; Rayon</a>
    <span id="rombel-nav-pengeluaran" class="cursor-default text-white/75" title="Hadir di US-16">Pengeluaran</span>
@endsection

@section('hero_eyebrow', 'DATA MASTER SEKOLAH')
@section('hero_title', 'Kelola Rombel & Tahun Ajaran')
@section('hero_subtitle', 'Kelola rombongan belajar per tahun ajaran, nonaktifkan kelas lama secara aman, dan pindahkan siswa secara massal.')

@section('hero_actions')
    <a id="rombel-btn-rayon" href="{{ route('guru-pj.rayon.index') }}" class="inline-flex items-center gap-2 whitespace-nowrap rounded-full border border-[#E5DEC9] bg-white px-5 py-2.5 text-sm font-bold text-[#1E252B] shadow-xs transition hover:bg-[#FAF5EB]">
        Kelola Rayon
    </a>
    <a id="rombel-btn-bulk-move" href="{{ route('guru-pj.rombel.bulk-move.form') }}" class="inline-flex items-center gap-2 whitespace-nowrap rounded-full bg-[#E87B5A] px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-[#D66A4A]">
        <span>Pindah Rombel Massal</span>
        <span aria-hidden="true">&rarr;</span>
    </a>
@endsection

@section('content')
    <div id="rombel-container" class="space-y-6">
        {{-- Sub-navigasi Data Master --}}
        <div id="rombel-subnav" class="flex items-center gap-6 border-b border-[#DDD5C7] text-xs font-semibold sm:text-sm">
            <a id="rombel-subnav-rombel" href="{{ route('guru-pj.rombel.index') }}" class="border-b-2 border-[#1E252B] pb-2.5 text-[#1E252B]">
                Rombel &amp; Tahun Ajaran
            </a>
            <a id="rombel-subnav-rayon" href="{{ route('guru-pj.rayon.index') }}" class="border-b-2 border-transparent pb-2.5 text-[#7C7A72] transition hover:text-[#1E252B]">
                Rayon &amp; Pembina
            </a>
        </div>

        @if ($errors->any())
            <div id="rombel-errors" class="rounded-2xl border border-[#F2C2B0] bg-[#FCEAE3] px-5 py-4 text-xs font-medium text-[#A84628]" role="alert">
                <ul class="list-disc space-y-1 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Form Tambah Rombel Baru --}}
        <section id="rombel-create-section" class="pb-notebook-card p-5 sm:p-6">
            <p id="rombel-create-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.1em] text-[#6E824C]">TAMBAH ROMBEL BARU</p>
            <h2 id="rombel-create-heading" class="mt-1 text-base font-extrabold text-[#1E252B]">Buat Rombel Tahun Ajaran Berjalan</h2>

            <form id="rombel-create-form" method="POST" action="{{ route('guru-pj.rombel.store') }}" class="mt-4 grid gap-4 md:grid-cols-12 md:items-end">
                @csrf

                <div class="md:col-span-4">
                    <label for="name" class="block text-xs font-bold text-[#1E252B]">Nama Rombel</label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name') }}"
                        required
                        maxlength="100"
                        placeholder="Contoh: PPLG XII-1"
                        class="mt-1.5 w-full rounded-xl border border-[#DDD5C7] bg-white px-3.5 py-2.5 text-sm text-[#1E252B] placeholder-[#9B968C] focus:border-[#5A90C2] focus:outline-none"
                    >
                </div>

                <div class="md:col-span-3">
                    <label for="academic_year" class="block text-xs font-bold text-[#1E252B]">Tahun Ajaran</label>
                    <input
                        id="academic_year"
                        name="academic_year"
                        type="text"
                        value="{{ old('academic_year', '2026/2027') }}"
                        required
                        pattern="\d{4}/\d{4}"
                        placeholder="2026/2027"
                        class="tabular-nums mt-1.5 w-full rounded-xl border border-[#DDD5C7] bg-white px-3.5 py-2.5 text-sm text-[#1E252B] placeholder-[#9B968C] focus:border-[#5A90C2] focus:outline-none"
                    >
                </div>

                <div class="md:col-span-2">
                    <label for="grade_level" class="block text-xs font-bold text-[#1E252B]">Tingkat</label>
                    <select id="grade_level" name="grade_level" required class="mt-1.5 w-full rounded-xl border border-[#DDD5C7] bg-white px-3 py-2.5 text-sm text-[#1E252B] focus:border-[#5A90C2] focus:outline-none">
                        <option value="10" @selected((string) old('grade_level') === '10')>Kelas 10</option>
                        <option value="11" @selected((string) old('grade_level', '11') === '11')>Kelas 11</option>
                        <option value="12" @selected((string) old('grade_level') === '12')>Kelas 12</option>
                    </select>
                </div>

                <div class="md:col-span-3">
                    <button id="rombel-create-submit" type="submit" class="w-full cursor-pointer rounded-full bg-[#E87B5A] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#D66A4A]">
                        + Tambah Rombel
                    </button>
                </div>
            </form>
        </section>

        {{-- Filter Daftar Rombel --}}
        <section id="rombel-filter-section" class="pb-dashboard-card p-5 sm:p-6">
            <form id="rombel-filter-form" method="GET" action="{{ route('guru-pj.rombel.index') }}" class="grid gap-3 sm:grid-cols-4 sm:items-end">
                <div>
                    <label for="filter_academic_year" class="block text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Tahun Ajaran</label>
                    <select id="filter_academic_year" name="academic_year" class="mt-1.5 w-full rounded-xl border border-[#DDD5C7] bg-white px-3 py-2.5 text-sm text-[#1E252B]">
                        <option value="">Semua Tahun</option>
                        @foreach ($academicYears as $year)
                            <option value="{{ $year }}" @selected($filters['academic_year'] === $year)>{{ $year }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter_grade_level" class="block text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Tingkat</label>
                    <select id="filter_grade_level" name="grade_level" class="mt-1.5 w-full rounded-xl border border-[#DDD5C7] bg-white px-3 py-2.5 text-sm text-[#1E252B]">
                        <option value="">Semua Tingkat</option>
                        <option value="10" @selected((string) $filters['grade_level'] === '10')>Kelas 10</option>
                        <option value="11" @selected((string) $filters['grade_level'] === '11')>Kelas 11</option>
                        <option value="12" @selected((string) $filters['grade_level'] === '12')>Kelas 12</option>
                    </select>
                </div>

                <div>
                    <label for="filter_status" class="block text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Status</label>
                    <select id="filter_status" name="status" class="mt-1.5 w-full rounded-xl border border-[#DDD5C7] bg-white px-3 py-2.5 text-sm text-[#1E252B]">
                        <option value="">Semua Status</option>
                        <option value="active" @selected($filters['status'] === 'active')>Aktif</option>
                        <option value="inactive" @selected($filters['status'] === 'inactive')>Nonaktif</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button id="rombel-filter-submit" type="submit" class="cursor-pointer rounded-full bg-[#232F3A] px-5 py-2.5 text-xs font-bold text-white transition hover:bg-[#161F27]">
                        Filter
                    </button>
                    @if ($filters['academic_year'] !== '' || $filters['grade_level'] || $filters['status'])
                        <a id="rombel-filter-reset" href="{{ route('guru-pj.rombel.index') }}" class="rounded-full border border-[#DDD5C7] bg-[#FAF5EB] px-4 py-2.5 text-xs font-semibold text-[#4E565E]">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </section>

        {{-- Panel Edit Rombel (Muncul saat tombol Edit diklik) --}}
        <section id="rombel-edit-panel" class="pb-notebook-card hidden border-[#2C343C] bg-[#FAF5EB] p-5 sm:p-6">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-[#E87B5A]">UBAH DATA ROMBEL</p>
                    <h2 id="rombel-edit-heading" class="mt-0.5 text-base font-extrabold text-[#1E252B]">Edit Rombel</h2>
                </div>
                <button id="rombel-edit-close" type="button" class="cursor-pointer rounded-full border border-[#DDD5C7] bg-white px-3 py-1 text-xs font-semibold text-[#4E565E] hover:border-[#2C343C]">
                    Tutup
                </button>
            </div>

            <form id="rombel-edit-form" method="POST" action="" class="mt-4 grid gap-3 md:grid-cols-12 md:items-end">
                @csrf
                @method('PUT')
                <div class="md:col-span-4">
                    <label for="rombel-edit-name" class="block text-[11px] font-bold text-[#1E252B]">Nama Rombel</label>
                    <input id="rombel-edit-name" type="text" name="name" required maxlength="100" class="mt-1 w-full rounded-xl border border-[#DDD5C7] bg-white px-3.5 py-2 text-xs font-semibold text-[#1E252B]">
                </div>
                <div class="md:col-span-3">
                    <label for="rombel-edit-year" class="block text-[11px] font-bold text-[#1E252B]">Tahun Ajaran</label>
                    <input id="rombel-edit-year" type="text" name="academic_year" required pattern="\d{4}/\d{4}" class="tabular-nums mt-1 w-full rounded-xl border border-[#DDD5C7] bg-white px-3.5 py-2 text-xs font-semibold text-[#1E252B]">
                </div>
                <div class="md:col-span-2">
                    <label for="rombel-edit-grade" class="block text-[11px] font-bold text-[#1E252B]">Tingkat</label>
                    <select id="rombel-edit-grade" name="grade_level" required class="mt-1 w-full rounded-xl border border-[#DDD5C7] bg-white px-3 py-2 text-xs font-semibold text-[#1E252B]">
                        <option value="10">Kelas 10</option>
                        <option value="11">Kelas 11</option>
                        <option value="12">Kelas 12</option>
                    </select>
                </div>
                <div class="flex gap-2 md:col-span-3">
                    <button id="rombel-edit-submit" type="submit" class="cursor-pointer rounded-full bg-[#E87B5A] px-4 py-2 text-xs font-bold text-white hover:bg-[#D66A4A]">Simpan</button>
                    <button id="rombel-edit-cancel" type="button" class="cursor-pointer rounded-full border border-[#DDD5C7] bg-white px-4 py-2 text-xs font-semibold text-[#4E565E]">Batal</button>
                </div>
            </form>
        </section>

        {{-- Tabel Editorial Daftar Rombel (Yajra DataTables) --}}
        <section id="rombel-table-section" class="pb-dashboard-card overflow-hidden">
            <div class="overflow-x-auto">
                <table id="rombel-table" class="w-full min-w-[780px] border-collapse text-left">
                    <thead id="rombel-table-head">
                        <tr id="rombel-table-head-row" class="border-b border-[#DDD5C7] bg-white text-[11px] font-semibold uppercase tracking-[0.06em] text-[#7C7A72]">
                            <th class="py-3 pl-6 pr-4">Nama Rombel</th>
                            <th class="py-3 pr-4">Tahun Ajaran</th>
                            <th class="py-3 pr-4">Tingkat</th>
                            <th class="py-3 pr-4">Siswa Aktif</th>
                            <th class="py-3 pr-4">Sekretaris</th>
                            <th class="py-3 pr-4">Status</th>
                            <th class="py-3 pr-6 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="rombel-table-body" class="divide-y divide-[#DDD5C7] text-sm"></tbody>
                </table>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
<script>
    const editPanel = document.getElementById('rombel-edit-panel');
    const editForm = document.getElementById('rombel-edit-form');
    const editName = document.getElementById('rombel-edit-name');
    const editYear = document.getElementById('rombel-edit-year');
    const editGrade = document.getElementById('rombel-edit-grade');
    const editHeading = document.getElementById('rombel-edit-heading');

    function closeEditPanel() {
        if (editPanel) editPanel.classList.add('hidden');
    }

    document.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-edit-rombel]');
        if (!btn || !editPanel || !editForm) return;
        editForm.action = btn.dataset.updateUrl || '';
        if (editName) editName.value = btn.dataset.name || '';
        if (editYear) editYear.value = btn.dataset.academicYear || '';
        if (editGrade) editGrade.value = btn.dataset.gradeLevel || '10';
        if (editHeading) editHeading.textContent = 'Edit Rombel: ' + (btn.dataset.name || '');
        editPanel.classList.remove('hidden');
        editPanel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });

    document.getElementById('rombel-edit-cancel')?.addEventListener('click', closeEditPanel);
    document.getElementById('rombel-edit-close')?.addEventListener('click', closeEditPanel);

    window.pbOnDtReady(function () {
        const filterForm = document.getElementById('rombel-filter-form');
        const rombelDt = window.initPagiBagiDataTable('#rombel-table', {
            ajax: {
                url: @json(route('guru-pj.rombel.index')),
                data: function (d) {
                    d.academic_year = document.getElementById('filter_academic_year')?.value || '';
                    d.grade_level = document.getElementById('filter_grade_level')?.value || '';
                    d.status = document.getElementById('filter_status')?.value || '';
                },
            },
            order: [[5, 'desc'], [1, 'desc'], [0, 'asc']],
            columns: [
                { data: 'name', name: 'name', className: 'py-4 pl-6 pr-4' },
                { data: 'academic_year', name: 'academic_year', className: 'py-4 pr-4 whitespace-nowrap' },
                { data: 'grade_level', name: 'grade_level', className: 'py-4 pr-4 whitespace-nowrap' },
                { data: 'active_students_count', name: 'active_students_count', searchable: false, className: 'py-4 pr-4 whitespace-nowrap' },
                { data: 'secretary', name: 'secretary', orderable: false, searchable: false, className: 'py-4 pr-4' },
                { data: 'is_active', name: 'is_active', className: 'whitespace-nowrap py-4 pr-4' },
                { data: 'action', name: 'action', orderable: false, searchable: false, className: 'py-4 pr-6 text-right' },
            ],
            language: {
                emptyTable: 'Belum ada data rombel sesuai filter yang dipilih.',
                zeroRecords: 'Belum ada data rombel sesuai filter yang dipilih.',
                searchPlaceholder: 'Cari nama rombel atau tahun ajaran...',
            },
        });

        if (filterForm && rombelDt) {
            filterForm.addEventListener('submit', function (event) {
                event.preventDefault();
                rombelDt.ajax.reload();
            });
        }
    });
</script>
@endpush
