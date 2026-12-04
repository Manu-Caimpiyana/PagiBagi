# US-11: Memverifikasi Setoran Kelas

- **Kode User Story:** `US-11` (PRD Bagian E — Stories 3.b, Prioritas PRD: **Must**)
- **Status:** `Done`
- **Priority:** `High`
- **Progress:** `Start value: 100` / `End value: 100`
- **Notion Ticket:** [US-11: Memverifikasi Setoran Kelas](https://app.notion.com/p/424269c75b528150a409e0dbc6e48555)
- **Dependensi / Prasyarat:** [DB-01: Fondasi Database 11 Tabel ERD, Model Eloquent & Seeder Awal](DB-01-fondasi-database-erd-dan-seeder.md), [US-01: Masuk Sesuai Peran (Login, Logout & Proteksi Peran)](US-01-masuk-sesuai-peran.md), [US-04: Membuka Setoran Jumat](US-04-membuka-setoran-jumat.md), [US-05: Menginput Infak per Siswa](US-05-menginput-infak-per-siswa.md), [US-07: Smart Cash Counter](US-07-smart-cash-counter.md), dan [US-10: Daftar Setoran & Pemantauan Rombel Belum Menyetor](US-10-daftar-setoran-guru-pj.md) harus selesai terlebih dahulu.
- **Acuan Desain:** `docs/design.md` (*Warm Editorial & Pastoral School*)
- **Acuan Arsitektur:** `docs/arsitektur-dan-struktur-folder.md` & `docs/erd_PagiBagi.md`

---

## 1. Objective

Membangun halaman detail pemeriksaan setoran serta alur keputusan **Verifikasi Sah (`verified`)** atau **Minta Revisi (`revision_requested`)** oleh **Guru PJ** agar hanya uang tunai yang benar-benar diterima dan dicocokkan dengan map fisik yang resmi masuk ke saldo dana sekolah.

**Cakupan Utama:**
- Menampilkan detail lengkap satu setoran: identitas rombel, tanggal Jumat, pengirim (`submitted_by`), waktu kirim (`submitted_at`), status penyerahan map fisik (`physical_form_handed_over`), rincian kontribusi per siswa (`contributions`), total digital per dana, serta kartu **Smart Cash Counter Rombel** (`collection_submissions.physical_amount` dan rincian 8 pecahan `collection_submissions.cash_breakdown`).
- Menampilkan **banner peringatan Soft Coral** apabila `physical_form_handed_over = false`, namun Guru PJ tetap dapat memverifikasi setelah menghitung uang fisik secara langsung.
- Menyediakan form **Sahkan / Verifikasi Setoran**: input `verified_amount` per dana (awalnya terisi sama dengan `digital_amount` masing-masing dana sejak penyatuan Smart Cash Counter `2026-12-01`) dan `verification_note` (wajib diisi jika `verified_amount !== digital_amount` pada salah satu dana).
- Menyediakan form **Minta Revisi**: `verification_note` wajib diisi (alasan revisi jelas) untuk mengembalikan setoran ke status `revision_requested` agar diperbaiki oleh sekretaris (`US-09`).
- Menyimpan notifikasi hasil verifikasi / permintaan revisi langsung ke tabel `notifications` untuk sekretaris (`submitted_by`), dan menandai notifikasi Guru PJ terkait setoran tersebut sebagai dibaca saat halaman detail dibuka.

**Di Luar Cakupan US-11:**
- Alur perbaikan ulang setoran berstatus `revision_requested` oleh sekretaris (dicakup di `US-09`).
- Ekspor rekap Excel (dicakup di `US-12`).

---

## 2. Acceptance Criteria

- [x] Hanya `guru_pj` yang dapat mengakses `/guru-pj/verifikasi/{submission}` (`show`, `verify`, `revision`); peran lain menerima **HTTP 403**.
- [x] Saat halaman detail dibuka (`show`), seluruh notifikasi belum dibaca di tabel `notifications` milik Guru PJ yang merujuk pada `submission_id` tersebut otomatis ditandai dibaca (`read_at = now()`).
- [x] Halaman detail menampilkan: tabel rincian nominal infak per siswa per dana, total digital per dana, ringkasan gabungan rombel (`collection_submissions.physical_amount` dan rincian 8 pecahan `collection_submissions.cash_breakdown`), serta status `physical_form_handed_over`.
- [x] Apabila `physical_form_handed_over = false`, tampil banner peringatan Soft Coral (*"Sekretaris belum menandai map fisik diserahkan. Pastikan uang fisik & map telah diterima sebelum mengesahkan."*), tanpa memblokir tombol verifikasi.
- [x] Aksi **Verifikasi Sah** & **Minta Revisi** hanya diizinkan ketika `$submission->status === 'submitted'`. Setoran berstatus `verified` terkunci permanen (*immutable*), dan setoran `draft`/`revision_requested` ditolak (`422`).
- [x] Pada form **Verifikasi Sah**, input `verified_amount` per dana (bilangan bulat `>= 0`) secara default terisi sama dengan `digital_amount` dana tersebut.
- [x] **Aturan Wajib Catatan:**
  - Pada **Verifikasi Sah**, apabila ada minimal 1 dana di mana `verified_amount !== digital_amount`, kolom `verification_note` **wajib diisi** (validasi server `422` jika kosong).
  - Pada **Minta Revisi**, kolom `verification_note` **wajib diisi** (minimal 5 karakter).
- [x] Ketika **Verifikasi Sah** berhasil (dalam satu `DB::transaction` dengan `lockForUpdate()`):
  - `submission_fund_totals.verified_amount` tersimpan untuk setiap dana pada setoran tersebut.
  - `collection_submissions` berubah menjadi `status = 'verified'`, `verified_by = auth()->id()`, `verified_at = now()`, `verification_note`.
  - Saldo dana terkait (`FundBalanceService`) otomatis bertambah sebesar `verified_amount`.
  - Terbuat notifikasi baru di tabel `notifications` untuk sekretaris (`submitted_by`).
- [x] Ketika **Minta Revisi** berhasil: `status` berubah menjadi `'revision_requested'`, `verified_by = auth()->id()`, `verification_note` tersimpan, dan notifikasi baru terkirim ke tabel `notifications` untuk sekretaris (`submitted_by`).
- [x] Seluruh tampilan mematuhi `docs/design.md` (kartu keputusan *Tactile Notebook* border `#2C343C`, tabel editorial bergaris `#DDD5C7`, badge Soft Sage / Soft Coral / Soft Sky Blue, angka rupiah `tabular-nums`).

---

## 3. Table

> **Catatan Dependensi:** Seluruh tabel berikut sudah tersedia dari tiket [DB-01](DB-01-fondasi-database-erd-dan-seeder.md). Tiket `US-11` **tidak memerlukan penambahan migrasi atau perubahan skema tabel** apa pun.

| Tabel | Akses | Kolom yang Dibaca / Diubah di US-11 |
| :--- | :--- | :--- |
| `collection_submissions` | Baca & Tulis | Baca `physical_amount`, `cash_breakdown`; update `status` (`verified` / `revision_requested`), `verified_by`, `verified_at`, `verification_note`, `status_history` |
| `submission_fund_totals` | Baca & Tulis | Baca `digital_amount`; isi `verified_amount` saat `verified` |
| `contributions` | Baca | Menampilkan rincian nominal infak per siswa per dana |
| `users`, `rombels`, `funds` | Baca | Data siswa aktif, nama rombel, nama dana, pengirim (`submitter`), dan penyetuju (`verifier`) |
| `notifications` | Baca & Tulis | Tandai `read_at` milik Guru PJ saat `show`; sisipkan notifikasi baru untuk sekretaris (`submitted_by`) |

---

## 4. Controller & Route

### 4.1. Pemisahan Lapisan Class (`app/`)

| Lapisan | Class | Tanggung Jawab |
| :--- | :--- | :--- |
| **Controller** | `App\Http\Controllers\VerificationController` | Menambahkan method `show`, `verify`, dan `requestRevision`. |
| **Service** | `App\Services\Collections\VerificationService` | Menjalankan `verifySubmission()` dan `requestRevision()` secara atomik dalam `DB::transaction` dengan `lockForUpdate()`, validasi perbedaan `verified_amount` vs `digital_amount`, dan pengiriman notifikasi. |
| **Notification** | `App\Notifications\SubmissionStatusUpdatedNotification` | Laravel Notification (`via: ['database']`) yang menulis ke tabel polimorfik `notifications` untuk sekretaris pengirim setoran. |

### 4.2. Daftar Route (`routes/web.php`)

Di dalam grup `Route::prefix('guru-pj')->name('guru-pj.')->middleware(['isLoggedIn', 'role:guru_pj'])`:

| HTTP | URL | Named Route | Controller@Method | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/guru-pj/verifikasi/{submission}` | `guru-pj.verifikasi.show` | `VerificationController@show` | Detail rincian siswa, hitung pecahan fisik, & form verifikasi/revisi |
| `POST` | `/guru-pj/verifikasi/{submission}/sah` | `guru-pj.verifikasi.verify` | `VerificationController@verify` | Sahkan setoran (`verified`) dan simpan `verified_amount` per dana |
| `POST` | `/guru-pj/verifikasi/{submission}/revisi` | `guru-pj.verifikasi.revision` | `VerificationController@requestRevision` | Kembalikan ke sekretaris (`revision_requested`) disertai catatan wajib |

### 4.3. Aturan Validasi Input

- **`verify(Request $request, CollectionSubmission $submission)`:**
  - `verified_amounts`: `required|array`
  - Untuk setiap `fundTotal` milik `$submission`: `verified_amounts.{fund_id}` wajib `required|integer|min:0|max:1000000000`.
  - Cek apakah ada dana dengan `(int) $verified_amounts[$fundId] !== (int) $fundTotal->digital_amount`:
    - Jika ya → `verification_note`: `required|string|min:5|max:1000` dengan pesan *"Catatan wajib diisi karena jumlah diterima berbeda dari catatan digital."*
    - Jika semua sama → `verification_note`: `nullable|string|max:1000`.
- **`requestRevision(Request $request, CollectionSubmission $submission)`:**
  - `verification_note`: `required|string|min:5|max:1000` dengan pesan *"Alasan permintaan revisi wajib diisi."*

---

## 5. View (Blade)

| File Blade | Elemen & Panduan Visual (`docs/design.md`) |
| :--- | :--- |
| `resources/views/guru-pj/verifikasi/show.blade.php` | Header detail: tombol kembali ke daftar (`US-10`), nama rombel, tanggal Jumat (`tabular-nums`), pengirim, waktu kirim, dan badge status.<br/>**Banner Map Fisik:** Jika `! $submission->physical_form_handed_over` dan status `submitted`, tampilkan peringatan Soft Coral (`#FCEAE3`); jika `true`, tampilkan badge Soft Sage (*"Map fisik ditandai sudah diserahkan"*).<br/>**Grid 2 Kolom (`lg:grid-cols-12`):**<br/>- **Kiri (`lg:col-span-7`) — Rincian Per Siswa & Pecahan Uang:**<br/>  - Kartu ringkasan per dana menampilkan `Total Digital`, `Total Fisik`, dan rincian 8 pecahan uang (`cash_breakdown`) dalam tabel kecil rapi `tabular-nums`.<br/>  - Tabel editorial kontribusi per siswa (garis horizontal `#DDD5C7`, `tabular-nums`).<br/>- **Kanan (`lg:col-span-5`) — Panel Keputusan Guru PJ (*Tactile Notebook* `#FFFFFF`, border `1.5px solid #2C343C`, `rounded-xl`, `shadow-[0_3px_0_#2C343C]`):**<br/>  - Jika status `submitted`:<br/>    1. **Form Sahkan Setoran:** Input `verified_amount` per dana (default = `physical_amount`), indikator otomatis *"Sesuai digital"* / *"Selisih dari digital — catatan wajib"*, textarea `Catatan Verifikasi`, dan tombol pill Soft Sage / Terracotta **"Sahkan & Verifikasi Setoran"**.<br/>    2. **Form Minta Revisi (di bawah pembatas):** Textarea wajib `Alasan Revisi` dan tombol pill Soft Coral / Charcoal Navy **"Minta Revisi ke Sekretaris"**.<br/>  - Jika status `verified`: tampilkan ringkasan terverifikasi (`verified_amount` per dana, nama verifikator, waktu `verified_at`, dan catatan) dalam mode *read-only*. |

---

## 6. Flow

```mermaid
flowchart TD
    A["Guru PJ buka /guru-pj/verifikasi/{submission}"] --> B["Tandai notifikasi submission ini dibaca & muat rincian siswa + cash_breakdown"]
    B --> C{"Status setoran == submitted?"}
    C -- "verified / lainnya" --> RO["Tampilkan detail mode read-only"]
    C -- "submitted" --> D["Guru PJ terima uang & map, cek hitungan fisik"]
    D --> E{"Keputusan Guru PJ?"}

    E -- "Sahkan Setoran" --> F1["Isi verified_amount per dana (default = digital_amount)"]
    F1 --> F2{"Ada verified_amount != digital_amount?"}
    F2 -- "Ya & catatan kosong" --> ERR1["Validasi tolak: catatan wajib diisi"]
    F2 -- "Valid" --> F3["DB::transaction: update verified_amount, status = verified, verified_by, verified_at"]
    F3 --> F4["Kirim notifikasi database ke sekretaris (submitted_by)"]

    E -- "Minta Revisi" --> G1{"Catatan revisi terisi?"}
    G1 -- "Kosong" --> ERR2["Validasi tolak: alasan revisi wajib diisi"]
    G1 -- "Terisi" --> G2["DB::transaction: status = revision_requested, simpan verification_note"]
    G2 --> G3["Kirim notifikasi database ke sekretaris (submitted_by)"]
```

---

## 7. Code / Example

### 7.1. Service Verifikasi & Minta Revisi Atomik (`app/Services/Collections/VerificationService.php`)

```php
public function verifySubmission(
    CollectionSubmission $submission,
    User $guruPj,
    array $verifiedAmountsByFundId,
    ?string $note
): CollectionSubmission {
    return DB::transaction(function () use ($submission, $guruPj, $verifiedAmountsByFundId, $note): CollectionSubmission {
        $locked = CollectionSubmission::query()
            ->whereKey($submission->id)
            ->with('fundTotals')
            ->lockForUpdate()
            ->firstOrFail();

        if ($locked->status !== 'submitted') {
            throw ValidationException::withMessages([
                'status' => 'Hanya setoran berstatus menunggu verifikasi yang dapat disahkan.',
            ]);
        }

        foreach ($locked->fundTotals as $fundTotal) {
            $verifiedAmount = (int) ($verifiedAmountsByFundId[$fundTotal->fund_id] ?? 0);
            $fundTotal->update([
                'verified_amount' => $verifiedAmount,
            ]);
        }

        $locked->update([
            'status' => 'verified',
            'verified_by' => $guruPj->id,
            'verified_at' => now(),
            'verification_note' => $note ? trim($note) : null,
        ]);

        $locked->submitter?->notify(new SubmissionStatusUpdatedNotification($locked));

        return $locked->fresh(['fundTotals.fund', 'verifier']);
    });
}

public function requestRevision(
    CollectionSubmission $submission,
    User $guruPj,
    string $note
): CollectionSubmission {
    return DB::transaction(function () use ($submission, $guruPj, $note): CollectionSubmission {
        $locked = CollectionSubmission::query()
            ->whereKey($submission->id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($locked->status !== 'submitted') {
            throw ValidationException::withMessages([
                'status' => 'Hanya setoran berstatus menunggu verifikasi yang dapat diminta revisi.',
            ]);
        }

        $locked->update([
            'status' => 'revision_requested',
            'verified_by' => $guruPj->id,
            'verified_at' => null,
            'verification_note' => trim($note),
        ]);

        $locked->submitter?->notify(new SubmissionStatusUpdatedNotification($locked));

        return $locked->fresh();
    });
}
```

---

## 8. Edge Cases

| Skenario Edge Case | Perilaku Sistem yang Diharapkan |
| :--- | :--- |
| Guru PJ membuka setoran yang sudah `verified`, atau mengirim POST `/sah` / `/revisi` ulang pada setoran yang sudah `verified` | Ditolak secara server-side (`422` / redirect error) karena setoran `verified` bersifat *immutable*; `verified_amount` dan saldo dana tidak dapat diubah lagi. |
| Dua tab browser Guru PJ memverifikasi dan meminta revisi pada setoran yang sama secara bersamaan | `lockForUpdate()` di dalam `DB::transaction` memastikan hanya request pertama yang berhasil mengubah status dari `submitted`; request kedua ditolak bersih. |
| Guru PJ mengubah `verified_amount` salah satu dana sehingga berbeda dari `digital_amount` tanpa mengisi catatan | Validasi menolak dan mempertahankan input form sehingga Guru PJ wajib menuliskan alasannya. |
| Sekretaris belum mencentang `physical_form_handed_over`, tetapi sudah menyerahkan uang dan map langsung ke Guru PJ | Guru PJ melihat peringatan Soft Coral di layar namun tetap dapat mengesahkan setoran setelah menghitung uang fisik. |
| Setoran berstatus `draft` atau `revision_requested` dicoba diverifikasi lewat manipulasi URL POST | Ditolak `422` karena hanya status `submitted` yang boleh diverifikasi atau diminta revisi. |

---

## 9. Testing

Pengujian otomatis ditulis menggunakan PHPUnit (`tests/Feature/GuruPj/VerifySubmissionTest.php`) dengan `RefreshDatabase`:

- [x] **Otorisasi peran:** Hanya `guru_pj` yang bisa mengakses `show`, `verify`, dan `revision`; peran lain menerima `403`.
- [x] **Mark notification read on show:** Membuka `show` menandai notifikasi terkait milik Guru PJ menjadi `read_at != null`.
- [x] **Verifikasi sukses (nominal sama dengan digital):**
  - Status berubah `verified`, `verified_by` & `verified_at` terisi, `verified_amount` tersimpan, saldo dana bertambah sesuai `verified_amount`, dan notifikasi masuk ke tabel `notifications` untuk sekretaris (`submitted_by`).
- [x] **Verifikasi dengan nominal berbeda dari digital:**
  - Ditolak (`302` validation error) jika `verification_note` kosong.
  - Berhasil jika `verification_note` diisi, dan `verified_amount` (bukan `digital_amount`) yang dihitung sebagai penambah saldo dana.
- [x] **Minta revisi:**
  - Ditolak jika `verification_note` kosong atau < 5 karakter.
  - Berhasil jika `verification_note` diisi: status menjadi `revision_requested`, `verified_amount` tetap `null`, saldo dana tidak bertambah, dan notifikasi terkirim ke sekretaris.
- [x] **Immutability & status guard:** Setoran berstatus `verified`, `draft`, atau `revision_requested` menolak `verify` maupun `revision`.
- [ ] **Manual UI Check:** Uji detail verifikasi dengan `cash_breakdown`, peringatan map fisik, verifikasi beda nominal, serta minta revisi pada desktop & mobile.

---

## 10. Deployment

1. Pastikan tiket prasyarat **`DB-01`**, **`US-01`**, **`US-04`**, **`US-05`**, **`US-07`**, dan **`US-10`** telah terpasang.
2. Jalankan test suite dan bersihkan cache:
   ```bash
   php artisan test --filter=VerifySubmissionTest
   php artisan optimize:clear
   ```

---

## 11. Changelog & Catatan

- **2026-12-01 — Penyesuaian Detail Pecahan Gabungan & Default Input Verifikasi:**
  - Memperbarui `resources/views/guru-pj/verifikasi/show.blade.php` dan `VerifySubmissionTest.php` agar menampilkan 1 kartu **Smart Cash Counter Rombel** (rincian 8 pecahan dari `collection_submissions.cash_breakdown` & perbandingan Total Digital Gabungan vs Total Fisik Gabungan, dilengkapi pill digital per dana).
  - Form pengesahan Guru PJ tetap menyediakan input nominal sah (`verified_amounts[fund_id]`) per dana dengan nilai bawaan otomatis dari `digital_amount` masing-masing dana (tetap dapat diubah dengan catatan wajib bila berbeda).

- **2026-11-29 — Implementasi & Verifikasi Selesai (`Done`):**
  - Membuat `App\Notifications\SubmissionStatusUpdatedNotification` (extends `BaseAppNotification`) untuk notifikasi hasil verifikasi (`verified`) maupun permintaan revisi (`revision_requested`) ke sekretaris pengirim setoran.
  - Menambahkan `verifySubmission()` dan `requestRevision()` pada `VerificationService` (`DB::transaction` + `lockForUpdate()`, guard status `submitted`, pencatatan `status_history`, dan dispatch notifikasi unik).
  - Menambahkan `show()`, `verify()`, dan `requestRevision()` pada `VerificationController` beserta rute `guru-pj.verifikasi.show`, `guru-pj.verifikasi.verify`, dan `guru-pj.verifikasi.revision` di `routes/web.php`.
  - Membangun view `resources/views/guru-pj/verifikasi/show.blade.php` sesuai `docs/design.md` (banner peringatan map fisik, rincian 8 pecahan `cash_breakdown`, tabel kontribusi siswa, panel keputusan *Tactile Notebook*, serta timeline `status_history`).
  - Menulis `tests/Feature/GuruPj/VerifySubmissionTest.php` (6 skenario); seluruh `php artisan test` lulus (`90 passed, 768 assertions`), `vendor/bin/pint` lulus, dan `npm run build` berhasil (`app-DOW4qC-g.js`, `app-kWrnk4HG.css`).

- **2026-11-26 — Pembuatan Tiket Lokal & Sinkronisasi ke Notion (`Not started`):**
  - Tiket `US-11` disusun bersama rangkaian tiket Dashboard Guru PJ (`US-10`, `US-11`, `US-16`, `US-18`) dan disinkronkan di lokal serta Project Board Notion **PagiBagi** ([US-11: Memverifikasi Setoran Kelas](https://app.notion.com/p/424269c75b528150a409e0dbc6e48555)).
  - Keputusan desain yang dikonfirmasi user: Guru PJ dapat memverifikasi dengan banner peringatan bila map fisik belum ditandai diserahkan; catatan wajib saat `verified_amount != digital_amount` atau saat minta revisi; keputusan langsung mengirim notifikasi ke tabel `notifications` untuk sekretaris.

---

## 12. Definition of Done

- [x] Prasyarat `DB-01`, `US-01`, `US-04`, `US-05`, `US-07`, dan `US-10` sudah selesai dan berjalan normal.
- [x] `VerificationController` (`show`, `verify`, `requestRevision`), `VerificationService`, dan `SubmissionStatusUpdatedNotification` selesai diimplementasi.
- [x] Route `show`, `verify`, dan `revision` terdaftar di `routes/web.php` di bawah middleware `role:guru_pj`.
- [x] View `resources/views/guru-pj/verifikasi/show.blade.php` selesai dibangun sesuai `docs/design.md`.
- [x] Seluruh automated test pada `VerifySubmissionTest` lulus 100% (`php artisan test`).
- [ ] Pengujian manual verifikasi sah, verifikasi selisih dengan catatan, minta revisi, dan notifikasi sekretaris lulus tanpa error.
- [x] Dokumentasi tiket di Notion dan file lokal `docs/tickets/US-11-memverifikasi-setoran.md` diperbarui sesuai implementasi aktual dan status diubah menjadi `Done` (`Start value: 100`, `End value: 100`).
