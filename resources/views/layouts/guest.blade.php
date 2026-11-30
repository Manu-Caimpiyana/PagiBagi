<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Pagi Berbagi — Transparansi Infak Jumat Sekolah')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo-pagibagi.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen bg-[#FAF5EB] text-[#1E252B] antialiased selection:bg-[#FCEAE3] selection:text-[#1E252B]">
    @hasSection('fullpage')
        @yield('fullpage')
    @else
        <div class="relative flex min-h-screen flex-col overflow-hidden bg-[#FAF5EB]">
            {{-- Subtle top morning sky band --}}
            <div id="guest-header" class="pb-sky-gradient relative pb-14 pt-6">
                <div class="mx-auto flex max-w-4xl items-center justify-between px-5 sm:px-8">
                    <a id="guest-brand-link" href="{{ route('home') }}" class="inline-flex items-center">
                        <x-brand-logo id-prefix="guest-brand" size="md" text-class="text-white" />
                    </a>
                    <a id="guest-back-home-link" href="{{ route('home') }}" class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-4 py-1.5 text-sm font-medium text-white transition hover:bg-white/25">
                        <span aria-hidden="true">&larr;</span>
                        <span>Kembali ke Beranda</span>
                    </a>
                </div>
                <svg class="pointer-events-none absolute -bottom-px left-0 h-10 w-full text-[#FAF5EB]" viewBox="0 0 1440 72" preserveAspectRatio="none" fill="currentColor" aria-hidden="true">
                    <path d="M0,44 C180,8 360,64 580,32 C800,0 1020,58 1240,26 C1330,13 1395,24 1440,34 L1440,72 L0,72 Z"/>
                </svg>
            </div>

            <main id="guest-main" class="relative z-10 mx-auto flex w-full max-w-lg flex-1 flex-col justify-center px-5 py-10 sm:px-6">
                @yield('content')
            </main>

            <footer id="guest-footer" class="relative z-10 pb-6 text-center text-xs text-[#7C7A72]">
                &copy; {{ date('Y') }} Pagi Berbagi &middot; Kegiatan Infak Mingguan Sekolah
            </footer>
        </div>
    @endif

    @stack('scripts')
</body>
</html>
