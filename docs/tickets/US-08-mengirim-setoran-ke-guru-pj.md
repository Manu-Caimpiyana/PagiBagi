# US-08: Mengirim Setoran ke Guru PJ

- **Kode User Story:** `US-08` (PRD Bagian E — Stories 2.e, Prioritas PRD: **Must**)
- **Status:** `Done`
- **Priority:** `High`
- **Progress:** `Start value: 100` / `End value: 100`
- **Notion Ticket:** [US-08: Mengirim Setoran ke Guru PJ](https://app.notion.com/p/424269c75b528181b6a2c898bc197a2a)
- **Dependensi / Prasyarat:** [DB-01: Fondasi Database 11 Tabel ERD, Model Eloquent & Seeder Awal](DB-01-fondasi-database-erd-dan-seeder.md) (dengan `collection_submissions.status_history`), [US-01: Masuk Sesuai Peran (Login, Logout & Proteksi Peran)](US-01-masuk-sesuai-peran.md), [US-04: Membuka Setoran Jumat](US-04-membuka-setoran-jumat.md), [US-05: Menginput Infak per Siswa](US-05-menginput-infak-per-siswa.md), [US-07: Smart Cash Counter](US-07-smart-cash-counter.md), serta [US-25: Notifikasi di Dashboard](US-25-notifikasi-di-dashboard.md).
- **Acuan Desain:** `docs/design.md` (*Warm Editorial & Pastoral School*)
- **Acuan Arsitektur:** `docs/arsitektur-dan-struktur-folder.md` & `docs/erd_PagiBagi.md`

---

## 1. Objective

Membangun fitur **Pengiriman Setoran Kelas ke Guru PJ** beserta pencatatan **Serah Terima Map Fisik** agar sekretaris hanya dapat mengirim setoran (`submitted`) apabila seluruh nominal digital telah cocok 100% dengan hitungan uang fisik (`Smart Cash Counter`), langsung mengunci lembar setoran menjadi *read-only*, mencatat waktu kirim serta riwayat status, dan mengirimkan notifikasi real-time ke seluruh Guru PJ aktif.

**Cakupan Utama:**
- Menyediakan panel ringkasan pra-kirim pada lembar setoran sekretaris (`/sekretaris/setoran/{submission}`) yang memeriksa kesiapan seluruh dana: total digital tidak nol dan setiap dana memiliki `physical_amount === digital_amount`.
- **Memblokir pengiriman** (baik di tombol UI maupun di validasi server `422`) apabila masih ada dana yang memiliki selisih (`physical_amount !== digital_amount`), sehingga hitungan wajib dicocokkan terlebih dahulu.
- Menyediakan opsi centang **"Map fisik sudah diserahkan"** (`physical_form_handed_over`) baik saat mengirim setoran maupun menyusul saat sekretaris menyerahkan map & uang fisik ke Guru PJ (selama status `draft` atau `submitted`).
- Mengubah status setoran menjadi `'submitted'`, mencatat `submitted_at = now()`, mengunci input infak & Smart Cash Counter menjadi *read-only*, menambahkan entri kronologis ke `collection_submissions.status_history`, dan mengirim `SubmissionSubmittedNotification` ke seluruh `guru_pj` aktif melalui `NotificationDispatcherService`.

**Di Luar Cakupan US-08:**
- Siklus perbaikan & pengiriman ulang setelah diminta revisi ([US-09: Menangani Permintaan Revisi](US-09-menangani-permintaan-revisi.md)).
- Proses verifikasi & pengakuan saldo oleh Guru PJ ([US-11: Memverifikasi Setoran Kelas](US-11-memverifikasi-setoran.md)).

---

## 2. Acceptance Criteria

- [x] Aksi `POST /sekretaris/setoran/{submission}/kirim` dan `PATCH /sekretaris/setoran/{submission}/map-fisik` hanya dapat diakses oleh `sekretaris` dari `rombel_id` pemilik setoran (`middleware(['isLoggedIn', 'role:sekretaris'])`); sekretaris kelas lain menerima **HTTP 403**.
- [x] **Blokir selisih kas:** Pengiriman ditolak keras di tombol UI maupun server (`422`) apabila:
  - Total `SUM(digital_amount)` seluruh dana pada setoran bernilai `0` (setoran kosong tidak dapat dikirim), **atau**
  - Terdapat dana aktif dengan `physical_amount !== digital_amount`, **atau**
  - Terdapat dana dengan `digital_amount > 0` yang belum memiliki rincian `cash_breakdown`.
- [x] Sekretaris dapat mencentang `physical_form_handed_over` saat mengirim setoran **atau** memperbaruinya kemudian lewat `PATCH /sekretaris/setoran/{submission}/map-fisik` sebelum setoran diverifikasi Guru PJ (`status IN ('draft', 'submitted')`).
- [x] Saat pengiriman berhasil dalam `DB::transaction` (`lockForUpdate()`):
  - `status` berubah dari `'draft'` menjadi `'submitted'`, `submitted_at = now()`, dan `physical_form_handed_over` tersimpan sesuai pilihan.
  - Satu entri kronologis ditambahkan ke kolom JSON `status_history` (`status: 'submitted'`, `actor_id`, `actor_name`, `at`, `physical_form_handed_over`).
  - Seluruh input infak (`US-05`) dan Smart Cash Counter (`US-07`) langsung terkunci (*read-only*).
- [x] Sistem mengirim notifikasi `SubmissionSubmittedNotification` (`event_key: submission.submitted:{id}:{submitted_at_ts}`, `target_url: /guru-pj/verifikasi/{submission}`) ke seluruh akun `guru_pj` aktif via `NotificationDispatcherService::dispatchUnique()`.
- [x] Setoran yang sudah berstatus `'submitted'` atau `'verified'` menolak pengiriman ulang (`422`).
- [x] Seluruh tampilan mematuhi `docs/design.md` (kartu ringkasan pra-kirim *Tactile Notebook* border `#2C343C`, indikator kecocokan Soft Sage `#EDF3E4` / Soft Coral `#FCEAE3`, tombol pill Terracotta `#E87B5A`, angka `tabular-nums`, tanpa jQuery).

---

## 3. Table

> **Catatan Sinkronisasi:** Kolom JSON `collection_submissions.status_history` (`nullable`) telah ditambahkan pada `docs/erd_PagiBagi.md` dan [DB-01](DB-01-fondasi-database-erd-dan-seeder.md) agar setiap peristiwa kirim, minta revisi, mulai revisi, kirim ulang, dan verifikasi tercatat kronologis.

| Tabel | Akses | Kolom yang Dibaca / Diubah di US-08 |
| :--- | :--- | :--- |
| `collection_submissions` | Baca & Tulis | Validasi `rombel_id` & `status = 'draft'`; update `status = 'submitted'`, `submitted_at`, `physical_form_handed_over`, `status_history` |
| `submission_fund_totals` | Baca | Cek seluruh baris dana setoran: pastikan `SUM(digital_amount) > 0` dan setiap dana memenuhi `physical_amount === digital_amount` |
| `users` | Baca | Daftar seluruh akun `guru_pj` aktif (`is_active = true`) penerima notifikasi |
| `notifications` | Tulis | Notifikasi `SubmissionSubmittedNotification` ke seluruh `guru_pj` aktif |

---

## 4. Controller & Route

### 4.1. Pemisahan Lapisan Class (`app/`)

| Lapisan | Class | Tanggung Jawab |
| :--- | :--- | :--- |
| **Controller** | `App\Http\Controllers\CollectionSubmissionController` | Menambahkan method `submit` dan `markPhysicalFormHandedOver` dengan guard `rombel_id`. |
| **Service** | `App\Services\Collections\CollectionSubmissionService` | Menambahkan `submitToGuruPj()`, `markPhysicalHandover()`, dan helper `appendStatusHistory()` dalam `DB::transaction` + kirim notifikasi. |
| **Notification** | `App\Notifications\SubmissionSubmittedNotification` | Extends `BaseAppNotification` (`via: ['database']`), `event_key: submission.submitted:{id}:{submitted_at_ts}`, `target_url: /guru-pj/verifikasi/{id}`. |

### 4.2. Daftar Route (`routes/web.php`)

Di dalam grup `Route::prefix('sekretaris')->name('sekretaris.')->middleware(['isLoggedIn', 'role:sekretaris'])`:

| HTTP | URL | Named Route | Controller@Method | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `POST` | `/sekretaris/setoran/{submission}/kirim` | `sekretaris.setoran.submit` | `CollectionSubmissionController@submit` | Mengirim setoran `draft` menjadi `submitted` setelah cek kecocokan kas |
| `PATCH` | `/sekretaris/setoran/{submission}/map-fisik` | `sekretaris.setoran.physical-handover` | `CollectionSubmissionController@markPhysicalFormHandedOver` | Menandai `physical_form_handed_over = true/false` sebelum verifikasi |

### 4.3. Aturan Validasi Input

- **`submit`:**
  - `physical_form_handed_over`: `nullable|boolean` (default `false` jika tidak dicentang).
  - Validasi server atas kecocokan kas: untuk semua baris `submission_fund_totals` milik setoran (terhadap seluruh dana `active`), `physical_amount === digital_amount`, serta total `SUM(digital_amount) > 0`.
- **`markPhysicalFormHandedOver`:**
  - `physical_form_handed_over`: `required|boolean` (hanya saat `status IN ('draft', 'submitted')`).

---

## 5. View (Blade)

| File Blade | Elemen & Panduan Visual (`docs/design.md`) |
| :--- | :--- |
| `resources/views/sekretaris/setoran/show.blade.php` *(diperluas)* | **Panel Ringkasan & Kirim Setoran (*Tactile Notebook* `#FFFFFF`, border `1.5px solid #2C343C`, `shadow-[0_3px_0_#2C343C]`):**<br/>- Menampilkan ringkasan kecocokan per dana (`Nama Dana`, `Total Digital`, `Total Fisik`, badge `Cocok` Soft Sage atau `Selisih` Soft Coral).<br/>- Jika ada selisih atau total masih Rp 0: banner peringatan Soft Coral + tombol *"Kirim Setoran ke Guru PJ"* dalam kondisi **disabled** dengan pesan *"Samakan terlebih dahulu hitungan uang fisik dengan total digital pada Smart Cash Counter."*.<br/>- Checkbox *"Map fisik & uang sudah diserahkan ke Guru PJ"*.<br/>- Jika status sudah `submitted`: seluruh matriks & Smart Cash Counter berubah *read-only* dengan badge status `Terkirim` + tombol pembaruan cepat *"Tandai Map Fisik Sudah Diserahkan"* (jika saat kirim belum dicentang). |

---

## 6. Flow

```mermaid
flowchart TD
    A["Sekretaris selesai input (US-05) & Smart Cash Counter (US-07)"] --> B["Periksa Panel Pra-Kirim di /sekretaris/setoran/{submission}"]
    B --> C{"Total digital > 0 dan semua dana physical_amount == digital_amount?"}
    C -- "Tidak" --> BLK["Blokir tombol Kirim & tampilkan instruksi samakan hitungan"]
    C -- "Ya" --> D["Opsional centang Map fisik diserahkan -> klik Kirim Setoran"]
    D --> E["DB::transaction: lock setoran & cek ulang kecocokan semua dana"]
    E --> F["Update status = submitted, submitted_at = now(), tambah entri status_history"]
    F --> G["Kunci lembar setoran (read-only) & kirim SubmissionSubmittedNotification ke Guru PJ"]
    G --> H["Antar uang & map fisik (bisa update map-fisik bila belum dicentang)"]
```

---

## 7. Code / Example

### 7.1. Validasi Ketat & Pengiriman Setoran (`app/Services/Collections/CollectionSubmissionService.php`)

```php
public function submitToGuruPj(
    CollectionSubmission $submission,
    User $sekretaris,
    bool $physicalFormHandedOver = false
): CollectionSubmission {
    return DB::transaction(function () use ($submission, $sekretaris, $physicalFormHandedOver): CollectionSubmission {
        $locked = CollectionSubmission::query()
            ->with('fundTotals.fund')
            ->whereKey($submission->id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($locked->status !== 'draft') {
            throw ValidationException::withMessages([
                'status' => 'Hanya setoran berstatus draft yang dapat dikirim ke Guru PJ.',
            ]);
        }

        $totalDigital = (int) $locked->fundTotals->sum('digital_amount');
        if ($totalDigital <= 0) {
            throw ValidationException::withMessages([
                'submission' => 'Setoran kosong (total Rp 0) tidak dapat dikirim.',
            ]);
        }

        foreach ($locked->fundTotals as $fundTotal) {
            if ((int) $fundTotal->physical_amount !== (int) $fundTotal->digital_amount) {
                $fundName = $fundTotal->fund?->name ?? 'Dana';
                throw ValidationException::withMessages([
                    'cash_counter' => "Hitungan uang fisik {$fundName} belum cocok dengan catatan digital.",
                ]);
            }

            if ((int) $fundTotal->digital_amount > 0 && empty($fundTotal->cash_breakdown)) {
                throw ValidationException::withMessages([
                    'cash_counter' => 'Rincian pecahan Smart Cash Counter wajib diisi untuk dana yang bernominal.',
                ]);
            }
        }

        $now = now();
        $history = $locked->status_history ?? [];
        $actionLabel = count($history) > 0 ? 'resubmitted' : 'submitted';
        $history[] = [
            'status' => 'submitted',
            'action' => $actionLabel,
            'actor_id' => $sekretaris->id,
            'actor_name' => $sekretaris->name,
            'at' => $now->toIso8601String(),
            'note' => $physicalFormHandedOver ? 'Map fisik diserahkan bersamaan' : 'Menunggu penyerahan map fisik',
        ];

        $locked->update([
            'status' => 'submitted',
            'submitted_by' => $sekretaris->id,
            'submitted_at' => $now,
            'physical_form_handed_over' => $physicalFormHandedOver,
            'status_history' => $history,
        ]);

        $guruPjs = User::query()->where('role', 'guru_pj')->where('is_active', true)->get();
        $this->notificationDispatcher->dispatchUnique(
            $guruPjs,
            new SubmissionSubmittedNotification($locked, $actionLabel === 'resubmitted')
        );

        return $locked->fresh();
    });
}
```

---

## 8. Edge Cases

| Skenario Edge Case | Perilaku Sistem yang Diharapkan |
| :--- | :--- |
| Sekretaris mengubah 1 input nominal siswa tepat sebelum klik **Kirim** sehingga `digital_amount` berubah tanpa menghitung ulang pecahan | Server menghitung ulang di `DB::transaction`, mendeteksi `physical_amount !== digital_amount`, dan menolak (`422`) agar sekretaris memperbarui Smart Cash Counter dulu. |
| Setoran sudah 2 kali di-submit karena double-click cepat | `lockForUpdate()` membuat request kedua mendeteksi `status !== 'draft'`; hanya 1 notifikasi `SubmissionSubmittedNotification` yang terkirim berkat `event_key` unik. |
| Sekretaris lupa mencentang *"Map fisik sudah diserahkan"* saat mengirim, padahal uang sudah diantar | Sekretaris tetap dapat menekan tombol `Tandai Map Fisik Sudah Diserahkan` (`PATCH .../map-fisik`) saat status masih `submitted` tanpa mengubah data nominal yang terkunci. |
| Sekretaris dari Rombel B menembak endpoint kirim milik Rombel A | Ditolak keras **HTTP 403**. |

---

## 9. Testing

Pengujian otomatis ditulis menggunakan PHPUnit (`tests/Feature/Sekretaris/CollectionSubmissionSubmitTest.php`) dengan `RefreshDatabase`:

- [x] **Blokir jika selisih atau kosong:** Pengiriman ditolak (`422`) saat total digital `0`, saat salah satu dana memiliki `physical_amount != digital_amount`, atau saat `cash_breakdown` kosong.
- [x] **Pengiriman sukses:** Saat seluruh dana cocok (`physical_amount === digital_amount` dan total `> 0`), status menjadi `submitted`, `submitted_at` terisi, `status_history` bertambah 1 entri, dan setoran terkunci (*read-only* terhadap endpoint input `US-05` & `US-07`).
- [x] **Notifikasi & anti-duplikasi:** Tepat 1 notifikasi `SubmissionSubmittedNotification` terkirim per akun `guru_pj` aktif.
- [x] **Serah terima map fisik:** Dapat dicentang saat kirim maupun di-update via `PATCH .../map-fisik` saat `submitted`, namun ditolak saat sudah `verified`.
- [x] **Otorisasi lintas rombel:** Sekretaris rombel lain menerima `403`.
- [ ] **Manual UI Check:** Verifikasi tombol Kirim nonaktif saat masih selisih, aktif seketika setelah Smart Cash Counter cocok, dan tampilan *read-only* setelah terkirim.

---

## 10. Deployment

1. Pastikan kolom `collection_submissions.status_history` (`DB-01`) sudah ter-migrate dan modul `US-04`, `US-05`, `US-07`, serta `US-25` sudah aktif.
2. Build aset dan jalankan pengujian:
   ```bash
   npm run build
   php artisan test --filter=CollectionSubmissionSubmitTest
   php artisan optimize:clear
   ```

---

## 11. Changelog & Catatan

- **2026-12-01 — Penyesuaian Pra-Kirim untuk Smart Cash Counter Gabungan Rombel:**
  - Memperbarui `submitToGuruPj()` dan `submit-panel.blade.php` agar validasi kecocokan kas membandingkan `collection_submissions.physical_amount` terhadap `SUM(digital_amount)` gabungan seluruh dana aktif (beserta kewajiban `collection_submissions.cash_breakdown` terisi), dengan baris footer **Total Setoran Rombel** (`Cocok`/`Selisih`). `CollectionSubmissionSubmitTest` lulus 100%.

- **2026-11-29 — Implementasi & Verifikasi Selesai (`Done`):**
  - Membangun fondasi notifikasi database bersama: `App\Notifications\BaseAppNotification`, `App\Notifications\SubmissionSubmittedNotification`, dan `App\Services\Notifications\NotificationDispatcherService` (`dispatchUnique()` dengan `Cache::lock` dan pengecekan `event_key`).
  - Menambahkan `submitToGuruPj()` dan `markPhysicalHandover()` pada `CollectionSubmissionService` (validasi total digital `> 0`, kecocokan `physical_amount === digital_amount`, wajib `cash_breakdown`, pencatatan `status_history`, dan pengiriman notifikasi ke seluruh `guru_pj` aktif).
  - Menambahkan `submit()` dan `markPhysicalFormHandedOver()` pada `CollectionSubmissionController` serta rute `sekretaris.setoran.submit` (`POST /sekretaris/setoran/{submission}/kirim`) dan `sekretaris.setoran.physical-handover` (`PATCH /sekretaris/setoran/{submission}/map-fisik`).
  - Membangun partial `resources/views/sekretaris/setoran/partials/submit-panel.blade.php` (*Tactile Notebook*) beserta sinkronisasi kesiapan pra-kirim di `resources/js/sekretaris-cash-counter.js`.
  - Menulis `tests/Feature/Sekretaris/CollectionSubmissionSubmitTest.php` (5 skenario); seluruh `php artisan test` lulus (`76 passed, 658 assertions`), `vendor/bin/pint` lulus, dan `npm run build` berhasil (`app-DOW4qC-g.js`, `app-COz9zkPm.css`).

- **2026-11-26 — Pembuatan Tiket Lokal & Sinkronisasi ke Notion (`Not started`):**
  - Tiket `US-08` dibuat sinkron di lokal dan Project Board Notion **PagiBagi** ([US-08: Mengirim Setoran ke Guru PJ](https://app.notion.com/p/424269c75b528181b6a2c898bc197a2a)).
  - Keputusan desain yang dikonfirmasi user: **memblokir pengiriman** setoran apabila `physical_amount !== digital_amount` pada dana bernominal agar sekretaris selalu mencocokkan hitungan kas terlebih dahulu (selaras dengan penghapusan kolom alasan selisih di `US-07`).

---

## 12. Definition of Done

- [x] Sinkronisasi kolom `collection_submissions.status_history` di `erd_PagiBagi.md` dan `DB-01` selesai dan ter-migrate.
- [x] Method `submit` dan `markPhysicalFormHandedOver` pada `CollectionSubmissionController`, `CollectionSubmissionService`, serta `SubmissionSubmittedNotification` selesai diimplementasi.
- [x] Route `POST /sekretaris/setoran/{submission}/kirim` dan `PATCH /sekretaris/setoran/{submission}/map-fisik` terdaftar di `routes/web.php`.
- [x] Panel Pra-Kirim dan mode *read-only* pada `resources/views/sekretaris/setoran/show.blade.php` selesai dibangun sesuai `docs/design.md`.
- [x] Seluruh automated test pada `CollectionSubmissionSubmitTest` lulus 100% (`php artisan test`).
- [x] Dokumentasi tiket di Notion dan file lokal `docs/tickets/US-08-mengirim-setoran-ke-guru-pj.md` diperbarui sesuai implementasi aktual dan status diubah menjadi `Done` (`Start value: 100`, `End value: 100`).
