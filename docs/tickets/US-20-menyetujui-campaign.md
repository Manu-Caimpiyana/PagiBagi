# US-20: Menyetujui Campaign Fundraising

- **Kode User Story:** `US-20` (PRD Bagian E — Stories 6.b, Prioritas PRD: **Must**)
- **Status:** `Done`
- **Priority:** `High`
- **Progress:** `Start value: 100` / `End value: 100`
- **Notion Ticket:** [US-20: Menyetujui Campaign Fundraising](https://app.notion.com/p/424269c75b5281329e1fe59227a128d9)
- **Dependensi / Prasyarat:** [DB-01: Fondasi Database 11 Tabel ERD, Model Eloquent & Seeder Awal](DB-01-fondasi-database-erd-dan-seeder.md), [US-01: Masuk Sesuai Peran (Login, Logout & Proteksi Peran)](US-01-masuk-sesuai-peran.md), [US-15: Menyetujui Pengajuan Bantuan](US-15-menyetujui-pengajuan-bantuan.md) (halaman pusat `/kepala-sekolah/persetujuan`), serta `US-19` (pembuatan & pengajuan campaign oleh Guru PJ) harus selesai terlebih dahulu.
- **Acuan Desain:** `docs/design.md` (*Warm Editorial & Pastoral School*)
- **Acuan Arsitektur:** `docs/arsitektur-dan-struktur-folder.md` & `docs/erd_PagiBagi.md`

---

## 1. Objective

Membangun fitur peninjauan dan keputusan **Persetujuan Campaign Fundraising** oleh **Kepala Sekolah** pada dashboard `/kepala-sekolah/persetujuan` agar hanya campaign yang sah dan telah disetujui Kepala Sekolah yang diaktifkan sebagai kantong dana penerima infak pada lembar setoran mingguan dan tampil di halaman publik.

**Cakupan Utama:**
- Melengkapi tab **Campaign** pada halaman pusat `/kepala-sekolah/persetujuan` (filter status: `pending_approval`, `active`, `rejected`, `completed`, `all`).
- Menampilkan detail pengajuan campaign: judul (`name`), kode & slug (`code`, `slug`), gambar sampul (`cover_path`), deskripsi, target nominal (`target_amount`), periode (`start_date` s/d `end_date`), dan pembuat (`creator.name`).
- Menyediakan aksi **Setujui Campaign (`active`)**: mengubah status dana campaign menjadi `active`, mencatat `approved_by` dan `approved_at`, sehingga dana campaign otomatis muncul sebagai kolom input di lembar setoran sekretaris (`US-04`/`US-05`) dan tampil di halaman publik (`US-21`).
- Menegakkan **penguncian parameter campaign aktif**: setelah status menjadi `active`, nilai `target_amount`, `start_date`, dan `end_date` terkunci permanen (tidak dapat diubah lagi).
- Menyediakan aksi **Tolak Campaign (`rejected`)** dengan alasan penolakan (`funds.rejection_note`) wajib diisi agar Guru PJ dapat merevisi dan mengajukan ulang (`US-19`).
- Mengirim notifikasi database ke Guru PJ (`created_by`) setelah keputusan diambil, dan menandai notifikasi Kepala Sekolah terkait campaign tersebut sebagai dibaca saat detail dibuka.

**Di Luar Cakupan US-20:**
- Pembuatan draft, pengajuan, revisi, dan **penutupan campaign (`completed`)** oleh Guru PJ (dicakup di tiket `US-19`).
- Tampilan progres publik & infak ke campaign (`US-21`).

---

## 2. Acceptance Criteria

- [x] Hanya `kepala_sekolah` yang dapat mengakses tab campaign dan rute `/kepala-sekolah/persetujuan/campaign/{fund}*` (`middleware(['isLoggedIn', 'role:kepala_sekolah'])`); peran lain menerima **HTTP 403**.
- [x] Tab **Campaign** pada `/kepala-sekolah/persetujuan?tab=campaign` hanya menampilkan dana bertipe `'campaign'` (tidak menampilkan dana tetap `'masjid'` dan `'pagi_berbagi'`), dilengkapi filter status (`pending_approval` sebagai prioritas utama, `active`, `rejected`, `completed`, `all`).
- [x] Mengakses detail/approve/reject untuk dana bertipe bukan `'campaign'` (`masjid` / `pagi_berbagi`) ditolak dengan **HTTP 404** atau **403**.
- [x] Saat halaman detail (`/kepala-sekolah/persetujuan/campaign/{fund}`) dibuka, notifikasi belum dibaca milik Kepala Sekolah yang merujuk pada `fund_id` tersebut otomatis ditandai dibaca (`read_at = now()`).
- [x] Aksi **Setujui** dan **Tolak** hanya diizinkan ketika `$fund->status === 'pending_approval'`. Campaign berstatus `draft`, `active`, `rejected`, `completed`, atau `cancelled` ditolak (`422`).
- [x] Saat **Setujui** dieksekusi dalam `DB::transaction` (`lockForUpdate()`):
  - Status berubah menjadi `'active'`, `approved_by = auth()->id()`, `approved_at = now()`, `rejection_note = null`.
  - Dana campaign otomatis terdeteksi oleh query dana aktif pada lembar setoran sekretaris (`US-04`/`US-05`) dan halaman campaign publik (`US-21`).
  - Notifikasi database (`CampaignDecidedNotification`) terkirim ke pembuat campaign (`created_by` / Guru PJ).
- [x] Setelah campaign berstatus `'active'`, kolom `target_amount`, `start_date`, dan `end_date` **terkunci permanen** (di-guard pada alur edit `US-19`).
- [x] Saat **Tolak:** kolom `funds.rejection_note` wajib diisi (minimal 5 karakter); status menjadi `'rejected'`, `approved_by = auth()->id()`, `approved_at = null`, dan notifikasi terkirim ke Guru PJ.
- [x] Seluruh tampilan mematuhi `docs/design.md` (latar `#FAF5EB`, kartu keputusan *Tactile Notebook* border `#2C343C`, tabel editorial bergaris `#DDD5C7`, badge status Soft Sky Blue / Soft Sage / Soft Coral, angka target & tanggal `tabular-nums`).

---

## 3. Table

> **Catatan Sinkronisasi:** Kolom `rejection_note` (`text`, `nullable`) telah ditambahkan pada tabel `funds` di `docs/erd_PagiBagi.md` dan tiket [DB-01](DB-01-fondasi-database-erd-dan-seeder.md) untuk menyimpan alasan penolakan campaign oleh Kepala Sekolah (`US-20`).

| Tabel | Akses | Kolom yang Dibaca / Diubah di US-20 |
| :--- | :--- | :--- |
| `funds` | Baca & Tulis | Filter `type = 'campaign'`; baca `code`, `name`, `slug`, `description`, `target_amount`, `start_date`, `end_date`, `cover_path`, `created_by`; update `status` (`active`/`rejected`), `approved_by`, `approved_at`, `rejection_note` |
| `users` | Baca | Nama Guru PJ pembuat (`creator`) & Kepala Sekolah penyetuju (`approver`) |
| `notifications` | Baca & Tulis | Tandai `read_at` milik Kepala Sekolah saat `show`; kirim notifikasi hasil keputusan ke `created_by` |

---

## 4. Controller & Route

### 4.1. Pemisahan Lapisan Class (`app/`)

| Lapisan | Class | Tanggung Jawab |
| :--- | :--- | :--- |
| **Controller** | `App\Http\Controllers\ApprovalController` | Menambahkan handling tab `campaign` pada `index()`, serta `showCampaign`, `approveCampaign`, dan `rejectCampaign`. |
| **Service** | `App\Services\Funds\CampaignApprovalService` | Menjalankan `approve()` dan `reject()` dengan validasi `type === 'campaign'` dan `status === 'pending_approval'` dalam `DB::transaction` + kirim notifikasi ke Guru PJ. |
| **Notification** | `App\Notifications\CampaignDecidedNotification` | Mengirim notifikasi database (`via: ['database']`) ke Guru PJ pembuat campaign. |

### 4.2. Daftar Route (`routes/web.php`)

Di dalam grup `Route::prefix('kepala-sekolah')->name('kepala-sekolah.')->middleware(['isLoggedIn', 'role:kepala_sekolah'])`:

| HTTP | URL | Named Route | Controller@Method | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/kepala-sekolah/persetujuan/campaign/{fund}` | `kepala-sekolah.persetujuan.campaign.show` | `ApprovalController@showCampaign` | Detail pengajuan campaign (target, periode, sampul, deskripsi) |
| `POST` | `/kepala-sekolah/persetujuan/campaign/{fund}/setujui` | `kepala-sekolah.persetujuan.campaign.approve` | `ApprovalController@approveCampaign` | Setujui campaign (`status = 'active'`) |
| `POST` | `/kepala-sekolah/persetujuan/campaign/{fund}/tolak` | `kepala-sekolah.persetujuan.campaign.reject` | `ApprovalController@rejectCampaign` | Tolak campaign disertai alasan wajib (`funds.rejection_note`) |

### 4.3. Aturan Validasi Input

- **Guard Tipe Dana (`ensureCampaignFund`):** jika `$fund->type !== 'campaign'`, panggil `abort(404)`.
- **`approveCampaign`:** memastikan `$fund->status === 'pending_approval'`, `target_amount > 0`, dan `start_date`/`end_date` terisi valid.
- **`rejectCampaign`:** `rejection_note`: `required|string|min:5|max:1000`.

---

## 5. View (Blade)

| File Blade | Elemen & Panduan Visual (`docs/design.md`) |
| :--- | :--- |
| `resources/views/kepala-sekolah/persetujuan/index.blade.php` *(diperluas)* | Mengaktifkan tab **Campaign** dengan tabel editorial (`JUDUL CAMPAIGN`, `PERIODE`, `TARGET NOMINAL`, `DIAJUKAN OLEH`, `STATUS`, dan tombol `Tinjau →`). |
| `resources/views/kepala-sekolah/persetujuan/campaign-show.blade.php` | Grid 2 kolom (`lg:grid-cols-12`):<br/>- **Kiri (`lg:col-span-7`):** Gambar sampul campaign (`cover_path`), judul, deskripsi lengkap, target nominal (`tabular-nums`), rentang tanggal (`start_date` – `end_date`), dan pembuat (`creator.name`).<br/>- **Kanan (`lg:col-span-5`):** Kartu keputusan *Tactile Notebook* (`#FFFFFF`, border `1.5px solid #2C343C`, `shadow-[0_3px_0_#2C343C]`):<br/>  - Jika `pending_approval`: Form **Setujui Campaign** (catatan info *"Setelah disetujui, target dan periode terkunci permanen serta campaign langsung menerima infak."* + tombol pill Sage/Terracotta *"Setujui & Aktifkan Campaign"*) dan Form **Tolak** (textarea `rejection_note` wajib + tombol pill Charcoal/Soft Coral *"Tolak Campaign"*).<br/>  - Jika sudah diputuskan (`active` / `rejected` / `completed`): ringkasan status keputusan *read-only* (+ alasan tolak bila `rejected`). |

---

## 6. Flow

```mermaid
flowchart TD
    A["Kepala Sekolah buka tab Campaign di /kepala-sekolah/persetujuan"] --> B["Klik Tinjau -> GET /campaign/{fund}"]
    B --> C{"type == campaign?"}
    C -- "Tidak" --> ERR0["HTTP 404"]
    C -- "Ya" --> D["Tandai notifikasi terkait dibaca; muat detail sampul, target, periode, deskripsi"]
    D --> E{"Status == pending_approval?"}
    E -- "Tidak" --> RO["Tampilkan mode read-only"]
    E -- "Ya" --> F{"Keputusan Kepala Sekolah?"}

    F -- "Setujui" --> G1["DB::transaction: status = active, approved_by, approved_at (target & periode terkunci)"]
    G1 --> G2["Campaign tampil di lembar setoran & halaman publik; kirim notifikasi ke Guru PJ"]

    F -- "Tolak" --> H1{"rejection_note terisi?"}
    H1 -- "Kosong" --> ERR1["Validasi tolak: alasan wajib diisi"]
    H1 -- "Terisi" --> H2["DB::transaction: status = rejected, simpan funds.rejection_note -> kirim notifikasi ke Guru PJ"]
```

---

## 7. Code / Example

### 7.1. Service Persetujuan Campaign (`app/Services/Funds/CampaignApprovalService.php`)

```php
public function approve(Fund $fund, User $kepalaSekolah): Fund
{
    return DB::transaction(function () use ($fund, $kepalaSekolah): Fund {
        $locked = Fund::query()
            ->whereKey($fund->id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($locked->type !== 'campaign' || $locked->status !== 'pending_approval') {
            throw ValidationException::withMessages([
                'status' => 'Hanya pengajuan campaign berstatus menunggu persetujuan yang dapat diaktifkan.',
            ]);
        }

        $locked->update([
            'status' => 'active',
            'approved_by' => $kepalaSekolah->id,
            'approved_at' => now(),
            'rejection_note' => null,
        ]);

        $locked->creator?->notify(new CampaignDecidedNotification($locked));

        return $locked->fresh(['creator', 'approver']);
    });
}

public function reject(Fund $fund, User $kepalaSekolah, string $rejectionNote): Fund
{
    return DB::transaction(function () use ($fund, $kepalaSekolah, $rejectionNote): Fund {
        $locked = Fund::query()
            ->whereKey($fund->id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($locked->type !== 'campaign' || $locked->status !== 'pending_approval') {
            throw ValidationException::withMessages([
                'status' => 'Hanya pengajuan campaign berstatus menunggu persetujuan yang dapat ditolak.',
            ]);
        }

        $locked->update([
            'status' => 'rejected',
            'approved_by' => $kepalaSekolah->id,
            'approved_at' => null,
            'rejection_note' => trim($rejectionNote),
        ]);

        $locked->creator?->notify(new CampaignDecidedNotification($locked));

        return $locked->fresh(['creator', 'approver']);
    });
}
```

---

## 8. Edge Cases

| Skenario Edge Case | Perilaku Sistem yang Diharapkan |
| :--- | :--- |
| Kepala Sekolah atau user lain mengakses `/kepala-sekolah/persetujuan/campaign/{id_dana_masjid}` | `ensureCampaignFund()` menolak dengan **HTTP 404** sehingga dana tetap (`masjid`, `pagi_berbagi`) tidak dapat diubah statusnya lewat endpoint campaign. |
| Campaign sudah `active`, lalu dicoba ditembak POST `/setujui` atau `/tolak` | Ditolak secara server-side (`422`) karena status bukan `pending_approval`. |
| Kepala Sekolah menekan **Tolak** tanpa mengisi alasan (`rejection_note`) | Validasi menolak (`min:5`) dan mempertahankan halaman agar Guru PJ menerima alasan penolakan yang jelas di `US-19`. |
| Campaign berstatus `active` dan masa berlakunya sudah lewat (`end_date < today`), apakah otomatis tutup? | Tidak otomatis tanpa aksi Guru PJ: sesuai PRD, penutupan status menjadi `completed` dilakukan oleh Guru PJ pada alur `US-19`. |

---

## 9. Testing

Pengujian otomatis ditulis menggunakan PHPUnit (`tests/Feature/KepalaSekolah/CampaignApprovalTest.php`) dengan `RefreshDatabase`:

- [x] **Otorisasi peran & tipe dana:** Hanya `kepala_sekolah` yang dapat mengakses `/kepala-sekolah/persetujuan/campaign*`; dana `masjid`/`pagi_berbagi` mengembalikan `404`.
- [x] **Setujui campaign:**
  - Status berubah menjadi `active`, `approved_by` & `approved_at` tercatat, `rejection_note` `null`.
  - Dana campaign muncul dalam query `Fund::where('status', 'active')` untuk lembar setoran sekretaris.
  - Notifikasi terkirim ke pembuat campaign (`created_by` / Guru PJ).
- [x] **Tolak campaign:** Ditolak jika `rejection_note` kosong; berhasil jika diisi (`status = rejected`, `funds.rejection_note` tersimpan, notifikasi terkirim ke Guru PJ).
- [x] **Status guard:** Campaign berstatus `draft`, `active`, `rejected`, `completed`, dan `cancelled` menolak `approve` dan `reject`.
- [ ] **Manual UI Check:** Uji tab Campaign, detail sampul/target/periode, setujui campaign, dan tolak campaign pada desktop & mobile sesuai `docs/design.md`.

---

## 10. Deployment

1. Pastikan migrasi terbaru **`DB-01`** (termasuk kolom `funds.rejection_note`) sudah diterapkan di MySQL, serta tiket **`US-01`**, **`US-15`**, dan **`US-19`** telah terpasang.
2. Pastikan symbolic link storage publik aktif agar gambar sampul campaign (`cover_path`) tampil di detail persetujuan:
   ```bash
   php artisan storage:link
   ```
3. Jalankan pengujian dan bersihkan cache:
   ```bash
   php artisan test --filter=CampaignApprovalTest
   php artisan optimize:clear
   ```

---

## 11. Changelog & Catatan

- **2026-11-26 — Pembuatan Tiket Lokal & Sinkronisasi ke Notion (`Not started`):**
  - Tiket `US-20` disusun bersama rangkaian tiket Dashboard Kepala Sekolah (`US-15`, `US-17`, `US-20`) dan disinkronkan di lokal serta Project Board Notion **PagiBagi** ([US-20: Menyetujui Campaign Fundraising](https://app.notion.com/p/424269c75b5281329e1fe59227a128d9)).
  - Keputusan desain yang dikonfirmasi user:
    1. Menambahkan kolom **`funds.rejection_note`** (`text`, nullable) pada `docs/erd_PagiBagi.md` dan `DB-01` untuk menyimpan alasan penolakan campaign.
    2. Setelah campaign berstatus `active`, `target_amount`, `start_date`, dan `end_date` **terkunci permanen**.
    3. Aksi penutupan campaign (`completed`) oleh Guru PJ dipisahkan ke tiket `US-19`.
    4. Keputusan langsung mengirim notifikasi database ke Guru PJ.

---

- **2026-11-29 — Implementasi & Verifikasi (`Done`):**
  - Mengimplementasikan `CampaignDecidedNotification`, `CampaignApprovalService` (`getStatusCounts()`, `getFilteredCampaigns()`, `approve()`, `reject()` dengan guard `type === 'campaign'` & `status === 'pending_approval'`), serta memperluas `ApprovalController` (`showCampaign`, `approveCampaign`, `rejectCampaign`) dan 3 route `kepala-sekolah.persetujuan.campaign.*`.
  - Mengaktifkan tab **Campaign** pada `resources/views/kepala-sekolah/persetujuan/index.blade.php` dan membangun `campaign-show.blade.php` sesuai `docs/design.md`.
  - Menambahkan 5 feature test pada `tests/Feature/KepalaSekolah/CampaignApprovalTest.php`; hasil `php artisan test`: `136 passed (1279 assertions)`, `vendor/bin/pint` passed, dan `npm run build` berhasil.

## 12. Definition of Done

- [x] Sinkronisasi kolom `funds.rejection_note` di `erd_PagiBagi.md` & `DB-01` selesai dan ter-migrate.
- [x] `ApprovalController` (`showCampaign`, `approveCampaign`, `rejectCampaign`), `CampaignApprovalService`, dan `CampaignDecidedNotification` selesai diimplementasi.
- [x] Tab Campaign pada `index.blade.php` dan view `campaign-show.blade.php` selesai dibangun sesuai `docs/design.md`.
- [x] Seluruh automated test pada `CampaignApprovalTest` lulus 100% (`php artisan test`).
- [ ] Pengujian manual persetujuan campaign, penolakan dengan alasan, dan verifikasi munculnya dana campaign di list aktif lulus tanpa error.
- [x] Dokumentasi tiket di Notion dan file lokal `docs/tickets/US-20-menyetujui-campaign.md` diperbarui sesuai implementasi aktual dan status diubah menjadi `Done` (`Start value: 100`, `End value: 100`).
