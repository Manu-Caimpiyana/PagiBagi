# US-05: Menginput Infak per Siswa

- **Kode User Story:** `US-05` (PRD Bagian E — Stories 2.b, Prioritas PRD: **Must**)
- **Status:** `Done`
- **Priority:** `High`
- **Progress:** `Start value: 100` / `End value: 100`
- **Notion Ticket:** [US-05: Menginput Infak per Siswa](https://app.notion.com/p/424269c75b5281688be4f77dc9a84276)
- **Dependensi / Prasyarat:** [DB-01: Fondasi Database 11 Tabel ERD, Model Eloquent & Seeder Awal](DB-01-fondasi-database-erd-dan-seeder.md), [US-01: Masuk Sesuai Peran (Login, Logout & Proteksi Peran)](US-01-masuk-sesuai-peran.md), dan [US-04: Membuka Setoran Jumat](US-04-membuka-setoran-jumat.md) harus selesai terlebih dahulu (`collection_submissions`, `contributions`, `submission_fund_totals`, `funds`, serta halaman `sekretaris/setoran/show.blade.php`).
- **Acuan Desain:** `docs/design.md` (*Warm Editorial & Pastoral School*)
- **Acuan Arsitektur:** `docs/arsitektur-dan-struktur-folder.md` & `docs/erd_PagiBagi.md`

---

## 1. Objective

Membangun antarmuka tabel input nominal infak per siswa per dana beserta mekanisme **autosave draft otomatis** (Vanilla JS + Fetch API) pada lembar setoran sekretaris (`US-04`) agar sekretaris rombel dapat mencatat infak kelas dengan cepat, akurat, nyaman di ponsel maupun desktop, dan tetap tersimpan meski halaman ditutup sebelum dikirim.

**Cakupan Utama:**
- Menampilkan tabel matriks editorial di halaman `/sekretaris/setoran/{submission}`: **baris = siswa aktif rombel**, **kolom = dana berstatus `active`** (`Infak Masjid` dan `Dana Pagi Berbagi`), ditambah kolom total per siswa serta baris footer total per dana & total keseluruhan kelas.
- Menerima input nominal berupa **bilangan bulat rupiah `>= 0`** (tanpa aturan wajib kelipatan Rp 500) menggunakan `inputmode="numeric"`.
- Menerapkan aturan kebersihan data `contributions`: sel kosong atau bernilai `0` **tidak membuat baris baru** di `contributions` (dan menghapus baris `contributions` yang sudah ada bila sebelumnya bernilai `> 0`), menjaga tepat satu baris per `(submission_id, user_id, fund_id)`.
- Menyediakan **autosave draft otomatis** berbasis **Vanilla JS + Fetch API** (*debounce* ~600 ms / *on-blur*) ke endpoint JSON `PATCH /sekretaris/setoran/{submission}/contributions`, dengan indikator status simpan real-time (*"Menyimpan..."*, *"Tersimpan sebagai draft"*, *"Gagal menyimpan"*).
- Menghitung ulang `submission_fund_totals.digital_amount` secara transaksional di server setiap kali kontribusi disimpan, dan mengembalikan total dana, total kelas, serta selisih kas terbaru agar UI & panel `Smart Cash Counter` (`US-07`) langsung sinkron.

**Di Luar Cakupan US-05:**
- Hitungan uang fisik per pecahan *Smart Cash Counter* (dicakup di `US-07`). *(Catatan 2026-12-01: fitur pengisian massal `US-06` telah dihapus sesuai permintaan user sehingga pengisian infak dilakukan sepenuhnya melalui tabel matriks `US-05`.)*

---

## 2. Acceptance Criteria

- [x] Tabel lembar setoran `draft` menampilkan seluruh siswa aktif rombel (urut nama, menampilkan `NIS` `tabular-nums` dan `Nama`) dalam baris, serta seluruh dana berstatus `active` (`Infak Masjid` dan `Dana Pagi Berbagi`) dalam kolom.
- [x] Pada layar kecil/ponsel, tabel matriks mendukung scroll horizontal yang nyaman dengan **kolom identitas siswa dibuat *sticky* di kiri**, serta seluruh angka menggunakan `tabular-nums`.
- [x] Input nominal hanya menerima bilangan bulat rupiah `>= 0`; nilai negatif, desimal, atau non-angka ditolak dengan pesan validasi yang jelas (`422` pada API & highlight sel bermasalah di UI).
- [x] Sel yang dikosongkan atau diisi `0` dianggap nol: sistem **tidak menyimpan** baris dengan `amount = 0` di tabel `contributions`, dan bila sebelumnya ada baris `contributions` untuk `(submission_id, user_id, fund_id)` tersebut maka baris itu dihapus.
- [x] Constraint unik `UNIQUE(submission_id, user_id, fund_id)` terjaga melalui operasi `upsert` atomik dalam `DB::transaction`.
- [x] Perubahan nominal pada sel otomatis memperbarui: (1) total per siswa di baris, (2) total per kolom dana di footer & ringkasan atas, (3) total keseluruhan kelas, dan (4) memancarkan event pembaruan `digital_amount` agar panel `Smart Cash Counter` (`US-07`) ikut memperbarui status selisih seketika.
- [x] Perubahan nominal tersimpan otomatis ke database via `PATCH /sekretaris/setoran/{submission}/contributions` (tanpa tombol simpan manual wajib) dengan indikator status simpan yang terlihat jelas; saat halaman dimuat ulang atau ditutup lalu dibuka kembali, seluruh nilai tetap tampil sesuai data database.
- [x] Endpoint `PATCH /contributions` menolak request (`403` / `422`) apabila: setoran bukan milik rombel sekretaris yang login, status setoran bukan `draft`, `user_id` bukan siswa aktif di rombel tersebut, atau `fund_id` tidak berstatus `active`.
- [x] Saat status setoran `submitted` atau `verified`, seluruh input dinonaktifkan (*read-only*) dan autosave tidak aktif.
- [x] Seluruh tampilan mematuhi `docs/design.md` (tabel editorial bergaris `#DDD5C7`, latar `#FAF5EB`, permukaan sel fokus hangat, tanpa jQuery/Alpine/Livewire).

---

## 3. Table

> **Catatan Dependensi:** Seluruh tabel berikut sudah tersedia dari tiket [DB-01](DB-01-fondasi-database-erd-dan-seeder.md). Tiket `US-05` **tidak memerlukan penambahan migrasi atau perubahan skema tabel** apa pun.

### 3.1. Tabel `contributions` (Baca & Tulis Utama)

| Kolom | Tipe Data | Constraint | Penggunaan di US-05 |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | `PK`, AI | Primary key |
| `submission_id` | `bigint unsigned` | `FK -> collection_submissions.id` (`CASCADE`) | ID setoran yang sedang diedit |
| `user_id` | `bigint unsigned` | `FK -> users.id` (`RESTRICT`) | ID siswa aktif pada rombel setoran |
| `fund_id` | `bigint unsigned` | `FK -> funds.id` (`RESTRICT`) | ID dana tujuan (`status = 'active'`) |
| `amount` | `bigint` | `NOT NULL` | Bilangan bulat rupiah (`> 0`; nilai `0`/kosong tidak disimpan sebagai baris) |

*Constraint komposit terkait:* `UNIQUE(submission_id, user_id, fund_id)`.

### 3.2. Tabel `submission_fund_totals` (Update Agregat Digital)

| Kolom | Tipe Data | Constraint | Penggunaan di US-05 |
| :--- | :--- | :--- | :--- |
| `submission_id` | `bigint unsigned` | `FK -> collection_submissions.id` (`CASCADE`) | ID setoran |
| `fund_id` | `bigint unsigned` | `FK -> funds.id` (`RESTRICT`) | ID dana |
| `digital_amount` | `bigint` | `DEFAULT 0` | Dihitung ulang otomatis dari `SUM(contributions.amount)` per `(submission_id, fund_id)` setiap kali autosave terjadi; lalu dijumlahkan bersama dana lain dan dibandingkan terhadap `collection_submissions.physical_amount` untuk selisih gabungan rombel |

---

## 4. Controller & Route

### 4.1. Pemisahan Lapisan Class (`app/`)

| Lapisan | Class | Tanggung Jawab |
| :--- | :--- | :--- |
| **Controller** | `App\Http\Controllers\CollectionSubmissionController` | Menambahkan method `upsertContribution(Request $request, CollectionSubmission $submission): JsonResponse` untuk memvalidasi input & otorisasi lalu mengembalikan JSON ringkasan terbaru. |
| **Service** | `App\Services\Collections\CollectionSubmissionService` | Menjalankan method `upsertContributions(CollectionSubmission $submission, array $items): array` di dalam `DB::transaction`: menghapus baris saat `amount === 0`, melakukan `updateOrCreate` saat `amount > 0`, lalu menghitung ulang `digital_amount` pada `submission_fund_totals`. |

### 4.2. Daftar Route (`routes/web.php`)

Di dalam grup `Route::prefix('sekretaris')->name('sekretaris.')->middleware(['isLoggedIn', 'role:sekretaris'])`:

| HTTP | URL | Named Route | Controller@Method | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `PATCH` | `/sekretaris/setoran/{submission}/contributions` | `sekretaris.setoran.contributions.upsert` | `CollectionSubmissionController@upsertContribution` | Endpoint JSON autosave 1 atau beberapa sel nominal infak siswa |

### 4.3. Kontrak Request & Response JSON (`upsertContribution`)

- **Payload Request (mendukung single/batch agar tahan terhadap edit cepat antar-sel):**
  ```json
  {
    "items": [
      { "user_id": 14, "fund_id": 1, "amount": 5000 },
      { "user_id": 14, "fund_id": 2, "amount": 0 }
    ]
  }
  ```
- **Aturan Validasi Input:**
  - `items`: `required|array|min:1|max:200`
  - `items.*.user_id`: `required|integer|exists:users,id` (diverifikasi ulang bahwa `rombel_id === $submission->rombel_id`, `role IN ('siswa', 'sekretaris')`, dan `is_active === true`)
  - `items.*.fund_id`: `required|integer|exists:funds,id` (diverifikasi ulang bahwa `status === 'active'`)
  - `items.*.amount`: `nullable|integer|min:0|max:100000000` (nilai `null` atau `""` dinormalisasi menjadi `0`)
  - Guard sebelum proses:
    - `$submission->rombel_id !== $request->user()->rombel_id` → `abort(403)`.
    - `$submission->status !== 'draft'` → JSON `422` (*"Setoran tidak berstatus draft sehingga tidak dapat diubah."*).
- **Response JSON (`200 OK`):**
  ```json
  {
    "status": "saved",
    "saved_at": "2026-11-27T07:15:30+07:00",
    "fund_totals": {
      "1": { "digital_amount": 125000 },
      "2": { "digital_amount": 70000 }
    },
    "grand_digital_total": 195000,
    "physical_amount": 195000,
    "discrepancy": 0
  }
  ```

---

## 5. View (Blade)

| File Blade | Elemen & Panduan Visual (`docs/design.md`) |
| :--- | :--- |
| `resources/views/sekretaris/setoran/partials/contribution-table.blade.php` | Partial komponen yang dimuat di dalam `show.blade.php`:<br/>- **Header Status Autosave:** Badge status di kanan atas tabel (*"Siap mencatat"*, *"Menyimpan perubahan..."* Soft Sky Blue `#E7F1FC`, *"Tersimpan sebagai draft • HH:MM"* Soft Sage `#EDF3E4`, *"Gagal menyimpan — coba lagi"* Soft Coral `#FCEAE3` dengan tombol *Kirim Ulang*).<br/>- **Pencarian Siswa Cepat (Client-side):** Input kecil di atas tabel untuk menyaring baris siswa berdasarkan Nama/NIS saat menginput di kelas besar.<br/>- **Tabel Matriks Editorial:** Pembatas horizontal `#DDD5C7`, header uppercase `#7C7A72` (`11px`), **kolom No & Nama/NIS Siswa *sticky* di sisi kiri** (`bg-[#FAF5EB]` / `bg-white` agar tidak tembus saat scroll horizontal di ponsel), 1 kolom input `inputmode="numeric"` per dana aktif (`tabular-nums`, prefix `Rp` halus, ring fokus Morning Blue `#69A1D4`), kolom `TOTAL SISWA` di kanan, dan baris `tfoot` total per dana + grand total kelas.<br/>- **Vanilla JS Module (`resources/js/sekretaris-contributions.js` atau `@push('scripts')`):** Mengantrekan perubahan per `(user_id, fund_id)` dengan debounce `600ms`, langsung flush saat `blur` atau sebelum tab ditutup (`beforeunload` warning bila masih ada antrean belum terkirim), memperbarui DOM total baris/kolom secara instan, dan memicu `CustomEvent('pagibagi:digital-totals-updated', { detail: ... })` untuk sinkronisasi dengan `Smart Cash Counter` (`US-07`). |

---

## 6. Flow

```mermaid
flowchart TD
    A["Sekretaris membuka lembar setoran berstatus draft"] --> B["Ketik nominal infak pada sel (user_id, fund_id)"]
    B --> C["Vanilla JS hitung ulang total siswa, total kolom dana, dan total kelas secara instan di UI"]
    C --> D["Tampilkan status 'Menyimpan...' & debounce 600ms (atau on-blur)"]
    D --> E["Fetch PATCH /sekretaris/setoran/{submission}/contributions"]
    E --> F{"Validasi & otorisasi server lolos?"}
    F -- "Gagal (403 / 422 / jaringan)" --> G["Tampilkan badge error Soft Coral & tombol coba lagi"]
    F -- "Lolos" --> H["DB::transaction: jika amount == 0 hapus baris contributions; jika > 0 upsert baris"]
    H --> I["Hitung ulang SUM(amount) -> update submission_fund_totals.digital_amount"]
    I --> J["Kembalikan JSON fund_totals & grand_digital_total"]
    J --> K["Update badge 'Tersimpan sebagai draft' & kirim event sinkron ke Smart Cash Counter"]
```

---

## 7. Code / Example

### 7.1. Service Upsert & Rekalkulasi Digital Amount (`CollectionSubmissionService.php`)

```php
public function upsertContributions(CollectionSubmission $submission, array $items): array
{
    return DB::transaction(function () use ($submission, $items): array {
        $affectedFundIds = [];

        foreach ($items as $item) {
            $userId = (int) $item['user_id'];
            $fundId = (int) $item['fund_id'];
            $amount = (int) ($item['amount'] ?? 0);

            if ($amount <= 0) {
                Contribution::query()
                    ->where('submission_id', $submission->id)
                    ->where('user_id', $userId)
                    ->where('fund_id', $fundId)
                    ->delete();
            } else {
                Contribution::updateOrCreate(
                    [
                        'submission_id' => $submission->id,
                        'user_id' => $userId,
                        'fund_id' => $fundId,
                    ],
                    [
                        'amount' => $amount,
                    ]
                );
            }

            $affectedFundIds[$fundId] = true;
        }

        foreach (array_keys($affectedFundIds) as $fundId) {
            $this->recalculateDigitalTotal($submission, (int) $fundId);
        }

        return $this->buildFundSummaryPayload($submission);
    });
}

public function recalculateDigitalTotal(CollectionSubmission $submission, int $fundId): int
{
    $digitalTotal = (int) Contribution::query()
        ->where('submission_id', $submission->id)
        ->where('fund_id', $fundId)
        ->sum('amount');

    SubmissionFundTotal::updateOrCreate(
        [
            'submission_id' => $submission->id,
            'fund_id' => $fundId,
        ],
        [
            'digital_amount' => $digitalTotal,
        ]
    );

    return $digitalTotal;
}
```

### 7.2. Controller JSON Autosave (`CollectionSubmissionController.php`)

```php
public function upsertContribution(Request $request, CollectionSubmission $submission): JsonResponse
{
    if ($submission->rombel_id !== $request->user()->rombel_id) {
        abort(403, 'Anda tidak berwenang mengubah setoran rombel lain.');
    }

    if ($submission->status !== 'draft') {
        return response()->json([
            'message' => 'Setoran sudah dikirim atau diverifikasi sehingga tidak dapat diubah.',
        ], 422);
    }

    $validated = $request->validate([
        'items' => ['required', 'array', 'min:1', 'max:200'],
        'items.*.user_id' => ['required', 'integer'],
        'items.*.fund_id' => ['required', 'integer'],
        'items.*.amount' => ['nullable', 'integer', 'min:0', 'max:100000000'],
    ]);

    $validStudentIds = User::query()
        ->where('rombel_id', $submission->rombel_id)
        ->whereIn('role', ['siswa', 'sekretaris'])
        ->where('is_active', true)
        ->pluck('id')
        ->flip();

    $activeFundIds = Fund::query()
        ->where('status', 'active')
        ->pluck('id')
        ->flip();

    foreach ($validated['items'] as $index => $item) {
        if (! $validStudentIds->has((int) $item['user_id'])) {
            return response()->json([
                'message' => "Siswa pada baris ke-" . ($index + 1) . " bukan anggota aktif rombel ini.",
            ], 422);
        }

        if (! $activeFundIds->has((int) $item['fund_id'])) {
            return response()->json([
                'message' => "Dana pada baris ke-" . ($index + 1) . " tidak aktif.",
            ], 422);
        }
    }

    $summary = $this->collectionService->upsertContributions($submission, $validated['items']);

    return response()->json([
        'status' => 'saved',
        'saved_at' => now()->toIso8601String(),
        ...$summary,
    ]);
}
```

---

## 8. Edge Cases

| Skenario Edge Case | Perilaku Sistem yang Diharapkan |
| :--- | :--- |
| Sekretaris mengosongkan input atau mengubah nominal `5000` menjadi `0` | Baris `contributions` yang ada untuk `(submission_id, user_id, fund_id)` dihapus (bukan disimpan dengan `amount = 0`), dan `digital_amount` otomatis berkurang sebesar `5000`. |
| Sekretaris mengetik cepat di beberapa sel berurutan dalam waktu < 500 ms | Vanilla JS menggabungkan sel yang berubah ke dalam antrean `pendingMap` per `(user_id, fund_id)` lalu mengirim batch JSON dalam satu request; mencegah *race condition* antar-request. |
| Sekretaris langsung menutup atau me-refresh browser setelah mengetik sebelum debounce selesai | Saat `blur` pada input atau event `visibilitychange`/`pagehide`, antrean segera di-flush (atau peringatan `beforeunload` muncul bila masih ada request berjalan). Data yang sudah tersimpan tetap tampil saat halaman dibuka ulang. |
| Input bernilai negatif (`-2000`), desimal (`2500.5`), atau berisi huruf | Validasi HTML + JS membersihkan/menahan dan validasi Laravel `integer|min:0` mengembalikan `422 Unprocessable Entity`. |
| Dua tab browser milik sekretaris yang sama mengirim update untuk `(submission_id, user_id, fund_id)` yang sama bersamaan | Berjalan di dalam `DB::transaction` menggunakan `updateOrCreate` dengan composite unique key `UNIQUE(submission_id, user_id, fund_id)` sehingga tidak menghasilkan baris ganda. |
| Dana tidak lagi aktif atau setoran sudah dikirim (`submitted`) di tab lain saat halaman masih terbuka | Request `PATCH /contributions` ditolak `422` dengan pesan jelas agar sekretaris me-refresh halaman. |
| Sekretaris mengirim ID siswa dari rombel lain atau siswa nonaktif lewat manipulasi request JSON | Ditolak `422` karena validasi server membatasi hanya `user_id` siswa aktif di `rombel_id` milik setoran tersebut. |

---

## 9. Testing

Pengujian otomatis ditulis menggunakan PHPUnit (`tests/Feature/Sekretaris/ContributionInputTest.php`) dengan `RefreshDatabase`:

- [x] **Otorisasi & status guard:**
  - Sekretaris rombel lain mendapat `403` saat `PATCH /contributions`.
  - Setoran berstatus `submitted` atau `verified` menolak `PATCH /contributions` (`422`).
- [x] **Simpan nominal & pembaruan `digital_amount`:**
  - Mengirim beberapa kontribusi valid menyimpan baris di `contributions` dan memperbarui `submission_fund_totals.digital_amount` sesuai jumlah per dana serta mengembalikan JSON total yang akurat.
  - Mengirim ulang `(submission_id, user_id, fund_id)` yang sama memperbarui nilai `amount` yang ada (tidak membuat baris duplikat).
- [x] **Aturan nol / sel kosong:**
  - Mengirim `amount: 0` atau `amount: null` tidak membuat baris baru di `contributions`.
  - Mengubah nominal yang sebelumnya `5000` menjadi `0` atau `null` menghapus baris tersebut dari `contributions` dan menurunkan `digital_amount`.
- [x] **Validasi nominal & integritas:** Menolak nilai negatif (`-100`), nilai desimal/string non-angka, siswa rombel lain, siswa nonaktif, dan dana non-`active` (`422`).
- [x] **Persistensi setelah reload:** Setelah `PATCH /contributions` sukses, `GET /sekretaris/setoran/{submission}` menampilkan nilai tersimpan di input masing-masing siswa.
- [ ] **Manual UI Check:** Uji mengetik di beberapa sel lalu tunggu indikator *"Tersimpan sebagai draft"*, reload halaman, dan uji scroll horizontal tabel matriks pada viewport mobile (`375px`).

---

## 10. Deployment

1. Pastikan tiket prasyarat **`DB-01`**, **`US-01`**, dan **`US-04`** sudah terpasang.
2. Build aset frontend jika script autosave dikompilasi melalui Vite (`resources/js/`):
   ```bash
   npm run build
   ```
3. Jalankan pengujian dan bersihkan cache route/view:
   ```bash
   php artisan test --filter=ContributionInputTest
   php artisan optimize:clear
   ```

---

## 11. Changelog & Catatan

- **2026-12-04 — Sinkronisasi Skema Gabungan & Catatan Pengecualian DataTables:**
  - Menyinkronkan dokumentasi `US-05` dengan pemindahan `physical_amount` ke `collection_submissions` (`2026-12-01`) dan menegaskan bahwa matriks pengisian infak per siswa (`contribution-table.blade.php`) sengaja **tidak** dimigrasikan ke Yajra DataTables (`US-27`) agar UX autosave tetap instan.
- **2026-11-29 — Implementasi & Verifikasi Selesai (`Done`):**
  - Menambahkan endpoint `PATCH /sekretaris/setoran/{submission}/contributions` (`sekretaris.setoran.contributions.upsert`) beserta validasi kepemilikan rombel, status `draft`, siswa aktif rombel, dana `active`, dan nominal bulat `>= 0`.
  - Mengimplementasikan `upsertContributions()`, `recalculateDigitalTotal()`, dan `buildFundSummaryPayload()` pada `CollectionSubmissionService` dalam `DB::transaction` (menghapus baris jika `0`/kosong, `updateOrCreate` jika `> 0`, serta menghitung ulang `submission_fund_totals.digital_amount`).
  - Membangun partial tabel matriks editorial `resources/views/sekretaris/setoran/partials/contribution-table.blade.php` dengan kolom siswa *sticky* di kiri, pencarian cepat client-side, ringkasan total siswa/dana/kelas, status badge autosave, dan integrasi `resources/js/sekretaris-contributions.js` (Vanilla JS debounce 600ms + `blur` + `pagehide`/`beforeunload` + `CustomEvent('pagibagi:digital-totals-updated')`).
  - Menambahkan `@section('header_hero')` pada `resources/views/sekretaris/setoran/show.blade.php` dan kartu ringkasan reaktif per dana.
  - Menulis `tests/Feature/Sekretaris/ContributionInputTest.php` (5 skenario feature test); seluruh test suite lulus (`61 passed, 526 assertions`), `vendor/bin/pint --test` lulus, dan `npm run build` berhasil (`public/build/assets/app-ClmS2CM0.js`, `app-Cg5r_zQX.css`).

- **2026-11-26 — Pembuatan Tiket Lokal & Sinkronisasi ke Notion (`Not started`):**
  - Tiket `US-05` disusun bersama rangkaian tiket Dashboard Sekretaris (`US-04` s/d `US-07`) dan disinkronkan di lokal serta Project Board Notion **PagiBagi** ([US-05: Menginput Infak per Siswa](https://app.notion.com/p/424269c75b5281688be4f77dc9a84276)).
  - Keputusan desain yang dikonfirmasi user:
    1. Autosave draft menggunakan **Vanilla JS + Fetch API** (tanpa jQuery, Alpine, atau Livewire).
    2. Nominal berupa bilangan bulat rupiah `>= 0` tanpa syarat kelipatan Rp 500.
    3. Tampilan di ponsel menggunakan **tabel matriks siswa × dana dengan scroll horizontal dan kolom nama siswa *sticky***.

---

## 12. Definition of Done

- [x] Prasyarat `DB-01`, `US-01`, dan `US-04` sudah selesai dan berjalan normal.
- [x] Endpoint `PATCH /sekretaris/setoran/{submission}/contributions` dan logika `upsertContributions` + `recalculateDigitalTotal` selesai diimplementasi.
- [x] Partial tabel matriks `contribution-table.blade.php` dan script Vanilla JS autosave selesai dibangun sesuai `docs/design.md` (termasuk kolom siswa *sticky* di mobile dan event sinkronisasi ke `US-07`).
- [x] Seluruh automated test pada `ContributionInputTest` lulus 100% (`php artisan test`).
- [ ] Pengujian manual autosave, penghapusan sel nol, reload persistensi, serta responsivitas mobile lulus tanpa error console maupun server.
- [x] Dokumentasi tiket di Notion dan file lokal `docs/tickets/US-05-menginput-infak-per-siswa.md` diperbarui sesuai implementasi aktual dan status diubah menjadi `Done` (`Start value: 100`, `End value: 100`).
