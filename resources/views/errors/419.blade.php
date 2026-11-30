@extends('errors.layout', [
    'code' => '419',
    'accent' => 'coral',
    'title' => 'Sesi Halaman Kedaluwarsa',
    'eyebrow' => 'KEAMANAN SESI & FORMULIR',
    'heading' => 'Sesi Halaman Telah Kedaluwarsa',
    'description' => 'Halaman ini dibiarkan terbuka terlalu lama atau token keamanan formulir sudah habis masa berlakunya. Silakan muat ulang halaman dan coba lagi.',
    'tip' => 'Demi keamanan, sesi tidak aktif pada Pagi Berbagi berakhir otomatis setelah 2 jam. Muat ulang halaman atau masuk kembali.',
])

@section('actions')
    <button id="error-419-reload-btn" type="button" onclick="window.location.reload()" class="inline-flex cursor-pointer items-center gap-2 rounded-full bg-[#E87B5A] px-6 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-[#D66A4A]">
        <span>Muat Ulang Halaman</span>
    </button>
    <a id="error-419-login-btn" href="{{ route('login') }}" class="inline-flex items-center rounded-full border border-[#DDD5C7] bg-white px-5 py-2.5 text-sm font-semibold text-[#1E252B] transition hover:bg-[#EFE8D8]">
        Masuk Kembali
    </a>
@endsection
