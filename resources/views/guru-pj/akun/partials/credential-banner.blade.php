@php
    $credential = session('generated_credential');
@endphp

@if (is_array($credential) && ($credential['mode'] ?? null) === 'single')
    <section class="pb-notebook-card overflow-hidden p-5 sm:p-6" id="credential-banner">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
            <div>
                <span id="credential-banner-badge" class="inline-flex items-center rounded-full border border-[#C5D6B0] bg-[#EDF3E4] px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider text-[#4E6330]">
                    Kredensial Sekali Tampil
                </span>
                <h3 id="credential-banner-title" class="mt-2 text-base font-extrabold text-[#1E252B]">
                    {{ $credential['title'] ?? 'Kredensial Akun Siswa' }}
                </h3>
                <p id="credential-banner-desc" class="mt-1 text-xs text-[#4E565E]">
                    Kata sandi ini hanya ditampilkan <strong>sekali</strong>. Bagikan ke siswa karena mereka wajib menggantinya saat login pertama.
                </p>
            </div>

            <button
                type="button"
                id="copy-credential-btn"
                data-copy-text="NIS: {{ $credential['nis'] }} | Kata Sandi Awal: {{ $credential['password'] }}"
                class="inline-flex shrink-0 cursor-pointer items-center gap-2 rounded-full bg-[#232F3A] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#161F27]"
            >
                <span>Salin Kredensial</span>
            </button>
        </div>

        <div id="credential-banner-details" class="mt-4 grid gap-3 rounded-xl border border-[#DDD5C7] bg-[#FAF5EB] p-4 sm:grid-cols-3">
            <div>
                <p class="text-[10.5px] font-bold uppercase tracking-wider text-[#7C7A72]">Nama Siswa</p>
                <p id="credential-banner-name" class="mt-1 text-sm font-bold text-[#1E252B]">{{ $credential['name'] }}</p>
            </div>
            <div>
                <p class="text-[10.5px] font-bold uppercase tracking-wider text-[#7C7A72]">NIS</p>
                <p id="credential-banner-nis" class="tabular-nums mt-1 font-mono text-sm font-bold text-[#1E252B]">{{ $credential['nis'] }}</p>
            </div>
            <div>
                <p class="text-[10.5px] font-bold uppercase tracking-wider text-[#7C7A72]">Kata Sandi Awal</p>
                <p id="credential-banner-password" class="tabular-nums mt-1 font-mono text-base font-extrabold tracking-wide text-[#E87B5A]">{{ $credential['password'] }}</p>
            </div>
        </div>
    </section>
@elseif ((is_array($credential) && ($credential['mode'] ?? null) === 'import') || ($hasImportCredentials ?? false))
    <section class="pb-notebook-card overflow-hidden p-5 sm:p-6" id="import-credential-banner">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <span id="import-credential-banner-badge" class="inline-flex items-center rounded-full border border-[#B9D4F1] bg-[#E7F1FC] px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider text-[#346392]">
                    Unduh Sekali Pasca-Impor
                </span>
                <h3 id="import-credential-banner-title" class="mt-2 text-base font-extrabold text-[#1E252B]">
                    {{ $credential['title'] ?? 'Daftar Kata Sandi Awal Hasil Impor Tersedia' }}
                </h3>
                <p id="import-credential-banner-desc" class="mt-1 text-xs text-[#4E565E]">
                    File Excel daftar kata sandi awal hanya dapat diunduh <strong>satu kali</strong> dari sesi ini. Setelah diunduh, file otomatis dihapus demi keamanan.
                </p>
            </div>

            <a
                id="import-credential-download-btn"
                href="{{ route('guru-pj.akun.import.credentials') }}"
                class="inline-flex shrink-0 items-center gap-2 rounded-full bg-[#232F3A] px-5 py-2.5 text-xs font-bold text-white transition hover:bg-[#161F27]"
            >
                <span>Unduh Daftar Kata Sandi Awal (.xlsx)</span>
            </a>
        </div>
    </section>
@endif
