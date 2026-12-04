# US-16: Membuat dan Mengelola Laporan Pengeluaran

- **Kode User Story:** `US-16` (PRD Bagian E — Stories 5.a, Prioritas PRD: **Must**)
- **Status:** `Done`
- **Priority:** `High`
- **Progress:** `Start value: 100` / `End value: 100`
- **Notion Ticket:** [US-16: Membuat dan Mengelola Laporan Pengeluaran](https://app.notion.com/p/424269c75b528123b098f82d7cd936d0)
- **Dependensi / Prasyarat:** [DB-01: Fondasi Database 11 Tabel ERD, Model Eloquent & Seeder Awal](DB-01-fondasi-database-erd-dan-seeder.md), [US-01: Masuk Sesuai Peran (Login, Logout & Proteksi Peran)](US-01-masuk-sesuai-peran.md), dan [US-11: Memverifikasi Setoran Kelas](US-11-memverifikasi-setoran.md) harus selesai terlebih dahulu (saldo dana bersumber dari setoran `verified`; terkait juga dengan `US-15` pengajuan bantuan disetujui, `US-17` persetujuan Kepala Sekolah, dan `US-18` Nota PDF).
- **Acuan Desain:** `docs/design.md` (*Warm Editorial & Pastoral School*)
- **Acuan Arsitektur:** `docs/arsitektur-dan-struktur-folder.md` & `docs/erd_PagiBagi.md`

---

## 1. Objective

Membangun modul pencatatan dan pengajuan **Laporan Pengeluaran Dana** pada dashboard **Guru PJ** (`/guru-pj/pengeluaran`) sehingga setiap penggunaan uang *Infak Masjid* maupun *Dana Pagi Berbagi* terdokumentasi lengkap dengan rincian barang (`expense_items`), foto bukti, penanda visibilitas transparansi (`is_public`), serta jalur persetujuan ke Kepala Sekolah.

**Cakupan Utama:**
- Daftar laporan pengeluaran Guru PJ dilengkapi filter (`fund_id`, `status`, rentang tanggal) dan ringkasan **saldo tersedia per dana** (`FundBalanceService`).
- Pembuatan dan penyuntingan laporan pengeluaran (`expenses` + `expense_items`) baik untuk kebutuhan umum/operasional/masjid maupun ditautkan ke **pengajuan bantuan berstatus `approved`** (`donation_request_id`).
- Tabel rincian barang dinamis (Vanilla JS): tambah/hapus baris (`name`, `quantity`, `unit_price`), hitung otomatis `subtotal` dan `total_amount` di UI, dan verifikasi ulang hitungan di server.
- Dukungan **Simpan sebagai Draft (`draft`)** vs **Ajukan Persetujuan (`pending_approval`)**:
  - Saat masih `draft`: foto bukti opsional, dan `total_amount > saldo dana` masih diperbolehkan agar Guru PJ dapat menyusun rancangan lebih dulu.
  - Saat **Ajukan Persetujuan (`pending_approval`)**: **wajib** minimal 1 item, **wajib** ada foto bukti (`proof_path`), dan **ditolak keras** apabila `total_amount > saldo dana sumber` (sekaligus mengirim notifikasi database ke seluruh akun `kepala_sekolah` aktif).
- Siklus status lanjutan di sisi Guru PJ: merevisi laporan berstatus `rejected` (menampilkan `rejection_note` Kepala Sekolah), membatalkan laporan `draft` / `rejected` (`cancelled`), dan melihat detail laporan `approved` beserta tautan unduh Nota PDF (`US-18`).

**Di Luar Cakupan US-16:**
- Persetujuan/penolakan laporan & penerbitan `receipt_number` oleh Kepala Sekolah (dicakup di `US-17`).
- Generasi file Nota PDF resmi (dicakup di `US-18`).

---

## 2. Acceptance Criteria

- [x] Hanya `guru_pj` yang dapat mengakses seluruh rute `/guru-pj/pengeluaran*` (`middleware(['isLoggedIn', 'role:guru_pj'])`); peran lain menerima **HTTP 403**.
- [x] Daftar pengeluaran menampilkan `title`, `fund.name`, `purpose_type`, `beneficiary_name`, `expense_date`, `total_amount` (`tabular-nums`), `status` (badge sesuai `docs/design.md`), `receipt_number` (jika `approved`), serta ringkasan saldo per dana dari `FundBalanceService`.
- [x] Form tambah/edit pengeluaran mendukung: `fund_id`, `donation_request_id` (opsional, hanya memuat `donation_requests` berstatus `approved` yang belum tertaut ke pengeluaran `pending_approval`/`approved`), `title`, `purpose_type` (6 nilai enum ERD), `expense_date`, `beneficiary_name`, `description`, `is_public`, unggah foto bukti (`jpg`, `jpeg`, `png`, `pdf` maks. 5 MB), dan daftar dinamis `items`.
- [x] Rincian barang (`items`) minimal 1 baris (`quantity >= 1`, `unit_price >= 1`); server menghitung `subtotal = quantity * unit_price` dan `total_amount = SUM(subtotal)` sehingga nilai tersimpan di DB selalu konsisten 100% (tidak mempercayai angka total dari klien).
- [x] **Aturan Draft vs Ajukan Persetujuan:**
  - **Simpan `draft`:** boleh tanpa foto bukti dan boleh walau `total_amount` melebihi saldo (ditampilkan info peringatan saldo di UI).
  - **Ajukan (`pending_approval`):** wajib sudah memiliki foto bukti (`proof_path`), wajib memiliki minimal 1 item, dan **ditolak keras (`422` / error validasi)** apabila `total_amount > saldo dana sumber`.
- [x] Saat pengajuan berhasil menjadi `pending_approval`, sistem mengirim notifikasi database ke seluruh akun `kepala_sekolah` aktif (`is_active = true`).
- [x] Apabila mengedit/mengajukan laporan dan mengunggah foto bukti baru, file bukti lama pada disk `public` (`expenses/proofs/...`) dihapus agar tidak menumpuk.
- [x] Laporan berstatus `rejected` menampilkan `rejection_note` dari Kepala Sekolah dengan jelas, dapat diedit (kembali ke `draft`), dan dapat diajukan ulang.
- [x] Laporan berstatus `draft` atau `rejected` dapat dibatalkan (`status = 'cancelled'`). Laporan berstatus `pending_approval`, `approved`, atau `cancelled` **tidak dapat diedit maupun dibatalkan**.
- [x] Seluruh tampilan mematuhi `docs/design.md` (latar `#FAF5EB`, kartu form `#FFFFFF` border `#2C343C`, tabel editorial Yajra DataTables `.pb-dt-wrapper` bergaris `#DDD5C7` pada daftar pengeluaran sejak `US-27`, badge status sesuai token enum PRD, angka rupiah `tabular-nums`).

---

## 3. Table

> **Catatan Dependensi:** Seluruh tabel berikut sudah tersedia dari tiket [DB-01](DB-01-fondasi-database-erd-dan-seeder.md). Tiket `US-16` **tidak memerlukan penambahan migrasi atau perubahan skema tabel** apa pun.

### 3.1. Tabel `expenses` (Baca & Tulis Utama)

| Kolom | Tipe Data | Constraint | Penggunaan di US-16 |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | `PK`, AI | Parameter route `{expense}` |
| `fund_id` | `bigint unsigned` | `FK -> funds.id` (`RESTRICT`) | Dana sumber yang dipakai (`masjid` atau `pagi_berbagi`) |
| `donation_request_id` | `bigint unsigned` | `NULLABLE`, `FK -> donation_requests.id` (`SET NULL`) | Opsional: menautkan ke pengajuan bantuan berstatus `approved` |
| `title` | `varchar(255)` | `NOT NULL` | Judul laporan pengeluaran |
| `purpose_type` | `enum` | `'bantuan_siswa'`, `'bantuan_warga'`, `'kegiatan'`, `'pembangunan_masjid'`, `'operasional'`, `'lainnya'` | Kategori tujuan pengeluaran sesuai ERD |
| `description` | `text` | `NULLABLE` | Penjelasan tambahan |
| `beneficiary_name` | `varchar(255)` | `NOT NULL` | Nama penerima manfaat |
| `expense_date` | `date` | `NOT NULL` | Tanggal transaksi pengeluaran |
| `total_amount` | `bigint` | `NOT NULL` | Dihitung server dari `SUM(expense_items.subtotal)` |
| `status` | `enum` | `'draft'`, `'pending_approval'`, `'approved'`, `'rejected'`, `'cancelled'` | Diubah Guru PJ: `'draft'` ↔ `'pending_approval'`, atau `'cancelled'` |
| `is_public` | `boolean` | `DEFAULT true` | Penanda tampil di halaman transparansi publik |
| `proof_path` | `varchar(255)` | `NULLABLE` | Path file bukti di disk `public` (`expenses/proofs/...`) |
| `created_by` | `bigint unsigned` | `FK -> users.id` (`RESTRICT`) | Diisi `auth()->id()` saat pembuatan laporan |
| `rejection_note` / `receipt_number` | `text` / `varchar` | `NULLABLE` | Dibaca dari keputusan Kepala Sekolah (`US-17`) |

### 3.2. Tabel `expense_items` (Baca & Tulis Utama)

| Kolom | Tipe Data | Constraint | Penggunaan di US-16 |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | `PK`, AI | Primary key |
| `expense_id` | `bigint unsigned` | `FK -> expenses.id` (`CASCADE`) | Relasi ke header pengeluaran |
| `name` | `varchar(255)` | `NOT NULL` | Nama barang / komponen biaya |
| `quantity` | `int` | `NOT NULL` | Jumlah unit (`>= 1`) |
| `unit_price` | `bigint` | `NOT NULL` | Harga satuan rupiah (`>= 1`) |
| `subtotal` | `bigint` | `NOT NULL` | Dihitung server `quantity * unit_price` |

### 3.3. Rumus Saldo Dana (`FundBalanceService`)

$$\text{Saldo Dana} = \sum (\text{submission\_fund\_totals.verified\_amount} \mid \text{status} = \text{'verified'}) - \sum (\text{expenses.total\_amount} \mid \text{status} = \text{'approved'})$$

---

## 4. Controller & Route

### 4.1. Pemisahan Lapisan Class (`app/`)

| Lapisan | Class | Tanggung Jawab |
| :--- | :--- | :--- |
| **Controller** | `App\Http\Controllers\ExpenseController` | Mengelola CRUD laporan pengeluaran Guru PJ (`index`, `create`, `store`, `show`, `edit`, `update`, `submit`, `cancel`). |
| **Service** | `App\Services\Expenses\ExpenseService` | Mengelola penyimpanan header + sync `expense_items`, upload/hapus file bukti di disk `public`, pengecekan saldo dana saat `pending_approval`, dan notifikasi ke Kepala Sekolah dalam `DB::transaction`. |
| **Service** | `App\Services\Funds\FundBalanceService` | Menghitung saldo resmi per dana dan total dana masuk/keluar sesuai aturan perhitungan ERD Bagian 6. |
| **Notification** | `App\Notifications\ExpenseSubmittedNotification` | Mengirim notifikasi database ke seluruh akun `kepala_sekolah` aktif saat laporan diajukan. |

### 4.2. Daftar Route (`routes/web.php`)

Di dalam grup `Route::prefix('guru-pj')->name('guru-pj.')->middleware(['isLoggedIn', 'role:guru_pj'])` *(rute `/tambah` wajib sebelum `{expense}`)*:

| HTTP | URL | Named Route | Controller@Method | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/guru-pj/pengeluaran` | `guru-pj.pengeluaran.index` | `ExpenseController@index` | Daftar laporan pengeluaran + saldo per dana |
| `GET` | `/guru-pj/pengeluaran/tambah` | `guru-pj.pengeluaran.create` | `ExpenseController@create` | Form buat pengeluaran (opsional `?donation_request_id=`) |
| `POST` | `/guru-pj/pengeluaran` | `guru-pj.pengeluaran.store` | `ExpenseController@store` | Simpan sebagai `draft` atau langsung ajukan (`pending_approval`) |
| `GET` | `/guru-pj/pengeluaran/{expense}` | `guru-pj.pengeluaran.show` | `ExpenseController@show` | Detail pengeluaran, bukti, alasan tolak, & tombol Nota PDF (`US-18`) |
| `GET` | `/guru-pj/pengeluaran/{expense}/edit` | `guru-pj.pengeluaran.edit` | `ExpenseController@edit` | Form edit pengeluaran (`draft` atau `rejected`) |
| `PUT` | `/guru-pj/pengeluaran/{expense}` | `guru-pj.pengeluaran.update` | `ExpenseController@update` | Perbarui pengeluaran (`draft`/`rejected`) atau langsung ajukan ulang |
| `POST` | `/guru-pj/pengeluaran/{expense}/ajukan` | `guru-pj.pengeluaran.submit` | `ExpenseController@submit` | Ajukan laporan `draft`/`rejected` ke Kepala Sekolah (`pending_approval`) |
| `PATCH` | `/guru-pj/pengeluaran/{expense}/batalkan` | `guru-pj.pengeluaran.cancel` | `ExpenseController@cancel` | Batalkan laporan berstatus `draft`/`rejected` (`cancelled`) |

### 4.3. Aturan Validasi Input

- `fund_id`: `required|integer|exists:funds,id` (hanya dana bertipe `masjid` atau `pagi_berbagi` berstatus `active`/`completed`).
- `donation_request_id`: `nullable|integer|exists:donation_requests,id` (wajib berstatus `approved` dan belum tertaut ke `expenses` lain berstatus `pending_approval`/`approved`/`draft`).
- `title`: `required|string|max:255`
- `purpose_type`: `required|in:bantuan_siswa,bantuan_warga,kegiatan,pembangunan_masjid,operasional,lainnya`
- `expense_date`: `required|date`
- `beneficiary_name`: `required|string|max:255`
- `description`: `nullable|string|max:2000`
- `is_public`: `boolean`
- `proof`: `nullable|file|mimes:jpg,jpeg,png,pdf|max:5120` (**wajib** apabila `action === 'submit'` dan `$expense->proof_path` belum ada).
- `items`: `required|array|min:1|max:100`
  - `items.*.name`: `required|string|max:255`
  - `items.*.quantity`: `required|integer|min:1|max:100000`
  - `items.*.unit_price`: `required|integer|min:1|max:1000000000`
- `action`: `required|in:draft,submit`

---

## 5. View (Blade)

| File Blade | Elemen & Panduan Visual (`docs/design.md`) |
| :--- | :--- |
| `resources/views/guru-pj/pengeluaran/index.blade.php` | Header eyebrow Terracotta `PENGELOLAAN DANA`, judul H2 *"Laporan Pengeluaran Dana"*, tombol pill Terracotta *"Buat Laporan Pengeluaran"*.<br/>Kartu ringkasan saldo tersedia per dana (`tabular-nums`), filter `Dana`, `Status`, rentang tanggal, dan tabel editorial **Yajra DataTables (`#guru-pengeluaran-table`, `US-27`)** daftar laporan pengeluaran dengan badge status. |
| `resources/views/guru-pj/pengeluaran/create.blade.php` & `edit.blade.php` | Menggunakan partial `partials/form-fields.blade.php` di dalam kartu *Tactile Notebook* (`#FFFFFF`, border `#2C343C`, `rounded-xl`).<br/>Jika status `rejected`, tampilkan banner alasan penolakan Kepala Sekolah (`Soft Coral`) di bagian atas form. |
| `resources/views/guru-pj/pengeluaran/partials/form-fields.blade.php` | Field metadata pengeluaran + **Panel Saldo Dana Sumber Real-time** (berubah warna menjadi peringatan Soft Coral bila total sementara > saldo dana).<br/>Jika memilih `donation_request_id` (atau datang dari tautan pengajuan disetujui), otomatis menyarankan `title`, `beneficiary_name`, dan `fund_id`.<br/>**Tabel Rincian Barang Dinamis (Vanilla JS):** tambah/hapus baris item, kalkulasi otomatis `subtotal` dan `Total Pengeluaran` (`tabular-nums`), unggah file bukti (`JPG/PNG/PDF` maks. 5 MB), checkbox `is_public`, dan 2 tombol aksi: **"Simpan sebagai Draft"** (Charcoal/Outline) & **"Ajukan Persetujuan Kepala Sekolah"** (Terracotta `#E87B5A`). |
| `resources/views/guru-pj/pengeluaran/show.blade.php` | Tampilan detail lengkap laporan: metadata, sumber dana, tautan kode tiket bantuan (bila ada), tabel rincian barang (`tabular-nums`), pratinjau/tautan unduh foto bukti, status persetujuan/penolakan, serta tombol **"Ajukan Persetujuan"** / **"Edit"** / **"Batalkan"** (sesuai status) atau **"Unduh Nota PDF"** bila `approved` (`US-18`). |

---

## 6. Flow

```mermaid
flowchart TD
    A["Guru PJ buka /guru-pj/pengeluaran"] --> B["Klik Buat Laporan (opsional dari pengajuan disetujui)"]
    B --> C["Isi tujuan, dana sumber, penerima, rincian barang, foto bukti, & is_public"]
    C --> D{"Pilih aksi?"}

    D -- "Simpan Draft" --> E["Hitung total_amount di server; simpan expenses (draft) & expense_items (bukti opsional)"]
    E --> F["Guru PJ dapat edit, ajukan, atau batalkan nanti"]

    D -- "Ajukan Persetujuan" --> G{"Bukti tersedia & total <= saldo dana?"}
    G -- "Bukti kosong" --> ERR1["Validasi tolak: wajib unggah bukti sebelum diajukan"]
    G -- "Melebihi saldo dana" --> ERR2["Validasi tolak keras: saldo dana tidak mencukupi"]
    G -- "Lolos" --> H["DB::transaction: status = pending_approval & kirim notifikasi ke Kepala Sekolah"]
    H --> I{"Keputusan Kepala Sekolah (US-17)?"}
    I -- "Ditolak" --> J["Status rejected + rejection_note -> Guru PJ revisi & ajukan ulang"]
    I -- "Disetujui" --> K["Status approved + receipt_number -> Guru PJ unduh Nota PDF (US-18)"]
```

---

## 7. Code / Example

### 7.1. Kalkulasi Saldo Dana (`app/Services/Funds/FundBalanceService.php`)

```php
public function getAvailableBalance(int $fundId): int
{
    $verifiedIn = (int) SubmissionFundTotal::query()
        ->where('fund_id', $fundId)
        ->whereHas('submission', fn ($q) => $q->where('status', 'verified'))
        ->sum('verified_amount');

    $approvedOut = (int) Expense::query()
        ->where('fund_id', $fundId)
        ->where('status', 'approved')
        ->sum('total_amount');

    return $verifiedIn - $approvedOut;
}
```

### 7.2. Penyimpanan & Validasi Pengajuan Pengeluaran (`app/Services/Expenses/ExpenseService.php`)

```php
public function saveExpense(?Expense $expense, User $guruPj, array $data, ?UploadedFile $proofFile, string $action): Expense
{
    return DB::transaction(function () use ($expense, $guruPj, $data, $proofFile, $action): Expense {
        $itemsPayload = [];
        $totalAmount = 0;

        foreach ($data['items'] as $item) {
            $qty = (int) $item['quantity'];
            $price = (int) $item['unit_price'];
            $subtotal = $qty * $price;
            $totalAmount += $subtotal;
            $itemsPayload[] = [
                'name' => trim($item['name']),
                'quantity' => $qty,
                'unit_price' => $price,
                'subtotal' => $subtotal,
            ];
        }

        $existingProofPath = $expense?->proof_path;

        if ($action === 'submit') {
            if (! $proofFile && ! $existingProofPath) {
                throw ValidationException::withMessages([
                    'proof' => 'Foto atau dokumen bukti pengeluaran wajib diunggah sebelum diajukan.',
                ]);
            }

            // Kunci baris dana terkait untuk menjaga konsistensi cek saldo
            Fund::query()->whereKey($data['fund_id'])->lockForUpdate()->firstOrFail();
            $balance = $this->fundBalanceService->getAvailableBalance((int) $data['fund_id']);

            if ($totalAmount > $balance) {
                throw ValidationException::withMessages([
                    'total_amount' => 'Total pengeluaran (Rp ' . number_format($totalAmount, 0, ',', '.') . ') melebihi saldo dana tersedia (Rp ' . number_format($balance, 0, ',', '.') . ').',
                ]);
            }
        }

        $proofPath = $existingProofPath;
        if ($proofFile) {
            if ($existingProofPath && Storage::disk('public')->exists($existingProofPath)) {
                Storage::disk('public')->delete($existingProofPath);
            }
            $proofPath = $proofFile->store('expenses/proofs', 'public');
        }

        $targetStatus = $action === 'submit' ? 'pending_approval' : 'draft';

        $record = $expense ?? new Expense(['created_by' => $guruPj->id]);
        $record->fill([
            'fund_id' => $data['fund_id'],
            'donation_request_id' => $data['donation_request_id'] ?? null,
            'title' => trim($data['title']),
            'purpose_type' => $data['purpose_type'],
            'description' => $data['description'] ?? null,
            'beneficiary_name' => trim($data['beneficiary_name']),
            'expense_date' => $data['expense_date'],
            'total_amount' => $totalAmount,
            'status' => $targetStatus,
            'is_public' => (bool) ($data['is_public'] ?? true),
            'proof_path' => $proofPath,
            'rejection_note' => $targetStatus === 'pending_approval' ? null : $record->rejection_note,
        ])->save();

        $record->items()->delete();
        $record->items()->createMany($itemsPayload);

        if ($targetStatus === 'pending_approval') {
            $kepseks = User::query()->where('role', 'kepala_sekolah')->where('is_active', true)->get();
            Notification::send($kepseks, new ExpenseSubmittedNotification($record));
        }

        return $record->fresh(['items', 'fund']);
    });
}
```

---

## 8. Edge Cases

| Skenario Edge Case | Perilaku Sistem yang Diharapkan |
| :--- | :--- |
| Guru PJ mengirim `total_amount` palsu atau `subtotal` tidak cocok dengan `quantity * unit_price` | Server mengabaikan total dari form dan menghitung ulang `subtotal` serta `total_amount` langsung dari array `items`. |
| Guru PJ menyimpan laporan sebagai `draft` dengan `total_amount > saldo` dan tanpa foto bukti | Diizinkan tersimpan sebagai `draft` agar pekerjaan sementara tidak hilang; namun saat tombol **Ajukan Persetujuan** ditekan, server menolak keras jika bukti belum ada atau saldo masih kurang. |
| Dua laporan diajukan berurutan saat saldo tinggal Rp 1.000.000 (masing-masing Rp 800.000) | `lockForUpdate()` pada baris `funds` saat pengajuan (dan cek ulang saldo saat persetujuan Kepala Sekolah di `US-17`) menjaga tidak terjadi pengeluaran melebihi saldo sah. |
| Guru PJ mencoba mengedit/mengajukan/membatalkan laporan berstatus `pending_approval`, `approved`, atau `cancelled` | Ditolak secara server-side (`422` / `403`). |
| Guru PJ mencoba menautkan `donation_request` yang masih `pending_guru`, `rejected`, atau sudah dipakai pengeluaran lain | Validasi menolak pengaitan karena hanya pengajuan `approved` yang belum dicairkan yang dapat dipilih. |
| Guru PJ mengunggah file bukti baru saat edit laporan | File bukti lama di `storage/app/public/expenses/proofs/` otomatis dihapus setelah file baru tersimpan. |

---

## 9. Testing

Pengujian otomatis ditulis menggunakan PHPUnit (`tests/Feature/GuruPj/ExpenseManagementTest.php`) dengan `RefreshDatabase` dan `Storage::fake('public')`:

- [x] **Otorisasi peran:** Hanya `guru_pj` yang bisa mengakses `/guru-pj/pengeluaran*`; peran lain menerima `403`.
- [x] **Simpan draft:** Berhasil menyimpan `expenses` (`draft`) + `expense_items` tanpa foto bukti dan menghitung `total_amount` tepat dari item; `total_amount > saldo` diperbolehkan saat `draft`.
- [x] **Ajukan persetujuan — validasi wajib bukti & batas saldo:**
  - Ditolak jika belum ada foto bukti (`proof_path` null dan tidak unggah file).
  - Ditolak keras jika `total_amount > saldo dana tersedia`.
  - Berhasil jika bukti terunggah & `total_amount <= saldo`: status menjadi `pending_approval`, file tersimpan di `public`, dan notifikasi masuk ke seluruh `kepala_sekolah` aktif.
- [x] **Edit, revisi dari `rejected`, & hapus bukti lama:** Laporan `draft`/`rejected` dapat diedit; mengunggah bukti baru menghapus file bukti lama di disk `public`.
- [x] **Batalkan (`cancelled`) & status lock:** Laporan `draft`/`rejected` dapat dibatalkan; laporan `pending_approval`/`approved`/`cancelled` menolak edit, submit, dan cancel.
- [x] **Tautan `donation_request`:** Bisa menautkan `donation_request` berstatus `approved`; menolak yang belum disetujui.
- [ ] **Manual UI Check:** Uji tambah/hapus baris rincian barang dinamis, tampilan kalkulasi subtotal & total, peringatan saldo, dan unggah bukti pada desktop & mobile.

---

## 10. Deployment

1. Pastikan tiket prasyarat **`DB-01`**, **`US-01`**, dan **`US-11`** telah terpasang.
2. Pastikan symbolic link storage publik aktif agar foto bukti pengeluaran dapat diakses secara aman:
   ```bash
   php artisan storage:link
   ```
3. Build aset frontend dan jalankan pengujian:
   ```bash
   npm run build
   php artisan test --filter=ExpenseManagementTest
   php artisan optimize:clear
   ```

---

## 11. Changelog & Catatan

- **2026-11-26 — Pembuatan Tiket Lokal & Sinkronisasi ke Notion (`Not started`):**
  - Tiket `US-16` disusun bersama rangkaian tiket Dashboard Guru PJ (`US-10`, `US-11`, `US-16`, `US-18`) dan disinkronkan di lokal serta Project Board Notion **PagiBagi** ([US-16: Membuat dan Mengelola Laporan Pengeluaran](https://app.notion.com/p/424269c75b528123b098f82d7cd936d0)).
  - Keputusan desain yang dikonfirmasi user:
    1. Pengeluaran melebihi saldo dana **ditolak keras saat Ajukan Persetujuan** (tetap boleh disimpan sebagai `draft` sementara).
    2. Foto bukti **wajib saat Ajukan Persetujuan** (opsional saat `draft`).
    3. Mendukung penautan opsional ke `donation_requests` berstatus `approved` dan aksi batalkan (`cancelled`).

---

- **2026-12-04 — Migrasi Tabel Daftar Pengeluaran ke Yajra DataTables (`US-27`):**
  - `ExpenseController@index` melayani respons JSON Yajra DataTables (`#guru-pengeluaran-table`) dengan parameter pencarian custom `q` dan pengiriman variabel view via `compact(...)`.
- **2026-11-29 — Implementasi & Verifikasi (`Done`):**
  - Mengimplementasikan `ExpenseSubmittedNotification`, `ExpenseService` (simpan draft/submit, perhitungan ulang item & total di server, unggah & hapus bukti lama di disk `public`, guard status & tautan `donation_request`, serta `cancelExpense`), `ExpenseController`, dan 8 route `guru-pj.pengeluaran.*`.
  - Membangun view `resources/views/guru-pj/pengeluaran/{index,create,edit,show}.blade.php` serta `partials/form-fields.blade.php` dengan tabel rincian barang dinamis Vanilla JS dan panel saldo real-time, serta menautkan menu `Pengeluaran` di `components/navbar.blade.php`.
  - Menambahkan 6 feature test pada `tests/Feature/GuruPj/ExpenseManagementTest.php`; hasil `php artisan test`: `116 passed (1050 assertions)`, `vendor/bin/pint` passed, dan `npm run build` berhasil.

## 12. Definition of Done

- [x] Prasyarat `DB-01`, `US-01`, dan `US-11` sudah selesai dan berjalan normal.
- [x] `ExpenseController`, `ExpenseService`, `FundBalanceService`, dan `ExpenseSubmittedNotification` selesai diimplementasi.
- [x] Seluruh route `/guru-pj/pengeluaran*` terdaftar di `routes/web.php` (rute statis `/tambah` sebelum `{expense}`).
- [x] Seluruh view di `resources/views/guru-pj/pengeluaran/` selesai dibangun sesuai `docs/design.md` (termasuk tabel item dinamis Vanilla JS).
- [x] Seluruh automated test pada `ExpenseManagementTest` lulus 100% (`php artisan test`).
- [ ] Pengujian manual draft, validasi saldo & bukti saat ajukan, revisi rejected, dan pembatalan lulus tanpa error.
- [x] Dokumentasi tiket di Notion dan file lokal `docs/tickets/US-16-membuat-laporan-pengeluaran.md` diperbarui sesuai implementasi aktual dan status diubah menjadi `Done` (`Start value: 100`, `End value: 100`).
