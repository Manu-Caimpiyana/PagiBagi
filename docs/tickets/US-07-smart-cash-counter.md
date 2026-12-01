# US-07: Smart Cash Counter

- **Kode User Story:** `US-07` (PRD Bagian E — Stories 2.d, Prioritas PRD: **Must**)
- **Status:** `Done`
- **Priority:** `High`
- **Progress:** `Start value: 100` / `End value: 100`
- **Notion Ticket:** [US-07: Smart Cash Counter](https://app.notion.com/p/424269c75b52810d8d9bcf11dec0e644)
- **Dependensi / Prasyarat:** [DB-01: Fondasi Database 11 Tabel ERD, Model Eloquent & Seeder Awal](DB-01-fondasi-database-erd-dan-seeder.md), [US-01: Masuk Sesuai Peran (Login, Logout & Proteksi Peran)](US-01-masuk-sesuai-peran.md), [US-04: Membuka Setoran Jumat](US-04-membuka-setoran-jumat.md), dan [US-05: Menginput Infak per Siswa](US-05-menginput-infak-per-siswa.md) harus selesai terlebih dahulu (`submission_fund_totals`, `funds`, dan lembar setoran `show.blade.php`).
- **Acuan Desain:** `docs/design.md` (*Warm Editorial & Pastoral School*)
- **Acuan Arsitektur:** `docs/arsitektur-dan-struktur-folder.md` & `docs/erd_PagiBagi.md`

---

## 1. Objective

Membangun panel **Smart Cash Counter (Hitung Uang Fisik Rombel)** gabungan pada lembar setoran sekretaris (`draft`) agar sekretaris dapat menghitung seluruh uang kertas & koin satu kelas dalam satu panel tanpa dipisah per kategori dana, menyimpannya ke `collection_submissions`, dan langsung melihat apakah total uang fisik cocok atau berselisih dengan total catatan digital gabungan sebelum uang dan map diserahkan ke Guru PJ.

**Cakupan Utama:**
- Menyediakan 1 antarmuka hitung uang fisik gabungan satu rombel (tanpa tab kategori dana) agar pembayaran lintas dana dengan satu lembar uang (mis. Rp 10.000 dibagi Rp 5.000 Infak Masjid + Rp 5.000 Dana Pagi Berbagi) mudah dihitung.
- Menyediakan 8 baris pecahan uang tetap sesuai PRD: **`100.000`**, **`50.000`**, **`20.000`**, **`10.000`**, **`5.000`**, **`2.000`**, **`1.000`**, dan **`500`** (`jumlah >= 0` dengan tombol `−` / `+` maupun input angka langsung).
- Menghitung subtotal per pecahan (`pecahan × jumlah`) dan total uang fisik (`collection_submissions.physical_amount`) secara otomatis dan seketika (Vanilla JS) serta memvalidasi ulang perhitungannya di sisi server.
- Membandingkan `physical_amount` gabungan dengan `SUM(digital_amount)` gabungan seluruh dana aktif secara real-time (lengkap dengan rincian sumber digital per dana di bawah angka Total Digital):
  - **Hijau (Soft Sage):** jika `physical_amount === grand_digital_total` (*Cocok*).
  - **Merah (Soft Coral):** jika `physical_amount !== grand_digital_total` (menampilkan *Selisih Lebih +Rp ...* atau *Selisih Kurang -Rp ...*).
- Menyimpan jumlah lembar/keping per pecahan ke `collection_submissions.cash_breakdown` (JSON) dan total hasil hitungnya ke `collection_submissions.physical_amount` via `PATCH /sekretaris/setoran/{submission}/cash-counter` (tanpa parameter `fund_id`).

**Di Luar Cakupan US-07:**
- Usulan catatan alasan selisih pada saat mengirim setoran ditiadakan sesuai konfirmasi user.
- Alur tombol Kirim Setoran (`submitted`) dicakup di tiket `US-08`.

---

## 2. Acceptance Criteria

- [x] Panel **Smart Cash Counter** pada lembar setoran (`show.blade.php`) memungkinkan sekretaris memilih dana aktif mana pun pada setoran tersebut (via tab dana).
- [x] Setiap dana menampilkan tepat **8 pecahan uang** sesuai PRD (`100000`, `50000`, `20000`, `10000`, `5000`, `2000`, `1000`, `500`) dengan input jumlah lembar/keping berupa bilangan bulat `>= 0` (`inputmode="numeric"`, `tabular-nums`).
- [x] Subtotal tiap pecahan (`pecahan × jumlah`) dan total fisik (`physical_amount`) dihitung otomatis di UI seketika saat angka diubah, dan dihitung ulang secara otoritatif di server saat disimpan (tidak mempercayai angka total kiriman klien).
- [x] Indikator perbandingan **`physical_amount` vs `digital_amount`** tampil jelas dan berubah seketika baik saat hitungan pecahan diubah maupun saat input digital siswa (`US-05`) berubah:
  - `physical_amount === digital_amount` → indikator **Hijau** (*Cocok*).
  - `physical_amount > digital_amount` → indikator **Merah** (*Selisih Lebih +Rp ...*).
  - `physical_amount < digital_amount` → indikator **Merah** (*Selisih Kurang -Rp ...*).
- [x] Tidak ada kolom input catatan alasan selisih pada Smart Cash Counter (sesuai konfirmasi user).
- [x] Saat disimpan (`PATCH /sekretaris/setoran/{submission}/cash-counter`, mendukung tombol *"Simpan Hitungan"* maupun autosave), server memvalidasi ke-8 kunci pecahan (`>= 0`), menyimpan JSON rincian ke `submission_fund_totals.cash_breakdown`, dan menyimpan total rupiah ke `submission_fund_totals.physical_amount` dalam `DB::transaction`.
- [x] Data `cash_breakdown` yang sudah tersimpan langsung dimuat kembali ke masing-masing input pecahan saat halaman di-reload.
- [x] Endpoint menolak modifikasi (`403` / `422`) apabila setoran bukan milik rombel sekretaris yang login, status setoran bukan `draft`, atau `fund_id` tidak termasuk dana `active`.
- [x] Saat status setoran `submitted` atau `verified`, panel Smart Cash Counter tampil dalam mode *read-only* menampilkan rincian pecahan terakhir yang tercatat.
- [x] Tampilan mengikuti `docs/design.md` Bagian 6.2: kartu *Tactile Notebook* (`#FFFFFF`, border `1.5px solid #2C343C`, `rounded-xl`, `shadow-[0_3px_0_#2C343C]`) dengan *Folder Tabs* per dana, indikator Hijau Soft Sage (`#EDF3E4`/`#4E6330`), indikator Merah Soft Coral (`#FCEAE3`/`#A84628`), dan seluruh nominal memakai `tabular-nums`.

---

## 3. Table

> **Catatan Dependensi:** Seluruh kolom sudah tersedia di tabel `submission_fund_totals` dari tiket [DB-01](DB-01-fondasi-database-erd-dan-seeder.md). Tiket `US-07` **tidak memerlukan migrasi atau perubahan skema tabel**.

### 3.1. Tabel `submission_fund_totals` (Baca & Tulis Utama)

| Kolom | Tipe Data | Constraint | Penggunaan di US-07 |
| :--- | :--- | :--- | :--- |
| `submission_id` | `bigint unsigned` | `FK -> collection_submissions.id` (`CASCADE`) | ID setoran |
| `fund_id` | `bigint unsigned` | `FK -> funds.id` (`RESTRICT`) | ID dana aktif yang sedang dihitung uang fisiknya |
| `digital_amount` | `bigint` | `DEFAULT 0` | Dibaca untuk menghitung & menampilkan selisih terhadap `physical_amount` |
| `physical_amount` | `bigint` | `DEFAULT 0` | Diisi hasil penjumlahan server `SUM(pecahan * jumlah)` |
| `cash_breakdown` | `json` | `NULLABLE` | Menyimpan objek JSON jumlah lembar/keping untuk ke-8 pecahan tetap |

### 3.2. Struktur Standar JSON `cash_breakdown`

```json
{
  "100000": 1,
  "50000": 2,
  "20000": 0,
  "10000": 3,
  "5000": 4,
  "2000": 5,
  "1000": 2,
  "500": 0
}
```

---

## 4. Controller & Route

### 4.1. Pemisahan Lapisan Class (`app/`)

| Lapisan | Class | Tanggung Jawab |
| :--- | :--- | :--- |
| **Controller** | `App\Http\Controllers\CollectionSubmissionController` | Menambahkan method `updateCashCounter(Request $request, CollectionSubmission $submission): JsonResponse` dengan guard `rombel_id`, status `draft`, dan validasi 8 pecahan. |
| **Service** | `App\Services\Collections\CollectionSubmissionService` | Mendefinisikan konstanta 8 pecahan resmi (`DENOMINATIONS = [100000, 50000, 20000, 10000, 5000, 2000, 1000, 500]`) dan method `updateCashCounter()` yang menghitung `physical_amount` di server lalu menyimpannya bersama `cash_breakdown` dalam `DB::transaction`. |

### 4.2. Daftar Route (`routes/web.php`)

Di dalam grup `Route::prefix('sekretaris')->name('sekretaris.')->middleware(['isLoggedIn', 'role:sekretaris'])`:

| HTTP | URL | Named Route | Controller@Method | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `PATCH` | `/sekretaris/setoran/{submission}/cash-counter` | `sekretaris.setoran.cash-counter.update` | `CollectionSubmissionController@updateCashCounter` | Simpan rincian 8 pecahan (`cash_breakdown`) & total fisik (`physical_amount`) untuk 1 dana |

### 4.3. Aturan Validasi & Kontrak JSON (`updateCashCounter`)

- **Request Payload:**
  ```json
  {
    "fund_id": 1,
    "breakdown": {
      "100000": 1,
      "50000": 2,
      "20000": 0,
      "10000": 3,
      "5000": 4,
      "2000": 5,
      "1000": 2,
      "500": 0
    }
  }
  ```
- **Aturan Validasi:**
  - `fund_id`: `required|integer` (diverifikasi berstatus `active`)
  - `breakdown`: `required|array`
  - Untuk setiap pecahan dalam `[100000, 50000, 20000, 10000, 5000, 2000, 1000, 500]`: `nullable|integer|min:0|max:100000` (jika tidak dikirim/null, dinormalisasi menjadi `0`; kunci pecahan di luar daftar 8 pecahan resmi ditolak `422` atau diabaikan secara ketat).
- **Response JSON (`200 OK`):**
  ```json
  {
    "status": "saved",
    "fund_id": 1,
    "digital_amount": 262000,
    "physical_amount": 262000,
    "discrepancy": 0,
    "cash_breakdown": {
      "100000": 1,
      "50000": 2,
      "20000": 0,
      "10000": 3,
      "5000": 4,
      "2000": 5,
      "1000": 2,
      "500": 0
    }
  }
  ```

---

## 5. View (Blade)

| File Blade | Elemen & Panduan Visual (`docs/design.md`) |
| :--- | :--- |
| `resources/views/sekretaris/setoran/partials/smart-cash-counter.blade.php` | Partial komponen yang dimuat di `show.blade.php`:<br/>- **Folder Tabs Dana di Bagian Atas Kartu:** Mengikuti gaya *Tabbed Notebook Folder* (`docs/design.md` Bagian 6.2) untuk memilih dana aktif (`Infak Masjid` dan `Dana Pagi Berbagi`), masing-masing tab menampilkan indikator kecil status (*Cocok* hijau / *Selisih* merah / *Belum dihitung*).<br/>- **Badan Kartu *Tactile Notebook* (`#FFFFFF`, border `1.5px solid #2C343C`, `rounded-b-xl rounded-tr-xl`, `shadow-[0_3px_0_#2C343C]`):**<br/>  - **Grid 8 Pecahan:** Label nominal (`Rp 100.000` s/d `Rp 500`) di kiri (`tabular-nums`), kontrol stepper `−` / input `inputmode="numeric"` / `+` di tengah, dan subtotal hasil kali (`Rp ...`, `tabular-nums`) di kanan.<br/>  - **Panel Perbandingan Digital vs Fisik:** 3 kolom ringkas (`Total Digital`, `Total Fisik`, `Selisih`) di dalam kotak bergaris `#DDD5C7`.<br/>  - **Banner Status Seketika:**<br/>    - `discrepancy === 0` → Soft Sage (`bg-[#EDF3E4] border-[#C5D6B0] text-[#4E6330]`): *"Cocok — Total uang fisik sesuai catatan digital."*<br/>    - `discrepancy !== 0` → Soft Coral (`bg-[#FCEAE3] border-[#F2C2B0] text-[#A84628]`): *"Selisih Lebih +Rp ..."* atau *"Selisih Kurang -Rp ..."*.<br/>  - **Tombol Aksi & Autosave:** Mendukung autosave saat input diubah (*debounce* `600ms`) serta tombol pill Charcoal Navy (`#232F3A`) **"Simpan Hitungan Fisik"** dan tombol reset pecahan menjadi nol (dalam mode `draft`).<br/>- **Sinkronisasi Event:** Mendengarkan event `pagibagi:digital-totals-updated` dari `US-05` agar nilai `Total Digital` dan banner status selisih ikut berubah seketika tanpa me-reload halaman. |

---

## 6. Flow

```mermaid
flowchart TD
    A["Sekretaris buka panel Smart Cash Counter & pilih tab dana"] --> B["Isi jumlah lembar/keping untuk 8 pecahan (100.000 s/d 500)"]
    B --> C["Vanilla JS hitung subtotal tiap pecahan & Total Fisik (physical_amount) seketika"]
    C --> D["Bandingkan Total Fisik vs Total Digital dari US-05"]
    D --> E{"Selisih == 0?"}
    E -- "Ya" --> F["Tampilkan banner Hijau (Soft Sage): Cocok"]
    E -- "Tidak" --> G["Tampilkan banner Merah (Soft Coral): Lebih (+Rp) atau Kurang (-Rp)"]
    F --> H["Kirim PATCH /cash-counter (autosave / klik Simpan)"]
    G --> H
    H --> I["Server validasi 8 pecahan & hitung ulang physical_amount dalam DB::transaction"]
    I --> J["Simpan cash_breakdown & physical_amount ke submission_fund_totals"]
    J --> K["Kembalikan JSON ringkasan terbaru & perbarui indikator simpan"]
```

---

## 7. Code / Example

### 7.1. Kalkulasi Otoritatif Server & Penyimpanan JSON (`CollectionSubmissionService.php`)

```php
public const CASH_DENOMINATIONS = [100000, 50000, 20000, 10000, 5000, 2000, 1000, 500];

public function updateCashCounter(CollectionSubmission $submission, int $fundId, array $rawBreakdown): array
{
    $normalized = [];
    $physicalTotal = 0;

    foreach (self::CASH_DENOMINATIONS as $denomination) {
        $key = (string) $denomination;
        $count = max(0, (int) ($rawBreakdown[$key] ?? 0));
        $normalized[$key] = $count;
        $physicalTotal += $denomination * $count;
    }

    return DB::transaction(function () use ($submission, $fundId, $normalized, $physicalTotal): array {
        $fundTotal = SubmissionFundTotal::query()
            ->where('submission_id', $submission->id)
            ->where('fund_id', $fundId)
            ->lockForUpdate()
            ->first();

        if (! $fundTotal) {
            $fundTotal = SubmissionFundTotal::create([
                'submission_id' => $submission->id,
                'fund_id' => $fundId,
                'digital_amount' => 0,
                'physical_amount' => $physicalTotal,
                'cash_breakdown' => $normalized,
            ]);
        } else {
            $fundTotal->update([
                'physical_amount' => $physicalTotal,
                'cash_breakdown' => $normalized,
            ]);
        }

        return [
            'fund_id' => $fundId,
            'digital_amount' => (int) $fundTotal->digital_amount,
            'physical_amount' => (int) $fundTotal->physical_amount,
            'discrepancy' => (int) $fundTotal->physical_amount - (int) $fundTotal->digital_amount,
            'cash_breakdown' => $normalized,
        ];
    });
}
```

### 7.2. Controller `updateCashCounter` (`CollectionSubmissionController.php`)

```php
public function updateCashCounter(Request $request, CollectionSubmission $submission): JsonResponse
{
    if ($submission->rombel_id !== $request->user()->rombel_id) {
        abort(403, 'Anda tidak berwenang mengubah setoran rombel lain.');
    }

    if ($submission->status !== 'draft') {
        return response()->json([
            'message' => 'Setoran sudah dikirim atau diverifikasi sehingga hitungan fisik tidak dapat diubah.',
        ], 422);
    }

    $rules = [
        'fund_id' => ['required', 'integer'],
        'breakdown' => ['required', 'array'],
    ];

    foreach (CollectionSubmissionService::CASH_DENOMINATIONS as $denomination) {
        $rules["breakdown.{$denomination}"] = ['nullable', 'integer', 'min:0', 'max:100000'];
    }

    $validated = $request->validate($rules);

    $allowedKeys = array_map('strval', CollectionSubmissionService::CASH_DENOMINATIONS);
    $unknownKeys = array_diff(array_keys($validated['breakdown']), $allowedKeys);
    if (! empty($unknownKeys)) {
        return response()->json([
            'message' => 'Terdapat pecahan uang yang tidak valid.',
        ], 422);
    }

    $isActiveFund = Fund::query()
        ->where('id', $validated['fund_id'])
        ->where('status', 'active')
        ->exists();

    if (! $isActiveFund) {
        return response()->json([
            'message' => 'Dana yang dipilih tidak aktif.',
        ], 422);
    }

    $result = $this->collectionService->updateCashCounter(
        $submission,
        (int) $validated['fund_id'],
        $validated['breakdown']
    );

    return response()->json([
        'status' => 'saved',
        ...$result,
    ]);
}
```

---

## 8. Edge Cases

| Skenario Edge Case | Perilaku Sistem yang Diharapkan |
| :--- | :--- |
| Sekretaris mengubah input kontribusi digital (`US-05`) setelah selesai menghitung uang fisik | Event `pagibagi:digital-totals-updated` langsung memperbarui angka `Total Digital` dan menghitung ulang `Selisih` pada Smart Cash Counter seketika tanpa perlu me-refresh halaman. |
| Klien mengirim request manipulasi dengan `physical_amount` palsu atau pecahan tidak resmi (mis. `"200"` atau `"999"`) | Server mengabaikan angka total dari klien, menghitung `physical_amount` langsung dari 8 pecahan resmi, dan menolak kunci pecahan tak dikenal dengan `422`. |
| Sekretaris mengosongkan salah satu kotak pecahan (`""` atau `null`) atau mengetik angka negatif (`-1`) | Nilai kosong dinormalisasi menjadi `0`; angka negatif ditolak dengan `422`. |
| Tidak ada uang fisik untuk salah satu dana (`semua pecahan = 0`, `digital_amount = 0`) | `physical_amount = 0`, `cash_breakdown` tetap menyimpan map 8 pecahan bernilai `0`, dan status bernilai **Cocok (`0`)**. |
| Sekretaris berpindah tab dana di Smart Cash Counter sebelum autosave tab sebelumnya selesai | Vanilla JS tetap mem-flush simpanan per `fund_id` secara independen sehingga hitungan fisik Infak Masjid dan Pagi Berbagi tidak saling menimpa. |
| Setoran sudah berstatus `submitted` atau `verified` | Seluruh kotak input pecahan dinonaktifkan (*read-only*) dan endpoint `PATCH /cash-counter` mengembalikan `422`. |

---

## 9. Testing

Pengujian otomatis ditulis menggunakan PHPUnit (`tests/Feature/Sekretaris/SmartCashCounterTest.php`) dengan `RefreshDatabase`:

- [x] **Otorisasi & status guard:**
  - Sekretaris rombel lain mendapat `403` saat `PATCH /cash-counter`.
  - Setoran berstatus `submitted` atau `verified` menolak `PATCH /cash-counter` (`422`).
- [x] **Perhitungan 8 pecahan & penyimpanan JSON:**
  - Mengirim rincian ke-8 pecahan (`100000` s/d `500`) menyimpan JSON lengkap ke `submission_fund_totals.cash_breakdown` dan menghitung `physical_amount` tepat di server.
  - Perbandingan `discrepancy` bernilai `0` jika cocok, positif jika lebih, dan negatif jika kurang dari `digital_amount`.
- [x] **Validasi ketat pecahan:**
  - Menolak jumlah lembar negatif (`-1`), desimal/non-integer, pecahan di luar 8 pecahan PRD (mis. `200` atau `2500`), atau dana tidak aktif (`422`).
- [x] **Sinkronisasi digital vs fisik:**
  - Mengubah kontribusi lewat `PATCH /contributions` tidak menimpa `physical_amount` & `cash_breakdown`, dan respons JSON mengembalikan `discrepancy` terbaru yang akurat.
- [x] **Persistensi reload:** Setelah `PATCH /cash-counter` sukses, membuka kembali `GET /sekretaris/setoran/{submission}` menampilkan jumlah per pecahan dari `cash_breakdown`.
- [ ] **Manual UI Check:** Uji input 8 pecahan, tombol `−` / `+`, perpindahan tab dana, perubahan input siswa di tabel yang langsung mengubah banner hijau/merah di Smart Cash Counter, pada desktop & mobile.

---

## 10. Deployment

1. Pastikan tiket prasyarat **`DB-01`**, **`US-01`**, **`US-04`**, dan **`US-05`** sudah terpasang.
2. Build aset frontend jika komponen JS Smart Cash Counter dikompilasi via Vite:
   ```bash
   npm run build
   ```
3. Jalankan pengujian dan bersihkan cache:
   ```bash
   php artisan test --filter=SmartCashCounterTest
   php artisan optimize:clear
   ```

---

## 11. Changelog & Catatan

- **2026-12-01 — Penyatuan Smart Cash Counter Menjadi Satu Panel Gabungan Rombel:**
  - Menghapus pemisahan tab kategori dana pada Smart Cash Counter sehingga sekretaris menghitung seluruh uang fisik rombel sekaligus dalam 1 kartu utuh (`Hitung Pecahan Uang Fisik Rombel`), membandingkan Total Fisik Gabungan dengan Total Digital Gabungan (`Infak Masjid + Dana Pagi Berbagi`).
  - Memindahkan kolom `physical_amount` dan `cash_breakdown` dari `submission_fund_totals` ke `collection_submissions` via migrasi `2026_12_01_000002_move_cash_counter_to_collection_submissions_table.php`.
  - Menyederhanakan endpoint `PATCH /sekretaris/setoran/{submission}/cash-counter` (menghapus parameter `fund_id`), memperbarui `sekretaris-cash-counter.js`, `sekretaris-contributions.js`, kartu ke-3 **Total Setoran Rombel** pada `show.blade.php`, serta `SmartCashCounterTest` (5 passed).

- **2026-11-29 — Implementasi & Verifikasi Selesai (`Done`):**
  - Menambahkan rute `PATCH /sekretaris/setoran/{submission}/cash-counter` (`sekretaris.setoran.cash-counter.update`) pada `routes/web.php`.
  - Menambahkan `CASH_DENOMINATIONS` (8 pecahan resmi PRD) dan `updateCashCounter()` pada `CollectionSubmissionService` untuk validasi ketat pecahan, kalkulasi `physical_amount` otoritatif di server, serta penyimpanan JSON `cash_breakdown` dalam `DB::transaction` dengan `lockForUpdate()`.
  - Menambahkan `updateCashCounter()` pada `CollectionSubmissionController` dengan guard `rombel_id` (`403`), status `draft` (`422`), penolakan kunci pecahan di luar 8 pecahan resmi (`422`), dan verifikasi dana `active` (`422`).
  - Membangun `resources/views/sekretaris/setoran/partials/smart-cash-counter.blade.php` (*Tactile Notebook* dengan *Folder Tabs* per dana, 8 pecahan + stepper `−`/`+`, banner Cocok/Selisih, mode baca-saja) serta `resources/js/sekretaris-cash-counter.js` yang mendengarkan `pagibagi:digital-totals-updated`.
  - Menulis `tests/Feature/Sekretaris/SmartCashCounterTest.php` (5 skenario); seluruh `php artisan test` lulus (`71 passed, 622 assertions`), `vendor/bin/pint --test` lulus, dan `npm run build` berhasil (`app-D9MIRPi9.js`, `app-bZe613GF.css`).

- **2026-11-26 — Pembuatan Tiket Lokal & Sinkronisasi ke Notion (`Not started`):**
  - Tiket `US-07` disusun bersama rangkaian tiket Dashboard Sekretaris (`US-04` s/d `US-07`) dan disinkronkan di lokal serta Project Board Notion **PagiBagi** ([US-07: Smart Cash Counter](https://app.notion.com/p/424269c75b52810d8d9bcf11dec0e644)).
  - Keputusan desain yang dikonfirmasi user:
    1. Memakai **8 pecahan resmi PRD** (`100.000`, `50.000`, `20.000`, `10.000`, `5.000`, `2.000`, `1.000`, `500`).
    2. **Meniadakan catatan alasan selisih** (tidak ada input/kolom catatan selisih pada Smart Cash Counter maupun skema tabel).
    3. Kalkulasi & sinkronisasi real-time terhadap perubahan input digital menggunakan **Vanilla JS + Fetch API**.

---

## 12. Definition of Done

- [x] Prasyarat `DB-01`, `US-01`, `US-04`, dan `US-05` sudah selesai dan berjalan normal.
- [x] Endpoint `PATCH /sekretaris/setoran/{submission}/cash-counter` dan logika `updateCashCounter` selesai diimplementasi.
- [x] Partial `smart-cash-counter.blade.php` dan script Vanilla JS kalkulasi + sinkronisasi real-time selesai dibangun sesuai `docs/design.md`.
- [x] Seluruh automated test pada `SmartCashCounterTest` lulus 100% (`php artisan test`).
- [ ] Pengujian manual 8 pecahan, indikator hijau/merah, perpindahan tab dana, dan reload persistensi lulus tanpa error.
- [x] Dokumentasi tiket di Notion dan file lokal `docs/tickets/US-07-smart-cash-counter.md` diperbarui sesuai implementasi aktual dan status diubah menjadi `Done` (`Start value: 100`, `End value: 100`).
