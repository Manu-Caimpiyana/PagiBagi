@extends('layouts.guest')

@section('title', 'Ganti Kata Sandi — Pagi Berbagi')

@section('content')
    <div id="change-password-card" class="pb-notebook-card p-6 sm:p-8">
        <p id="change-password-eyebrow" class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#E87B5A]">
            KEAMANAN AKUN
        </p>
        <h1 id="change-password-heading" class="mt-1.5 text-2xl font-extrabold tracking-tight text-[#1E252B]">
            Ganti Kata Sandi
        </h1>
        <p id="change-password-subtitle" class="mt-2 text-sm leading-relaxed text-[#4E565E]">
            Perbarui kata sandi akun <strong class="text-[#1E252B]">{{ $user->name }}</strong> ({{ $user->roleLabel() }}).
        </p>

        @if ($user->must_change_password)
            <div id="change-password-required-notice" class="mt-5 rounded-xl border border-[#B9D4F1] bg-[#E7F1FC] px-4 py-3 text-xs leading-relaxed text-[#346392]">
                <strong>Wajib ganti kata sandi awal:</strong> Demi keamanan akun Anda, silakan buat kata sandi baru minimal 8 karakter sebelum melanjutkan ke dashboard.
            </div>
        @endif

        @if (session('info') && ! $user->must_change_password)
            <div id="change-password-info-alert" class="mt-5 rounded-xl border border-[#B9D4F1] bg-[#E7F1FC] px-4 py-3 text-xs font-medium text-[#346392]">
                {{ session('info') }}
            </div>
        @endif

        @if ($errors->any())
            <div id="change-password-error-alert" class="mt-5 rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-4 py-3 text-xs font-medium text-[#A84628]" role="alert">
                <ul class="list-disc space-y-1 pl-4">
                    @foreach ($errors->all() as $error)
                        <li id="change-password-error-item-{{ $loop->index }}">{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form id="change-password-form" method="POST" action="{{ route('password.change.update') }}" class="mt-6 space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="current_password" class="block text-xs font-bold text-[#1E252B]">
                    Kata Sandi Saat Ini
                </label>
                <div class="relative mt-1.5">
                    <input
                        id="current_password"
                        name="current_password"
                        type="password"
                        required
                        autocomplete="current-password"
                        placeholder="Masukkan kata sandi saat ini"
                        class="w-full rounded-xl border bg-white px-4 py-2.5 pr-11 text-sm text-[#1E252B] placeholder-[#9B968C] focus:border-[#5A90C2] focus:outline-none focus:ring-2 focus:ring-[#74A8DA]/25 {{ $errors->has('current_password') ? 'border-[#E87B5A]' : 'border-[#DDD5C7]' }}"
                    >
                    <button id="change-password-toggle-current" type="button" data-toggle-password="current_password" class="absolute inset-y-0 right-0 flex cursor-pointer items-center pr-3.5 text-xs font-semibold text-[#7C7A72] hover:text-[#1E252B]">
                        Lihat
                    </button>
                </div>
            </div>

            <div>
                <label for="password" class="block text-xs font-bold text-[#1E252B]">
                    Kata Sandi Baru
                </label>
                <div class="relative mt-1.5">
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter, berbeda dari kata sandi lama"
                        class="w-full rounded-xl border bg-white px-4 py-2.5 pr-11 text-sm text-[#1E252B] placeholder-[#9B968C] focus:border-[#5A90C2] focus:outline-none focus:ring-2 focus:ring-[#74A8DA]/25 {{ $errors->has('password') ? 'border-[#E87B5A]' : 'border-[#DDD5C7]' }}"
                    >
                    <button id="change-password-toggle-new" type="button" data-toggle-password="password" class="absolute inset-y-0 right-0 flex cursor-pointer items-center pr-3.5 text-xs font-semibold text-[#7C7A72] hover:text-[#1E252B]">
                        Lihat
                    </button>
                </div>
                <p id="change-password-hint" class="mt-1.5 text-[11px] text-[#7C7A72]">
                    Minimal 8 karakter, tidak boleh sama dengan kata sandi sebelumnya, NIS, NIP, atau Email Anda.
                </p>
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-bold text-[#1E252B]">
                    Konfirmasi Kata Sandi Baru
                </label>
                <div class="relative mt-1.5">
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="Ulangi kata sandi baru"
                        class="w-full rounded-xl border border-[#DDD5C7] bg-white px-4 py-2.5 pr-11 text-sm text-[#1E252B] placeholder-[#9B968C] focus:border-[#5A90C2] focus:outline-none focus:ring-2 focus:ring-[#74A8DA]/25"
                    >
                    <button id="change-password-toggle-confirm" type="button" data-toggle-password="password_confirmation" class="absolute inset-y-0 right-0 flex cursor-pointer items-center pr-3.5 text-xs font-semibold text-[#7C7A72] hover:text-[#1E252B]">
                        Lihat
                    </button>
                </div>
            </div>

            <button id="change-password-submit" type="submit" class="mt-2 flex w-full cursor-pointer items-center justify-center gap-2 rounded-full bg-[#E87B5A] px-6 py-3 text-sm font-bold text-white transition hover:bg-[#D66A4A]">
                <span>Simpan Kata Sandi Baru</span>
                <span aria-hidden="true">&rarr;</span>
            </button>
        </form>

        <div class="mt-5 flex items-center justify-between border-t border-[#DDD5C7] pt-4 text-xs">
            @if (! $user->must_change_password)
                <a id="change-password-back-link" href="{{ route($user->dashboardRouteName()) }}" class="font-semibold text-[#4A80B0] hover:text-[#1E252B]">
                    &larr; Kembali ke Dashboard
                </a>
            @else
                <span id="change-password-logout-prompt" class="text-[#7C7A72]">Ingin keluar terlebih dahulu?</span>
            @endif

            <form id="change-password-logout-form" method="POST" action="{{ route('logout') }}">
                @csrf
                <button id="change-password-logout-btn" type="submit" class="cursor-pointer font-semibold text-[#A84628] hover:underline">
                    Keluar Akun
                </button>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-toggle-password]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.togglePassword);
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            button.textContent = isHidden ? 'Tutup' : 'Lihat';
        });
    });
</script>
@endpush
