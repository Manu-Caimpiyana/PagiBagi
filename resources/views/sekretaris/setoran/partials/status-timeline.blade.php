@php
    $history = is_array($submission->status_history) ? $submission->status_history : [];

    $actionMeta = [
        'submitted' => ['label' => 'Setoran Dikirim ke Guru PJ', 'dot' => 'bg-[#69A1D4]'],
        'resubmitted' => ['label' => 'Setoran Dikirim Ulang ke Guru PJ', 'dot' => 'bg-[#69A1D4]'],
        'revision_requested' => ['label' => 'Diminta Revisi oleh Guru PJ', 'dot' => 'bg-[#E87B5A]'],
        'revision_started' => ['label' => 'Mulai Diperbaiki Sekretaris', 'dot' => 'bg-[#7C7A72]'],
        'verified' => ['label' => 'Setoran Diverifikasi Guru PJ', 'dot' => 'bg-[#8FA36B]'],
    ];
@endphp

<section id="status-timeline-section" class="pb-notebook-card overflow-hidden">
    <div class="border-b border-[#EFE8D8] bg-[#FAF3E5] px-5 py-4 sm:px-6">
        <p id="status-timeline-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.08em] text-[#E87B5A]">
            JEJAK KRONOLOGIS
        </p>
        <h2 id="status-timeline-heading" class="text-base font-extrabold text-[#1E252B]">
            Timeline Riwayat Status Setoran
        </h2>
    </div>

    <div class="p-5 sm:p-6">
        @if ($history === [])
            <p id="status-timeline-empty" class="text-xs text-[#7C7A72]">
                Belum ada riwayat perubahan status yang tercatat pada setoran ini.
            </p>
        @else
            <ol id="status-timeline-list" class="relative space-y-4 border-l border-[#DDD5C7] pl-5">
                @foreach ($history as $entry)
                    @php
                        $action = $entry['action'] ?? ($entry['status'] ?? 'submitted');
                        $meta = $actionMeta[$action] ?? ['label' => ucfirst((string) $action), 'dot' => 'bg-[#7C7A72]'];
                        $formattedAt = '-';
                        if (! empty($entry['at'])) {
                            try {
                                $formattedAt = \Carbon\Carbon::parse($entry['at'])->timezone(config('app.timezone'))->translatedFormat('d M Y, H:i');
                            } catch (\Throwable) {
                                $formattedAt = (string) $entry['at'];
                            }
                        }
                    @endphp
                    <li id="status-timeline-item-{{ $loop->index }}" class="relative">
                        <span class="absolute -left-[25px] top-1.5 h-2.5 w-2.5 rounded-full ring-4 ring-white {{ $meta['dot'] }}"></span>

                        <div class="flex flex-col justify-between gap-1 sm:flex-row sm:items-center">
                            <p id="status-timeline-label-{{ $loop->index }}" class="text-xs font-extrabold text-[#1E252B]">
                                {{ $meta['label'] }}
                            </p>
                            <span id="status-timeline-time-{{ $loop->index }}" class="tabular-nums text-[11px] font-semibold text-[#7C7A72]">
                                {{ $formattedAt }}
                            </span>
                        </div>

                        <p id="status-timeline-actor-{{ $loop->index }}" class="mt-0.5 text-[11px] font-semibold text-[#4E565E]">
                            Oleh: {{ $entry['actor_name'] ?? '-' }}
                        </p>

                        @if (! empty($entry['note']))
                            <p id="status-timeline-note-{{ $loop->index }}" class="mt-1 rounded-lg border border-[#EFE8D8] bg-[#FAF5EB]/70 px-3 py-1.5 text-xs text-[#4E565E]">
                                {{ $entry['note'] }}
                            </p>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
</section>
