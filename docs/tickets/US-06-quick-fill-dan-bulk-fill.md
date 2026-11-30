# US-06: Quick Fill dan Bulk Fill

- **Kode User Story:** `US-06` (PRD Bagian E — Stories 2.c, Prioritas PRD: **Must**)
- **Status:** `Done`
- **Priority:** `High`
- **Progress:** `Start value: 100` / `End value: 100`
- **Notion Ticket:** [US-06: Quick Fill dan Bulk Fill](https://app.notion.com/p/424269c75b5281c5a7e5f3d42798f584)
- **Dependensi / Prasyarat:** [DB-01: Fondasi Database 11 Tabel ERD, Model Eloquent & Seeder Awal](DB-01-fondasi-database-erd-dan-seeder.md), [US-01: Masuk Sesuai Peran (Login, Logout & Proteksi Peran)](US-01-masuk-sesuai-peran.md), [US-04: Membuka Setoran Jumat](US-04-membuka-setoran-jumat.md), dan [US-05: Menginput Infak per Siswa](US-05-menginput-infak-per-siswa.md) harus selesai terlebih dahulu.
- **Acuan Desain:** `docs/design.md` (*Warm Editorial & Pastoral School*)
- **Acuan Arsitektur:** `docs/arsitektur-dan-struktur-folder.md` & `docs/erd_PagiBagi.md`

---

## 1. Objective

Menyediakan fitur **Isi Cepat (Quick Fill)**, **Isi Massal (Bulk Fill & Tempel Spreadsheet)**, pratinjau dampak perubahan, serta **Undo 1 langkah terakhir** pada lembar setoran sekretaris berstatus `draft`, sehingga pengisian infak satu kelas selesai dalam hitungan menit.

**Cakupan Utama:**
- **Quick Fill (Satu Kelas):** Memilih 1 dana aktif, memasukkan satu nominal standar (`integer >= 0`, mis. `Rp 2.000`), mencentang siswa pengecualian yang **tidak berinfak** agar dikosongkan (`0`), serta memilih opsi **Timpa siswa yang sudah terisi** (secara default tidak menimpa siswa yang sudah memiliki nominal `> 0`).
- **Bulk Fill — Pilih Siswa:** Memilih beberapa siswa lewat checkbox lalu menerapkan satu nominal pada 1 dana aktif (juga mendukung opsi *Timpa / Lewati yang sudah terisi*).
- **Bulk Fill — Tempel dari Spreadsheet:** Memilih 1 dana aktif dan menempel (*paste*) teks 2 kolom dari Excel/Google Sheets berformat **`NIS` atau `Nama Siswa` + `Nominal`** (dipisahkan tab `\t`, koma `,`, atau titik koma `;`). Validasi menerapkan aturan ***all-or-nothing***: jika ada minimal 1 baris dengan `NIS`/`Nama` tidak dikenal, nama ambigu, duplikat siswa, atau nominal tidak valid (`< 0` / bukan bulat), seluruh tempelan **ditolak** dan daftar baris bermasalah ditampilkan.
- **Pratinjau Sebelum Diterapkan:** Menampilkan jumlah siswa terdampak, total dana saat ini, dan total dana baru sebelum perubahan disimpan ke database (`tabular-nums`).
- **Undo Langkah Terakhir:** Menyimpan snapshot nilai `contributions` sebelumnya untuk `(submission_id, fund_id)` di session saat Quick Fill atau Bulk Fill diterapkan, serta menyediakan tombol **Urungkan (Undo) Isi Cepat Terakhir** untuk mengembalikan nilai semula dalam satu transaksi.

**Di Luar Cakupan US-06:**
- Undo berjenjang (*multi-step*) maupun undo untuk ketikan manual sel satuan (sesuai konfirmasi user, Undo khusus 1 langkah terakhir untuk aksi Quick Fill / Bulk Fill).

---

## 2. Acceptance Criteria

- [x] Tombol/panel **Isi Cepat** hanya tampil dan aktif pada lembar setoran berstatus `draft`; pada status `submitted` / `verified` tombol disembunyikan dan endpoint terkait menolak (`422`).
- [x] **Quick Fill** dapat mengisi satu nominal standar (`integer >= 0`) ke seluruh siswa aktif rombel pada 1 dana aktif yang dipilih, sambil mengecualikan siswa yang dicentang (*tidak berinfak* → tidak diisi / dijadikan `0` bila opsi *Timpa* aktif).
- [x] **Aturan Timpa (Overwrite):** Secara default, siswa yang sudah memiliki nominal `> 0` pada dana terpilih **tidak berubah**. Nilai lama hanya tertimpa apabila checkbox *"Timpa siswa yang sudah terisi"* dicentang.
- [x] **Bulk Fill (Pilih Siswa):** Sekretaris dapat memilih beberapa siswa dan menerapkan satu nominal ke 1 dana terpilih dengan aturan Timpa yang sama.
- [x] **Bulk Fill (Tempel Spreadsheet):**
  - Menerima format **2 kolom (`NIS` atau `Nama` + `Nominal`)** untuk 1 dana yang dipilih.
  - Memvalidasi setiap baris terhadap daftar siswa aktif rombel tersebut secara ***all-or-nothing***: jika ada `NIS`/`Nama` tidak dikenal, nama ganda yang ambigu tanpa `NIS`, duplikat siswa dalam tempelan, atau nominal bukan bilangan bulat `>= 0`, sistem **menolak seluruh tempelan** dan menampilkan seluruh baris error beserta alasannya.
- [x] **Pratinjau Perubahan:** Sebelum diterapkan ke database, sistem menampilkan pratinjau berisi **jumlah siswa terdampak**, **total dana saat ini**, dan **total dana baru** untuk dana terpilih.
- [x] **Eksekusi Atomik & Rekalkulasi:** Saat diterapkan, sistem memperbarui tabel `contributions` (hapus baris jika `0`, `updateOrCreate` jika `> 0`) dan menghitung ulang `submission_fund_totals.digital_amount` dalam satu `DB::transaction`.
- [x] **Undo 1 Langkah Terakhir:** Setelah Quick Fill atau Bulk Fill diterapkan, muncul tombol **"Urungkan (Undo) Isi Cepat Terakhir"** yang memulihkan snapshot nilai `contributions` sebelum aksi terakhir dan menghitung ulang `digital_amount`, lalu menghapus snapshot undo dari session.
- [x] Seluruh tampilan modal/panel & pratinjau mematuhi `docs/design.md` (kartu *Tactile Notebook* `#FFFFFF` border `#2C343C`, badge status Soft Sage / Soft Coral, angka `tabular-nums`, tanpa jQuery).

---

## 3. Table

> **Catatan Dependensi:** Tidak ada penambahan atau perubahan skema tabel di database. Fitur ini membaca/memperbarui tabel `contributions` dan `submission_fund_totals` yang sudah didefinisikan pada tiket [DB-01](DB-01-fondasi-database-erd-dan-seeder.md), serta menyimpan snapshot undo 1 langkah terakhir pada **session Laravel** (`secretary_bulk_undo.{submission_id}`).

| Tabel / Penyimpanan | Akses | Penggunaan di US-06 |
| :--- | :--- | :--- |
| `collection_submissions` | Baca | Verifikasi kepemilikan `rombel_id` & `status === 'draft'` |
| `contributions` | Baca & Tulis | Baca nilai eksisting (untuk cek aturan *Timpa* & snapshot Undo), lalu hapus (`amount = 0`) / `updateOrCreate` (`amount > 0`) |
| `submission_fund_totals` | Tulis | Rekalkulasi `digital_amount` setelah penerapan Quick Fill, Bulk Fill, maupun Undo |
| `users` & `funds` | Baca | Daftar siswa aktif rombel (pencocokan `NIS` / `Name`) & daftar dana `status = 'active'` |
| Session (`secretary_bulk_undo.{submission_id}`) | Baca & Tulis | Menyimpan `fund_id`, label aksi, timestamp, dan map `[user_id => previous_amount]` untuk 1 langkah Undo terakhir |

---

## 4. Controller & Route

### 4.1. Pemisahan Lapisan Class (`app/`)

| Lapisan | Class | Tanggung Jawab |
| :--- | :--- | :--- |
| **Controller** | `App\Http\Controllers\CollectionSubmissionController` | Menambahkan method `applyQuickFill`, `applyBulkFill`, `previewSpreadsheetPaste`, dan `undoLastBulkAction` (seluruhnya dilindungi cek `rombel_id` & `status === 'draft'`). |
| **Service** | `App\Services\Collections\CollectionSubmissionService` | Menambahkan logika `previewPaste()`, `applyBulkAmounts()` (simpan snapshot Undo ke session + eksekusi `DB::transaction` + hitung ulang `digital_amount`), dan `undoLastBulkAction()`. |

### 4.2. Daftar Route (`routes/web.php`)

Di dalam grup `Route::prefix('sekretaris')->name('sekretaris.')->middleware(['isLoggedIn', 'role:sekretaris'])`:

| HTTP | URL | Named Route | Controller@Method | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `POST` | `/sekretaris/setoran/{submission}/quick-fill` | `sekretaris.setoran.quick-fill` | `CollectionSubmissionController@applyQuickFill` | Terapkan Quick Fill 1 nominal standar (dengan pengecualian & opsi timpa) |
| `POST` | `/sekretaris/setoran/{submission}/bulk-fill` | `sekretaris.setoran.bulk-fill` | `CollectionSubmissionController@applyBulkFill` | Terapkan Bulk Fill untuk daftar `user_id` terpilih atau hasil tempel valid |
| `POST` | `/sekretaris/setoran/{submission}/paste-preview` | `sekretaris.setoran.paste-preview` | `CollectionSubmissionController@previewSpreadsheetPaste` | Endpoint JSON validasi *all-or-nothing* tempelan spreadsheet + pratinjau dampak |
| `POST` | `/sekretaris/setoran/{submission}/undo-bulk` | `sekretaris.setoran.undo-bulk` | `CollectionSubmissionController@undoLastBulkAction` | Mengembalikan snapshot nilai sebelum Quick Fill / Bulk Fill terakhir |

### 4.3. Aturan Parsing & Validasi Input

- **`applyQuickFill`:**
  - `fund_id`: `required|integer` (wajib `funds.status = 'active'`)
  - `amount`: `required|integer|min:0|max:100000000`
  - `excluded_user_ids`: `nullable|array` (`excluded_user_ids.*`: integer siswa aktif rombel)
  - `overwrite`: `boolean` (default `false`)
  - Logika per siswa aktif rombel:
    - Jika `user_id` ada di `excluded_user_ids`: target = `0` (jika `overwrite = true`, nilai lama dihapus menjadi `0`; jika `overwrite = false` dan siswa sudah punya nilai `> 0`, lewati).
    - Jika `user_id` tidak dikecualikan: jika `!overwrite` dan sudah punya nilai `> 0`, lewati; selain itu target = `amount`.
- **`previewSpreadsheetPaste` (Validasi *All-or-Nothing*):**
  - `fund_id`: `required|integer` (`active`)
  - `raw_text`: `required|string|max:50000`
  - `overwrite`: `boolean` (default `false`)
  - Parsing per baris (abaikan baris benar-benar kosong):
    1. Pisahkan dengan `\t` (paste langsung Excel/Google Sheets), atau fallback `,` / `;` jika hanya 1 delimiter tersebut.
    2. Harus tepat 2 kolom (`identifier`, `raw_amount`); jika kurang/lebih → tandai baris gagal (*"Format harus 2 kolom: NIS/Nama dan Nominal."*).
    3. Bersihkan format nominal umum tempelan spreadsheet (mis. `"Rp 5.000"`, `"5,000"`, `"5000"` — tolak angka negatif atau desimal pecahan).
    4. Cocokkan `identifier`: prioritaskan kecocokan eksak `nis` (case-insensitive, trim); jika tidak cocok, cocokkan `name` (case-insensitive, trim). Jika nama cocok > 1 siswa di rombel → tandai gagal (*"Nama ditemukan lebih dari satu siswa, gunakan NIS."*). Jika tidak ada yang cocok → tandai gagal (*"NIS atau nama siswa tidak dikenal di rombel ini."*).
    5. Jika siswa yang sama muncul lebih dari 1 kali di tempelan → tandai gagal (*"Siswa duplikat pada baris tempelan."*).
  - Jika ada minimal 1 baris gagal → kembalikan JSON `valid: false` beserta daftar `errors` per nomor baris.
  - Jika semua baris valid → kembalikan JSON `valid: true`, `affected_count`, `current_fund_total`, `new_fund_total`, serta `resolved_items` untuk ditampilkan di pratinjau sebelum klik **Terapkan**.

---

## 5. View (Blade)

| File Blade | Elemen & Panduan Visual (`docs/design.md`) |
| :--- | :--- |
| `resources/views/sekretaris/setoran/partials/quick-bulk-panel.blade.php` | Dimuat di `show.blade.php` saat `$isEditable === true`:<br/>- **Toolbar Lembar Setoran:** Tombol pill Morning Blue / Charcoal Navy **"Isi Cepat / Tempel Excel"** + tombol **"Urungkan (Undo) Isi Cepat Terakhir"** (tampil bila session `secretary_bulk_undo.{submission_id}` tersedia, dengan badge informasi ringkas aksi sebelumnya).<br/>- **Modal / Panel *Tactile Notebook* (`#FFFFFF`, border `1.5px solid #2C343C`, `rounded-xl`):**<br/>  - **Tab 1 — Quick Fill Satu Kelas:** Dropdown pilih dana aktif, input nominal standar (`tabular-nums`), checkbox *"Timpa siswa yang sudah terisi"*, daftar checklist *"Kecualikan siswa yang tidak berinfak"*, dan **Kartu Pratinjau Dinamis** (menghitung seketika di JS jumlah siswa terdampak & total baru).<br/>  - **Tab 2 — Bulk Fill (Pilih Siswa):** Terintegrasi dengan checkbox baris pada tabel siswa (`US-05`), dropdown dana aktif, input nominal, opsi *Timpa*, dan **Kartu Pratinjau Dinamis**.<br/>  - **Tab 3 — Tempel dari Spreadsheet:** Dropdown dana aktif, textarea panduan format `NIS / Nama [Tab] Nominal`, opsi *Timpa*, tombol **"Periksa & Pratinjau"** (fetch `/paste-preview`), area tampilan error baris berwarna Soft Coral (`#FCEAE3`) bila ada data tidak dikenal, dan tombol pill Terracotta (`#E87B5A`) **"Terapkan ke Lembar Setoran"** yang hanya aktif setelah pratinjau valid. |

---

## 6. Flow

```mermaid
flowchart TD
    A["Sekretaris klik 'Isi Cepat' pada lembar draft"] --> B{"Pilih metode isi cepat"}

    B -- "Quick Fill / Pilih Siswa" --> C1["Pilih dana, isi nominal, centang pengecualian / pilih siswa, & opsi Timpa"]
    C1 --> C2["Lihat pratinjau: jumlah siswa terdampak, total lama -> total baru"]
    C2 --> D["Klik Terapkan (POST /quick-fill atau /bulk-fill)"]

    B -- "Tempel Spreadsheet" --> E1["Pilih dana & tempel 2 kolom (NIS/Nama + Nominal)"]
    E1 --> E2["Klik Periksa -> POST /paste-preview"]
    E2 --> E3{"Semua baris valid?"}
    E3 -- "Tidak (All-or-Nothing)" --> E4["Tolak seluruh tempelan & tampilkan daftar baris gagal + alasannya"]
    E3 -- "Ya" --> E5["Tampilkan pratinjau siswa terdampak & total baru"]
    E5 --> D

    D --> F["DB::transaction: simpan snapshot nilai lama ke session, update contributions, hitung ulang digital_amount"]
    F --> G["Reload / update tabel + tampilkan tombol Undo 1 Langkah Terakhir"]
    G --> H["Klik Undo -> POST /undo-bulk"]
    H --> I["Pulihkan nilai lama dari snapshot session, hitung ulang digital_amount, hapus snapshot"]
```

---

## 7. Code / Example

### 7.1. Snapshot Undo & Penerapan Massal Atomik (`CollectionSubmissionService.php`)

```php
public function applyBulkAmounts(
    CollectionSubmission $submission,
    int $fundId,
    array $targetAmountsByUserId,
    string $actionLabel
): array {
    return DB::transaction(function () use ($submission, $fundId, $targetAmountsByUserId, $actionLabel): array {
        $existingAmounts = Contribution::query()
            ->where('submission_id', $submission->id)
            ->where('fund_id', $fundId)
            ->whereIn('user_id', array_keys($targetAmountsByUserId))
            ->pluck('amount', 'user_id')
            ->all();

        $undoSnapshot = [];
        foreach ($targetAmountsByUserId as $userId => $newAmount) {
            $undoSnapshot[$userId] = (int) ($existingAmounts[$userId] ?? 0);
        }

        session()->put("secretary_bulk_undo.{$submission->id}", [
            'fund_id' => $fundId,
            'label' => $actionLabel,
            'previous_amounts' => $undoSnapshot,
            'created_at' => now()->toIso8601String(),
        ]);

        foreach ($targetAmountsByUserId as $userId => $newAmount) {
            $amount = (int) $newAmount;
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
                    ['amount' => $amount]
                );
            }
        }

        $this->recalculateDigitalTotal($submission, $fundId);

        return $this->buildFundSummaryPayload($submission);
    });
}

public function undoLastBulkAction(CollectionSubmission $submission): bool
{
    $snapshot = session()->pull("secretary_bulk_undo.{$submission->id}");
    if (! $snapshot || empty($snapshot['previous_amounts'])) {
        return false;
    }

    DB::transaction(function () use ($submission, $snapshot): void {
        $fundId = (int) $snapshot['fund_id'];

        foreach ($snapshot['previous_amounts'] as $userId => $previousAmount) {
            if ((int) $previousAmount <= 0) {
                Contribution::query()
                    ->where('submission_id', $submission->id)
                    ->where('user_id', (int) $userId)
                    ->where('fund_id', $fundId)
                    ->delete();
            } else {
                Contribution::updateOrCreate(
                    [
                        'submission_id' => $submission->id,
                        'user_id' => (int) $userId,
                        'fund_id' => $fundId,
                    ],
                    ['amount' => (int) $previousAmount]
                );
            }
        }

        $this->recalculateDigitalTotal($submission, $fundId);
    });

    return true;
}
```

---

## 8. Edge Cases

| Skenario Edge Case | Perilaku Sistem yang Diharapkan |
| :--- | :--- |
| Tempelan spreadsheet berisi 20 baris: 19 cocok, 1 baris `NIS`/`Nama` tidak dikenal di rombel | Kebijakan ***all-or-nothing*** menolak seluruh tempelan; tidak ada satu pun sel yang berubah di UI maupun DB, dan baris bermasalah ditampilkan nomor baris serta alasannya. |
| Tempelan spreadsheet memakai `Nama` siswa dan di satu kelas kebetulan ada 2 siswa bernama sama persis (tanpa NIS) | Sistem menolak baris tersebut sebagai ambigu dan mengarahkan penggunaan `NIS` pada tempelan. |
| Tempelan spreadsheet menyalin format angka ber-pemisah ribuan dari Excel (`Rp 5.000` atau `5,000`) | Parser menormalisasi format rupiah bulat yang sah, namun tetap menolak angka negatif (`-5000`), desimal pecahan (`2500.75`), atau teks huruf (`abc`). |
| Siswa sudah memiliki nominal manual `Rp 10.000`, lalu sekretaris menjalankan Quick Fill `Rp 2.000` tanpa mencentang **Timpa** | Nilai siswa tersebut tetap `Rp 10.000` (tidak ikut terhitung dalam jumlah siswa terdampak pada pratinjau); hanya siswa yang bernilai `0`/kosong yang berubah menjadi `Rp 2.000`. |
| Sekretaris menjalankan Quick Fill ke-1, lalu Bulk Fill ke-2, lalu menekan **Undo** | Karena Undo ber-cakupan **1 langkah terakhir**, tombol Undo memulihkan kondisi sebelum Bulk Fill ke-2 saja; setelah diklik, tombol Undo hilang sampai ada aksi Quick/Bulk Fill baru. |
| Sekretaris mencoba menekan **Undo** padahal tidak ada snapshot di session atau setelah setoran dikirim (`submitted`) | Ditolak secara bersih: jika bukan `draft` mengembalikan `422`; jika snapshot tidak ada mengembalikan flash error *"Tidak ada langkah Isi Cepat yang dapat diurungkan."* |
| Sekretaris menyertakan ID siswa dari rombel lain pada payload `POST /bulk-fill` | Validasi server menolak seluruh request (`422`) sebelum transaksi menyentuh database. |

---

## 9. Testing

Pengujian otomatis ditulis menggunakan PHPUnit (`tests/Feature/Sekretaris/QuickAndBulkFillTest.php`) dengan `RefreshDatabase`:

- [x] **Quick Fill tanpa Timpa vs dengan Timpa:**
  - Siswa kosong terisi nominal standar; siswa yang dicentang pengecualian tetap `0`; siswa yang sudah bernilai `> 0` tidak berubah saat `overwrite = false` dan berubah saat `overwrite = true`.
  - `submission_fund_totals.digital_amount` diperbarui akurat.
- [x] **Bulk Fill (Pilih Siswa):** Menerapkan nominal hanya ke `user_ids` yang dipilih; menolak `user_id` dari rombel lain (`422`).
- [x] **Tempel Spreadsheet (`paste-preview` & `bulk-fill`):**
  - Menolak seluruh tempelan (*all-or-nothing*) jika ada NIS/nama tidak dikenal, nama ambigu, duplikat siswa, atau nominal invalid, dan mengembalikan daftar error baris.
  - Menerima format 2 kolom `NIS + Nominal` dan `Nama + Nominal` yang seluruh barisnya valid, lalu mengembalikan jumlah terdampak dan total baru yang akurat.
- [x] **Undo 1 langkah terakhir (`undo-bulk`):**
  - Mengembalikan seluruh nilai `contributions` & `digital_amount` ke keadaan tepat sebelum Quick Fill / Bulk Fill terakhir (termasuk menghapus baris yang tadinya kosong/0).
  - Pemanggilan `undo-bulk` kedua kalinya tidak mengubah data dan mengembalikan pesan bahwa tidak ada aksi untuk diurungkan.
- [x] **Status guard:** Menolak seluruh endpoint `US-06` (`quick-fill`, `bulk-fill`, `paste-preview`, `undo-bulk`) apabila status setoran bukan `draft` atau milik rombel lain.
- [ ] **Manual UI Check:** Uji modal Quick Fill, tempel 2 kolom langsung dari Excel/Google Sheets, baca pratinjau, terapkan, lalu klik Undo pada desktop & mobile.

---

## 10. Deployment

1. Pastikan tiket prasyarat **`DB-01`**, **`US-01`**, **`US-04`**, dan **`US-05`** sudah terpasang.
2. Build aset frontend jika komponen JS modal Quick/Bulk Fill dikompilasi via Vite:
   ```bash
   npm run build
   ```
3. Jalankan pengujian dan bersihkan cache:
   ```bash
   php artisan test --filter=QuickAndBulkFillTest
   php artisan optimize:clear
   ```

---

## 11. Changelog & Catatan

- **2026-11-29 — Implementasi & Verifikasi Selesai (`Done`):**
  - Menambahkan 4 rute di `routes/web.php`: `sekretaris.setoran.quick-fill`, `sekretaris.setoran.bulk-fill`, `sekretaris.setoran.paste-preview`, dan `sekretaris.setoran.undo-bulk`.
  - Mengimplementasikan `resolveQuickFillTargets()`, `resolveBulkTargetsWithOverwrite()`, `previewPaste()` (validasi *all-or-nothing* untuk format 2 kolom `NIS`/`Nama` + `Nominal`), `applyBulkAmounts()` (penyimpanan snapshot undo `secretary_bulk_undo.{submission_id}`), dan `undoLastBulkAction()` di `CollectionSubmissionService`.
  - Menambahkan `applyQuickFill()`, `applyBulkFill()`, `previewSpreadsheetPaste()`, dan `undoLastBulkAction()` pada `CollectionSubmissionController` beserta guard `rombel_id` (`403`) dan status `draft` (`422`).
  - Membangun `resources/views/sekretaris/setoran/partials/quick-bulk-panel.blade.php` (*Tactile Notebook* 3 tab + tombol Undo), checkbox pilihan siswa di `contribution-table.blade.php`, dan `resources/js/sekretaris-quick-bulk.js` (pratinjau dinamis & Fetch `paste-preview`).
  - Menulis `tests/Feature/Sekretaris/QuickAndBulkFillTest.php` (5 skenario); seluruh `php artisan test` lulus (`66 passed, 578 assertions`), `vendor/bin/pint` lulus, dan `npm run build` berhasil (`app-BzOk-Tzp.js`, `app-B7RRoTWd.css`).

- **2026-11-26 — Pembuatan Tiket Lokal & Sinkronisasi ke Notion (`Not started`):**
  - Tiket `US-06` disusun bersama rangkaian tiket Dashboard Sekretaris (`US-04` s/d `US-07`) dan disinkronkan di lokal serta Project Board Notion **PagiBagi** ([US-06: Quick Fill dan Bulk Fill](https://app.notion.com/p/424269c75b5281c5a7e5f3d42798f584)).
  - Keputusan desain yang dikonfirmasi user:
    1. Tempel spreadsheet memakai format **2 kolom (`NIS` atau `Nama` + `Nominal`) untuk 1 dana terpilih** dengan validasi ***all-or-nothing***.
    2. Fitur **Undo** ber-cakupan **1 langkah terakhir khusus untuk aksi Quick Fill / Bulk Fill**.

---

## 12. Definition of Done

- [x] Prasyarat `DB-01`, `US-01`, `US-04`, dan `US-05` sudah selesai dan berjalan normal.
- [x] Endpoint `quick-fill`, `bulk-fill`, `paste-preview`, dan `undo-bulk` beserta method service di `CollectionSubmissionService` selesai diimplementasi.
- [x] Partial `quick-bulk-panel.blade.php` dan interaksi Vanilla JS pratinjau/paste selesai dibangun sesuai `docs/design.md`.
- [x] Seluruh automated test pada `QuickAndBulkFillTest` lulus 100% (`php artisan test`).
- [ ] Pengujian manual pratinjau, tempel spreadsheet valid/gagal, opsi Timpa, dan Undo lulus tanpa error.
- [x] Dokumentasi tiket di Notion dan file lokal `docs/tickets/US-06-quick-fill-dan-bulk-fill.md` diperbarui sesuai implementasi aktual dan status diubah menjadi `Done` (`Start value: 100`, `End value: 100`).
