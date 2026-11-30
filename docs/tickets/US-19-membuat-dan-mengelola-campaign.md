# US-19: Membuat dan Mengelola Campaign

- **Kode User Story:** `US-19` (PRD Bagian E — Stories 6.a, Prioritas PRD: **Must**)
- **Status:** `Done`
- **Priority:** `High`
- **Progress:** `Start value: 100` / `End value: 100`
- **Notion Ticket:** [US-19: Membuat dan Mengelola Campaign](https://app.notion.com/p/424269c75b5281728395c7ed2dab264a)
- **Dependensi / Prasyarat:** [DB-01: Fondasi Database 11 Tabel ERD, Model Eloquent & Seeder Awal](DB-01-fondasi-database-erd-dan-seeder.md), [US-01: Masuk Sesuai Peran (Login, Logout & Proteksi Peran)](US-01-masuk-sesuai-peran.md), [US-20: Menyetujui Campaign Fundraising](US-20-menyetujui-campaign.md), serta [US-25: Notifikasi di Dashboard](US-25-notifikasi-di-dashboard.md).
- **Acuan Desain:** `docs/design.md` (*Warm Editorial & Pastoral School*)
- **Acuan Arsitektur:** `docs/arsitektur-dan-struktur-folder.md` & `docs/erd_PagiBagi.md`

---

## 1. Objective

Membangun modul **Pembuatan dan Pengelolaan Campaign Fundraising** untuk **Guru PJ** (`/guru-pj/campaign`) sehingga Guru PJ dapat merancang program penggalangan dana khusus (terpisah dari dana rutin), menyimpannya sebagai `draft`, mengajukannya ke Kepala Sekolah (`pending_approval`), merevisi bila ditolak (`rejected`), melakukan pembaruan informasi deskripsi/sampul secara aman setelah aktif (`active`), serta menutup campaign (`completed`) ketika target atau periode selesai.

**Cakupan Utama:**
- Menyediakan daftar campaign milik Guru PJ (`/guru-pj/campaign`) lengkap dengan status, periode, target vs saldo terkumpul (`verified_amount`), dan filter status (`all`, `draft`, `pending_approval`, `active`, `rejected`, `completed`, `cancelled`).
- Menyediakan form pembuatan & pengeditan campaign (`name`, `description`, `target_amount > 0`, `start_date`, `end_date`, serta gambar sampul `cover_path` **opsional** yang memakai ilustrasi *Warm Editorial* bawaan jika kosong), dengan pembuatan otomatis `code` unik (`CMP-{YYYY}-{NN}`) dan `slug` URL unik.
- Menyediakan aksi **Simpan Draft (`draft`)** dan **Ajukan ke Kepala Sekolah (`pending_approval`)** yang mengirim `CampaignSubmittedNotification` ke seluruh akun `kepala_sekolah` aktif.
- Menegakkan **penguncian parameter campaign `active`** sesuai `US-20`: setelah berstatus `active`, nilai `target_amount`, `start_date`, dan `end_date` terkunci permanen, namun Guru PJ **tetap dapat memperbarui `description` dan `cover_path`**.
- Menyediakan aksi **Tutup Campaign (`completed`)** untuk campaign `active` agar berhenti muncul sebagai kolom input setoran baru (sementara sisa saldo tetap bisa disalurkan melalui laporan pengeluaran biasa di `US-16`), serta **Batalkan Campaign (`cancelled`)** sebelum status `active`.

**Di Luar Cakupan US-19:**
- Persetujuan / penolakan campaign oleh Kepala Sekolah ([US-20: Menyetujui Campaign Fundraising](US-20-menyetujui-campaign.md)).
- Tampilan halaman publik & progres campaign ([US-21: Berinfak ke Campaign dan Memantau Progres](US-21-berinfak-ke-campaign-dan-progres.md)).

---

## 2. Acceptance Criteria

- [x] Seluruh rute `/guru-pj/campaign*` hanya dapat diakses oleh `guru_pj` (`middleware(['isLoggedIn', 'role:guru_pj'])`); peran lain menerima **HTTP 403**.
- [x] Daftar campaign hanya menampilkan dana dengan `type = 'campaign'` (tidak menampilkan dana tetap `masjid` dan `pagi_berbagi`). Mengakses `{fund}` yang bukan bertipe `'campaign'` menghasilkan **HTTP 404**.
- [x] Form pembuatan campaign memvalidasi `name` wajib, `description` wajib, `target_amount` bilangan bulat `> 0`, `start_date` wajib, `end_date >= start_date`, dan `cover` **opsional** (`nullable|image|mimes:jpg,jpeg,png,webp|max:3072`, disimpan ke disk `public` di `campaigns/`). Jika `cover_path` null, tampilan memakai ilustrasi *Warm Editorial* bawaan.
- [x] Sistem otomatis membuat `code` unik (`CMP-{YYYY}-{counter}`) dan `slug` unik berbasis `Str::slug($name)` dengan akhiran unik bila judul mirip sudah pernah ada.
- [x] Campaign berstatus `draft`, `pending_approval`, `rejected`, atau `cancelled` **tidak pernah muncul** di halaman publik `/campaign` maupun sebagai kolom input di lembar setoran sekretaris (`US-04`/`US-05`).
- [x] Saat `draft` atau `rejected`: Guru PJ dapat mengubah semua field dan menekan **Ajukan Persetujuan** (`status = 'pending_approval'`), yang mengirim `CampaignSubmittedNotification` (`event_key: campaign.submitted:{id}:{updated_at_ts}`, `target_url: /kepala-sekolah/persetujuan/campaign/{id}`) ke seluruh `kepala_sekolah` aktif via `NotificationDispatcherService::dispatchUnique()`.
- [x] Saat berstatus `active`: kolom `target_amount`, `start_date`, dan `end_date` **terkunci permanen** (field input *disabled* & ditolak/diabaikan di server jika dimodifikasi); Guru PJ hanya dapat memperbarui `description` dan `cover_path` (hapus file sampul lama dari disk `public` saat diganti).
- [x] Guru PJ dapat menekan **Tutup Campaign (`completed`)** khusus untuk campaign berstatus `active`: status menjadi `completed` dan dana tersebut langsung hilang dari pilihan kolom setoran baru, sementara sisa saldo tetap tampil untuk disalurkan via `US-16`.
- [x] Aksi **Batalkan Campaign (`cancelled`)** hanya diizinkan pada status `draft`, `pending_approval`, atau `rejected` (tidak boleh membatalkan campaign yang sudah `active` atau `completed`).
- [x] Seluruh tampilan mematuhi `docs/design.md` (latar `#FAF5EB`, kartu *Tactile Notebook* border `#2C343C`, progress bar Warm Sage/Terracotta, badge status sesuai palet, angka rupiah & periode `tabular-nums`).

---

## 3. Table

| Tabel | Akses | Kolom yang Dibaca / Diubah di US-19 |
| :--- | :--- | :--- |
| `funds` | Baca & Tulis | Filter `type = 'campaign'`; Insert/Update `code`, `name`, `slug`, `description`, `target_amount`, `start_date`, `end_date`, `status`, `cover_path`, `created_by`, `rejection_note` (direset saat diajukan ulang) |
| `submission_fund_totals` & `expenses` | Baca | Menghitung dana terkumpul & saldo campaign via `FundBalanceService` untuk ditampilkan di daftar/detail Guru PJ |
| `users` | Baca | Daftar akun `kepala_sekolah` aktif penerima notifikasi |
| `notifications` | Tulis | Notifikasi `CampaignSubmittedNotification` ke seluruh `kepala_sekolah` aktif |

---

## 4. Controller & Route

### 4.1. Pemisahan Lapisan Class (`app/`)

| Lapisan | Class | Tanggung Jawab |
| :--- | :--- | :--- |
| **Controller** | `App\Http\Controllers\CampaignManagementController` | Menangani `index`, `create`, `store`, `show`, `edit`, `update`, `submit`, `close`, dan `cancel`. |
| **Service** | `App\Services\Funds\CampaignManagementService` | Generate `code` & `slug` unik, manajemen file `cover_path`, guard status `draft`/`rejected`/`active`, pengiriman notifikasi `kepala_sekolah`, serta penutupan `completed`. |
| **Notification** | `App\Notifications\CampaignSubmittedNotification` | Extends `BaseAppNotification` (`via: ['database']`), `event_key: campaign.submitted:{id}:{updated_at_ts}`, `target_url: /kepala-sekolah/persetujuan/campaign/{id}`. |

### 4.2. Daftar Route (`routes/web.php`)

Di dalam grup `Route::prefix('guru-pj')->name('guru-pj.')->middleware(['isLoggedIn', 'role:guru_pj'])` *(rute statis `/tambah` wajib sebelum `{fund}`)*:

| HTTP | URL | Named Route | Controller@Method | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/guru-pj/campaign` | `guru-pj.campaign.index` | `CampaignManagementController@index` | Daftar seluruh campaign + saldo & filter status |
| `GET` | `/guru-pj/campaign/tambah` | `guru-pj.campaign.create` | `CampaignManagementController@create` | Form tambah campaign baru |
| `POST` | `/guru-pj/campaign` | `guru-pj.campaign.store` | `CampaignManagementController@store` | Simpan campaign sebagai `draft` atau langsung `pending_approval` |
| `GET` | `/guru-pj/campaign/{fund}` | `guru-pj.campaign.show` | `CampaignManagementController@show` | Detail campaign, progres terkumpul, & aksi |
| `GET` | `/guru-pj/campaign/{fund}/edit` | `guru-pj.campaign.edit` | `CampaignManagementController@edit` | Form edit (penuh saat `draft`/`rejected`; hanya deskripsi/sampul saat `active`) |
| `PUT` | `/guru-pj/campaign/{fund}` | `guru-pj.campaign.update` | `CampaignManagementController@update` | Simpan perubahan campaign |
| `POST` | `/guru-pj/campaign/{fund}/ajukan` | `guru-pj.campaign.submit` | `CampaignManagementController@submit` | Ajukan campaign `draft`/`rejected` ke Kepala Sekolah |
| `POST` | `/guru-pj/campaign/{fund}/tutup` | `guru-pj.campaign.close` | `CampaignManagementController@close` | Tutup campaign `active` menjadi `completed` |
| `POST` | `/guru-pj/campaign/{fund}/batalkan` | `guru-pj.campaign.cancel` | `CampaignManagementController@cancel` | Batalkan campaign sebelum `active` |

### 4.3. Aturan Validasi Input

- **Saat `draft` / `rejected` (`create` / `update`):**
  - `name`: `required|string|min:5|max:150`
  - `description`: `required|string|min:20|max:5000`
  - `target_amount`: `required|integer|min:10000|max:1000000000`
  - `start_date`: `required|date`
  - `end_date`: `required|date|after_or_equal:start_date`
  - `cover`: `nullable|image|mimes:jpg,jpeg,png,webp|max:3072`
  - `action`: `nullable|in:draft,submit`
- **Saat `active` (`update`):**
  - `description`: `required|string|min:20|max:5000`
  - `cover`: `nullable|image|mimes:jpg,jpeg,png,webp|max:3072`
  - Field `name`, `target_amount`, `start_date`, `end_date` diabaikan/ditolak perubahannya.

---

## 5. View (Blade)

| File Blade | Elemen & Panduan Visual (`docs/design.md`) |
| :--- | :--- |
| `resources/views/guru-pj/campaign/index.blade.php` | Header eyebrow Terracotta `GALANG DANA KHUSUS`, judul H2 *"Kelola Fundraising Campaign"*, tombol pill Terracotta *"+ Buat Campaign"*.<br/>Tab filter status + kartu/tabel editorial bergaris `#DDD5C7` (`NAMA & KODE`, `PERIODE`, `TERKUMPUL / TARGET` dengan bar progres, `STATUS`, aksi `Detail →`). |
| `resources/views/guru-pj/campaign/form.blade.php` | Kartu form *Tactile Notebook* (`#FFFFFF`, border `1.5px solid #2C343C`, `shadow-[0_3px_0_#2C343C]`).<br/>Jika status `rejected`: tampilkan banner Soft Coral berisi `funds.rejection_note` dari Kepala Sekolah.<br/>Jika status `active`: input `target_amount`, `start_date`, `end_date` tampil *disabled* dengan label kunci *"Terkunci setelah disetujui Kepala Sekolah"*, sementara `description` & `cover` tetap aktif.<br/>Tombol aksi: *"Simpan sebagai Draft"* & *"Ajukan ke Kepala Sekolah"*. |
| `resources/views/guru-pj/campaign/show.blade.php` | Pratinjau gambar sampul (atau ilustrasi *Warm Editorial* bawaan jika `cover_path` null), progress bar terkumpul vs target (`tabular-nums`), sisa saldo siap salur, tombol kontekstual (`Edit`, `Ajukan`, `Tutup Campaign`, `Batalkan`, atau tautan *"Salurkan Sisa Saldo via Pengeluaran"* ke [US-16](US-16-membuat-laporan-pengeluaran.md)). |

---

## 6. Flow

```mermaid
flowchart TD
    A["Guru PJ buka /guru-pj/campaign/tambah"] --> B["Isi judul, deskripsi, target, periode, & cover opsional"]
    B --> C{"Simpan Draft atau Ajukan?"}
    C -- "Draft" --> D["Generate code & slug unik -> status = draft"]
    C -- "Ajukan" --> E["Status = pending_approval -> kirim notifikasi ke Kepala Sekolah"]
    E --> F{"Keputusan Kepsek (US-20)?"}
    F -- "Tolak" --> G["Status = rejected + rejection_note -> Guru PJ edit & ajukan ulang"]
    G --> E
    F -- "Setujui" --> H["Status = active (target & periode terkunci permanen)"]
    H --> I["Guru PJ masih boleh update deskripsi/sampul; saat selesai klik Tutup -> status = completed"]
```

---

## 7. Code / Example

### 7.1. Service Pembuatan Slug Unik & Pengajuan Campaign (`app/Services/Funds/CampaignManagementService.php`)

```php
public function generateUniqueSlug(string $name, ?int $ignoreFundId = null): string
{
    $base = Str::slug($name) ?: 'campaign';
    $slug = $base;
    $suffix = 2;

    while (
        Fund::query()
            ->where('slug', $slug)
            ->when($ignoreFundId, fn ($q) => $q->where('id', '!=', $ignoreFundId))
            ->exists()
    ) {
        $slug = "{$base}-{$suffix}";
        $suffix++;
    }

    return $slug;
}

public function submitForApproval(Fund $fund, User $guruPj): Fund
{
    return DB::transaction(function () use ($fund, $guruPj): Fund {
        $locked = Fund::query()
            ->whereKey($fund->id)
            ->where('type', 'campaign')
            ->lockForUpdate()
            ->firstOrFail();

        if (! in_array($locked->status, ['draft', 'rejected'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Hanya campaign berstatus draft atau ditolak yang dapat diajukan.',
            ]);
        }

        $locked->update([
            'status' => 'pending_approval',
            'rejection_note' => null,
            'created_by' => $locked->created_by ?? $guruPj->id,
        ]);

        $kepalaSekolahs = User::query()
            ->where('role', 'kepala_sekolah')
            ->where('is_active', true)
            ->get();

        $this->notificationDispatcher->dispatchUnique(
            $kepalaSekolahs,
            new CampaignSubmittedNotification($locked)
        );

        return $locked->fresh();
    });
}
```

---

## 8. Edge Cases

| Skenario Edge Case | Perilaku Sistem yang Diharapkan |
| :--- | :--- |
| Dua campaign dibuat dengan judul mirip *"Peduli Bencana Cianjur"* | Generator `slug` otomatis menambahkan akhiran `-2`, `-3` agar constraint `UNIQUE(slug)` tidak pernah tabrakan. |
| Guru PJ mengosongkan gambar sampul saat membuat campaign | `cover_path` disimpan `null`; halaman internal maupun publik ([US-21](US-21-berinfak-ke-campaign-dan-progres.md)) menampilkan ilustrasi *Warm Editorial* default dengan rapi. |
| Campaign sudah `active`, lalu request PUT mengirim nilai baru untuk `target_amount` atau `end_date` | Controller/Service menjaga nilai lama atau mengembalikan validasi error (`422`), hanya mengizinkan update `description` & `cover_path`. |
| Guru PJ mencoba membuka/menutup dana tetap `masjid` atau `pagi_berbagi` melalui `/guru-pj/campaign/{id}` | Query selalu memfilter `where('type', 'campaign')`, sehingga dana tetap mengembalikan **HTTP 404**. |
| Campaign berstatus `completed` masih memiliki sisa saldo Rp 500.000 | Campaign tidak muncul lagi di kolom input setoran baru (`US-04`/`US-05`), namun sisa saldo tetap tersedia di daftar dana pengeluaran [US-16](US-16-membuat-laporan-pengeluaran.md). |

---

## 9. Testing

Pengujian otomatis ditulis menggunakan PHPUnit (`tests/Feature/GuruPj/CampaignManagementTest.php`) dengan `RefreshDatabase` dan `Storage::fake('public')`:

- [x] **Otorisasi peran:** Hanya `guru_pj` yang dapat mengakses `/guru-pj/campaign*`; peran lain menerima `403`.
- [x] **Pembuatan & slug unik:** Berhasil membuat `draft` tanpa sampul (`cover_path = null`) maupun dengan sampul; dua judul identik menghasilkan `slug` berbeda yang unik.
- [x] **Pengajuan & notifikasi:** Mengajukan `draft` atau `rejected` mengubah status ke `pending_approval` dan mengirim tepat 1 notifikasi `CampaignSubmittedNotification` per `kepala_sekolah` aktif.
- [x] **Kunci parameter `active` & penutupan:** Saat `active`, `description` & `cover_path` berhasil diperbarui sedangkan perubahan `target_amount`/`start_date`/`end_date` ditolak/tidak tersimpan; `POST .../tutup` mengubah `active` menjadi `completed`.
- [x] **Guard dana tetap:** Mengakses ID dana `masjid` atau `pagi_berbagi` menghasilkan `404`.
- [ ] **Manual UI Check:** Verifikasi form tambah/edit, preview ilustrasi sampul default, banner alasan tolak, dan tombol tutup campaign di desktop & mobile sesuai `docs/design.md`.

---

## 10. Deployment

1. Pastikan folder `storage/app/public/campaigns` dapat ditulis dan `php artisan storage:link` sudah dijalankan, serta modul `US-20` dan `US-25` terpasang.
2. Build aset dan jalankan pengujian:
   ```bash
   npm run build
   php artisan test --filter=CampaignManagementTest
   php artisan optimize:clear
   ```

---

## 11. Changelog & Catatan

- **2026-11-26 — Pembuatan Tiket Lokal & Sinkronisasi ke Notion (`Not started`):**
  - Tiket `US-19` dibuat sinkron di lokal dan Project Board Notion **PagiBagi** ([US-19: Membuat dan Mengelola Campaign](https://app.notion.com/p/424269c75b5281728395c7ed2dab264a)).
  - Keputusan desain yang dikonfirmasi user: gambar sampul (`cover_path`) bersifat **opsional** (pakai ilustrasi default bila kosong); setelah `active`, target & periode terkunci permanen namun `description` dan `cover_path` masih bisa diperbarui oleh Guru PJ.

---

- **2026-11-29 — Implementasi & Verifikasi (`Done`):**
  - Menambahkan `FundBalanceService::getFundStatsByIds()`, `CampaignSubmittedNotification`, `CampaignManagementService` (generator `code` & `slug` unik, manajemen `cover_path` di disk `public`, penguncian parameter `active`, `submitForApproval`, `closeCampaign`, `cancelCampaign`), `CampaignManagementController`, dan 9 route `guru-pj.campaign.*`.
  - Membangun view `resources/views/guru-pj/campaign/{index,form,show}.blade.php` sesuai `docs/design.md` serta menambahkan tautan `Campaign` pada `components/navbar.blade.php`.
  - Menambahkan 5 feature test pada `tests/Feature/GuruPj/CampaignManagementTest.php`; hasil `php artisan test`: `131 passed (1217 assertions)`, `vendor/bin/pint` passed, dan `npm run build` berhasil.

## 12. Definition of Done

- [x] `CampaignManagementController`, `CampaignManagementService`, dan `CampaignSubmittedNotification` selesai diimplementasi.
- [x] Seluruh route `/guru-pj/campaign*` (dengan `/tambah` sebelum `{fund}`) terdaftar di `routes/web.php`.
- [x] View `index`, `form`, dan `show` selesai dibangun sesuai `docs/design.md`.
- [x] Seluruh automated test pada `CampaignManagementTest` lulus 100% (`php artisan test`).
- [x] Dokumentasi tiket di Notion dan file lokal `docs/tickets/US-19-membuat-dan-mengelola-campaign.md` diperbarui sesuai implementasi aktual dan status diubah menjadi `Done` (`Start value: 100`, `End value: 100`).
