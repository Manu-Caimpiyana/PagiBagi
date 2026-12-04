# US-17: Menyetujui Laporan Pengeluaran

- **Kode User Story:** `US-17` (PRD Bagian E — Stories 5.b, Prioritas PRD: **Must**)
- **Status:** `Done`
- **Priority:** `High`
- **Progress:** `Start value: 100` / `End value: 100`
- **Notion Ticket:** [US-17: Menyetujui Laporan Pengeluaran](https://app.notion.com/p/424269c75b52810a9d75f9e99ceb4c99)
- **Dependensi / Prasyarat:** [DB-01: Fondasi Database 11 Tabel ERD, Model Eloquent & Seeder Awal](DB-01-fondasi-database-erd-dan-seeder.md), [US-01: Masuk Sesuai Peran (Login, Logout & Proteksi Peran)](US-01-masuk-sesuai-peran.md), [US-11: Memverifikasi Setoran Kelas](US-11-memverifikasi-setoran.md), [US-15: Menyetujui Pengajuan Bantuan](US-15-menyetujui-pengajuan-bantuan.md), dan [US-16: Membuat dan Mengelola Laporan Pengeluaran](US-16-membuat-laporan-pengeluaran.md) harus selesai terlebih dahulu (melengkapi tab Pengeluaran di `/kepala-sekolah/persetujuan` dan menjadi syarat [US-18: Nota PDF Otomatis Pengeluaran](US-18-nota-pdf-otomatis.md)).
- **Acuan Desain:** `docs/design.md` (*Warm Editorial & Pastoral School*)
- **Acuan Arsitektur:** `docs/arsitektur-dan-struktur-folder.md` & `docs/erd_PagiBagi.md`

---

## 1. Objective

Membangun fitur peninjauan dan keputusan **Persetujuan Laporan Pengeluaran** oleh **Kepala Sekolah** pada dashboard `/kepala-sekolah/persetujuan` agar tidak ada dana keluar tanpa persetujuan Kepala Sekolah, lengkap dengan penerbitan nomor nota resmi otomatis (`NOTA/PB/{YYYY}/{001}`), pengurangan saldo dana, pembaruan status pengajuan bantuan menjadi `disbursed`, dan notifikasi ke Guru PJ.

**Cakupan Utama:**
- Melengkapi tab **Laporan Pengeluaran** pada halaman pusat `/kepala-sekolah/persetujuan` (filter status: `pending_approval`, `approved`, `rejected`, `all`).
- Menampilkan detail laporan pengeluaran: tujuan (`purpose_type`), judul, tanggal pengeluaran, penerima manfaat, dana sumber beserta **saldo tersedia terkini**, tabel rincian barang (`expense_items`), foto bukti (`proof_path`), visibilitas publik (`is_public`), serta tautan ke pengajuan bantuan (`donation_request`) bila terkait.
- Menyediakan aksi **Setujui Pengeluaran (`approved`)**:
  - Memverifikasi ulang saldo dana sumber secara ketat (`total_amount <= saldo dana tersedia`) di dalam `DB::transaction`.
  - Menerbitkan nomor nota resmi otomatis berurutan dengan format **`NOTA/PB/{YYYY}/{001}`** (reset tiap tahun).
  - Menandai `donation_requests.status = 'disbursed'` secara otomatis apabila pengeluaran tertaut ke pengajuan bantuan berstatus `'approved'`.
- Menyediakan aksi **Tolak Pengeluaran (`rejected`)** dengan alasan penolakan (`rejection_note`) wajib diisi agar Guru PJ dapat merevisi (`US-16`).
- Mengirim notifikasi database ke Guru PJ (`created_by`) setelah keputusan diambil, dan menampilkan tombol **Unduh Nota PDF** (`US-18`) pada detail pengeluaran yang sudah `approved`.

**Di Luar Cakupan US-17:**
- Pembuatan/revisi laporan pengeluaran oleh Guru PJ (`US-16`) dan pembuatan file binary PDF (`US-18`).

---

## 2. Acceptance Criteria

- [x] Hanya `kepala_sekolah` yang dapat mengakses tab pengeluaran dan rute `/kepala-sekolah/persetujuan/pengeluaran/{expense}*` (`middleware(['isLoggedIn', 'role:kepala_sekolah'])`); peran lain menerima **HTTP 403**.
- [x] Tab **Laporan Pengeluaran** di `/kepala-sekolah/persetujuan?tab=pengeluaran` menampilkan daftar laporan dengan filter status (`pending_approval` sebagai prioritas utama, `approved`, `rejected`, `all`), saldo dana sumber, total pengeluaran (`tabular-nums`), dan nomor nota (jika sudah terbit).
- [x] Saat halaman detail (`/kepala-sekolah/persetujuan/pengeluaran/{expense}`) dibuka, seluruh notifikasi belum dibaca milik Kepala Sekolah yang merujuk pada `expense_id` tersebut otomatis ditandai dibaca (`read_at = now()`).
- [x] Halaman detail menampilkan: metadata laporan, dana sumber & **saldo tersedia saat ini**, tabel rincian `expense_items` (`tabular-nums`), foto bukti (`proof_path`), flag `is_public`, serta kode tiket `donation_request` jika tertaut.
- [x] Aksi **Setujui** dan **Tolak** hanya diizinkan ketika `$expense->status === 'pending_approval'`. Laporan yang sudah `approved` bersifat **immutable** dan tidak dapat diubah atau ditolak kembali (`422`).
- [x] Saat **Setujui** dieksekusi dalam `DB::transaction` (`lockForUpdate()` pada `expenses` dan `funds`):
  - **Cek ulang saldo ketat:** apabila `$expense->total_amount > FundBalanceService::getAvailableBalance($expense->fund_id)`, persetujuan **ditolak keras** dengan pesan error jelas.
  - Nomor nota terbit unik dengan format **`NOTA/PB/{YYYY}/{001}`** (minimal 3 digit berurutan per tahun kalender).
  - Status berubah menjadi `'approved'`, `approved_by = auth()->id()`, `approved_at = now()`, `rejection_note = null`.
  - Apabila `$expense->donation_request_id` terisi dan berstatus `'approved'`, status `donation_requests` terkait otomatis diperbarui menjadi `'disbursed'`.
  - Saldo dana terkait otomatis berkurang sebesar `total_amount`.
  - Notifikasi database (`ExpenseDecidedNotification`) terkirim ke pembuat laporan (`created_by` / Guru PJ).
- [x] Saat **Tolak:** kolom `rejection_note` wajib diisi (minimal 5 karakter); status menjadi `'rejected'`, `approved_by = auth()->id()`, `approved_at = null`, dan notifikasi terkirim ke Guru PJ.
- [x] Ketika status sudah `approved`, halaman detail Kepala Sekolah menampilkan nomor nota dan tombol **Unduh Nota PDF** / **Pratinjau** (`pengeluaran.nota-pdf` dari `US-18`).
- [x] Seluruh tampilan mematuhi `docs/design.md` (latar `#FAF5EB`, kartu keputusan *Tactile Notebook* border `#2C343C`, tabel editorial bergaris `#DDD5C7`, badge status Soft Sky Blue / Soft Sage / Soft Coral, angka rupiah & nomor nota `tabular-nums`).

---

## 3. Table

> **Catatan Dependensi:** Seluruh tabel berikut sudah tersedia dari tiket [DB-01](DB-01-fondasi-database-erd-dan-seeder.md). Tiket `US-17` **tidak memerlukan penambahan migrasi atau perubahan skema tabel** apa pun.

| Tabel | Akses | Kolom yang Dibaca / Diubah di US-17 |
| :--- | :--- | :--- |
| `expenses` | Baca & Tulis | Baca seluruh detail; update `status` (`approved`/`rejected`), `approved_by`, `approved_at`, `rejection_note`, `receipt_number` |
| `expense_items` | Baca | Menampilkan rincian barang & subtotal |
| `donation_requests` | Baca & Tulis | Jika `expenses.donation_request_id` terisi & berstatus `approved`, ubah `status` menjadi `'disbursed'` saat pengeluaran disetujui |
| `funds` & `submission_fund_totals` | Baca | Menghitung saldo dana tersedia secara otoritatif (`FundBalanceService`) dengan `lockForUpdate` pada `funds` |
| `users` | Baca | Informasi Guru PJ pembuat (`creator`) & Kepala Sekolah penyetuju (`approver`) |
| `notifications` | Baca & Tulis | Tandai `read_at` milik Kepala Sekolah saat `show`; kirim notifikasi hasil keputusan ke `created_by` |

---

## 4. Controller & Route

### 4.1. Pemisahan Lapisan Class (`app/`)

| Lapisan | Class | Tanggung Jawab |
| :--- | :--- | :--- |
| **Controller** | `App\Http\Controllers\ApprovalController` | Menambahkan handling tab `pengeluaran` pada `index()`, serta `showExpense`, `approveExpense`, dan `rejectExpense`. |
| **Service** | `App\Services\Expenses\ExpenseApprovalService` | Menjalankan `approve()` dan `reject()` dalam `DB::transaction`, cek ulang saldo ketat, pembaruan `donation_requests -> disbursed`, dan notifikasi ke Guru PJ. |
| **Service** | `App\Services\Expenses\ReceiptNumberGeneratorService` | Menghasilkan nomor nota unik berurutan format `NOTA/PB/{YYYY}/{001}` secara aman terhadap konkurensi. |
| **Notification** | `App\Notifications\ExpenseDecidedNotification` | Mengirim notifikasi database (`via: ['database']`) ke Guru PJ pembuat laporan. |

### 4.2. Daftar Route (`routes/web.php`)

Di dalam grup `Route::prefix('kepala-sekolah')->name('kepala-sekolah.')->middleware(['isLoggedIn', 'role:kepala_sekolah'])`:

| HTTP | URL | Named Route | Controller@Method | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/kepala-sekolah/persetujuan/pengeluaran/{expense}` | `kepala-sekolah.persetujuan.pengeluaran.show` | `ApprovalController@showExpense` | Detail laporan pengeluaran, bukti, saldo dana, & form keputusan |
| `POST` | `/kepala-sekolah/persetujuan/pengeluaran/{expense}/setujui` | `kepala-sekolah.persetujuan.pengeluaran.approve` | `ApprovalController@approveExpense` | Setujui pengeluaran, terbitkan nomor nota, & tandai `disbursed` bila terkait bantuan |
| `POST` | `/kepala-sekolah/persetujuan/pengeluaran/{expense}/tolak` | `kepala-sekolah.persetujuan.pengeluaran.reject` | `ApprovalController@rejectExpense` | Tolak laporan pengeluaran disertai alasan wajib |

### 4.3. Aturan Validasi & Penomoran Nota

- **`approveExpense`:** Tidak memerlukan input nominal dari Kepala Sekolah (memakai `total_amount` resmi laporan); validasi server memastikan `status === 'pending_approval'` dan `total_amount <= availableBalance`.
- **`rejectExpense`:** `rejection_note`: `required|string|min:5|max:1000`.
- **Format `ReceiptNumberGeneratorService`:**
  - Prefix tahunan: `NOTA/PB/{YYYY}/` (menggunakan tahun `now()->format('Y')`).
  - Query nomor terakhir tahun tersebut dengan `lockForUpdate()`, ambil suffix angka terakhir + `1`, lalu format dengan `str_pad((string) $next, 3, '0', STR_PAD_LEFT)` (contoh: `NOTA/PB/2026/001`, ..., `NOTA/PB/2026/099`, `NOTA/PB/2026/100`).

---

## 5. View (Blade)

| File Blade | Elemen & Panduan Visual (`docs/design.md`) |
| :--- | :--- |
| `resources/views/kepala-sekolah/persetujuan/index.blade.php` *(diperluas)* | Mengaktifkan tab **Laporan Pengeluaran** dengan tabel editorial **Yajra DataTables (`#kepsek-persetujuan-pengeluaran-table`, `US-27`)** (`JUDUL`, `DANA SUMBER`, `PENERIMA MANFAAT`, `TANGGAL`, `TOTAL`, `STATUS`, `NO. NOTA`, dan tombol `Tinjau →`). |
| `resources/views/kepala-sekolah/persetujuan/pengeluaran-show.blade.php` | Grid 2 kolom (`lg:grid-cols-12`):<br/>- **Kiri (`lg:col-span-7`):** Metadata laporan, tautan kode tiket bantuan (jika ada), tabel editorial rincian barang (`expense_items`), pratinjau/tautan foto bukti (`proof_path`), dan badge transparansi publik (`is_public`).<br/>- **Kanan (`lg:col-span-5`):** Kartu keputusan *Tactile Notebook* (`#FFFFFF`, border `1.5px solid #2C343C`, `shadow-[0_3px_0_#2C343C]`):<br/>  - Menampilkan perbandingan **Saldo Dana Saat Ini** vs **Total Pengeluaran** (`tabular-nums`); jika saldo kurang, tampilkan banner peringatan Soft Coral.<br/>  - Jika `pending_approval`: Form **Setujui Pengeluaran** (tombol pill Sage/Terracotta *"Setujui & Terbitkan Nomor Nota"*) dan Form **Tolak** (textarea `rejection_note` wajib + tombol pill Charcoal/Soft Coral *"Tolak Laporan"*).<br/>  - Jika `approved`: Tampilkan nomor nota resmi (`NOTA/PB/...`), nama penyetuju & waktu, serta tombol **"Unduh Nota PDF"** & **"Pratinjau / Cetak"** (`US-18`). |

---

## 6. Flow

```mermaid
flowchart TD
    A["Kepala Sekolah buka tab Pengeluaran di /kepala-sekolah/persetujuan"] --> B["Klik Tinjau -> GET /pengeluaran/{expense}"]
    B --> C["Tandai notifikasi terkait dibaca & muat detail, rincian barang, bukti, saldo dana"]
    C --> D{"Status == pending_approval?"}
    D -- "approved / lainnya" --> RO["Mode read-only (+ tombol Unduh Nota PDF jika approved)"]
    D -- "pending_approval" --> E{"Keputusan Kepala Sekolah?"}

    E -- "Setujui" --> F1["DB::transaction + lockForUpdate pada expense & fund"]
    F1 --> F2{"total_amount <= saldo dana?"}
    F2 -- "Tidak" --> ERR1["Tolak keras: saldo dana tidak mencukupi"]
    F2 -- "Ya" --> F3["Generate NOTA/PB/YYYY/NNN berurutan; update status = approved"]
    F3 --> F4{"Ada donation_request_id?"}
    F4 -- "Ya" --> F5["Update donation_requests.status = disbursed"]
    F4 -- "Tidak" --> F6["Kirim notifikasi database ke Guru PJ (created_by)"]
    F5 --> F6

    E -- "Tolak" --> G1{"rejection_note terisi?"}
    G1 -- "Kosong" --> ERR2["Validasi tolak: alasan wajib diisi"]
    G1 -- "Terisi" --> G2["DB::transaction: status = rejected + rejection_note -> kirim notifikasi ke Guru PJ"]
```

---

## 7. Code / Example

### 7.1. Generator Nomor Nota & Persetujuan Pengeluaran (`ExpenseApprovalService.php`)

```php
public function approve(Expense $expense, User $kepalaSekolah): Expense
{
    return DB::transaction(function () use ($expense, $kepalaSekolah): Expense {
        $locked = Expense::query()
            ->whereKey($expense->id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($locked->status !== 'pending_approval') {
            throw ValidationException::withMessages([
                'status' => 'Laporan pengeluaran ini tidak berstatus menunggu persetujuan.',
            ]);
        }

        Fund::query()->whereKey($locked->fund_id)->lockForUpdate()->firstOrFail();
        $balance = $this->fundBalanceService->getAvailableBalance($locked->fund_id);

        if ((int) $locked->total_amount > $balance) {
            throw ValidationException::withMessages([
                'balance' => 'Saldo dana sumber saat ini tidak mencukupi untuk menyetujui pengeluaran ini.',
            ]);
        }

        $approvedAt = now();
        $receiptNumber = $this->receiptGenerator->nextNumber((int) $approvedAt->format('Y'));

        $locked->update([
            'status' => 'approved',
            'approved_by' => $kepalaSekolah->id,
            'approved_at' => $approvedAt,
            'rejection_note' => null,
            'receipt_number' => $receiptNumber,
        ]);

        if ($locked->donation_request_id) {
            DonationRequest::query()
                ->whereKey($locked->donation_request_id)
                ->where('status', 'approved')
                ->update(['status' => 'disbursed']);
        }

        $locked->creator?->notify(new ExpenseDecidedNotification($locked));

        return $locked->fresh(['fund', 'items', 'creator', 'approver']);
    });
}
```

### 7.2. Generator Nomor Nota Berurutan Tahunan (`ReceiptNumberGeneratorService.php`)

```php
public function nextNumber(int $year): string
{
    $prefix = "NOTA/PB/{$year}/";

    $latest = Expense::query()
        ->where('receipt_number', 'like', $prefix . '%')
        ->orderByDesc('receipt_number')
        ->lockForUpdate()
        ->value('receipt_number');

    $nextSequence = 1;
    if ($latest) {
        $suffix = (int) str_replace($prefix, '', $latest);
        $nextSequence = $suffix + 1;
    }

    return $prefix . str_pad((string) $nextSequence, 3, '0', STR_PAD_LEFT);
}
```

---

## 8. Edge Cases

| Skenario Edge Case | Perilaku Sistem yang Diharapkan |
| :--- | :--- |
| Dua laporan pengeluaran masing-masing Rp 800.000 diajukan saat saldo Rp 1.000.000, lalu Kepala Sekolah menyetujui keduanya berturut-turut | Laporan ke-1 sukses (`approved`, saldo sisa Rp 200.000); laporan ke-2 ditolak keras saat disetujui karena cek ulang saldo di dalam `DB::transaction` mendeteksi saldo tinggal Rp 200.000. |
| Dua tab browser menyetujui 2 laporan berbeda pada detik yang sama | `lockForUpdate()` pada query nomor nota terakhir mencegah penerbitan `receipt_number` kembar. |
| Laporan yang disetujui berasal dari `donation_request` yang sudah `approved` | Status `donation_request` otomatis berubah menjadi `'disbursed'` dalam transaksi yang sama sehingga tidak bisa ditautkan ulang oleh pengeluaran lain. |
| Kepala Sekolah menekan **Setujui** atau **Tolak** pada laporan yang sudah `approved` | Ditolak secara server-side (`422`); nomor nota dan saldo tidak pernah berubah. |
| Laporan ditolak (`rejected`), lalu Guru PJ merevisinya di `US-16` dan mengajukan ulang | Saat disetujui di pengajuan ulang, `rejection_note` dibersihkan (`null`) dan diterbitkan `receipt_number` baru yang berurutan. |

---

## 9. Testing

Pengujian otomatis ditulis menggunakan PHPUnit (`tests/Feature/KepalaSekolah/ExpenseApprovalTest.php`) dengan `RefreshDatabase`:

- [x] **Otorisasi peran:** Hanya `kepala_sekolah` yang dapat mengakses tab/detail/approve/reject pengeluaran; peran lain menerima `403`.
- [x] **Setujui pengeluaran:**
  - Status menjadi `approved`, `approved_by` & `approved_at` tercatat, `receipt_number` mengikuti pola `NOTA/PB/{YYYY}/001`, `002`, dst.
  - Saldo dana (`FundBalanceService`) berkurang tepat sebesar `total_amount`.
  - Jika memiliki `donation_request_id` berstatus `approved`, statusnya otomatis berubah menjadi `disbursed`.
  - Notifikasi terkirim ke pembuat laporan (`created_by` / Guru PJ).
- [x] **Cek ulang saldo ketat saat disetujui:** Jika saldo dana berubah berkurang sebelum disetujui sehingga `total_amount > saldo`, persetujuan ditolak dan status tetap `pending_approval`.
- [x] **Tolak pengeluaran:** Ditolak jika `rejection_note` kosong; berhasil jika diisi (`status = rejected`, `rejection_note` tersimpan, `receipt_number` tetap `null`, saldo tidak berkurang, notifikasi terkirim ke Guru PJ).
- [x] **Immutability & status guard:** Laporan `draft`, `approved`, `rejected`, dan `cancelled` menolak `approve` dan `reject`.
- [ ] **Manual UI Check:** Uji halaman detail pengeluaran Kepala Sekolah (saldo cukup vs kurang, setujui & cek munculnya tombol Nota PDF `US-18`, tolak dengan alasan) pada desktop & mobile.

---

## 10. Deployment

1. Pastikan tiket prasyarat **`DB-01`**, **`US-01`**, **`US-11`**, **`US-15`**, dan **`US-16`** telah terpasang.
2. Jalankan test suite dan bersihkan cache:
   ```bash
   php artisan test --filter=ExpenseApprovalTest
   php artisan optimize:clear
   ```

---

## 11. Changelog & Catatan

- **2026-11-26 — Pembuatan Tiket Lokal & Sinkronisasi ke Notion (`Not started`):**
  - Tiket `US-17` disusun bersama rangkaian tiket Dashboard Kepala Sekolah (`US-15`, `US-17`) dan disinkronkan di lokal serta Project Board Notion **PagiBagi** ([US-17: Menyetujui Laporan Pengeluaran](https://app.notion.com/p/424269c75b52810a9d75f9e99ceb4c99)).
  - Keputusan desain yang dikonfirmasi user:
    1. Format nomor nota: **`NOTA/PB/{YYYY}/{001}`** (3 digit berurutan, reset per tahun).
    2. **Cek ulang saldo secara ketat** saat Kepala Sekolah menyetujui (tolak keras jika saldo kurang) dan otomatis menandai `donation_request` terkait menjadi `disbursed`.
    3. Keputusan langsung mengirim notifikasi database ke Guru PJ.

---

- **2026-12-04 — Migrasi Tab Pengeluaran ke Yajra DataTables (`US-27`) & Sinkronisasi Checklist:**
  - Tab Laporan Pengeluaran di `/kepala-sekolah/persetujuan?tab=pengeluaran` (`#kepsek-persetujuan-pengeluaran-table`) kini ditenagai Yajra DataTables server-side AJAX (`US-27`), pengiriman data view memakai `compact(...)`, dan tombol Unduh/Pratinjau Nota PDF (`US-18`) telah terintegrasi penuh.
- **2026-11-29 — Implementasi & Verifikasi (`Done`):**
  - Mengimplementasikan `ReceiptNumberGeneratorService` (`NOTA/PB/{YYYY}/{001}`), `ExpenseDecidedNotification`, `ExpenseApprovalService` (`getStatusCounts()`, `getFilteredExpenses()`, `approve()`, `reject()` dengan cek ulang saldo ketat & pembaruan `donation_requests.status = 'disbursed'`), serta memperluas `ApprovalController` dan route `kepala-sekolah.persetujuan.pengeluaran.*`.
  - Mengaktifkan tab **Laporan Pengeluaran** pada `resources/views/kepala-sekolah/persetujuan/index.blade.php` dan membangun `pengeluaran-show.blade.php` sesuai `docs/design.md`.
  - Menambahkan 6 feature test pada `tests/Feature/KepalaSekolah/ExpenseApprovalTest.php`; hasil `php artisan test`: `122 passed (1116 assertions)`, `vendor/bin/pint` passed, dan `npm run build` berhasil.

## 12. Definition of Done

- [x] Prasyarat `DB-01`, `US-01`, `US-11`, `US-15`, dan `US-16` sudah selesai dan berjalan normal.
- [x] `ApprovalController` (`showExpense`, `approveExpense`, `rejectExpense`), `ExpenseApprovalService`, `ReceiptNumberGeneratorService`, dan `ExpenseDecidedNotification` selesai diimplementasi.
- [x] Tab Pengeluaran pada `index.blade.php` dan view `pengeluaran-show.blade.php` selesai dibangun sesuai `docs/design.md`.
- [x] Seluruh automated test pada `ExpenseApprovalTest` lulus 100% (`php artisan test`).
- [ ] Pengujian manual persetujuan pengeluaran, penerbitan nomor nota berurutan, pembaruan `disbursed`, cek saldo ketat, dan tolak dengan alasan lulus tanpa error.
- [x] Dokumentasi tiket di Notion dan file lokal `docs/tickets/US-17-menyetujui-pengeluaran.md` diperbarui sesuai implementasi aktual dan status diubah menjadi `Done` (`Start value: 100`, `End value: 100`).
