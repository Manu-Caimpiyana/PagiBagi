# US-04: Membuka Setoran Jumat

- **Kode User Story:** `US-04` (PRD Bagian E — Stories 2.a, Prioritas PRD: **Must**)
- **Status:** `Done`
- **Priority:** `High`
- **Progress:** `Start value: 100` / `End value: 100`
- **Notion Ticket:** [US-04: Membuka Setoran Jumat](https://app.notion.com/p/424269c75b5281aaa1f5fc3bc3f0a383)
- **Dependensi / Prasyarat:** [DB-01: Fondasi Database 11 Tabel ERD, Model Eloquent & Seeder Awal](DB-01-fondasi-database-erd-dan-seeder.md), [US-01: Masuk Sesuai Peran (Login, Logout & Proteksi Peran)](US-01-masuk-sesuai-peran.md), dan [US-02: Membuat dan Mengelola Akun Siswa dan Sekretaris](US-02-manajemen-akun-siswa-dan-sekretaris.md) harus selesai terlebih dahulu (tabel `collection_submissions`, `submission_fund_totals`, `funds`, `users`, `rombels`, middleware `isLoggedIn` & `role:sekretaris`, serta `layouts/app.blade.php`).
- **Acuan Desain:** `docs/design.md` (*Warm Editorial & Pastoral School*)
- **Acuan Arsitektur:** `docs/arsitektur-dan-struktur-folder.md` & `docs/erd_PagiBagi.md`

---

## 1. Objective

Membangun halaman utama **Dashboard Sekretaris** (`/sekretaris/setoran`) dan alur membuka lembar setoran mingguan hari Jumat (`collection_submissions`) agar sekretaris rombel dapat langsung menyiapkan atau melanjutkan `draft` setoran kelasnya secara konsisten, menggantikan placeholder `DashboardController@sekretaris` dari `US-01`.

**Cakupan Utama:**
- Menampilkan status setoran rombel untuk hari Jumat ini (`Belum Dibuat`, `Draft`, `Terkirim`, `Perlu Revisi`, `Terverifikasi`) beserta daftar riwayat setoran rombel pada halaman `/sekretaris/setoran`.
- Menegakkan aturan hari pelaksanaan: sekretaris **hanya dapat membuka atau membuat setoran baru tepat pada hari Jumat** (`Carbon::today()->isFriday()`). Di luar hari Jumat, halaman menampilkan informasi jadwal Jumat terdekat dan riwayat setoran tanpa tombol mulai setoran baru.
- Menyiapkan lembar setoran berstatus `draft` yang otomatis memuat seluruh **siswa aktif** pada rombel sekretaris (`role IN ('siswa', 'sekretaris')`, `is_active = true`, `deleted_at IS NULL`) dan menginisialisasi baris `submission_fund_totals` untuk seluruh dana utama berstatus `active` (`Infak Masjid` dan `Dana Pagi Berbagi`).
- Menjamin keunikan **satu setoran per rombel per tanggal** (`UNIQUE(rombel_id, collection_date)`): bila `draft` hari Jumat sudah ada, sistem langsung membuka kembali `draft` tersebut.
- Menyediakan kerangka halaman lembar setoran (`show.blade.php`) dalam mode **edit** untuk status `draft` dan mode **baca-saja (*read-only*)** untuk status `submitted` atau `verified`.

**Di Luar Cakupan US-04:**
- Pengisian nominal per siswa & autosave (dicakup di `US-05`), *Smart Cash Counter* (dicakup di `US-07`), pengiriman setoran (dicakup di `US-08`), serta alur revisi setoran (dicakup di `US-09`).
- Usulan pembukaan setoran pada tanggal selain Jumat oleh Guru PJ ditiadakan sesuai konfirmasi user. *(Catatan 2026-12-01: fitur Quick Fill & Bulk Fill pada `US-06` ditiadakan sesuai permintaan user.)*

---

## 2. Acceptance Criteria

- [x] Rute `GET /sekretaris/setoran` (`sekretaris.setoran.index`) menggantikan placeholder `DashboardController@sekretaris`, hanya dapat diakses oleh peran `sekretaris` (`middleware(['isLoggedIn', 'role:sekretaris'])`), dan peran lain mendapat **HTTP 403**.
- [x] Halaman dashboard menampilkan identitas rombel sekretaris (nama rombel, tahun ajaran, jumlah siswa aktif) beserta status setoran untuk Jumat ini (atau tanggal Jumat berikutnya jika hari ini bukan Jumat).
- [x] Pembukaan setoran baru (`POST /sekretaris/setoran/mulai`) **hanya diizinkan tepat pada hari Jumat** (`Carbon::today()->isFriday()`). Apabila diakses pada hari selain Jumat, tombol mulai tidak aktif/tidak ditampilkan dan request `POST` langsung ditolak oleh server dengan pesan error yang jelas.
- [x] Hanya ada maksimal **1 baris `collection_submissions` per `(rombel_id, collection_date)`**. Menekan *"Mulai Setoran"* saat `draft` hari Jumat tersebut sudah ada tidak membuat duplikat, melainkan langsung mengarahkan ke lembar `draft` yang sudah ada.
- [x] Saat setoran `draft` baru dibuat, sistem mengisi `submitted_by = auth()->id()`, `status = 'draft'`, `physical_form_handed_over = false`, `physical_amount = 0`, `cash_breakdown = null`, dan membuat baris awal `submission_fund_totals` (`digital_amount = 0`) untuk setiap dana dengan `funds.status = 'active'` dalam satu `DB::transaction`.
- [x] Lembar setoran (`GET /sekretaris/setoran/{submission}`) hanya menampilkan **siswa aktif** pada rombel milik sekretaris tersebut (`rombel_id = auth()->user()->rombel_id`, `role IN ('siswa', 'sekretaris')`, `is_active = true`, `deleted_at IS NULL`); siswa nonaktif dan akun terhapus lembut tidak pernah muncul.
- [x] Sekretaris hanya dapat membuka setoran milik **rombelnya sendiri**; mencoba mengakses `{submission}` milik rombel lain menghasilkan **HTTP 403**.
- [x] Setoran berstatus `submitted` atau `verified` ditampilkan dalam mode **baca-saja (*read-only*)** dan seluruh input/aksi pengubahan dinonaktifkan.
- [x] Apabila sekretaris belum memiliki `rombel_id` (kasus anomali data), halaman menampilkan pesan peringatan jelas agar menghubungi Guru PJ dan memblokir pembuatan setoran.
- [x] Seluruh tampilan mematuhi `docs/design.md` (latar `#FAF5EB`, kartu status bergaya *Tactile Notebook* border `#2C343C`, tabel riwayat editorial bergaris `#DDD5C7`, badge status sesuai token enum PRD, angka tanggal/nominal memakai `tabular-nums`).

---

## 3. Table

> **Catatan Dependensi:** Seluruh tabel berikut sudah tersedia dari tiket [DB-01](DB-01-fondasi-database-erd-dan-seeder.md). Tiket `US-04` **tidak memerlukan penambahan migrasi atau perubahan skema tabel** apa pun.

### 3.1. Tabel `collection_submissions` (Baca & Tulis Utama)

| Kolom | Tipe Data | Constraint | Penggunaan di US-04 |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | `PK`, AI | Parameter route `{submission}` |
| `rombel_id` | `bigint unsigned` | `FK -> rombels.id` (`RESTRICT`) | Diambil dari `auth()->user()->rombel_id` saat buat & otorisasi akses |
| `collection_date` | `date` | `NOT NULL` | Tanggal hari Jumat saat setoran dibuka (`Carbon::today()->toDateString()`) |
| `submitted_by` | `bigint unsigned` | `FK -> users.id` (`RESTRICT`) | Diisi `auth()->id()` saat `draft` dibuat |
| `status` | `enum` | `'draft'`, `'submitted'`, `'revision_requested'`, `'verified'` | Diisi `'draft'` saat baru dibuka; menentukan mode edit vs *read-only* |
| `physical_form_handed_over` | `boolean` | `DEFAULT false` | Diinisialisasi `false` |
| `physical_amount` | `bigint` | `DEFAULT 0` | Total uang fisik gabungan rombel (dipindahkan dari `submission_fund_totals` pada `2026-12-01`) |
| `cash_breakdown` | `json` | `NULLABLE` | Rincian 8 pecahan uang fisik gabungan rombel (diinisialisasi `null`) |
| `submitted_at` | `timestamp` | `NULLABLE` | Masih `NULL` di tahap `draft` |
| `verified_by` / `verified_at` / `verification_note` | `FK` / `timestamp` / `text` | `NULLABLE` | Ditampilkan pada info ringkas bila setoran berstatus `verified` atau `revision_requested` |

*Constraint komposit terkait:* `UNIQUE(rombel_id, collection_date)`.

### 3.2. Tabel `submission_fund_totals` (Inisialisasi & Baca)

| Kolom | Tipe Data | Constraint | Penggunaan di US-04 |
| :--- | :--- | :--- | :--- |
| `submission_id` | `bigint unsigned` | `FK -> collection_submissions.id` (`CASCADE`) | Relasi ke setoran yang dibuka |
| `fund_id` | `bigint unsigned` | `FK -> funds.id` (`RESTRICT`) | Setiap dana berstatus `active` saat draft dibuka |
| `digital_amount` | `bigint` | `DEFAULT 0` | Diinisialisasi `0` dan ditampilkan di ringkasan |
| `verified_amount` | `bigint` | `NULLABLE` | Ditampilkan jika status `verified` |

### 3.3. Tabel Pendukung (Baca Saja di US-04)

| Tabel | Kolom yang Dibaca | Tujuan di US-04 |
| :--- | :--- | :--- |
| `funds` | `id`, `code`, `name`, `type`, `status` | Mengambil dana berstatus `'active'` (`masjid`, `pagi_berbagi`) untuk kolom lembar setoran & inisialisasi `submission_fund_totals` |
| `users` | `id`, `nis`, `name`, `role`, `rombel_id`, `is_active`, `deleted_at` | Mengambil daftar siswa aktif rombel untuk lembar setoran |
| `rombels` | `id`, `name`, `academic_year`, `grade_level` | Menampilkan identitas kelas di header dashboard & lembar setoran |

---

## 4. Controller & Route

### 4.1. Pemisahan Lapisan Class (`app/`)

| Lapisan | Class | Tanggung Jawab |
| :--- | :--- | :--- |
| **Controller** | `App\Http\Controllers\CollectionSubmissionController` | Menangani request dashboard sekretaris (`index`), pembukaan/lanjutan draft Jumat (`start`), dan tampilan lembar setoran (`show`) lengkap dengan guard otorisasi rombel & hari Jumat. |
| **Service** | `App\Services\Collections\CollectionSubmissionService` | Menangani logika pembuatan atau pengambilan draft Jumat (`openTodayDraftForSecretary`) secara atomik dalam `DB::transaction`, inisialisasi `submission_fund_totals`, sinkronisasi dana aktif, serta memuat data matriks lembar setoran. |

### 4.2. Daftar Route (`routes/web.php`)

Seluruh rute berada di dalam grup `Route::prefix('sekretaris')->name('sekretaris.')->middleware(['isLoggedIn', 'role:sekretaris'])`. Rute statis `/setoran/mulai` diletakkan **sebelum** rute berparameter `/setoran/{submission}`.

| HTTP | URL | Named Route | Controller@Method | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/sekretaris/setoran` | `sekretaris.setoran.index` | `CollectionSubmissionController@index` | Dashboard sekretaris: status Jumat ini + riwayat setoran kelas (menggantikan placeholder `US-01`) |
| `POST` | `/sekretaris/setoran/mulai` | `sekretaris.setoran.start` | `CollectionSubmissionController@start` | Membuka/melanjutkan setoran `draft` hari Jumat untuk rombel sekretaris |
| `GET` | `/sekretaris/setoran/{submission}` | `sekretaris.setoran.show` | `CollectionSubmissionController@show` | Halaman lembar setoran rombel (mode edit untuk `draft`, *read-only* untuk `submitted`/`verified`) |

### 4.3. Aturan Bisnis & Validasi di `CollectionSubmissionController`

- **Pengecekan Hari Jumat:**
  - Menggunakan `Carbon::today()->isFriday()` (mengikuti timezone aplikasi `Asia/Jakarta`).
  - Pada `index`: kirim variabel `$isFriday`, `$todayDate`, `$nextFridayDate`, `$todaySubmission`, dan `$submissions` (paginated riwayat setoran rombel).
  - Pada `start`: jika `! Carbon::today()->isFriday()`, tolak request dan redirect ke `sekretaris.setoran.index` dengan flash error *"Setoran mingguan hanya dapat dibuka pada hari Jumat."*
- **Pengecekan Rombel & Duplikasi:**
  - Pastikan `$user->rombel_id` tidak `null`.
  - Di dalam `DB::transaction`: gunakan `CollectionSubmission::where('rombel_id', $rombelId)->whereDate('collection_date', $today)->lockForUpdate()->first()`.
  - Jika belum ada: buat `CollectionSubmission` berstatus `draft`.
  - Jika sudah ada dan berstatus `draft`: arahkan langsung ke `sekretaris.setoran.show`.
  - Jika sudah ada dan berstatus `submitted` / `verified` / `revision_requested`: arahkan ke `sekretaris.setoran.show` (dengan mode tampilan sesuai statusnya).
- **Otorisasi `show(CollectionSubmission $submission)`:**
  - Jika `$submission->rombel_id !== $request->user()->rombel_id`, panggil `abort(403, 'Anda tidak berwenang mengakses setoran rombel lain.')`.
  - Mode `$isEditable = $submission->status === 'draft'`.

---

## 5. View (Blade)

Seluruh halaman mewarisi `resources/views/layouts/app.blade.php` dan mematuhi **Design System `docs/design.md`**:

| File Blade | Elemen & Panduan Visual (`docs/design.md`) |
| :--- | :--- |
| `resources/views/sekretaris/setoran/index.blade.php` | Header seksi dengan eyebrow Morning Blue (`#4A80B0`) `DASHBOARD SEKRETARIS`, judul H2 *"Setoran Infak Mingguan Kelas {Nama Rombel}"*.<br/>**Kartu Utama Status Jumat (*Tactile Notebook* `#FFFFFF`, border `1.5px solid #2C343C`, `rounded-xl`, `shadow-[0_3px_0_#2C343C]`):**<br/>- Menampilkan tanggal Jumat target, jumlah siswa aktif rombel, status setoran (*Belum Dibuat*, *Draft*, *Terkirim*, *Perlu Revisi*, *Terverifikasi*) dengan badge warna sesuai `docs/design.md` Bagian 6.3.<br/>- Jika **hari Jumat** dan belum ada/masih `draft`: tombol pill Terracotta (`#E87B5A`) **"Mulai Setoran Jumat Ini →"** atau **"Lanjutkan Draft →"**.<br/>- Jika **hari Jumat** dan sudah `submitted`/`verified`: tombol pill Charcoal Navy (`#232F3A`) **"Lihat Detail Setoran →"**.<br/>- Jika **bukan hari Jumat**: banner info Soft Sky Blue (`#E7F1FC`) *"Pembukaan setoran baru hanya tersedia pada hari Jumat. Jadwal berikutnya: Jumat, {tanggal}."*<br/>**Tabel Editorial Yajra DataTables Riwayat Setoran Kelas (`#sekretaris-setoran-history-table`)** (garis horizontal `#DDD5C7`, server-side AJAX sejak `US-27`): `TANGGAL JUMAT`, `STATUS` (badge), `TOTAL DIGITAL` (`tabular-nums`), `TOTAL FISIK` (`tabular-nums`), `TERVERIFIKASI` (`tabular-nums`), dan tautan `Buka`. |
| `resources/views/sekretaris/setoran/show.blade.php` | Header lembar setoran: tombol kembali ke daftar, nama rombel, tanggal Jumat (`tabular-nums`), dan badge status (`Draft` / `Terkirim` / `Terverifikasi`).<br/>Jika status `submitted` atau `verified`: tampilkan banner info *read-only* (bahwa data terkunci dan tidak dapat diubah).<br/>Ringkasan kartu mini total per dana (`Infak Masjid`, `Dana Pagi Berbagi`) dan **Total Setoran Rombel** menggunakan `tabular-nums`.<br/>Slot terstruktur untuk komponen pada tiket berikutnya: tabel matriks input siswa x dana (`US-05` — **tetap non-DataTables Vanilla JS**) dan panel `Smart Cash Counter` (`US-07`). |

---

## 6. Flow

```mermaid
flowchart TD
    A["Sekretaris login & masuk ke /sekretaris/setoran"] --> B["Cek rombel_id milik sekretaris"]
    B -- "Kosong" --> ERR["Tampilkan peringatan hubungi Guru PJ"]
    B -- "Ada" --> C{"Apakah hari ini Jumat?"}
    C -- "Tidak" --> D["Tampilkan info jadwal Jumat berikutnya & riwayat setoran saja"]
    C -- "Ya" --> E{"Setoran hari ini sudah ada di DB?"}
    E -- "Belum" --> F["Tampilkan kartu status 'Belum Dibuat' & tombol 'Mulai Setoran'"]
    F --> G["Klik Mulai Setoran -> POST /sekretaris/setoran/mulai"]
    G --> H["DB::transaction: buat collection_submissions (draft) + init submission_fund_totals untuk semua dana active"]
    H --> I["Redirect ke GET /sekretaris/setoran/{submission}"]
    E -- "Ada (draft)" --> J["Tampilkan tombol 'Lanjutkan Draft' -> buka halaman lembar setoran"]
    E -- "Ada (submitted / verified)" --> K["Tampilkan tombol 'Lihat Detail' -> buka mode read-only"]
```

---

## 7. Code / Example

### 7.1. Service Pembuka Draft Jumat (`app/Services/Collections/CollectionSubmissionService.php`)

```php
<?php

namespace App\Services\Collections;

use App\Models\CollectionSubmission;
use App\Models\Fund;
use App\Models\SubmissionFundTotal;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CollectionSubmissionService
{
    public function openTodayDraftForSecretary(User $secretary): CollectionSubmission
    {
        $today = Carbon::today()->toDateString();

        return DB::transaction(function () use ($secretary, $today): CollectionSubmission {
            $submission = CollectionSubmission::query()
                ->where('rombel_id', $secretary->rombel_id)
                ->whereDate('collection_date', $today)
                ->lockForUpdate()
                ->first();

            if (! $submission) {
                $submission = CollectionSubmission::create([
                    'rombel_id' => $secretary->rombel_id,
                    'collection_date' => $today,
                    'submitted_by' => $secretary->id,
                    'status' => 'draft',
                    'physical_form_handed_over' => false,
                ]);
            }

            if ($submission->status === 'draft') {
                $activeFundIds = Fund::query()
                    ->where('status', 'active')
                    ->pluck('id');

                foreach ($activeFundIds as $fundId) {
                    SubmissionFundTotal::firstOrCreate(
                        [
                            'submission_id' => $submission->id,
                            'fund_id' => $fundId,
                        ],
                        [
                            'digital_amount' => 0,
                        ]
                    );
                }
            }

            return $submission;
        });
    }
}
```

### 7.2. Query Siswa Aktif Rombel & Guard Controller (`CollectionSubmissionController.php`)

```php
public function start(Request $request): RedirectResponse
{
    $user = $request->user();

    if (! $user->rombel_id) {
        return redirect()->route('sekretaris.setoran.index')
            ->with('error', 'Akun Anda belum terhubung ke rombel mana pun. Hubungi Guru PJ.');
    }

    if (! Carbon::today()->isFriday()) {
        return redirect()->route('sekretaris.setoran.index')
            ->with('error', 'Setoran mingguan hanya dapat dibuka pada hari Jumat.');
    }

    $submission = $this->collectionService->openTodayDraftForSecretary($user);

    return redirect()->route('sekretaris.setoran.show', $submission);
}

public function show(Request $request, CollectionSubmission $submission): View
{
    if ($submission->rombel_id !== $request->user()->rombel_id) {
        abort(403, 'Anda tidak memiliki izin untuk mengakses setoran rombel lain.');
    }

    $students = User::query()
        ->where('rombel_id', $submission->rombel_id)
        ->whereIn('role', ['siswa', 'sekretaris'])
        ->where('is_active', true)
        ->orderBy('name')
        ->get();

    // ... muat dana aktif & ringkasan total untuk view
    return view('sekretaris.setoran.show', compact('submission', 'students'));
}
```

---

## 8. Edge Cases

| Skenario Edge Case | Perilaku Sistem yang Diharapkan |
| :--- | :--- |
| Sekretaris membuka `/sekretaris/setoran` atau mengirim `POST /sekretaris/setoran/mulai` pada hari Senin–Kamis atau Sabtu–Minggu | Dashboard menampilkan jadwal Jumat berikutnya dan riwayat setoran saja; endpoint `POST /mulai` menolak dengan pesan error berbahasa Indonesia dan tidak membuat record di DB. |
| Sekretaris menekan tombol *"Mulai Setoran"* dua kali (double-click atau 2 tab) pada hari Jumat yang sama | `lockForUpdate()` di dalam `DB::transaction` + constraint `UNIQUE(rombel_id, collection_date)` mencegah duplikasi; kedua request tetap mengarah ke 1 `submission` yang sama. |
| Ada dana aktif baru yang belum tercatat pada `submission_fund_totals` setelah `draft` dibuka di pagi hari, lalu sekretaris membuka ulang `draft` tersebut | `openTodayDraftForSecretary()` (atau sinkronisasi saat `show` pada `draft`) memastikan `submission_fund_totals` diinisialisasi untuk dana aktif tersebut tanpa mengganggu input dana yang sudah tersimpan. |
| Siswa baru ditambahkan atau dinonaktifkan oleh Guru PJ saat `draft` masih berlangsung | Karena daftar siswa dimuat dinamis dari `users` aktif di rombel pada `draft`, siswa baru langsung tampil dan siswa yang baru dinonaktifkan tidak muncul lagi di lembar `draft`. |
| Sekretaris mencoba mengakses `/sekretaris/setoran/{id_milik_rombel_lain}` | Controller mengembalikan **HTTP 403** (merender `errors/403.blade.php`). |
| Guru PJ memindahkan sekretaris ke rombel baru setelah sekretaris sempat membuka setoran rombel lama | Karena pindah rombel otomatis mencabut peran sekretaris (sesuai `US-02`), akses ke `/sekretaris/*` langsung dicegat `403` oleh middleware `role:sekretaris`. |
| Setoran hari Jumat sudah berstatus `submitted` atau `verified` | Halaman `show` tampil dalam mode *read-only*; tidak ada form input atau tombol ubah yang aktif. |

---

## 9. Testing

Pengujian otomatis ditulis menggunakan PHPUnit (`tests/Feature/Sekretaris/OpenWeeklySubmissionTest.php`) dengan `RefreshDatabase` dan manipulasi waktu `Carbon::setTestNow(...)` (lulus 6 test baru; total keseluruhan **56 passed, 478 assertions**):

- [x] **Otorisasi peran & rombel:** Hanya `sekretaris` yang dapat mengakses `/sekretaris/setoran*` (`siswa`, `guru_pj`, `kepala_sekolah` mendapat `403`); membuka `{submission}` milik rombel lain mendapat `403`.
- [x] **Validasi khusus hari Jumat:**
  - Ketika `Carbon::setTestNow('2026-11-26')` (Kamis), `POST /sekretaris/setoran/mulai` ditolak dan tidak ada record terbuat di `collection_submissions`.
  - Ketika `Carbon::setTestNow('2026-11-27')` (Jumat), `POST /sekretaris/setoran/mulai` membuat tepat 1 `CollectionSubmission` berstatus `draft` dengan `collection_date = 2026-11-27` dan menginisialisasi `submission_fund_totals` untuk seluruh dana `active`.
- [x] **Idempotensi draft Jumat:** Memanggil `POST /sekretaris/setoran/mulai` dua kali pada hari Jumat yang sama tetap menghasilkan tepat 1 baris `collection_submissions` dan mengarah ke `submission` yang sama.
- [x] **Filter siswa aktif rombel:** Lembar setoran hanya memuat siswa `is_active = true` dan `deleted_at IS NULL` dari `rombel_id` sekretaris; siswa nonaktif, soft-deleted, dan siswa rombel lain tidak muncul.
- [x] **Mode read-only untuk status `submitted` dan `verified`:** Variabel/tampilan menandakan `$isEditable === false`.
- [x] **Verifikasi build & gaya kode:** `npm run build` dan `vendor/bin/pint --test` lulus 100%.

---

## 10. Deployment

1. Pastikan tiket prasyarat **`DB-01`**, **`US-01`**, dan **`US-02`** telah terpasang dan migrasi berjalan di MySQL.
2. Pastikan `APP_TIMEZONE=Asia/Jakarta` (atau sesuai zona waktu sekolah) di `.env` agar deteksi `Carbon::today()->isFriday()` akurat.
3. Build aset frontend dan jalankan test suite:
   ```bash
   npm run build
   php artisan test --filter=OpenWeeklySubmissionTest
   php artisan optimize:clear
   ```

---

## 11. Changelog & Catatan

- **2026-11-26 — Pembuatan Tiket Lokal & Sinkronisasi ke Notion (`Not started`):**
  - Tiket `US-04` dibuat di repositori lokal (`docs/tickets/US-04-membuka-setoran-jumat.md`) dan disinkronkan ke Project Board Notion **PagiBagi** ([US-04: Membuka Setoran Jumat](https://app.notion.com/p/424269c75b5281aaa1f5fc3bc3f0a383)).
  - Keputusan desain yang dikonfirmasi user: sekretaris **hanya dapat membuka setoran tepat pada hari Jumat** (hari selain Jumat hanya menampilkan jadwal & riwayat setoran; usulan pembukaan tanggal non-Jumat oleh Guru PJ ditiadakan).
- **2026-12-04 — Migrasi Tabel Riwayat Setoran ke Yajra DataTables (`US-27`) & Sinkronisasi Skema:**
  - Tabel riwayat setoran pada `sekretaris/setoran/index.blade.php` (`#sekretaris-setoran-history-table`) dimigrasikan ke Yajra DataTables server-side AJAX (`US-27`), sementara lembar input setoran `show.blade.php` sengaja dipertahankan non-DataTables.
  - Menyinkronkan dokumentasi skema `physical_amount` & `cash_breakdown` yang berada di `collection_submissions` (migrasi `2026_12_01_000002`) serta penyeragaman `compact(...)` di controller.
- **2026-11-29 — Implementasi Penuh & Penyelesaian Tiket (`Done`):**
  - Mengimplementasi `CollectionSubmissionService`, `CollectionSubmissionController` (`index`, `start`, `show`), dan 3 rute `/sekretaris/setoran*` di `routes/web.php` menggantikan placeholder `DashboardController@sekretaris`.
  - Menetapkan default timezone `Asia/Jakarta` di `config/app.php` dan `.env` agar deteksi `Carbon::today()->isFriday()` akurat.
  - Membangun `resources/views/sekretaris/setoran/index.blade.php` dan `show.blade.php` sesuai `docs/design.md`.
  - Menulis `tests/Feature/Sekretaris/OpenWeeklySubmissionTest.php` (6 test) dan memverifikasi seluruh suite (`php artisan test`: **56 passed, 478 assertions**), `npm run build`, serta `vendor/bin/pint --test` lulus 100%. Status diperbarui menjadi `Done`.

---

## 12. Definition of Done

- [x] Prasyarat `DB-01`, `US-01`, dan `US-02` sudah selesai dan berjalan normal.
- [x] `CollectionSubmissionController` (`index`, `start`, `show`) dan `CollectionSubmissionService` selesai diimplementasi.
- [x] Route `/sekretaris/setoran`, `/sekretaris/setoran/mulai`, dan `/sekretaris/setoran/{submission}` terdaftar di `routes/web.php` menggantikan placeholder `DashboardController@sekretaris`.
- [x] View `resources/views/sekretaris/setoran/index.blade.php` dan `show.blade.php` selesai dibangun sesuai `docs/design.md`.
- [x] Seluruh automated test pada `OpenWeeklySubmissionTest` lulus 100% (`php artisan test`: 56 passed, 478 assertions).
- [x] Build frontend (`npm run build`) dan cek gaya kode (`vendor/bin/pint --test`) lulus tanpa error.
- [x] Dokumentasi tiket di Notion dan file lokal `docs/tickets/US-04-membuka-setoran-jumat.md` diperbarui sesuai implementasi aktual dan status diubah menjadi `Done` (`Start value: 100`, `End value: 100`).
