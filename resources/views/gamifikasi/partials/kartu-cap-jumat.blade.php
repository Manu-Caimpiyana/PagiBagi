@php
    $slotStyles = [
        'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]',
        'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]',
        'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]',
    ];

    $badges = [
        ['label' => 'Infak Pertama', 'active' => $personalStats['badges']['infak_pertama'] ?? false],
        ['label' => 'Konsisten 4 Minggu', 'active' => $personalStats['badges']['konsisten_4_minggu'] ?? false],
        ['label' => 'Satu Kelas Kompak', 'active' => $isRombelKompak ?? false],
        ['label' => 'Rayon Teraktif', 'active' => $isRayonTeraktif ?? false],
    ];
@endphp

<section id="kartu-cap-jumat-section" class="pb-dashboard-card p-6">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#EFE8D8] pb-4">
        <div>
            <p id="kartu-cap-jumat-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#7C7A72]">
                KARTU CAP JUMAT
            </p>
            <p id="kartu-cap-jumat-points" class="tabular-nums mt-1 text-xl font-extrabold text-[#1E252B]">
                {{ $personalStats['total_points'] }} Poin Partisipasi
            </p>
        </div>

        <span id="kartu-cap-jumat-streak" class="tabular-nums inline-flex items-center rounded-full border border-[#C5D6B0] bg-[#EDF3E4] px-3.5 py-1 text-xs font-extrabold text-[#4E6330]">
            {{ $personalStats['current_streak'] }} Minggu Berturut
        </span>
    </div>

    <div id="kartu-cap-jumat-slots" class="mt-5 grid grid-cols-4 gap-3">
        @foreach ($personalStats['stamp_slots'] as $index => $slot)
            @if ($slot['filled'])
                @php
                    $style = $slotStyles[$index % 3];
                @endphp
                <div id="kartu-cap-jumat-slot-{{ $index }}" class="flex flex-col items-center justify-center rounded-xl border px-2 py-3 text-center {{ $style }}">
                    <span class="text-base font-extrabold leading-none">&#10003;</span>
                    <span class="tabular-nums mt-1 text-[10px] font-bold">{{ $slot['date_label'] }}</span>
                </div>
            @else
                <div id="kartu-cap-jumat-slot-{{ $index }}" class="flex flex-col items-center justify-center rounded-xl border border-dashed border-[#D6CFC0] bg-[#FAF7F0] px-2 py-3 text-center text-[#9E978B]">
                    <span class="tabular-nums text-xs font-bold">#{{ $slot['slot'] }}</span>
                    <span class="mt-0.5 text-[10px]">Kosong</span>
                </div>
            @endif
        @endforeach
    </div>

    <div id="kartu-cap-jumat-badges-section" class="mt-5 border-t border-[#EFE8D8] pt-4">
        <p id="kartu-cap-jumat-badges-heading" class="text-[11px] font-bold uppercase tracking-wider text-[#7C7A72]">Lencana Otomatis</p>
        <div id="kartu-cap-jumat-badges-list" class="mt-2.5 flex flex-wrap gap-2">
            @foreach ($badges as $badge)
                @if ($badge['active'])
                    <span id="kartu-cap-jumat-badge-{{ $loop->index }}" class="inline-flex items-center gap-1 rounded-full border border-[#C5D6B0] bg-[#EDF3E4] px-3 py-1 text-[11px] font-extrabold text-[#4E6330]">
                        <span>&#9733;</span>
                        <span>{{ $badge['label'] }}</span>
                    </span>
                @else
                    <span id="kartu-cap-jumat-badge-{{ $loop->index }}" class="inline-flex items-center gap-1 rounded-full border border-[#DDD5C7] bg-[#FAF5EB] px-3 py-1 text-[11px] font-semibold text-[#9E978B]">
                        <span>{{ $badge['label'] }}</span>
                    </span>
                @endif
            @endforeach
        </div>
    </div>
</section>
