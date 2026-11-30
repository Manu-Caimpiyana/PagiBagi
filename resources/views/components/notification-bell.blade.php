@php
    $bellUser = auth()->user();
    $initialUnreadCount = $bellUser ? $bellUser->unreadNotifications()->count() : 0;
    $initialItems = $bellUser ? $bellUser->notifications()->latest()->take(10)->get() : collect();
@endphp

<div
    id="notif-bell-root"
    class="relative"
    data-notif-root
    data-summary-url="{{ route('notifikasi.summary') }}"
    data-read-all-url="{{ route('notifikasi.read-all') }}"
>
    <button
        id="notif-bell-toggle"
        type="button"
        data-notif-toggle
        title="Notifikasi"
        aria-label="Notifikasi"
        aria-expanded="false"
        class="relative inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-xl bg-white/15 text-white transition hover:bg-white/25"
    >
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
            <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
        </svg>
        <span
            id="notif-bell-badge"
            data-notif-badge
            class="tabular-nums absolute -right-1.5 -top-1.5 inline-flex min-w-[18px] items-center justify-center rounded-full bg-[#E87B5A] px-1 py-0.5 text-[10px] font-extrabold leading-none text-white {{ $initialUnreadCount === 0 ? 'hidden' : '' }}"
        >
            {{ $initialUnreadCount }}
        </span>
    </button>

    <div
        id="notif-bell-dropdown"
        data-notif-dropdown
        class="absolute right-0 z-50 mt-2 hidden w-80 overflow-hidden rounded-2xl border border-[#E5DEC9] bg-white text-[#1E252B] shadow-lg sm:w-96"
    >
        <div class="flex items-center justify-between gap-2 border-b border-[#EFE8D8] bg-[#FAF3E5] px-4 py-3">
            <p id="notif-bell-heading" class="text-xs font-extrabold uppercase tracking-wider text-[#1E252B]">Notifikasi</p>
            <button
                id="notif-bell-read-all"
                type="button"
                data-notif-read-all
                class="cursor-pointer text-[11px] font-bold text-[#346392] transition hover:underline {{ $initialUnreadCount === 0 ? 'hidden' : '' }}"
            >
                Tandai semua dibaca
            </button>
        </div>

        <div id="notif-bell-list" data-notif-list class="max-h-80 divide-y divide-[#EFE8D8] overflow-y-auto">
            @forelse ($initialItems as $notification)
                @php
                    $data = is_array($notification->data) ? $notification->data : [];
                    $isUnread = is_null($notification->read_at);
                @endphp
                <a
                    id="notif-bell-item-{{ $notification->id }}"
                    href="{{ route('notifikasi.open', $notification->id) }}"
                    class="block px-4 py-3 transition hover:bg-[#FAF5EB] {{ $isUnread ? 'bg-[#E7F1FC]/60' : 'bg-white' }}"
                >
                    <div class="flex items-start justify-between gap-2">
                        <p id="notif-bell-item-title-{{ $notification->id }}" class="text-xs font-extrabold text-[#1E252B]">{{ $data['title'] ?? 'Notifikasi' }}</p>
                        @if ($isUnread)
                            <span id="notif-bell-item-dot-{{ $notification->id }}" class="mt-1 h-2 w-2 shrink-0 rounded-full bg-[#E87B5A]"></span>
                        @endif
                    </div>
                    <p id="notif-bell-item-msg-{{ $notification->id }}" class="mt-1 line-clamp-2 text-[11px] leading-relaxed text-[#4E565E]">{{ $data['message'] ?? '' }}</p>
                    <p id="notif-bell-item-time-{{ $notification->id }}" class="mt-1 text-[10px] font-semibold text-[#7C7A72]">{{ $notification->created_at?->diffForHumans() }}</p>
                </a>
            @empty
                <div id="notif-bell-empty" class="px-4 py-8 text-center text-xs text-[#7C7A72]">
                    Belum ada notifikasi saat ini.
                </div>
            @endforelse
        </div>

        <div class="border-t border-[#EFE8D8] bg-[#FAF5EB] px-4 py-2.5 text-center">
            <a id="notif-bell-view-all" href="{{ route('notifikasi.index') }}" class="text-xs font-extrabold text-[#1E252B] transition hover:text-[#E87B5A]">
                Lihat semua notifikasi &rarr;
            </a>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-notif-root]').forEach((root) => {
            const toggleBtn = root.querySelector('[data-notif-toggle]');
            const dropdown = root.querySelector('[data-notif-dropdown]');
            const badge = root.querySelector('[data-notif-badge]');
            const listEl = root.querySelector('[data-notif-list]');
            const readAllBtn = root.querySelector('[data-notif-read-all]');
            const summaryUrl = root.dataset.summaryUrl;
            const readAllUrl = root.dataset.readAllUrl;
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            if (!toggleBtn || !dropdown || !badge || !listEl || !summaryUrl) {
                return;
            }

            let pollTimer = null;

            const renderSummary = (data) => {
                const count = Number(data.unread_count || 0);
                badge.textContent = String(count);
                badge.classList.toggle('hidden', count === 0);
                if (readAllBtn) {
                    readAllBtn.classList.toggle('hidden', count === 0);
                }

                listEl.replaceChildren();
                const items = Array.isArray(data.items) ? data.items : [];

                if (items.length === 0) {
                    const empty = document.createElement('div');
                    empty.className = 'px-4 py-8 text-center text-xs text-[#7C7A72]';
                    empty.textContent = 'Belum ada notifikasi saat ini.';
                    listEl.appendChild(empty);
                    return;
                }

                items.forEach((item) => {
                    const link = document.createElement('a');
                    link.href = item.open_url;
                    link.className = `block px-4 py-3 transition hover:bg-[#FAF5EB] ${item.is_unread ? 'bg-[#E7F1FC]/60' : 'bg-white'}`;

                    const header = document.createElement('div');
                    header.className = 'flex items-start justify-between gap-2';

                    const title = document.createElement('p');
                    title.className = 'text-xs font-extrabold text-[#1E252B]';
                    title.textContent = item.title || 'Notifikasi';
                    header.appendChild(title);

                    if (item.is_unread) {
                        const dot = document.createElement('span');
                        dot.className = 'mt-1 h-2 w-2 shrink-0 rounded-full bg-[#E87B5A]';
                        header.appendChild(dot);
                    }

                    const msg = document.createElement('p');
                    msg.className = 'mt-1 line-clamp-2 text-[11px] leading-relaxed text-[#4E565E]';
                    msg.textContent = item.message || '';

                    const time = document.createElement('p');
                    time.className = 'mt-1 text-[10px] font-semibold text-[#7C7A72]';
                    time.textContent = item.time_ago || '';

                    link.appendChild(header);
                    link.appendChild(msg);
                    link.appendChild(time);
                    listEl.appendChild(link);
                });
            };

            const fetchSummary = async () => {
                if (document.hidden) {
                    return;
                }

                try {
                    const response = await fetch(summaryUrl, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });

                    if (response.status === 401 || response.status === 419 || response.redirected) {
                        if (pollTimer) {
                            clearInterval(pollTimer);
                            pollTimer = null;
                        }
                        return;
                    }

                    if (response.ok) {
                        const data = await response.json();
                        renderSummary(data);
                    }
                } catch {
                    // Abaikan gangguan jaringan sementara
                }
            };

            toggleBtn.addEventListener('click', (event) => {
                event.stopPropagation();
                const willOpen = dropdown.classList.contains('hidden');
                dropdown.classList.toggle('hidden', !willOpen);
                toggleBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            });

            document.addEventListener('click', (event) => {
                if (!root.contains(event.target)) {
                    dropdown.classList.add('hidden');
                    toggleBtn.setAttribute('aria-expanded', 'false');
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    dropdown.classList.add('hidden');
                    toggleBtn.setAttribute('aria-expanded', 'false');
                }
            });

            if (readAllBtn && readAllUrl) {
                readAllBtn.addEventListener('click', async () => {
                    const response = await fetch(readAllUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });

                    if (response.ok) {
                        await fetchSummary();
                    }
                });
            }

            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) {
                    fetchSummary();
                }
            });

            pollTimer = setInterval(fetchSummary, 30000);
        });
    });
</script>
