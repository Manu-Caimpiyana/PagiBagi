@extends('layouts.guest')

@section('title', 'Masuk Akun — Pagi Berbagi')

@section('fullpage')
    <div class="grid min-h-screen lg:grid-cols-2">
        {{-- Left Panel: Morning Sky Editorial + Pastoral Landscape (mengikuti gambar Login) --}}
        <section id="login-hero-panel" class="pb-sky-gradient relative hidden flex-col justify-between overflow-hidden px-7 py-8 text-white sm:px-12 sm:py-10 lg:flex lg:px-14">
            <div class="relative z-10">
                <a id="login-brand-link" href="{{ route('home') }}" class="inline-flex items-center">
                    <x-brand-logo id-prefix="login-brand" size="md" text-class="text-[#1E252B]" />
                </a>

                <div class="mt-14 max-w-md lg:mt-20">
                    <p id="login-hero-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#E8F2FC]">
                        PORTAL INFAK JUMAT &amp; TRANSPARANSI SEKOLAH
                    </p>
                    <h1 id="login-hero-heading" class="mt-3 text-4xl font-extrabold leading-[1.12] tracking-tight text-white xl:text-[46px]">
                        Mulai Pagi dengan Kebaikan yang Terjaga.
                    </h1>
                    <p id="login-hero-description" class="mt-5 text-[15px] leading-relaxed text-[#E8F2FC]">
                        Satu pintu masuk untuk Siswa, Sekretaris Rombel, Guru PJ, dan Kepala Sekolah. Anda akan langsung diarahkan ke halaman sesuai peran akun.
                    </p>

                    <div class="mt-8 border-t border-white/25 pt-5">
                        <ul class="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs font-semibold text-white/95">
                            <li class="inline-flex items-center gap-1.5">
                                <span class="h-1.5 w-1.5 rounded-full bg-white"></span>
                                <span>Siswa</span>
                            </li>
                            <li class="inline-flex items-center gap-1.5">
                                <span class="h-1.5 w-1.5 rounded-full bg-white"></span>
                                <span>Sekretaris Rombel</span>
                            </li>
                            <li class="inline-flex items-center gap-1.5">
                                <span class="h-1.5 w-1.5 rounded-full bg-white"></span>
                                <span>Guru PJ</span>
                            </li>
                            <li class="inline-flex items-center gap-1.5">
                                <span class="h-1.5 w-1.5 rounded-full bg-white"></span>
                                <span>Kepala Sekolah</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            {{-- Pastoral Landscape Artwork at Bottom Left --}}
            <div class="pointer-events-none relative -mx-7 -mb-8 mt-12 h-56 sm:-mx-12 sm:-mb-10 sm:h-64 lg:-mx-14" aria-hidden="true">
                <svg class="h-full w-full" viewBox="0 0 720 260" preserveAspectRatio="none">
                    {{-- Cream Clouds & Bird --}}
                    <path d="M0,126 C55,98 115,112 162,136 C215,104 285,112 340,136 C420,90 540,94 610,124 C658,86 700,98 720,118 L720,260 L0,260 Z" fill="#FAF1E2"/>
                    <path d="M40,92 C68,86 100,90 120,102 C94,106 60,104 40,92 Z" fill="#FAF1E2"/>
                    <path d="M420,124 C446,118 468,94 494,68 C498,86 508,94 528,88 C508,108 480,128 446,132 Z" fill="#FAF1E2"/>
                    {{-- Distant Blue Horizon Line --}}
                    <path d="M0,164 C180,138 410,136 720,112 L720,126 C420,152 185,152 0,174 Z" fill="#6FA5D7" opacity="0.55"/>
                    {{-- Terracotta Bushes --}}
                    <path d="M0,214 C48,196 95,204 134,218 C178,196 238,200 282,216 C322,190 385,194 432,208 C478,176 555,176 610,196 C648,162 694,164 720,180 L720,224 L0,224 Z" fill="#E58565"/>
                    <path d="M420,208 C465,184 520,188 560,204 C605,174 668,176 720,194 L720,226 L420,226 Z" fill="#D66A4A" opacity="0.7"/>
                    {{-- Striped Olive-Sage Meadow --}}
                    <path d="M0,224 C230,206 490,200 720,190 L720,260 L0,260 Z" fill="#ADB37E"/>
                    <path d="M0,236 C250,218 500,212 720,204" stroke="#F4ECC8" stroke-width="2.5" fill="none" opacity="0.7"/>
                    <path d="M0,249 C260,234 510,228 720,220" stroke="#F4ECC8" stroke-width="2" fill="none" opacity="0.6"/>
                    <path d="M120,260 L340,214" stroke="#F4ECC8" stroke-width="2" fill="none" opacity="0.45"/>
                    <path d="M350,260 L540,208" stroke="#F4ECC8" stroke-width="2" fill="none" opacity="0.45"/>
                </svg>
                <p id="login-hero-copyright" class="absolute bottom-4 left-7 text-[11px] font-semibold tracking-wide text-[#1E252B]/85 sm:left-12 lg:left-14">
                    &copy; {{ date('Y') }} PAGI BERBAGI &middot; Kegiatan Infak Mingguan Sekolah
                </p>
            </div>
        </section>

        {{-- Right Panel: Warm Cream Login Form (mengikuti gambar Login) --}}
        <section id="login-form-panel" class="relative flex flex-col justify-between overflow-hidden bg-[#FAF5EB] px-6 py-7 sm:px-12 sm:py-9 lg:px-16">
            {{-- Subtle flying blue bird top right --}}
            <svg class="pointer-events-none absolute right-8 top-20 hidden h-9 w-11 text-[#8BB6DF]/60 sm:block" viewBox="0 0 42 30" fill="currentColor" aria-hidden="true">
                <path d="M2,25 C12,24 20,16 26,6 C29,11 33,13 39,10 C33,18 24,25 14,27 C9,28 5,27 2,25 Z"/>
            </svg>

            {{-- Top Utility Bar --}}
            <div class="relative z-10 flex items-center justify-between text-xs font-medium text-[#4E565E]">
                <a id="login-back-home-link" href="{{ route('home') }}" class="inline-flex items-center gap-1.5 transition hover:text-[#1E252B]">
                    <span aria-hidden="true">&larr;</span>
                    <span>Kembali ke Beranda</span>
                </a>
                <span id="login-academic-year" class="font-semibold text-[#7C7A72]">Tahun Ajaran 2026/2027</span>
            </div>

            {{-- Centered Login Form --}}
            <div class="relative z-10 mx-auto my-10 w-full max-w-[420px]">
                <p id="login-form-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#E87B5A]">
                    MASUK AKUN
                </p>
                <h2 id="login-heading" class="mt-2 text-3xl font-extrabold tracking-tight text-[#1E252B]">
                    Selamat Datang Kembali
                </h2>
                <p id="login-subtitle" class="mt-2.5 text-sm leading-relaxed text-[#4E565E]">
                    Masukkan NIS (siswa &amp; sekretaris) atau NIP / email sekolah (guru PJ &amp; kepala sekolah) beserta kata sandi Anda.
                </p>

                {{-- Flash Messages --}}
                @if (session('success'))
                    <div id="login-alert-success" class="mt-5 rounded-xl border border-[#C5D6B0] bg-[#EDF3E4] px-4 py-3 text-sm font-medium text-[#4E6330]">
                        {{ session('success') }}
                    </div>
                @endif

                @if (session('error'))
                    <div id="login-alert-error" class="mt-5 rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-4 py-3 text-sm font-medium text-[#A84628]">
                        {{ session('error') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div id="login-alert-validation" class="mt-5 rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-4 py-3 text-sm font-medium text-[#A84628]" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form id="login-form" method="POST" action="{{ route('login.authenticate') }}" class="mt-6 space-y-5" novalidate>
                    @csrf

                    {{-- Identifier --}}
                    <div>
                        <label for="identifier" class="block text-xs font-bold text-[#1E252B]">
                            NIS, NIP, atau Email
                        </label>
                        <div class="relative mt-2">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#7C7A72]">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                    <circle cx="12" cy="7" r="4"/>
                                </svg>
                            </span>
                            <input
                                id="identifier"
                                name="identifier"
                                type="text"
                                value="{{ old('identifier') }}"
                                required
                                autofocus
                                autocomplete="username"
                                placeholder="Contoh: 12345601 atau gurupj@pagibagi.sch.id"
                                class="w-full rounded-xl border bg-white py-3 pl-10 pr-4 text-sm text-[#1E252B] placeholder-[#9B968C] transition focus:border-[#5A90C2] focus:outline-none focus:ring-2 focus:ring-[#74A8DA]/25 {{ $errors->has('identifier') ? 'border-[#E87B5A]' : 'border-[#DDD5C7]' }}"
                            >
                        </div>
                    </div>

                    {{-- Password --}}
                    <div>
                        <div class="flex items-center justify-between">
                            <label for="password" class="block text-xs font-bold text-[#1E252B]">
                                Kata Sandi
                            </label>
                            <button
                                type="button"
                                id="forgot-password-trigger"
                                class="cursor-pointer text-xs font-semibold text-[#4A80B0] transition hover:text-[#232F3A]"
                            >
                                Lupa kata sandi?
                            </button>
                        </div>
                        <div class="relative mt-2">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#7C7A72]">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                </svg>
                            </span>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan kata sandi Anda"
                                class="w-full rounded-xl border bg-white py-3 pl-10 pr-11 text-sm text-[#1E252B] placeholder-[#9B968C] transition focus:border-[#5A90C2] focus:outline-none focus:ring-2 focus:ring-[#74A8DA]/25 {{ $errors->has('password') ? 'border-[#E87B5A]' : 'border-[#DDD5C7]' }}"
                            >
                            <button
                                id="login-toggle-password"
                                type="button"
                                data-toggle-password="password"
                                class="absolute inset-y-0 right-0 flex cursor-pointer items-center pr-3.5 text-[#7C7A72] transition hover:text-[#1E252B]"
                                aria-label="Tampilkan atau sembunyikan kata sandi"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                                    <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                                    <line x1="1" y1="1" x2="23" y2="23"/>
                                </svg>
                            </button>
                        </div>

                        <p id="forgot-password-note" class="mt-2 hidden rounded-lg border border-[#B9D4F1] bg-[#E7F1FC] px-3 py-2 text-xs text-[#346392]">
                            Lupa kata sandi? Hubungi Guru PJ untuk reset kata sandi.
                        </p>
                    </div>

                    {{-- Session Idle Info Row (tanpa Remember Me sesuai US-01) --}}
                    <div class="flex items-center justify-between text-xs text-[#7C7A72]">
                        <span class="inline-flex items-center gap-1.5 text-[#4E565E]">
                            <svg class="h-3.5 w-3.5 text-[#69A1D4]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                            </svg>
                            <span>Sesi aman tanpa Remember Me</span>
                        </span>
                        <span class="tabular-nums">Sesi otomatis 2 jam</span>
                    </div>

                    <button
                        id="login-submit-btn"
                        type="submit"
                        class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-full bg-[#E87B5A] px-6 py-3.5 text-sm font-bold text-white shadow-xs transition hover:bg-[#D66A4A] focus:outline-none focus:ring-2 focus:ring-[#E87B5A]/40 focus:ring-offset-2 focus:ring-offset-[#FAF5EB]"
                    >
                        <span>Masuk ke Akun</span>
                        <span aria-hidden="true">&rarr;</span>
                    </button>
                </form>

                {{-- Public Services Without Login --}}
                <div class="mt-8 border-t border-[#DDD5C7] pt-6">
                    <p id="login-public-services-label" class="text-[10.5px] font-bold uppercase tracking-[0.1em] text-[#7C7A72]">
                        ATAU AKSES LAYANAN PUBLIK TANPA LOGIN
                    </p>
                    <div class="mt-3.5 flex flex-wrap items-center gap-6 text-xs font-bold text-[#1E252B]">
                        <a id="login-link-transparansi" href="{{ route('home') }}#transparansi" class="inline-flex items-center gap-2 transition hover:text-[#E87B5A]">
                            <svg class="h-4 w-4 text-[#4A80B0]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                <polyline points="14 2 14 8 20 8"/>
                                <line x1="16" y1="13" x2="8" y2="13"/>
                                <line x1="16" y1="17" x2="8" y2="17"/>
                            </svg>
                            <span>Transparansi Dana</span>
                        </a>
                        <a id="login-link-bantuan" href="{{ route('home') }}#bantuan" class="inline-flex items-center gap-2 transition hover:text-[#E87B5A]">
                            <svg class="h-4 w-4 text-[#4A80B0]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/>
                            </svg>
                            <span>Ajukan / Lacak Bantuan</span>
                        </a>
                    </div>
                </div>
            </div>

            {{-- Footer Information Note --}}
            <div class="relative z-10 mx-auto flex w-full max-w-[420px] items-start gap-2.5 text-[11.5px] leading-relaxed text-[#7C7A72]">
                <svg class="mt-0.5 h-4 w-4 shrink-0 text-[#7C7A72]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="16" x2="12" y2="12"/>
                    <line x1="12" y1="8" x2="12.01" y2="8"/>
                </svg>
                <p>
                    Akun siswa, sekretaris, dan guru dikelola oleh Guru PJ. Lupa kata sandi? Hubungi Guru PJ untuk reset kata sandi.
                </p>
            </div>

            {{-- Subtle Terracotta Bushes Bottom Right --}}
            <svg class="pointer-events-none absolute bottom-0 right-0 block h-14 w-56 text-[#E58565]/65" viewBox="0 0 240 60" preserveAspectRatio="none" fill="currentColor" aria-hidden="true">
                <path d="M240,60 L240,14 C216,4 192,14 176,26 C158,18 138,24 122,36 C100,30 78,38 56,60 Z"/>
                <path d="M240,60 L240,28 C218,22 198,28 182,40 C164,34 142,40 124,60 Z" fill="#E87B5A" opacity="0.6"/>
            </svg>
        </section>
    </div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-toggle-password]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.togglePassword);
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
        });
    });

    const forgotTrigger = document.getElementById('forgot-password-trigger');
    const forgotNote = document.getElementById('forgot-password-note');
    if (forgotTrigger && forgotNote) {
        forgotTrigger.addEventListener('click', () => {
            forgotNote.classList.toggle('hidden');
        });
    }
</script>
@endpush
