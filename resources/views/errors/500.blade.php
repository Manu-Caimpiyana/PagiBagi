@extends('errors.layout', [
    'code' => '500',
    'accent' => 'coral',
    'title' => 'Gangguan pada Server',
    'eyebrow' => 'GANGGUAN SISTEM INTERNAL',
    'heading' => 'Terjadi Gangguan pada Server',
    'description' => 'Maaf, terjadi kendala teknis saat memproses permintaan Anda. Data Anda tetap aman — silakan coba muat ulang beberapa saat lagi.',
    'tip' => 'Jika gangguan terus berlanjut, laporkan kepada Guru PJ atau pengelola sistem sekolah beserta waktu kejadiannya.',
])

@section('actions')
    <button id="error-500-reload-btn" type="button" onclick="window.location.reload()" class="inline-flex cursor-pointer items-center gap-2 rounded-full bg-[#E87B5A] px-6 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-[#D66A4A]">
        <span>Coba Lagi</span>
    </button>
    <a id="error-500-home-btn" href="/" class="inline-flex items-center rounded-full border border-[#DDD5C7] bg-white px-5 py-2.5 text-sm font-semibold text-[#1E252B] transition hover:bg-[#EFE8D8]">
        Beranda Publik
    </a>
@endsection
