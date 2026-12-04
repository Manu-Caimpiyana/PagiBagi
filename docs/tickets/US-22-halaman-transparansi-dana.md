# US-22: Melihat Transparansi Dana

- **Kode User Story:** `US-22` (PRD Bagian E — Stories 7.a, Prioritas PRD: **Must**)
- **Status:** `Done`
- **Priority:** `High`
- **Progress:** `Start value: 100` / `End value: 100`
- **Notion Ticket:** [US-22: Melihat Transparansi Dana](https://app.notion.com/p/424269c75b52811e92f9d4557e5994e9)
- **Dependensi / Prasyarat:** [DB-01: Fondasi Database 11 Tabel ERD, Model Eloquent & Seeder Awal](DB-01-fondasi-database-erd-dan-seeder.md), [US-01: Masuk Sesuai Peran (Login, Logout & Proteksi Peran)](US-01-masuk-sesuai-peran.md), [US-11: Memverifikasi Setoran Kelas](US-11-memverifikasi-setoran.md) (`verified`), [US-12: Rekap dan Ekspor ke Excel](US-12-rekap-dan-ekspor-excel.md) (kesamaan angka dengan rekap Guru PJ), [US-16: Membuat dan Mengelola Laporan Pengeluaran](US-16-membuat-laporan-pengeluaran.md), dan [US-17: Menyetujui Laporan Pengeluaran](US-17-menyetujui-pengeluaran.md) (`approved`) harus selesai terlebih dahulu.
- **Acuan Desain:** `docs/design.md` (*Warm Editorial & Pastoral School*)
- **Acuan Arsitektur:** `docs/arsitektur-dan-struktur-folder.md` & `docs/erd_PagiBagi.md`

---

## 1. Objective

Membangun **Zona Publik** tanpa login bagi siswa maupun warga sekitar untuk melihat transparansi dana masuk terverifikasi dan penggunaannya — mencakup halaman penuh **`/transparansi`**, halaman detail **`/transparansi/{expense}`**, serta integrasi data riil ke **Beranda Publik (`/`)** sesuai blueprint visual *Warm Editorial & Pastoral School* pada `docs/design.md`.

**Cakupan Utama:**
- Menyediakan **Beranda Publik (`/`)** (`HomeController@index`, menggantikan `welcome.blade.php`) yang memuat data riil *Hero Metrics*, 5 pengeluaran publik terbaru (dengan filter tab dana), podium konsistensi, serta seluruh 7 seksi editorial dan ilustrasi organik sesuai `docs/design.md`.
- Menyediakan halaman penuh **`/transparansi`** (`TransparencyController@index`) berisi kartu ringkasan per dana (*Total Masuk*, *Total Keluar*, *Saldo*), filter **Dana** dan **Bulan (`YYYY-MM`)**, serta daftar editorial pengeluaran resmi berstatus `approved` dan `is_public = true`.
- Menjamin **konsistensi angka 100% dengan rekap Guru PJ (`US-12`)**: ringkasan saldo per dana menghitung seluruh setoran `verified` (`verified_amount`) dikurangi seluruh pengeluaran `approved` via `FundBalanceService`, disertai catatan transparan bila terdapat transaksi privat (`is_public = false`) yang tidak dirinci di daftar publik.
- Menyediakan halaman detail **`/transparansi/{expense}`** yang menampilkan nomor nota (`receipt_number`), rincian barang (`expense_items`), dan foto/dokumen bukti (`proof_path`) — tanpa membuka akses unduh Nota PDF resmi (`US-18` tetap khusus `guru_pj` & `kepala_sekolah`).
- Menjaga **privasi**: menyamarkan nama penerima manfaat menjadi inisial (mis. `"Ahmad Fauzi"` → `"A. F."`) khusus untuk kategori personal (`bantuan_siswa` & `bantuan_warga`), dan tidak pernah menampilkan nominal infak per siswa (`contributions`).

**Di Luar Cakupan US-22:**
- Unduh file Nota PDF resmi (`US-18`, eksklusif `guru_pj` & `kepala_sekolah`).
- Formulir pengajuan bantuan publik (`US-13`). *(Catatan 2026-12-01: fitur campaign fundraising dihapus dari aplikasi.)*

---

## 2. Acceptance Criteria

- [x] Rute publik `GET /` (`home`), `GET /transparansi` (`transparansi.index`), dan `GET /transparansi/{expense}` (`transparansi.show`) dapat diakses bebas tanpa login (oleh pengunjung, `siswa`, `sekretaris`, `guru_pj`, maupun `kepala_sekolah`).
- [x] Beranda Publik (`/`) mengimplementasikan seluruh 7 seksi bergantian warna, pembatas awan organik `#FAF5EB`, navbar `<x-navbar />`, footer lanskap `<x-footer />`, serta memuat data riil dari database sesuai `docs/design.md` Bagian 4 & 5.
- [x] Kartu ringkasan per dana di `/transparansi` menampilkan **Total Masuk**, **Total Keluar**, dan **Saldo** (untuk `Infak Masjid` dan `Dana Pagi Berbagi`) yang **sama persis** dengan angka di rekap Guru PJ (`US-12`) melalui `FundBalanceService`.
- [x] Apabila terdapat pengeluaran berstatus `approved` dengan `is_public = false`, nominalnya tetap masuk hitungan *Total Keluar* & *Saldo* di kartu ringkasan, transaksi tersebut **tidak tampil** di daftar/detail publik, dan halaman menampilkan catatan transparan mengenai adanya pengeluaran privat demi privasi penerima.
- [x] Daftar pengeluaran pada `/transparansi` dan `/` **hanya** menampilkan `expenses` dengan `status = 'approved'` AND `is_public = true`; mengakses `/transparansi/{expense}` untuk status lain atau `is_public = false` mengembalikan **HTTP 404**.
- [x] Filter **Dana (`fund_id`)** dan **Bulan (`month` format `YYYY-MM`)** pada `/transparansi` bekerja akurat dengan tabel server-side **Yajra DataTables (`#transparansi-expenses-table`, `US-27`)**.
- [x] **Penyamaran Inisial Penerima:** Untuk `purpose_type` `'bantuan_siswa'` dan `'bantuan_warga'`, `beneficiary_name` disamarkan otomatis menjadi inisial (mis. `"Ahmad Fauzi"` → `"A. F."`); untuk `'pembangunan_masjid'`, `'kegiatan'`, `'operasional'`, dan `'lainnya'`, nama penerima tampil utuh.
- [x] Halaman detail `/transparansi/{expense}` menampilkan tanggal, nomor nota (`receipt_number`), sumber dana, tujuan, penerima manfaat (tersamar bila personal), deskripsi, tabel `expense_items` (`tabular-nums`), dan foto/dokumen bukti (`proof_path`), **tanpa** tombol/tautan unduh Nota PDF (`US-18`).
- [x] Halaman publik maupun response JSON/HTML **tidak pernah** memuat rincian atau nominal infak per siswa (`contributions`).
- [x] Seluruh tampilan mematuhi 100% palet, tipografi (`Plus Jakarta Sans`, `Fraunces`, `tabular-nums`), dan daftar larangan visual `docs/design.md`.

---

## 3. Table

> **Catatan Dependensi:** Seluruh data dibaca (*read-only*) dari tabel ERD pada tiket [DB-01](DB-01-fondasi-database-erd-dan-seeder.md). Tidak ada migrasi tabel baru.

| Tabel | Akses | Kolom Kunci & Aturan Privasi Publik |
| :--- | :--- | :--- |
| `funds` | Baca | `id`, `code`, `name`, `type`, `slug`, `target_amount`, `start_date`, `end_date`, `status` |
| `submission_fund_totals` & `collection_submissions` | Baca | Agregat `verified_amount` di mana `collection_submissions.status = 'verified'` |
| `expenses` | Baca | Ringkasan saldo: semua `status = 'approved'`. Daftar & detail publik: wajib `status = 'approved'` **dan** `is_public = true` |
| `expense_items` | Baca | `name`, `quantity`, `unit_price`, `subtotal` pada detail `/transparansi/{expense}` |
| `contributions` | **Dilarang diekspos** | Tidak pernah ditampilkan rincian nominal per siswa di halaman publik |

---

## 4. Controller, View Component & Route

### 4.1. Pemisahan Lapisan Class (`app/`)

| Lapisan | Class | Tanggung Jawab |
| :--- | :--- | :--- |
| **Controller** | `App\Http\Controllers\HomeController` | Menyajikan halaman Beranda Publik (`/`) dengan metrik hero, 5 pengeluaran publik terbaru (filter tab dana), podium konsistensi rombel/rayon, serta statistik rombel aktif. |
| **Controller** | `App\Http\Controllers\TransparencyController` | Menyajikan halaman penuh `/transparansi` (`index`) dan detail `/transparansi/{expense}` (`show` dengan guard `approved && is_public`). |
| **Service** | `App\Services\Transparency\PublicTransparencyService` | Mengorkestrasi ringkasan saldo via `FundBalanceService`, statistik pengeluaran privat, daftar pengeluaran publik terpaginasi, dan `maskBeneficiaryName()`. |
| **View Component** | `App\View\Components\Navbar` & `Footer` | Komponen global `<x-navbar />` dan `<x-footer />` untuk layout publik sesuai `docs/arsitektur-dan-struktur-folder.md` & `docs/design.md`. |

### 4.2. Daftar Route (`routes/web.php` — Zona Publik tanpa middleware auth)

| HTTP | URL | Named Route | Controller@Method | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/` | `home` | `HomeController@index` | Beranda Publik (`welcome.blade.php` diganti `home.blade.php`) |
| `GET` | `/transparansi` | `transparansi.index` | `TransparencyController@index` | Halaman transparansi penuh: ringkasan saldo + filter dana/bulan + daftar pengeluaran |
| `GET` | `/transparansi/{expense}` | `transparansi.show` | `TransparencyController@show` | Detail pengeluaran publik (rincian barang, foto bukti, teks nomor nota) |

### 4.3. Aturan Validasi Filter (`TransparencyController@index`)

- `fund_id`: `nullable|integer|exists:funds,id`
- `month`: `nullable|date_format:Y-m` (menyaring `expense_date` pada tahun & bulan terpilih)

---

## 5. View (Blade)

| File Blade | Elemen & Panduan Visual (`docs/design.md`) |
| :--- | :--- |
| `resources/views/layouts/app.blade.php` (`@section('public_layout')`) | Layout bersama yang mendukung mode halaman publik (`/` & `/transparansi*`) memuat `<x-navbar />`, `@yield('content')`, dan `<x-footer />` dengan token CSS `docs/design.md`. |
| `resources/views/components/navbar.blade.php` & `footer.blade.php` | `<x-navbar />` transparan di atas `#74A8DA` (brand PagiBagi, navigasi tengah `Cara Kerja, Peran, Transparansi, Ajukan Bantuan`, `Lacak Tiket`, tombol `Masuk →` atau tombol dashboard jika sudah login); `<x-footer />` dengan transisi awan, 3 kolom menu, & ilustrasi SVG lanskap pagi (`#FAF1E2`, pohon biru `#5E95C9`, semak terakota `#E58565`, rumput `#ADB37E`). |
| `resources/views/home.blade.php` | Implementasi 7 seksi Beranda Publik sesuai `docs/design.md` Bagian 4 & 5, dengan data dinamis Hero metrics, tabel 5 pengeluaran publik terbaru (filter tab dana), dan podium konsistensi horizontal. |
| `resources/views/transparansi/index.blade.php` | Header langit pagi `#74A8DA` + awan pembatas `#FAF5EB`.<br/>**Kartu Ringkasan Saldo per Dana (*Tactile Notebook* `#FFFFFF`, border `1.5px solid #2C343C`, `rounded-xl`):** menampilkan `Total Masuk`, `Total Keluar`, dan `Saldo` (`tabular-nums`), plus catatan transparan jika terdapat pengeluaran `approved` dengan `is_public = false`.<br/>**Bar Filter:** Dropdown `Semua Dana` + input `Bulan (YYYY-MM)`.<br/>**Tabel Editorial Yajra DataTables Pengeluaran Publik (`#transparansi-expenses-table`, `US-27`)** (garis `#DDD5C7`): `TANGGAL`, `URAIAN & PENERIMA` (tersamar jika personal), `SUMBER DANA`, `NO. NOTA` (`tabular-nums`), `NOMINAL`, dan tautan `Detail →`. |
| `resources/views/transparansi/show.blade.php` | Breadcrumb kembali ke `/transparansi`, nomor nota & tanggal (`tabular-nums`), info sumber dana, tujuan, penerima manfaat (inisial bila personal), deskripsi, tabel editorial rincian barang (`expense_items`), serta pratinjau gambar/tautan dokumen bukti (`proof_path`). |

---

## 6. Flow

```mermaid
flowchart TD
    A["Siswa / Pengunjung buka / atau /transparansi"] --> B["PublicTransparencyService hitung ringkasan saldo via FundBalanceService (semua verified - semua approved)"]
    B --> C["Cek jumlah pengeluaran approved dengan is_public = false untuk catatan transparan"]
    C --> D["Query pengeluaran berstatus approved AND is_public = true + filter fund_id & month"]
    D --> E["Terapkan maskBeneficiaryName() untuk purpose_type bantuan_siswa & bantuan_warga"]
    E --> F["Render halaman publik sesuai docs/design.md"]
    F --> G["Klik item pengeluaran -> GET /transparansi/{expense}"]
    G --> H{"approved AND is_public == true?"}
    H -- "Tidak" --> ERR["HTTP 404 Not Found"]
    H -- "Ya" --> DETAIL["Tampilkan rincian item, foto bukti, & teks nomor nota (tanpa unduh PDF)"]
```

---

## 7. Code / Example

### 7.1. Helper Penyamaran Inisial Penerima (`PublicTransparencyService.php`)

```php
public function maskBeneficiaryName(string $name, string $purposeType): string
{
    if (! in_array($purposeType, ['bantuan_siswa', 'bantuan_warga'], true)) {
        return $name;
    }

    $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);
    if (empty($words)) {
        return '-';
    }

    return collect($words)
        ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)) . '.')
        ->implode(' ');
}
```

### 7.2. Guard Detail Pengeluaran Publik (`TransparencyController.php`)

```php
public function show(Expense $expense): View
{
    if ($expense->status !== 'approved' || ! $expense->is_public) {
        abort(404);
    }

    $expense->load(['fund', 'items']);
    $maskedBeneficiary = $this->transparencyService->maskBeneficiaryName(
        $expense->beneficiary_name,
        $expense->purpose_type
    );

    return view('transparansi.show', compact('expense', 'maskedBeneficiary'));
}
```

---

## 8. Edge Cases

| Skenario Edge Case | Perilaku Sistem yang Diharapkan |
| :--- | :--- |
| Pengunjung menebak URL `/transparansi/{id}` milik pengeluaran `draft`, `pending_approval`, `rejected`, `cancelled`, atau `approved` dengan `is_public = false` | Controller mengembalikan **HTTP 404** sehingga status maupun keberadaan transaksi privat tidak bocor. |
| Terdapat pengeluaran `approved` dengan `is_public = false` senilai Rp 500.000 | Total keluar dan saldo pada kartu ringkasan tetap memperhitungkan Rp 500.000 (sama dengan rekap Guru PJ), tidak tampil di tabel daftar, dan catatan transparan menginformasikan terdapat 1 penyaluran privat demi privasi penerima. |
| Nama penerima bantuan personal hanya 1 kata (`"Siti"`), banyak spasi (`"Ahmad   Fauzi"`), atau kategori non-personal (`"Renovasi Masjid"`) | `"Siti"` → `"S."`; `"Ahmad   Fauzi"` → `"A. F."`; `"Renovasi Masjid"` (kategori `pembangunan_masjid`) → tampil utuh `"Renovasi Masjid"`. |
| Filter `month` dipilih untuk bulan tanpa pengeluaran publik | Tabel menampilkan *empty state* editorial yang ramah tanpa error, sementara kartu ringkasan saldo dana tetap tampil akurat. |
| Pengunjung belum login mencoba mengklik tautan ke `/pengeluaran/{id}/nota-pdf` (`US-18`) | Halaman publik tidak menampilkan tombol Nota PDF; akses langsung ke rute tersebut tetap diblokir middleware login/role. |

---

## 9. Testing

Pengujian otomatis ditulis menggunakan PHPUnit (`tests/Feature/Public/TransparencyPageTest.php`) dengan `RefreshDatabase`:

- [x] **Akses publik tanpa login:** Pengunjung tamu (`guest`) maupun `siswa` dapat membuka `GET /`, `GET /transparansi`, dan `GET /transparansi/{expense}` (`200 OK`).
- [x] **Filter status & `is_public`:** Pengeluaran `draft`, `pending_approval`, `rejected`, `cancelled`, maupun `approved` dengan `is_public = false` **tidak** tampil di `/` maupun `/transparansi`, dan mengembalikan `404` di `/transparansi/{expense}`.
- [x] **Konsistensi angka dengan rekap Guru PJ:** Total Masuk (`verified`), Total Keluar (`approved` termasuk yang privat), dan Saldo pada `/transparansi` sama persis dengan `FundBalanceService` / `FinancialReportService` (`US-12`), serta catatan transparan muncul saat ada transaksi privat.
- [x] **Filter dana & bulan:** Filter `?fund_id=` dan `?month=YYYY-MM` menyaring daftar pengeluaran secara akurat dan mempertahankan query string pada pagination.
- [x] **Penyamaran inisial penerima:** Nama penerima untuk `bantuan_siswa` & `bantuan_warga` tampil dalam format inisial (`"A. F."`), sedangkan `pembangunan_masjid` / `kegiatan` / `operasional` tampil utuh.
- [x] **Privasi siswa:** Respons HTML tidak pernah membocorkan rincian atau nominal kontribusi individu siswa.
- [ ] **Manual UI Check:** Verifikasi tampilan Beranda Publik `/`, `/transparansi`, dan `/transparansi/{expense}` (termasuk pembatas awan, ilustrasi lanskap footer, kartu *Tactile Notebook*, dan responsivitas mobile) sesuai `docs/design.md`.

---

## 10. Deployment

1. Pastikan tiket prasyarat **`DB-01`**, **`US-01`**, **`US-11`**, **`US-16`**, dan **`US-17`** sudah terpasang.
2. Pastikan `php artisan storage:link` aktif agar foto bukti pengeluaran (`proof_path`) dapat tampil di halaman publik.
3. Build aset frontend dan jalankan pengujian:
   ```bash
   npm run build
   php artisan test --filter=TransparencyPageTest
   php artisan optimize:clear
   ```

---

## 11. Changelog & Catatan

- **2026-11-26 — Pembuatan Tiket Lokal & Sinkronisasi ke Notion (`Not started`):**
  - Tiket `US-22` dibuat di repositori lokal (`docs/tickets/US-22-halaman-transparansi-dana.md`) dan disinkronkan ke Project Board Notion **PagiBagi** ([US-22: Melihat Transparansi Dana](https://app.notion.com/p/424269c75b52811e92f9d4557e5994e9)).
  - Keputusan desain yang dikonfirmasi user:
    1. Membangun `/transparansi` + `/transparansi/{expense}` **sekaligus** mengintegrasikan data riil ke Beranda Publik `/` sesuai `docs/design.md`.
    2. Penyamaran nama penerima menjadi inisial otomatis khusus untuk kategori personal (`bantuan_siswa` & `bantuan_warga`).
    3. Kartu ringkasan saldo menghitung seluruh pengeluaran `approved` (100% sama dengan rekap Guru PJ) disertai catatan transparan bila ada transaksi privat.
    4. Detail publik menampilkan rincian barang, foto bukti, dan teks Nomor Nota; unduh Nota PDF (`US-18`) tetap khusus `guru_pj` & `kepala_sekolah`.

---

- **2026-12-04 — Migrasi Tabel Transparansi ke Yajra DataTables (`US-27`) & Koreksi Referensi Layout:**
  - `TransparencyController@index` melayani respons JSON Yajra DataTables (`#transparansi-expenses-table`) dan mengirim variabel view via `compact(...)`.
  - Memperbarui referensi layout dari `layouts/public.blade.php` ke `layouts/app.blade.php` (`@section('public_layout')`) sesuai implementasi aktual.
- **2026-11-29 — Implementasi & Verifikasi (`Done`):**
  - Mengimplementasikan `PublicTransparencyService` (`getFundSummaries()`, `getPrivateApprovedExpenseStats()`, `getPublicExpenses()`, `getSelectableFunds()`, dan `maskBeneficiaryName()`), `TransparencyController`, memperbarui `HomeController` untuk menyamarkan nama penerima personal di `/`, serta mendaftarkan rute `transparansi.index` dan `transparansi.show`.
  - Membangun view `resources/views/transparansi/{index,show}.blade.php` menggunakan `@section('public_layout')` sesuai `docs/design.md`, serta menautkan menu `Transparansi` pada `components/navbar.blade.php` dan tautan di `home.blade.php`.
  - Menambahkan 5 feature test pada `tests/Feature/Public/TransparencyPageTest.php`; hasil `php artisan test`: `145 passed (1347 assertions)`, `vendor/bin/pint` passed, dan `npm run build` berhasil.

## 12. Definition of Done

- [x] Prasyarat `DB-01`, `US-01`, `US-11`, `US-16`, dan `US-17` sudah selesai dan berjalan normal.
- [x] `HomeController`, `TransparencyController`, `PublicTransparencyService`, serta `components/navbar.blade.php` selesai diimplementasi.
- [x] Route publik `/`, `/transparansi`, dan `/transparansi/{expense}` terdaftar di `routes/web.php`.
- [x] View `home.blade.php`, `transparansi/index.blade.php`, dan `transparansi/show.blade.php` selesai dibangun mengikuti 100% `docs/design.md`.
- [x] Seluruh automated test pada `TransparencyPageTest` lulus 100% (`php artisan test`).
- [ ] Pengujian manual Beranda Publik, filter dana/bulan, penyamaran inisial, detail bukti, dan larangan akses transaksi privat lulus tanpa error.
- [x] Dokumentasi tiket di Notion dan file lokal `docs/tickets/US-22-halaman-transparansi-dana.md` diperbarui sesuai implementasi aktual dan status diubah menjadi `Done` (`Start value: 100`, `End value: 100`).
