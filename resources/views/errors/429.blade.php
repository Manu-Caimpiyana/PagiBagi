@extends('errors.layout', [
    'code' => '429',
    'accent' => 'coral',
    'title' => 'Terlalu Banyak Permintaan',
    'eyebrow' => 'PERLINDUNGAN BATAS PERMINTAAN',
    'heading' => 'Terlalu Banyak Percobaan',
    'description' => 'Anda melakukan terlalu banyak permintaan dalam waktu singkat. Sistem membatasi sementara akses ini demi menjaga keamanan akun.',
    'tip' => 'Tunggu sekitar 1 menit lalu coba kembali. Jika Anda lupa kata sandi, hubungi Guru PJ untuk reset kata sandi.',
])

@section('actions')
    <a id="error-429-back-btn" href="{{ url()->previous() !== url()->current() ? url()->previous() : route('login') }}" class="inline-flex items-center gap-2 rounded-full bg-[#E87B5A] px-6 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-[#D66A4A]">
        <span>Kembali</span>
    </a>
    <a id="error-429-home-btn" href="{{ route('home') }}" class="inline-flex items-center rounded-full border border-[#DDD5C7] bg-white px-5 py-2.5 text-sm font-semibold text-[#1E252B] transition hover:bg-[#EFE8D8]">
        Beranda Publik
    </a>
@endsection
