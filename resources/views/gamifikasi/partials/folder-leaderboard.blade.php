@props([
    'leaderboards',
    'user' => null,
])

@php
    $rombelRows = $leaderboards['rombels'] ?? [];
    $rayonRows = $leaderboards['rayons'] ?? [];

    $userRombelId = $user?->rombel_id;
    $userRayonId = $user?->rayon_id;

    $userRombelRank = null;
    $userRombelName = null;
    foreach ($rombelRows as $idx => $r) {
        if ($userRombelId !== null && (int) $r['id'] === (int) $userRombelId) {
            $userRombelRank = $idx + 1;
            $userRombelName = $r['name'];
            break;
        }
    }

    $userRayonRank = null;
    $userRayonName = null;
    foreach ($rayonRows as $idx => $r) {
        if ($userRayonId !== null && (int) $r['id'] === (int) $userRayonId) {
            $userRayonRank = $idx + 1;
            $userRayonName = $r['name'];
            break;
        }
    }

    $topCardThemes = [
        0 => [
            'label' => 'Peringkat #1',
            'topBorder' => 'border-t-[#8FA36B]',
            'badge' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]',
            'bar' => 'bg-[#8FA36B]',
            'accent' => 'text-[#4E6330]',
            'iconBg' => 'bg-[#EDF3E4] text-[#4E6330]',
        ],
        1 => [
            'label' => 'Peringkat #2',
            'topBorder' => 'border-t-[#69A1D4]',
            'badge' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]',
            'bar' => 'bg-[#69A1D4]',
            'accent' => 'text-[#346392]',
            'iconBg' => 'bg-[#E7F1FC] text-[#346392]',
        ],
        2 => [
            'label' => 'Peringkat #3',
            'topBorder' => 'border-t-[#E87B5A]',
            'badge' => 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]',
            'bar' => 'bg-[#E87B5A]',
            'accent' => 'text-[#A84628]',
            'iconBg' => 'bg-[#FCEAE3] text-[#A84628]',
        ],
    ];

    $datasets = [
        'rombel' => [
            'rows' => $rombelRows,
            'entityLabel' => 'Rombel',
            'ownTag' => 'Kelas Anda',
            'ownId' => $userRombelId,
            'ownName' => $userRombelName,
            'ownRank' => $userRombelRank,
            'badgeKey' => 'satu_kelas_kompak',
            'badgeText' => 'Satu Kelas Kompak',
            'emptyText' => 'Belum ada data partisipasi rombel terverifikasi.',
        ],
        'rayon' => [
            'rows' => $rayonRows,
            'entityLabel' => 'Rayon',
            'ownTag' => 'Rayon Anda',
            'ownId' => $userRayonId,
            'ownName' => $userRayonName,
            'ownRank' => $userRayonRank,
            'badgeKey' => 'rayon_teraktif',
            'badgeText' => 'Rayon Teraktif',
            'emptyText' => 'Belum ada data partisipasi rayon terverifikasi.',
        ],
    ];
@endphp

<section id="folder-leaderboard-section" class="space-y-6" data-folder-root>
    {{-- Toolbar Atas Editorial: Segmented Pill Switcher + Posisi Anda + Pencarian --}}
    <div id="folder-leaderboard-toolbar" class="flex flex-col justify-between gap-4 md:flex-row md:items-center">
        <div class="flex flex-wrap items-center gap-3">
            {{-- Segmented Pill Switcher --}}
            <div
                id="folder-leaderboard-tabs"
                role="tablist"
                aria-label="Pilih kategori papan peringkat"
                class="inline-flex rounded-full border border-[#DDD5C7] bg-[#EFE8D8] p-1"
            >
                <button
                    id="folder-leaderboard-tab-rombel"
                    type="button"
                    role="tab"
                    aria-selected="true"
                    data-folder-tab="rombel"
                    class="inline-flex cursor-pointer items-center gap-2 rounded-full bg-[#232F3A] px-5 py-2 text-xs font-bold text-white shadow-xs transition"
                >
                    <span>Rombel</span>
                    <span data-folder-tab-count class="tabular-nums rounded-full bg-white/15 px-2 py-0.5 text-[10px] font-extrabold text-white">
                        {{ count($rombelRows) }}
                    </span>
                </button>
                <button
                    id="folder-leaderboard-tab-rayon"
                    type="button"
                    role="tab"
                    aria-selected="false"
                    data-folder-tab="rayon"
                    class="inline-flex cursor-pointer items-center gap-2 rounded-full px-5 py-2 text-xs font-bold text-[#4E565E] transition hover:text-[#1E252B]"
                >
                    <span>Rayon</span>
                    <span data-folder-tab-count class="tabular-nums rounded-full bg-[#DDD5C7]/70 px-2 py-0.5 text-[10px] font-extrabold text-[#4E565E]">
                        {{ count($rayonRows) }}
                    </span>
                </button>
            </div>

            @if ($userRayonRank !== null)
                <div
                    id="folder-leaderboard-own-rayon-pill"
                    data-own-pill="rayon"
                    class="tabular-nums hidden items-center gap-2 rounded-full border border-[#B9D4F1] bg-[#E7F1FC] px-3.5 py-1.5 text-xs font-bold text-[#346392]"
                >
                    <span class="h-1.5 w-1.5 rounded-full bg-[#69A1D4]"></span>
                    <span>Rayon Anda: <strong>{{ $userRayonName }}</strong> &middot; Peringkat #{{ $userRayonRank }}</span>
                </div>
            @endif
        </div>

        {{-- Pencarian Client-Side --}}
        <div class="relative w-full md:w-72">
            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[#7C7A72]" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                <path d="M9 15a6 6 0 1 0 0-12 6 6 0 0 0 0 12Zm6.5 1.5L13.25 14.25" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <input
                id="folder-leaderboard-search"
                type="search"
                data-folder-search
                placeholder="Cari nama rombel atau rayon..."
                autocomplete="off"
                class="w-full rounded-full border border-[#D5CEC0] bg-white py-2 pl-10 pr-4 text-xs font-medium text-[#1E252B] placeholder:text-[#7C7A72] outline-none transition focus:border-[#69A1D4] focus:ring-2 focus:ring-[#69A1D4]/25"
            >
        </div>
    </div>

    {{-- Panel Konten: Rombel & Rayon --}}
    @foreach ($datasets as $tabKey => $dataset)
        @php
            $rows = $dataset['rows'];
            $topThree = array_slice($rows, 0, 3);
            $isInitialTab = $tabKey === 'rombel';
        @endphp

        <div
            id="folder-leaderboard-panel-{{ $tabKey }}"
            data-folder-panel="{{ $tabKey }}"
            class="{{ $isInitialTab ? '' : 'hidden' }} space-y-6"
        >
            {{-- 1. Strip 3 Besar Editorial Honor Roll --}}
            @if (count($topThree) > 0)
                <div id="folder-leaderboard-{{ $tabKey }}-spotlight" data-spotlight-strip class="grid gap-4 md:grid-cols-3">
                    @foreach ($topThree as $index => $row)
                        @php
                            $theme = $topCardThemes[$index];
                            $isOwn = $dataset['ownId'] !== null && (int) $row['id'] === (int) $dataset['ownId'];
                            $hasAward = (bool) ($row[$dataset['badgeKey']] ?? false);
                        @endphp
                        <article
                            id="folder-leaderboard-{{ $tabKey }}-top-{{ $index }}"
                            class="relative flex flex-col justify-between rounded-2xl border border-[#E5DEC9] border-t-[3px] {{ $theme['topBorder'] }} bg-white p-5 shadow-[0_8px_24px_-14px_rgba(30,37,43,0.14)] transition hover:-translate-y-0.5"
                        >
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <span class="tabular-nums inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-[11px] font-extrabold {{ $theme['badge'] }}">
                                        @if ($index === 0)
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path d="M10 2.5l2.2 4.46 4.92.72-3.56 3.47.84 4.9L10 13.73 5.6 16.05l.84-4.9L2.88 7.68l4.92-.72L10 2.5z"/>
                                            </svg>
                                        @endif
                                        <span>{{ $theme['label'] }}</span>
                                    </span>

                                    <div class="flex flex-wrap justify-end gap-1.5">
                                        @if ($isOwn)
                                            <span class="rounded-full border border-[#B9D4F1] bg-[#E7F1FC] px-2.5 py-0.5 text-[10px] font-extrabold text-[#346392]">
                                                {{ $dataset['ownTag'] }}
                                            </span>
                                        @endif
                                        @if ($hasAward)
                                            <span class="rounded-full border border-[#C5D6B0] bg-[#EDF3E4] px-2.5 py-0.5 text-[10px] font-extrabold text-[#4E6330]">
                                                {{ $dataset['badgeText'] }}
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <h2 class="mt-4 text-lg font-extrabold tracking-tight text-[#1E252B]">
                                    {{ $row['name'] }}
                                </h2>
                                <p class="tabular-nums mt-1 text-xs text-[#7C7A72]">
                                    {{ $row['member_count'] }} anggota aktif &middot; {{ $row['verified_weeks'] ?? 0 }} Jumat terverifikasi
                                </p>
                            </div>

                            <div class="mt-5 border-t border-[#EFE8D8] pt-4">
                                <div class="flex items-baseline justify-between gap-2">
                                    <div class="tabular-nums">
                                        <span class="font-['Fraunces',serif] text-2xl font-extrabold text-[#1E252B]">
                                            {{ number_format((float) $row['total_points'], 1) }}
                                        </span>
                                        <span class="ml-0.5 text-xs font-bold text-[#7C7A72]">pts</span>
                                    </div>
                                    <span class="tabular-nums text-xs font-extrabold {{ $theme['accent'] }}">
                                        {{ $row['consistency_pct'] }}% aktif
                                    </span>
                                </div>
                                <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-[#EFE8D8]">
                                    <div class="h-full rounded-full {{ $theme['bar'] }}" style="width: {{ $row['consistency_pct'] }}%"></div>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif

            {{-- 2. Tabel Klasemen Editorial Lengkap --}}
            <div id="folder-leaderboard-{{ $tabKey }}-table-card" class="overflow-hidden rounded-2xl border border-[#E5DEC9] bg-white shadow-[0_8px_24px_-14px_rgba(30,37,43,0.12)]">
                <div class="flex flex-col justify-between gap-1 border-b border-[#EFE8D8] bg-[#FAF3E5] px-5 py-4 sm:flex-row sm:items-center sm:px-6">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#E87B5A]">
                            KLASEMEN LENGKAP {{ strtoupper($dataset['entityLabel']) }}
                        </p>
                        <h3 class="mt-0.5 text-sm font-extrabold text-[#1E252B]">
                            Urutan Konsistensi Partisipasi Mingguan
                        </h3>
                    </div>
                    <p class="tabular-nums text-xs font-semibold text-[#7C7A72]">
                        Menampilkan <span data-visible-count="{{ $tabKey }}" class="font-extrabold text-[#1E252B]">{{ count($rows) }}</span> dari {{ count($rows) }} {{ strtolower($dataset['entityLabel']) }}
                    </p>
                </div>

                @if (count($rows) > 0)
                    <div class="overflow-x-auto">
                        <table id="folder-leaderboard-{{ $tabKey }}-table" class="w-full min-w-[640px] border-collapse text-left">
                            <thead>
                                <tr class="border-b border-[#DDD5C7] bg-white text-[11px] font-bold uppercase tracking-[0.06em] text-[#7C7A72]">
                                    <th class="w-24 py-3.5 pl-5 pr-3 sm:pl-6">Peringkat</th>
                                    <th class="px-3 py-3.5">{{ $dataset['entityLabel'] }}</th>
                                    <th class="px-3 py-3.5 text-right">Anggota Aktif</th>
                                    <th class="px-3 py-3.5 text-right">Setoran Sah</th>
                                    <th class="w-56 px-3 py-3.5">Tingkat Keaktifan</th>
                                    <th class="py-3.5 pl-3 pr-5 text-right sm:pr-6">Total Poin</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#DDD5C7] text-sm">
                                @foreach ($rows as $index => $row)
                                    @php
                                        $rankNum = $index + 1;
                                        $rankText = str_pad((string) $rankNum, 2, '0', STR_PAD_LEFT);
                                        $isOwn = $dataset['ownId'] !== null && (int) $row['id'] === (int) $dataset['ownId'];
                                        $hasAward = (bool) ($row[$dataset['badgeKey']] ?? false);
                                        $pct = (int) $row['consistency_pct'];

                                        $rankBadgeClass = match ($index) {
                                            0 => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]',
                                            1 => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]',
                                            2 => 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]',
                                            default => 'border-[#DDD5C7] bg-[#FAF5EB] text-[#5C584F]',
                                        };

                                        $barColor = match (true) {
                                            $pct >= 80 => 'bg-[#8FA36B]',
                                            $pct >= 40 => 'bg-[#69A1D4]',
                                            $pct > 0 => 'bg-[#E87B5A]',
                                            default => 'bg-[#D6CFC0]',
                                        };
                                    @endphp
                                    <tr
                                        id="folder-leaderboard-{{ $tabKey }}-item-{{ $index }}"
                                        data-lb-row="{{ $tabKey }}"
                                        data-lb-name="{{ strtolower($row['name']) }}"
                                        class="transition-colors {{ $isOwn ? 'bg-[#FAF5EB]/90' : 'hover:bg-[#FAF5EB]/55' }}"
                                    >
                                        <td class="py-3.5 pl-5 pr-3 sm:pl-6 {{ $isOwn ? 'border-l-[3px] border-l-[#69A1D4]' : '' }}">
                                            <span
                                                id="folder-leaderboard-{{ $tabKey }}-rank-{{ $index }}"
                                                class="tabular-nums inline-flex h-8 w-8 items-center justify-center rounded-xl border text-xs font-extrabold {{ $rankBadgeClass }}"
                                            >
                                                {{ $rankText }}
                                            </span>
                                        </td>

                                        <td class="px-3 py-3.5">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span id="folder-leaderboard-{{ $tabKey }}-name-{{ $index }}" class="font-bold text-[#1E252B]">
                                                    {{ $row['name'] }}
                                                </span>
                                                @if ($isOwn)
                                                    <span class="rounded-full border border-[#B9D4F1] bg-[#E7F1FC] px-2 py-0.5 text-[10px] font-extrabold text-[#346392]">
                                                        {{ $dataset['ownTag'] }}
                                                    </span>
                                                @endif
                                                @if ($hasAward)
                                                    <span
                                                        id="folder-leaderboard-{{ $tabKey }}-badge-{{ $index }}"
                                                        class="rounded-full border border-[#C5D6B0] bg-[#EDF3E4] px-2.5 py-0.5 text-[10px] font-extrabold text-[#4E6330]"
                                                    >
                                                        {{ $dataset['badgeText'] }}
                                                    </span>
                                                @endif
                                            </div>
                                        </td>

                                        <td id="folder-leaderboard-{{ $tabKey }}-members-{{ $index }}" class="tabular-nums whitespace-nowrap px-3 py-3.5 text-right text-xs font-semibold text-[#4E565E]">
                                            {{ $row['member_count'] }} siswa
                                        </td>

                                        <td class="tabular-nums whitespace-nowrap px-3 py-3.5 text-right text-xs font-semibold text-[#4E565E]">
                                            {{ $row['verified_weeks'] ?? 0 }} Jumat
                                        </td>

                                        <td class="px-3 py-3.5">
                                            <div class="flex items-center gap-3">
                                                <div class="h-2 flex-1 overflow-hidden rounded-full bg-[#EFE8D8]">
                                                    <div class="h-full rounded-full {{ $barColor }}" style="width: {{ $pct }}%"></div>
                                                </div>
                                                <span class="tabular-nums w-10 text-right text-xs font-extrabold text-[#1E252B]">
                                                    {{ $pct }}%
                                                </span>
                                            </div>
                                        </td>

                                        <td id="folder-leaderboard-{{ $tabKey }}-score-{{ $index }}" class="tabular-nums whitespace-nowrap py-3.5 pl-3 pr-5 text-right sm:pr-6">
                                            <span class="text-sm font-extrabold text-[#1E252B]">{{ number_format((float) $row['total_points'], 1) }}</span>
                                            <span class="ml-0.5 text-[11px] font-semibold text-[#7C7A72]">pts</span>
                                        </td>
                                    </tr>
                                @endforeach

                                <tr data-search-empty="{{ $tabKey }}" class="hidden">
                                    <td colspan="6" class="py-10 text-center text-xs font-medium text-[#7C7A72]">
                                        Tidak ada {{ strtolower($dataset['entityLabel']) }} yang cocok dengan kata kunci pencarian.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                @else
                    <p id="folder-leaderboard-{{ $tabKey }}-empty" class="px-6 py-10 text-center text-xs text-[#7C7A72]">
                        {{ $dataset['emptyText'] }}
                    </p>
                @endif

                <div class="border-t border-[#EFE8D8] bg-[#FAF5EB]/55 px-5 py-3 text-[11px] text-[#7C7A72] sm:px-6">
                    Peringkat disusun berdasarkan akumulasi persentase keaktifan anggota setiap Jumat terverifikasi (bukan perbandingan nominal rupiah pribadi).
                </div>
            </div>
        </div>
    @endforeach
</section>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-folder-root]').forEach((root) => {
            const tabs = Array.from(root.querySelectorAll('[data-folder-tab]'));
            const panels = Array.from(root.querySelectorAll('[data-folder-panel]'));
            const ownPills = Array.from(root.querySelectorAll('[data-own-pill]'));
            const searchInput = root.querySelector('[data-folder-search]');
            let activeTab = 'rombel';

            function applySearchFilter() {
                const query = (searchInput?.value || '').trim().toLowerCase();
                const activePanel = root.querySelector(`[data-folder-panel="${activeTab}"]`);
                if (!activePanel) return;

                const rows = Array.from(activePanel.querySelectorAll(`[data-lb-row="${activeTab}"]`));
                const emptyRow = activePanel.querySelector(`[data-search-empty="${activeTab}"]`);
                const countEl = activePanel.querySelector(`[data-visible-count="${activeTab}"]`);
                const spotlight = activePanel.querySelector('[data-spotlight-strip]');

                let visible = 0;
                rows.forEach((row) => {
                    const name = row.dataset.lbName || '';
                    const matched = query === '' || name.includes(query);
                    row.classList.toggle('hidden', !matched);
                    if (matched) visible += 1;
                });

                if (countEl) {
                    countEl.textContent = String(visible);
                }
                if (emptyRow) {
                    emptyRow.classList.toggle('hidden', visible > 0 || rows.length === 0);
                }
                if (spotlight) {
                    spotlight.classList.toggle('hidden', query !== '');
                }
            }

            function switchTab(target) {
                activeTab = target;

                tabs.forEach((btn) => {
                    const isActive = btn.dataset.folderTab === target;
                    btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
                    btn.className = isActive
                        ? 'inline-flex cursor-pointer items-center gap-2 rounded-full bg-[#232F3A] px-5 py-2 text-xs font-bold text-white shadow-xs transition'
                        : 'inline-flex cursor-pointer items-center gap-2 rounded-full px-5 py-2 text-xs font-bold text-[#4E565E] transition hover:text-[#1E252B]';

                    const badge = btn.querySelector('[data-folder-tab-count]');
                    if (badge) {
                        badge.className = isActive
                            ? 'tabular-nums rounded-full bg-white/15 px-2 py-0.5 text-[10px] font-extrabold text-white'
                            : 'tabular-nums rounded-full bg-[#DDD5C7]/70 px-2 py-0.5 text-[10px] font-extrabold text-[#4E565E]';
                    }
                });

                panels.forEach((panel) => {
                    panel.classList.toggle('hidden', panel.dataset.folderPanel !== target);
                });

                ownPills.forEach((pill) => {
                    const show = pill.dataset.ownPill === target;
                    pill.classList.toggle('hidden', !show);
                    pill.classList.toggle('inline-flex', show);
                });

                applySearchFilter();
            }

            tabs.forEach((tab) => {
                tab.addEventListener('click', () => switchTab(tab.dataset.folderTab));
            });

            if (searchInput) {
                searchInput.addEventListener('input', applySearchFilter);
            }
        });
    });
</script>
