# US-10: Daftar Setoran & Pemantauan Rombel Belum Menyetor

- **Kode User Story:** `US-10` (PRD Bagian E — Stories 3.a, Prioritas PRD: **Must**)
- **Status:** `Done`
- **Priority:** `High`
- **Progress:** `Start value: 100` / `End value: 100`
- **Notion Ticket:** [US-10: Daftar Setoran & Pemantauan Rombel Belum Menyetor](https://app.notion.com/p/424269c75b5281f4892df104a8475952)
- **Dependensi / Prasyarat:** [DB-01: Fondasi Database 11 Tabel ERD, Model Eloquent & Seeder Awal](DB-01-fondasi-database-erd-dan-seeder.md), [US-01: Masuk Sesuai Peran (Login, Logout & Proteksi Peran)](US-01-masuk-sesuai-peran.md), [US-02: Membuat dan Mengelola Akun Siswa dan Sekretaris](US-02-manajemen-akun-siswa-dan-sekretaris.md), dan [US-04: Membuka Setoran Jumat](US-04-membuka-setoran-jumat.md) harus selesai terlebih dahulu (terkait `US-08` sebagai pengirim setoran dan `US-25` untuk lonceng notifikasi global).
- **Acuan Desain:** `docs/design.md` (*Warm Editorial & Pastoral School*)
- **Acuan Arsitektur:** `docs/arsitektur-dan-struktur-folder.md` & `docs/erd_PagiBagi.md`

---

## 1. Objective

Membangun halaman utama **Dashboard Guru PJ** (`/guru-pj/verifikasi`) sebagai pusat pemantauan setoran mingguan yang masuk dari seluruh rombel, menggantikan placeholder `DashboardController@guruPj` dari `US-01`. Dengan halaman ini, Guru PJ dapat melihat antrean setoran yang menunggu verifikasi, menyaring riwayat setoran, memantau rombel yang belum menyetor pada Jumat tertentu, serta menandai notifikasi terkait sebagai dibaca.

**Cakupan Utama:**
- Menampilkan ringkasan metrik antrean verifikasi (jumlah setoran `submitted` menunggu verifikasi, `revision_requested`, `verified`) serta saldo dana terverifikasi terkini (`FundBalanceService`).
- Menampilkan daftar setoran kelas (`collection_submissions`) dengan kolom: Rombel, Tanggal Jumat, Rincian Total Digital per Dana (`Infak Masjid` & `Dana Pagi Berbagi`) + Total Fisik Rombel (`collection_submissions.physical_amount`), Waktu Kirim (`submitted_at`), Status, dan tautan ke halaman detail (`US-11`).
- Menyediakan filter berdasarkan **Status** (default/prioritas tab `submitted` beserta `all`, `revision_requested`, `verified`, `draft`), **Tanggal / Rentang Tanggal Jumat**, dan **Rombel**, yang dirender via **Yajra DataTables server-side AJAX (`US-27`)**.
- Menyertakan panel **"Rombel Belum Menyetor pada Jumat Terpilih"**: memilih tanggal Jumat target (default Jumat hari ini bila Jumat, atau Jumat terakhir sebelumnya) untuk menampilkan rombel yang memiliki siswa aktif namun belum berstatus `submitted`/`verified` pada tanggal tersebut (membedakan status *"Belum Membuka Setoran"*, *"Masih Draft"*, atau *"Perlu Revisi"* beserta nama sekretaris aktifnya).
- Menandai notifikasi terkait di tabel `notifications` sebagai dibaca (`read_at = now()`) apabila halaman dibuka melalui tautan notifikasi (`?notification_id=...`).

**Di Luar Cakupan US-10:**
- Aksi pengesahan (`verified`) dan permintaan revisi (`revision_requested`) beserta pengisian `verified_amount` (dicakup di `US-11`).
- Komponen lonceng notifikasi global di navbar & polling berkala 30 detik (dicakup di `US-25`).

---

## 2. Acceptance Criteria

- [x] Rute `GET /guru-pj/verifikasi` (`guru-pj.verifikasi.index`) menggantikan placeholder `DashboardController@guruPj`, hanya dapat diakses oleh `guru_pj` (`middleware(['isLoggedIn', 'role:guru_pj'])`), dan peran lain menerima **HTTP 403**.
- [x] Halaman menampilkan ringkasan jumlah setoran berstatus `submitted` (*Menunggu Verifikasi*) dan daftar antrean setoran yang diprioritaskan tampil lebih dulu.
- [x] Tabel daftar setoran (`#verifikasi-table`) menampilkan kolom: **Rombel** (nama + tahun ajaran), **Tanggal Jumat**, **Rincian Dana** (`digital_amount` per dana + `collection_submissions.physical_amount` dalam `tabular-nums`), **Waktu Kirim** (`submitted_at`), **Status** (badge sesuai token `docs/design.md`), dan tombol **"Periksa & Verifikasi →"** menuju `guru-pj.verifikasi.show` (`US-11`) melalui **Yajra DataTables** (`US-27`).
- [x] Filter **Tanggal Jumat**, **Rombel**, dan **Status** bekerja akurat bersama pencarian, pengurutan, dan paginasi server-side Yajra DataTables.
- [x] Panel **"Rombel Belum Menyetor pada Jumat Terpilih"** (`#verifikasi-monitor-table`, Yajra DataTables `US-27`) menampilkan daftar rombel yang memiliki minimal 1 siswa aktif (`role IN ('siswa', 'sekretaris')`, `is_active = true`, `deleted_at IS NULL`) tetapi pada `collection_date` terpilih belum memiliki setoran berstatus `submitted` atau `verified`, lengkap dengan keterangan status sementara (*Belum Membuka Setoran* / *Masih Draft* / *Perlu Revisi*) dan nama sekretaris rombelnya.
- [x] Apabila halaman diakses dengan parameter `?notification_id={uuid}` milik user `guru_pj` yang login dan belum dibaca, kolom `notifications.read_at` otomatis diperbarui menjadi `now()` (hanya untuk notifikasi milik user itu sendiri).
- [x] Seluruh tampilan mematuhi `docs/design.md` (latar `#FAF5EB`, kartu ringkasan *Tactile Notebook* border `#2C343C`, tabel editorial Yajra DataTables `.pb-dt-wrapper` bergaris `#DDD5C7`, badge status Soft Sky Blue / Soft Sage / Soft Coral / Warm Sand, angka `tabular-nums`).

---

## 3. Table

> **Catatan Dependensi:** Seluruh tabel berikut sudah dibuat pada tiket [DB-01](DB-01-fondasi-database-erd-dan-seeder.md). Tiket `US-10` **tidak memerlukan penambahan migrasi atau perubahan skema tabel** apa pun.

| Tabel | Akses | Kolom Utama yang Digunakan | Tujuan di US-10 |
| :--- | :--- | :--- | :--- |
| `collection_submissions` | Baca | `id`, `rombel_id`, `collection_date`, `submitted_by`, `status`, `physical_amount`, `physical_form_handed_over`, `submitted_at` | Daftar setoran masuk, total fisik gabungan rombel, filter status/tanggal/rombel, dan deteksi status setoran pada Jumat terpilih |
| `submission_fund_totals` | Baca | `submission_id`, `fund_id`, `digital_amount`, `verified_amount` | Menampilkan total digital & terverifikasi per dana di setiap baris setoran |
| `funds` | Baca | `id`, `code`, `name`, `type`, `status` | Nama dana pada ringkasan baris & kartu saldo |
| `rombels` | Baca | `id`, `name`, `academic_year` | Filter rombel & daftar rombel yang dipantau pada panel *Rombel Belum Menyetor* |
| `users` | Baca | `id`, `name`, `role`, `rombel_id`, `is_active`, `deleted_at` | Menentukan rombel yang punya siswa aktif dan menampilkan nama sekretaris aktif rombel terkait |
| `notifications` | Baca & Tulis | `id`, `notifiable_type`, `notifiable_id`, `read_at` | Menghitung badge belum dibaca & menandai notifikasi dibaca (`read_at = now()`) saat dibuka |

---

## 4. Controller & Route

### 4.1. Pemisahan Lapisan Class (`app/`)

| Lapisan | Class | Tanggung Jawab |
| :--- | :--- | :--- |
| **Controller** | `App\Http\Controllers\VerificationController` | Menangani request `index` daftar setoran masuk, filter, pagination, pemantauan rombel belum menyetor, dan penandaan notifikasi dibaca. |
| **Service** | `App\Services\Collections\VerificationService` | Menyediakan query daftar setoran terpaginasi, ringkasan status antrean, dan kalkulasi `getUnsubmittedRombelsForDate(string $fridayDate)`. |
| **Service** | `App\Services\Funds\FundBalanceService` | Menyediakan ringkasan saldo dana terverifikasi (`masjid`, `pagi_berbagi`) untuk kartu ringkasan atas dashboard Guru PJ. |

### 4.2. Daftar Route (`routes/web.php`)

Di dalam grup `Route::prefix('guru-pj')->name('guru-pj.')->middleware(['isLoggedIn', 'role:guru_pj'])`:

| HTTP | URL | Named Route | Controller@Method | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/guru-pj/verifikasi` | `guru-pj.verifikasi.index` | `VerificationController@index` | Daftar setoran masuk, filter, & panel rombel belum menyetor (menggantikan placeholder `US-01`) |

### 4.3. Aturan Query & Filter (`VerificationController@index`)

- **Validasi Query String:**
  - `status`: `nullable|in:all,submitted,revision_requested,verified,draft` (default: `'submitted'` bila ada antrean `submitted`, atau tetap `'submitted'` dengan opsi tab cepat `'all'`).
  - `rombel_id`: `nullable|integer|exists:rombels,id`
  - `date_from`: `nullable|date`
  - `date_to`: `nullable|date|after_or_equal:date_from`
  - `monitor_date`: `nullable|date` (default: hari ini jika hari Jumat, atau `Carbon::today()->previous(Carbon::FRIDAY)` jika bukan hari Jumat).
  - `notification_id`: `nullable|uuid` — bila cocok dengan `$request->user()->unreadNotifications()->where('id', $notifId)->first()`, panggil `$notification->markAsRead()`.
- **Urutan Daftar Setoran:**
  - Ketika filter status `all`, utamakan `FIELD(status, 'submitted', 'revision_requested', 'draft', 'verified')` atau urutkan `collection_date DESC, submitted_at DESC`.
  - Eager load `with(['rombel', 'submitter', 'fundTotals.fund'])` untuk mencegah N+1 query.
- **Query `getUnsubmittedRombelsForDate(string $date)`:**
  - Ambil seluruh `Rombel` yang memiliki minimal 1 user aktif (`role IN ('siswa', 'sekretaris')`, `is_active = true`).
  - Eager load `collectionSubmissions` khusus `whereDate('collection_date', $date)` serta user `sekretaris` aktifnya.
  - Saring rombel yang **tidak** memiliki submission berstatus `'submitted'` atau `'verified'` pada tanggal tersebut.

---

## 5. View (Blade)

| File Blade | Elemen & Panduan Visual (`docs/design.md`) |
| :--- | :--- |
| `resources/views/guru-pj/verifikasi/index.blade.php` | Header seksi dengan eyebrow Terracotta (`#E87B5A`) `DASHBOARD GURU PJ`, judul H2 *"Verifikasi Setoran Mingguan"*, serta badge pill jumlah setoran `submitted` yang menunggu verifikasi.<br/>**Baris Ringkasan (3 Kartu *Tactile Notebook* `#FFFFFF`, border `1.5px solid #2C343C`, `rounded-xl`):** (1) Menunggu Verifikasi (`submitted`), (2) Diminta Revisi (`revision_requested`), (3) Saldo Dana Terverifikasi (`Infak Masjid` & `Dana Pagi Berbagi`) memakai `tabular-nums`.<br/>**Tab Status & Bar Filter:** Tab teks editorial (`Menunggu Verifikasi`, `Perlu Revisi`, `Terverifikasi`, `Semua Status`) dengan garis bawah aktif `#1E252B` + filter `Rombel` dan rentang tanggal.<br/>**Tabel Editorial Setoran Masuk** (garis horizontal `#DDD5C7`): kolom `ROMBEL`, `TANGGAL JUMAT` (`tabular-nums`), `RINCIAN DANA` (menampilkan total digital & fisik per dana dalam `tabular-nums`), `WAKTU KIRIM`, `STATUS` (badge Soft Sky Blue / Soft Sage / Soft Coral / Warm Sand), dan tombol `Periksa →`.<br/>**Panel "Rombel Belum Menyetor pada Jumat Terpilih":** Kartu sekunder berlatar `#EFE8D8` (*Soft Sand*) atau `#FFFFFF` ber-border `#DDD5C7` dilengkapi pemilih tanggal Jumat (`monitor_date`), menampilkan jumlah rombel yang belum menyetor beserta status sementara (*Belum Buka*, *Draft*, *Revisi*) dan nama sekretaris kelasnya. |

---

## 6. Flow

```mermaid
flowchart TD
    A["Guru PJ login -> GET /guru-pj/verifikasi"] --> B{"Ada parameter ?notification_id?"}
    B -- "Ya (milik user)" --> C["Tandai notifikasi read_at = now()"]
    B -- "Tidak" --> D["Hitung ringkasan antrean & saldo dana terverifikasi"]
    C --> D
    D --> E["Terapkan filter status, rombel_id, dan rentang tanggal"]
    E --> F["Jalankan getUnsubmittedRombelsForDate(monitor_date)"]
    F --> G["Render tabel editorial setoran masuk + panel Rombel Belum Menyetor"]
    G --> H["Klik 'Periksa ->' -> masuk ke detail US-11"]
```

---

## 7. Code / Example

### 7.1. Service Pemantauan Rombel Belum Menyetor (`app/Services/Collections/VerificationService.php`)

```php
public function getUnsubmittedRombelsForDate(string $fridayDate): Collection
{
    return Rombel::query()
        ->whereHas('users', function ($query): void {
            $query->whereIn('role', ['siswa', 'sekretaris'])
                ->where('is_active', true);
        })
        ->with([
            'users' => fn ($query) => $query
                ->where('role', 'sekretaris')
                ->where('is_active', true)
                ->select('id', 'name', 'rombel_id'),
            'collectionSubmissions' => fn ($query) => $query
                ->whereDate('collection_date', $fridayDate)
                ->select('id', 'rombel_id', 'collection_date', 'status', 'submitted_at'),
        ])
        ->orderBy('academic_year', 'desc')
        ->orderBy('name')
        ->get()
        ->filter(function (Rombel $rombel): bool {
            $submission = $rombel->collectionSubmissions->first();

            return ! $submission || ! in_array($submission->status, ['submitted', 'verified'], true);
        })
        ->map(function (Rombel $rombel): array {
            $submission = $rombel->collectionSubmissions->first();
            $secretary = $rombel->users->first();

            return [
                'rombel' => $rombel,
                'secretary_name' => $secretary?->name ?? 'Belum ada sekretaris',
                'submission_status' => $submission?->status ?? 'not_started',
                'submission' => $submission,
            ];
        })
        ->values();
}
```

---

## 8. Edge Cases

| Skenario Edge Case | Perilaku Sistem yang Diharapkan |
| :--- | :--- |
| Rombel lama tahun ajaran lalu yang sudah tidak memiliki siswa aktif (`is_active = false` semua) | Tidak muncul pada panel *Rombel Belum Menyetor* karena filter `whereHas('users', is_active = true)` hanya memantau rombel dengan siswa aktif. |
| Rombel memiliki siswa aktif namun belum punya `sekretaris` yang ditunjuk | Tetap muncul di panel *Rombel Belum Menyetor* dengan label *"Belum ada sekretaris"* (membantu Guru PJ menindaklanjuti di `US-02`). |
| Guru PJ mengirim `?notification_id={uuid_milik_user_lain}` di URL | Query membatasi `$request->user()->unreadNotifications()`, sehingga notifikasi milik pengguna lain tidak pernah diubah maupun bocor. |
| Sekretaris mengirim setoran dengan `digital_amount != physical_amount` | Pada baris tabel `US-10`, selisih antara digital dan fisik diberi penanda kecil berwarna Soft Coral agar Guru PJ langsung waspada sebelum membuka detail (`US-11`). |
| Terdapat ratusan data riwayat setoran lintas minggu | Query memakai Yajra DataTables server-side AJAX (`US-27`) dan eager loading relasi agar beban query tetap ringan. |

---

## 9. Testing

Pengujian otomatis ditulis menggunakan PHPUnit (`tests/Feature/GuruPj/VerificationListTest.php`) dengan `RefreshDatabase`:

- [x] **Otorisasi peran:** Hanya `guru_pj` yang bisa mengakses `GET /guru-pj/verifikasi`; `siswa`, `sekretaris`, dan `kepala_sekolah` menerima `403`.
- [x] **Filter status, rombel, & tanggal:** Filter bekerja akurat dan pagination mempertahankan query string filter.
- [x] **Akurasi jumlah menunggu verifikasi:** Ringkasan menghitung tepat jumlah setoran berstatus `submitted`.
- [x] **Panel Rombel Belum Menyetor:**
  - Rombel dengan siswa aktif tanpa submission pada `monitor_date` muncul sebagai `not_started`.
  - Rombel dengan submission `draft` atau `revision_requested` muncul dengan status tersebut.
  - Rombel yang sudah `submitted` atau `verified` pada `monitor_date` **tidak** muncul di daftar belum menyetor.
  - Rombel tanpa siswa aktif tidak muncul di daftar pemantauan.
- [x] **Mark notification read:** Mengakses `/guru-pj/verifikasi?notification_id={uuid}` milik Guru PJ mengisi `read_at` pada notifikasi tersebut; UUID milik user lain diabaikan.
- [ ] **Manual UI Check:** Verifikasi tampilan `/guru-pj/verifikasi` pada desktop & mobile sesuai `docs/design.md`.

---

## 10. Deployment

1. Pastikan tiket prasyarat **`DB-01`**, **`US-01`**, **`US-02`**, dan **`US-04`** telah terpasang.
2. Build aset frontend dan bersihkan cache route/view:
   ```bash
   npm run build
   php artisan test --filter=VerificationListTest
   php artisan optimize:clear
   ```

---

## 11. Changelog & Catatan

- **2026-12-04 — Migrasi Daftar Setoran & Monitor Rombel ke Yajra DataTables (`US-27`):**
  - `VerificationController@index` melayani respons JSON Yajra DataTables untuk tabel setoran (`#verifikasi-table`, `?table=submissions`) maupun panel rombel belum menyetor (`#verifikasi-monitor-table`, `?table=monitor`), serta menyeragamkan pengiriman view dengan `compact(...)`.
- **2026-12-01 — Penyesuaian Kolom Rincian Dana & Fisik Gabungan Rombel:**
  - Memperbarui `resources/views/guru-pj/verifikasi/index.blade.php` dan `VerificationListTest.php` agar setiap baris menampilkan total digital per dana diikuti baris **Fisik Rombel** (`collection_submissions.physical_amount`) beserta penanda selisih terhadap total digital gabungan.

- **2026-11-29 — Implementasi & Verifikasi Selesai (`Done`):**
  - Membangun `App\Services\Funds\FundBalanceService` untuk menghitung saldo dana terverifikasi (`verified_amount` setoran `verified` dikurangi `total_amount` pengeluaran `approved`).
  - Membangun `App\Services\Collections\VerificationService` (`getStatusCounts()`, `getFilteredSubmissions()`, dan `getUnsubmittedRombelsForDate()`) serta `App\Http\Controllers\VerificationController@index` menggantikan placeholder `DashboardController@guruPj` pada rute `guru-pj.verifikasi.index`.
  - Membangun view `resources/views/guru-pj/verifikasi/index.blade.php` sesuai `docs/design.md` (3 kartu ringkasan *Tactile Notebook*, tab status editorial, filter rombel & rentang tanggal dengan `withQueryString()`, tabel setoran masuk, serta panel pemantauan rombel belum menyetor per Jumat terpilih).
  - Menulis `tests/Feature/GuruPj/VerificationListTest.php` (4 skenario); seluruh `php artisan test` lulus (`84 passed, 721 assertions`), `vendor/bin/pint` lulus, dan `npm run build` berhasil (`app-DOW4qC-g.js`, `app-Lywfgu6a.css`).

- **2026-11-26 — Pembuatan Tiket Lokal & Sinkronisasi ke Notion (`Not started`):**
  - Tiket `US-10` disusun bersama rangkaian tiket Dashboard Guru PJ (`US-10`, `US-11`, `US-16`, `US-18`) dan disinkronkan di lokal serta Project Board Notion **PagiBagi** ([US-10: Daftar Setoran & Pemantauan Rombel Belum Menyetor](https://app.notion.com/p/424269c75b5281f4892df104a8475952)).
  - Keputusan desain yang dikonfirmasi user: menyertakan panel **"Rombel Belum Menyetor pada Jumat Terpilih"** di halaman ini, sementara komponen lonceng notifikasi global tetap berada pada tiket `US-25`.

---

## 12. Definition of Done

- [x] Prasyarat `DB-01`, `US-01`, `US-02`, dan `US-04` sudah selesai dan berjalan normal.
- [x] `VerificationController@index`, `VerificationService::getUnsubmittedRombelsForDate()`, dan `FundBalanceService` selesai diimplementasi.
- [x] Route `GET /guru-pj/verifikasi` terdaftar menggantikan placeholder `DashboardController@guruPj`.
- [x] View `resources/views/guru-pj/verifikasi/index.blade.php` selesai dibangun sesuai `docs/design.md`.
- [x] Seluruh automated test pada `VerificationListTest` lulus 100% (`php artisan test`).
- [ ] Pengujian manual filter, panel rombel belum menyetor, dan tampilan desktop/mobile lulus tanpa error.
- [x] Dokumentasi tiket di Notion dan file lokal `docs/tickets/US-10-daftar-setoran-guru-pj.md` diperbarui sesuai implementasi aktual dan status diubah menjadi `Done` (`Start value: 100`, `End value: 100`).
