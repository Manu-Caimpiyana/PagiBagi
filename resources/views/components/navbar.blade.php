@props([
    'mode' => 'public',
])

@if ($mode === 'internal')
    <nav id="navbar-internal" class="relative z-20 border-b border-white/15">
        <div class="mx-auto flex h-18 max-w-6xl items-center justify-between gap-4 px-5 sm:px-8">
            <a id="navbar-internal-brand-link" href="{{ auth()->check() ? route(auth()->user()->dashboardRouteName()) : route('home') }}" class="inline-flex items-center">
                <x-brand-logo id-prefix="navbar-internal-brand" size="md" text-class="text-white" />
            </a>

            <div class="hidden items-center gap-4 text-xs font-medium md:flex lg:gap-6 lg:text-sm">
                @auth
                    @php
                        $internalActive = 'border-b-2 border-white pb-1 font-semibold text-white';
                        $internalIdle = 'text-[#E8F2FC] transition hover:text-white';
                    @endphp
                    @if (auth()->user()->role === 'sekretaris')
                        <a id="nav-sekretaris-setoran" href="{{ route('sekretaris.setoran.index') }}" class="{{ request()->routeIs('sekretaris.setoran.*') ? $internalActive : $internalIdle }}">Dashboard Rombel</a>
                        <a id="nav-sekretaris-profil" href="{{ route('siswa.profil.index') }}" class="{{ request()->routeIs('siswa.profil.*') ? $internalActive : $internalIdle }}">Profil Saya</a>
                        <a id="nav-sekretaris-leaderboard" href="{{ route('gamifikasi.index') }}" class="{{ request()->routeIs('gamifikasi.*') ? $internalActive : $internalIdle }}">Leaderboard</a>
                        <a id="nav-sekretaris-bantuan" href="{{ route('siswa.bantuan.index') }}" class="{{ request()->routeIs('siswa.bantuan.*') ? $internalActive : $internalIdle }}">Pengajuan Saya</a>
                    @elseif (auth()->user()->role === 'siswa')
                        <a id="nav-siswa-profil" href="{{ route('siswa.profil.index') }}" class="{{ request()->routeIs('siswa.profil.*') ? $internalActive : $internalIdle }}">Profil Saya</a>
                        <a id="nav-siswa-leaderboard" href="{{ route('gamifikasi.index') }}" class="{{ request()->routeIs('gamifikasi.*') ? $internalActive : $internalIdle }}">Leaderboard</a>
                        <a id="nav-siswa-bantuan" href="{{ route('siswa.bantuan.index') }}" class="{{ request()->routeIs('siswa.bantuan.*') ? $internalActive : $internalIdle }}">Pengajuan Saya</a>
                    @elseif (auth()->user()->role === 'guru_pj')
                        <div class="relative flex items-center gap-1" data-guru-nav-wrap>
                            <button
                                id="nav-guru-pj-prev"
                                type="button"
                                data-guru-nav-prev
                                aria-label="Geser menu ke kiri"
                                class="hidden h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-full bg-white/15 text-white transition hover:bg-white/25"
                            >
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="15 18 9 12 15 6"/>
                                </svg>
                            </button>

                            <div
                                id="nav-guru-pj-scroll"
                                data-guru-nav-scroll
                                class="pb-nav-scroll flex max-w-[400px] items-center gap-5 overflow-x-auto scroll-smooth py-1 lg:max-w-[470px] lg:gap-6"
                            >
                                <a id="nav-guru-pj-verifikasi" href="{{ route('guru-pj.verifikasi.index') }}" class="shrink-0 whitespace-nowrap {{ request()->routeIs('guru-pj.verifikasi.*') ? $internalActive : $internalIdle }}">Verifikasi Setoran</a>
                                <a id="nav-guru-pj-akun" href="{{ route('guru-pj.akun.index') }}" class="shrink-0 whitespace-nowrap {{ request()->routeIs('guru-pj.akun.*') ? $internalActive : $internalIdle }}">Kelola Akun</a>
                                <a id="nav-guru-pj-rombel" href="{{ route('guru-pj.rombel.index') }}" class="shrink-0 whitespace-nowrap {{ request()->routeIs('guru-pj.rombel.*', 'guru-pj.rayon.*') ? $internalActive : $internalIdle }}">Rombel &amp; Rayon</a>
                                <a id="nav-guru-pj-bantuan" href="{{ route('guru-pj.pengajuan-bantuan.index') }}" class="shrink-0 whitespace-nowrap {{ request()->routeIs('guru-pj.pengajuan-bantuan.*') ? $internalActive : $internalIdle }}">Pengajuan Bantuan</a>
                                <a id="nav-guru-pj-pengeluaran" href="{{ route('guru-pj.pengeluaran.index') }}" class="shrink-0 whitespace-nowrap {{ request()->routeIs('guru-pj.pengeluaran.*') ? $internalActive : $internalIdle }}">Pengeluaran</a>
                                <a id="nav-guru-pj-campaign" href="{{ route('guru-pj.campaign.index') }}" class="shrink-0 whitespace-nowrap {{ request()->routeIs('guru-pj.campaign.*') ? $internalActive : $internalIdle }}">Campaign</a>
                                <a id="nav-guru-pj-laporan" href="{{ route('laporan.index') }}" class="shrink-0 whitespace-nowrap {{ request()->routeIs('laporan.*') ? $internalActive : $internalIdle }}">Laporan &amp; Ekspor</a>
                            </div>

                            <button
                                id="nav-guru-pj-next"
                                type="button"
                                data-guru-nav-next
                                aria-label="Geser menu ke kanan"
                                class="hidden h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-full bg-white/15 text-white transition hover:bg-white/25"
                            >
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="9 18 15 12 9 6"/>
                                </svg>
                            </button>
                        </div>
                    @elseif (auth()->user()->role === 'kepala_sekolah')
                        <a id="nav-kepsek-persetujuan" href="{{ route('kepala-sekolah.persetujuan.index') }}" class="{{ request()->routeIs('kepala-sekolah.persetujuan.*') ? $internalActive : $internalIdle }}">Persetujuan</a>
                        <a id="nav-kepsek-laporan" href="{{ route('laporan.index') }}" class="{{ request()->routeIs('laporan.*') ? $internalActive : $internalIdle }}">Laporan &amp; Ekspor</a>
                    @endif
                @endauth
            </div>

            <div class="flex items-center gap-2.5">
                @auth
                    @if (in_array(auth()->user()->role, ['guru_pj', 'kepala_sekolah', 'sekretaris'], true))
                        <x-notification-bell />
                    @endif

                    <form id="navbar-logout-form" method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button id="navbar-logout-btn" type="submit" class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-white px-3.5 py-2 text-xs font-semibold text-[#D66A4A] shadow-xs transition hover:bg-[#FAF5EB]">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                <polyline points="16 17 21 12 16 7"/>
                                <line x1="21" y1="12" x2="9" y2="12"/>
                            </svg>
                            <span>Keluar</span>
                        </button>
                    </form>
                @endauth
            </div>
        </div>
    </nav>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const wrap = document.querySelector('[data-guru-nav-wrap]');
            const scroller = wrap?.querySelector('[data-guru-nav-scroll]');
            const prevBtn = wrap?.querySelector('[data-guru-nav-prev]');
            const nextBtn = wrap?.querySelector('[data-guru-nav-next]');

            if (!scroller) {
                return;
            }

            const updateControls = () => {
                const maxScroll = scroller.scrollWidth - scroller.clientWidth;
                const canLeft = scroller.scrollLeft > 4;
                const canRight = scroller.scrollLeft < maxScroll - 4;

                prevBtn?.classList.toggle('hidden', !canLeft);
                prevBtn?.classList.toggle('inline-flex', canLeft);
                nextBtn?.classList.toggle('hidden', !canRight);
                nextBtn?.classList.toggle('inline-flex', canRight);

                const leftStop = canLeft ? 'transparent 0%, black 20px' : 'black 0%';
                const rightStop = canRight ? 'black calc(100% - 24px), transparent 100%' : 'black 100%';
                const mask = `linear-gradient(to right, ${leftStop}, ${rightStop})`;
                scroller.style.webkitMaskImage = mask;
                scroller.style.maskImage = mask;
            };

            scroller.addEventListener('wheel', (event) => {
                if (Math.abs(event.deltaY) > Math.abs(event.deltaX)) {
                    event.preventDefault();
                    scroller.scrollLeft += event.deltaY;
                }
            }, { passive: false });

            scroller.addEventListener('scroll', updateControls, { passive: true });
            window.addEventListener('resize', updateControls);

            prevBtn?.addEventListener('click', () => {
                scroller.scrollBy({ left: -180, behavior: 'smooth' });
            });
            nextBtn?.addEventListener('click', () => {
                scroller.scrollBy({ left: 180, behavior: 'smooth' });
            });

            const activeLink = scroller.querySelector('.border-b-2');
            if (activeLink) {
                activeLink.scrollIntoView({ inline: 'nearest', block: 'nearest' });
            }

            updateControls();
        });
    </script>
@else
    <div class="h-20" aria-hidden="true"></div>
    <nav
        id="navbar-public"
        data-public-navbar
        data-scrolled="false"
        class="fixed inset-x-0 top-0 z-40 border-b border-transparent bg-transparent transition-all duration-200"
    >
        <div
            data-public-navbar-inner
            class="mx-auto flex h-20 max-w-6xl items-center justify-between gap-4 px-5 transition-all duration-200 sm:px-8 lg:px-12"
        >
            <a id="navbar-public-brand-link" href="{{ route('home') }}" class="inline-flex items-center">
                <x-brand-logo id-prefix="navbar-public-brand" size="md" text-class="text-[#1E252B]" />
            </a>

            <div class="hidden items-center gap-6 text-[13.5px] font-medium text-[#1E252B] lg:flex lg:gap-8">
                <a id="nav-public-cara-kerja" href="{{ route('home') }}#cara-kerja" data-public-nav-link data-active="false" class="text-[#1E252B] transition hover:text-white">Cara Kerja</a>
                <a id="nav-public-peran" href="{{ route('home') }}#peran" data-public-nav-link data-active="false" class="text-[#1E252B] transition hover:text-white">Peran</a>
                <a id="nav-public-transparansi" href="{{ route('transparansi.index') }}" data-public-nav-link data-active="{{ request()->routeIs('transparansi.*') ? 'true' : 'false' }}" class="transition {{ request()->routeIs('transparansi.*') ? 'border-b-2 border-white pb-1 font-semibold text-white' : 'text-[#1E252B] hover:text-white' }}">Transparansi</a>
                <a id="nav-public-campaign" href="{{ route('campaign.index') }}" data-public-nav-link data-active="{{ request()->routeIs('campaign.*') ? 'true' : 'false' }}" class="transition {{ request()->routeIs('campaign.*') ? 'border-b-2 border-white pb-1 font-semibold text-white' : 'text-[#1E252B] hover:text-white' }}">Campaign</a>
                <a id="nav-public-bantuan" href="{{ route('bantuan.create') }}" data-public-nav-link data-active="{{ request()->routeIs('bantuan.create', 'bantuan.submitted') ? 'true' : 'false' }}" class="transition {{ request()->routeIs('bantuan.create', 'bantuan.submitted') ? 'border-b-2 border-white pb-1 font-semibold text-white' : 'text-[#1E252B] hover:text-white' }}">Ajukan Bantuan</a>
            </div>

            <div class="flex items-center gap-4">
                <a id="nav-public-lacak-tiket" href="{{ route('bantuan.track') }}" data-public-nav-link data-active="{{ request()->routeIs('bantuan.track') ? 'true' : 'false' }}" class="hidden text-[13.5px] font-medium transition sm:inline-block {{ request()->routeIs('bantuan.track') ? 'border-b-2 border-white pb-1 font-semibold text-white' : 'text-[#1E252B] hover:text-white' }}">
                    Lacak Tiket
                </a>

                @auth
                    <a id="nav-public-dashboard-btn" href="{{ route(auth()->user()->dashboardRouteName()) }}" class="inline-flex items-center gap-1.5 rounded-full bg-white px-4 py-1.5 text-sm font-semibold text-[#1E252B] shadow-xs transition hover:bg-[#FAF5EB]">
                        <span>Dashboard</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                @else
                    <a id="nav-public-login-btn" href="{{ route('login') }}" class="inline-flex items-center gap-1.5 rounded-full bg-white px-4 py-1.5 text-sm font-semibold text-[#1E252B] shadow-xs transition hover:bg-[#FAF5EB]">
                        <span>Masuk</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                @endauth
            </div>
        </div>
    </nav>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const nav = document.querySelector('[data-public-navbar]');
            const inner = document.querySelector('[data-public-navbar-inner]');
            const links = document.querySelectorAll('[data-public-nav-link]');

            if (!nav || !inner) {
                return;
            }

            const syncNavbar = () => {
                const isScrolled = window.scrollY > 20;
                nav.dataset.scrolled = isScrolled ? 'true' : 'false';

                nav.classList.toggle('bg-[#FAF5EB]/85', isScrolled);
                nav.classList.toggle('backdrop-blur-md', isScrolled);
                nav.classList.toggle('border-[#DDD5C7]', isScrolled);
                nav.classList.toggle('shadow-xs', isScrolled);
                nav.classList.toggle('bg-transparent', !isScrolled);
                nav.classList.toggle('border-transparent', !isScrolled);

                inner.classList.toggle('h-16', isScrolled);
                inner.classList.toggle('h-20', !isScrolled);

                links.forEach((link) => {
                    const isActive = link.dataset.active === 'true';

                    if (isActive) {
                        link.classList.toggle('text-[#E87B5A]', isScrolled);
                        link.classList.toggle('border-[#E87B5A]', isScrolled);
                        link.classList.toggle('text-white', !isScrolled);
                        link.classList.toggle('border-white', !isScrolled);
                    } else {
                        link.classList.toggle('hover:text-[#E87B5A]', isScrolled);
                        link.classList.toggle('hover:text-white', !isScrolled);
                    }
                });
            };

            window.addEventListener('scroll', syncNavbar, { passive: true });
            syncNavbar();
        });
    </script>
@endif
