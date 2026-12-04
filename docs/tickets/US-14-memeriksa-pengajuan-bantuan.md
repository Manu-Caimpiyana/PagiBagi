# US-14: Memeriksa Pengajuan Bantuan

- **Kode User Story:** `US-14` (PRD Bagian E — Stories 4.b, Prioritas PRD: **Must**)
- **Status:** `Done`
- **Priority:** `High`
- **Progress:** `Start value: 100` / `End value: 100`
- **Notion Ticket:** [US-14: Memeriksa Pengajuan Bantuan](https://app.notion.com/p/424269c75b52819aa16dd3c8ccfeaabb)
- **Dependensi / Prasyarat:** [DB-01: Fondasi Database 11 Tabel ERD, Model Eloquent & Seeder Awal](DB-01-fondasi-database-erd-dan-seeder.md), [US-01: Masuk Sesuai Peran (Login, Logout & Proteksi Peran)](US-01-masuk-sesuai-peran.md), [US-13: Mengajukan Penerimaan Bantuan](US-13-mengajukan-penerimaan-bantuan.md), serta [US-25: Notifikasi di Dashboard](US-25-notifikasi-di-dashboard.md) (dan terhubung langsung ke tahap persetujuan akhir [US-15: Menyetujui Pengajuan Bantuan](US-15-menyetujui-pengajuan-bantuan.md)).
- **Acuan Desain:** `docs/design.md` (*Warm Editorial & Pastoral School*)
- **Acuan Arsitektur:** `docs/arsitektur-dan-struktur-folder.md` & `docs/erd_PagiBagi.md`

---

## 1. Objective

Membangun halaman dan alur kerja **Pemeriksaan Pengajuan Bantuan oleh Guru PJ** agar setiap permohonan bantuan masuk (`pending_guru`) dapat ditinjau secara menyeluruh bersama identitas asli pemohon serta dokumen pendukung private, lalu diteruskan ke Kepala Sekolah (`pending_kepsek`) dengan catatan kelayakan opsional atau ditolak (`rejected`) dengan alasan yang jelas.

**Cakupan Utama:**
- Menyediakan halaman daftar pengajuan bantuan `/guru-pj/pengajuan-bantuan` (`guru-pj.pengajuan-bantuan.index`) dengan kartu ringkasan status, filter status (`pending_guru` sebagai prioritas utama), pencarian kode tiket/nama/judul, dan tabel server-side **Yajra DataTables** (`US-27`).
- Menyediakan halaman detail pemeriksaan `/guru-pj/pengajuan-bantuan/{donationRequest}` (`guru-pj.pengajuan-bantuan.show`) yang menampilkan data penuh pemohon (termasuk `requester_phone` untuk verifikasi/konfirmasi lapangan), alasan lengkap, dokumen pendukung private, serta otomatis menandai notifikasi Guru PJ terkait pengajuan tersebut sebagai dibaca (`read_at = now()`).
- Menyediakan rute pengaksesan dokumen private terautentikasi `GET /pengajuan-bantuan/{donationRequest}/dokumen` (`bantuan.document`) yang membatasi akses hanya untuk `guru_pj`, `kepala_sekolah`, dan pemohon login pemilik pengajuan (`requester_user_id === auth()->id()`).
- Menyediakan aksi **Teruskan ke Kepala Sekolah (`pending_kepsek`)** dengan kolom `review_note` **opsional** (disarankan sebagai catatan hasil verifikasi kelayakan) dan pengiriman notifikasi database ke seluruh `kepala_sekolah` aktif.
- Menyediakan aksi **Tolak Pengajuan (`rejected`)** dengan kolom `rejection_note` **wajib** (minimal 5 karakter).

**Di Luar Cakupan US-14:**
- Formulir pengajuan publik & pelacakan tiket ([US-13: Mengajukan Penerimaan Bantuan](US-13-mengajukan-penerimaan-bantuan.md)).
- Penetapan nominal disetujui, dana sumber, dan keputusan akhir Kepala Sekolah ([US-15: Menyetujui Pengajuan Bantuan](US-15-menyetujui-pengajuan-bantuan.md)).

---

## 2. Acceptance Criteria

- [x] Seluruh rute pemeriksaan `/guru-pj/pengajuan-bantuan*` hanya dapat diakses oleh pengguna berstatus `guru_pj` (`middleware(['isLoggedIn', 'role:guru_pj'])`); peran lain (`siswa`, `sekretaris`, `kepala_sekolah`) menerima **HTTP 403**.
- [x] Halaman `/guru-pj/pengajuan-bantuan` menampilkan antrean pengajuan dengan prioritas filter default `pending_guru`, disertai opsi tab/filter `pending_kepsek`, `approved`, `rejected`, `disbursed`, `cancelled`, dan `all`, pencarian teks (`ticket_code`, `requester_name`, `title`), serta **Yajra DataTables server-side AJAX (`US-27`)**.
- [x] Halaman detail `/guru-pj/pengajuan-bantuan/{donationRequest}` menampilkan data pemohon lengkap (tanpa penyamaran), pratinjau/tautan dokumen pendukung via rute aman `bantuan.document`, dan memanggil `NotificationDispatcherService::markEntityNotificationsAsRead($user, 'donation_request', $donationRequest->id)`.
- [x] Rute `GET /pengajuan-bantuan/{donationRequest}/dokumen` hanya mengizinkan `guru_pj`, `kepala_sekolah`, atau user login dengan `requester_user_id === auth()->id()`; user/siswa lain ditolak **HTTP 403**, dan file dibaca aman dari disk private (`local`).
- [x] Aksi **Teruskan ke Kepala Sekolah** dan **Tolak Pengajuan** hanya diizinkan ketika `$donationRequest->status === 'pending_guru'`; pengajuan dengan status lain (`pending_kepsek`, `approved`, `rejected`, `disbursed`, `cancelled`) ditolak (`422`) dan tombol aksi disembunyikan (*read-only*).
- [x] Saat **Teruskan ke Kepala Sekolah** (`POST .../teruskan`):
  - `review_note` bersifat **opsional** (`nullable|string|max:1000`).
  - Status berubah menjadi `pending_kepsek`, kolom `reviewed_by = auth()->id()`, `reviewed_at = now()`, dan `review_note` tersimpan.
  - Notifikasi `DonationRequestForwardedNotification` (`event_key: donation_request.forwarded:{id}:{reviewed_at_ts}`, `target_url: /kepala-sekolah/persetujuan/bantuan/{id}`) terkirim ke seluruh `kepala_sekolah` aktif melalui `NotificationDispatcherService::dispatchUnique()`.
- [x] Saat **Tolak Pengajuan** (`POST .../tolak`):
  - `rejection_note` **wajib** diisi (`required|string|min:5|max:1000`).
  - Status berubah menjadi `rejected`, kolom `reviewed_by = auth()->id()`, `reviewed_at = now()`, dan `rejection_note` tersimpan.
- [x] Seluruh tampilan mematuhi `docs/design.md` (latar `#FAF5EB`, kartu *Tactile Notebook* border `#2C343C`, tabel editorial Yajra DataTables `.pb-dt-wrapper` bergaris `#DDD5C7`, badge status Soft Sky Blue / Soft Sage / Soft Coral / Warm Sand, `tabular-nums`).

---

## 3. Table

> **Catatan Sinkronisasi:** Kolom `review_note` (`text`, `nullable`) pada tabel `donation_requests` sudah ditambahkan pada `docs/erd_PagiBagi.md` dan [DB-01](DB-01-fondasi-database-erd-dan-seeder.md) untuk menampung catatan kelayakan opsional dari Guru PJ yang akan dibaca oleh Kepala Sekolah di [US-15](US-15-menyetujui-pengajuan-bantuan.md).

| Tabel | Akses | Kolom yang Dibaca / Diubah di US-14 |
| :--- | :--- | :--- |
| `donation_requests` | Baca & Tulis | Baca seluruh detail + `document_path`; update `status` (`pending_kepsek`/`rejected`), `reviewed_by`, `reviewed_at`, `review_note`, `rejection_note` |
| `users` | Baca | Data `requester`, `reviewer`, `approver`, dan daftar akun `kepala_sekolah` aktif (`is_active = true`) |
| `notifications` | Baca & Tulis | Tandai `read_at` notifikasi milik Guru PJ saat membuka `show`; kirim notifikasi `DonationRequestForwardedNotification` ke seluruh `kepala_sekolah` aktif |

---

## 4. Controller & Route

### 4.1. Pemisahan Lapisan Class (`app/`)

| Lapisan | Class | Tanggung Jawab |
| :--- | :--- | :--- |
| **Controller** | `App\Http\Controllers\DonationRequestReviewController` | Menangani `index`, `show`, `forward`, `reject`, dan `document` (unduh/pratinjau dokumen private). |
| **Service** | `App\Services\Donations\DonationRequestReviewService` | Menjalankan `forwardToKepalaSekolah()` dan `rejectByGuruPj()` di dalam `DB::transaction` dengan `lockForUpdate()`, validasi guard status `pending_guru`, serta pengiriman notifikasi Kepala Sekolah. |
| **Notification** | `App\Notifications\DonationRequestForwardedNotification` | Extends `BaseAppNotification` (`via: ['database']`), `event_key: donation_request.forwarded:{id}:{reviewed_at_ts}`, `target_url: /kepala-sekolah/persetujuan/bantuan/{id}`. |

### 4.2. Daftar Route (`routes/web.php`)

**A. Grup Khusus Guru PJ (`prefix('guru-pj')->name('guru-pj.')->middleware(['isLoggedIn', 'role:guru_pj'])`):**

| HTTP | URL | Named Route | Controller@Method | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/guru-pj/pengajuan-bantuan` | `guru-pj.pengajuan-bantuan.index` | `DonationRequestReviewController@index` | Daftar pengajuan bantuan + filter status & pencarian |
| `GET` | `/guru-pj/pengajuan-bantuan/{donationRequest}` | `guru-pj.pengajuan-bantuan.show` | `DonationRequestReviewController@show` | Detail pengajuan, data lengkap pemohon, & panel aksi |
| `POST` | `/guru-pj/pengajuan-bantuan/{donationRequest}/teruskan` | `guru-pj.pengajuan-bantuan.forward` | `DonationRequestReviewController@forward` | Teruskan ke Kepala Sekolah (`pending_kepsek`) |
| `POST` | `/guru-pj/pengajuan-bantuan/{donationRequest}/tolak` | `guru-pj.pengajuan-bantuan.reject` | `DonationRequestReviewController@reject` | Tolak pengajuan (`rejected`) dengan alasan wajib |

**B. Rute Dokumen Private Terautentikasi (`middleware(['isLoggedIn', 'role:guru_pj,kepala_sekolah,siswa,sekretaris'])`):**

| HTTP | URL | Named Route | Controller@Method | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/pengajuan-bantuan/{donationRequest}/dokumen` | `bantuan.document` | `DonationRequestReviewController@document` | Stream/unduh file private khusus `guru_pj`, `kepala_sekolah`, atau pemilik pengajuan |

### 4.3. Aturan Validasi Input

- **`forward`:**
  - `review_note`: `nullable|string|max:1000` (opsional)
- **`reject`:**
  - `rejection_note`: `required|string|min:5|max:1000` (wajib)

---

## 5. View (Blade)

| File Blade | Elemen & Panduan Visual (`docs/design.md`) |
| :--- | :--- |
| `resources/views/guru-pj/pengajuan-bantuan/index.blade.php` | Header eyebrow Terracotta `PEMERIKSAAN BANTUAN`, judul H2 *"Pemeriksaan Pengajuan Bantuan"*.<br/>**Baris Kartu Ringkasan (*Tactile Notebook* `#FFFFFF`, border `1.5px solid #2C343C`, `rounded-xl`):** jumlah `Menunggu Pemeriksaan`, `Diteruskan ke Kepsek`, `Disetujui / Cair`, dan `Ditolak` (`tabular-nums`).<br/>**Bar Filter & Pencarian:** Tab status (`Menunggu Pemeriksaan`, `Di Kepala Sekolah`, `Disetujui`, `Ditolak`, `Dicairkan`, `Dibatalkan`, `Semua`) + input pencarian kode tiket/nama/judul.<br/>**Tabel Editorial Yajra DataTables (`#guru-bantuan-table`, `#DDD5C7`, `US-27`):** `KODE TIKET` (`tabular-nums`), `PEMOHON & JENIS`, `JUDUL PERMOHONAN`, `NOMINAL DIMINTA`, `TANGGAL MASUK`, `STATUS`, dan tombol `Periksa →`. |
| `resources/views/guru-pj/pengajuan-bantuan/show.blade.php` | Grid 2 kolom (`lg:grid-cols-12`):<br/>- **Kiri (`lg:col-span-7`):** Detail lengkap pemohon (nama asli, badge jenis pemohon, nomor HP/WA aktif), nominal diminta, uraian alasan lengkap, dan kartu pratinjau/unduh dokumen pendukung via `bantuan.document`.<br/>- **Kanan (`lg:col-span-5`):** Kartu keputusan *Tactile Notebook* (`#FFFFFF`, border `1.5px solid #2C343C`, `shadow-[0_3px_0_#2C343C]`):<br/>  - Jika `pending_guru`: Form **Teruskan ke Kepala Sekolah** (textarea `review_note` opsional dengan keterangan rekomendasi kelayakan + tombol pill Sage/Terracotta *"Teruskan ke Kepala Sekolah →"*) dan Form **Tolak Pengajuan** (textarea `rejection_note` wajib minimal 5 karakter + tombol pill Soft Coral/Charcoal *"Tolak Pengajuan"*).<br/>  - Jika bukan `pending_guru`: tampilan *read-only* status terkini, catatan pemeriksaan, keputusan Kepala Sekolah (bila ada), serta tombol **Unduh Nota PDF** jika sudah berstatus `disbursed` (terbentuk otomatis saat disetujui Kepsek di `US-15`) atau *"Buat Laporan Pengeluaran →"* ke [US-16](US-16-membuat-laporan-pengeluaran.md) untuk kasus lama berstatus `approved`. |

---

## 6. Flow

```mermaid
flowchart TD
    A["Guru PJ buka /guru-pj/pengajuan-bantuan"] --> B["Lihat antrean status pending_guru & filter lainnya"]
    B --> C["Klik Periksa -> GET /guru-pj/pengajuan-bantuan/{donationRequest}"]
    C --> D["Tandai notifikasi Guru PJ terkait dibaca; tinjau data pemohon & dokumen private"]
    D --> E{"Status == pending_guru?"}
    E -- "Tidak" --> RO["Tampilkan mode read-only"]
    E -- "Ya" --> F{"Keputusan Guru PJ?"}

    F -- "Teruskan ke Kepsek" --> G1["Isi review_note (opsional)"]
    G1 --> G2["DB::transaction: status = pending_kepsek, simpan reviewed_by, reviewed_at, review_note"]
    G2 --> G3["Kirim DonationRequestForwardedNotification ke semua kepala_sekolah aktif"]

    F -- "Tolak" --> H1{"rejection_note >= 5 karakter?"}
    H1 -- "Tidak" --> ERR["Validasi gagal (422): alasan penolakan wajib diisi"]
    H1 -- "Ya" --> H2["DB::transaction: status = rejected, simpan rejection_note, reviewed_by, reviewed_at"]
```

---

## 7. Code / Example

### 7.1. Service Pemeriksaan Pengajuan Bantuan (`app/Services/Donations/DonationRequestReviewService.php`)

```php
public function forwardToKepalaSekolah(
    DonationRequest $donationRequest,
    User $guruPj,
    ?string $reviewNote = null
): DonationRequest {
    return DB::transaction(function () use ($donationRequest, $guruPj, $reviewNote): DonationRequest {
        $locked = DonationRequest::query()
            ->whereKey($donationRequest->id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($locked->status !== 'pending_guru') {
            throw ValidationException::withMessages([
                'status' => 'Pengajuan ini sudah diperiksa atau dibatalkan sebelum diproses.',
            ]);
        }

        $cleanNote = filled($reviewNote) ? trim($reviewNote) : null;

        $locked->update([
            'status' => 'pending_kepsek',
            'reviewed_by' => $guruPj->id,
            'reviewed_at' => now(),
            'review_note' => $cleanNote,
            'rejection_note' => null,
        ]);

        $kepalaSekolahs = User::query()
            ->where('role', 'kepala_sekolah')
            ->where('is_active', true)
            ->get();

        $this->notificationDispatcher->dispatchUnique(
            $kepalaSekolahs,
            new DonationRequestForwardedNotification($locked)
        );

        return $locked->fresh(['reviewer']);
    });
}
```

---

## 8. Edge Cases

| Skenario Edge Case | Perilaku Sistem yang Diharapkan |
| :--- | :--- |
| Guru PJ sedang membuka halaman detail, lalu pengaju siswa sempat menekan **Batalkan** (`cancelled`) atau Guru PJ lain sudah memprosesnya lebih dulu | `lockForUpdate()` di dalam `DB::transaction` mendeteksi `status !== 'pending_guru'` dan mengembalikan error validasi bersih tanpa menimpa keputusan sebelumnya. |
| Guru PJ meneruskan pengajuan tanpa mengisi `review_note` | Proses tetap berhasil (`review_note = null`) karena catatan pemeriksaan bersifat opsional saat diteruskan. |
| Guru PJ menekan **Tolak** dengan `rejection_note` kosong atau kurang dari 5 karakter | Validasi menolak (`422`) dan mempertahankan input agar pemohon bisa membaca alasan penolakan yang jelas di `/lacak-tiket`. |
| Siswa B mencoba mengakses `GET /pengajuan-bantuan/{id}/dokumen` milik Siswa A atau warga sekitar | Controller memverifikasi otorisasi dan melempar **HTTP 403** karena hanya `guru_pj`, `kepala_sekolah`, atau pemilik `requester_user_id === auth()->id()` yang diizinkan. |
| Record database menunjuk `document_path` yang filenya sudah hilang dari storage | Controller mengembalikan **HTTP 404** yang rapi tanpa memunculkan stack trace server. |

---

## 9. Testing

Pengujian otomatis ditulis menggunakan PHPUnit (`tests/Feature/GuruPj/DonationRequestReviewTest.php`) dengan `RefreshDatabase` dan `Storage::fake('local')`:

- [x] **Otorisasi peran:** Hanya `guru_pj` yang dapat mengakses `/guru-pj/pengajuan-bantuan*`; peran `siswa`, `sekretaris`, dan `kepala_sekolah` menerima `403`.
- [x] **Daftar, filter, & auto-read notifikasi:** Filter status dan pencarian kode tiket berfungsi akurat; membuka `show` menandai notifikasi Guru PJ terkait `donation_request` sebagai `read_at != null`.
- [x] **Teruskan ke Kepala Sekolah:** Berhasil baik dengan `review_note` terisi maupun kosong (`null`); status menjadi `pending_kepsek`, `reviewed_by` & `reviewed_at` terisi, serta `DonationRequestForwardedNotification` terkirim ke semua `kepala_sekolah` aktif tanpa duplikasi.
- [x] **Tolak pengajuan:** Ditolak (`422`) bila `rejection_note` kosong atau `< 5` karakter; berhasil bila valid, status menjadi `rejected`, `rejection_note` tersimpan, dan Kepala Sekolah **tidak** menerima notifikasi penerusan.
- [x] **Guard status & concurrency:** Pengajuan berstatus `pending_kepsek`, `approved`, `rejected`, `disbursed`, dan `cancelled` menolak aksi `forward` maupun `reject`.
- [x] **Keamanan dokumen private:** `guru_pj`, `kepala_sekolah`, dan pemilik `requester_user_id` dapat mengunduh dokumen (`200`), sedangkan tamu/siswa lain ditolak (`403`/redirect login).
- [ ] **Manual UI Check:** Verifikasi tampilan daftar antrean, detail pemeriksaan, pratinjau dokumen, dan kartu aksi Guru PJ pada desktop & mobile sesuai `docs/design.md`.

---

## 10. Deployment

1. Pastikan tabel `donation_requests` (termasuk kolom `review_note` pada `DB-01`) dan `notifications` sudah terpasang, serta modul `US-13` dan `US-25` telah aktif.
2. Build aset dan jalankan pengujian:
   ```bash
   npm run build
   php artisan test --filter=DonationRequestReviewTest
   php artisan optimize:clear
   ```

---

## 11. Changelog & Catatan

- **2026-12-04 — Migrasi Tabel Daftar Pengajuan ke Yajra DataTables (`US-27`) & Sinkronisasi Auto-Disburse (`US-15`):**
  - `DonationRequestReviewController@index` melayani respons JSON Yajra DataTables (`#guru-bantuan-table`) dengan parameter pencarian custom `q`, serta mengirim variabel view via `compact(...)`.
  - Memperbarui catatan tampilan `show.blade.php` untuk menampilkan tautan Unduh Nota PDF saat status sudah `disbursed` pasca persetujuan Kepala Sekolah (`US-15`).
- **2026-11-29 — Implementasi & Verifikasi Selesai (`Done`):**
  - Membangun `App\Notifications\DonationRequestForwardedNotification` (`event_key: donation_request.forwarded:{id}:{reviewed_at_ts}`) dan `App\Services\Donations\DonationRequestReviewService` (`getStatusCounts()`, `getFilteredRequests()`, `forwardToKepalaSekolah()`, dan `rejectByGuruPj()`).
  - Membangun `App\Http\Controllers\DonationRequestReviewController` (`index`, `show` dengan auto-read notifikasi, `forward`, `reject`, `document` untuk stream aman disk `local`) beserta rute di `routes/web.php`.
  - Membangun view `resources/views/guru-pj/pengajuan-bantuan/index.blade.php` & `show.blade.php`, serta menautkan navbar Guru PJ dan link dokumen pribadi siswa.
  - Menulis `tests/Feature/GuruPj/DonationRequestReviewTest.php` (6 skenario); seluruh `php artisan test` lulus (`104 passed, 903 assertions`), `vendor/bin/pint` lulus, dan `npm run build` berhasil (`app-DOW4qC-g.js`, `app-DE7rVIpw.css`).

- **2026-11-26 — Pembuatan Tiket Lokal & Sinkronisasi ke Notion (`Not started`):**
  - Tiket `US-14` disusun sebagai penghubung antara `US-13` dan `US-15`, serta disinkronkan ke Project Board Notion **PagiBagi** ([US-14: Memeriksa Pengajuan Bantuan](https://app.notion.com/p/424269c75b52819aa16dd3c8ccfeaabb)).
  - Keputusan desain yang dikonfirmasi user:
    1. Kolom `review_note` bersifat **opsional** saat Guru PJ meneruskan pengajuan ke Kepala Sekolah (`pending_kepsek`), sedangkan `rejection_note` tetap **wajib** saat menolak.
    2. Dokumen pendukung (`document_path`) disimpan private dan hanya dapat dibuka oleh `guru_pj`, `kepala_sekolah`, serta siswa pemilik pengajuan melalui rute terautentikasi `bantuan.document`.

---

## 12. Definition of Done

- [x] `DonationRequestReviewController`, `DonationRequestReviewService`, dan `DonationRequestForwardedNotification` selesai diimplementasi sesuai standar `docs/arsitektur-dan-struktur-folder.md`.
- [x] Rute `/guru-pj/pengajuan-bantuan*` dan rute aman `/pengajuan-bantuan/{donationRequest}/dokumen` terdaftar di `routes/web.php`.
- [x] View `resources/views/guru-pj/pengajuan-bantuan/index.blade.php` dan `show.blade.php` selesai dibangun sesuai `docs/design.md`.
- [x] Seluruh automated test pada `DonationRequestReviewTest` lulus 100% (`php artisan test`).
- [ ] Pengujian manual penerusan (dengan & tanpa `review_note`), penolakan wajib alasan, unduh dokumen private, dan notifikasi Kepala Sekolah lulus tanpa error.
- [x] Dokumentasi tiket di Notion dan file lokal `docs/tickets/US-14-memeriksa-pengajuan-bantuan.md` diperbarui sesuai implementasi aktual dan status diubah menjadi `Done` (`Start value: 100`, `End value: 100`).
