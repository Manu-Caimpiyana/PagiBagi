@extends('errors.layout', [
    'code' => '401',
    'accent' => 'blue',
    'title' => 'Autentikasi Diperlukan',
    'eyebrow' => 'AUTENTIKASI PAGI BERBAGI',
    'heading' => 'Silakan Masuk Terlebih Dahulu',
    'description' => 'Halaman yang Anda buka memerlukan sesi akun aktif. Masuk menggunakan NIS, NIP, atau Email sekolah Anda untuk melanjutkan.',
    'tip' => 'Jika Anda belum memiliki akun atau lupa kata sandi, silakan hubungi Guru PJ Pagi Berbagi.',
])

@section('actions')
    <a id="error-401-login-btn" href="{{ route('login') }}" class="inline-flex items-center gap-2 rounded-full bg-[#E87B5A] px-6 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-[#D66A4A]">
        <span>Masuk ke Akun</span>
        <span aria-hidden="true">&rarr;</span>
    </a>
    <a id="error-401-home-btn" href="{{ route('home') }}" class="inline-flex items-center rounded-full border border-[#DDD5C7] bg-white px-5 py-2.5 text-sm font-semibold text-[#1E252B] transition hover:bg-[#EFE8D8]">
        Beranda Publik
    </a>
@endsection
