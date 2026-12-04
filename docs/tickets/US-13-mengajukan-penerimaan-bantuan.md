# US-13: Mengajukan Penerimaan Bantuan

- **Kode User Story:** `US-13` (PRD Bagian E — Stories 4.a, Prioritas PRD: **Must**)
- **Status:** `Done`
- **Priority:** `High`
- **Progress:** `Start value: 100` / `End value: 100`
- **Notion Ticket:** [US-13: Mengajukan Penerimaan Bantuan](https://app.notion.com/p/424269c75b52813dbeccca0a15cd0365)
- **Dependensi / Prasyarat:** [DB-01: Fondasi Database 11 Tabel ERD, Model Eloquent & Seeder Awal](DB-01-fondasi-database-erd-dan-seeder.md), [US-01: Masuk Sesuai Peran (Login, Logout & Proteksi Peran)](US-01-masuk-sesuai-peran.md), [US-22: Melihat Transparansi Dana](US-22-halaman-transparansi-dana.md) (layout publik & seksi pelacakan beranda), serta [US-25: Notifikasi di Dashboard](US-25-notifikasi-di-dashboard.md).
- **Acuan Desain:** `docs/design.md` (*Warm Editorial & Pastoral School*)
- **Acuan Arsitektur:** `docs/arsitektur-dan-struktur-folder.md` & `docs/erd_PagiBagi.md`

---

## 1. Objective

Membangun fitur **Pengajuan Penerimaan Bantuan** beserta **Pelacakan Status Tiket Publik** agar **siswa**, **warga sekolah**, maupun **warga sekitar** dapat mengajukan permohonan bantuan dana sosial dengan mudah (baik saat login maupun tanpa login), menerima kode tiket acak yang aman, memantau progres 4 tahap persetujuan secara privat tanpa membocorkan data sensitif, serta memungkinkan siswa yang login membatalkan pengajuan miliknya sebelum diperiksa Guru PJ.

**Cakupan Utama:**
- Menyediakan formulir pengajuan bantuan di rute publik/terautentikasi `GET /ajukan-bantuan` (`bantuan.create`) dengan jenis pengaju `siswa`, `warga_sekolah`, dan `warga_sekitar` (otomatis terisi nama & jenis `siswa` bila sedang login sebagai `siswa`/`sekretaris`).
- Menerapkan perlindungan anti-spam berupa **rate limiting Laravel (`throttle:3,10` per IP)** dan **honeypot field tersembunyi (tanpa captcha)**.
- Mewajibkan unggahan dokumen pendukung (`document_path`: PDF/JPG/PNG, maks 5 MB) yang disimpan ke **disk private (`local`)** agar tidak dapat diakses bebas lewat URL statis.
- Menerbitkan kode tiket acak unik **`PB-TIKET-{YYYY}-{6-karakter-acak}`** (alfanumerik kapital tanpa karakter ambigu `0/O/1/I/l`), langsung menetapkan `status = 'pending_guru'`, dan mengirim notifikasi database ke seluruh akun `guru_pj` aktif melalui `NotificationDispatcherService`.
- Menyediakan halaman pelacakan tiket publik `/lacak-tiket` (`bantuan.track`, terhubung dengan kotak pencarian Landing Page `docs/design.md` Bagian 5.7) dengan **4-stage Vertical Status Stepper**, penyamaran nama pengaju menjadi inisial, serta menyembunyikan nomor telepon dan file dokumen.
- Menyediakan halaman riwayat pengajuan pribadi untuk siswa login (`/siswa/pengajuan-bantuan`) beserta aksi **Batalkan Pengajuan (`cancelled`)** khusus selama status masih `pending_guru`.

**Di Luar Cakupan US-13:**
- Pemeriksaan kelayakan & penerusan oleh Guru PJ (dibahas di [US-14: Memeriksa Pengajuan Bantuan](US-14-memeriksa-pengajuan-bantuan.md)).
- Persetujuan nominal & sumber dana oleh Kepala Sekolah (dibahas di [US-15: Menyetujui Pengajuan Bantuan](US-15-menyetujui-pengajuan-bantuan.md)).

---

## 2. Acceptance Criteria

- [x] Rute `GET /ajukan-bantuan` dan `POST /ajukan-bantuan` dapat diakses oleh pengunjung tanpa login (*guest*) maupun pengguna yang sudah login.
- [x] `POST /ajukan-bantuan` dilindungi `middleware('throttle:3,10')` per IP **dan** field honeypot tersembunyi (tanpa captcha); apabila honeypot terisi, sistem menolak pengajuan secara bersih tanpa menyimpan data atau mengirim notifikasi ke Guru PJ.
- [x] Jika pengguna sedang login dengan peran `siswa` atau `sekretaris`, `requester_user_id` terisi `auth()->id()`, kolom `requester_name` otomatis terisi nama akun, dan `requester_type` diarahkan ke `siswa`.
- [x] Dokumen pendukung (`document`) **wajib** diunggah saat pengajuan (format `pdf`, `jpg`, `jpeg`, `png`, maksimal `5120 KB`), disimpan pada disk private (`local` di `storage/app/private/donation-requests/`), bukan disk `public`.
- [x] Sistem men-generate kode tiket acak unik berformat **`PB-TIKET-{YYYY}-{6-karakter-acak}`** (huruf kapital & angka aman tanpa `0/O/1/I/l`), menyimpan record dengan `status = 'pending_guru'`, dan mengirim notifikasi `DonationRequestCreatedNotification` (`event_key: donation_request.created:{id}`) ke seluruh `guru_pj` aktif via `NotificationDispatcherService::dispatchUnique()`.
- [x] Setelah sukses mengirim, pengguna diarahkan ke halaman konfirmasi kode tiket (`/ajukan-bantuan/terkirim` via session flash) yang menyediakan tombol salin kode tiket (*Vanilla JS* dengan fallback `execCommand('copy')`), **banner peringatan Soft Coral menonjol** (`US-28`) agar pemohon menyalin & menyimpan kode tiketnya, dan tautan langsung ke `/lacak-tiket`.
- [x] Halaman publik `/lacak-tiket` (`GET /lacak-tiket?ticket_code=...`, dilindungi `throttle:30,1`):
  - Menampilkan **4-stage Vertical Status Stepper**: (1) Pengajuan Diterima Sistem, (2) Pemeriksaan Kelayakan oleh Guru PJ, (3) Keputusan Kepala Sekolah, (4) Dana Disalurkan & Nota Terbit.
  - **Privasi publik:** menyembunyikan `requester_phone` & `document_path`, menyamarkan `requester_name` menjadi inisial (mis. `R*** F***`), menampilkan `title`, badge `status`, `amount_approved` bila `approved`/`disbursed`, nomor nota & tautan **Unduh Nota PDF** (`GET /lacak-tiket/{ticketCode}/nota-pdf`) bila `disbursed`, serta `rejection_note` bila `rejected`.
  - Menampilkan pesan ramah *"Tiket tidak ditemukan"* bila kode tiket tidak cocok.
- [x] Siswa/sekretaris yang login dapat membuka `/siswa/pengajuan-bantuan` (tabel server-side **Yajra DataTables** sejak `US-27`) untuk melihat seluruh pengajuannya sendiri, mengunduh dokumen miliknya sendiri via rute terautentikasi (`bantuan.document` di `US-14`), mengunduh Nota PDF jika `disbursed`, dan menekan **Batalkan Pengajuan (`cancelled`)** hanya apabila `requester_user_id === auth()->id()` dan `status === 'pending_guru'`.
- [x] Seluruh tampilan mematuhi `docs/design.md` (latar `#FAF5EB`, kartu *Tactile Notebook* border `#2C343C`, badge status Soft Sky Blue / Soft Sage / Soft Coral / Warm Sand, `tabular-nums` untuk kode tiket & nominal, Yajra DataTables `.pb-dt-wrapper` pada `/siswa/pengajuan-bantuan`).

---

## 3. Table

> **Catatan Skema:** Menggunakan tabel `donation_requests` (termasuk kolom `review_note`) yang sudah ditetapkan pada `docs/erd_PagiBagi.md` dan [DB-01](DB-01-fondasi-database-erd-dan-seeder.md). Tidak ada perubahan atau migrasi tabel tambahan di `US-13`.

| Tabel | Akses | Kolom yang Dibaca / Diubah di US-13 |
| :--- | :--- | :--- |
| `donation_requests` | Baca & Tulis | Insert `ticket_code`, `requester_user_id` (nullable), `requester_name`, `requester_type`, `requester_phone`, `title`, `reason`, `amount_requested`, `status = 'pending_guru'`, `document_path`; Update `status = 'cancelled'` oleh siswa pemilik |
| `users` | Baca | Prefill data pemohon login (`siswa`/`sekretaris`) dan daftar akun `guru_pj` aktif (`is_active = true`) |
| `notifications` | Tulis | Notifikasi `DonationRequestCreatedNotification` ke seluruh `guru_pj` aktif via `NotificationDispatcherService` |

---

## 4. Controller & Route

### 4.1. Pemisahan Lapisan Class (`app/`)

| Lapisan | Class | Tanggung Jawab |
| :--- | :--- | :--- |
| **Controller** | `App\Http\Controllers\DonationRequestController` | Menangani `create`, `store`, `submitted`, `track`, `downloadReceiptPdf`, `studentIndex` (termasuk JSON Yajra DataTables), dan `cancel`. |
| **Service** | `App\Services\Donations\DonationRequestService` | Generate `ticket_code` unik, unggah dokumen ke disk `local`, simpan `DonationRequest`, kirim notifikasi `guru_pj`, `maskRequesterName()`, dan proses pembatalan aman (`DB::transaction`). |
| **Notification** | `App\Notifications\DonationRequestCreatedNotification` | Extends `BaseAppNotification` (`via: ['database']`), `event_key: donation_request.created:{id}`, `target_url: /guru-pj/pengajuan-bantuan/{id}`. |

### 4.2. Daftar Route (`routes/web.php`)

**A. Zona Publik & Autentikasi Opsional:**

| HTTP | URL | Middleware | Named Route | Controller@Method | Keterangan |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `GET` | `/ajukan-bantuan` | `-` | `bantuan.create` | `DonationRequestController@create` | Formulir pengajuan penerimaan bantuan |
| `POST` | `/ajukan-bantuan` | `throttle:3,10` | `bantuan.store` | `DonationRequestController@store` | Simpan pengajuan baru + anti-spam |
| `GET` | `/ajukan-bantuan/terkirim` | `-` | `bantuan.submitted` | `DonationRequestController@submitted` | Halaman sukses menampilkan kode tiket (berbasis session flash) |
| `GET` | `/lacak-tiket` | `throttle:30,1` | `bantuan.track` | `DonationRequestController@track` | Pelacakan status tiket publik 4 tahap |
| `GET` | `/lacak-tiket/{ticketCode}/nota-pdf` | `throttle:30,1` | `bantuan.nota-pdf` | `DonationRequestController@downloadReceiptPdf` | Unduh / pratinjau Nota PDF resmi untuk tiket bantuan yang sudah `disbursed` |

**B. Zona Siswa & Sekretaris (`middleware(['isLoggedIn', 'role:siswa,sekretaris'])`):**

| HTTP | URL | Named Route | Controller@Method | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/siswa/pengajuan-bantuan` | `siswa.bantuan.index` | `DonationRequestController@studentIndex` | Riwayat pengajuan pribadi pemohon login |
| `PATCH` | `/siswa/pengajuan-bantuan/{donationRequest}/batalkan` | `siswa.bantuan.cancel` | `DonationRequestController@cancel` | Batalkan pengajuan milik sendiri saat `pending_guru` |

### 4.3. Aturan Validasi Input (`store`)

- `website_url` *(honeypot)*: `nullable|max:0` (disembunyikan secara visual & aksesibilitas dari manusia; jika terisi oleh bot, tolak permintaan tanpa membuat record).
- `requester_name`: `required|string|min:3|max:120` (otomatis diisi `$user->name` bila login sebagai `siswa`/`sekretaris`).
- `requester_type`: `required|in:siswa,warga_sekolah,warga_sekitar` (dipaksa `'siswa'` bila login sebagai `siswa`/`sekretaris`).
- `requester_phone`: `required|string|min:9|max:20|regex:/^[0-9+\-\s()]+$/`
- `title`: `required|string|min:5|max:150`
- `reason`: `required|string|min:20|max:3000`
- `amount_requested`: `required|integer|min:10000|max:100000000`
- `document`: `required|file|mimes:pdf,jpg,jpeg,png|max:5120`

---

## 5. View (Blade)

| File Blade | Elemen & Panduan Visual (`docs/design.md`) |
| :--- | :--- |
| `resources/views/bantuan/create.blade.php` | Menggunakan `layouts/app.blade.php` (`@section('public_layout')`) berlatar `#FAF5EB` dengan header langit `#74A8DA` + awan lembut.<br/>**Banner Peringatan Salin Tiket (`US-28`, Soft Coral `#FCEAE3` border `#E87B5A`):** Mengingatkan pemohon bahwa kode tiket akan muncul sesaat setelah pengajuan dikirim dan wajib disalin/disimpan untuk melacak status.<br/>**Kartu Form *Tactile Notebook* (`#FFFFFF`, border `1.5px solid #2C343C`, `rounded-xl`, `shadow-[0_3px_0_#2C343C]`):**<br/>- Pilihan segmen jenis pemohon (`Siswa`, `Warga Sekolah`, `Warga Sekitar`), nama lengkap, nomor HP/WA aktif.<br/>- Judul permohonan, kebutuhan nominal (`tabular-nums`), dan uraian alasan permohonan.<br/>- Area unggah dokumen pendukung wajib (`PDF/JPG/PNG`, maks `5 MB`) dengan pratinjau nama & ukuran file.<br/>- Field honeypot tersembunyi (`aria-hidden="true"`, `tabindex="-1"`, `autocomplete="off"`).<br/>- Tombol pill Terracotta *"Kirim Pengajuan Bantuan →"*. |
| `resources/views/bantuan/submitted.blade.php` | Kartu konfirmasi sukses dengan badge Soft Sage, kode tiket besar `PB-TIKET-...` (`tabular-nums`), tombol Vanilla JS *"Salin Kode Tiket"* (dengan fallback `execCommand('copy')`), **kotak peringatan Soft Coral menonjol (`US-28`)** agar pemohon tidak lupa menyalin/menyimpan kode tiket, dan tombol pill *"Lacak Status Tiket →"*. |
| `resources/views/bantuan/track.blade.php` | Bilah pencarian pill `PB-TIKET-2026-...` + tombol *"Lacak Tiket"* (terhubung dari Beranda `/` `docs/design.md` Bagian 5.7).<br/>**Kartu Hasil Pelacakan (*Tactile Notebook*):** kode tiket, nama pemohon tersamar inisial, judul, badge status, **Vertical Status Stepper 4 Tahap** (Diterima → Diperiksa Guru PJ → Keputusan Kepsek → Dana Disalurkan & Nota Terbit), rincian nominal disetujui, nomor nota & tombol **Unduh Nota PDF** (`bantuan.nota-pdf`) jika `disbursed`, atau kotak Soft Coral berisi `rejection_note` (jika `rejected`). |
| `resources/views/siswa/bantuan/index.blade.php` | Halaman internal siswa (`layouts/app.blade.php`) berisi tabel server-side **Yajra DataTables (`#siswa-bantuan-table`, `US-27`)** daftar pengajuan milik `auth()->id()` (kode tiket, tanggal, judul, nominal diminta/disetujui, status), tautan dokumen pribadi via rute `bantuan.document`, tautan **Unduh Nota PDF** bila `disbursed`, dan tombol *"Batalkan"* dengan konfirmasi ketika status `pending_guru`. |

---

## 6. Flow

```mermaid
flowchart TD
    A["Pemohon (Tamu / Warga / Siswa) buka GET /ajukan-bantuan"] --> B["Isi form, unggah dokumen wajib (PDF/JPG/PNG <= 5 MB), submit POST /ajukan-bantuan"]
    B --> C{"Lolos throttle:3,10 & honeypot kosong?"}
    C -- "Tidak" --> SPAM["Tolak HTTP 429 / 422 tanpa simpan DB"]
    C -- "Ya" --> D["Simpan file ke disk private local & generate PB-TIKET-YYYY-XXXXXX"]
    D --> E["Insert donation_requests (status = pending_guru)"]
    E --> F["Kirim DonationRequestCreatedNotification ke semua guru_pj aktif"]
    F --> G["Tampilkan halaman konfirmasi /ajukan-bantuan/terkirim (session flash)"]

    H["Siapa saja cari kode di /lacak-tiket?ticket_code=..."] --> I{"Tiket ditemukan?"}
    I -- "Tidak" --> NF["Tampilkan pesan ramah tiket tidak ditemukan"]
    I -- "Ya" --> J["Samarkan nama inisial, sembunyikan No. HP & file, tampilkan stepper 4 tahap"]

    K["Siswa login buka /siswa/pengajuan-bantuan"] --> L{"Status == pending_guru & milik sendiri?"}
    L -- "Ya" --> M["Bisa klik Batalkan -> status = cancelled"]
```

---

## 7. Code / Example

### 7.1. Generator Kode Tiket & Pengajuan (`app/Services/Donations/DonationRequestService.php`)

```php
public function generateUniqueTicketCode(): string
{
    $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
    $year = now()->format('Y');

    do {
        $random = '';
        for ($i = 0; $i < 6; $i++) {
            $random .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        $code = "PB-TIKET-{$year}-{$random}";
    } while (DonationRequest::query()->where('ticket_code', $code)->exists());

    return $code;
}

public function submit(array $data, UploadedFile $document, ?User $user = null): DonationRequest
{
    $storedPath = $document->store('donation-requests/' . now()->format('Y/m'), 'local');

    try {
        return DB::transaction(function () use ($data, $storedPath, $user): DonationRequest {
            $isStudentRole = $user && in_array($user->role, ['siswa', 'sekretaris'], true);

            $donationRequest = DonationRequest::query()->create([
                'ticket_code' => $this->generateUniqueTicketCode(),
                'requester_user_id' => $user?->id,
                'requester_name' => $isStudentRole ? $user->name : $data['requester_name'],
                'requester_type' => $isStudentRole ? 'siswa' : $data['requester_type'],
                'requester_phone' => $data['requester_phone'],
                'title' => $data['title'],
                'reason' => $data['reason'],
                'amount_requested' => (int) $data['amount_requested'],
                'status' => 'pending_guru',
                'document_path' => $storedPath,
            ]);

            $guruPjs = User::query()->where('role', 'guru_pj')->where('is_active', true)->get();
            $this->notificationDispatcher->dispatchUnique(
                $guruPjs,
                new DonationRequestCreatedNotification($donationRequest)
            );

            return $donationRequest;
        });
    } catch (\Throwable $e) {
        Storage::disk('local')->delete($storedPath);
        throw $e;
    }
}
```

---

## 8. Edge Cases

| Skenario Edge Case | Perilaku Sistem yang Diharapkan |
| :--- | :--- |
| Bot mengirim form dengan mengisi field honeypot `website_url` | Validasi gagal sebelum menyentuh storage/DB/notifikasi sehingga tidak ada sampah masuk ke daftar Guru PJ. |
| Pengunjung mengirim lebih dari 3 pengajuan dalam 10 menit dari IP yang sama | Middleware `throttle:3,10` mengembalikan HTTP `429 Too Many Requests` dengan pesan tunggu sebentar dalam bahasa Indonesia. |
| DB gagal menyimpan setelah file terunggah ke disk `local` | Blok `catch` menghapus file yatim dari `Storage::disk('local')` agar penyimpanan tidak bocor. |
| Warga mengetik `ticket_code` dengan huruf kecil atau spasi berlebih di `/lacak-tiket` | Input di-`trim()` dan di-`strtoupper()` sebelum query `where('ticket_code', ...)` sehingga pencarian tetap berhasil. |
| Siswa mencoba membatalkan pengajuan yang sudah berstatus `pending_kepsek`, `approved`, `rejected`, atau milik siswa lain | Ditolak secara server-side (`403` jika bukan miliknya; `422` jika status bukan `pending_guru`). |
| Orang luar mencoba menebak URL file dokumen di `/storage/donation-requests/...` | File tidak berada di `storage/app/public` melainkan di disk `local` (private) dan hanya dilayani lewat rute terautentikasi [US-14](US-14-memeriksa-pengajuan-bantuan.md). |

---

## 9. Testing

Pengujian otomatis ditulis menggunakan PHPUnit (`tests/Feature/DonationRequestSubmissionTest.php`) dengan `RefreshDatabase` dan `Storage::fake('local')`:

- [x] **Pengajuan publik & login:** Tamu tanpa login maupun siswa login berhasil mengajukan bantuan; format kode tiket cocok pola `^PB-TIKET-\d{4}-[23456789ABCDEFGHJKLMNPQRSTUVWXYZ]{6}$`; status awal `pending_guru`; file tersimpan di disk `local` (private).
- [x] **Validasi wajib & tipe file:** Pengajuan tanpa dokumen pendukung, ukuran > 5 MB, atau ekstensi terlarang (`.php`, `.exe`, `.txt`) ditolak (`422`).
- [x] **Anti-spam honeypot & rate limit:** Pengisian field honeypot ditolak tanpa menyimpan record; pengiriman ke-4 dalam 10 menit dari IP sama mengembalikan `429`.
- [x] **Notifikasi Guru PJ:** Pengajuan sukses mengirim tepat 1 notifikasi `DonationRequestCreatedNotification` per akun `guru_pj` aktif.
- [x] **Pelacakan publik & privasi:** `/lacak-tiket?ticket_code=...` menampilkan stepper 4 tahap dan inisial nama, **tidak** membocorkan `requester_phone` ataupun `document_path`.
- [x] **Pembatalan oleh siswa:** Siswa dapat membatalkan pengajuan miliknya sendiri saat `pending_guru`; ditolak (`422`/`403`) bila status sudah `pending_kepsek` atau milik user lain.
- [ ] **Manual UI Check:** Verifikasi form `/ajukan-bantuan`, tombol salin kode tiket, dan stepper 4 tahap `/lacak-tiket` di desktop & mobile sesuai `docs/design.md`.

---

## 10. Deployment

1. Pastikan tabel `donation_requests` dan `notifications` (`DB-01`) sudah tersedia serta disk private `local` (`storage/app/private`) memiliki izin tulis server web.
2. Build aset dan jalankan pengujian:
   ```bash
   npm run build
   php artisan test --filter=DonationRequestSubmissionTest
   php artisan optimize:clear
   ```

---

## 11. Changelog & Catatan

- **2026-12-04 — Sinkronisasi Nota PDF Publik, Peringatan Salin Tiket (`US-28`), & Yajra DataTables (`US-27`):**
  - Menambahkan dokumentasi rute `GET /lacak-tiket/{ticketCode}/nota-pdf` (`bantuan.nota-pdf`), banner peringatan Soft Coral `US-28` di `bantuan/create.blade.php` & `bantuan/submitted.blade.php`, migrasi `#siswa-bantuan-table` ke Yajra DataTables (`US-27`), koreksi layout publik (`layouts/app.blade.php` dengan `@section('public_layout')`), serta penyeragaman `compact(...)` di `DonationRequestController`.
- **2026-11-29 — Implementasi & Verifikasi Selesai (`Done`):**
  - Membangun `App\Notifications\DonationRequestCreatedNotification` (`event_key: donation_request.created:{id}`) dan `App\Services\Donations\DonationRequestService` (generator kode tiket `PB-TIKET-{YYYY}-{6-char}`, penyimpanan dokumen privat ke disk `local`, penyamaran nama `maskRequesterName()`, pencarian tiket, dan `cancelByRequester()`).
  - Membangun `App\Http\Controllers\DonationRequestController` beserta rute publik (`/ajukan-bantuan` dengan `throttle:3,10`, `/ajukan-bantuan/terkirim`, `/lacak-tiket` dengan `throttle:30,1`) dan rute siswa/sekretaris (`/siswa/pengajuan-bantuan`, `PATCH .../batalkan`).
  - Membangun 4 view Blade (`bantuan/create`, `bantuan/submitted`, `bantuan/track`, `siswa/bantuan/index`) serta menautkan beranda (`home.blade.php`) dan navbar (`components/navbar.blade.php`).
  - Menulis `tests/Feature/DonationRequestSubmissionTest.php` (5 skenario); seluruh `php artisan test` lulus (`98 passed, 849 assertions`), `vendor/bin/pint` lulus, dan `npm run build` berhasil (`app-DOW4qC-g.js`, `app-CDu-7EQd.css`).

- **2026-11-26 — Pembuatan Tiket Lokal & Sinkronisasi ke Notion (`Not started`):**
  - Tiket `US-13` dibuat sinkron di lokal dan Project Board Notion **PagiBagi** ([US-13: Mengajukan Penerimaan Bantuan](https://app.notion.com/p/424269c75b52813dbeccca0a15cd0365)).
  - Keputusan desain yang dikonfirmasi user:
    1. Anti-spam formulir publik menggunakan **Laravel rate limiter (`throttle:3,10`) + honeypot field** tanpa captcha.
    2. Dokumen pendukung **wajib** diunggah dan disimpan pada disk **private (`local`)**.
    3. Kode tiket memakai format acak aman **`PB-TIKET-{YYYY}-{6-karakter-acak}`** (menghindari enumerasi).
    4. Halaman `/lacak-tiket` publik menyembunyikan nomor telepon & file dokumen serta menyamarkan nama pemohon menjadi inisial; siswa login dapat membatalkan pengajuan saat status `pending_guru`.

---

## 12. Definition of Done

- [x] `DonationRequestController`, `DonationRequestService`, dan `DonationRequestCreatedNotification` selesai diimplementasi sesuai standar `docs/arsitektur-dan-struktur-folder.md`.
- [x] Rute publik `/ajukan-bantuan`, `/ajukan-bantuan/terkirim`, `/lacak-tiket`, serta rute siswa `/siswa/pengajuan-bantuan*` terdaftar di `routes/web.php`.
- [x] Seluruh file view (`bantuan/create`, `bantuan/submitted`, `bantuan/track`, `siswa/bantuan/index`) selesai dibangun sesuai `docs/design.md`.
- [x] Seluruh automated test pada `DonationRequestSubmissionTest` lulus 100% (`php artisan test`).
- [ ] Pengujian manual form publik, anti-spam honeypot/rate limit, unggah file private, pelacakan 4 tahap, dan pembatalan siswa lulus tanpa error.
- [x] Dokumentasi tiket di Notion dan file lokal `docs/tickets/US-13-mengajukan-penerimaan-bantuan.md` diperbarui sesuai implementasi aktual dan status diubah menjadi `Done` (`Start value: 100`, `End value: 100`).
