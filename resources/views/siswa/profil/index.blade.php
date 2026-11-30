@extends('layouts.app')

@section('title', 'Profil & Rekap Infak Saya — Pagi Berbagi')

@section('header_hero')
    <div id="siswa-profil-hero" class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p id="siswa-profil-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#E8F2FC]">
                PROFIL &amp; REKAP INFAK SAYA
            </p>
            <h1 id="siswa-profil-heading" class="mt-1 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                Catatan Kebaikan Jumat Pagi
            </h1>
            <p id="siswa-profil-subtitle" class="mt-1.5 text-sm text-[#E8F2FC]">
                Pantau riwayat infak mingguan Anda, status verifikasi setoran kelas, dan konsistensi Jumat pagi.
            </p>
        </div>

        <a id="siswa-profil-link-change-password" href="{{ route('password.change.edit') }}" class="inline-flex items-center gap-1.5 rounded-full bg-white px-5 py-2.5 text-xs font-extrabold text-[#1E252B] shadow-xs transition hover:bg-[#FAF5EB]">
            <span>Ganti Kata Sandi</span>
            <span aria-hidden="true">&rarr;</span>
        </a>
    </div>
@endsection

@section('content')
    @php
        $initials = collect(preg_split('/\s+/u', trim($user->name), -1, PREG_SPLIT_NO_EMPTY))
            ->take(2)
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('') ?: 'PB';
    @endphp

    <div id="siswa-profil-container" class="space-y-6">
        @if ($errors->any())
            <section id="siswa-profil-errors-alert" class="rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-5 py-4 text-xs text-[#A84628]" role="alert">
                <ul class="list-disc space-y-1 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Kartu Identitas Profil --}}
        <section id="siswa-profil-identity-card" class="pb-notebook-card p-6">
            <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-center">
                <div class="flex items-center gap-4">
                    @if ($user->avatar_path)
                        <img
                            id="siswa-profil-avatar-img"
                            src="{{ asset('storage/'.$user->avatar_path) }}"
                            alt="{{ $user->name }}"
                            class="h-16 w-16 rounded-full border border-[#DDD5C7] object-cover shadow-xs"
                        >
                    @else
                        <div id="siswa-profil-avatar-initials" class="flex h-16 w-16 items-center justify-center rounded-full border border-[#DDD5C7] bg-[#E7F1FC] text-lg font-extrabold text-[#346392] shadow-xs">
                            {{ $initials }}
                        </div>
                    @endif

                    <div>
                        <h2 id="siswa-profil-user-name" class="text-lg font-extrabold text-[#1E252B]">{{ $user->name }}</h2>
                        <div id="siswa-profil-user-meta" class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-[#4E565E]">
                            <span>NIS: <strong id="siswa-profil-user-nis" class="tabular-nums font-mono text-[#1E252B]">{{ $user->nis ?? '-' }}</strong></span>
                            <span>Rombel: <strong id="siswa-profil-user-rombel" class="text-[#1E252B]">{{ $user->rombel?->name ?? '-' }}</strong></span>
                            <span>Rayon: <strong id="siswa-profil-user-rayon" class="text-[#1E252B]">{{ $user->rayon?->name ?? '-' }}</strong></span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <form id="siswa-profil-form-avatar-update" method="POST" action="{{ route('siswa.profil.avatar.update') }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2">
                        @csrf
                        @method('PATCH')
                        <input
                            id="siswa-profil-input-avatar"
                            type="file"
                            name="avatar"
                            accept=".jpg,.jpeg,.png,.webp"
                            required
                            class="block max-w-[210px] rounded-full border border-[#D5CEC0] bg-[#FAF5EB] px-3 py-1.5 text-[11px] text-[#1E252B]"
                        >
                        <button id="siswa-profil-btn-avatar-save" type="submit" class="cursor-pointer rounded-full bg-[#232F3A] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#161F27]">
                            Simpan Foto
                        </button>
                    </form>

                    @if ($user->avatar_path)
                        <form id="siswa-profil-form-avatar-destroy" method="POST" action="{{ route('siswa.profil.avatar.destroy') }}">
                            @csrf
                            @method('DELETE')
                            <button id="siswa-profil-btn-avatar-delete" type="submit" class="cursor-pointer rounded-full border border-[#F2C2B0] bg-[#FCEAE3] px-4 py-2 text-xs font-bold text-[#A84628] transition hover:bg-[#F8D8CC]">
                                Hapus Foto
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </section>

        {{-- Baris 3 Kartu Metrik Ringkasan --}}
        <section id="siswa-profil-metrics-section" class="grid gap-4 lg:grid-cols-3">
            <div id="siswa-profil-metric-total-card" class="pb-notebook-card p-5">
                <p id="siswa-profil-metric-total-label" class="text-[11px] font-bold uppercase tracking-wider text-[#6E824C]">Total Infak Terverifikasi</p>
                <p id="siswa-profil-metric-total-value" class="tabular-nums mt-1.5 text-2xl font-extrabold text-[#4E6330]">
                    Rp {{ number_format($metrics['grand_verified_total'], 0, ',', '.') }}
                </p>
                <div id="siswa-profil-metric-fund-breakdown" class="mt-3 space-y-1 border-t border-[#EFE8D8] pt-2.5 text-xs">
                    @forelse ($metrics['totals_by_fund'] as $row)
                        <div id="siswa-profil-fund-row-{{ $loop->index }}" class="flex items-center justify-between text-[#4E565E]">
                            <span>{{ $row->fund_name }}</span>
                            <span id="siswa-profil-fund-amount-{{ $loop->index }}" class="tabular-nums font-bold text-[#1E252B]">Rp {{ number_format((int) $row->total_amount, 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <p id="siswa-profil-fund-empty" class="text-[11px] text-[#7C7A72]">Belum ada kontribusi terverifikasi.</p>
                    @endforelse
                </div>
            </div>

            <div id="siswa-profil-metric-fridays-card" class="pb-notebook-card p-5">
                <p id="siswa-profil-metric-fridays-label" class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Jumlah Jumat Berpartisipasi</p>
                <p id="siswa-profil-metric-fridays-value" class="tabular-nums mt-1.5 text-3xl font-extrabold text-[#1E252B]">
                    {{ $metrics['verified_fridays_count'] }} <span class="text-sm font-bold text-[#7C7A72]">Jumat</span>
                </p>
                <p id="siswa-profil-metric-fridays-note" class="mt-2 text-xs text-[#4E565E]">
                    Dihitung dari setoran mingguan rombel yang sudah berstatus <strong>Terverifikasi</strong> oleh Guru PJ.
                </p>
            </div>

            <div id="siswa-profil-metric-streak-card" class="pb-notebook-card p-5">
                <p id="siswa-profil-metric-streak-label" class="text-[11px] font-bold uppercase tracking-wider text-[#E87B5A]">Rentetan Berturut-turut</p>
                <p id="siswa-profil-metric-streak-value" class="tabular-nums mt-1.5 text-3xl font-extrabold text-[#E87B5A]">
                    {{ $metrics['current_streak'] }} <span class="text-sm font-bold text-[#7C7A72]">Jumat</span>
                </p>
                <p id="siswa-profil-metric-streak-best" class="tabular-nums mt-2 text-xs text-[#4E565E]">
                    Rekor terbaik Anda: <strong class="text-[#1E252B]">{{ $metrics['best_streak'] }} Jumat</strong> berturut-turut.
                </p>
            </div>
        </section>

        {{-- Kartu Cap Jumat & Lencana Kebaikan (US-24) --}}
        <div id="siswa-profil-gamification-section" class="space-y-4">
            @include('gamifikasi.partials.kartu-cap-jumat', [
                'personalStats' => $gamification,
                'isRombelKompak' => $isRombelKompak,
                'isRayonTeraktif' => $isRayonTeraktif,
            ])

            <div class="flex justify-end">
                <a id="siswa-profil-link-leaderboard" href="{{ route('gamifikasi.index') }}" class="rounded-full bg-[#232F3A] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#161F27]">
                    Lihat Papan Peringkat &rarr;
                </a>
            </div>
        </div>

        {{-- Filter & Tabel Editorial Riwayat Infak per Jumat --}}
        <section id="siswa-profil-history-section" class="pb-notebook-card overflow-hidden">
            <div class="border-b border-[#EFE8D8] bg-[#FAF3E5] px-6 py-4">
                <h2 id="siswa-profil-history-heading" class="text-sm font-extrabold text-[#1E252B]">Riwayat Infak per Jumat</h2>
                <p id="siswa-profil-history-subtitle" class="text-[11px] text-[#7C7A72]">Menampilkan kontribusi pribadi Anda beserta status verifikasinya.</p>
            </div>

            <form id="siswa-profil-form-filter" method="GET" action="{{ route('siswa.profil.index') }}" class="flex flex-wrap items-end gap-3 border-b border-[#DDD5C7] bg-white px-6 py-4">
                <div class="w-full sm:w-52">
                    <label for="fund_id" class="block text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Dana</label>
                    <select id="fund_id" name="fund_id" class="mt-1 w-full rounded-full border border-[#D5CEC0] bg-[#FAF5EB]/60 px-3.5 py-2 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4]">
                        <option value="">Semua Dana</option>
                        @foreach ($selectableFunds as $fund)
                            <option value="{{ $fund->id }}" @selected((int) ($filters['fund_id'] ?? 0) === $fund->id)>{{ $fund->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="w-full sm:w-44">
                    <label for="month" class="block text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Bulan</label>
                    <input
                        id="month"
                        type="month"
                        name="month"
                        value="{{ $filters['month'] }}"
                        class="tabular-nums mt-1 w-full rounded-full border border-[#D5CEC0] bg-[#FAF5EB]/60 px-3.5 py-2 text-xs font-semibold text-[#1E252B] outline-none focus:border-[#69A1D4]"
                    >
                </div>
                <div class="flex items-center gap-2">
                    <button id="siswa-profil-btn-filter" type="submit" class="cursor-pointer rounded-full bg-[#232F3A] px-5 py-2 text-xs font-bold text-white hover:bg-[#161F27]">
                        Filter
                    </button>
                    @if ($filters['fund_id'] || $filters['month'])
                        <a id="siswa-profil-link-filter-reset" href="{{ route('siswa.profil.index') }}" class="rounded-full border border-[#DDD5C7] bg-[#FAF5EB] px-4 py-2 text-xs font-bold text-[#4E565E] hover:border-[#2C343C]">
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            <div class="overflow-x-auto">
                <table id="siswa-profil-history-table" class="w-full min-w-[620px] border-collapse text-left text-xs">
                    <thead id="siswa-profil-history-thead">
                        <tr id="siswa-profil-history-header-row" class="border-b border-[#DDD5C7] bg-white text-[11px] font-semibold uppercase tracking-[0.06em] text-[#7C7A72]">
                            <th class="py-3 pl-6 pr-3">Tanggal Jumat</th>
                            <th class="px-3 py-3">Dana</th>
                            <th class="px-3 py-3 text-right">Nominal</th>
                            <th class="py-3 pl-3 pr-6">Status</th>
                        </tr>
                    </thead>
                    <tbody id="siswa-profil-history-tbody" class="divide-y divide-[#DDD5C7]">
                        @forelse ($history as $item)
                            @php
                                $isVerified = $item->submission?->status === 'verified';
                            @endphp
                            <tr id="siswa-profil-history-row-{{ $item->id ?? $loop->index }}" class="transition hover:bg-[#FAF5EB]/55">
                                <td class="tabular-nums whitespace-nowrap py-3.5 pl-6 pr-3 font-semibold text-[#1E252B]">
                                    {{ $item->submission?->collection_date?->translatedFormat('d F Y') ?? '-' }}
                                </td>
                                <td class="px-3 py-3.5 font-semibold text-[#4E565E]">
                                    {{ $item->fund?->name ?? '-' }}
                                </td>
                                <td class="tabular-nums whitespace-nowrap px-3 py-3.5 text-right font-extrabold text-[#1E252B]">
                                    Rp {{ number_format((int) $item->amount, 0, ',', '.') }}
                                </td>
                                <td class="whitespace-nowrap py-3.5 pl-3 pr-6">
                                    @if ($isVerified)
                                        <span id="siswa-profil-status-badge-{{ $item->id ?? $loop->index }}" class="inline-flex rounded-full border border-[#C5D6B0] bg-[#EDF3E4] px-2.5 py-0.5 text-[11px] font-bold text-[#4E6330]">
                                            Terverifikasi
                                        </span>
                                    @else
                                        <span id="siswa-profil-status-badge-{{ $item->id ?? $loop->index }}" class="inline-flex rounded-full border border-[#B9D4F1] bg-[#E7F1FC] px-2.5 py-0.5 text-[11px] font-bold text-[#346392]">
                                            Menunggu Verifikasi
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr id="siswa-profil-history-empty-row">
                                <td colspan="4" class="px-6 py-10 text-center text-sm text-[#7C7A72]">
                                    Belum ada riwayat infak yang tercatat pada filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($history->hasPages())
                <div id="siswa-profil-history-pagination" class="border-t border-[#EFE8D8] bg-white px-6 py-4">
                    {{ $history->links() }}
                </div>
            @endif
        </section>
    </div>
@endsection
