@extends('layouts.app')

@section('title', 'Dashboard Sekretaris Rombel — Pagi Berbagi')

@section('nav_links')
    <a id="sekretaris-setoran-nav-dashboard" href="{{ route('sekretaris.setoran.index') }}" class="border-b-2 border-white pb-1 font-semibold text-white">Dashboard Rombel</a>
    <span class="cursor-default text-white/75" title="Hadir di US-23">Profil Saya</span>
    <span class="cursor-default text-white/75" title="Hadir di US-24">Leaderboard</span>
    <span class="cursor-default text-white/75" title="Hadir di US-13">Pengajuan Saya</span>
    <a id="sekretaris-setoran-nav-transparansi" href="{{ route('home') }}#transparansi" class="text-white/85 transition hover:text-white">Transparansi</a>
@endsection

@section('hero_eyebrow', 'DASHBOARD SEKRETARIS')
@section('hero_title', 'Setoran Infak Mingguan ' . ($user->rombel?->name ?? 'Rombel Anda'))
@section('hero_subtitle')
    Tahun Ajaran {{ $user->rombel?->academic_year ?? '-' }}
    &middot; <span id="sekretaris-setoran-hero-student-count" class="tabular-nums">{{ $rombelStudentCount }} Siswa Aktif</span>
    @if ($user->rayon)
        &middot; Rayon {{ $user->rayon->name }}
    @endif
@endsection

@section('hero_actions')
    @if ($user->rombel_id && $canOpenToday)
        @if (! $todaySubmission)
            <form id="sekretaris-setoran-hero-form-start" method="POST" action="{{ route('sekretaris.setoran.start') }}">
                @csrf
                <button id="sekretaris-setoran-hero-btn-start" type="submit" class="inline-flex cursor-pointer items-center gap-2 rounded-full bg-[#E87B5A] px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-[#D66A4A]">
                    <span>{{ $isTestingBypass ? '+ Mulai Setoran Hari Ini (Testing)' : '+ Mulai Setoran Jumat Ini' }}</span>
                    <span aria-hidden="true">&rarr;</span>
                </button>
            </form>
        @elseif ($todaySubmission->status === 'draft')
            <a id="sekretaris-setoran-hero-link-continue" href="{{ route('sekretaris.setoran.show', $todaySubmission) }}" class="inline-flex items-center gap-2 rounded-full bg-[#E87B5A] px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-[#D66A4A]">
                <span>Lanjutkan Draft</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        @else
            <a id="sekretaris-setoran-hero-link-detail" href="{{ route('sekretaris.setoran.show', $todaySubmission) }}" class="inline-flex items-center gap-2 rounded-full bg-[#232F3A] px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-[#161F27]">
                <span>Lihat Detail Setoran</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        @endif
    @endif
@endsection

@section('content')
    @php
        $statusBadges = [
            'draft' => ['label' => 'Draft', 'class' => 'border-[#D6CFC0] bg-[#EFE8D8] text-[#5C584F]'],
            'submitted' => ['label' => 'Terkirim', 'class' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]'],
            'revision_requested' => ['label' => 'Perlu Revisi', 'class' => 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]'],
            'verified' => ['label' => 'Terverifikasi', 'class' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]'],
        ];
    @endphp

    <div id="sekretaris-setoran-container" class="space-y-6">
        @if (! $user->rombel_id)
            <section id="sekretaris-setoran-no-rombel-alert" class="rounded-2xl border border-[#F2C2B0] bg-[#FCEAE3] px-6 py-5 text-[#A84628]" role="alert">
                <h2 id="sekretaris-setoran-no-rombel-heading" class="text-sm font-extrabold">Akun Belum Terhubung ke Rombel</h2>
                <p id="sekretaris-setoran-no-rombel-text" class="mt-1 text-xs leading-relaxed">
                    Akun sekretaris Anda saat ini belum terdaftar pada rombel mana pun. Hubungi <strong>Guru PJ</strong> untuk menetapkan rombel sebelum dapat membuka setoran Jumat.
                </p>
            </section>
        @endif

        {{-- Card 1: Status Jumat Terkini (Tactile Notebook Card) --}}
        <section id="sekretaris-setoran-today-card" class="pb-notebook-card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#EFE8D8] bg-[#FAF3E5] px-6 py-4">
                <div>
                    <p id="sekretaris-setoran-schedule-label" class="text-[11px] font-bold uppercase tracking-[0.1em] text-[#7C7A72]">
                        {{ $isFriday ? 'JADWAL SETORAN HARI INI' : ($isTestingBypass ? 'MODE TESTING — SETORAN HARI INI' : 'JADWAL JUMAT BERIKUTNYA') }}
                    </p>
                    <h2 id="sekretaris-setoran-schedule-date" class="tabular-nums mt-1 text-xl font-extrabold tracking-tight text-[#1E252B] sm:text-2xl">
                        @if ($isTestingBypass)
                            {{ $todayDate->translatedFormat('l, d F Y') }}
                        @else
                            Jumat, {{ $nextFridayDate->translatedFormat('d F Y') }}
                        @endif
                    </h2>
                </div>

                @if ($user->rombel_id && $canOpenToday)
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($isTestingBypass)
                            <span id="sekretaris-setoran-testing-badge" class="inline-flex items-center rounded-full border border-[#B9D4F1] bg-[#E7F1FC] px-3 py-1 text-xs font-bold text-[#346392]">
                                Mode Testing
                            </span>
                        @endif
                        @if ($todaySubmission)
                            @php $badge = $statusBadges[$todaySubmission->status] ?? $statusBadges['draft']; @endphp
                            <span id="sekretaris-setoran-today-status-badge" class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-bold {{ $badge['class'] }}">
                                {{ $badge['label'] }}
                            </span>
                        @else
                            <span id="sekretaris-setoran-today-status-badge" class="inline-flex items-center rounded-full border border-[#D6CFC0] bg-[#EFE8D8] px-3 py-1 text-xs font-bold text-[#5C584F]">
                                Belum Dibuat
                            </span>
                        @endif
                    </div>
                @endif
            </div>

            <div class="px-6 py-6">
                @if (! $user->rombel_id)
                    <p id="sekretaris-setoran-disabled-note" class="text-sm text-[#4E565E]">
                        Pembukaan setoran Jumat dinonaktifkan sementara hingga rombel ditetapkan oleh Guru PJ.
                    </p>
                @elseif ($canOpenToday)
                    @if ($isTestingBypass)
                        <div id="sekretaris-setoran-testing-notice" class="mb-5 rounded-xl border border-[#B9D4F1] bg-[#E7F1FC] px-4 py-3 text-xs leading-relaxed text-[#346392]">
                            <strong>Mode Testing Aktif:</strong> Hari ini bukan hari Jumat, namun pembukaan dan pengisian setoran diizinkan untuk keperluan pengujian (<code class="font-semibold">PAGIBAGI_ALLOW_NON_FRIDAY_SUBMISSION=true</code>).
                        </div>
                    @endif
                    <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-center">
                        <div class="max-w-xl">
                            @if (! $todaySubmission)
                                <h3 id="sekretaris-setoran-today-heading" class="text-sm font-bold text-[#1E252B]">
                                    {{ $isTestingBypass ? 'Lembar setoran hari ini belum dibuka.' : 'Lembar setoran Jumat ini belum dibuka.' }}
                                </h3>
                                <p id="sekretaris-setoran-today-description" class="mt-1.5 text-sm leading-relaxed text-[#4E565E]">
                                    Siapkan lembar setoran kelas untuk <strong class="tabular-nums">{{ $rombelStudentCount }} siswa aktif</strong> agar bisa langsung menginput infak per siswa dan menghitung uang tunai.
                                </p>
                            @elseif ($todaySubmission->status === 'draft')
                                <h3 id="sekretaris-setoran-today-heading" class="text-sm font-bold text-[#1E252B]">
                                    {{ $isTestingBypass ? 'Draft setoran hari ini sudah siap dilanjutkan.' : 'Draft setoran Jumat ini sudah siap dilanjutkan.' }}
                                </h3>
                                <p id="sekretaris-setoran-today-description" class="mt-1.5 text-sm leading-relaxed text-[#4E565E]">
                                    Buka lembar setoran untuk melengkapi input nominal siswa, mengecek Smart Cash Counter, dan mengirim setoran ke Guru PJ.
                                </p>
                            @else
                                <h3 id="sekretaris-setoran-today-heading" class="text-sm font-bold text-[#1E252B]">
                                    Setoran {{ $isTestingBypass ? 'hari ini' : 'Jumat ini' }} berstatus {{ ($statusBadges[$todaySubmission->status]['label'] ?? $todaySubmission->status) }}.
                                </h3>
                                <p id="sekretaris-setoran-today-description" class="mt-1.5 text-sm leading-relaxed text-[#4E565E]">
                                    Anda dapat melihat rincian setoran yang telah tercatat dalam mode baca-saja.
                                </p>
                            @endif
                        </div>

                        <div class="shrink-0">
                            @if (! $todaySubmission)
                                <form id="sekretaris-setoran-form-start" method="POST" action="{{ route('sekretaris.setoran.start') }}">
                                    @csrf
                                    <button id="sekretaris-setoran-btn-start" type="submit" class="inline-flex cursor-pointer items-center gap-2 rounded-full bg-[#E87B5A] px-6 py-3 text-sm font-bold text-white shadow-xs transition hover:bg-[#D66A4A]">
                                        <span>{{ $isTestingBypass ? 'Mulai Setoran Hari Ini' : 'Mulai Setoran Jumat Ini' }}</span>
                                        <span aria-hidden="true">&rarr;</span>
                                    </button>
                                </form>
                            @elseif ($todaySubmission->status === 'draft')
                                <a id="sekretaris-setoran-link-continue" href="{{ route('sekretaris.setoran.show', $todaySubmission) }}" class="inline-flex items-center gap-2 rounded-full bg-[#E87B5A] px-6 py-3 text-sm font-bold text-white shadow-xs transition hover:bg-[#D66A4A]">
                                    <span>Lanjutkan Draft</span>
                                    <span aria-hidden="true">&rarr;</span>
                                </a>
                            @else
                                <a id="sekretaris-setoran-link-detail" href="{{ route('sekretaris.setoran.show', $todaySubmission) }}" class="inline-flex items-center gap-2 rounded-full bg-[#232F3A] px-6 py-3 text-sm font-bold text-white shadow-xs transition hover:bg-[#161F27]">
                                    <span>Lihat Detail Setoran</span>
                                    <span aria-hidden="true">&rarr;</span>
                                </a>
                            @endif
                        </div>
                    </div>
                @else
                    <div id="sekretaris-setoran-non-friday-notice" class="rounded-xl border border-[#B9D4F1] bg-[#E7F1FC] px-4 py-3.5 text-sm text-[#346392]">
                        Pembukaan setoran baru hanya tersedia pada hari <strong>Jumat</strong>. Jadwal berikutnya: <strong class="tabular-nums">Jumat, {{ $nextFridayDate->translatedFormat('d F Y') }}</strong>.
                    </div>
                @endif
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#EFE8D8] bg-[#FFFDF9] px-6 py-3.5 text-xs">
                <div id="sekretaris-setoran-active-funds" class="flex flex-wrap items-center gap-3 text-[#4E565E]">
                    <span>Dana aktif:</span>
                    @foreach ($activeFunds as $index => $fund)
                        <span id="sekretaris-setoran-active-fund-{{ $fund->id ?? $index }}" class="inline-flex items-center gap-1.5 font-semibold text-[#1E252B]">
                            <span class="h-2 w-2 rounded-full {{ $index === 0 ? 'bg-[#8FA36B]' : ($index === 1 ? 'bg-[#E87B5A]' : 'bg-[#69A1D4]') }}"></span>
                            {{ $fund->name }}
                        </span>
                    @endforeach
                </div>
                <span id="sekretaris-setoran-student-count" class="tabular-nums font-semibold text-[#4A80B0]">{{ $rombelStudentCount }} Siswa Aktif</span>
            </div>
        </section>

        {{-- Card 2: Riwayat Setoran Rombel --}}
        <section id="sekretaris-setoran-history-card" class="pb-dashboard-card overflow-hidden">
            <div class="flex flex-col justify-between gap-3 border-b border-[#EFE8D8] px-6 py-5 sm:flex-row sm:items-center">
                <div>
                    <h2 id="sekretaris-setoran-history-heading" class="text-lg font-extrabold text-[#1E252B]">Riwayat Setoran Kelas</h2>
                    <p id="sekretaris-setoran-history-subtitle" class="text-xs text-[#7C7A72]">
                        Rekap setoran mingguan {{ $user->rombel?->name ?? '-' }} &middot; Sekretaris: {{ $user->name }}
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto px-6 py-4">
                <table id="sekretaris-setoran-history-table" class="w-full border-collapse text-left">
                    <thead id="sekretaris-setoran-history-thead">
                        <tr id="sekretaris-setoran-history-header-row" class="border-b border-[#DDD5C7] text-[11px] font-semibold uppercase tracking-[0.06em] text-[#7C7A72]">
                            <th class="py-3 pr-4">Tanggal Jumat</th>
                            <th class="py-3 pr-4">Status</th>
                            <th class="py-3 pr-4 text-right">Total Digital</th>
                            <th class="py-3 pr-4 text-right">Total Fisik</th>
                            <th class="py-3 pr-4 text-right">Terverifikasi</th>
                            <th class="py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="sekretaris-setoran-history-tbody" class="divide-y divide-[#DDD5C7] text-sm">
                        @forelse ($submissions as $item)
                            @php
                                $badge = $statusBadges[$item->status] ?? $statusBadges['draft'];
                                $digitalTotal = (int) $item->fundTotals->sum('digital_amount');
                                $physicalTotal = (int) $item->fundTotals->sum('physical_amount');
                                $verifiedTotal = $item->status === 'verified'
                                    ? (int) $item->fundTotals->sum('verified_amount')
                                    : null;
                            @endphp
                            <tr id="sekretaris-setoran-history-row-{{ $item->id }}" class="transition hover:bg-[#FAF5EB]/55">
                                <td class="tabular-nums whitespace-nowrap py-4 pr-4 font-bold text-[#1E252B]">
                                    {{ $item->collection_date->translatedFormat('d M Y') }}
                                </td>
                                <td class="whitespace-nowrap py-4 pr-4">
                                    <span id="sekretaris-setoran-history-status-{{ $item->id }}" class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $badge['class'] }}">
                                        {{ $badge['label'] }}
                                    </span>
                                </td>
                                <td class="tabular-nums whitespace-nowrap py-4 pr-4 text-right font-semibold text-[#1E252B]">
                                    Rp {{ number_format($digitalTotal, 0, ',', '.') }}
                                </td>
                                <td class="tabular-nums whitespace-nowrap py-4 pr-4 text-right font-semibold text-[#4E565E]">
                                    Rp {{ number_format($physicalTotal, 0, ',', '.') }}
                                </td>
                                <td class="tabular-nums whitespace-nowrap py-4 pr-4 text-right font-bold text-[#4E6330]">
                                    {{ $verifiedTotal !== null ? 'Rp ' . number_format($verifiedTotal, 0, ',', '.') : '-' }}
                                </td>
                                <td class="whitespace-nowrap py-4 text-right text-xs font-bold">
                                    <a id="sekretaris-setoran-history-link-{{ $item->id }}" href="{{ route('sekretaris.setoran.show', $item) }}" class="text-[#4A80B0] transition hover:text-[#1E252B]">
                                        Buka &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr id="sekretaris-setoran-history-empty-row">
                                <td colspan="6" class="py-10 text-center text-sm text-[#7C7A72]">
                                    Belum ada riwayat setoran tersimpan untuk rombel ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($submissions instanceof \Illuminate\Pagination\LengthAwarePaginator && $submissions->hasPages())
                <div id="sekretaris-setoran-history-pagination" class="border-t border-[#EFE8D8] px-6 py-4">
                    {{ $submissions->links() }}
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-[#EFE8D8] bg-[#FFFDF9] px-6 py-3.5 text-xs text-[#4E565E]">
                <span id="sekretaris-setoran-total-verified" class="tabular-nums font-semibold text-[#1E252B]">
                    Total terverifikasi {{ $user->rombel?->name ?? 'kelas' }}: Rp {{ number_format($totalVerifiedAmount, 0, ',', '.') }}
                </span>
                <span id="sekretaris-setoran-active-role" class="rounded-full border border-[#C5D6B0] bg-[#EDF3E4] px-3 py-0.5 font-semibold text-[#4E6330]">
                    Peran Aktif: {{ $user->roleLabel() }}
                </span>
            </div>
        </section>
    </div>
@endsection
