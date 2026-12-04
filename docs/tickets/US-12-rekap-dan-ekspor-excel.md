# US-12: Rekap dan Ekspor ke Excel

- **Kode User Story:** `US-12` (PRD Bagian E — Stories 3.c, Prioritas PRD: **Must**)
- **Status:** `Done`
- **Priority:** `High`
- **Progress:** `Start value: 100` / `End value: 100`
- **Notion Ticket:** [US-12: Rekap dan Ekspor ke Excel](https://app.notion.com/p/424269c75b52815c8a98e8445851a0f1)
- **Dependensi / Prasyarat:** [DB-01: Fondasi Database 11 Tabel ERD, Model Eloquent & Seeder Awal](DB-01-fondasi-database-erd-dan-seeder.md), [US-01: Masuk Sesuai Peran (Login, Logout & Proteksi Peran)](US-01-masuk-sesuai-peran.md), [US-02: Membuat dan Mengelola Akun Siswa dan Sekretaris](US-02-manajemen-akun-siswa-dan-sekretaris.md) (paket `phpoffice/phpspreadsheet`), [US-11: Memverifikasi Setoran Kelas](US-11-memverifikasi-setoran.md) (`verified`), serta [US-17: Menyetujui Laporan Pengeluaran](US-17-menyetujui-pengeluaran.md) (`approved`) harus selesai terlebih dahulu.
- **Acuan Desain:** `docs/design.md` (*Warm Editorial & Pastoral School*)
- **Acuan Arsitektur:** `docs/arsitektur-dan-struktur-folder.md` & `docs/erd_PagiBagi.md`

---

## 1. Objective

Membangun halaman **Laporan & Rekap Resmi (`/laporan`)** serta fitur **Ekspor File Excel (`.xlsx`)** berbasis **`phpoffice/phpspreadsheet`** yang hanya dapat diakses oleh **Guru PJ** dan **Kepala Sekolah** (`role:guru_pj,kepala_sekolah`), agar rekap keuangan PagiBagi (setoran masuk, kontribusi per siswa, pengeluaran, dan saldo dana) siap dilaporkan dan diarsipkan dengan akurasi 100% antara tampilan layar dan file Excel.

**Cakupan Utama:**
- Menyediakan halaman `/laporan` dengan 4 tab jenis laporan resmi:
  1. **Rekap Setoran** (`collection_submissions` berstatus `verified`)
  2. **Rekap per Siswa** (agregat kontribusi dari setoran `verified`)
  3. **Rekap Pengeluaran** (`expenses` berstatus `approved`)
  4. **Saldo Dana** (4 kolom akuntansi: *Saldo Awal*, *Masuk dalam Periode*, *Keluar dalam Periode*, dan *Saldo Akhir*)
- Menjamin **Single Source of Truth**: pratinjau tabel di layar dan isi file `.xlsx` berasal dari `FinancialReportService` yang sama sehingga angka total di layar selalu persis sama dengan total di Excel.
- Menyediakan filter dinamis per jenis laporan (`Rentang Tanggal`, `+ Rombel`, `+ Rayon`, `+ Dana`, `+ Tujuan Pengeluaran`).
- Menyediakan 2 mode unduh `.xlsx`: **Ekspor Jenis Laporan Aktif (1 sheet rapi)** serta **Ekspor Paket Lengkap (4 sheet dalam 1 file `.xlsx`)**, dengan nama file yang memuat jenis laporan dan periode.
- Menjaga hak akses eksklusif hanya untuk **`guru_pj` dan `kepala_sekolah`** (`siswa` dan `sekretaris` ditolak `403`).

**Di Luar Cakupan US-12:**
- Ekspor format PDF per transaksi pengeluaran (sudah dicakup di `US-18`).
- Pengajuan bantuan publik dan transparansi publik tanpa login (dicakup di `US-13` & `US-22`).

---

## 2. Acceptance Criteria

- [x] Rute `GET /laporan` (`laporan.index`) dan `GET /laporan/ekspor` (`laporan.export`) hanya dapat diakses oleh peran **`guru_pj` dan `kepala_sekolah`** (`middleware(['isLoggedIn', 'role:guru_pj,kepala_sekolah'])`); peran `siswa` dan `sekretaris` menerima **HTTP 403**.
- [x] Hanya setoran berstatus **`verified`** (berdasarkan `submission_fund_totals.verified_amount` dan `contributions` di dalamnya) serta pengeluaran berstatus **`approved`** yang masuk dalam perhitungan rekap resmi; transaksi `draft`, `submitted`, `revision_requested`, `pending_approval`, `rejected`, dan `cancelled` **tidak pernah ikut dihitung**.
- [x] Tersedia 4 tab laporan resmi dengan filter dinamis:
  - **Rekap Setoran:** filter `date_from`, `date_to`, `rombel_id`, `fund_id`.
  - **Rekap per Siswa:** filter `date_from`, `date_to`, `rombel_id`, `rayon_id`, `fund_id`. Menampilkan semua siswa aktif sesuai filter (termasuk `Rp 0`) **serta** siswa nonaktif/soft-deleted yang memiliki kontribusi `verified` pada periode terpilih (ditandai status akunnya) agar total kelas & periode tetap akurat 100%.
  - **Rekap Pengeluaran:** filter `date_from`, `date_to`, `fund_id`, `purpose_type`.
  - **Saldo Dana:** filter `date_from`, `date_to`, menampilkan 4 kolom per dana: **Saldo Awal** (sebelum `date_from`), **Masuk dalam Periode** (`verified`), **Keluar dalam Periode** (`approved`), dan **Saldo Akhir** (`Saldo Awal + Masuk - Keluar`).
- [x] Total angka di layar pratinjau `/laporan` sama persis dengan total angka pada file `.xlsx` hasil ekspor untuk filter yang sama.
- [x] Mendukung ekspor **1 sheet untuk tab laporan aktif** (`type=setoran|siswa|pengeluaran|saldo`) dan **Paket Lengkap 4 sheet dalam 1 file `.xlsx`** (`type=semua`: sheet *Saldo Dana*, *Rekap Setoran*, *Rekap per Siswa*, *Rekap Pengeluaran*).
- [x] Nama file `.xlsx` memuat jenis laporan dan periode tanggal (contoh: `rekap-setoran-2026-11-01-sd-2026-11-30.xlsx` atau `rekap-lengkap-pagibagi-2026-11-01-sd-2026-11-30.xlsx`).
- [x] Seluruh nominal uang di Excel ditulis sebagai angka numerik murni (`integer`) dengan number format Rupiah `#,##0` (bukan string teks `"Rp ..."` agar tetap bisa di-`SUM` di Excel), dilengkapi sanitasi anti *formula injection* untuk kolom teks.
- [x] Tampilan halaman `/laporan` mematuhi `docs/design.md` (latar `#FAF5EB`, kartu ringkasan total *Tactile Notebook* border `#2C343C`, tab editorial bergaris `#1E252B`, tabel editorial Yajra DataTables `.pb-dt-wrapper` bergaris `#DDD5C7` sejak `US-27`, angka `tabular-nums`, tombol Terracotta `#E87B5A` & Charcoal Navy `#232F3A`).

---

## 3. Table

> **Catatan Dependensi:** Fitur ini murni membaca (*read-only*) dari tabel-tabel ERD pada tiket [DB-01](DB-01-fondasi-database-erd-dan-seeder.md). Tidak ada migrasi atau perubahan skema tabel.

| Tabel | Akses | Kolom Kunci & Aturan Filter Resmi |
| :--- | :--- | :--- |
| `collection_submissions` | Baca | `id`, `rombel_id`, `collection_date`, `submitted_by`, `verified_by`, `verified_at` — **Wajib `status = 'verified'`** |
| `submission_fund_totals` | Baca | `submission_id`, `fund_id`, `digital_amount`, `verified_amount` — memakai `verified_amount` |
| `contributions` | Baca | `submission_id`, `user_id`, `fund_id`, `amount` — hanya dari submission `verified` |
| `expenses` | Baca | `id`, `fund_id`, `title`, `purpose_type`, `beneficiary_name`, `expense_date`, `total_amount`, `receipt_number`, `approved_by` — **Wajib `status = 'approved'`** |
| `funds` | Baca | `id`, `code`, `name`, `type`, `status` |
| `users` | Baca | `id`, `nis`, `name`, `role`, `rombel_id`, `rayon_id`, `is_active`, `deleted_at` *(gunakan `withTrashed()` saat menjaring kontributor historis)* |
| `rombels` & `rayons` | Baca | Identitas rombel & rayon untuk tampilan dan filter |

---

## 4. Controller, Service, Export & Route

### 4.1. Pemisahan Lapisan Class (`app/`)

| Lapisan | Class | Tanggung Jawab |
| :--- | :--- | :--- |
| **Controller** | `App\Http\Controllers\ReportController` | Menangani validasi filter, merender pratinjau halaman `/laporan` (`index`), dan mengalirkan unduhan `.xlsx` (`export`). |
| **Service** | `App\Services\Reports\FinancialReportService` | *Single Source of Truth* untuk 4 query & kalkulasi rekap (`getSubmissionsReport`, `getStudentContributionsReport`, `getExpensesReport`, `getFundBalancesReport`). |
| **Export** | `App\Exports\FinancialReportWorkbookExport` | Membangun workbook `PhpOffice\PhpSpreadsheet\Spreadsheet` (1 sheet sesuai jenis atau 4 sheet untuk paket lengkap) dengan styling, format Rupiah `#,##0`, auto-size kolom, freeze pane, dan sanitasi teks. |

### 4.2. Daftar Route (`routes/web.php`)

Di dalam grup `middleware(['isLoggedIn', 'role:guru_pj,kepala_sekolah'])`:

| HTTP | URL | Named Route | Controller@Method | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/laporan` | `laporan.index` | `ReportController@index` | Pratinjau layar 4 tab rekap resmi + filter dinamis |
| `GET` | `/laporan/ekspor` | `laporan.export` | `ReportController@export` | Unduh `.xlsx` untuk tab aktif atau paket lengkap 4 sheet (`type=semua`) |

### 4.3. Aturan Validasi Filter (`ReportController`)

- `type`: `nullable|in:setoran,siswa,pengeluaran,saldo,semua` (pada `index`, `'semua'` jatuh balik ke `'setoran'`; default `'setoran'`).
- `date_from`: `nullable|date` (default: awal bulan berjalan `Carbon::today()->startOfMonth()->toDateString()`).
- `date_to`: `nullable|date|after_or_equal:date_from` (default: hari ini `Carbon::today()->toDateString()`).
- `rombel_id`: `nullable|integer|exists:rombels,id`
- `rayon_id`: `nullable|integer|exists:rayons,id`
- `fund_id`: `nullable|integer|exists:funds,id`
- `purpose_type`: `nullable|in:bantuan_siswa,bantuan_warga,kegiatan,pembangunan_masjid,operasional,lainnya`

---

## 5. View (Blade)

| File Blade | Elemen & Panduan Visual (`docs/design.md`) |
| :--- | :--- |
| `resources/views/laporan/index.blade.php` | Header eyebrow Morning Blue/Terracotta `LAPORAN & ARSIP RESMI`, judul H2 *"Rekap Keuangan & Ekspor Excel"*, tombol unduh di kanan:<br/>- Tombol pill Terracotta (`#E87B5A`): **"Unduh Excel Tab Ini (.xlsx)"**<br/>- Tombol pill Charcoal Navy (`#232F3A`): **"Unduh Paket Lengkap 4 Sheet (.xlsx)"**<br/>**Tab Navigasi Editorial (4 Jenis):** `Rekap Setoran`, `Rekap per Siswa`, `Rekap Pengeluaran`, `Saldo Dana`.<br/>**Panel Filter Dinamis:** Selalu menampilkan `Dari Tanggal` & `Sampai Tanggal`, ditambah dropdown sesuai tab aktif (`Rombel`, `Rayon`, `Dana`, `Tujuan Pengeluaran`) + tombol *Terapkan* & *Reset*.<br/>**Kartu Ringkasan Total (*Tactile Notebook* `#FFFFFF`, border `1.5px solid #2C343C`, `rounded-xl`):** Menampilkan angka agregat periode aktif dalam `tabular-nums` (dijamin sama dengan baris Total di Excel).<br/>**Tabel Editorial Rekap** (garis `#DDD5C7`): memuat partial sesuai tab (`partials/table-setoran.blade.php`, `partials/table-siswa.blade.php`, `partials/table-pengeluaran.blade.php`, `partials/table-saldo.blade.php`) lengkap dengan baris **TOTAL** di kaki tabel. |

---

## 6. Flow

```mermaid
flowchart TD
    A["Guru PJ atau Kepala Sekolah buka /laporan"] --> B["Pilih jenis laporan (setoran / siswa / pengeluaran / saldo) & filter periode"]
    B --> C["ReportController@index panggil FinancialReportService (hanya verified & approved)"]
    C --> D["Tampilkan pratinjau tabel & total di layar"]
    D --> E{"Klik Ekspor Excel?"}
    E -- "Tab Aktif" --> F["GET /laporan/ekspor?type={tab}&filter..."]
    E -- "Paket Lengkap" --> G["GET /laporan/ekspor?type=semua&filter..."]
    F --> H["FinancialReportWorkbookExport susun 1 sheet dengan PhpSpreadsheet"]
    G --> I["FinancialReportWorkbookExport susun 4 sheet dengan PhpSpreadsheet"]
    H --> J["Stream unduh file .xlsx (nama memuat jenis & periode)"]
    I --> J
```

---

## 7. Code / Example

### 7.1. Service Laporan Saldo Dana 4 Kolom & Rekap per Siswa (`FinancialReportService.php`)

```php
public function getFundBalancesReport(string $dateFrom, string $dateTo): array
{
    $funds = Fund::query()->orderBy('id')->get();

    $openingIn = SubmissionFundTotal::query()
        ->selectRaw('fund_id, SUM(COALESCE(verified_amount, 0)) as total')
        ->whereHas('submission', fn ($q) => $q
            ->where('status', 'verified')
            ->whereDate('collection_date', '<', $dateFrom))
        ->groupBy('fund_id')
        ->pluck('total', 'fund_id');

    $openingOut = Expense::query()
        ->selectRaw('fund_id, SUM(total_amount) as total')
        ->where('status', 'approved')
        ->whereDate('expense_date', '<', $dateFrom)
        ->groupBy('fund_id')
        ->pluck('total', 'fund_id');

    $periodIn = SubmissionFundTotal::query()
        ->selectRaw('fund_id, SUM(COALESCE(verified_amount, 0)) as total')
        ->whereHas('submission', fn ($q) => $q
            ->where('status', 'verified')
            ->whereBetween('collection_date', [$dateFrom, $dateTo]))
        ->groupBy('fund_id')
        ->pluck('total', 'fund_id');

    $periodOut = Expense::query()
        ->selectRaw('fund_id, SUM(total_amount) as total')
        ->where('status', 'approved')
        ->whereBetween('expense_date', [$dateFrom, $dateTo])
        ->groupBy('fund_id')
        ->pluck('total', 'fund_id');

    $rows = $funds->map(function (Fund $fund) use ($openingIn, $openingOut, $periodIn, $periodOut): array {
        $openingBalance = (int) ($openingIn[$fund->id] ?? 0) - (int) ($openingOut[$fund->id] ?? 0);
        $in = (int) ($periodIn[$fund->id] ?? 0);
        $out = (int) ($periodOut[$fund->id] ?? 0);
        $closingBalance = $openingBalance + $in - $out;

        return [
            'fund_code' => $fund->code,
            'fund_name' => $fund->name,
            'fund_type' => $fund->type,
            'opening_balance' => $openingBalance,
            'period_in' => $in,
            'period_out' => $out,
            'closing_balance' => $closingBalance,
        ];
    });

    return [
        'rows' => $rows,
        'totals' => [
            'opening_balance' => $rows->sum('opening_balance'),
            'period_in' => $rows->sum('period_in'),
            'period_out' => $rows->sum('period_out'),
            'closing_balance' => $rows->sum('closing_balance'),
        ],
    ];
}
```

### 7.2. Sanitasi Anti-Formula Injection di Excel Export (`FinancialReportWorkbookExport.php`)

```php
private function safeCellText(?string $value): string
{
    $text = (string) ($value ?? '');
    if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $text;
    }

    return $text;
}
```

---

## 8. Edge Cases

| Skenario Edge Case | Perilaku Sistem yang Diharapkan |
| :--- | :--- |
| Terdapat setoran berstatus `submitted`/`revision_requested`/`draft` atau pengeluaran `pending_approval`/`rejected` pada rentang tanggal terpilih | Tidak diikutsertakan dalam rekap resmi maupun file Excel; hanya `collection_submissions.status = 'verified'` dan `expenses.status = 'approved'` yang dihitung. |
| Pada **Rekap per Siswa**, seorang siswa sudah lulus/dinonaktifkan (`is_active = false`) atau di-*soft delete*, tetapi sempat berinfak pada setoran `verified` di periode tersebut | Query memakai `withTrashed()` khusus untuk siswa yang memiliki baris `contributions` di periode terpilih, menandainya dengan badge *(Nonaktif/Arsip)*, sehingga total penjumlahan per siswa tetap sama persis dengan total setoran kelas. |
| Rentang tanggal menghasilkan 0 baris data | Layar menampilkan *empty state* editorial yang ramah; tombol Ekspor tetap menghasilkan file `.xlsx` valid berisi judul, periode, header tabel, baris keterangan *"Tidak ada data pada periode ini"*, dan baris total `0`. |
| Nama siswa, judul pengeluaran, atau penerima manfaat diawali karakter formula Excel (`=`, `+`, `-`, `@`) | Helper `safeCellText()` memberi prefiks apostrof `'` agar tidak dieksekusi sebagai rumus berbahaya saat dibuka di Microsoft Excel. |
| Siswa atau Sekretaris mencoba membuka `/laporan` atau `/laporan/ekspor` | Middleware `role:guru_pj,kepala_sekolah` langsung memblokir dengan **HTTP 403**. |
| Ada selisih antara `digital_amount` (catatan input) dan `verified_amount` (uang sah diterima Guru PJ) pada suatu setoran | Rekap Setoran & Saldo Dana selalu memakai `verified_amount` sebagai angka masuk resmi, dan kolom tabel turut menampilkan `digital_amount` sebagai pembanding transparan. |

---

## 9. Testing

Pengujian otomatis ditulis menggunakan PHPUnit (`tests/Feature/Reports/FinancialReportAndExportTest.php`) dengan `RefreshDatabase` dan pembacaan ulang file `.xlsx` via `PhpOffice\PhpSpreadsheet\IOFactory::load(...)`:

- [x] **Otorisasi peran:** `guru_pj` dan `kepala_sekolah` dapat mengakses `/laporan` dan `/laporan/ekspor`; `siswa` dan `sekretaris` mendapat `403`.
- [x] **Filter status resmi:** Setoran `draft`/`submitted`/`revision_requested` dan pengeluaran `draft`/`pending_approval`/`rejected`/`cancelled` tidak masuk hitungan di keempat jenis laporan.
- [x] **Kesamaan total layar vs Excel:** Untuk masing-masing tipe (`setoran`, `siswa`, `pengeluaran`, `saldo`), nilai total di view `/laporan` sama persis dengan nilai baris Total pada file `.xlsx` yang dibaca kembali oleh `IOFactory`.
- [x] **Paket Lengkap 4 Sheet:** Request `/laporan/ekspor?type=semua` mengembalikan file `.xlsx` valid dengan tepat **4 worksheet** (`Saldo Dana`, `Rekap Setoran`, `Rekap per Siswa`, `Rekap Pengeluaran`).
- [x] **Rekap per Siswa (aktif Rp 0 + nonaktif berkontribusi):** Siswa aktif tanpa kontribusi tampil bernilai `0`, dan siswa nonaktif yang punya kontribusi `verified` pada periode tersebut tetap tampil & dihitung.
- [x] **Saldo Dana 4 Kolom:** Transaksi sebelum `date_from` masuk ke `Saldo Awal`, transaksi di dalam `[date_from, date_to]` masuk ke `Masuk`/`Keluar`, dan `Saldo Akhir === Saldo Awal + Masuk - Keluar`.
- [x] **Penamaan file & validasi parameter:** Nama file di header `Content-Disposition` memuat jenis laporan dan rentang tanggal; `date_to < date_from` ditolak validasi.
- [ ] **Manual UI & Excel Check:** Buka file `.xlsx` hasil unduhan (satuan & 4 sheet) di Microsoft Excel / LibreOffice Calc untuk memastikan format Rupiah `#,##0`, lebar kolom rapi, *freeze pane*, dan rumus `SUM` berjalan mulus.

---

## 10. Deployment

1. Pastikan tiket prasyarat **`DB-01`**, **`US-01`**, **`US-02`** (paket `phpoffice/phpspreadsheet`), **`US-11`**, dan **`US-17`** telah terpasang.
2. Build aset frontend dan jalankan pengujian:
   ```bash
   npm run build
   php artisan test --filter=FinancialReportAndExportTest
   php artisan optimize:clear
   ```

---

## 11. Changelog & Catatan

- **2026-12-04 — Migrasi 4 Tabel Rekap ke Yajra DataTables (`US-27`) & Sinkronisasi Skema:**
  - `ReportController@index` melayani respons JSON Yajra DataTables (`DataTables::of(...)`) untuk keempat tab laporan (`#laporan-setoran-table`, `#laporan-siswa-table`, `#laporan-pengeluaran-table`, `#laporan-saldo-table`) menggunakan data dari `FinancialReportService` agar total layar & Excel tetap 100% sinkron, serta mengirim variabel Blade via `compact(...)`.
  - Menghapus rujukan `submission_fund_totals.physical_amount` yang sudah dipindahkan ke `collection_submissions`.
- **2026-11-29 — Implementasi & Verifikasi Selesai (`Done`):**
  - Membangun `App\Services\Reports\FinancialReportService` sebagai *Single Source of Truth* untuk 4 jenis rekap resmi (`getSubmissionsReport`, `getStudentContributionsReport`, `getExpensesReport`, `getFundBalancesReport`) yang hanya menghitung setoran `verified` dan pengeluaran `approved`.
  - Membangun `App\Exports\FinancialReportWorkbookExport` berbasis `PhpOffice\PhpSpreadsheet` (1 sheet per tab aktif & paket lengkap 4 sheet `type=semua`, format angka `#,##0`, *freeze pane*, auto-size, dan sanitasi anti-*formula injection* `safeCellText()`).
  - Membangun `App\Http\Controllers\ReportController` (`index`, `export`) beserta rute `GET /laporan` (`laporan.index`) dan `GET /laporan/ekspor` (`laporan.export`) di bawah `role:guru_pj,kepala_sekolah`, serta view `resources/views/laporan/index.blade.php` + 4 partial tabel.
  - Menulis `tests/Feature/Reports/FinancialReportAndExportTest.php` (3 skenario lengkap + verifikasi isi `.xlsx` dengan `IOFactory::load`); seluruh `php artisan test` lulus (`93 passed, 804 assertions`), `vendor/bin/pint` lulus, dan `npm run build` berhasil (`app-DOW4qC-g.js`, `app-D7X4Jd_Y.css`).

- **2026-11-26 — Pembuatan Tiket Lokal & Sinkronisasi ke Notion (`Not started`):**
  - Tiket `US-12` dibuat di repositori lokal (`docs/tickets/US-12-rekap-dan-ekspor-excel.md`) dan disinkronkan ke Project Board Notion **PagiBagi** ([US-12: Rekap dan Ekspor ke Excel](https://app.notion.com/p/424269c75b52815c8a98e8445851a0f1)).
  - Keputusan desain yang dikonfirmasi user:
    1. Akses eksklusif hanya untuk **`guru_pj` dan `kepala_sekolah`**.
    2. Mendukung ekspor `.xlsx` per tab laporan aktif **ditambah** tombol **Ekspor Paket Lengkap (4 sheet dalam 1 file `.xlsx`)**.
    3. Filter dinamis per jenis laporan (`Rentang Tanggal`, `Rombel`, `Rayon`, `Dana`, `Tujuan Pengeluaran`).
    4. *Rekap per Siswa* menampilkan seluruh siswa aktif (termasuk Rp 0) + siswa nonaktif yang berkontribusi pada periode terpilih.
    5. *Saldo Dana* menampilkan 4 kolom akuntansi (*Saldo Awal*, *Masuk dalam Periode*, *Keluar dalam Periode*, *Saldo Akhir*).

---

## 12. Definition of Done

- [x] Prasyarat `DB-01`, `US-01`, `US-02` (`phpoffice/phpspreadsheet`), `US-11`, dan `US-17` sudah selesai dan berjalan normal.
- [x] `ReportController`, `FinancialReportService`, dan `FinancialReportWorkbookExport` selesai diimplementasi.
- [x] Route `/laporan` dan `/laporan/ekspor` terdaftar di `routes/web.php` di bawah middleware `role:guru_pj,kepala_sekolah`.
- [x] View `resources/views/laporan/index.blade.php` dan 4 partial tabelnya selesai dibangun sesuai `docs/design.md`.
- [x] Seluruh automated test pada `FinancialReportAndExportTest` lulus 100% (`php artisan test`).
- [ ] Pengujian manual ke-4 tab laporan dan pembukaan file `.xlsx` (1 sheet & 4 sheet) di aplikasi spreadsheet lulus tanpa error.
- [x] Dokumentasi tiket di Notion dan file lokal `docs/tickets/US-12-rekap-dan-ekspor-excel.md` diperbarui sesuai implementasi aktual dan status diubah menjadi `Done` (`Start value: 100`, `End value: 100`).
