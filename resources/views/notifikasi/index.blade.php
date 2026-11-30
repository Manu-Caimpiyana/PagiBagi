@extends('layouts.app')

@section('title', 'Pusat Notifikasi — Pagi Berbagi')

@section('header_hero')
    <div id="notifikasi-hero" class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p id="notifikasi-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#E8F2FC]">
                PUSAT PEMBERITAHUAN
            </p>
            <h1 id="notifikasi-heading" class="mt-1 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                Notifikasi Anda
            </h1>
            <p id="notifikasi-subtitle" class="mt-1.5 text-sm text-[#E8F2FC]">
                Pantau seluruh pemberitahuan verifikasi, persetujuan, dan tindak lanjut tugas Anda di Pagi Berbagi.
            </p>
        </div>

        @if ($unreadCount > 0)
            <form id="notifikasi-read-all-form" method="POST" action="{{ route('notifikasi.read-all') }}">
                @csrf
                <button id="notifikasi-read-all-btn" type="submit" class="cursor-pointer rounded-full bg-white px-5 py-2.5 text-xs font-extrabold text-[#1E252B] shadow-xs transition hover:bg-[#FAF5EB]">
                    Tandai Semua Dibaca
                </button>
            </form>
        @endif
    </div>
@endsection

@section('content')
    <div class="space-y-6">
        <section id="notifikasi-card" class="pb-notebook-card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#EFE8D8] bg-[#FAF3E5] px-6 pt-4">
                <div class="flex items-center gap-6 text-xs font-bold">
                    <a
                        id="notifikasi-tab-unread"
                        href="{{ route('notifikasi.index', ['tab' => 'unread']) }}"
                        class="inline-flex items-center gap-1.5 border-b-2 pb-3 transition {{ $activeTab === 'unread' ? 'border-[#1E252B] text-[#1E252B]' : 'border-transparent text-[#7C7A72] hover:text-[#1E252B]' }}"
                    >
                        <span>Belum Dibaca</span>
                        <span id="notifikasi-unread-count" class="tabular-nums rounded-full border border-[#B9D4F1] bg-[#E7F1FC] px-2 py-0.5 text-[10px] text-[#346392]">{{ $unreadCount }}</span>
                    </a>
                    <a
                        id="notifikasi-tab-all"
                        href="{{ route('notifikasi.index', ['tab' => 'all']) }}"
                        class="inline-flex items-center gap-1.5 border-b-2 pb-3 transition {{ $activeTab === 'all' ? 'border-[#1E252B] text-[#1E252B]' : 'border-transparent text-[#7C7A72] hover:text-[#1E252B]' }}"
                    >
                        <span>Semua</span>
                        <span id="notifikasi-total-count" class="tabular-nums rounded-full border border-[#DDD5C7] bg-white px-2 py-0.5 text-[10px]">{{ $totalCount }}</span>
                    </a>
                </div>
            </div>

            <div id="notifikasi-list" class="divide-y divide-[#DDD5C7]">
                @forelse ($notifications as $notification)
                    @php
                        $data = is_array($notification->data) ? $notification->data : [];
                        $isUnread = is_null($notification->read_at);
                    @endphp
                    <a
                        id="notifikasi-item-{{ $notification->id }}"
                        href="{{ route('notifikasi.open', $notification->id) }}"
                        class="flex items-start justify-between gap-4 px-6 py-4 transition hover:bg-[#FAF5EB] {{ $isUnread ? 'bg-[#E7F1FC]/50' : 'bg-white' }}"
                    >
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                @if ($isUnread)
                                    <span id="notifikasi-item-dot-{{ $notification->id }}" class="h-2 w-2 shrink-0 rounded-full bg-[#E87B5A]"></span>
                                @endif
                                <p id="notifikasi-item-title-{{ $notification->id }}" class="text-sm font-extrabold text-[#1E252B]">{{ $data['title'] ?? 'Notifikasi' }}</p>
                            </div>
                            <p id="notifikasi-item-msg-{{ $notification->id }}" class="text-xs leading-relaxed text-[#4E565E]">{{ $data['message'] ?? '' }}</p>
                            <p id="notifikasi-item-time-{{ $notification->id }}" class="tabular-nums text-[11px] font-semibold text-[#7C7A72]">
                                {{ $notification->created_at?->translatedFormat('d F Y, H:i') }} &middot; {{ $notification->created_at?->diffForHumans() }}
                            </p>
                        </div>

                        <span id="notifikasi-item-open-{{ $notification->id }}" class="shrink-0 rounded-full border border-[#2C343C] bg-white px-3.5 py-1.5 text-[11px] font-extrabold text-[#1E252B]">
                            Buka &rarr;
                        </span>
                    </a>
                @empty
                    <div id="notifikasi-empty" class="px-6 py-12 text-center text-sm text-[#7C7A72]">
                        {{ $activeTab === 'unread' ? 'Tidak ada notifikasi yang belum dibaca.' : 'Belum ada riwayat notifikasi.' }}
                    </div>
                @endforelse
            </div>

            @if ($notifications->hasPages())
                <div id="notifikasi-pagination" class="border-t border-[#EFE8D8] bg-white px-6 py-4">
                    {{ $notifications->links() }}
                </div>
            @endif
        </section>
    </div>
@endsection
