# DB-01: Fondasi Database 11 Tabel ERD, Model Eloquent & Seeder Awal

- **Kode Tiket:** `DB-01` (Tiket Fondasi Teknis / Prasyarat `US-01` s/d `US-25`)
- **Status:** `Done`
- **Priority:** `High`
- **Progress:** `Start value: 100` / `End value: 100`
- **Notion Ticket:** [DB-01: Fondasi Database 11 Tabel ERD, Model Eloquent & Seeder Awal](https://app.notion.com/p/427269c75b5281b692c5e7ca0a7d3be6?pvs=204)
- **Menjadi Prasyarat Untuk:** [US-01: Masuk Sesuai Peran](US-01-masuk-sesuai-peran.md) dan seluruh fitur PRD PagiBagi (`US-02` s/d `US-25`)
- **Acuan Dokumentasi:** `docs/erd_PagiBagi.md`, `docs/prd_PagiBagi.md`, & `docs/arsitektur-dan-struktur-folder.md`

---

## 1. Objective

Membangun fondasi skema database **MySQL** untuk aplikasi **PagiBagi (Pagi Berbagi)** yang mencakup **11 tabel utama** beserta **20 relasi foreign key** *(setelah pembersihan kolom campaign pada `funds`)*, constraint keunikan (*unique key*), aturan *nullability*, aturan penghapusan (`ON DELETE`: `CASCADE`, `RESTRICT`, `SET NULL`), **10 Eloquent Model** (ditambah `Notification` polimorfik), serta **Seeder data awal** (akun 4 peran, data contoh rayon/rombel, dan 2 dana tetap `masjid` & `pagi_berbagi`).

**Cakupan Utama:**
- Menyusun migrasi berurutan sesuai hierarki dependensi Foreign Key agar `php artisan migrate:fresh --seed` berjalan mulus di MySQL tanpa error urutan tabel.
- Menetapkan aturan nullability pada kolom-kolom opsional sesuai analisis bagian 2 & bagian 7 `docs/erd_PagiBagi.md` (termasuk `users.email`, `users.nis`, `users.nip` yang ketiganya `nullable()->unique()`).
- Mengimplementasikan seluruh Eloquent Model di `app/Models/` menggunakan PHP 8 Attributes (`#[Fillable]`, `#[Hidden]`), type-hinted relationship methods (`BelongsTo`, `HasMany`, `MorphMany`), dan attribute casting.
- Menyediakan `DatabaseSeeder` (memanggil `MasterDataSeeder`, `FundSeeder`, dan `UserSeeder`) untuk kebutuhan development dan testing seluruh peran.

---

## 2. Acceptance Criteria

- [x] Seluruh 11 tabel ERD (`rayons`, `rombels`, `users`, `funds`, `collection_submissions`, `contributions`, `submission_fund_totals`, `donation_requests`, `expenses`, `expense_items`, `notifications`) terbuat di skema migrasi Laravel sesuai urutan dependensi Foreign Key.
- [x] Seluruh nilai `enum` pada 7 kolom berstatus/bertipe sama persis dengan spesifikasi `docs/erd_PagiBagi.md` tanpa penambahan atau pengurangan nilai:
  - `users.role`: `'siswa'`, `'sekretaris'`, `'guru_pj'`, `'kepala_sekolah'`
  - `collection_submissions.status`: `'draft'`, `'submitted'`, `'revision_requested'`, `'verified'`
  - `funds.type`: `'masjid'`, `'pagi_berbagi'` *(nilai `'campaign'` dihapus via migrasi `2026_12_01_000001`)*
  - `funds.status`: `'active'`, `'inactive'` *(nilai status campaign dihapus via migrasi `2026_12_01_000001`)*
  - `donation_requests.requester_type`: `'siswa'`, `'warga_sekolah'`, `'warga_sekitar'`
  - `donation_requests.status`: `'pending_guru'`, `'pending_kepsek'`, `'approved'`, `'rejected'`, `'disbursed'`, `'cancelled'`
  - `expenses.purpose_type`: `'bantuan_siswa'`, `'bantuan_warga'`, `'kegiatan'`, `'pembangunan_masjid'`, `'operasional'`, `'lainnya'`
  - `expenses.status`: `'draft'`, `'pending_approval'`, `'approved'`, `'rejected'`, `'cancelled'`
- [x] Seluruh 20 relasi Foreign Key menerapkan aturan `ON DELETE` (`CASCADE`, `RESTRICT`, `SET NULL`) sesuai Bagian 3 `docs/erd_PagiBagi.md`.
- [x] Seluruh nominal uang menggunakan tipe bilangan bulat `bigint` (`bigInteger` / `unsignedBigInteger`), bukan `decimal` atau `float`.
- [x] Constraint keunikan komposit (*composite unique index*) diterapkan sesuai Bagian 6 `docs/erd_PagiBagi.md`:
  - `rombels`: `UNIQUE(name, academic_year)`
  - `collection_submissions`: `UNIQUE(rombel_id, collection_date)`
  - `contributions`: `UNIQUE(submission_id, user_id, fund_id)`
  - `submission_fund_totals`: `UNIQUE(submission_id, fund_id)`
- [x] Constraint keunikan tunggal (*single unique key*) diterapkan pada: `rayons.code`, `users.email`, `users.nis`, `users.nip`, `funds.code`, `donation_requests.ticket_code`, dan `expenses.receipt_number`.
- [x] Tabel `users` mendukung *soft delete* (`deleted_at`) dan tabel `notifications` menggunakan `uuid` sebagai Primary Key dengan relasi polimorfik (`notifiable_type`, `notifiable_id`) tanpa Foreign Key fisik ke `users.id`.
- [x] Setiap tabel memiliki Eloquent Model di `app/Models/` dengan `#[Fillable([...])]`, casting tipe data, dan method relasi lengkap.
- [x] `php artisan migrate:fresh --seed` di MySQL (`127.0.0.1:3308`, database `pagibagi`) berhasil mengisi data awal dan lolos uji ulang idempotensi (`php artisan db:seed`):
  - 2 dana tetap berstatus `active`: **Infak Masjid** (`code: 'MASJID'`, `type: 'masjid'`) dan **Dana Pagi Berbagi** (`code: 'PAGI-BERBAGI'`, `type: 'pagi_berbagi'`).
  - Data contoh rayon (`3` baris) & rombel aktif (`3` baris) via `MasterDataSeeder`.
  - Akun awal untuk ke-4 peran (`guru_pj`, `kepala_sekolah`, `sekretaris`, `siswa` — `4` baris) untuk pengujian via `UserSeeder`.

---

## 3. Table

### 3.1. Urutan File Migrasi (`database/migrations/`)

Agar Foreign Key selalu merujuk ke tabel induk yang sudah ada, urutan pembuatan/modifikasi migrasi adalah sebagai berikut:

| Urutan | Nama File Migrasi | Tabel yang Dibuat / Diubah | Dependensi FK Induk |
| :---: | :--- | :--- | :--- |
| 1 | `0001_01_01_000000_create_users_table.php` *(diperbarui)* atau migrasi terstruktur | `rayons`, `rombels`, `users`, `password_reset_tokens`, `sessions` | `users` merujuk ke `rayons` & `rombels` |
| 2 | `0001_01_01_000001_create_cache_table.php` | `cache`, `cache_locks` | *(Bawaan Laravel)* |
| 3 | `0001_01_01_000002_create_jobs_table.php` | `jobs`, `job_batches`, `failed_jobs` | *(Bawaan Laravel)* |
| 4 | `2026_11_26_000001_create_funds_table.php` | `funds` | `users` (`created_by`, `approved_by`) |
| 5 | `2026_11_26_000002_create_collection_submissions_table.php` | `collection_submissions` | `rombels` (`rombel_id`), `users` (`submitted_by`, `verified_by`) |
| 6 | `2026_11_26_000003_create_contributions_table.php` | `contributions` | `collection_submissions`, `users`, `funds` |
| 7 | `2026_11_26_000004_create_submission_fund_totals_table.php` | `submission_fund_totals` | `collection_submissions`, `funds` |
| 8 | `2026_11_26_000005_create_donation_requests_table.php` | `donation_requests` | `users` (`requester_user_id`, `reviewed_by`, `approved_by`), `funds` (`fund_id`) |
| 9 | `2026_11_26_000006_create_expenses_table.php` | `expenses` | `funds`, `donation_requests`, `users` (`created_by`, `approved_by`) |
| 10 | `2026_11_26_000007_create_expense_items_table.php` | `expense_items` | `expenses` |
| 11 | `2026_11_26_000008_create_notifications_table.php` | `notifications` | Polimorfik (`notifiable_type`, `notifiable_id`) |
| 12 | `2026_12_01_000001_remove_campaign_columns_from_funds_table.php` | `funds` *(alter)* | Hapus 9 kolom & 2 FK campaign, persempit enum `type` & `status` |
| 13 | `2026_12_01_000002_move_cash_counter_to_collection_submissions_table.php` | `collection_submissions` & `submission_fund_totals` *(alter)* | Pindahkan `physical_amount` & `cash_breakdown` ke `collection_submissions` (gabungan per rombel) |

---

### 3.2. Spesifikasi Detail 11 Tabel & Nullability

#### 1) Tabel `rayons`
| Kolom | Tipe Laravel Migration | Nullable | Constraint / Default |
| :--- | :--- | :---: | :--- |
| `id` | `$table->id()` (`bigint unsigned`) | Tidak | `PK`, Auto Increment |
| `name` | `$table->string('name')` | Tidak | Nama rayon (mis. `Ciawi 1`) |
| `code` | `$table->string('code', 50)->unique()` | Tidak | `UK` (mis. `CIA-1`) |
| `mentor_name` | `$table->string('mentor_name')` | Tidak | Nama pembina rayon |
| `created_at` / `updated_at` | `$table->timestamps()` | Ya | — |

#### 2) Tabel `rombels`
| Kolom | Tipe Laravel Migration | Nullable | Constraint / Default |
| :--- | :--- | :---: | :--- |
| `id` | `$table->id()` (`bigint unsigned`) | Tidak | `PK`, Auto Increment |
| `name` | `$table->string('name')` | Tidak | Nama rombel (mis. `PPLG XI-1`) |
| `academic_year` | `$table->string('academic_year', 20)` | Tidak | Tahun ajaran (mis. `2026/2027`) |
| `grade_level` | `$table->integer('grade_level')` | Tidak | Tingkat kelas (`10`, `11`, `12`) |
| `is_active` | `$table->boolean('is_active')->default(true)` | Tidak | Status aktif rombel tahun ajaran berjalan (`US-03`) |
| `created_at` / `updated_at` | `$table->timestamps()` | Ya | `UNIQUE(name, academic_year)` |

#### 3) Tabel `users`
| Kolom | Tipe Laravel Migration | Nullable | Constraint / Default |
| :--- | :--- | :---: | :--- |
| `id` | `$table->id()` (`bigint unsigned`) | Tidak | `PK`, Auto Increment |
| `name` | `$table->string('name')` | Tidak | Nama lengkap pengguna |
| `email` | `$table->string('email')->nullable()->unique()` | **Ya** | `UK` (diisi untuk guru PJ / kepsek, opsional siswa) |
| `nis` | `$table->string('nis', 50)->nullable()->unique()` | **Ya** | `UK` (wajib untuk `siswa` & `sekretaris`, kosong guru/kepsek) |
| `nip` | `$table->string('nip', 50)->nullable()->unique()` | **Ya** | `UK` (untuk `guru_pj` & `kepala_sekolah`) |
| `password` | `$table->string('password')` | Tidak | Hash `bcrypt` |
| `role` | `$table->enum('role', ['siswa', 'sekretaris', 'guru_pj', 'kepala_sekolah'])` | Tidak | Default `'siswa'` |
| `phone` | `$table->string('phone', 30)->nullable()` | **Ya** | Nomor telepon/kontak |
| `avatar_path` | `$table->string('avatar_path')->nullable()` | **Ya** | Path foto profil di disk `public` |
| `rayon_id` | `$table->foreignId('rayon_id')->nullable()->constrained('rayons')->nullOnDelete()` | **Ya** | `FK -> rayons.id` (`ON DELETE SET NULL`) |
| `rombel_id` | `$table->foreignId('rombel_id')->nullable()->constrained('rombels')->nullOnDelete()` | **Ya** | `FK -> rombels.id` (`ON DELETE SET NULL`) |
| `is_active` | `$table->boolean('is_active')->default(true)` | Tidak | Default `true` |
| `must_change_password` | `$table->boolean('must_change_password')->default(true)` | Tidak | Default `true` |
| `show_on_leaderboard` | `$table->boolean('show_on_leaderboard')->default(true)` | Tidak | Preferensi tampil di papan peringkat siswa (`US-24`) |
| `remember_token` | `$table->rememberToken()` | Ya | Standar Authenticatable Laravel |
| `created_at` / `updated_at` | `$table->timestamps()` | Ya | — |
| `deleted_at` | `$table->softDeletes()` | **Ya** | Soft delete (`timestamp`) |

#### 4) Tabel `funds` *(setelah migrasi `2026_12_01_000001`)*
| Kolom | Tipe Laravel Migration | Nullable | Constraint / Default |
| :--- | :--- | :---: | :--- |
| `id` | `$table->id()` | Tidak | `PK` |
| `code` | `$table->string('code', 50)->unique()` | Tidak | `UK` (mis. `MASJID`, `PAGI-BERBAGI`) |
| `name` | `$table->string('name')` | Tidak | Nama dana |
| `type` | `$table->enum('type', ['masjid', 'pagi_berbagi'])` | Tidak | Jenis kantong dana tetap |
| `description` | `$table->text('description')->nullable()` | **Ya** | Deskripsi dana |
| `status` | `$table->enum('status', ['active', 'inactive'])` | Tidak | Default `'active'` |
| `created_at` / `updated_at` | `$table->timestamps()` | Ya | — |

#### 5) Tabel `collection_submissions`
| Kolom | Tipe Laravel Migration | Nullable | Constraint / Default |
| :--- | :--- | :---: | :--- |
| `id` | `$table->id()` | Tidak | `PK` |
| `rombel_id` | `$table->foreignId('rombel_id')->constrained('rombels')->restrictOnDelete()` | Tidak | `FK -> rombels.id` (`ON DELETE RESTRICT`) |
| `collection_date` | `$table->date('collection_date')` | Tidak | Tanggal Jumat setoran |
| `submitted_by` | `$table->foreignId('submitted_by')->constrained('users')->restrictOnDelete()` | Tidak | `FK -> users.id` (`ON DELETE RESTRICT`) |
| `status` | `$table->enum('status', ['draft', 'submitted', 'revision_requested', 'verified'])->default('draft')` | Tidak | Default `'draft'` |
| `physical_form_handed_over` | `$table->boolean('physical_form_handed_over')->default(false)` | Tidak | Penanda map fisik diserahkan |
| `physical_amount` | `$table->bigInteger('physical_amount')->default(0)` | Tidak | Total uang fisik gabungan rombel dari Smart Cash Counter (`2026_12_01_000002`) |
| `cash_breakdown` | `$table->json('cash_breakdown')->nullable()` | **Ya** | JSON rincian 8 pecahan uang fisik gabungan rombel (`2026_12_01_000002`) |
| `submitted_at` | `$table->timestamp('submitted_at')->nullable()` | **Ya** | Terisi saat status berubah ke `submitted` |
| `verified_by` | `$table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete()` | **Ya** | `FK -> users.id` (`ON DELETE SET NULL`) |
| `verified_at` | `$table->timestamp('verified_at')->nullable()` | **Ya** | Terisi saat diverifikasi Guru PJ |
| `verification_note` | `$table->text('verification_note')->nullable()` | **Ya** | Catatan verifikasi / alasan revisi |
| `status_history` | `$table->json('status_history')->nullable()` | **Ya** | Riwayat kronologis perpindahan status setoran (`US-08`/`US-09`/`US-11`) |
| `created_at` / `updated_at` | `$table->timestamps()` | Ya | `UNIQUE(rombel_id, collection_date)` |

#### 6) Tabel `contributions`
| Kolom | Tipe Laravel Migration | Nullable | Constraint / Default |
| :--- | :--- | :---: | :--- |
| `id` | `$table->id()` | Tidak | `PK` |
| `submission_id` | `$table->foreignId('submission_id')->constrained('collection_submissions')->cascadeOnDelete()` | Tidak | `FK -> collection_submissions.id` (`ON DELETE CASCADE`) |
| `user_id` | `$table->foreignId('user_id')->constrained('users')->restrictOnDelete()` | Tidak | `FK -> users.id` (`ON DELETE RESTRICT`) |
| `fund_id` | `$table->foreignId('fund_id')->constrained('funds')->restrictOnDelete()` | Tidak | `FK -> funds.id` (`ON DELETE RESTRICT`) |
| `amount` | `$table->bigInteger('amount')` | Tidak | Nominal infak siswa (`bigint` rupiah) |
| `created_at` / `updated_at` | `$table->timestamps()` | Ya | `UNIQUE(submission_id, user_id, fund_id)` |

#### 7) Tabel `submission_fund_totals` *(setelah migrasi `2026_12_01_000002`)*
| Kolom | Tipe Laravel Migration | Nullable | Constraint / Default |
| :--- | :--- | :---: | :--- |
| `id` | `$table->id()` | Tidak | `PK` |
| `submission_id` | `$table->foreignId('submission_id')->constrained('collection_submissions')->cascadeOnDelete()` | Tidak | `FK -> collection_submissions.id` (`ON DELETE CASCADE`) |
| `fund_id` | `$table->foreignId('fund_id')->constrained('funds')->restrictOnDelete()` | Tidak | `FK -> funds.id` (`ON DELETE RESTRICT`) |
| `digital_amount` | `$table->bigInteger('digital_amount')->default(0)` | Tidak | Total input digital per dana (`bigint` rupiah) |
| `verified_amount` | `$table->bigInteger('verified_amount')->nullable()` | **Ya** | Nominal sah yang diakui Guru PJ per dana (`bigint` rupiah) |
| `created_at` / `updated_at` | `$table->timestamps()` | Ya | `UNIQUE(submission_id, fund_id)` |

#### 8) Tabel `donation_requests`
| Kolom | Tipe Laravel Migration | Nullable | Constraint / Default |
| :--- | :--- | :---: | :--- |
| `id` | `$table->id()` | Tidak | `PK` |
| `ticket_code` | `$table->string('ticket_code', 50)->unique()` | Tidak | `UK` (mis. `PB-TIKET-2026-0001`) |
| `requester_user_id` | `$table->foreignId('requester_user_id')->nullable()->constrained('users')->nullOnDelete()` | **Ya** | `FK -> users.id` (`ON DELETE SET NULL`) |
| `requester_name` | `$table->string('requester_name')` | Tidak | Nama pengaju |
| `requester_type` | `$table->enum('requester_type', ['siswa', 'warga_sekolah', 'warga_sekitar'])` | Tidak | Jenis pengaju |
| `requester_phone` | `$table->string('requester_phone', 30)` | Tidak | Kontak pengaju |
| `title` | `$table->string('title')` | Tidak | Judul permohonan bantuan |
| `reason` | `$table->text('reason')` | Tidak | Alasan permohonan bantuan |
| `amount_requested` | `$table->bigInteger('amount_requested')` | Tidak | Nominal yang diajukan (`bigint` rupiah) |
| `amount_approved` | `$table->bigInteger('amount_approved')->nullable()` | **Ya** | Nominal yang disetujui Kepsek (`bigint` rupiah) |
| `fund_id` | `$table->foreignId('fund_id')->nullable()->constrained('funds')->nullOnDelete()` | **Ya** | `FK -> funds.id` (`ON DELETE SET NULL`) |
| `status` | `$table->enum('status', ['pending_guru', 'pending_kepsek', 'approved', 'rejected', 'disbursed', 'cancelled'])->default('pending_guru')` | Tidak | Default `'pending_guru'` |
| `document_path` | `$table->string('document_path')->nullable()` | **Ya** | Path dokumen pendukung |
| `reviewed_by` | `$table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete()` | **Ya** | `FK -> users.id` (`ON DELETE SET NULL`) |
| `reviewed_at` | `$table->timestamp('reviewed_at')->nullable()` | **Ya** | Waktu diperiksa Guru PJ |
| `review_note` | `$table->text('review_note')->nullable()` | **Ya** | Catatan pemeriksaan kelayakan dari Guru PJ (`US-14`/`US-15`) |
| `approved_by` | `$table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete()` | **Ya** | `FK -> users.id` (`ON DELETE SET NULL`) |
| `approved_at` | `$table->timestamp('approved_at')->nullable()` | **Ya** | Waktu diputuskan Kepala Sekolah |
| `rejection_note` | `$table->text('rejection_note')->nullable()` | **Ya** | Alasan penolakan (wajib saat `rejected`) |
| `created_at` / `updated_at` | `$table->timestamps()` | Ya | — |

#### 9) Tabel `expenses`
| Kolom | Tipe Laravel Migration | Nullable | Constraint / Default |
| :--- | :--- | :---: | :--- |
| `id` | `$table->id()` | Tidak | `PK` |
| `fund_id` | `$table->foreignId('fund_id')->constrained('funds')->restrictOnDelete()` | Tidak | `FK -> funds.id` (`ON DELETE RESTRICT`) |
| `donation_request_id` | `$table->foreignId('donation_request_id')->nullable()->constrained('donation_requests')->nullOnDelete()` | **Ya** | `FK -> donation_requests.id` (`ON DELETE SET NULL`) |
| `title` | `$table->string('title')` | Tidak | Judul pengeluaran |
| `purpose_type` | `$table->enum('purpose_type', ['bantuan_siswa', 'bantuan_warga', 'kegiatan', 'pembangunan_masjid', 'operasional', 'lainnya'])` | Tidak | Kategori tujuan pengeluaran |
| `description` | `$table->text('description')->nullable()` | **Ya** | Deskripsi pengeluaran |
| `beneficiary_name` | `$table->string('beneficiary_name')` | Tidak | Nama penerima manfaat |
| `expense_date` | `$table->date('expense_date')` | Tidak | Tanggal pengeluaran |
| `total_amount` | `$table->bigInteger('total_amount')` | Tidak | Total pengeluaran (`bigint` rupiah) |
| `status` | `$table->enum('status', ['draft', 'pending_approval', 'approved', 'rejected', 'cancelled'])->default('draft')` | Tidak | Default `'draft'` |
| `is_public` | `$table->boolean('is_public')->default(true)` | Tidak | Tampil di halaman transparansi publik |
| `proof_path` | `$table->string('proof_path')->nullable()` | **Ya** | Path foto bukti pengeluaran |
| `created_by` | `$table->foreignId('created_by')->constrained('users')->restrictOnDelete()` | Tidak | `FK -> users.id` (`ON DELETE RESTRICT`) |
| `approved_by` | `$table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete()` | **Ya** | `FK -> users.id` (`ON DELETE SET NULL`) |
| `approved_at` | `$table->timestamp('approved_at')->nullable()` | **Ya** | Waktu disetujui Kepala Sekolah |
| `rejection_note` | `$table->text('rejection_note')->nullable()` | **Ya** | Alasan penolakan |
| `receipt_number` | `$table->string('receipt_number', 100)->nullable()->unique()` | **Ya** | `UK` (terbit saat `approved`, mis. `NOTA/PB/2026/001`) |
| `created_at` / `updated_at` | `$table->timestamps()` | Ya | — |

#### 10) Tabel `expense_items`
| Kolom | Tipe Laravel Migration | Nullable | Constraint / Default |
| :--- | :--- | :---: | :--- |
| `id` | `$table->id()` | Tidak | `PK` |
| `expense_id` | `$table->foreignId('expense_id')->constrained('expenses')->cascadeOnDelete()` | Tidak | `FK -> expenses.id` (`ON DELETE CASCADE`) |
| `name` | `$table->string('name')` | Tidak | Nama barang / komponen biaya |
| `quantity` | `$table->integer('quantity')` | Tidak | Jumlah unit |
| `unit_price` | `$table->bigInteger('unit_price')` | Tidak | Harga satuan (`bigint` rupiah) |
| `subtotal` | `$table->bigInteger('subtotal')` | Tidak | `quantity * unit_price` (`bigint` rupiah) |
| `created_at` / `updated_at` | `$table->timestamps()` | Ya | — |

#### 11) Tabel `notifications`
| Kolom | Tipe Laravel Migration | Nullable | Constraint / Default |
| :--- | :--- | :---: | :--- |
| `id` | `$table->uuid('id')->primary()` | Tidak | `PK` (`uuid`) |
| `type` | `$table->string('type')` | Tidak | Nama class / tipe notifikasi |
| `notifiable_type` | `$table->string('notifiable_type')` | Tidak | Model penerima (mis. `App\Models\User`) |
| `notifiable_id` | `$table->unsignedBigInteger('notifiable_id')` | Tidak | ID penerima (polimorfik, tanpa FK fisik) |
| `data` | `$table->text('data')` | Tidak | Payload JSON notifikasi |
| `read_at` | `$table->timestamp('read_at')->nullable()` | **Ya** | Waktu notifikasi dibaca |
| `created_at` / `updated_at` | `$table->timestamps()` | Ya | `INDEX(notifiable_type, notifiable_id)` |

---

### 3.3. Daftar Eloquent Model (`app/Models/`)

| Model Class | Tabel | Relasi Utama yang Didefinisikan |
| :--- | :--- | :--- |
| `App\Models\Rayon` | `rayons` | `users(): HasMany` |
| `App\Models\Rombel` | `rombels` | `users(): HasMany`, `collectionSubmissions(): HasMany` |
| `App\Models\User` | `users` | `rayon(): BelongsTo`, `rombel(): BelongsTo`, `submittedCollections(): HasMany`, `verifiedCollections(): HasMany`, `contributions(): HasMany`, `donationRequests(): HasMany`, `reviewedDonationRequests(): HasMany`, `approvedDonationRequests(): HasMany`, `createdExpenses(): HasMany`, `approvedExpenses(): HasMany` (+ trait `Notifiable`, `SoftDeletes`) |
| `App\Models\Fund` | `funds` | `contributions(): HasMany`, `submissionFundTotals(): HasMany`, `donationRequests(): HasMany`, `expenses(): HasMany` |
| `App\Models\CollectionSubmission` | `collection_submissions` | `rombel(): BelongsTo`, `submitter(): BelongsTo`, `verifier(): BelongsTo`, `contributions(): HasMany`, `fundTotals(): HasMany` |
| `App\Models\Contribution` | `contributions` | `submission(): BelongsTo`, `user(): BelongsTo`, `fund(): BelongsTo` |
| `App\Models\SubmissionFundTotal` | `submission_fund_totals` | `submission(): BelongsTo`, `fund(): BelongsTo` |
| `App\Models\DonationRequest` | `donation_requests` | `requester(): BelongsTo`, `fund(): BelongsTo`, `reviewer(): BelongsTo`, `approver(): BelongsTo`, `expenses(): HasMany` |
| `App\Models\Expense` | `expenses` | `fund(): BelongsTo`, `donationRequest(): BelongsTo`, `creator(): BelongsTo`, `approver(): BelongsTo`, `items(): HasMany` |
| `App\Models\ExpenseItem` | `expense_items` | `expense(): BelongsTo` |

---

## 4. Controller & Route

Tiket `DB-01` adalah tiket fondasi lapisan data (*Database, Eloquent Models, Factories, & Seeders*) sehingga **tidak menambahkan Controller atau Route HTTP baru**. Seluruh Model dan Seeder yang dibangun di tiket ini akan langsung digunakan oleh `UserController` pada `US-01` serta Controller fitur-fitur berikutnya.

---

## 5. View (Blade)

Tiket `DB-01` **tidak mencakup pembuatan file Blade view**.

---

## 6. Flow

Diagram hierarki dependensi pembuatan tabel (`migrate`) dan pengisian data awal (`db:seed`):

```mermaid
flowchart TD
    subgraph Tahap1["Tahap 1: Master Sekolah & Akun"]
        R1["1. rayons"] --> U["3. users"]
        R2["2. rombels"] --> U
    end

    subgraph Tahap2["Tahap 2: Kantong Dana"]
        F["4. funds<br/>(masjid, pagi_berbagi)"]
    end

    subgraph Tahap3["Tahap 3: Setoran Mingguan"]
        R2 --> CS["5. collection_submissions"]
        U --> CS
        CS --> C["6. contributions"]
        U --> C
        F --> C
        CS --> SFT["7. submission_fund_totals"]
        F --> SFT
    end

    subgraph Tahap4["Tahap 4: Bantuan & Pengeluaran"]
        U --> DR["8. donation_requests"]
        F --> DR
        F --> E["9. expenses"]
        DR --> E
        U --> E
        E --> EI["10. expense_items"]
    end

    subgraph Tahap5["Tahap 5: Sistem Notifikasi"]
        U -. "Polimorfik (tanpa FK)" .-> N["11. notifications"]
    end
```

---

## 7. Code / Example

### 7.1. Contoh Struktur Migrasi `0001_01_01_000000_create_users_table.php`

```php
Schema::create('rayons', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('code', 50)->unique();
    $table->string('mentor_name');
    $table->timestamps();
});

Schema::create('rombels', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('academic_year', 20);
    $table->integer('grade_level');
    $table->boolean('is_active')->default(true);
    $table->timestamps();

    $table->unique(['name', 'academic_year']);
});

Schema::create('users', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('email')->nullable()->unique();
    $table->string('nis', 50)->nullable()->unique();
    $table->string('nip', 50)->nullable()->unique();
    $table->string('password');
    $table->enum('role', ['siswa', 'sekretaris', 'guru_pj', 'kepala_sekolah'])->default('siswa');
    $table->string('phone', 30)->nullable();
    $table->string('avatar_path')->nullable();
    $table->foreignId('rayon_id')->nullable()->constrained('rayons')->nullOnDelete();
    $table->foreignId('rombel_id')->nullable()->constrained('rombels')->nullOnDelete();
    $table->boolean('is_active')->default(true);
    $table->boolean('must_change_password')->default(true);
    $table->boolean('show_on_leaderboard')->default(true);
    $table->rememberToken();
    $table->timestamps();
    $table->softDeletes();
});
```

### 7.2. Contoh Seeder Dana Tetap & Akun 4 Peran (`database/seeders/DatabaseSeeder.php`)

```php
// 1. Dana Tetap (Selalu Active sesuai PRD)
Fund::updateOrCreate(
    ['code' => 'MASJID'],
    [
        'name' => 'Infak Masjid',
        'type' => 'masjid',
        'description' => 'Dana rutin pembangunan dan kemakmuran masjid sekolah.',
        'status' => 'active',
    ]
);

Fund::updateOrCreate(
    ['code' => 'PAGI-BERBAGI'],
    [
        'name' => 'Dana Pagi Berbagi',
        'type' => 'pagi_berbagi',
        'description' => 'Dana bantuan sosial untuk siswa dan warga sekitar sekolah.',
        'status' => 'active',
    ]
);

// 2. Akun Awal 4 Peran (Guru PJ, Kepala Sekolah, Sekretaris, Siswa)
User::updateOrCreate(
    ['nip' => '198501012010011001'],
    [
        'name' => 'Guru PJ Pagi Berbagi',
        'email' => 'gurupj@pagibagi.sch.id',
        'password' => 'password123',
        'role' => 'guru_pj',
        'is_active' => true,
        'must_change_password' => false,
    ]
);
```

---

## 8. Edge Cases

| Skenario Edge Case | Perilaku Database & Model yang Diharapkan |
| :--- | :--- |
| Banyak akun siswa memiliki `email = NULL` dan `nip = NULL` pada kolom `UNIQUE` di MySQL | Di MySQL (InnoDB), indeks `UNIQUE` mengizinkan banyak nilai `NULL`, sehingga ratusan siswa tanpa email dan tanpa NIP dapat disimpan tanpa bentrok constraint. |
| Penghapusan rayon atau rombel yang masih memiliki siswa (`ON DELETE SET NULL`) | Pada level database `rayon_id` / `rombel_id` menjadi `NULL` agar tidak merusak integritas referensi; pencegahan hapus bila masih dipakai siswa juga divalidasi di aplikasi (US-03). |
| Percobaan menghapus `users` secara permanen padahal sudah memiliki `contributions` atau `collection_submissions` | Database menolak penghapusan fisik karena `ON DELETE RESTRICT`; aplikasi menggunakan `SoftDeletes` (`deleted_at`) dan `is_active = false` sesuai keputusan desain PRD. |
| Menghapus `collection_submissions` (misal draft yang dibatalkan) | Baris anak di `contributions` dan `submission_fund_totals` otomatis ikut terhapus karena `ON DELETE CASCADE`. |
| Menghapus `expenses` (misal draft laporan pengeluaran) | Baris anak di `expense_items` otomatis ikut terhapus karena `ON DELETE CASCADE`. |
| Dua setoran dibuat untuk `rombel_id` dan `collection_date` yang sama | Ditolak langsung oleh MySQL melalui composite unique constraint `UNIQUE(rombel_id, collection_date)`. |
| Dua baris `contributions` dibuat untuk `submission_id`, `user_id`, dan `fund_id` yang sama | Ditolak oleh MySQL melalui composite unique constraint `UNIQUE(submission_id, user_id, fund_id)`. |

---

## 9. Testing

Pengujian otomatis ditulis menggunakan PHPUnit (`tests/Feature/Database/SchemaAndRelationshipsTest.php`) dengan `RefreshDatabase` (lulus 6 test, 67 assertions):

- [x] **Verifikasi eksistensi 11 tabel & kolom:** Memastikan `Schema::hasTable(...)` dan `Schema::hasColumns(...)` bernilai `true` untuk ke-11 tabel sesuai `docs/erd_PagiBagi.md`.
- [x] **Uji Seeder (`db:seed`):** Memastikan `DatabaseSeeder` berjalan idempoten (`updateOrCreate`), menghasilkan 2 dana tetap (`masjid`, `pagi_berbagi`) berstatus `active`, data rayon & rombel awal, serta akun untuk ke-4 peran (`guru_pj`, `kepala_sekolah`, `sekretaris`, `siswa`).
- [x] **Uji Nullability `users`:** Memastikan akun `siswa` dapat dibuat hanya dengan `nis` (tanpa `email` dan `nip`) sebanyak > 1 baris tanpa bentrok `UNIQUE`, dan akun `guru_pj` dapat dibuat dengan `nip` & `email` (tanpa `nis`).
- [x] **Uji Composite Unique Constraints:**
  - Duplikasi `(name, academic_year)` pada `rombels` melempar `QueryException`.
  - Duplikasi `(rombel_id, collection_date)` pada `collection_submissions` melempar `QueryException`.
  - Duplikasi `(submission_id, user_id, fund_id)` pada `contributions` melempar `QueryException`.
  - Duplikasi `(submission_id, fund_id)` pada `submission_fund_totals` melempar `QueryException`.
- [x] **Uji Relasi Eloquent & `ON DELETE` Behavior:**
  - Menghapus `CollectionSubmission` otomatis menghapus `Contribution` dan `SubmissionFundTotal` terkait (`CASCADE`).
  - Menghapus `Expense` otomatis menghapus `ExpenseItem` terkait (`CASCADE`).
  - Menghapus `Rayon` mengubah `users.rayon_id` menjadi `null` (`SET NULL`).
  - Menghapus `Rombel` yang memiliki `CollectionSubmission` ditolak (`RESTRICT`).
  - Soft delete pada `User` mengisi `deleted_at` tanpa menghapus baris fisik di database.

---

## 10. Deployment

1. Pastikan database MySQL `pagbagi` sudah tersedia dan `.env` telah dikonfigurasi:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3308
   DB_DATABASE=pagibagi
   DB_USERNAME=root
   DB_PASSWORD=
   ```
2. Jalankan migrasi dan seeder awal:
   ```bash
   php artisan migrate
   php artisan db:seed
   ```
3. Jalankan pengujian skema & relasi:
   ```bash
   php artisan test --filter=SchemaAndRelationshipsTest
   ```

---

## 11. Changelog & Catatan

- **2026-11-26 — Pembuatan Tiket (`Not started`):**
  - Tiket `DB-01` dibuat secara lokal di `docs/tickets/DB-01-fondasi-database-erd-dan-seeder.md` sebagai prasyarat sebelum pengerjaan `US-01` (Login) dan fitur-fitur PRD lainnya.
  - Seluruh struktur 11 tabel, 22 relasi FK, nilai enum, tipe `bigint` rupiah, aturan `ON DELETE`, serta composite unique constraints diselaraskan 100% dengan `docs/erd_PagiBagi.md` dan `docs/prd_PagiBagi.md`.
- **2026-11-26 — Sinkronisasi Kolom `funds.rejection_note` & `donation_requests.review_note`:**
  - Menambahkan kolom `rejection_note` (`text`, nullable) pada tabel `funds` untuk kebutuhan penolakan campaign (`US-20`), serta `review_note` (`text`, nullable) pada tabel `donation_requests` untuk catatan pemeriksaan kelayakan Guru PJ (`US-14`/`US-15`) sesuai konfirmasi user.
- **2026-11-26 — Sinkronisasi Kolom `users.show_on_leaderboard`:**
  - Menambahkan kolom `show_on_leaderboard` (`boolean`, default `true`) pada tabel `users` untuk fitur opt-out papan peringkat siswa (`US-24`) sesuai konfirmasi user.
- **2026-11-26 — Sinkronisasi Kolom `rombels.is_active` & `collection_submissions.status_history`:**
  - Menambahkan kolom `is_active` (`boolean`, default `true`) pada tabel `rombels` untuk penonaktifan rombel tahun ajaran lama (`US-03`), serta `status_history` (`json`, nullable) pada tabel `collection_submissions` untuk riwayat siklus kirim-revisi-kirim ulang (`US-08`/`US-09`/`US-11`).
- **2026-11-29 — Implementasi Skema, Model, Factory, Seeder & Test (`In progress`):**
  - Membuat card tiket `DB-01` di Notion Project Board (`https://app.notion.com/p/427269c75b5281b692c5e7ca0a7d3be6?pvs=204`) dengan status `In progress`.
  - Mengimplementasi 9 file migrasi untuk 11 tabel ERD di `database/migrations/`, 10 Eloquent Model di `app/Models/`, 4 Factory (`RayonFactory`, `RombelFactory`, `UserFactory`, `FundFactory`), 4 Seeder (`MasterDataSeeder`, `FundSeeder`, `UserSeeder`, `DatabaseSeeder`), dan `tests/Feature/Database/SchemaAndRelationshipsTest.php`.
  - Seluruh test (`php artisan test`: 8 test, 69 assertions) lulus menggunakan SQLite in-memory; eksekusi langsung `php artisan migrate:fresh --seed` ke MySQL `127.0.0.1:3308` masih menunggu layanan MySQL lokal dijalankan.
- **2026-11-29 — Verifikasi MySQL & Penyelesaian Tiket (`Done`):**
  - Menjalankan `php artisan migrate:fresh --seed` dan uji idempotensi `php artisan db:seed` pada MySQL 8.0.30 (`127.0.0.1:3308`, database `pagibagi`): 11 migrasi sukses, `funds`: 2 baris, `rayons`: 3 baris, `rombels`: 3 baris, `users`: 4 baris.
  - Menjalankan `php artisan test` (8 passed, 69 assertions) dan `vendor/bin/pint --test` (passed).
  - Memperbarui status dokumen lokal dan Notion menjadi `Done` (`Start value: 100` / `End value: 100`).
- **2026-12-01 — Pembersihan Skema Campaign pada Tabel `funds`:**
  - Menambahkan migrasi inkremental `2026_12_01_000001_remove_campaign_columns_from_funds_table.php` untuk menghapus 9 kolom khusus campaign (`slug`, `target_amount`, `start_date`, `end_date`, `cover_path`, `created_by`, `approved_by`, `approved_at`, `rejection_note`) beserta 2 FK `users -> funds`, dan menyederhanakan enum `funds.type` (`masjid`, `pagi_berbagi`) serta `funds.status` (`active`, `inactive`). Total relasi ERD menjadi 20 relasi.
  - Memperbarui `Fund`, `User`, `FundFactory`, `FundSeeder`, service query (`ExpenseService`, `StudentContributionSummaryService`, `PublicTransparencyService`), view `contribution-table.blade.php`, serta seluruh test terkait (`SchemaAndRelationshipsTest` lulus 6 passed / 65 assertions).
  - Menyelaraskan `docs/erd_PagiBagi.md`, tiket lokal `DB-01`, dan Notion `DB-01`. *(Catatan: eksekusi `php artisan migrate` ke MySQL `127.0.0.1:3308` menunggu layanan MySQL lokal dinyalakan.)*
- **2026-12-01 — Penyatuan Smart Cash Counter ke `collection_submissions`:**
  - Menambahkan migrasi inkremental `2026_12_01_000002_move_cash_counter_to_collection_submissions_table.php` untuk memindahkan kolom `physical_amount` dan `cash_breakdown` dari `submission_fund_totals` ke `collection_submissions` (sekaligus mengagregasi data lama bila ada) karena hitungan uang fisik dilakukan gabungan satu rombel (`US-07`).
  - Memperbarui Model `CollectionSubmission`, `SubmissionFundTotal`, `SchemaAndRelationshipsTest` (6 passed, 65 assertions), `docs/erd_PagiBagi.md`, `DB-01` lokal, dan Notion `DB-01`.

---

## 12. Definition of Done

- [x] Seluruh file migrasi untuk 11 tabel ERD selesai dibuat di `database/migrations/` sesuai urutan dependensi FK.
- [x] Seluruh 10 Eloquent Model (`Rayon`, `Rombel`, `User`, `Fund`, `CollectionSubmission`, `Contribution`, `SubmissionFundTotal`, `DonationRequest`, `Expense`, `ExpenseItem`) selesai diimplementasi di `app/Models/` dengan PHP 8 Attributes `#[Fillable]`, `#[Hidden]`, casts, dan relasi lengkap.
- [x] `UserFactory`, `RayonFactory`, `RombelFactory`, `FundFactory`, serta `DatabaseSeeder` (`MasterDataSeeder`, `FundSeeder`, `UserSeeder`) selesai dibuat.
- [x] Perintah `php artisan migrate:fresh --seed` berjalan sukses tanpa error di MySQL (`127.0.0.1:3308`).
- [x] Feature test `SchemaAndRelationshipsTest` lulus 100% (`php artisan test`).
- [x] Dokumentasi tiket `docs/tickets/DB-01-fondasi-database-erd-dan-seeder.md` dan Notion diperbarui sesuai implementasi aktual dan status diubah menjadi `Done`.
