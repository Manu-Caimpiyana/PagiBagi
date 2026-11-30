@php
    $primaryColor = $kop['style']['primary_color'] ?? '#002B9B';
    $purposeLabels = [
        'bantuan_siswa' => 'Bantuan Siswa',
        'bantuan_warga' => 'Bantuan Warga Sekitar',
        'kegiatan' => 'Kegiatan Sekolah',
        'pembangunan_masjid' => 'Pembangunan / Pemeliharaan Masjid',
        'operasional' => 'Operasional',
        'lainnya' => 'Lainnya',
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Nota Pengeluaran {{ $expense->receipt_number }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm 16mm 16mm 16mm;
        }
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 10.5px;
            color: #1E252B;
            line-height: 1.45;
            margin: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .kop-table td {
            vertical-align: middle;
        }
        .kop-logo {
            width: 68px;
            height: auto;
        }
        .kop-logo-placeholder {
            width: 64px;
            height: 64px;
            border: 1.5px solid {{ $primaryColor }};
            color: {{ $primaryColor }};
            font-weight: bold;
            font-size: 11px;
            text-align: center;
            line-height: 64px;
        }
        .kop-short-name {
            font-size: 19px;
            font-weight: bold;
            color: {{ $primaryColor }};
            letter-spacing: 0.8px;
            line-height: 1.1;
            margin: 0;
        }
        .kop-ribbon {
            display: inline-block;
            background-color: {{ $primaryColor }};
            color: #FFFFFF;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 0.8px;
            padding: 2px 8px;
            margin: 3px 0;
        }
        .kop-level {
            font-size: 10px;
            font-weight: bold;
            color: {{ $primaryColor }};
            margin: 1px 0 3px 0;
        }
        .kop-majors {
            margin: 0;
            padding-left: 13px;
            font-size: 7.5px;
            color: {{ $primaryColor }};
            line-height: 1.3;
        }
        .kop-contact {
            text-align: right;
            font-size: 8.5px;
            color: {{ $primaryColor }};
            line-height: 1.45;
        }
        .kop-separator {
            margin-top: 8px;
            margin-bottom: 14px;
            border-top: 1px solid {{ $primaryColor }};
            border-bottom: 3px solid {{ $primaryColor }};
            height: 2px;
        }
        .doc-title {
            text-align: center;
            font-size: 13.5px;
            font-weight: bold;
            letter-spacing: 0.6px;
            color: #1E252B;
            margin: 0 0 2px 0;
        }
        .doc-subtitle {
            text-align: center;
            font-size: 10px;
            color: #4E565E;
            margin: 0 0 12px 0;
        }
        .meta-box {
            border: 1px solid #C8C0B0;
            background-color: #FAF7F0;
            padding: 10px 12px;
            margin-bottom: 14px;
        }
        .meta-table td {
            padding: 2.5px 4px;
            vertical-align: top;
            font-size: 10px;
        }
        .meta-label {
            width: 24%;
            color: #5C584F;
            font-weight: bold;
        }
        .meta-sep {
            width: 2%;
            color: #5C584F;
        }
        .meta-val {
            width: 24%;
            color: #1E252B;
        }
        .items-table {
            margin-bottom: 14px;
        }
        .items-table thead {
            display: table-header-group;
        }
        .items-table tr {
            page-break-inside: avoid;
        }
        .items-table th {
            background-color: #F2ECE0;
            border-top: 1px solid #2C343C;
            border-bottom: 1.5px solid #2C343C;
            padding: 6px 8px;
            font-size: 9.5px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            text-align: left;
            color: #1E252B;
        }
        .items-table td {
            border-bottom: 1px solid #DDD5C7;
            padding: 6px 8px;
            font-size: 10px;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .total-row td {
            border-top: 1.5px solid #2C343C;
            border-bottom: 1.5px solid #2C343C;
            background-color: #FAF5EB;
            font-weight: bold;
            font-size: 11px;
            padding: 7px 8px;
        }
        .signature-block {
            margin-top: 22px;
            page-break-inside: avoid;
        }
        .signature-table td {
            width: 50%;
            vertical-align: top;
            text-align: center;
            padding: 0 12px;
        }
        .signature-space {
            height: 56px;
        }
        .stamp-text {
            font-size: 8.5px;
            color: #4E6330;
            font-weight: bold;
            margin-top: 14px;
            margin-bottom: 14px;
        }
        .signature-name {
            font-weight: bold;
            text-decoration: underline;
            font-size: 10.5px;
        }
        .signature-nip {
            font-size: 9px;
            color: #4E565E;
        }
        .footer-note {
            margin-top: 20px;
            border-top: 1px dashed #C8C0B0;
            padding-top: 6px;
            font-size: 8.5px;
            color: #7C7A72;
            text-align: center;
        }
    </style>
</head>
<body>
    {{-- Kop Surat Resmi 3 Kolom --}}
    <table class="kop-table">
        <tr>
            <td style="width: 18%;">
                @if ($logoDataUri)
                    <img src="{{ $logoDataUri }}" alt="{{ $kop['nama_resmi'] ?? 'Logo Sekolah' }}" class="kop-logo">
                @else
                    <div class="kop-logo-placeholder">WIKRAMA</div>
                @endif
            </td>
            <td style="width: 44%;">
                <p class="kop-short-name">{{ $kop['nama_singkat'] ?? 'WIKRAMA' }}</p>
                <div class="kop-ribbon">{{ $kop['yayasan'] ?? 'YAYASAN PRAWITAMA' }}</div>
                <p class="kop-level">{{ $kop['jenjang'] ?? 'Sekolah Menengah Kejuruan' }}</p>
                <ul class="kop-majors">
                    @foreach (($kop['bidang_keahlian'] ?? []) as $major)
                        <li>{{ trim($major) }}</li>
                    @endforeach
                </ul>
            </td>
            <td style="width: 38%;" class="kop-contact">
                <div>{{ $kop['alamat'] ?? '' }}</div>
                <div>Telp./Faks.: {{ $kop['telp_faks'] ?? '' }}</div>
                <div>e-mail: {{ $kop['email'] ?? '' }}</div>
                <div>website: {{ $kop['website'] ?? '' }}</div>
            </td>
        </tr>
    </table>
    <div class="kop-separator"></div>

    {{-- Judul & Metadata Nota --}}
    <h1 class="doc-title">NOTA PENGELUARAN DANA PAGI BERBAGI</h1>
    <p class="doc-subtitle">Nomor Nota Resmi: <strong>{{ $expense->receipt_number }}</strong></p>

    <div class="meta-box">
        <table class="meta-table">
            <tr>
                <td class="meta-label">Judul Pengeluaran</td>
                <td class="meta-sep">:</td>
                <td class="meta-val" colspan="4"><strong>{{ $expense->title }}</strong></td>
            </tr>
            <tr>
                <td class="meta-label">Tanggal Pengeluaran</td>
                <td class="meta-sep">:</td>
                <td class="meta-val">{{ $expense->expense_date?->translatedFormat('d F Y') }}</td>
                <td class="meta-label">Sumber Dana</td>
                <td class="meta-sep">:</td>
                <td class="meta-val">{{ $expense->fund?->name ?? '-' }}</td>
            </tr>
            <tr>
                <td class="meta-label">Kategori Tujuan</td>
                <td class="meta-sep">:</td>
                <td class="meta-val">{{ $purposeLabels[$expense->purpose_type] ?? $expense->purpose_type }}</td>
                <td class="meta-label">Penerima Manfaat</td>
                <td class="meta-sep">:</td>
                <td class="meta-val">{{ $expense->beneficiary_name }}</td>
            </tr>
            @if ($expense->donationRequest)
                <tr>
                    <td class="meta-label">Tiket Bantuan Terkait</td>
                    <td class="meta-sep">:</td>
                    <td class="meta-val" colspan="4">{{ $expense->donationRequest->ticket_code }} ({{ $expense->donationRequest->title }})</td>
                </tr>
            @endif
            @if ($expense->description)
                <tr>
                    <td class="meta-label">Keterangan</td>
                    <td class="meta-sep">:</td>
                    <td class="meta-val" colspan="4">{{ $expense->description }}</td>
                </tr>
            @endif
        </table>
    </div>

    {{-- Tabel Rincian Barang --}}
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 7%;" class="text-center">No</th>
                <th style="width: 45%;">Uraian Barang / Komponen</th>
                <th style="width: 10%;" class="text-right">Qty</th>
                <th style="width: 19%;" class="text-right">Harga Satuan</th>
                <th style="width: 19%;" class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($expense->items as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $item->name }}</td>
                    <td class="text-right">{{ $item->quantity }}</td>
                    <td class="text-right">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="4" class="text-right">TOTAL PENGELUARAN</td>
                <td class="text-right">Rp {{ number_format($expense->total_amount, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    {{-- Blok Tanda Tangan --}}
    <div class="signature-block">
        <table class="signature-table">
            <tr>
                <td>
                    <div>Guru Penanggung Jawab,</div>
                    <div class="signature-space"></div>
                    <div class="signature-name">{{ $expense->creator?->name ?? '-' }}</div>
                    @if ($expense->creator?->nip)
                        <div class="signature-nip">NIP. {{ $expense->creator->nip }}</div>
                    @endif
                </td>
                <td>
                    <div>Menyetujui, Kepala Sekolah</div>
                    <div class="stamp-text">
                        Disetujui secara elektronik pada<br>
                        {{ $expense->approved_at?->translatedFormat('d F Y, H:i') ?? '-' }}
                    </div>
                    <div class="signature-name">{{ $expense->approver?->name ?? '-' }}</div>
                    @if ($expense->approver?->nip)
                        <div class="signature-nip">NIP. {{ $expense->approver->nip }}</div>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <div class="footer-note">
        Dokumen resmi ini diterbitkan otomatis oleh Sistem PagiBagi ({{ $kop['nama_resmi'] ?? 'SMK Wikrama Bogor' }}) pada {{ now()->translatedFormat('d F Y, H:i') }}.
    </div>
</body>
</html>
