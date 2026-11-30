@extends('errors.layout', [
    'code' => '503',
    'accent' => 'sage',
    'title' => 'Sedang Dalam Pemeliharaan',
    'eyebrow' => 'PEMELIHARAAN TERJADWAL',
    'heading' => 'Layanan Sedang Dalam Pemeliharaan',
    'description' => 'Portal Pagi Berbagi sedang diperbarui sementara untuk meningkatkan kenyamanan dan keandalan layanan. Kami akan segera kembali.',
    'tip' => 'Silakan tunggu beberapa menit lalu muat ulang halaman ini.',
])

@section('actions')
    <button id="error-503-reload-btn" type="button" onclick="window.location.reload()" class="inline-flex cursor-pointer items-center gap-2 rounded-full bg-[#8FA36B] px-6 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-[#6E824C]">
        <span>Muat Ulang Halaman</span>
    </button>
@endsection
