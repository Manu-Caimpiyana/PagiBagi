@php
    $code = $code ?? '500';
    $accent = $accent ?? 'coral';

    $accentStyles = [
        'coral' => [
            'code' => 'text-[#E87B5A]',
            'badge' => 'border-[#F2C2B0] bg-[#FCEAE3] text-[#A84628]',
            'tip' => 'border-[#F2C2B0] bg-[#FCEAE3]/65 text-[#A84628]',
        ],
        'blue' => [
            'code' => 'text-[#4A80B0]',
            'badge' => 'border-[#B9D4F1] bg-[#E7F1FC] text-[#346392]',
            'tip' => 'border-[#B9D4F1] bg-[#E7F1FC]/70 text-[#346392]',
        ],
        'sage' => [
            'code' => 'text-[#6E824C]',
            'badge' => 'border-[#C5D6B0] bg-[#EDF3E4] text-[#4E6330]',
            'tip' => 'border-[#C5D6B0] bg-[#EDF3E4]/75 text-[#4E6330]',
        ],
        'navy' => [
            'code' => 'text-[#232F3A]',
            'badge' => 'border-[#D6CFC0] bg-[#EFE8D8] text-[#4E565E]',
            'tip' => 'border-[#D6CFC0] bg-[#EFE8D8]/80 text-[#4E565E]',
        ],
    ];

    $style = $accentStyles[$accent] ?? $accentStyles['coral'];

    $homeUrl = '/';
    $loginUrl = '/login';
    $dashboardUrl = null;
    $dashboardLabel = null;

    try {
        if (\Illuminate\Support\Facades\Route::has('home')) {
            $homeUrl = route('home');
        }
        if (\Illuminate\Support\Facades\Route::has('login')) {
            $loginUrl = route('login');
        }
        if (auth()->check() && auth()->user()) {
            $user = auth()->user();
            $routeName = $user->dashboardRouteName();
            if (\Illuminate\Support\Facades\Route::has($routeName)) {
                $dashboardUrl = route($routeName);
                $dashboardLabel = 'Dashboard ' . $user->roleLabel();
            }
        }
    } catch (\Throwable) {
        // Fallback aman saat database/sesi sedang bermasalah (mis. 500/503)
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code }} {{ $title ?? 'Terjadi Kesalahan' }} — Pagi Berbagi</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo-pagibagi.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FAF5EB] text-[#1E252B] antialiased selection:bg-[#FCEAE3] selection:text-[#1E252B]">
    <div class="relative flex min-h-screen flex-col overflow-x-hidden">
        {{-- Morning Sky Header Band --}}
        <header id="error-header" class="pb-sky-gradient relative pb-16 pt-6 sm:pb-20">
            {{-- Ornamen awan & burung ditempatkan rapi di area langit kosong --}}
            <svg class="pointer-events-none absolute left-1/2 top-11 hidden h-6 w-32 -translate-x-1/2 text-white/35 md:block" viewBox="0 0 140 24" fill="currentColor" aria-hidden="true">
                <path d="M4,12 C32,6 88,6 134,19 C112,21 68,14 14,16 Z"/>
            </svg>
            <svg class="pointer-events-none absolute right-[6%] top-16 hidden h-7 w-10 text-white/80 sm:block" viewBox="0 0 42 30" fill="currentColor" aria-hidden="true">
                <path d="M2,25 C12,24 20,16 26,6 C29,11 33,13 39,10 C33,18 24,25 14,27 C9,28 5,27 2,25 Z"/>
            </svg>

            <div class="relative z-10 mx-auto flex max-w-6xl items-center justify-between px-5 sm:px-8 lg:px-12">
                <a id="error-brand-link" href="{{ $homeUrl }}" class="inline-flex items-center">
                    <x-brand-logo id-prefix="error-brand" size="md" text-class="text-white" />
                </a>
                <a id="error-header-home-link" href="{{ $homeUrl }}" class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-4 py-1.5 text-xs font-semibold text-white transition hover:bg-white/25 sm:text-sm">
                    <span aria-hidden="true">&larr;</span>
                    <span>Kembali ke Beranda</span>
                </a>
            </div>

            {{-- Organic Cream Curve Transition --}}
            <svg class="pointer-events-none absolute -bottom-px left-0 block h-12 w-full text-[#FAF5EB] sm:h-14" viewBox="0 0 1440 80" preserveAspectRatio="none" fill="currentColor" aria-hidden="true">
                <path d="M0,40 C260,-8 520,20 760,28 C1030,36 1250,4 1440,26 L1440,80 L0,80 Z"/>
            </svg>
        </header>

        {{-- Open Editorial Error Content (tanpa card kotak di tengah) --}}
        <main id="error-main" class="relative z-10 mx-auto flex w-full max-w-xl flex-1 flex-col items-center justify-center px-6 py-10 text-center sm:py-14">
            {{-- Subtle Decorative Birds in Cream Canvas --}}
            <svg class="pointer-events-none absolute right-2 top-8 hidden h-6 w-9 text-[#69A1D4]/55 sm:block" viewBox="0 0 42 30" fill="currentColor" aria-hidden="true">
                <path d="M2,25 C12,24 20,16 26,6 C29,11 33,13 39,10 C33,18 24,25 14,27 C9,28 5,27 2,25 Z"/>
            </svg>

            <span id="error-eyebrow" class="inline-flex items-center rounded-full border px-3.5 py-1 text-[11px] font-bold uppercase tracking-[0.1em] {{ $style['badge'] }}">
                {{ $eyebrow ?? 'SISTEM PAGI BERBAGI' }}
            </span>

            <p id="error-code" class="tabular-nums mt-4 text-7xl font-extrabold leading-none tracking-tight sm:text-8xl {{ $style['code'] }}">
                {{ $code }}
            </p>

            <h1 id="error-heading" class="mt-4 text-2xl font-extrabold tracking-tight text-[#1E252B] sm:text-3xl">
                {{ $heading ?? 'Terjadi Kesalahan' }}
            </h1>

            <p id="error-description" class="mt-3 max-w-md text-sm leading-relaxed text-[#4E565E] sm:text-[15px]">
                {{ $description ?? 'Permintaan Anda tidak dapat diproses saat ini. Silakan coba kembali beberapa saat lagi.' }}
            </p>

            @if (! empty($tip))
                <div id="error-tip" class="mt-6 w-full max-w-md rounded-2xl border px-4 py-3 text-left text-xs leading-relaxed {{ $style['tip'] }}">
                    <strong>Saran:</strong> {{ $tip }}
                </div>
            @endif

            {{-- Action Buttons --}}
            <div id="error-actions" class="mt-8 flex flex-wrap items-center justify-center gap-3">
                @yield('actions')

                @if (! View::hasSection('actions'))
                    @if ($dashboardUrl)
                        <a id="error-action-dashboard" href="{{ $dashboardUrl }}" class="inline-flex items-center gap-2 rounded-full bg-[#E87B5A] px-6 py-3 text-sm font-bold text-white shadow-xs transition hover:bg-[#D66A4A]">
                            <span>Kembali ke {{ $dashboardLabel }}</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    @else
                        <a id="error-action-home" href="{{ $homeUrl }}" class="inline-flex items-center gap-2 rounded-full bg-[#E87B5A] px-6 py-3 text-sm font-bold text-white shadow-xs transition hover:bg-[#D66A4A]">
                            <span>Kembali ke Beranda</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    @endif
                @endif
            </div>

            <div class="mt-8 flex items-center gap-3 text-[11px] font-medium text-[#7C7A72]">
                <span id="error-http-label">HTTP {{ $code }}</span>
                <span>&middot;</span>
                <span>Pagi Berbagi</span>
            </div>
        </main>

        {{-- Pastoral Corner Bushes (nempel penuh ke ujung kiri, kanan, dan bawah layar) --}}
        <footer id="error-footer" class="relative mt-auto w-full pb-5 pt-10 text-center">
            <p id="error-copyright" class="relative z-10 text-xs text-[#7C7A72]">
                &copy; {{ date('Y') }} Pagi Berbagi &middot; Kegiatan Infak Mingguan Sekolah
            </p>
            <svg class="pointer-events-none absolute bottom-0 left-0 block h-12 w-56 text-[#B8C49B] sm:h-14 sm:w-72" viewBox="0 0 240 56" preserveAspectRatio="none" fill="currentColor" aria-hidden="true">
                <path d="M0,56 L0,16 C22,8 46,12 66,24 C86,10 114,14 134,28 C156,18 184,26 212,42 C224,48 232,52 240,56 Z" opacity="0.72"/>
                <path d="M0,56 L0,28 C26,20 50,24 72,34 C94,24 120,30 142,44 C162,38 182,44 198,56 Z" fill="#8FA36B" opacity="0.75"/>
            </svg>
            <svg class="pointer-events-none absolute bottom-0 right-0 block h-12 w-56 text-[#E58565] sm:h-14 sm:w-72" viewBox="0 0 240 56" preserveAspectRatio="none" fill="currentColor" aria-hidden="true">
                <path d="M240,56 L240,14 C216,6 192,14 174,26 C154,14 128,18 108,32 C86,24 58,32 28,46 C18,50 8,54 0,56 Z" opacity="0.72"/>
                <path d="M240,56 L240,28 C218,20 194,26 176,38 C156,28 132,34 110,46 C90,42 74,48 60,56 Z" fill="#D97352" opacity="0.75"/>
            </svg>
        </footer>
    </div>
</body>
</html>
