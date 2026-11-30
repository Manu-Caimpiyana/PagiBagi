# US-25: Notifikasi di Dashboard

- **Kode User Story:** `US-25` (PRD Bagian E — Stories 8.a, Prioritas PRD: **Must**)
- **Status:** `Done`
- **Priority:** `High`
- **Progress:** `Start value: 100` / `End value: 100`
- **Notion Ticket:** [US-25: Notifikasi di Dashboard](https://app.notion.com/p/424269c75b52813983d5fff0cdc342a8)
- **Dependensi / Prasyarat:** [DB-01: Fondasi Database 11 Tabel ERD, Model Eloquent & Seeder Awal](DB-01-fondasi-database-erd-dan-seeder.md), [US-01: Masuk Sesuai Peran (Login, Logout & Proteksi Peran)](US-01-masuk-sesuai-peran.md), serta modul pemicu kejadian ([US-10](US-10-daftar-setoran-guru-pj.md), [US-11](US-11-memverifikasi-setoran.md), [US-15](US-15-menyetujui-pengajuan-bantuan.md), [US-16](US-16-membuat-laporan-pengeluaran.md), [US-17](US-17-menyetujui-pengeluaran.md), [US-20](US-20-menyetujui-campaign.md), serta `US-08`, `US-09`, `US-13`, `US-14`, `US-19`).
- **Acuan Desain:** `docs/design.md` (*Warm Editorial & Pastoral School*)
- **Acuan Arsitektur:** `docs/arsitektur-dan-struktur-folder.md` & `docs/erd_PagiBagi.md`

---

## 1. Objective

Membangun pusat notifikasi dalam aplikasi (*in-app notifications*) di dashboard **Guru PJ**, **Kepala Sekolah**, dan **Sekretaris** sehingga setiap data yang membutuhkan verifikasi, persetujuan, atau tindak lanjut revisi langsung terlihat melalui ikon lonceng navbar, diperbarui otomatis tanpa muat ulang manual setiap **30 detik**, membuka item yang tepat, dan dijamin bebas notifikasi ganda.

**Cakupan Utama:**
- Menyediakan komponen lonceng notifikasi pada navbar internal (`layouts/app.blade.php`) khusus untuk peran **`guru_pj`**, **`kepala_sekolah`**, dan **`sekretaris`** dengan badge jumlah belum dibaca (`tabular-nums`) dan dropdown 10 notifikasi terbaru beserta tombol **"Tandai semua dibaca"**.
- Menjalankan **polling berkala setiap 30 detik** via **Vanilla JS + Fetch API** ke `GET /notifikasi/ringkasan`, yang otomatis jeda saat tab browser tidak aktif (`document.hidden`) dan langsung menyegarkan saat tab kembali aktif.
- Menyediakan halaman penuh **`/notifikasi`** (`notifikasi.index`) dengan filter tab *Belum Dibaca* / *Semua* dan pagination standar Laravel.
- Menyediakan mekanisme klik notifikasi (`GET /notifikasi/{notification}/buka`) yang memvalidasi kepemilikan user, menandai `read_at = now()`, dan mengarahkan ke `target_url` internal yang aman.
- Membangun `NotificationDispatcherService` dengan **deduplikasi berbasis `event_key` unik** agar satu kejadian (termasuk *double-click* atau *retry*) tidak pernah menghasilkan notifikasi ganda, sekaligus tetap menerbitkan notifikasi baru bila terjadi pengiriman ulang pasca-revisi.

**Di Luar Cakupan US-25:**
- Notifikasi eksternal via WhatsApp, SMS, atau Email (eksplisit di luar cakupan tahap awal pada PRD Bagian C).
- Lonceng notifikasi untuk peran `siswa` (hanya `guru_pj`, `kepala_sekolah`, dan `sekretaris`).

---

## 2. Acceptance Criteria

- [x] Komponen lonceng notifikasi pada navbar internal hanya tampil untuk peran **`guru_pj`**, **`kepala_sekolah`**, dan **`sekretaris`**; peran `siswa` tidak menampilkan lonceng dan ditolak **HTTP 403** bila mengakses `/notifikasi*`.
- [x] Angka pada badge lonceng selalu sama persis dengan jumlah baris `notifications` milik user login yang memiliki `read_at IS NULL`.
- [x] Pembaruan berkala (Vanilla JS + Fetch API) memanggil `GET /notifikasi/ringkasan` setiap **30 detik** saat tab aktif (`! document.hidden`) dan memperbarui badge serta isi dropdown tanpa muat ulang halaman; interval berhenti bersih bila sesi berakhir (`401`/`419`).
- [x] Klik pada salah satu item notifikasi mengarah ke `GET /notifikasi/{notification}/buka`, menandai `read_at = now()`, lalu melakukan redirect aman ke `target_url` item tersebut (hanya mengizinkan path internal, menolak URL eksternal/*open redirect*).
- [x] Mengakses notifikasi milik pengguna lain melalui manipulasi UUID URL ditolak dengan **HTTP 404** atau **HTTP 403**.
- [x] Tersedia tombol **"Tandai semua dibaca"** (`POST /notifikasi/baca-semua`) baik di dropdown lonceng maupun di halaman `/notifikasi`, yang mengisi `read_at = now()` hanya untuk notifikasi belum dibaca milik user yang sedang login.
- [x] Halaman `/notifikasi` (`notifikasi.index`) menampilkan daftar seluruh riwayat notifikasi dengan tab filter **Belum Dibaca** dan **Semua**, beserta pagination standar Laravel (`withQueryString()`).
- [x] **Anti-duplikasi (`event_key`):** `NotificationDispatcherService::dispatchUnique()` memastikan satu kejadian (`event_key` yang sama untuk penerima yang sama) tidak membuat baris ganda di tabel `notifications`, sementara kejadian revisi/pengiriman ulang memiliki `event_key` baru (mis. memakai timestamp/versi `submitted_at` atau `updated_at`) sehingga tetap membuat notifikasi baru.
- [x] Seluruh modul terkait (`US-08`, `US-09`, `US-11`, `US-13`, `US-14`, `US-15`, `US-16`, `US-17`, `US-19`, `US-20`) memakai struktur payload JSON `BaseAppNotification` dan `NotificationDispatcherService` yang seragam.
- [x] Seluruh tampilan mematuhi `docs/design.md` (badge lonceng Terracotta `#E87B5A`, dropdown kartu *Tactile Notebook* `#FFFFFF` border `#2C343C` `shadow-[0_3px_0_#2C343C]`, highlight item belum dibaca Soft Sky Blue `#E7F1FC/60`, halaman `/notifikasi` berlatar `#FAF5EB` dan bergaris `#DDD5C7`, tanpa jQuery).

---

## 3. Table

> **Catatan Dependensi:** Menggunakan tabel polimorfik `notifications` yang sudah didefinisikan pada tiket [DB-01](DB-01-fondasi-database-erd-dan-seeder.md). Tiket `US-25` **tidak memerlukan migrasi atau perubahan skema tabel baru** karena `event_key`, `category`, dan `target_url` disimpan dalam kolom `notifications.data` (JSON).

### 3.1. Tabel `notifications` (Baca & Tulis Utama)

| Kolom | Tipe Data | Constraint | Penggunaan di US-25 |
| :--- | :--- | :--- | :--- |
| `id` | `uuid` | `PK` | Parameter route `{notification}` pada `GET /notifikasi/{notification}/buka` |
| `type` | `string (varchar)` | `NOT NULL` | FQCN class notifikasi Laravel (`App\Notifications\...`) |
| `notifiable_type` | `string (varchar)` | `INDEX` | `'App\\Models\\User'` |
| `notifiable_id` | `bigint unsigned` | `INDEX` | ID penerima (`guru_pj`, `kepala_sekolah`, atau `sekretaris`) |
| `data` | `text` | `NOT NULL` | JSON terstruktur standar: `event_key`, `category`, `action`, `title`, `message`, `target_url`, `entity_type`, `entity_id` |
| `read_at` | `timestamp` | `NULLABLE` | `NULL` = belum dibaca (dihitung pada badge lonceng); diisi `now()` saat dibuka atau *Tandai semua dibaca* |

### 3.2. Standar Matriks Kejadian & `event_key` Lintas Tiket

| Kejadian Pemicu | Penerima | `target_url` | Format `event_key` |
| :--- | :--- | :--- | :--- |
| Setoran dikirim / dikirim ulang (`US-08`, `US-09`) | Semua `guru_pj` aktif | `/guru-pj/verifikasi/{submission}` | `submission.submitted:{id}:{submitted_at_ts}` |
| Pengajuan bantuan masuk (`US-13`) | Semua `guru_pj` aktif | `/guru-pj/pengajuan-bantuan/{id}` | `donation_request.created:{id}` |
| Pengajuan bantuan diteruskan Guru PJ (`US-14`) | Semua `kepala_sekolah` aktif | `/kepala-sekolah/persetujuan/bantuan/{id}` | `donation_request.forwarded:{id}:{reviewed_at_ts}` |
| Keputusan Kepsek atas Pengajuan Bantuan (`US-15`) | Semua `guru_pj` aktif | `/guru-pj/pengeluaran/tambah?donation_request_id={id}` (disetujui) / `/guru-pj/pengajuan-bantuan/{id}` | `donation_request.decided:{id}:{status}:{approved_at_ts}` |
| Laporan pengeluaran diajukan (`US-16`) | Semua `kepala_sekolah` aktif | `/kepala-sekolah/persetujuan/pengeluaran/{id}` | `expense.submitted:{id}:{updated_at_ts}` |
| Keputusan Kepsek atas Pengeluaran (`US-17`) | Pembuat laporan (`created_by`) | `/guru-pj/pengeluaran/{id}` | `expense.decided:{id}:{status}:{ts}` |
| Campaign diajukan (`US-19`) | Semua `kepala_sekolah` aktif | `/kepala-sekolah/persetujuan/campaign/{id}` | `campaign.submitted:{id}:{updated_at_ts}` |
| Keputusan Kepsek atas Campaign (`US-20`) | Pembuat campaign (`created_by`) | `/guru-pj/campaign/{id}` | `campaign.decided:{id}:{status}:{ts}` |
| Setoran diverifikasi / diminta revisi (`US-11`) | Pengirim setoran (`submitted_by`) | `/sekretaris/setoran/{id}` | `submission.decided:{id}:{status}:{ts}` |

---

## 4. Controller & Route

### 4.1. Pemisahan Lapisan Class (`app/`)

| Lapisan | Class | Tanggung Jawab |
| :--- | :--- | :--- |
| **Controller** | `App\Http\Controllers\NotificationController` | Menangani `index`, `summary` (JSON polling), `open` (mark-read + redirect aman), dan `markAllAsRead`. |
| **Service** | `App\Services\Notifications\NotificationDispatcherService` | Menyediakan `dispatchUnique(iterable $recipients, BaseAppNotification $notification)` dengan `Cache::lock` + cek `event_key` agar bebas duplikasi, serta `markEntityNotificationsAsRead(User $user, string $entityType, int $entityId)`. |
| **Notification** | `App\Notifications\BaseAppNotification` | Base class Laravel Notification (`via: ['database']`) yang mewajibkan struktur payload seragam (`event_key`, `category`, `title`, `message`, `target_url`, `entity_type`, `entity_id`). |

### 4.2. Daftar Route (`routes/web.php`)

Di dalam grup `middleware(['isLoggedIn', 'role:guru_pj,kepala_sekolah,sekretaris'])` *(rute statis `/ringkasan` & `/baca-semua` wajib sebelum `{notification}`)*:

| HTTP | URL | Named Route | Controller@Method | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/notifikasi` | `notifikasi.index` | `NotificationController@index` | Halaman riwayat notifikasi penuh (tab *Belum Dibaca* / *Semua* + pagination) |
| `GET` | `/notifikasi/ringkasan` | `notifikasi.summary` | `NotificationController@summary` | Endpoint JSON untuk polling 30 detik (`unread_count` + 10 item terbaru) |
| `POST` | `/notifikasi/baca-semua` | `notifikasi.read-all` | `NotificationController@markAllAsRead` | Menandai seluruh notifikasi belum dibaca milik user sebagai dibaca |
| `GET` | `/notifikasi/{notification}/buka` | `notifikasi.open` | `NotificationController@open` | Validasi kepemilikan, tandai `read_at = now()`, & redirect ke `target_url` |

### 4.3. Aturan Keamanan & Validasi

- **Kepemilikan Notifikasi (`open`):** cari melalui `$request->user()->notifications()->whereKey($notificationId)->firstOrFail()` sehingga UUID notifikasi milik pengguna lain menghasilkan **404**.
- **Pencegahan Open Redirect:** sebelum redirect, pastikan `$targetUrl = $data['target_url'] ?? '/'` berawalan tepat satu `/` (`str_starts_with($targetUrl, '/') && ! str_starts_with($targetUrl, '//')`). Jika tidak valid, fallback ke `route($request->user()->dashboardRouteName())`.
- **Kontrak JSON `GET /notifikasi/ringkasan`:**
  ```json
  {
    "unread_count": 3,
    "items": [
      {
        "id": "9d4a2b10-...",
        "category": "submission",
        "title": "Setoran Baru dari PPLG XI-1",
        "message": "Setoran Jumat 27 Nov 2026 sebesar Rp 185.000 menunggu verifikasi.",
        "is_unread": true,
        "time_ago": "2 menit yang lalu",
        "open_url": "/notifikasi/9d4a2b10-.../buka"
      }
    ]
  }
  ```

---

## 5. View & Component (Blade)

| File Blade | Elemen & Panduan Visual (`docs/design.md`) |
| :--- | :--- |
| `resources/views/components/notification-bell.blade.php` | Komponen navbar internal (`layouts/app.blade.php`) yang hanya dirender untuk `guru_pj`, `kepala_sekolah`, `sekretaris`:<br/>- **Tombol Lonceng:** Ikon lonceng + badge angka Terracotta (`bg-[#E87B5A] text-white tabular-nums`), tersembunyi bila `unread_count === 0`.<br/>- **Dropdown *Tactile Notebook* (`#FFFFFF`, border `1.5px solid #2C343C`, `rounded-xl`, `shadow-[0_3px_0_#2C343C]`, lebar responsif):**<br/>  - Header dropdown: judul *"Notifikasi"* + tombol *"Tandai semua dibaca"* (fetch POST `/notifikasi/baca-semua`).<br/>  - Daftar maksimal 10 item terbaru: item belum dibaca berlatar Soft Sky Blue tipis (`bg-[#E7F1FC]/60`) dengan titik indikator Terracotta (`#E87B5A`), judul tebal, pesan ringkas 2 baris, dan waktu relatif (`diffForHumans()`).<br/>  - Footer dropdown: tautan **"Lihat semua notifikasi →"** ke `/notifikasi`.<br/>- **Vanilla JS Polling 30 Detik:** `setInterval(..., 30000)` memanggil `/notifikasi/ringkasan` hanya jika `!document.hidden`, dan mendengarkan `visibilitychange` untuk menyegarkan saat tab kembali aktif. |
| `resources/views/notifikasi/index.blade.php` | Halaman penuh berlatar `#FAF5EB` dengan eyebrow Terracotta `PUSAT PEMBERITAHUAN`, judul H2 *"Notifikasi Anda"*, tab filter editorial `Belum Dibaca` & `Semua`, tombol *"Tandai Semua Dibaca"*, daftar item editorial bergaris horizontal `#DDD5C7`, serta pagination Laravel standar (`withQueryString()`). |

---

## 6. Flow

```mermaid
flowchart TD
    A["Kejadian terjadi di modul (US-08, US-11, US-13..17, US-19..20)"] --> B["Panggil NotificationDispatcherService::dispatchUnique(recipients, notification)"]
    B --> C{"event_key sudah ada untuk penerima ini?"}
    C -- "Ya" --> SKIP["Lewati (cegah notifikasi ganda)"]
    C -- "Tidak" --> SAVE["Simpan ke tabel notifications (read_at = null)"]

    D["User login (guru_pj / kepala_sekolah / sekretaris) buka dashboard"] --> E["Tampilkan badge jumlah belum dibaca di lonceng navbar"]
    E --> F["Vanilla JS polling GET /notifikasi/ringkasan tiap 30 detik (saat tab aktif)"]
    F --> G{"Klik item notifikasi atau buka /notifikasi?"}
    G -- "Klik item" --> H["GET /notifikasi/{id}/buka -> tandai read_at = now() -> redirect aman ke target_url"]
    G -- "Klik Tandai semua dibaca" --> I["POST /notifikasi/baca-semua -> update semua read_at = now()"]
```

---

## 7. Code / Example

### 7.1. Service Anti-Duplikasi Notifikasi (`app/Services/Notifications/NotificationDispatcherService.php`)

```php
<?php

namespace App\Services\Notifications;

use App\Models\User;
use App\Notifications\BaseAppNotification;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Cache;

class NotificationDispatcherService
{
    public function dispatchUnique(iterable $recipients, BaseAppNotification $notification): void
    {
        $eventKey = $notification->eventKey();

        foreach ($recipients as $recipient) {
            if (! $recipient instanceof User || ! $recipient->is_active) {
                continue;
            }

            $lockKey = 'notif_dedup:' . $recipient->id . ':' . sha1($eventKey);

            Cache::lock($lockKey, 10)->block(3, function () use ($recipient, $notification, $eventKey): void {
                $alreadyExists = DatabaseNotification::query()
                    ->where('notifiable_type', User::class)
                    ->where('notifiable_id', $recipient->id)
                    ->where('data->event_key', $eventKey)
                    ->exists();

                if (! $alreadyExists) {
                    $recipient->notify($notification);
                }
            });
        }
    }

    public function markEntityNotificationsAsRead(User $user, string $entityType, int $entityId): void
    {
        $user->unreadNotifications()
            ->where('data->entity_type', $entityType)
            ->where('data->entity_id', $entityId)
            ->update(['read_at' => now()]);
    }
}
```

### 7.2. Controller Notifikasi (`app/Http/Controllers/NotificationController.php`)

```php
public function open(Request $request, string $notificationId): RedirectResponse
{
    $notification = $request->user()
        ->notifications()
        ->whereKey($notificationId)
        ->firstOrFail();

    if (is_null($notification->read_at)) {
        $notification->markAsRead();
    }

    $targetUrl = (string) ($notification->data['target_url'] ?? '');
    $isSafeInternalPath = str_starts_with($targetUrl, '/') && ! str_starts_with($targetUrl, '//');

    if (! $isSafeInternalPath) {
        return redirect()->route($request->user()->dashboardRouteName());
    }

    return redirect()->to($targetUrl);
}
```

---

## 8. Edge Cases

| Skenario Edge Case | Perilaku Sistem yang Diharapkan |
| :--- | :--- |
| Request pemicu terkirim dua kali bersamaan (*double-click* / *retry* jaringan) dengan `event_key` sama | `Cache::lock` + pengecekan `where('data->event_key', $eventKey)` pada `NotificationDispatcherService` mencegah terciptanya baris notifikasi ganda. |
| Sekretaris mengirim revisi ulang setoran (`US-09`), atau Guru PJ mengajukan ulang pengeluaran yang sempat ditolak (`US-16`) | Timestamp baru menghasilkan `event_key` baru sehingga Guru PJ / Kepala Sekolah tetap menerima notifikasi baru. |
| User membuka notifikasi lama yang entitasnya sudah selesai diproses di tab lain | `open()` tetap menandai `read_at = now()` lalu mengarahkan ke halaman detail (yang sudah menangani mode *read-only* pada `US-11`/`US-15`/`US-17`/`US-20`). |
| User mencoba menebak UUID notifikasi milik user lain (`/notifikasi/{uuid_orang}/buka`) | Query `$request->user()->notifications()->whereKey(...)` mengembalikan **404 Not Found** (aman dari IDOR). |
| Payload `target_url` dimanipulasi menjadi URL eksternal (`https://evil.test`) | Validasi internal path menolak URL eksternal dan mengarahkan balik ke dashboard peran user. |
| Sesi user habis saat tab dibiarkan terbuka dan polling 30 detik berjalan di background | Endpoint `/notifikasi/ringkasan` mengembalikan `302`/`401`/`419`; script Vanilla JS menghentikan `setInterval` agar tidak membanjiri server atau menampilkan error loop. |
| Peran `siswa` mencoba membuka `/notifikasi` atau `/notifikasi/ringkasan` | Middleware `role:guru_pj,kepala_sekolah,sekretaris` menolak dengan **HTTP 403**. |

---

## 9. Testing

Pengujian otomatis ditulis menggunakan PHPUnit (`tests/Feature/Notifications/NotificationCenterTest.php`) dengan `RefreshDatabase`:

- [x] **Otorisasi peran:** `guru_pj`, `kepala_sekolah`, dan `sekretaris` dapat mengakses `/notifikasi`, `/notifikasi/ringkasan`, `/notifikasi/baca-semua`, dan `/notifikasi/{id}/buka`; peran `siswa` mendapat `403`.
- [x] **Anti-duplikasi `NotificationDispatcherService`:** Memanggil `dispatchUnique()` dua kali dengan `event_key` yang sama untuk penerima sama hanya membuat tepat **1 baris** di `notifications`; `event_key` berbeda (mis. kirim ulang revisi) membuat baris ke-2.
- [x] **Akurasi polling JSON (`GET /notifikasi/ringkasan`):** Mengembalikan `unread_count` yang persis sama dengan jumlah `read_at IS NULL` milik user login dan maksimal 10 item terbaru.
- [x] **Klik & tandai dibaca (`GET /notifikasi/{id}/buka`):** Mengisi `read_at`, menurunkan `unread_count`, dan mengarahkan ke `target_url` internal; UUID milik user lain mengembalikan `404`; `target_url` eksternal ditolak aman ke dashboard peran.
- [x] **Tandai semua dibaca (`POST /notifikasi/baca-semua`):** Mengisi `read_at` seluruh notifikasi belum dibaca milik user login tanpa menyentuh notifikasi milik user lain.
- [x] **Filter halaman `/notifikasi`:** Tab *Belum Dibaca* hanya menampilkan `read_at IS NULL`, sedangkan *Semua* menampilkan seluruh notifikasi terpaginasi.
- [ ] **Manual UI Check:** Uji lonceng navbar, dropdown, klik notifikasi, tombol tandai semua dibaca, serta amati network tab polling 30 detik (dan jeda saat tab pindah ke background) pada 3 peran.

---

## 10. Deployment

1. Pastikan tiket prasyarat **`DB-01`** dan **`US-01`** sudah terpasang.
2. Untuk MySQL 5.7+ / 8.0, pastikan `notifications.data` valid JSON (query `data->event_key` pada `notifiable_id` berjalan cepat menggunakan indeks komposit `(notifiable_type, notifiable_id)`).
3. Build aset frontend dan bersihkan cache:
   ```bash
   npm run build
   php artisan test --filter=NotificationCenterTest
   php artisan optimize:clear
   ```

---

## 11. Changelog & Catatan

- **2026-11-26 — Pembuatan Tiket Lokal & Sinkronisasi ke Notion (`Not started`):**
  - Tiket `US-25` dibuat di repositori lokal (`docs/tickets/US-25-notifikasi-di-dashboard.md`) dan disinkronkan ke Project Board Notion **PagiBagi** ([US-25: Notifikasi di Dashboard](https://app.notion.com/p/424269c75b52813983d5fff0cdc342a8)).
  - Keputusan desain yang dikonfirmasi user:
    1. Lonceng notifikasi aktif untuk **3 peran**: `guru_pj`, `kepala_sekolah`, dan `sekretaris`.
    2. Pembaruan berkala menggunakan **Vanilla JS + Fetch API polling setiap 30 detik** (otomatis jeda saat `document.hidden`).
    3. UI mencakup **dropdown lonceng (10 terbaru + Tandai semua dibaca)** dan **halaman penuh `/notifikasi`**.
    4. Pencegahan notifikasi ganda memakai **deduplikasi `event_key` unik per kejadian**.

---

- **2026-11-29 — Implementasi & Verifikasi (`Done`):**
  - Mengimplementasikan `NotificationController` (`index`, `summary`, `open` dengan guard kepemilikan `404` & pencegahan *open redirect*, serta `markAllAsRead`) dan 4 route `notifikasi.*` untuk `guru_pj`, `kepala_sekolah`, dan `sekretaris`.
  - Membangun komponen `resources/views/components/notification-bell.blade.php` (badge Terracotta, dropdown *Tactile Notebook* 10 item terbaru, Vanilla JS polling 30 detik yang jeda saat `document.hidden`), mengintegrasikannya ke `components/navbar.blade.php`, dan membangun halaman penuh `resources/views/notifikasi/index.blade.php`.
  - Menambahkan 6 feature test pada `tests/Feature/Notifications/NotificationCenterTest.php`; hasil `php artisan test`: `161 passed (1455 assertions)`, `vendor/bin/pint` passed, dan `npm run build` berhasil.

## 12. Definition of Done

- [x] Prasyarat `DB-01` dan `US-01` sudah selesai dan berjalan normal.
- [x] `NotificationController`, `NotificationDispatcherService`, dan `BaseAppNotification` selesai diimplementasi dan terintegrasi pada seluruh pemicu notifikasi terkait.
- [x] Route `/notifikasi*` terdaftar di `routes/web.php` (rute statis sebelum `{notification}`) dengan middleware `role:guru_pj,kepala_sekolah,sekretaris`.
- [x] Komponen `components/notification-bell.blade.php` (disematkan di `components/navbar.blade.php`), script Vanilla JS polling 30 detik, dan halaman `notifikasi/index.blade.php` selesai dibangun sesuai `docs/design.md`.
- [x] Seluruh automated test pada `NotificationCenterTest` lulus 100% (`php artisan test`).
- [ ] Pengujian manual end-to-end (pemicu lintas peran, polling 30 detik, klik item -> mark read -> redirect, tandai semua dibaca, bebas duplikasi) lulus tanpa error.
- [x] Dokumentasi tiket di Notion dan file lokal `docs/tickets/US-25-notifikasi-di-dashboard.md` diperbarui sesuai implementasi aktual dan status diubah menjadi `Done` (`Start value: 100`, `End value: 100`).
