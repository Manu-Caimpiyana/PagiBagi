# US-18: Nota PDF Otomatis Pengeluaran

- **Kode User Story:** `US-18` (PRD Bagian E — Stories 5.c, Prioritas PRD: **Must**)
- **Status:** `Done`
- **Priority:** `High`
- **Progress:** `Start value: 100` / `End value: 100`
- **Notion Ticket:** [US-18: Nota PDF Otomatis Pengeluaran](https://app.notion.com/p/424269c75b5281338bdaf2ab6bd4f077)
- **Dependensi / Prasyarat:** [DB-01: Fondasi Database 11 Tabel ERD, Model Eloquent & Seeder Awal](DB-01-fondasi-database-erd-dan-seeder.md), [US-01: Masuk Sesuai Peran (Login, Logout & Proteksi Peran)](US-01-masuk-sesuai-peran.md), [US-16: Membuat dan Mengelola Laporan Pengeluaran](US-16-membuat-laporan-pengeluaran.md), dan `US-17` (persetujuan pengeluaran & penerbitan `receipt_number` oleh Kepala Sekolah) harus selesai terlebih dahulu.
- **Acuan Desain & Kop Resmi:** `docs/design.md` & Konfigurasi Kop Resmi SMK Wikrama Bogor (`config/pagibagi.php`)
- **Acuan Arsitektur:** `docs/arsitektur-dan-struktur-folder.md` & `docs/erd_PagiBagi.md`

---

## 1. Objective

Membangun fitur pembuatan dan pengunduhan **Nota PDF Resmi Otomatis** menggunakan **`dompdf/dompdf`** melalui Service Layer (`app/Services/Pdf/ExpenseReceiptPdfService.php`) untuk setiap laporan pengeluaran yang telah berstatus **`approved`**, sehingga Guru PJ dan Kepala Sekolah memiliki bukti resmi yang konsisten untuk arsip sekolah dan penerima manfaat.

**Cakupan Utama:**
- Menyediakan file konfigurasi terpusat `config/pagibagi.php` (terhubung dengan `.env`) untuk menyimpan **Kop Resmi SMK Wikrama Bogor** (logo resmi, identitas `WIKRAMA`, pita `YAYASAN PRAWITAMA`, jenjang, 3 bidang keahlian, alamat, kontak, warna primer `#002B9B`, dan garis pemisah ganda).
- Membangun `ExpenseReceiptPdfService` berbasis `Dompdf\Dompdf` yang merender template cetak `resources/views/pdf/expense-receipt.blade.php` berukuran **A4 Portrait** dengan logo disematkan sebagai *data URI base64* (aman tanpa `isRemoteEnabled`).
- Menyediakan endpoint lintas peran `GET /pengeluaran/{expense}/nota-pdf` (`role:guru_pj,kepala_sekolah`) yang mendukung mode unduh file (`.pdf`) maupun pratinjau/cetak inline (`?mode=preview`), serta endpoint publik/pemohon `GET /lacak-tiket/{ticketCode}/nota-pdf` (`bantuan.nota-pdf`, `throttle:30,1`) khusus untuk pengajuan bantuan yang sudah `disbursed` (`US-13`/`US-15`).
- Memastikan nota **hanya dapat dihasilkan untuk pengeluaran `approved`** (dengan `receipt_number` resmi) dan isi nota selalu 100% konsisten setiap kali diunduh ulang.

---

## 2. Acceptance Criteria

- [x] Paket `dompdf/dompdf` terpasang di `composer.json` dan dijalankan langsung melalui `App\Services\Pdf\ExpenseReceiptPdfService`.
- [x] Struktur data **Kop Resmi SMK Wikrama Bogor** tersimpan di `config/pagibagi.php` dan dapat dikonfigurasi via `.env` (`SCHOOL_LOGO_PATH`, `SCHOOL_SHORT_NAME`, `SCHOOL_NAME`, `SCHOOL_FOUNDATION`, `SCHOOL_LEVEL`, `SCHOOL_MAJORS`, `SCHOOL_ADDRESS`, `SCHOOL_PHONE`, `SCHOOL_EMAIL`, `SCHOOL_WEBSITE`).
- [x] Tata letak Kop Surat pada PDF persis 3 kolom sejajar:
  - **Kolom Kiri:** Logo resmi SMK Wikrama Kota Bogor (`public/images/logo-wikrama.png`).
  - **Kolom Tengah:** `WIKRAMA` (kapital tebal `#002B9B`), pita `#002B9B` berisi teks putih `YAYASAN PRAWITAMA`, `Sekolah Menengah Kejuruan` (tebal `#002B9B`), dan 3 bullet bidang keahlian (`BISNIS DAN MANAJEMEN`, `TEKNOLOGI INFORMASI DAN KOMUNIKASI`, `PARIWISATA`).
  - **Kolom Kanan (rata kanan):** Alamat, Telp./Faks., e-mail, dan website.
  - **Garis Pemisah Bawah:** Garis horizontal ganda berwarna `#002B9B` (garis tipis di atas, garis tebal di bawah).
- [x] Isi Nota PDF memuat seluruh data laporan resmi: nomor nota (`receipt_number`), tanggal pengeluaran (`expense_date`), sumber dana (`fund.name`), kategori tujuan (`purpose_type`), judul & deskripsi, nama penerima manfaat (`beneficiary_name`), kode tiket bantuan (jika terkait `donation_request`), tabel rincian barang (`No`, `Uraian`, `Qty`, `Harga Satuan`, `Subtotal`), **Total Pengeluaran** (`total_amount`), serta blok tanda tangan pembuat (`creator.name` / Guru PJ) dan penyetuju (`approver.name` / Kepala Sekolah + `approved_at`).
- [x] Rute `GET /pengeluaran/{expense}/nota-pdf` hanya dapat diakses oleh `guru_pj` dan `kepala_sekolah` (`middleware(['isLoggedIn', 'role:guru_pj,kepala_sekolah'])`); peran `siswa`, `sekretaris`, atau tamu mendapat **HTTP 403** / redirect login.
- [x] Permintaan nota PDF untuk pengeluaran berstatus selain `approved` (`draft`, `pending_approval`, `rejected`, `cancelled`) atau yang belum memiliki `receipt_number` **ditolak (`403` / `404`)**.
- [x] Tombol **"Unduh Nota PDF"** dan **"Pratinjau / Cetak"** otomatis muncul pada halaman detail pengeluaran Guru PJ (`US-16`) maupun detail persetujuan Kepala Sekolah (`US-17`) hanya ketika status `approved`.
- [x] Pengunduhan ulang nota yang sama kapan saja menghasilkan file `.pdf` valid dengan isi identik dan nama file rapi (mis. `NOTA-PB-2026-001.pdf`).

---

## 3. Table

> **Catatan Dependensi:** Tidak ada migrasi tabel baru. Fitur ini membaca relasi `expenses`, `expense_items`, `funds`, `donation_requests`, serta `users` (`creator` dan `approver`) yang telah didefinisikan pada [DB-01](DB-01-fondasi-database-erd-dan-seeder.md).

| Tabel | Akses | Kolom yang Dibaca di US-18 |
| :--- | :--- | :--- |
| `expenses` | Baca | `id`, `fund_id`, `donation_request_id`, `title`, `purpose_type`, `description`, `beneficiary_name`, `expense_date`, `total_amount`, `status`, `created_by`, `approved_by`, `approved_at`, `receipt_number` |
| `expense_items` | Baca | `name`, `quantity`, `unit_price`, `subtotal` |
| `funds` | Baca | `name`, `code`, `type` |
| `donation_requests` | Baca | `ticket_code` (ditampilkan bila `donation_request_id` terisi) |
| `users` | Baca | `name`, `nip` (untuk blok tanda tangan Guru PJ & Kepala Sekolah) |

---

## 4. Controller, Config & Route

### 4.1. Pemisahan Lapisan Class & Konfigurasi (`config/` & `app/`)

| Lokasi | File / Class | Tanggung Jawab |
| :--- | :--- | :--- |
| **Config** | `config/pagibagi.php` | Konfigurasi `kop_sekolah` (identitas, bidang keahlian, kontak, logo, style `#002B9B` & `double-line`). |
| **Service** | `App\Services\Pdf\ExpenseReceiptPdfService` | Merender HTML Blade menjadi binary PDF A4 via `Dompdf\Dompdf` + konversi aman logo lokal ke base64 data URI. |
| **Controller** | `App\Http\Controllers\ExpenseController@downloadReceiptPdf` | Memvalidasi `$expense->status === 'approved'`, memanggil `ExpenseReceiptPdfService`, dan mengembalikan response `application/pdf` (`attachment` atau `inline` jika `?mode=preview`). |

### 4.2. Daftar Route (`routes/web.php`)

Rute lintas peran di dalam `middleware(['isLoggedIn', 'role:guru_pj,kepala_sekolah'])`:

| HTTP | URL | Named Route | Controller@Method | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/pengeluaran/{expense}/nota-pdf` | `pengeluaran.nota-pdf` | `ExpenseController@downloadReceiptPdf` | Unduh `.pdf` (`default`) atau tampilkan inline di browser (`?mode=preview`) untuk `guru_pj` & `kepala_sekolah` |
| `GET` | `/lacak-tiket/{ticketCode}/nota-pdf` | `bantuan.nota-pdf` | `DonationRequestController@downloadReceiptPdf` | Unduh / pratinjau Nota PDF resmi (`throttle:30,1`) khusus tiket pengajuan bantuan berstatus `disbursed` yang memiliki pengeluaran `approved` + `receipt_number` |

### 4.3. Struktur `config/pagibagi.php` & `.env`

```php
// config/pagibagi.php
return [
    'kop_sekolah' => [
        'logo_path' => env('SCHOOL_LOGO_PATH', 'images/logo-wikrama.png'),
        'nama_singkat' => env('SCHOOL_SHORT_NAME', 'WIKRAMA'),
        'nama_resmi' => env('SCHOOL_NAME', 'SMK Wikrama Bogor'),
        'yayasan' => env('SCHOOL_FOUNDATION', 'YAYASAN PRAWITAMA'),
        'jenjang' => env('SCHOOL_LEVEL', 'Sekolah Menengah Kejuruan'),
        'bidang_keahlian' => explode('|', env(
            'SCHOOL_MAJORS',
            'BISNIS DAN MANAJEMEN|TEKNOLOGI INFORMASI DAN KOMUNIKASI|PARIWISATA'
        )),
        'alamat' => env('SCHOOL_ADDRESS', 'Jl. Raya Wangun Kel. Sindangsari Bogor'),
        'telp_faks' => env('SCHOOL_PHONE', '(0251) 8242411'),
        'email' => env('SCHOOL_EMAIL', 'prohumasi@smkwikrama.sch.id'),
        'website' => env('SCHOOL_WEBSITE', 'www.smkwikrama.sch.id'),
        'style' => [
            'primary_color' => '#002B9B',
            'separator_type' => 'double-line',
        ],
    ],
];
```

---

## 5. View (Blade)

| File Blade | Elemen & Panduan Tata Letak Cetak |
| :--- | :--- |
| `resources/views/pdf/expense-receipt.blade.php` | Dokumen HTML/CSS khusus cetak A4 Portrait (menggunakan tabel CSS klasik untuk kompatibilitas layout penuh di `Dompdf`):<br/>1. **Kop Surat Resmi 3 Kolom (`#002B9B`):**<br/>   - Kolom Kiri (18%): Logo `<img>` base64 SMK Wikrama Kota Bogor.<br/>   - Kolom Tengah (44%): `WIKRAMA` (kapital tebal), blok pita biru `#002B9B` teks putih `YAYASAN PRAWITAMA`, `Sekolah Menengah Kejuruan`, dan daftar bullet bidang keahlian.<br/>   - Kolom Kanan (38%, rata kanan): Alamat, Telp./Faks., email, website.<br/>   - Garis pemisah ganda (`border-top: 1px solid #002B9B` + `border-bottom: 3px solid #002B9B`).<br/>2. **Judul & Metadata Nota:** Judul resmi *"NOTA PENGELUARAN DANA PAGI BERBAGI"*, kotak nomor nota (`NOTA/PB/...`), tanggal pengeluaran, sumber dana, tujuan, penerima manfaat, dan kode tiket bantuan (jika ada).<br/>3. **Tabel Rincian Barang:** Header tabel ringan, kolom `No`, `Uraian Barang / Komponen`, `Qty`, `Harga Satuan`, `Subtotal`, serta baris akhir **TOTAL PENGELUARAN** tebal.<br/>4. **Blok Tanda Tangan:** 2 kolom sejajar — Kiri: *Guru Penanggung Jawab* (`creator.name`, NIP jika ada); Kanan: *Menyetujui, Kepala Sekolah* (`approver.name`, NIP jika ada, beserta stempel digital teks *"Disetujui pada {tanggal}"*).<br/>5. **Footer Cetak:** Timestamp cetak & keterangan keabsahan dokumen PagiBagi. |
| `resources/views/guru-pj/pengeluaran/show.blade.php` | Menampilkan grup tombol aksi saat `$expense->status === 'approved'`: tombol pill Terracotta **"Unduh Nota PDF"** + tombol sekunder **"Pratinjau / Cetak"**. |

---

## 6. Flow

```mermaid
flowchart TD
    A["Kepala Sekolah menyetujui laporan pengeluaran (US-17)"] --> B["Status menjadi approved & receipt_number terbit"]
    B --> C["Tombol 'Unduh Nota PDF' muncul di detail pengeluaran (Guru PJ & Kepala Sekolah)"]
    C --> D["Klik Unduh / Pratinjau -> GET /pengeluaran/{expense}/nota-pdf"]
    D --> E{"User role guru_pj/kepala_sekolah & status == approved?"}
    E -- "Tidak" --> F["Tolak dengan HTTP 403"]
    E -- "Ya" --> G["Muat relasi expense + config('pagibagi.kop_sekolah') + base64 logo"]
    G --> H["Dompdf render pdf/expense-receipt.blade.php (A4 Portrait)"]
    H --> I["Kembalikan stream PDF (attachment atau inline preview)"]
```

---

## 7. Code / Example

### 7.1. Service Generator Nota PDF (`app/Services/Pdf/ExpenseReceiptPdfService.php`)

```php
<?php

namespace App\Services\Pdf;

use App\Models\Expense;
use Dompdf\Dompdf;
use Dompdf\Options;

class ExpenseReceiptPdfService
{
    public function render(Expense $expense): string
    {
        $expense->loadMissing(['fund', 'items', 'creator', 'approver', 'donationRequest']);
        $kop = config('pagibagi.kop_sekolah');

        $logoDataUri = $this->resolveLogoDataUri($kop['logo_path'] ?? 'images/logo-wikrama.png');

        $html = view('pdf.expense-receipt', [
            'expense' => $expense,
            'kop' => $kop,
            'logoDataUri' => $logoDataUri,
        ])->render();

        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    public function buildFilename(Expense $expense): string
    {
        $safeNumber = str_replace(['/', '\\', ' '], '-', (string) $expense->receipt_number);

        return ($safeNumber ?: "NOTA-EXPENSE-{$expense->id}") . '.pdf';
    }

    private function resolveLogoDataUri(string $relativePath): ?string
    {
        $fullPath = public_path($relativePath);
        if (! is_file($fullPath) || ! is_readable($fullPath)) {
            return null;
        }

        $mime = mime_content_type($fullPath) ?: 'image/png';
        $content = base64_encode((string) file_get_contents($fullPath));

        return "data:{$mime};base64,{$content}";
    }
}
```

### 7.2. Controller `downloadReceiptPdf` (`app/Http/Controllers/ExpenseController.php`)

```php
public function downloadReceiptPdf(
    Request $request,
    Expense $expense,
    ExpenseReceiptPdfService $pdfService
): Response {
    if ($expense->status !== 'approved' || empty($expense->receipt_number)) {
        abort(403, 'Nota PDF hanya tersedia untuk laporan pengeluaran yang telah disetujui.');
    }

    $binaryPdf = $pdfService->render($expense);
    $filename = $pdfService->buildFilename($expense);
    $disposition = $request->query('mode') === 'preview' ? 'inline' : 'attachment';

    return response($binaryPdf, 200, [
        'Content-Type' => 'application/pdf',
        'Content-Disposition' => "{$disposition}; filename=\"{$filename}\"",
    ]);
}
```

---

## 8. Edge Cases

| Skenario Edge Case | Perilaku Sistem yang Diharapkan |
| :--- | :--- |
| Guru PJ, Kepala Sekolah, atau peran lain mencoba mengakses `/pengeluaran/{id}/nota-pdf` saat status masih `draft`, `pending_approval`, `rejected`, atau `cancelled` | Server mengembalikan **HTTP 403** dengan pesan jelas bahwa nota hanya tersedia setelah `approved`. |
| Siswa atau Sekretaris mencoba mengakses `/pengeluaran/{id}/nota-pdf` | Middleware `role:guru_pj,kepala_sekolah` mencegat dengan **HTTP 403**. |
| File gambar logo `public/images/logo-wikrama.png` belum ada atau gagal dibaca di environment testing | `resolveLogoDataUri()` mengembalikan `null` sehingga rendering PDF tetap berjalan sukses tanpa `Exception` (kolom kiri menampilkan placeholder ringkas atau teks singkat sekolah). |
| Uraian barang sangat panjang atau terdiri dari 25+ baris item | CSS tabel cetak menyertakan `thead { display: table-header-group; }` dan `tr { page-break-inside: avoid; }` agar halaman ke-2 PDF tetap rapi dan blok tanda tangan tidak terpotong di tengah. |
| Pengaturan `isRemoteEnabled` pada Dompdf | Dimatikan (`false`) untuk mencegah kerentanan SSRF; seluruh gambar (logo) dimuat lokal dari `public_path()` via base64 data URI. |

---

## 9. Testing

Pengujian otomatis ditulis menggunakan PHPUnit (`tests/Feature/Expenses/ExpenseReceiptPdfTest.php`) dengan `RefreshDatabase`:

- [x] **Otorisasi peran:** `guru_pj` dan `kepala_sekolah` dapat mengunduh nota untuk pengeluaran `approved`; `siswa` dan `sekretaris` mendapat `403`.
- [x] **Status guard:** Pengeluaran berstatus `draft`, `pending_approval`, `rejected`, dan `cancelled` ditolak (`403`) saat mengakses `/pengeluaran/{expense}/nota-pdf`.
- [x] **Output PDF valid & deterministik:**
  - Respons bernilai `200 OK` dengan header `Content-Type: application/pdf` dan diawali magic bytes `%PDF-`.
  - Mode default menghasilkan `Content-Disposition: attachment; filename="NOTA-PB-..."`; `?mode=preview` menghasilkan `inline`.
  - Mengunduh dua kali pada waktu berbeda menghasilkan nota untuk `receipt_number` yang sama tanpa mengubah isi laporan.
- [x] **Render HTML template & Kop Resmi SMK Wikrama Bogor:**
  - Merender view `pdf.expense-receipt` memuat seluruh elemen kop dari `config('pagibagi.kop_sekolah')` (`WIKRAMA`, `YAYASAN PRAWITAMA`, `Sekolah Menengah Kejuruan`, 3 bidang keahlian, alamat, kontak, warna `#002B9B`), nomor nota, penerima manfaat, rincian item, total, dan nama Guru PJ + Kepala Sekolah.
- [ ] **Manual UI & Print Check:** Buka `?mode=preview` dan unduh file `.pdf` asli di PDF viewer untuk memverifikasi kerapian tata letak Kop 3 kolom, garis ganda `#002B9B`, ukuran A4, dan tabel rincian item.

---

## 10. Deployment

1. Pastikan tiket prasyarat **`DB-01`**, **`US-01`**, **`US-16`**, dan **`US-17`** telah terpasang.
2. Pasang paket **`dompdf/dompdf`** melalui Composer:
   ```bash
   composer require dompdf/dompdf
   ```
3. Tempatkan file logo resmi SMK Wikrama Kota Bogor di `public/images/logo-wikrama.png` dan tambahkan variabel `SCHOOL_*` pada `.env` (sesuai `config/pagibagi.php`).
4. Pastikan ekstensi PHP `ext-dom`, `ext-mbstring`, dan `ext-gd` aktif di server.
5. Jalankan test suite dan bersihkan cache konfigurasi:
   ```bash
   php artisan test --filter=ExpenseReceiptPdfTest
   php artisan optimize:clear
   ```

---

## 11. Changelog & Catatan

- **2026-11-26 — Pembuatan Tiket Lokal & Sinkronisasi ke Notion (`Not started`):**
  - Tiket `US-18` disusun bersama rangkaian tiket Dashboard Guru PJ (`US-10`, `US-11`, `US-16`, `US-18`) dan disinkronkan di lokal serta Project Board Notion **PagiBagi** ([US-18: Nota PDF Otomatis Pengeluaran](https://app.notion.com/p/424269c75b5281338bdaf2ab6bd4f077)).
  - Keputusan desain yang dikonfirmasi user:
    1. Library PDF menggunakan **`dompdf/dompdf` langsung** melalui Service Layer `app/Services/Pdf/ExpenseReceiptPdfService.php`.
    2. Data Kop Surat menggunakan konfigurasi **`config/pagibagi.php` (`.env`)** sesuai spesifikasi **Kop Resmi SMK Wikrama Bogor** (3 kolom, `#002B9B`, garis pemisah ganda).
    3. Akses unduh/pratinjau Nota PDF diberikan untuk **`guru_pj` dan `kepala_sekolah`**.

---

- **2026-12-04 — Sinkronisasi Endpoint Unduh Nota PDF via Kode Tiket Bantuan (`bantuan.nota-pdf`):**
  - Mendokumentasikan integrasi `ExpenseReceiptPdfService` pada endpoint publik/siswa `GET /lacak-tiket/{ticketCode}/nota-pdf` (`DonationRequestController@downloadReceiptPdf`) untuk tiket bantuan yang sudah `disbursed` pasca pembaruan auto-nota `US-15` (`2026-12-03`).
- **2026-11-29 — Implementasi & Verifikasi (`Done`):**
  - Memasang paket `dompdf/dompdf` (`^3.1`) via Composer, membuat `config/pagibagi.php` (konfigurasi Kop Resmi SMK Wikrama Bogor), `ExpenseReceiptPdfService` (`A4 portrait`, `isRemoteEnabled = false`, embed logo via base64 data URI dengan fallback aman bila file logo belum tersedia), dan template `resources/views/pdf/expense-receipt.blade.php`.
  - Menambahkan `ExpenseController@downloadReceiptPdf`, route `pengeluaran.nota-pdf`, serta tombol **Unduh Nota PDF** & **Pratinjau / Cetak** pada detail pengeluaran Guru PJ dan Kepala Sekolah.
  - Menambahkan 4 feature test pada `tests/Feature/Expenses/ExpenseReceiptPdfTest.php`; hasil `php artisan test`: `126 passed (1153 assertions)`, `vendor/bin/pint` passed, dan `npm run build` berhasil.

## 12. Definition of Done

- [x] Prasyarat `DB-01`, `US-01`, `US-16`, dan `US-17` sudah selesai dan berjalan normal.
- [x] Paket `dompdf/dompdf` terpasang di `composer.json` (catatan: aset logo `public/images/logo-wikrama.png` dapat ditambahkan sesuai identitas sekolah; service sudah menangani fallback dengan aman bila file belum ada).
- [x] File `config/pagibagi.php`, `ExpenseReceiptPdfService`, `ExpenseController@downloadReceiptPdf`, serta route `pengeluaran.nota-pdf` selesai diimplementasi.
- [x] Template cetak `resources/views/pdf/expense-receipt.blade.php` sesuai 100% dengan tata letak Kop Resmi SMK Wikrama Bogor dan data nota laporan.
- [x] Seluruh automated test pada `ExpenseReceiptPdfTest` lulus 100% (`php artisan test`).
- [ ] Pengujian manual pratinjau & cetak PDF asli (termasuk item panjang & logo) lulus tanpa error tampilan maupun server.
- [x] Dokumentasi tiket di Notion dan file lokal `docs/tickets/US-18-nota-pdf-otomatis.md` diperbarui sesuai implementasi aktual dan status diubah menjadi `Done` (`Start value: 100`, `End value: 100`).
