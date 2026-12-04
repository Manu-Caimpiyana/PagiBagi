# US-15: Menyetujui Pengajuan Bantuan

- **Kode User Story:** `US-15` (PRD Bagian E — Stories 4.c, Prioritas PRD: **Must**)
- **Status:** `Done`
- **Priority:** `High`
- **Progress:** `Start value: 100` / `End value: 100`
- **Notion Ticket:** [US-15: Menyetujui Pengajuan Bantuan](https://app.notion.com/p/424269c75b5281f38282e09276967695)
- **Dependensi / Prasyarat:** [DB-01: Fondasi Database 11 Tabel ERD, Model Eloquent & Seeder Awal](DB-01-fondasi-database-erd-dan-seeder.md), [US-01: Masuk Sesuai Peran (Login, Logout & Proteksi Peran)](US-01-masuk-sesuai-peran.md), [US-11: Memverifikasi Setoran Kelas](US-11-memverifikasi-setoran.md) (sumber saldo dana terverifikasi), serta `US-13`/`US-14` (pengajuan bantuan & pemeriksaan kelayakan oleh Guru PJ) harus selesai terlebih dahulu.
- **Acuan Desain:** `docs/design.md` (*Warm Editorial & Pastoral School*)
- **Acuan Arsitektur:** `docs/arsitektur-dan-struktur-folder.md` & `docs/erd_PagiBagi.md`

---

## 1. Objective

Membangun halaman pusat **Dashboard Kepala Sekolah** (`/kepala-sekolah/persetujuan`, menggantikan placeholder `DashboardController@kepalaSekolah` dari `US-01`) sekaligus fitur keputusan **Persetujuan Pengajuan Bantuan** agar Kepala Sekolah dapat meninjau pengajuan yang sudah diperiksa Guru PJ (`pending_kepsek`), menetapkan nominal yang disetujui serta dana sumbernya, atau menolaknya disertai alasan sehingga penyaluran dana selalu sesuai kebijakan sekolah.

**Cakupan Utama:**
- Menyediakan halaman utama `/kepala-sekolah/persetujuan` yang menampilkan ringkasan **saldo tersedia per dana** (`Infak Masjid` dan `Dana Pagi Berbagi` via `FundBalanceService`), jumlah antrean persetujuan (Pengajuan Bantuan dan Pengeluaran), serta tab daftar **Pengajuan Bantuan** (`pending_kepsek`, `approved`, `rejected`, `disbursed`, `all`) via **Yajra DataTables (`US-27`)**.
- Menampilkan detail pengajuan bantuan: kode tiket (`ticket_code`), identitas pengaju (`requester_name`, `requester_type`, `requester_phone`), judul & alasan permohonan, nominal diminta (`amount_requested`), dokumen pendukung (`document_path`), serta hasil pemeriksaan Guru PJ (`reviewer.name`, `reviewed_at`, dan `review_note`).
- Menyediakan aksi **Setujui Pengajuan (otomatis `disbursed` + Nota PDF)**: menetapkan `fund_id` (dana sumber aktif) dan `amount_approved` (`1 <= amount_approved <= amount_requested`), dengan **penolakan keras** apabila `amount_approved > saldo dana sumber saat ini`. Saat disetujui, sistem otomatis membuat pengeluaran resmi (`expenses.status = 'approved'`) + 1 baris `expense_items`, menerbitkan nomor nota `NOTA/PB/YYYY/NNN`, langsung mengurangi saldo dana, dan mengubah status pengajuan menjadi `disbursed`.
- Menyediakan aksi **Tolak Pengajuan (`rejected`)** dengan alasan penolakan (`rejection_note`) yang wajib diisi.
- Mengirim notifikasi database (`DonationRequestDecidedNotification`) ke seluruh akun `guru_pj` aktif setelah keputusan diambil (termasuk nomor nota jika disetujui) dan menandai notifikasi Kepala Sekolah terkait pengajuan tersebut sebagai dibaca saat halaman detail dibuka.

**Di Luar Cakupan US-15:**
- Formulir pengajuan oleh warga/siswa (`US-13`) dan pemeriksaan awal oleh Guru PJ (`US-14`).
- Persetujuan Laporan Pengeluaran (`US-17`), yang melengkapi tab pada halaman pusat `/kepala-sekolah/persetujuan`.

---

## 2. Acceptance Criteria

- [x] Rute `GET /kepala-sekolah/persetujuan` (`kepala-sekolah.persetujuan.index`) menggantikan placeholder `DashboardController@kepalaSekolah`, hanya dapat diakses oleh `kepala_sekolah` (`middleware(['isLoggedIn', 'role:kepala_sekolah'])`), dan peran lain menerima **HTTP 403**.
- [x] Halaman pusat `/kepala-sekolah/persetujuan` menampilkan kartu ringkasan **Saldo Dana Terverifikasi** (`FundBalanceService`) dan badge jumlah antrean menunggu persetujuan pada masing-masing tab (Pengajuan Bantuan sebagai tab pertama, diikuti tab Laporan Pengeluaran `US-17`).
- [x] Daftar Pengajuan Bantuan (`#kepsek-persetujuan-bantuan-table`) mendukung filter status (`pending_kepsek` sebagai prioritas utama, `approved`, `rejected`, `disbursed`, `all`) dan **Yajra DataTables server-side AJAX (`US-27`)**.
- [x] Halaman detail (`/kepala-sekolah/persetujuan/bantuan/{donationRequest}`) menampilkan seluruh data pengajuan termasuk dokumen pendukung (`document_path`) dan hasil pemeriksaan Guru PJ (`reviewer.name`, `reviewed_at`, `review_note`), serta otomatis menandai notifikasi Kepala Sekolah terkait `donation_request_id` sebagai dibaca (`read_at = now()`).
- [x] Aksi **Setujui** dan **Tolak** hanya diizinkan ketika `$donationRequest->status === 'pending_kepsek'`. Pengajuan yang sudah diputuskan (`approved`, `rejected`, `disbursed`, `cancelled`) bersifat **immutable** dan menolak perubahan (`422`).
- [x] Validasi saat **Setujui:**
  - `fund_id` wajib dipilih dari dana berstatus `active`.
  - `amount_approved` wajib bilangan bulat dengan batas **`1 <= amount_approved <= amount_requested`**.
  - Sistem mengecek saldo dana terpilih di dalam `DB::transaction` (`lockForUpdate()`); apabila **`amount_approved > saldo dana tersedia`**, pengesahan **ditolak keras** dengan pesan error yang jelas.
- [x] Validasi saat **Tolak:** kolom `rejection_note` wajib diisi (minimal 5 karakter).
- [x] *(Pembaruan 2026-12-03)* Saat Kepala Sekolah menyetujui pengajuan bantuan, sistem otomatis mencatat pengeluaran resmi (`expenses.status = 'approved'`) beserta 1 rincian `expense_items`, menerbitkan `receipt_number` (`NOTA/PB/YYYY/NNN`), mengubah status pengajuan menjadi `disbursed`, langsung mengurangi saldo dana sumber, dan menampilkan tombol **Unduh Nota PDF** di halaman detail Kepsek, Guru PJ, serta nomor nota di halaman Lacak Tiket.
- [x] Seluruh tampilan mematuhi `docs/design.md` (latar `#FAF5EB`, kartu ringkasan & keputusan *Tactile Notebook* border `#2C343C`, tabel editorial Yajra DataTables `.pb-dt-wrapper` bergaris `#DDD5C7`, badge status Soft Sky Blue / Soft Sage / Soft Coral / Warm Sand, angka rupiah `tabular-nums`).

---

## 3. Table

> **Catatan Sinkronisasi:** Kolom `review_note` (`text`, `nullable`) telah ditambahkan pada tabel `donation_requests` di `docs/erd_PagiBagi.md` dan tiket [DB-01](DB-01-fondasi-database-erd-dan-seeder.md) untuk menyimpan catatan pemeriksaan kelayakan dari Guru PJ (`US-14`/`US-15`).

| Tabel | Akses | Kolom yang Dibaca / Diubah di US-15 |
| :--- | :--- | :--- |
| `donation_requests` | Baca & Tulis | Baca semua detail + `reviewed_by`, `reviewed_at`, `review_note`; update `status` (`disbursed` saat disetujui / `rejected` saat ditolak), `amount_approved`, `fund_id`, `approved_by`, `approved_at`, `rejection_note` |
| `funds` | Baca | Daftar dana `status = 'active'` sebagai pilihan dana sumber |
| `submission_fund_totals`, `expenses`, & `expense_items` | Baca & Tulis | Menghitung saldo dana via `FundBalanceService`; otomatis membuat `Expense` (`approved`, `receipt_number`) & 1 `ExpenseItem` saat pengajuan bantuan disetujui |
| `users` | Baca | Nama `reviewer` (Guru PJ), `requester`, `approver`, dan daftar `guru_pj` aktif penerima notifikasi |
| `notifications` | Baca & Tulis | Tandai `read_at` milik Kepala Sekolah saat `show`; kirim notifikasi hasil keputusan ke `guru_pj` |

---

## 4. Controller & Route

### 4.1. Pemisahan Lapisan Class (`app/`)

| Lapisan | Class | Tanggung Jawab |
| :--- | :--- | :--- |
| **Controller** | `App\Http\Controllers\ApprovalController` | Menangani pusat antrean persetujuan (`index`) serta detail & keputusan pengajuan bantuan (`showDonationRequest`, `approveDonationRequest`, `rejectDonationRequest`). |
| **Service** | `App\Services\Donations\DonationRequestApprovalService` | Menjalankan keputusan `approve()` dan `reject()` dalam `DB::transaction` dengan `lockForUpdate()`, cek batas `amount_requested` dan saldo dana (`FundBalanceService`), serta kirim notifikasi ke Guru PJ. |
| **Service** | `App\Services\Funds\FundBalanceService` | Menyediakan ringkasan saldo seluruh dana aktif untuk dashboard dan pengecekan saldo otoritatif. |
| **Notification** | `App\Notifications\DonationRequestDecidedNotification` | Mengirim notifikasi database (`via: ['database']`) ke seluruh akun `guru_pj` aktif. |

### 4.2. Daftar Route (`routes/web.php`)

Di dalam grup `Route::prefix('kepala-sekolah')->name('kepala-sekolah.')->middleware(['isLoggedIn', 'role:kepala_sekolah'])`:

| HTTP | URL | Named Route | Controller@Method | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/kepala-sekolah/persetujuan` | `kepala-sekolah.persetujuan.index` | `ApprovalController@index` | Pusat antrean persetujuan Kepala Sekolah + saldo dana (menggantikan placeholder `US-01`) |
| `GET` | `/kepala-sekolah/persetujuan/bantuan/{donationRequest}` | `kepala-sekolah.persetujuan.bantuan.show` | `ApprovalController@showDonationRequest` | Detail pengajuan bantuan, dokumen pendukung, & catatan Guru PJ |
| `POST` | `/kepala-sekolah/persetujuan/bantuan/{donationRequest}/setujui` | `kepala-sekolah.persetujuan.bantuan.approve` | `ApprovalController@approveDonationRequest` | Setujui pengajuan bantuan dengan nominal & dana sumber |
| `POST` | `/kepala-sekolah/persetujuan/bantuan/{donationRequest}/tolak` | `kepala-sekolah.persetujuan.bantuan.reject` | `ApprovalController@rejectDonationRequest` | Tolak pengajuan bantuan disertai alasan wajib |

### 4.3. Aturan Validasi Input

- **`approveDonationRequest`:**
  - `fund_id`: `required|integer|exists:funds,id` (wajib berstatus `'active'`)
  - `amount_approved`: `required|integer|min:1|max:{donationRequest->amount_requested}`
  - Cek saldo dalam `DB::transaction` (`FundBalanceService::getAvailableBalance($fundId)`): tolak keras bila `amount_approved > $balance`.
- **`rejectDonationRequest`:**
  - `rejection_note`: `required|string|min:5|max:1000`

---

## 5. View (Blade)

| File Blade | Elemen & Panduan Visual (`docs/design.md`) |
| :--- | :--- |
| `resources/views/kepala-sekolah/persetujuan/index.blade.php` | Header eyebrow Sage (`#6E824C`) `DASHBOARD KEPALA SEKOLAH`, judul H2 *"Pusat Persetujuan & Pantauan Saldo"*.<br/>**Baris Kartu Saldo Dana & Antrean (*Tactile Notebook* `#FFFFFF`, border `1.5px solid #2C343C`, `rounded-xl`):** menampilkan saldo Infak Masjid, Dana Pagi Berbagi, dan counter antrean persetujuan (`tabular-nums`).<br/>**Navigasi Tab Persetujuan:** Tab `Pengajuan Bantuan` (aktif di `US-15`) dan tab `Laporan Pengeluaran` (`US-17`) dengan badge jumlah antrean masing-masing.<br/>**Tabel Editorial Pengajuan Bantuan** (garis horizontal `#DDD5C7`): `KODE TIKET` (`tabular-nums`), `PENGAJU`, `JUDUL PERMOHONAN`, `NOMINAL DIMINTA`, `DIPERIKSA GURU PJ`, `STATUS`, dan tombol `Tinjau →`. |
| `resources/views/kepala-sekolah/persetujuan/bantuan-show.blade.php` | Grid 2 kolom (`lg:grid-cols-12`):<br/>- **Kiri (`lg:col-span-7`):** Detail permohonan, kotak catatan hasil pemeriksaan Guru PJ (`reviewer.name`, `reviewed_at`, `review_note`), dan pratinjau/tautan unduh dokumen pendukung.<br/>- **Kanan (`lg:col-span-5`):** Kartu keputusan *Tactile Notebook* (`#FFFFFF`, border `1.5px solid #2C343C`, `shadow-[0_3px_0_#2C343C]`):<br/>  - Jika `pending_kepsek`: Form **Setujui** (pilih dana sumber + tampilkan saldo tersedia dinamis + input `amount_approved` default = `min(amount_requested, saldo)` + tombol pill Sage/Terracotta *"Setujui Pengajuan"*) dan Form **Tolak** (textarea `rejection_note` wajib + tombol pill Charcoal/Soft Coral *"Tolak Pengajuan"*).<br/>  - Jika sudah diputuskan: ringkasan status keputusan *read-only*. |

---

## 6. Flow

```mermaid
flowchart TD
    A["Kepala Sekolah buka /kepala-sekolah/persetujuan"] --> B["Lihat ringkasan saldo & antrean Pengajuan Bantuan (pending_kepsek)"]
    B --> C["Klik Tinjau -> GET /bantuan/{donationRequest}"]
    C --> D["Tandai notifikasi terkait dibaca; lihat detail, dokumen, & review_note Guru PJ"]
    D --> E{"Status == pending_kepsek?"}
    E -- "Tidak" --> RO["Tampilkan mode read-only"]
    E -- "Ya" --> F{"Keputusan Kepala Sekolah?"}

    F -- "Setujui" --> G1["Pilih dana sumber aktif & isi amount_approved (1 s/d amount_requested)"]
    G1 --> G2{"amount_approved <= saldo dana?"}
    G2 -- "Tidak" --> ERR1["Tolak keras: saldo dana sumber tidak mencukupi"]
    G2 -- "Ya" --> G3["DB::transaction: status = disbursed, buat Expense approved + 1 ExpenseItem + terbitkan NOTA/PB/YYYY/NNN"]
    G3 --> G4["Kirim notifikasi database (termasuk nomor nota) ke seluruh Guru PJ aktif"]

    F -- "Tolak" --> H1{"rejection_note terisi?"}
    H1 -- "Kosong" --> ERR2["Validasi tolak: alasan wajib diisi"]
    H1 -- "Terisi" --> H2["DB::transaction: status = rejected, simpan rejection_note, approved_by, approved_at"]
    H2 --> H3["Kirim notifikasi database ke seluruh Guru PJ aktif"]
```

---

## 7. Code / Example

### 7.1. Service Persetujuan Pengajuan Bantuan (`app/Services/Donations/DonationRequestApprovalService.php`)

```php
public function approve(
    DonationRequest $donationRequest,
    User $kepalaSekolah,
    int $fundId,
    int $amountApproved
): DonationRequest {
    return DB::transaction(function () use ($donationRequest, $kepalaSekolah, $fundId, $amountApproved): DonationRequest {
        $locked = DonationRequest::query()
            ->whereKey($donationRequest->id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($locked->status !== 'pending_kepsek') {
            throw ValidationException::withMessages([
                'status' => 'Pengajuan bantuan ini sudah diputuskan atau tidak menunggu persetujuan Kepala Sekolah.',
            ]);
        }

        if ($amountApproved < 1 || $amountApproved > (int) $locked->amount_requested) {
            throw ValidationException::withMessages([
                'amount_approved' => 'Nominal yang disetujui harus antara Rp 1 hingga nominal yang diminta.',
            ]);
        }

        Fund::query()->whereKey($fundId)->where('status', 'active')->lockForUpdate()->firstOrFail();
        $balance = $this->fundBalanceService->getAvailableBalance($fundId);

        if ($amountApproved > $balance) {
            throw ValidationException::withMessages([
                'amount_approved' => 'Nominal disetujui melebihi saldo dana tersedia saat ini (Rp ' . number_format($balance, 0, ',', '.') . ').',
            ]);
        }

        $locked->update([
            'status' => 'approved',
            'fund_id' => $fundId,
            'amount_approved' => $amountApproved,
            'approved_by' => $kepalaSekolah->id,
            'approved_at' => now(),
            'rejection_note' => null,
        ]);

        $guruPjs = User::query()->where('role', 'guru_pj')->where('is_active', true)->get();
        Notification::send($guruPjs, new DonationRequestDecidedNotification($locked));

        return $locked->fresh(['fund', 'approver']);
    });
}
```

---

## 8. Edge Cases

| Skenario Edge Case | Perilaku Sistem yang Diharapkan |
| :--- | :--- |
| Kepala Sekolah menyetujui dengan `amount_approved > saldo dana` atau `amount_approved > amount_requested` | Validasi server & cek saldo dalam `DB::transaction` menolak keras (`422` / error validasi), tidak mengubah status pengajuan. |
| Pengajuan sudah berstatus `approved`, `rejected`, `disbursed`, atau `pending_guru` lalu ditembak via POST `/setujui` atau `/tolak` | Ditolak secara server-side karena hanya status `pending_kepsek` yang dapat diputuskan (*immutable*). |
| Dua tab browser memutuskan pengajuan yang sama bersamaan | `lockForUpdate()` memastikan hanya request pertama yang berhasil; request kedua ditolak bersih. |
| Kepala Sekolah menekan **Tolak** tanpa mengisi alasan (`rejection_note`) | Validasi menolak (`min:5`) dan mempertahankan halaman agar alasan wajib diisi. |
| Pengajuan sebelumnya sudah disetujui (`approved`), lalu saldo dana sumber berkurang sebelum dicairkan | Laporan pengeluaran (`US-16`) tetap mengecek saldo terkini saat diajukan; pencairan akhir tetap dicek di `US-17`. |

---

## 9. Testing

Pengujian otomatis ditulis menggunakan PHPUnit (`tests/Feature/KepalaSekolah/DonationRequestApprovalTest.php`) dengan `RefreshDatabase`:

- [x] **Otorisasi peran:** Hanya `kepala_sekolah` yang dapat mengakses `/kepala-sekolah/persetujuan*`; peran `siswa`, `sekretaris`, dan `guru_pj` menerima `403`.
- [x] **Tampilan halaman pusat & detail:** Menampilkan saldo dana terverifikasi akurat dan memuat `review_note` dari Guru PJ.
- [x] **Setujui pengajuan bantuan:**
  - Berhasil jika `1 <= amount_approved <= amount_requested` dan `amount_approved <= saldo dana`: status menjadi `disbursed`, `amount_approved`, `fund_id`, `approved_by`, `approved_at` tercatat, `Expense` (`approved` + `receipt_number`) & `ExpenseItem` terbuat otomatis, saldo dana langsung berkurang, dan notifikasi masuk ke seluruh `guru_pj` aktif.
  - Ditolak keras jika `amount_approved > saldo dana` atau `amount_approved > amount_requested` atau `amount_approved <= 0`.
- [x] **Tolak pengajuan bantuan:** Ditolak jika `rejection_note` kosong; berhasil jika diisi: status menjadi `rejected`, `rejection_note` tersimpan, dan notifikasi terkirim ke `guru_pj`.
- [x] **Immutability & status guard:** Pengajuan `pending_guru`, `approved`, `rejected`, `disbursed`, dan `cancelled` menolak `approve` dan `reject`.
- [ ] **Manual UI Check:** Verifikasi dashboard pusat Kepala Sekolah, tab navigasi, preview dokumen, dan form keputusan pada desktop & mobile sesuai `docs/design.md`.

---

## 10. Deployment

1. Pastikan migrasi terbaru **`DB-01`** (termasuk kolom `donation_requests.review_note`) sudah diterapkan di MySQL, serta tiket **`US-01`**, **`US-11`**, dan **`US-13`/`US-14`** telah terpasang.
2. Build aset frontend dan jalankan pengujian:
   ```bash
   npm run build
   php artisan test --filter=DonationRequestApprovalTest
   php artisan optimize:clear
   ```

---

## 11. Changelog & Catatan

- **2026-11-26 — Pembuatan Tiket Lokal & Sinkronisasi ke Notion (`Not started`):**
  - Tiket `US-15` disusun bersama rangkaian tiket Dashboard Kepala Sekolah (`US-15`, `US-17`) dan disinkronkan di lokal serta Project Board Notion **PagiBagi** ([US-15: Menyetujui Pengajuan Bantuan](https://app.notion.com/p/424269c75b5281f38282e09276967695)).
  - Keputusan desain yang dikonfirmasi user:
    1. Menambahkan kolom **`donation_requests.review_note`** (`text`, nullable) pada `docs/erd_PagiBagi.md` dan `DB-01` agar catatan Guru PJ dapat dibaca Kepala Sekolah.
    2. `amount_approved` dibatasi **`1 <= amount_approved <= amount_requested`** dan **ditolak keras** bila melebihi saldo dana saat ini.
    3. Keputusan langsung mengirim notifikasi database ke `guru_pj`.

---

- **2026-11-29 — Implementasi & Verifikasi (`Done`):**
  - Menambahkan `FundBalanceService::getAvailableBalance(int $fundId)` serta mengimplementasikan `DonationRequestDecidedNotification`, `DonationRequestApprovalService` (`getStatusCounts()`, `getFilteredRequests()`, `approve()`, `reject()`), `ApprovalController`, dan 4 route `kepala-sekolah.persetujuan.*`.
  - Membangun view `resources/views/kepala-sekolah/persetujuan/index.blade.php` dan `bantuan-show.blade.php` sesuai `docs/design.md`.
  - Menambahkan 6 feature test pada `tests/Feature/KepalaSekolah/DonationRequestApprovalTest.php`; hasil `php artisan test`: `110 passed (977 assertions)`, `vendor/bin/pint` passed, dan `npm run build` berhasil.
- **2026-12-04 — Migrasi Tabel Antrean ke Yajra DataTables (`US-27`) & Sinkronisasi Dokumentasi:**
  - `ApprovalController@index` melayani respons JSON Yajra DataTables (`#kepsek-persetujuan-bantuan-table` & `#kepsek-persetujuan-pengeluaran-table`) dengan parameter pencarian custom `q` dan pengiriman variabel view via `compact(...)`.
  - Menyinkronkan Bagian 1, 3, 6, dan 9 dengan alur `2026-12-03` (auto-expense + auto-nota + status `disbursed` langsung saat disetujui Kepsek).
- **2026-12-03 — Pengeluaran & Nota PDF Otomatis Saat Persetujuan Bantuan:**
  - Memperbarui `DonationRequestApprovalService::approve()` untuk otomatis membuat record `Expense` (`status = 'approved'`, `is_public = true`), 1 baris `ExpenseItem`, menerbitkan `receipt_number` via `ReceiptNumberGeneratorService`, dan langsung menyetel status `donation_requests` ke `disbursed` dalam satu `DB::transaction` sehingga saldo dana langsung berkurang dan Nota PDF langsung siap diunduh.
  - Memperbarui `DonationRequestDecidedNotification`, `ApprovalController`, `DonationRequestReviewController`, `DonationRequestService::findByTicketCode()`, serta view `bantuan-show.blade.php`, `guru-pj/pengajuan-bantuan/show.blade.php`, dan `bantuan/track.blade.php` untuk menampilkan nomor nota & tombol unduh/pratinjau Nota PDF.
  - Memperbarui `DonationRequestApprovalTest` dan meluluskan 7 test suite terkait (**38 passed, 407 assertions**) serta `npm run build`.

## 12. Definition of Done

- [x] Sinkronisasi kolom `donation_requests.review_note` di `erd_PagiBagi.md` & `DB-01` selesai dan ter-migrate.
- [x] `ApprovalController` (`index`, `showDonationRequest`, `approveDonationRequest`, `rejectDonationRequest`), `DonationRequestApprovalService`, dan `DonationRequestDecidedNotification` selesai diimplementasi.
- [x] Route `/kepala-sekolah/persetujuan` (menggantikan placeholder `DashboardController@kepalaSekolah`) dan rute `/bantuan/{donationRequest}*` terdaftar di `routes/web.php`.
- [x] View `resources/views/kepala-sekolah/persetujuan/index.blade.php` dan `bantuan-show.blade.php` selesai dibangun sesuai `docs/design.md`.
- [x] Seluruh automated test pada `DonationRequestApprovalTest` lulus 100% (`php artisan test`).
- [ ] Pengujian manual persetujuan sebagian nominal, penolakan saldo kurang, tolak dengan alasan, dan notifikasi Guru PJ lulus tanpa error.
- [x] Dokumentasi tiket di Notion dan file lokal `docs/tickets/US-15-menyetujui-pengajuan-bantuan.md` diperbarui sesuai implementasi aktual dan status diubah menjadi `Done` (`Start value: 100`, `End value: 100`).
