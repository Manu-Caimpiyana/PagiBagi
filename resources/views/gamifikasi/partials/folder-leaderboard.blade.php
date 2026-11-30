@props([
    'leaderboards',
])

@php
    $barColors = ['bg-[#8FA36B]', 'bg-[#E87B5A]', 'bg-[#69A1D4]'];
    $rankStyles = [
        'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]',
        'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]',
        'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]',
    ];
@endphp

<section id="folder-leaderboard-section" class="pb-dashboard-card overflow-hidden" data-folder-root>
    {{-- Tab Atas Menempel --}}
    <div id="folder-leaderboard-tabs" class="flex flex-wrap items-end gap-1.5 border-b border-[#E5DEC9] bg-[#EFE8D8] px-4 pt-3 text-xs font-extrabold">
        <button
            id="folder-leaderboard-tab-rombel"
            type="button"
            data-folder-tab="rombel"
            class="cursor-pointer rounded-t-xl border border-b-0 border-[#E5DEC9] bg-white px-4 py-2 text-[#1E252B]"
        >
            Rombel
        </button>
        <button
            id="folder-leaderboard-tab-rayon"
            type="button"
            data-folder-tab="rayon"
            class="cursor-pointer rounded-t-xl border border-b-0 border-[#D6CFC0] bg-[#E7F1FC] px-4 py-2 text-[#346392] hover:bg-white"
        >
            Rayon
        </button>
    </div>

    <div class="p-6">
        {{-- Panel Rombel --}}
        <div id="folder-leaderboard-panel-rombel" data-folder-panel="rombel" class="space-y-4">
            @forelse ($leaderboards['rombels'] as $index => $row)
                @php
                    $rankText = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
                    $rankClass = $rankStyles[$index] ?? 'border-[#DDD5C7] bg-[#FAF5EB] text-[#4E565E]';
                    $barClass = $barColors[$index % 3];
                @endphp
                <div id="folder-leaderboard-rombel-item-{{ $index }}">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <span id="folder-leaderboard-rombel-rank-{{ $index }}" class="tabular-nums flex h-7 w-7 items-center justify-center rounded-lg border text-xs font-extrabold {{ $rankClass }}">{{ $rankText }}</span>
                            <div>
                                <p id="folder-leaderboard-rombel-name-{{ $index }}" class="text-sm font-bold text-[#1E252B]">{{ $row['name'] }}</p>
                                <p id="folder-leaderboard-rombel-members-{{ $index }}" class="tabular-nums text-[11px] text-[#7C7A72]">{{ $row['member_count'] }} anggota aktif</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            @if ($row['satu_kelas_kompak'])
                                <span id="folder-leaderboard-rombel-badge-{{ $index }}" class="rounded-full border border-[#C5D6B0] bg-[#EDF3E4] px-2.5 py-0.5 text-[10px] font-extrabold text-[#4E6330]">
                                    Satu Kelas Kompak
                                </span>
                            @endif
                            <span id="folder-leaderboard-rombel-score-{{ $index }}" class="tabular-nums text-xs font-extrabold text-[#1E252B]">
                                {{ number_format((float) $row['total_points'], 1) }} pts &middot; {{ $row['consistency_pct'] }}%
                            </span>
                        </div>
                    </div>
                    <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-[#EFE8D8]">
                        <div class="h-full rounded-full {{ $barClass }}" style="width: {{ $row['consistency_pct'] }}%"></div>
                    </div>
                </div>
            @empty
                <p id="folder-leaderboard-rombel-empty" class="py-4 text-center text-xs text-[#7C7A72]">Belum ada data partisipasi rombel terverifikasi.</p>
            @endforelse
        </div>

        {{-- Panel Rayon --}}
        <div id="folder-leaderboard-panel-rayon" data-folder-panel="rayon" class="hidden space-y-4">
            @forelse ($leaderboards['rayons'] as $index => $row)
                @php
                    $rankText = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
                    $rankClass = $rankStyles[$index] ?? 'border-[#DDD5C7] bg-[#FAF5EB] text-[#4E565E]';
                    $barClass = $barColors[$index % 3];
                @endphp
                <div id="folder-leaderboard-rayon-item-{{ $index }}">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <span id="folder-leaderboard-rayon-rank-{{ $index }}" class="tabular-nums flex h-7 w-7 items-center justify-center rounded-lg border text-xs font-extrabold {{ $rankClass }}">{{ $rankText }}</span>
                            <div>
                                <p id="folder-leaderboard-rayon-name-{{ $index }}" class="text-sm font-bold text-[#1E252B]">{{ $row['name'] }}</p>
                                <p id="folder-leaderboard-rayon-members-{{ $index }}" class="tabular-nums text-[11px] text-[#7C7A72]">{{ $row['member_count'] }} anggota aktif</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            @if ($row['rayon_teraktif'])
                                <span id="folder-leaderboard-rayon-badge-{{ $index }}" class="rounded-full border border-[#C5D6B0] bg-[#EDF3E4] px-2.5 py-0.5 text-[10px] font-extrabold text-[#4E6330]">
                                    Rayon Teraktif
                                </span>
                            @endif
                            <span id="folder-leaderboard-rayon-score-{{ $index }}" class="tabular-nums text-xs font-extrabold text-[#1E252B]">
                                {{ number_format((float) $row['total_points'], 1) }} pts &middot; {{ $row['consistency_pct'] }}%
                            </span>
                        </div>
                    </div>
                    <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-[#EFE8D8]">
                        <div class="h-full rounded-full {{ $barClass }}" style="width: {{ $row['consistency_pct'] }}%"></div>
                    </div>
                </div>
            @empty
                <p id="folder-leaderboard-rayon-empty" class="py-4 text-center text-xs text-[#7C7A72]">Belum ada data partisipasi rayon terverifikasi.</p>
            @endforelse
        </div>
    </div>
</section>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-folder-root]').forEach((root) => {
            const tabs = root.querySelectorAll('[data-folder-tab]');
            const panels = root.querySelectorAll('[data-folder-panel]');

            tabs.forEach((tab) => {
                tab.addEventListener('click', () => {
                    const target = tab.dataset.folderTab;

                    tabs.forEach((btn) => {
                        const isActive = btn.dataset.folderTab === target;
                        btn.classList.toggle('bg-white', isActive);
                        btn.classList.toggle('text-[#1E252B]', isActive);
                        btn.classList.toggle('border-[#E5DEC9]', isActive);
                        btn.classList.toggle('border-[#D6CFC0]', !isActive);
                    });

                    panels.forEach((panel) => {
                        panel.classList.toggle('hidden', panel.dataset.folderPanel !== target);
                    });
                });
            });
        });
    });
</script>
