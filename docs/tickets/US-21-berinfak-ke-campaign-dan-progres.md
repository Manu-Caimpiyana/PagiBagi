# US-21: Berinfak ke Campaign dan Memantau Progres

- **Kode User Story:** `US-21` (PRD Bagian E — Stories 6.c, Prioritas PRD: **Should**)
- **Status:** `Done`
- **Priority:** `Medium`
- **Progress:** `Start value: 100` / `End value: 100`
- **Notion Ticket:** [US-21: Berinfak ke Campaign dan Memantau Progres](https://app.notion.com/p/424269c75b5281a5b1d0f18b668e15a3)
- **Dependensi / Prasyarat:** [DB-01: Fondasi Database 11 Tabel ERD, Model Eloquent & Seeder Awal](DB-01-fondasi-database-erd-dan-seeder.md), [US-05: Menginput Infak per Siswa](US-05-menginput-infak-per-siswa.md) (kolom campaign aktif di setoran), [US-11: Memverifikasi Setoran Kelas](US-11-memverifikasi-setoran.md), [US-19: Membuat dan Mengelola Campaign](US-19-membuat-dan-mengelola-campaign.md), [US-20: Menyetujui Campaign Fundraising](US-20-menyetujui-campaign.md), serta [US-22: Melihat Transparansi Dana](US-22-halaman-transparansi-dana.md).
- **Acuan Desain:** `docs/design.md` (*Warm Editorial & Pastoral School*)
- **Acuan Arsitektur:** `docs/arsitektur-dan-struktur-folder.md` & `docs/erd_PagiBagi.md`

---

## 1. Objective

Membangun halaman publik **Daftar & Detail Campaign Fundraising** (`/campaign` dan `/campaign/{slug}`) agar siswa maupun pengunjung dapat melihat program penggalangan dana sekolah yang sedang berjalan (`active`) maupun arsip yang telah selesai (`completed`), memantau progres dana terkumpul yang akurat dari setoran terverifikasi, mengetahui cara berinfak secara tunai melalui sekretaris kelas tanpa payment gateway, serta melihat daftar pengeluaran publik milik campaign tersebut.

**Cakupan Utama:**
- Menyediakan halaman daftar publik `/campaign` (`campaign.index`) dengan 2 tab: **Sedang Berjalan (`active`)** dan **Selesai / Arsip (`completed`)**. Campaign `draft`, `pending_approval`, `rejected`, atau `cancelled` tidak pernah ditampilkan.
- Menyediakan halaman detail `/campaign/{fund:slug}` (`campaign.show`) yang menampilkan gambar sampul (atau ilustrasi *Warm Editorial* default bila `cover_path` null), deskripsi lengkap, periode & sisa hari berjalan, progres dana masuk terverifikasi terhadap `target_amount` (`persentase`), serta kotak panduan **"Cara Berinfak ke Campaign Ini"** (setoran tunai Jumat lewat sekretaris rombel).
- Menampilkan **daftar pengeluaran publik (`approved` & `is_public = true`)** yang bersumber dari campaign tersebut di halaman detail `/campaign/{slug}` dengan penyamaran inisial nama penerima bantuan personal (`maskBeneficiaryName()` dari `US-22`).
- Menjamin privasi total: halaman publik tidak pernah menampilkan nominal infak per siswa maupun rincian pengeluaran privat (`is_public = false`).

**Di Luar Cakupan US-21:**
- Pembayaran online / payment gateway (eksplisit di luar cakupan tahap awal pada PRD Bagian C).
- Pembuatan, pengelolaan, dan penutupan campaign oleh Guru PJ ([US-19: Membuat dan Mengelola Campaign](US-19-membuat-dan-mengelola-campaign.md)).

---

## 2. Acceptance Criteria

- [x] Rute `GET /campaign` dan `GET /campaign/{fund:slug}` dapat diakses publik tanpa login (*guest*) maupun oleh semua peran yang login.
- [x] Halaman `/campaign` hanya menampilkan dana dengan `type = 'campaign'` dan `status IN ('active', 'completed')`, dilengkapi tab filter **Sedang Berjalan (`active`)** dan **Selesai / Arsip (`completed`)**, serta pagination standar Laravel (`withQueryString()`).
- [x] Mengakses `/campaign/{slug}` untuk campaign berstatus `draft`, `pending_approval`, `rejected`, `cancelled`, atau untuk dana tetap (`masjid` / `pagi_berbagi`) mengembalikan **HTTP 404**.
- [x] Perhitungan dana terkumpul (`collected_amount`) pada campaign **hanya** menjumlahkan `submission_fund_totals.verified_amount` dari `collection_submissions` berstatus `'verified'`, sehingga angkanya konsisten 100% dengan rekap Guru PJ (`US-12`) dan ringkasan transparansi (`US-22`).
- [x] Persentase progres dihitung `round(($collected / $target) * 100, 1)` (progress bar visual dibatasi 100%, angka persentase aktual tetap dapat menunjukkan `> 100%` bila melampaui target dengan badge *"Target Tercapai!"*).
- [x] Halaman `/campaign/{slug}` menampilkan:
  - Sampul (`cover_path` atau ilustrasi default bila null), status, periode (`start_date` – `end_date`), serta sisa hari (`end_date` vs hari ini jika masih `active`).
  - Total terkumpul (`collected_amount`), target (`target_amount`), sisa saldo tersedia, dan jumlah siswa/rombel berpartisipasi **tanpa** pernah menampilkan nominal per siswa.
  - Panduan cara berinfak tunai ke campaign melalui sekretaris rombel di hari Jumat (khusus saat `active`).
  - **Tabel Pengeluaran Publik Campaign:** daftar pengeluaran berstatus `approved` dan `is_public = true` untuk `fund_id` terkait (dengan `maskBeneficiaryName()` bila `purpose_type` adalah `bantuan_siswa` / `bantuan_warga`, plus tautan ke `/transparansi/{expense}`), dan catatan transparan apabila terdapat pengeluaran privat (`is_public = false`).
- [x] Seluruh tampilan mematuhi `docs/design.md` (layout `layouts/app.blade.php` + `@section('public_layout')`, latar `#FAF5EB`, header `#74A8DA`, kartu *Tactile Notebook* `#FFFFFF` border `#2C343C`, progress bar Warm Sage `#6E824C` / Terracotta `#E87B5A`, `tabular-nums`, tanpa jQuery).

---

## 3. Table

| Tabel | Akses | Kolom yang Dibaca di US-21 |
| :--- | :--- | :--- |
| `funds` | Baca | `type = 'campaign'`, `status IN ('active', 'completed')`, `name`, `slug`, `description`, `target_amount`, `start_date`, `end_date`, `cover_path` |
| `submission_fund_totals` & `collection_submissions` | Baca | Agregasi `SUM(verified_amount)` khusus `collection_submissions.status = 'verified'` (dan hitung jumlah rombel penyumbang) |
| `contributions` | Baca | Hitung agregat jumlah siswa unik berpartisipasi (`COUNT(DISTINCT user_id)` untuk setoran `verified`, tanpa menampilkan nama/nominal individu) |
| `expenses` | Baca | Daftar pengeluaran `status = 'approved' AND is_public = true` untuk `fund_id` terkait, plus hitung total pengeluaran `approved` untuk saldo tersisa |

---

## 4. Controller & Route

### 4.1. Pemisahan Lapisan Class (`app/`)

| Lapisan | Class | Tanggung Jawab |
| :--- | :--- | :--- |
| **Controller** | `App\Http\Controllers\PublicCampaignController` | Menyajikan halaman daftar publik `/campaign` (`index`) dan detail `/campaign/{fund:slug}` (`show`). |
| **Service** | `App\Services\Funds\PublicCampaignService` | Menghitung progres terverifikasi campaign, sisa waktu, agregat partisipasi anonim, serta memuat daftar pengeluaran publik milik campaign dengan penyamaran nama penerima bantuan (`PublicTransparencyService::maskBeneficiaryName`). |

### 4.2. Daftar Route (`routes/web.php` — Zona Publik tanpa middleware auth)

| HTTP | URL | Named Route | Controller@Method | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/campaign` | `campaign.index` | `PublicCampaignController@index` | Daftar campaign publik (`active` & tab arsip `completed`) |
| `GET` | `/campaign/{fund:slug}` | `campaign.show` | `PublicCampaignController@show` | Detail campaign, progres terverifikasi, cara berinfak, & pengeluaran publiknya |

### 4.3. Aturan Validasi Filter (`PublicCampaignController@index`)

- `status`: `nullable|in:active,completed` (default `'active'`).

---

## 5. View (Blade)

| File Blade | Elemen & Panduan Visual (`docs/design.md`) |
| :--- | :--- |
| `resources/views/campaign/index.blade.php` | Header langit pagi `#74A8DA` + awan pembatas `#FAF5EB`.<br/>**Tab Navigasi Editorial:** `Sedang Berjalan` (`active`) dan `Arsip Selesai` (`completed`).<br/>**Grid Kartu Campaign *Tactile Notebook* (`#FFFFFF`, border `1.5px solid #2C343C`, `rounded-xl`, `shadow-[0_3px_0_#2C343C]`):** sampul (atau ilustrasi *Warm Editorial* bawaan), badge status/sisa hari, judul, kutipan deskripsi, progress bar Warm Sage/Terracotta, nominal terkumpul vs target (`tabular-nums`), dan tombol *"Lihat Detail →"*. |
| `resources/views/campaign/show.blade.php` | Breadcrumb kembali ke `/campaign`, hero sampul & judul campaign, kartu progres utama *Tactile Notebook* (`Terkumpul`, `Target`, `Persentase`, `Sisa Hari`, `Partisipan Anonim`, `Sisa Saldo`), deskripsi lengkap campaign, kotak callout Warm Sand **"Cara Berinfak ke Campaign Ini"** (setoran Jumat melalui sekretaris rombel, khusus bila `active`), serta **Tabel Editorial Pengeluaran Publik Campaign** (`TANGGAL`, `URAIAN & PENERIMA TERSAMAR`, `NO. NOTA`, `NOMINAL`, tautan ke `/transparansi/{expense}`). |

---

## 6. Flow

```mermaid
flowchart TD
    A["Siswa / Pengunjung buka /campaign (atau klik kartu di Beranda /)"] --> B["Pilih tab Sedang Berjalan (active) atau Arsip Selesai (completed)"]
    B --> C["PublicCampaignService hitung SUM(verified_amount) khusus setoran verified"]
    C --> D["Render daftar kartu campaign tanpa data infak individu"]
    D --> E["Klik detail -> GET /campaign/{slug}"]
    E --> F{"type == campaign AND status IN (active, completed)?"}
    F -- "Tidak" --> ERR["HTTP 404 Not Found"]
    F -- "Ya" --> G["Muat progres terverifikasi, sisa hari, panduan berinfak tunai, & pengeluaran publik (maskBeneficiaryName)"]
```

---

## 7. Code / Example

### 7.1. Service Progres & Pengeluaran Publik Campaign (`app/Services/Funds/PublicCampaignService.php`)

```php
public function getCampaignMetrics(Fund $fund): array
{
    $collected = (int) SubmissionFundTotal::query()
        ->where('fund_id', $fund->id)
        ->whereHas('submission', fn ($q) => $q->where('status', 'verified'))
        ->sum('verified_amount');

    $spent = (int) Expense::query()
        ->where('fund_id', $fund->id)
        ->where('status', 'approved')
        ->sum('total_amount');

    $target = max(1, (int) $fund->target_amount);
    $percentage = round(($collected / $target) * 100, 1);

    $daysRemaining = $fund->status === 'active' && $fund->end_date
        ? max(0, (int) now()->startOfDay()->diffInDays($fund->end_date->startOfDay(), false))
        : 0;

    return [
        'collected_amount' => $collected,
        'spent_amount' => $spent,
        'available_balance' => max(0, $collected - $spent),
        'target_amount' => (int) $fund->target_amount,
        'percentage' => $percentage,
        'bar_width' => min(100, $percentage),
        'days_remaining' => $daysRemaining,
    ];
}
```

---

## 8. Edge Cases

| Skenario Edge Case | Perilaku Sistem yang Diharapkan |
| :--- | :--- |
| Terdapat setoran berstatus `draft` atau `submitted` untuk sebuah campaign yang belum diverifikasi Guru PJ | Tidak dihitung ke dalam `collected_amount` dan persentase publik (`status = 'verified'` saja). |
| Total terkumpul melebihi `target_amount` (mis. 125%) | Persentase teks menampilkan `125%` + badge *"Target Tercapai!"*, sedangkan lebar bar CSS dibatasi aman di `100%`. |
| Pengunjung menebak URL `/campaign/{slug}` milik campaign berstatus `draft`, `pending_approval`, `rejected`, atau `cancelled` | Sistem mengembalikan **HTTP 404 Not Found**. |
| Pengeluaran campaign memiliki `is_public = false` (sifat sensitif) | Transaksi tersebut tidak tampil di tabel pengeluaran `/campaign/{slug}`, namun totalnya tetap diperhitungkan pada `spent_amount` disertai catatan jumlah transaksi non-publik untuk transparansi saldo. |
| Campaign berstatus `active` sudah melewati `end_date` namun belum sempat ditutup Guru PJ menjadi `completed` | Sisa hari ditampilkan sebagai `0 hari (Periode berakhir)` secara rapi tanpa angka negatif. |

---

## 9. Testing

Pengujian otomatis ditulis menggunakan PHPUnit (`tests/Feature/PublicCampaignTest.php`) dengan `RefreshDatabase`:

- [x] **Akses publik & guard status:** `/campaign` dan `/campaign/{slug}` dapat dibuka tanpa login; campaign `active` dan `completed` tampil pada tab masing-masing, sedangkan `draft`/`pending_approval`/`rejected`/`cancelled` serta dana tetap mengembalikan `404`.
- [x] **Akurasi progres terverifikasi:** Hanya `verified_amount` dari setoran `verified` yang menambah `collected_amount` dan persentase; setoran `draft`/`submitted` diabaikan.
- [x] **Privasi siswa:** Halaman `/campaign` dan `/campaign/{slug}` tidak pernah menampilkan nama siswa maupun nominal infak per siswa.
- [x] **Pengeluaran publik campaign & penyamaran:** Pengeluaran `approved` + `is_public = true` milik campaign tampil di `/campaign/{slug}` dengan `maskBeneficiaryName()` untuk bantuan personal, sedangkan `is_public = false` dan `pending_approval` tersembunyi.
- [ ] **Manual UI Check:** Verifikasi kartu campaign, ilustrasi default jika `cover_path` kosong, progress bar, tab arsip `completed`, dan tabel pengeluaran pada desktop & mobile sesuai `docs/design.md`.

---

## 10. Deployment

1. Pastikan modul `US-19`, `US-20`, dan `US-22` sudah terpasang serta link penyimpanan publik (`php artisan storage:link`) aktif untuk merender `cover_path` campaign.
2. Build aset dan jalankan pengujian:
   ```bash
   npm run build
   php artisan test --filter=PublicCampaignTest
   php artisan optimize:clear
   ```

---

## 11. Changelog & Catatan

- **2026-11-26 — Pembuatan Tiket Lokal & Sinkronisasi ke Notion (`Not started`):**
  - Tiket `US-21` dibuat sinkron di lokal dan Project Board Notion **PagiBagi** ([US-21: Berinfak ke Campaign dan Memantau Progres](https://app.notion.com/p/424269c75b5281a5b1d0f18b668e15a3)).
  - Keputusan desain yang dikonfirmasi user: halaman `/campaign` menampilkan campaign **`active` + tab arsip `completed`**, dan halaman detail `/campaign/{slug}` turut menampilkan daftar pengeluaran publik (`approved && is_public`) milik campaign tersebut.

---

- **2026-11-29 — Implementasi & Verifikasi (`Done`):**
  - Mengimplementasikan `PublicCampaignService` (metrik progres terverifikasi, sisa hari, agregat partisipan anonim siswa/rombel, pengeluaran publik + catatan jumlah pengeluaran privat, dan `maskBeneficiaryName()`), `PublicCampaignController`, serta route publik `campaign.index` dan `campaign.show`.
  - Membangun view `resources/views/campaign/{index,show}.blade.php` menggunakan `@section('public_layout')` sesuai `docs/design.md` serta menautkan menu publik `Campaign` pada `components/navbar.blade.php`.
  - Menambahkan 4 feature test pada `tests/Feature/PublicCampaignTest.php`; hasil `php artisan test`: `140 passed (1311 assertions)`, `vendor/bin/pint` passed, dan `npm run build` berhasil.

## 12. Definition of Done

- [x] `PublicCampaignController` dan `PublicCampaignService` selesai diimplementasi.
- [x] Route publik `GET /campaign` dan `GET /campaign/{fund:slug}` terdaftar di `routes/web.php`.
- [x] View `resources/views/campaign/index.blade.php` dan `show.blade.php` selesai dibangun sesuai `docs/design.md`.
- [x] Seluruh automated test pada `PublicCampaignTest` lulus 100% (`php artisan test`).
- [x] Dokumentasi tiket di Notion dan file lokal `docs/tickets/US-21-berinfak-ke-campaign-dan-progres.md` diperbarui sesuai implementasi aktual dan status diubah menjadi `Done` (`Start value: 100`, `End value: 100`).
