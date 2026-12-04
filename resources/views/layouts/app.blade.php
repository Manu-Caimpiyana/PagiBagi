<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard — Pagi Berbagi')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo-pagibagi.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>window.__pbDtQueue=window.__pbDtQueue||[];window.pbOnDtReady=function(fn){if(typeof window.onPagiBagiDataTableReady==='function'){window.onPagiBagiDataTableReady(fn);}else{window.__pbDtQueue.push(fn);}};</script>
    @stack('styles')
</head>
<body class="min-h-screen bg-[#FAF5EB] text-[#1E252B] antialiased selection:bg-[#FCEAE3] selection:text-[#1E252B]">
    @hasSection('public_layout')
        @yield('public_layout')
    @else
        <div class="relative flex min-h-screen flex-col overflow-x-hidden">
            {{-- Morning Sky Top Header & Hero Band (mengikuti referensi Dashboard) --}}
            <header id="app-header" class="pb-sky-gradient relative pb-24 sm:pb-28">
                <svg class="pointer-events-none absolute right-[18%] top-20 hidden h-6 w-32 text-white/45 sm:block" viewBox="0 0 140 24" fill="currentColor" aria-hidden="true">
                    <path d="M4,12 C32,6 88,6 134,19 C112,21 68,14 14,16 Z"/>
                </svg>
                <svg class="pointer-events-none absolute right-[5%] top-24 hidden h-8 w-10 text-white/80 sm:block" viewBox="0 0 42 30" fill="currentColor" aria-hidden="true">
                    <path d="M2,25 C12,24 20,16 26,6 C29,11 33,13 39,10 C33,18 24,25 14,27 C9,28 5,27 2,25 Z"/>
                </svg>

                <x-navbar mode="internal" />

                <div id="app-hero-container" class="relative z-10 mx-auto max-w-6xl px-5 pt-7 sm:px-8 sm:pt-9">
                    @hasSection('header_hero')
                        @yield('header_hero')
                    @elseif (View::hasSection('hero_title'))
                        <div id="app-hero-content" class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                            <div class="min-w-0">
                                @hasSection('hero_eyebrow')
                                    <p id="app-hero-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#E8F2FC]">
                                        @yield('hero_eyebrow')
                                    </p>
                                @endif
                                <h1 id="app-hero-title" class="mt-1 font-['Fraunces',serif] text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                                    @yield('hero_title')
                                </h1>
                                @hasSection('hero_subtitle')
                                    <p id="app-hero-subtitle" class="mt-1.5 text-sm text-[#E8F2FC]">
                                        @yield('hero_subtitle')
                                    </p>
                                @endif
                            </div>
                            @hasSection('hero_actions')
                                <div id="app-hero-actions" class="flex shrink-0 flex-wrap items-center gap-2.5 sm:flex-nowrap">
                                    @yield('hero_actions')
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                <svg class="pointer-events-none absolute -bottom-px left-0 h-14 w-full text-[#FAF5EB] sm:h-16" viewBox="0 0 1440 90" preserveAspectRatio="none" fill="currentColor" aria-hidden="true">
                    <path d="M0,40 C260,-10 520,18 760,26 C1030,36 1250,4 1440,24 L1440,90 L0,90 Z"/>
                </svg>
            </header>

            <main id="app-main" class="relative z-10 mx-auto -mt-14 w-full max-w-6xl flex-1 px-5 pb-24 sm:-mt-16 sm:px-8">
                @if (session('success'))
                    <div id="app-alert-success" class="mb-5 flex items-center gap-3 rounded-xl border border-[#C5D6B0] bg-[#EDF3E4] px-4 py-3 text-sm font-medium text-[#4E6330]">
                        <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#8FA36B] text-xs text-white">&#10003;</span>
                        <span id="app-alert-success-message">{{ session('success') }}</span>
                    </div>
                @endif

                @if (session('error'))
                    <div id="app-alert-error" class="mb-5 flex items-center gap-3 rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-4 py-3 text-sm font-medium text-[#A84628]">
                        <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#E87B5A] text-xs font-bold text-white">!</span>
                        <span id="app-alert-error-message">{{ session('error') }}</span>
                    </div>
                @endif

                @if (session('info'))
                    <div id="app-alert-info" class="mb-5 flex items-center gap-3 rounded-xl border border-[#B9D4F1] bg-[#E7F1FC] px-4 py-3 text-sm font-medium text-[#346392]">
                        <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#69A1D4] text-xs font-bold text-white">i</span>
                        <span id="app-alert-info-message">{{ session('info') }}</span>
                    </div>
                @endif

                @yield('content')
            </main>

            <div class="pointer-events-none relative mt-auto h-12 w-full overflow-hidden" aria-hidden="true">
                <svg class="absolute bottom-0 left-0 block h-12 w-56 text-[#B8C49B] sm:w-64" viewBox="0 0 240 56" preserveAspectRatio="none" fill="currentColor">
                    <path d="M0,56 L0,18 C16,10 34,14 48,24 C62,14 82,16 96,28 C114,20 132,26 146,38 C168,32 192,38 214,56 Z" opacity="0.65"/>
                    <path d="M0,56 L0,28 C22,20 44,24 62,34 C82,24 106,30 124,44 C144,38 164,44 180,56 Z" fill="#8FA36B" opacity="0.7"/>
                </svg>
                <svg class="absolute bottom-0 right-0 block h-12 w-60 text-[#E58565] sm:w-64" viewBox="0 0 260 56" preserveAspectRatio="none" fill="currentColor">
                    <path d="M260,56 L260,16 C236,8 214,16 196,26 C178,18 156,22 140,34 C122,28 100,34 80,56 Z" opacity="0.65"/>
                    <path d="M260,56 L260,28 C238,22 216,28 198,38 C180,30 158,36 138,48 C118,44 102,48 90,56 Z" fill="#D97352" opacity="0.7"/>
                </svg>
            </div>
        </div>
    @endif

    @stack('scripts')
</body>
</html>
