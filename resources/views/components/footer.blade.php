@props(['compact' => false])

<footer id="footer-main" class="pb-sky-gradient relative overflow-hidden {{ $compact ? 'pt-12' : 'pt-20' }} text-white">
    {{-- Organic Top Cloud Wave Transition from #FAF5EB --}}
    <svg class="pointer-events-none absolute -top-px left-0 {{ $compact ? 'h-10' : 'h-12 sm:h-14' }} w-full text-[#FAF5EB]" viewBox="0 0 1440 80" preserveAspectRatio="none" fill="currentColor" aria-hidden="true">
        <path d="M0,0 L1440,0 L1440,28 C1310,60 1160,12 980,40 C800,66 640,14 460,38 C280,62 130,18 0,44 Z"/>
    </svg>

    <div class="relative z-10 mx-auto max-w-6xl px-5 sm:px-8 lg:px-12">
        <div class="grid {{ $compact ? 'gap-6 pb-4' : 'gap-10 pb-12' }} lg:grid-cols-12">
            <div class="lg:col-span-5">
                <a id="footer-brand-link" href="{{ route('home') }}" class="inline-flex items-center">
                    <x-brand-logo id-prefix="footer-brand" size="md" text-class="text-[#1E252B]" />
                </a>
                <p id="footer-description" class="mt-4 max-w-sm text-sm leading-relaxed text-[#E8F2FC]">
                    Platform pencatatan infak Jumat mingguan, verifikasi transparan, dan penyaluran dana sosial sekolah yang amanah.
                </p>
            </div>

            <div class="grid grid-cols-2 gap-8 sm:grid-cols-3 lg:col-span-7">
                <div>
                    <h3 id="footer-heading-navigasi" class="text-xs font-bold uppercase tracking-wider text-[#1E252B]">Navigasi</h3>
                    <ul class="mt-3.5 space-y-2.5 text-sm text-[#E8F2FC]">
                        <li><a id="footer-link-transparansi" href="{{ route('home') }}#transparansi" class="transition hover:text-white">Transparansi Dana</a></li>
                        <li><a id="footer-link-campaign" href="{{ route('home') }}#campaign" class="transition hover:text-white">Campaign Aktif</a></li>
                        <li><a id="footer-link-cara-kerja" href="{{ route('home') }}#cara-kerja" class="transition hover:text-white">Cara Kerja</a></li>
                        <li><a id="footer-link-konsistensi" href="{{ route('home') }}#gamifikasi" class="transition hover:text-white">Jejak Konsistensi</a></li>
                    </ul>
                </div>

                <div>
                    <h3 id="footer-heading-layanan" class="text-xs font-bold uppercase tracking-wider text-[#1E252B]">Layanan</h3>
                    <ul class="mt-3.5 space-y-2.5 text-sm text-[#E8F2FC]">
                        <li><a id="footer-link-bantuan" href="{{ route('home') }}#ajukan-bantuan" class="transition hover:text-white">Ajukan Bantuan</a></li>
                        <li><a id="footer-link-lacak-tiket" href="{{ route('home') }}#lacak-tiket" class="transition hover:text-white">Lacak Kode Tiket</a></li>
                        <li><a id="footer-link-login" href="{{ route('login') }}" class="transition hover:text-white">Portal Masuk Akun</a></li>
                    </ul>
                </div>

                <div class="col-span-2 sm:col-span-1">
                    <h3 id="footer-heading-peran" class="text-xs font-bold uppercase tracking-wider text-[#1E252B]">Peran Sekolah</h3>
                    <ul class="mt-3.5 space-y-2.5 text-sm text-[#E8F2FC]">
                        <li><a id="footer-link-peran-siswa" href="{{ route('home') }}#peran" class="transition hover:text-white">Siswa &amp; Sekretaris</a></li>
                        <li><a id="footer-link-peran-guru" href="{{ route('home') }}#peran" class="transition hover:text-white">Guru Penanggung Jawab</a></li>
                        <li><a id="footer-link-peran-kepsek" href="{{ route('home') }}#peran" class="transition hover:text-white">Kepala Sekolah</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    {{-- Illustrated Pastoral Landscape Footer (Awan Krem, Pohon Biru, Semak Terakota, Padang Rumput Hijau) --}}
    <div class="relative {{ $compact ? 'mt-0 h-32 sm:h-36' : 'mt-4 h-44 sm:h-52' }} w-full">
        <svg class="absolute inset-0 h-full w-full" viewBox="{{ $compact ? '0 58 1440 162' : '0 0 1440 220' }}" preserveAspectRatio="{{ $compact ? 'xMidYMax slice' : 'none' }}" aria-hidden="true">
            {{-- Cream Horizon Clouds --}}
            <path d="M0,150 C80,96 190,100 280,126 C355,80 490,94 575,134 C670,96 790,104 890,136 C975,86 1120,96 1220,132 C1310,102 1390,114 1440,136 L1440,220 L0,220 Z" fill="#FAF1E2"/>
            {{-- Flying bird --}}
            <path d="M845,98 C865,94 880,82 894,68 C898,76 906,79 918,74 C906,86 888,98 866,101 Z" fill="#FAF1E2"/>
            {{-- Hand-drawn Blue Foliage Tree on Left --}}
            <g transform="translate(155, 78)">
                <rect x="34" y="64" width="10" height="44" rx="4" fill="#6E5A4B"/>
                <circle cx="39" cy="40" r="34" fill="#5E95C9"/>
                <circle cx="18" cy="52" r="22" fill="#69A1D4"/>
                <circle cx="62" cy="52" r="22" fill="#4E83B5"/>
                <circle cx="38" cy="22" r="22" fill="#74A8DA"/>
            </g>
            {{-- Terracotta Bushes --}}
            <path d="M620,176 C655,152 700,158 730,174 C760,156 805,160 835,178 L835,196 L620,196 Z" fill="#E58565"/>
            <path d="M1110,176 C1150,144 1210,148 1250,168 C1295,138 1375,142 1440,168 L1440,196 L1110,196 Z" fill="#E58565"/>
            {{-- Striped Olive-Sage Meadow Hills --}}
            <path d="M0,182 C340,156 760,166 1440,158 L1440,220 L0,220 Z" fill="#ADB37E"/>
            <path d="M0,194 C390,170 860,180 1440,172" stroke="#F4ECC8" stroke-width="2" fill="none" opacity="0.65"/>
            <path d="M0,208 C420,186 910,194 1440,188" stroke="#F4ECC8" stroke-width="2" fill="none" opacity="0.55"/>
        </svg>

        <div class="relative z-10 mx-auto flex h-full max-w-6xl flex-col justify-end px-5 pb-4 sm:flex-row sm:items-end sm:justify-between sm:px-8 lg:px-12">
            <p id="footer-copyright" class="text-xs font-semibold text-[#1E252B]/85">
                &copy; {{ date('Y') }} Pagi Berbagi &middot; Program Infak Mingguan Sekolah
            </p>
            <div class="mt-1 flex items-center gap-4 text-xs font-medium text-[#4E565E] sm:mt-0">
                <span id="footer-tagline-transparansi">Transparansi Sekolah</span>
                <span>&middot;</span>
                <span id="footer-tagline-akuntabilitas">Akuntabilitas Publik</span>
            </div>
        </div>
    </div>
</footer>
