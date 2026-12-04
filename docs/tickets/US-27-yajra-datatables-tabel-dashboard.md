# US-27: Migrasi Tabel Rekapan Dashboard ke Yajra DataTables

- **Kode User Story:** `US-27` (Penyempurnaan Arsitektur & UI Tabel Dashboard — Arahan Pembimbing)
- **Status:** `Done`
- **Priority:** `High`
- **Progress:** `Start value: 100` / `End value: 100`
- **Notion Ticket:** [Revisi Pasca Presentasi & Bedah Code (US-27 & US-28)](https://app.notion.com/p/42c269c75b5281baa563ca4697cb1c66) *(card gabungan revisi)*
- **Acuan Desain:** `docs/design.md` (*Warm Editorial & Pastoral School*)
- **Acuan Arsitektur:** `docs/arsitektur-dan-struktur-folder.md` (Bagian 4.2 — *Server-Side DataTables*) & `docs/erd_PagiBagi.md`

---

## 1. Objective

Mengubah seluruh **tabel rekapan informasi di seluruh dashboard** (Guru PJ, Kepala Sekolah, Sekretaris — khusus tabel riwayat setoran, Siswa, Rekap Keuangan `/laporan`, Gamifikasi, dan Transparansi Publik) agar menggunakan **Yajra DataTables (`yajra/laravel-datatables-oracle` v13.3)** dengan mode **Server-Side Processing (AJAX)** mengikuti pola standar pada `docs/arsitektur-dan-struktur-folder.md` Bagian 4.2, serta menjaga 100% tampilan *Warm Editorial & Pastoral School* (`docs/design.md`).

**Pengecualian Eksplisit (Tidak Diubah):**
- Halaman pengisian laporan setoran rombel oleh Sekretaris (`resources/views/sekretaris/setoran/show.blade.php`, `partials/contribution-table.blade.php`, `partials/smart-cash-counter.blade.php`, `partials/submit-panel.blade.php`) **tidak diubah** dan tetap memakai matriks input autosave eksisting.

---

## 2. Acceptance Criteria

- [x] Paket `yajra/laravel-datatables-oracle` (`13.3`) terpasang di Composer dan `jquery` + `datatables.net` ter-bundle lokal via Vite (berjalan penuh secara offline tanpa bergantung CDN).
- [x] Seluruh 13 controller tabel rekapan dashboard menangani request ganda pada method index yang sama (`$request->ajax()` → JSON Yajra DataTables; non-AJAX → Blade view).
- [x] Seluruh 19 tabel rekapan informasi di dashboard Guru PJ, Kepala Sekolah, Laporan Keuangan (`/laporan`), Sekretaris (riwayat `index`), Siswa (Profil & Bantuan), Gamifikasi, dan Transparansi menggunakan Yajra DataTables dengan pencarian, pengurutan, jumlah baris per halaman, dan paginasi berbahasa Indonesia.
- [x] Seluruh filter eksisting (tab status, rombel, rayon, dana, rentang tanggal, bulan), aksi massal akun (`#bulk-toolbar`), serta panel edit Rombel & Rayon tetap bekerja sempurna.
- [x] Tampilan DataTables mematuhi `docs/design.md` (`.pb-dt-wrapper` dengan palet `#FAF5EB`, `#EFE8D8`, `#DDD5C7`, `#232F3A`, `#E87B5A`, `tabular-nums`, tombol pill rounded-full).
- [x] Seluruh pengujian PHPUnit dashboard & DataTables (`98 passed, 1044 assertions`), `vendor/bin/pint`, dan `npm run build` lulus.

---

## 3. Table

Tidak ada migrasi atau perubahan skema database MySQL. Seluruh DataTables membaca tabel-tabel ERD yang sudah ada (`collection_submissions`, `submission_fund_totals`, `contributions`, `users`, `rombels`, `rayons`, `donation_requests`, `expenses`, `funds`).

---

## 4. Controller & Route

Tidak ada perubahan URL route; seluruh controller menerapkan pola dual-response (`if ($request->ajax())`) pada rute index eksisting:

| Controller & Method | Route | Mode Yajra | Tabel |
| :--- | :--- | :--- | :--- |
| `VerificationController@index` | `guru-pj.verifikasi.index` | `DataTables::eloquent` & `DataTables::collection` | `#verifikasi-table` (`table=submissions`) & `#verifikasi-monitor-table` (`table=monitor`) |
| `StudentAccountController@index` | `guru-pj.akun.index` | `DataTables::eloquent` | `#akun-table` |
| `RombelController@index` | `guru-pj.rombel.index` | `DataTables::eloquent` | `#rombel-table` |
| `RayonController@index` | `guru-pj.rayon.index` | `DataTables::eloquent` | `#rayon-table` |
| `DonationRequestReviewController@index` | `guru-pj.pengajuan-bantuan.index` | `DataTables::eloquent` | `#guru-bantuan-table` |
| `ExpenseController@index` | `guru-pj.pengeluaran.index` | `DataTables::eloquent` | `#guru-pengeluaran-table` |
| `ApprovalController@index` | `kepala-sekolah.persetujuan.index` | `DataTables::eloquent` | `#kepsek-persetujuan-bantuan-table` & `#kepsek-persetujuan-pengeluaran-table` |
| `ReportController@index` | `laporan.index` | `DataTables::collection` | `#laporan-setoran-table`, `#laporan-siswa-table`, `#laporan-pengeluaran-table`, `#laporan-saldo-table` |
| `CollectionSubmissionController@index` | `sekretaris.setoran.index` | `DataTables::eloquent` | `#sekretaris-setoran-history-table` *(halaman `show` tidak diubah)* |
| `ProfileController@index` | `siswa.profil.index` | `DataTables::eloquent` | `#siswa-profil-history-table` |
| `DonationRequestController@studentIndex` | `siswa.bantuan.index` | `DataTables::eloquent` | `#siswa-bantuan-table` |
| `GamificationController@index` | `gamifikasi.index` | `DataTables::collection` | `#folder-leaderboard-rombel-table` & `#folder-leaderboard-rayon-table` |
| `TransparencyController@index` | `transparansi.index` | `DataTables::eloquent` | `#transparansi-expenses-table` |

Query builder DRY ditambahkan pada service terkait (`VerificationService::getFilteredSubmissionsQuery`, `DonationRequestReviewService::getFilteredRequestsQuery`, `ExpenseService::getFilteredExpensesQuery`, `DonationRequestApprovalService::getFilteredRequestsQuery`, `ExpenseApprovalService::getFilteredExpensesQuery`, `StudentContributionSummaryService::getContributionHistoryQuery`, `PublicTransparencyService::getPublicExpensesQuery`).

---

## 5. View (Blade) & Aset Frontend

- `resources/js/datatables-init.js`: helper global `window.initPagiBagiDataTable(selector, options)` dan `window.onPagiBagiDataTableReady(callback)` berbasis `jquery` + `datatables.net` berbahasa Indonesia.
- `resources/js/app.js`: mengimpor `./datatables-init`.
- `resources/views/layouts/app.blade.php`: mendaftarkan helper antrean `window.pbOnDtReady` agar inline script Blade aman dijalankan sebelum modul Vite selesai dimuat.
- `resources/css/app.css`: tema editorial `.pb-dt-wrapper` yang menyelaraskan length menu, kotak pencarian, indikator sort, info, processing pill, dan tombol paginasi dengan `docs/design.md`.
- 15 halaman Blade view (beserta 4 partial tabel di `resources/views/laporan/partials/`) diperbarui untuk merender `<tbody>` melalui AJAX Yajra DataTables.
- `resources/views/guru-pj/rombel/index.blade.php` & `resources/views/guru-pj/rayon/index.blade.php`: inline edit `<tr>` dipindahkan ke panel edit `pb-notebook-card` agar struktur kolom `<tbody>` DataTables tetap valid.

---

## 6. Flow

```mermaid
flowchart TD
    A["Pengguna membuka halaman dashboard"] --> B["Controller@index (non-AJAX) merender Blade + summary cards + filter"]
    B --> C["window.pbOnDtReady memanggil initPagiBagiDataTable()"]
    C --> D["DataTables mengirim AJAX GET ke URL yang sama + parameter filter"]
    D --> E["Controller@index mendeteksi $request->ajax() == true"]
    E --> F["Yajra DataTables memproses pencarian, pengurutan, & paginasi server-side"]
    F --> G["Browser merender baris editorial, badge status, aksi, & paginasi PagiBagi"]
```

---

## 7. Code / Example

```php
// Pola dual-response Controller (contoh: ExpenseController@index)
if ($request->ajax()) {
    $query = $this->expenseService->getFilteredExpensesQuery($ajaxFilters);

    return DataTables::eloquent($query)
        ->setRowId(fn (Expense $item): string => 'guru-pengeluaran-row-'.$item->id)
        ->editColumn('total_amount', fn (Expense $item): string => '<span class="tabular-nums whitespace-nowrap font-extrabold text-[#1E252B]">Rp '.number_format((int) $item->total_amount, 0, ',', '.').'</span>')
        ->rawColumns(['expense_date', 'title', 'fund_purpose', 'total_amount', 'status', 'receipt_number', 'action'])
        ->toJson();
}
```

```js
// Inisialisasi di Blade (@push('scripts'))
window.pbOnDtReady(function () {
    const dt = window.initPagiBagiDataTable('#guru-pengeluaran-table', {
        ajax: {
            url: @json(route('guru-pj.pengeluaran.index')),
            data: function (d) {
                d.status = document.getElementById('guru-pengeluaran-input-status')?.value || 'all';
            },
        },
        order: [[0, 'desc']],
        columns: [ /* ... */ ],
    });
});
```

---

## 8. Edge Cases

| Skenario | Penanganan |
| :--- | :--- |
| DataTables mengirim parameter `search[value]` berupa array | Controller tidak memvalidasi `search` sebagai string saat AJAX; filter pencarian kustom form diteruskan lewat `q` di `ajax.data`. |
| Aksi massal checkbox pada Kelola Akun setelah pindah halaman / cari AJAX | Memakai event delegation pada `document` dan reset/sinkronisasi di `drawCallback`. |
| Inline edit `<tr>` pada Rombel & Rayon merusak jumlah kolom DataTables | Diganti panel edit `pb-notebook-card` di atas tabel yang diisi lewat `data-*` tombol Edit. |
| Potensi XSS pada kolom HTML (`rawColumns`) | Seluruh nilai string dari database di-escape dengan `e(...)`. |
| Total Fisik di riwayat setoran sekretaris | Diperbaiki untuk membaca `collection_submissions.physical_amount` (bukan lagi dari `fundTotals`). |
| Pengisian laporan setoran rombel oleh Sekretaris | Dibiarkan 100% utuh (tidak menggunakan DataTables) sesuai instruksi pembimbing & user. |

---

## 9. Testing

- Ditambahkan `tests/Feature/DataTables/DashboardDataTablesTest.php` yang memverifikasi seluruh 19 tabel Yajra DataTables (struktur JSON `draw`, `recordsTotal`, `recordsFiltered`, `data`) serta memastikan halaman `sekretaris.setoran.show` tidak memuat DataTables.
- 9 Feature Test eksisting diperbarui agar memverifikasi respons halaman HTML dan endpoint AJAX Yajra DataTables:
  - `tests/Feature/GuruPj/VerificationListTest.php`
  - `tests/Feature/GuruPj/StudentAccountManagementTest.php`
  - `tests/Feature/GuruPj/MasterDataManagementTest.php`
  - `tests/Feature/GuruPj/DonationRequestReviewTest.php`
  - `tests/Feature/KepalaSekolah/DonationRequestApprovalTest.php`
  - `tests/Feature/KepalaSekolah/ExpenseApprovalTest.php`
  - `tests/Feature/Reports/FinancialReportAndExportTest.php`
  - `tests/Feature/Siswa/StudentProfileTest.php`
  - `tests/Feature/Public/TransparencyPageTest.php`
- **Hasil Pengujian:**
  - `php artisan test tests/Feature/DataTables tests/Feature/GuruPj tests/Feature/KepalaSekolah tests/Feature/Reports tests/Feature/Sekretaris tests/Feature/Siswa tests/Feature/Public tests/Feature/Gamification`: **98 passed (1044 assertions)**.
  - `npm run build`: **berhasil** (`app-C-bRf2n0.css`, `app-zuttqI6k.js`).
  - `.\vendor\bin\pint`: **lulus bersih** pada seluruh file PHP yang diubah.

---

## 10. Deployment

```bash
composer install
npm install && npm run build
php artisan optimize:clear
php artisan test
```

---

## 11. Changelog & Catatan

- **2026-12-04 — Standardisasi `compact(...)` & Sinkronisasi Dokumentasi:**
  - Seluruh 30 pemanggilan `return view(..., [...])` pada 14 controller aplikasi (termasuk 13 controller DataTables ini) telah diseragamkan menggunakan `compact(...)` sesuai permintaan user.
- **2026-12-04 — Implementasi & Verifikasi Selesai (`Done`):**
  - Memasang `yajra/laravel-datatables-oracle` v13.3 serta `jquery` & `datatables.net` via NPM/Vite.
  - Membuat modul reusable `resources/js/datatables-init.js` dan tema `.pb-dt-wrapper` di `resources/css/app.css`.
  - Memigrasikan seluruh 19 tabel rekapan informasi di 15 halaman dashboard ke Yajra DataTables server-side, sambil menjaga halaman pengisian setoran rombel sekretaris (`sekretaris.setoran.show`) tetap tidak diubah.
  - Seluruh 98 test terkait lulus (`1044 assertions`).

---

## 12. Definition of Done

- [x] Paket `yajra/laravel-datatables-oracle` v13.3 + `jquery` + `datatables.net` terpasang dan ter-bundle via Vite.
- [x] Seluruh 19 tabel rekapan informasi dashboard bermigrasi ke Yajra DataTables server-side (kecuali pengisian setoran rombel sekretaris).
- [x] Styling DataTables sesuai `docs/design.md`.
- [x] `npm run build`, `vendor/bin/pint`, dan seluruh feature test terkait lulus.
- [x] Dokumentasi tiket `US-27` diperbarui ke `Done`.
