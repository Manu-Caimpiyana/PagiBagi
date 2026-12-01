# US-26: Mode Testing Setoran Non-Jumat untuk Sekretaris

- **Kode User Story:** `US-26` (Fitur Pendukung Pengujian — Mode Testing Setoran Non-Jumat)
- **Status:** `Done`
- **Priority:** `Medium`
- **Progress:** `Start value: 0` / `End value: 100`
- **Notion Ticket:** [US-26: Mode Testing Setoran Non-Jumat untuk Sekretaris](https://app.notion.com/p/429269c75b528172a50de3e6b4a441ca?pvs=204)
- **Dependensi / Prasyarat:** [US-04: Membuka Setoran Jumat](US-04-membuka-setoran-jumat.md), [US-05](US-05-menginput-infak-per-siswa.md), [US-07](US-07-smart-cash-counter.md), [US-08](US-08-mengirim-setoran-ke-guru-pj.md), dan [US-10](US-10-daftar-setoran-guru-pj.md).
- **Acuan Desain:** `docs/design.md` (*Warm Editorial & Pastoral School*)
- **Acuan Arsitektur:** `docs/arsitektur-dan-struktur-folder.md` & `docs/erd_PagiBagi.md`

---

## 1. Objective

Menyediakan **Mode Testing** berbasis konfigurasi (`PAGIBAGI_ALLOW_NON_FRIDAY_SUBMISSION`) agar peran `sekretaris` dapat membuka lembar setoran baru (`draft`), mengisi nominal infak siswa (`US-05`, `US-07`), dan mengirimkan laporan setoran (`US-08`) meskipun hari ini **bukan hari Jumat** untuk keperluan pengujian (*testing*), tanpa mengubah perilaku baku produksi ketika mode testing nonaktif.

---

## 2. Acceptance Criteria

- [x] Tersedia konfigurasi `pagibagi.testing.allow_non_friday_submission` di `config/pagibagi.php` yang membaca `env('PAGIBAGI_ALLOW_NON_FRIDAY_SUBMISSION', false)` (default `false`).
- [x] Saat `allow_non_friday_submission = false` (default produksi/PHPUnit), pembukaan setoran baru pada hari selain Jumat tetap ditolak seperti aturan `US-04`.
- [x] Saat `allow_non_friday_submission = true` pada hari selain Jumat, sekretaris dapat membuka, mengisi, dan mengirim setoran baru untuk tanggal hari ini (`Carbon::today()`).
- [x] Dashboard sekretaris menampilkan badge **Mode Testing** dan banner informasi `#sekretaris-setoran-testing-notice` sesuai palet `docs/design.md` (`#E7F1FC` / `#B9D4F1` / `#346392`) agar tester menyadari bahwa setoran dibuka di luar hari Jumat.
- [x] `VerificationController@index` menyesuaikan `$defaultMonitorDate` ke tanggal hari ini saat mode testing aktif agar Guru PJ dapat langsung memantau setoran hari ini.
- [x] Pengujian otomatis mencakup skenario non-Jumat dengan mode testing aktif maupun nonaktif, dan seluruh test suite terkait lulus.

---

## 3. Table

Tidak ada perubahan skema database atau migrasi baru. Setoran yang dibuka dalam mode testing tetap disimpan di tabel `collection_submissions` dengan `collection_date` bernilai tanggal hari ini (`Carbon::today()->toDateString()`).

---

## 4. Controller & Route

Tidak ada penambahan route baru; menggunakan route eksisting `sekretaris.setoran.index`, `sekretaris.setoran.start`, dan `guru-pj.verifikasi.index`.

- **`App\Http\Controllers\CollectionSubmissionController`:**
  - Menambahkan helper `isNonFridayTestingEnabled()` dan `canOpenSubmissionToday(Carbon $today)` yang memeriksa `$today->isFriday() || (bool) config('pagibagi.testing.allow_non_friday_submission', false)`.
  - Pada `index()`: menghitung `$isFriday`, `$isTestingBypass`, dan `$canOpenToday`, lalu memuat `$todaySubmission` saat `$canOpenToday` bernilai `true`.
  - Pada `start()`: mengganti pengecekan `! Carbon::today()->isFriday()` menjadi `! $this->canOpenSubmissionToday(Carbon::today())`.
- **`App\Http\Controllers\VerificationController`:**
  - Pada `index()`: `$defaultMonitorDate` menggunakan `$today->toDateString()` apabila `$today->isFriday()` atau `config('pagibagi.testing.allow_non_friday_submission')` bernilai `true`.

---

## 5. View (Blade)

- **`resources/views/sekretaris/setoran/index.blade.php`:**
  - Hero action dan tombol mulai setoran menggunakan `$canOpenToday` dengan label `+ Mulai Setoran Hari Ini (Testing)` / `Mulai Setoran Hari Ini` saat `$isTestingBypass` aktif.
  - Header kartu status menampilkan eyebrow `MODE TESTING — SETORAN HARI INI`, tanggal hari ini (`$todayDate->translatedFormat('l, d F Y')`), dan badge pill `Mode Testing` (`#E7F1FC` / `#B9D4F1` / `#346392`).
  - Banner `#sekretaris-setoran-testing-notice` mengingatkan bahwa mode testing sedang aktif melalui `PAGIBAGI_ALLOW_NON_FRIDAY_SUBMISSION=true`.

---

## 6. Flow

```mermaid
flowchart TD
    A["Sekretaris buka /sekretaris/setoran"] --> B{"Hari ini Jumat?"}
    B -- "Ya" --> C["Alur normal US-04 (Jumat)"]
    B -- "Tidak" --> D{"config pagibagi.testing.allow_non_friday_submission == true?"}
    D -- "False (Default)" --> E["Tampilkan notice non-Jumat & blokir POST /mulai"]
    D -- "True (Mode Testing)" --> F["Tampilkan badge & banner Mode Testing Aktif"]
    F --> G["Izinkan Mulai Setoran Hari Ini -> Draft -> Input -> Smart Cash Counter -> Kirim ke Guru PJ"]
```

---

## 7. Code / Example

```php
// config/pagibagi.php
'testing' => [
    'allow_non_friday_submission' => filter_var(
        env('PAGIBAGI_ALLOW_NON_FRIDAY_SUBMISSION', false),
        FILTER_VALIDATE_BOOLEAN
    ),
],
```

---

## 8. Edge Cases

- **Default Produksi Aman:** Nilai default di `config/pagibagi.php` dan `.env.example` adalah `false` sehingga tidak akan aktif secara tidak sengaja di produksi.
- **Isolasi PHPUnit:** `phpunit.xml` secara eksplisit menetapkan `<env name="PAGIBAGI_ALLOW_NON_FRIDAY_SUBMISSION" value="false"/>` agar test default tetap menguji pemblokiran non-Jumat meskipun `.env` lokal bernilai `true`.
- **Uniqueness Constraint:** Tetap tunduk pada `UNIQUE(rombel_id, collection_date)` untuk tanggal hari ini.

---

## 9. Testing

- Ditambahkan test `test_testing_mode_allows_opening_and_inputting_submission_on_non_friday` di `tests/Feature/Sekretaris/OpenWeeklySubmissionTest.php`.
- Eksekusi `php artisan test tests/Feature/Sekretaris tests/Feature/GuruPj/VerificationListTest.php`: **35 passed (298 assertions)**.

---

## 10. Deployment

- Untuk mengaktifkan mode testing di lingkungan lokal/staging, set `PAGIBAGI_ALLOW_NON_FRIDAY_SUBMISSION=true` di `.env` (lalu jalankan `php artisan config:clear` jika config di-cache).
- Untuk menonaktifkan kembali (produksi), set `PAGIBAGI_ALLOW_NON_FRIDAY_SUBMISSION=false` atau hapus variabel tersebut dari `.env`.

---

## 11. Changelog & Catatan

- 2026-12-01: Implementasi awal `US-26` selesai dan terverifikasi via PHPUnit.

---

## 12. Definition of Done

- [x] Konfigurasi `pagibagi.testing.allow_non_friday_submission` tersedia dan terdokumentasi di `.env.example`.
- [x] Controller dan Blade view sekretaris mendukung mode testing dengan indikator visual sesuai `docs/design.md`.
- [x] Pengujian otomatis lulus tanpa regresi (`35 passed`).
- [x] Dokumentasi Notion dan `docs/tickets/US-26-mode-testing-setoran-non-jumat.md` diperbarui.
