# US-09: Menangani Permintaan Revisi

- **Kode User Story:** `US-09` (PRD Bagian E — Stories 2.f, Prioritas PRD: **Must**)
- **Status:** `Done`
- **Priority:** `High`
- **Progress:** `Start value: 100` / `End value: 100`
- **Notion Ticket:** [US-09: Menangani Permintaan Revisi](https://app.notion.com/p/424269c75b52811881b2fd590c38c68f)
- **Dependensi / Prasyarat:** [DB-01: Fondasi Database 11 Tabel ERD, Model Eloquent & Seeder Awal](DB-01-fondasi-database-erd-dan-seeder.md) (dengan `collection_submissions.status_history`), [US-01: Masuk Sesuai Peran (Login, Logout & Proteksi Peran)](US-01-masuk-sesuai-peran.md), [US-05: Menginput Infak per Siswa](US-05-menginput-infak-per-siswa.md), [US-07: Smart Cash Counter](US-07-smart-cash-counter.md), [US-08: Mengirim Setoran ke Guru PJ](US-08-mengirim-setoran-ke-guru-pj.md), [US-11: Memverifikasi Setoran Kelas](US-11-memverifikasi-setoran.md), serta [US-25: Notifikasi di Dashboard](US-25-notifikasi-di-dashboard.md).
- **Acuan Desain:** `docs/design.md` (*Warm Editorial & Pastoral School*)
- **Acuan Arsitektur:** `docs/arsitektur-dan-struktur-folder.md` & `docs/erd_PagiBagi.md`

---

## 1. Objective

Membangun alur penanganan **Permintaan Revisi Setoran oleh Sekretaris** sehingga ketika Guru PJ meminta revisi pada `US-11` (`revision_requested`), sekretaris menerima notifikasi di dashboard, membaca alasan revisi secara jelas, membuka kembali lembar setoran menjadi `draft` untuk memperbaiki input infak maupun hitungan uang fisik, melihat jejak riwayat status kronologis (`status_history`), lalu mengirim ulang setoran hingga diverifikasi.

**Cakupan Utama:**
- Menampilkan notifikasi permintaan revisi di lonceng navbar sekretaris (`US-25`) serta menandai notifikasi terkait `submission` dibaca otomatis saat sekretaris membuka `/sekretaris/setoran/{submission}`.
- Menampilkan banner peringatan menonjol di puncak lembar setoran ketika `status === 'revision_requested'` (atau sedang dalam perbaikan pasca-revisi) berisi `verification_note` dan nama/waktu Guru PJ.
- Menyediakan aksi **Mulai Perbaiki Setoran** (`POST /sekretaris/setoran/{submission}/mulai-revisi`) yang memindahkan status dari `'revision_requested'` kembali ke `'draft'`, membuka kunci input `US-05`/`US-06`/`US-07`, dan mencatat entri pada `collection_submissions.status_history`.
- Menyediakan komponen **Timeline Riwayat Status** dari kolom JSON `status_history` (Dikirim → Diminta Revisi + Catatan → Mulai Diperbaiki → Dikirim Ulang → Diverifikasi).
- Mengizinkan pengiriman ulang menggunakan alur `US-08` (`POST /sekretaris/setoran/{submission}/kirim`), yang memperbarui `submitted_at = now()` sehingga menghasilkan `event_key` notifikasi baru ke seluruh `guru_pj` aktif (`submission.submitted:{id}:{submitted_at_ts}`).

**Di Luar Cakupan US-09:**
- Proses verifikasi & permintaan revisi oleh Guru PJ (sudah dicakup di [US-11: Memverifikasi Setoran Kelas](US-11-memverifikasi-setoran.md); catatan: `US-11` turut menulis entri `revision_requested` / `verified` ke `status_history`).

---

## 2. Acceptance Criteria

- [x] Hanya `sekretaris` dari `rombel_id` pemilik setoran yang dapat melihat banner revisi dan menjalankan `POST /sekretaris/setoran/{submission}/mulai-revisi`; sekretaris kelas lain menerima **HTTP 403**.
- [x] Saat sekretaris membuka `/sekretaris/setoran/{submission}`, sistem otomatis memanggil `NotificationDispatcherService::markEntityNotificationsAsRead($user, 'submission', $submission->id)`.
- [x] Saat `$submission->status === 'revision_requested'`:
  - Input matriks (`US-05`/`US-06`) dan Smart Cash Counter (`US-07`) masih terkunci (*read-only*) sampai sekretaris menekan **Mulai Perbaiki Setoran**.
  - Banner Soft Coral tampil di bagian atas lembar setoran menampilkan `verification_note` dan info pemeriksa (`verifier.name`).
- [x] Aksi `POST /sekretaris/setoran/{submission}/mulai-revisi` hanya diizinkan ketika `$submission->status === 'revision_requested'`; dalam `DB::transaction` (`lockForUpdate()`), status berubah menjadi `'draft'` dan satu entri `revision_started` ditambahkan ke `status_history`.
- [x] Selama memperbaiki status `draft` pasca-revisi, catatan revisi Guru PJ tetap terlihat sebagai referensi sampai setoran dikirim ulang/diverifikasi, dan seluruh perubahan input infak serta Smart Cash Counter mengikuti validasi standar (`physical_amount === digital_amount` saat kirim ulang).
- [x] Saat dikirim ulang lewat `POST /sekretaris/setoran/{submission}/kirim`, `submitted_at` diperbarui ke `now()`, entri `resubmitted` ditambahkan ke `status_history`, dan Guru PJ menerima notifikasi baru karena `event_key` memakai timestamp `submitted_at` terbaru (`US-25`).
- [x] Halaman detail setoran menampilkan **Timeline Riwayat Status** dari `status_history` secara kronologis (`Dikirim` → `Diminta Revisi` → `Mulai Diperbaiki` → `Dikirim Ulang` → `Diverifikasi`).
- [x] Seluruh tampilan mematuhi `docs/design.md` (banner Soft Coral `#FCEAE3`/`#A84628`, kartu timeline *Tactile Notebook* border `#2C343C`, `tabular-nums`, tanpa jQuery).

---

## 3. Table

> **Catatan Sinkronisasi:** Kolom JSON `collection_submissions.status_history` (`nullable`) telah disinkronkan pada `docs/erd_PagiBagi.md` dan [DB-01](DB-01-fondasi-database-erd-dan-seeder.md) untuk mencatat jejak siklus revisi tanpa menambah tabel baru.

| Tabel | Akses | Kolom yang Dibaca / Diubah di US-09 |
| :--- | :--- | :--- |
| `collection_submissions` | Baca & Tulis | Baca `status`, `verification_note`, `verified_by`, `status_history`; update `status` (`revision_requested` → `draft` → `submitted`), `submitted_at`, `status_history` |
| `notifications` | Baca & Tulis | Tandai `read_at` milik sekretaris saat buka setoran; kirim notifikasi kirim ulang ke `guru_pj` via [US-08](US-08-mengirim-setoran-ke-guru-pj.md) |

---

## 4. Controller & Route

### 4.1. Pemisahan Lapisan Class (`app/`)

| Lapisan | Class | Tanggung Jawab |
| :--- | :--- | :--- |
| **Controller** | `App\Http\Controllers\CollectionSubmissionController` | Memperluas `show` (auto-mark notification read) dan menambahkan `startRevision`. |
| **Service** | `App\Services\Collections\CollectionSubmissionService` | Menambahkan `reopenForRevision()` dalam `DB::transaction` + penulisan entri ke `status_history`. |

### 4.2. Daftar Route (`routes/web.php`)

Di dalam grup `Route::prefix('sekretaris')->name('sekretaris.')->middleware(['isLoggedIn', 'role:sekretaris'])`:

| HTTP | URL | Named Route | Controller@Method | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `POST` | `/sekretaris/setoran/{submission}/mulai-revisi` | `sekretaris.setoran.start-revision` | `CollectionSubmissionController@startRevision` | Mengubah `revision_requested` → `draft` agar lembar setoran bisa diedit kembali |

*(Pengiriman ulang menggunakan rute `sekretaris.setoran.submit` pada [US-08: Mengirim Setoran ke Guru PJ](US-08-mengirim-setoran-ke-guru-pj.md).)*

### 4.3. Format Standar JSON `status_history`

```json
[
  {
    "status": "submitted",
    "action": "submitted",
    "actor_id": 12,
    "actor_name": "Siti Aisyah (Sekretaris)",
    "at": "2026-11-27T08:15:00+07:00",
    "note": "Map fisik diserahkan bersamaan"
  },
  {
    "status": "revision_requested",
    "action": "revision_requested",
    "actor_id": 2,
    "actor_name": "Budi Santoso (Guru PJ)",
    "at": "2026-11-27T09:05:00+07:00",
    "note": "Jumlah uang fisik Infak Masjid kurang Rp 10.000 dari catatan."
  },
  {
    "status": "draft",
    "action": "revision_started",
    "actor_id": 12,
    "actor_name": "Siti Aisyah (Sekretaris)",
    "at": "2026-11-27T09:12:00+07:00",
    "note": "Sekretaris membuka kembali setoran untuk diperbaiki"
  }
]
```

---

## 5. View (Blade)

| File Blade | Elemen & Panduan Visual (`docs/design.md`) |
| :--- | :--- |
| `resources/views/sekretaris/setoran/show.blade.php` *(diperluas)* | **Banner Permintaan Revisi Guru PJ (Soft Coral `#FCEAE3`, border `1.5px solid #A84628`, `rounded-xl`):**<br/>- Menampilkan judul *"Perlu Revisi dari Guru PJ"*, nama pemeriksa, waktu, dan isi `verification_note`.<br/>- Saat `status === 'revision_requested'`: tombol pill Terracotta *"Mulai Perbaiki Setoran"* (POST ke `sekretaris.setoran.start-revision`).<br/>- Saat `status === 'draft'` pasca-revisi: banner catatan guru tetap muncul sebagai pengingat selama proses perbaikan hingga dikirim ulang.<br/>**Panel Riwayat Status (*Tactile Notebook*):** Timeline vertikal menampilkan daftar entri `status_history` lengkap dengan waktu (`tabular-nums`), aktor, dan catatan. |

---

## 6. Flow

```mermaid
flowchart TD
    A["Guru PJ minta revisi di US-11 -> status = revision_requested, verification_note, tambah status_history"] --> B["Sekretaris terima notifikasi di lonceng navbar (US-25)"]
    B --> C["Klik notifikasi -> buka /sekretaris/setoran/{submission} (tandai notifikasi dibaca)"]
    C --> D["Lihat Banner Alasan Revisi & Timeline Riwayat Status"]
    D --> E["Klik Mulai Perbaiki Setoran -> POST .../mulai-revisi"]
    E --> F["DB::transaction: status = draft, tambah revision_started ke status_history"]
    F --> G["Edit infak siswa (US-05/06) & sesuaikan Smart Cash Counter (US-07)"]
    G --> H["Klik Kirim Ulang (US-08) -> status = submitted, submitted_at baru, notifikasi baru ke Guru PJ"]
```

---

## 7. Code / Example

### 7.1. Service Pembukaan Kembali Setoran Revisi (`app/Services/Collections/CollectionSubmissionService.php`)

```php
public function reopenForRevision(CollectionSubmission $submission, User $sekretaris): CollectionSubmission
{
    return DB::transaction(function () use ($submission, $sekretaris): CollectionSubmission {
        $locked = CollectionSubmission::query()
            ->whereKey($submission->id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($locked->status !== 'revision_requested') {
            throw ValidationException::withMessages([
                'status' => 'Hanya setoran berstatus diminta revisi yang dapat dibuka kembali.',
            ]);
        }

        $history = $locked->status_history ?? [];
        $history[] = [
            'status' => 'draft',
            'action' => 'revision_started',
            'actor_id' => $sekretaris->id,
            'actor_name' => $sekretaris->name,
            'at' => now()->toIso8601String(),
            'note' => 'Membuka kembali setoran untuk diperbaiki.',
        ];

        $locked->update([
            'status' => 'draft',
            'status_history' => $history,
        ]);

        return $locked->fresh();
    });
}
```

---

## 8. Edge Cases

| Skenario Edge Case | Perilaku Sistem yang Diharapkan |
| :--- | :--- |
| Sekretaris mencoba mengedit nominal infak langsung saat status masih `revision_requested` tanpa klik *Mulai Perbaiki Setoran* | Endpoint `US-05`/`US-07` menolak (`422`) karena hanya status `'draft'` yang boleh diubah. |
| Setoran direvisi dan dikirim ulang lebih dari 1 kali | Setiap siklus menambahkan entri kronologis baru di `status_history` dan memperbarui `submitted_at`, sehingga notifikasi baru tetap terpicu bersih untuk Guru PJ tanpa bentrok `event_key`. |
| Guru PJ menembak `/sekretaris/setoran/{id}/mulai-revisi` | Ditolak **HTTP 403** oleh middleware `role:sekretaris`. |
| Setoran lama dibuat sebelum `status_history` terisi (bernilai `null`) | View & Service aman memakai `$submission->status_history ?? []` tanpa error. |

---

## 9. Testing

Pengujian otomatis ditulis menggunakan PHPUnit (`tests/Feature/Sekretaris/CollectionSubmissionRevisionTest.php`) dengan `RefreshDatabase`:

- [x] **Otorisasi & auto-read notifikasi:** Membuka halaman setoran menandai notifikasi revisi sekretaris sebagai dibaca; sekretaris rombel lain ditolak `403`.
- [x] **Guard status `revision_requested`:** Sebelum menekan *Mulai Perbaiki*, endpoint input `US-05`/`US-07` menolak edit; setelah `POST .../mulai-revisi`, status menjadi `draft`, `status_history` bertambah entri `revision_started`, dan input kembali terbuka.
- [x] **Kirim ulang & notifikasi baru:** Setelah perbaikan & Smart Cash Counter cocok, kirim ulang via `US-08` mengubah status ke `submitted`, menambah entri `resubmitted` di `status_history`, dan mengirim notifikasi baru ke semua `guru_pj` aktif.
- [ ] **Manual UI Check:** Verifikasi banner alasan revisi Guru PJ, tombol *Mulai Perbaiki Setoran*, dan timeline riwayat status di desktop & mobile sesuai `docs/design.md`.

---

## 10. Deployment

1. Pastikan kolom `collection_submissions.status_history` (`DB-01`) sudah ter-migrate, serta integrasi penulisan `status_history` di `US-08` dan `US-11` telah terpasang.
2. Build aset dan jalankan pengujian:
   ```bash
   npm run build
   php artisan test --filter=CollectionSubmissionRevisionTest
   php artisan optimize:clear
   ```

---

## 11. Changelog & Catatan

- **2026-11-29 — Implementasi & Verifikasi Selesai (`Done`):**
  - Memperluas `NotificationDispatcherService::markEntityNotificationsAsRead()` agar menerima `string|array` (`['collection_submission', 'submission']`) dan memanggilnya otomatis di `CollectionSubmissionController@show()`.
  - Menambahkan `reopenForRevision()` di `CollectionSubmissionService` (`DB::transaction` + `lockForUpdate()`, guard `revision_requested`, pencatatan `revision_started` ke `status_history`), serta `startRevision()` di `CollectionSubmissionController` dengan rute `POST /sekretaris/setoran/{submission}/mulai-revisi` (`sekretaris.setoran.start-revision`).
  - Menambahkan banner Permintaan Revisi Guru PJ (Soft Coral `#FCEAE3`, border `#A84628`) dengan tombol *Mulai Perbaiki Setoran* pada `show.blade.php` serta komponen `resources/views/sekretaris/setoran/partials/status-timeline.blade.php`.
  - Menulis `tests/Feature/Sekretaris/CollectionSubmissionRevisionTest.php` (4 skenario); seluruh `php artisan test` lulus (`80 passed, 695 assertions`), `vendor/bin/pint` lulus, dan `npm run build` berhasil (`app-DOW4qC-g.js`, `app-q5WKVyCo.css`).

- **2026-11-26 — Pembuatan Tiket Lokal & Sinkronisasi ke Notion (`Not started`):**
  - Tiket `US-09` dibuat sinkron di lokal dan Project Board Notion **PagiBagi** ([US-09: Menangani Permintaan Revisi](https://app.notion.com/p/424269c75b52811881b2fd590c38c68f)).
  - Keputusan desain yang dikonfirmasi user: menambahkan kolom JSON **`collection_submissions.status_history`** (`nullable`) pada `docs/erd_PagiBagi.md` dan `DB-01` agar riwayat lengkap siklus *kirim → revisi → perbaiki → kirim ulang → verifikasi* terekam utuh tanpa menambah tabel baru.

---

## 12. Definition of Done

- [x] Sinkronisasi kolom `collection_submissions.status_history` di `erd_PagiBagi.md`, `DB-01`, `US-08`, dan `US-11` selaras.
- [x] Method `startRevision` & `reopenForRevision` selesai diimplementasi.
- [x] Route `POST /sekretaris/setoran/{submission}/mulai-revisi` terdaftar di `routes/web.php`.
- [x] Banner alasan revisi dan komponen Timeline Riwayat Status pada `resources/views/sekretaris/setoran/show.blade.php` selesai dibangun sesuai `docs/design.md`.
- [x] Seluruh automated test pada `CollectionSubmissionRevisionTest` lulus 100% (`php artisan test`).
- [x] Dokumentasi tiket di Notion dan file lokal `docs/tickets/US-09-menangani-permintaan-revisi.md` diperbarui sesuai implementasi aktual dan status diubah menjadi `Done` (`Start value: 100`, `End value: 100`).
