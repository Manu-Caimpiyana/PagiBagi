# Dokumentasi Database — ERD

Dokumentasi ini disesuaikan dengan ERD serta spesifikasi database (relasi antar tabel, keputusan desain, data type, status data, serta aturan perhitungan dan integritas data) pada PRD PagiBagi. Gunakan sebagai referensi struktur database saat membaca, membuat, atau mengubah kode aplikasi.

## 1. Gambaran umum

Database terdiri dari 11 tabel dan 20 relasi. Garis menghubungkan kolom foreign key (FK) di tabel anak ke kolom id tabel induk. Tabel dikelompokkan menjadi empat area:

| Area | Tabel | Fungsi berdasarkan struktur |
|---|---|---|
| Akun dan sekolah | `rayons`, `rombels`, `users` | Menyimpan akun pengguna serta data rayon dan rombel |
| Setoran mingguan | `collection_submissions`, `contributions`, `submission_fund_totals` | Mencatat pengumpulan/setoran per rombel, kontribusi pengguna, dan rekap nominal per dana |
| Dana, bantuan, pengeluaran | `funds`, `donation_requests`, `expenses`, `expense_items` | Mengelola dana, permintaan donasi/bantuan, pengeluaran, dan rincian pengeluaran |
| Sistem | `notifications` | Menyimpan notifikasi dengan relasi polimorfik |

**Keterangan ERD:**
- `PK`: kunci utama (Primary Key).
- `FK`: kunci asing (Foreign Key).
- `UK`: nilai unik (Unique Key).
- `|`: tepat satu induk (wajib).
- `|o`: induk boleh kosong (opsional).
- `>o`: sisi anak: nol atau banyak.
- Garis putus-putus pada `notifications`: relasi polimorfik (tanpa foreign key).
- Kolom `created_at` dan `updated_at` tidak digambar.

## 2. Struktur tabel dan Data Type

### 2.1 `rayons`

Menyimpan data rayon.

| Kolom | Tipe & Spesifikasi PRD | Constraint / Keterangan |
|---|---|---|
| `id` | `bigint` | AI (auto increment), primary key (`PK`) |
| `name` | `string (varchar)` | |
| `code` | `string (varchar)` | unique (`UK`) |
| `mentor_name` | `string (varchar)` | |

### 2.2 `rombels`

Menyimpan data rombongan belajar.

| Kolom | Tipe & Spesifikasi PRD | Constraint / Keterangan |
|---|---|---|
| `id` | `bigint` | AI (auto increment), primary key (`PK`) |
| `name` | `string (varchar)` | |
| `academic_year` | `string (varchar)` | |
| `grade_level` | `int` | |
| `is_active` | `boolean` | default `true`, status aktif rombel tahun ajaran berjalan (`US-03`) |

Catatan keunikan (US-03): Nama rombel unik per tahun ajaran.

### 2.3 `users`

Menyimpan akun pengguna. Pengguna dapat dikaitkan dengan rayon dan rombel.

| Kolom | Tipe & Spesifikasi PRD | Constraint / Keterangan |
|---|---|---|
| `id` | `bigint` | AI (auto increment), primary key (`PK`) |
| `name` | `string (varchar)` | |
| `email` | `string (varchar)` | unique (`UK`) |
| `nis` | `string (varchar)` | unique (`UK`) |
| `nip` | `string (varchar)` | unique (`UK`) |
| `password` | `string (varchar)` | hash |
| `role` | `enum (siswa, sekretaris, guru_pj, kepala_sekolah)` | |
| `phone` | `string (varchar)` | |
| `avatar_path` | `string (varchar)` | |
| `rayon_id` | `bigint` | nullable, relasi ke tabel `rayons` (`FK`) |
| `rombel_id` | `bigint` | nullable, relasi ke tabel `rombels` (`FK`) |
| `is_active` | `boolean` | default `true` |
| `must_change_password` | `boolean` | default `true` |
| `show_on_leaderboard` | `boolean` | default `true`, preferensi opt-out papan peringkat siswa (`US-24`) |
| `deleted_at` | `timestamp` | nullable (soft delete) |

Catatan PRD: Pada bagian Data Type, `email`, `nis`, dan `nip` ditandai `unique` tanpa keterangan nullability eksplisit; sementara pada alur login (US-01), pengguna mengisi NIS (siswa) atau NIP atau email (guru dan kepala sekolah). Periksa migration terkait aturan nullability ketiganya saat implementasi.

### 2.4 `collection_submissions`

Mencatat pengumpulan/setoran berdasarkan rombel dan tanggal pengumpulan.

| Kolom | Tipe & Spesifikasi PRD | Constraint / Keterangan |
|---|---|---|
| `id` | `bigint` | AI (auto increment), primary key (`PK`) |
| `rombel_id` | `bigint` | relasi ke tabel `rombels` (`FK`) |
| `collection_date` | `date` | |
| `submitted_by` | `bigint` | relasi ke tabel `users` (`FK`) |
| `status` | `enum (draft, submitted, revision_requested, verified)` | |
| `physical_form_handed_over` | `boolean` | |
| `physical_amount` | `bigint` | default `0`, total uang fisik gabungan rombel dari Smart Cash Counter (`US-07`) |
| `cash_breakdown` | `json` | nullable, rincian 8 pecahan uang fisik gabungan rombel (`US-07`) |
| `submitted_at` | `timestamp` | |
| `verified_by` | `bigint` | nullable, relasi ke tabel `users` (`FK`) |
| `verified_at` | `timestamp` | |
| `verification_note` | `text` | |
| `status_history` | `json` | nullable, riwayat kronologis perpindahan status setoran (`US-08`/`US-09`/`US-11`) |

### 2.5 `contributions`

Mencatat kontribusi nominal dari pengguna terhadap suatu submission dan dana.

| Kolom | Tipe & Spesifikasi PRD | Constraint / Keterangan |
|---|---|---|
| `id` | `bigint` | AI (auto increment), primary key (`PK`) |
| `submission_id` | `bigint` | relasi ke tabel `collection_submissions` (`FK`) |
| `user_id` | `bigint` | relasi ke tabel `users` (`FK`) |
| `fund_id` | `bigint` | relasi ke tabel `funds` (`FK`) |
| `amount` | `bigint` | rupiah (bilangan bulat) |

### 2.6 `submission_fund_totals`

Menyimpan rekap nominal digital dan nominal terverifikasi per submission dan per dana. *(Kolom `physical_amount` dan `cash_breakdown` dipindahkan ke `collection_submissions` melalui migrasi `2026_12_01_000002_move_cash_counter_to_collection_submissions_table.php` karena Smart Cash Counter dihitung gabungan satu rombel.)*

| Kolom | Tipe & Spesifikasi PRD | Constraint / Keterangan |
|---|---|---|
| `id` | `bigint` | AI (auto increment), primary key (`PK`) |
| `submission_id` | `bigint` | relasi ke tabel `collection_submissions` (`FK`) |
| `fund_id` | `bigint` | relasi ke tabel `funds` (`FK`) |
| `digital_amount` | `bigint` | rupiah (bilangan bulat) |
| `verified_amount` | `bigint` | rupiah (bilangan bulat) |

### 2.7 `funds`

Menyimpan data kategori/kantong dana tetap (`masjid` dan `pagi_berbagi`). *(Kolom khusus campaign dihapus melalui migrasi `2026_12_01_000001_remove_campaign_columns_from_funds_table.php`.)*

| Kolom | Tipe & Spesifikasi PRD | Constraint / Keterangan |
|---|---|---|
| `id` | `bigint` | AI (auto increment), primary key (`PK`) |
| `code` | `string (varchar)` | unique (`UK`) |
| `name` | `string (varchar)` | |
| `type` | `enum (masjid, pagi_berbagi)` | Jenis kantong dana utama |
| `description` | `text` | nullable |
| `status` | `enum (active, inactive)` | default `active` |

### 2.8 `donation_requests`

Menyimpan permintaan donasi/bantuan dari pemohon. Pemohon dapat terhubung ke akun pengguna melalui `requester_user_id`.

| Kolom | Tipe & Spesifikasi PRD | Constraint / Keterangan |
|---|---|---|
| `id` | `bigint` | AI (auto increment), primary key (`PK`) |
| `ticket_code` | `string (varchar)` | unique (`UK`) |
| `requester_user_id` | `bigint` | nullable, relasi ke tabel `users` (`FK`) |
| `requester_name` | `string (varchar)` | |
| `requester_type` | `enum (siswa, warga_sekolah, warga_sekitar)` | |
| `requester_phone` | `string (varchar)` | |
| `title` | `string (varchar)` | |
| `reason` | `text` | |
| `amount_requested` | `bigint` | rupiah (bilangan bulat) |
| `amount_approved` | `bigint` | rupiah (bilangan bulat) |
| `fund_id` | `bigint` | nullable, relasi ke tabel `funds` (`FK`) |
| `status` | `enum (pending_guru, pending_kepsek, approved, rejected, disbursed, cancelled)` | |
| `document_path` | `string (varchar)` | |
| `reviewed_by` | `bigint` | nullable, relasi ke tabel `users` (`FK`) |
| `reviewed_at` | `timestamp` | |
| `review_note` | `text` | nullable, catatan pemeriksaan kelayakan oleh guru PJ (`US-14`/`US-15`) |
| `approved_by` | `bigint` | nullable, relasi ke tabel `users` (`FK`) |
| `approved_at` | `timestamp` | |
| `rejection_note` | `text` | |

### 2.9 `expenses`

Mencatat transaksi pengeluaran. Pengeluaran dapat dikaitkan dengan dana dan, bila relevan, permintaan donasi/bantuan.

| Kolom | Tipe & Spesifikasi PRD | Constraint / Keterangan |
|---|---|---|
| `id` | `bigint` | AI (auto increment), primary key (`PK`) |
| `fund_id` | `bigint` | relasi ke tabel `funds` (`FK`) |
| `donation_request_id` | `bigint` | nullable, relasi ke tabel `donation_requests` (`FK`) |
| `title` | `string (varchar)` | |
| `purpose_type` | `enum (bantuan_siswa, bantuan_warga, kegiatan, pembangunan_masjid, operasional, lainnya)` | |
| `description` | `text` | |
| `beneficiary_name` | `string (varchar)` | |
| `expense_date` | `date` | |
| `total_amount` | `bigint` | rupiah (bilangan bulat) |
| `status` | `enum (draft, pending_approval, approved, rejected, cancelled)` | |
| `is_public` | `boolean` | |
| `proof_path` | `string (varchar)` | |
| `created_by` | `bigint` | relasi ke tabel `users` (`FK`) |
| `approved_by` | `bigint` | nullable, relasi ke tabel `users` (`FK`) |
| `approved_at` | `timestamp` | |
| `rejection_note` | `text` | |
| `receipt_number` | `string (varchar)` | unique (`UK`) |

### 2.10 `expense_items`

Menyimpan rincian item dari suatu pengeluaran.

| Kolom | Tipe & Spesifikasi PRD | Constraint / Keterangan |
|---|---|---|
| `id` | `bigint` | AI (auto increment), primary key (`PK`) |
| `expense_id` | `bigint` | relasi ke tabel `expenses` (`FK`) |
| `name` | `string (varchar)` | |
| `quantity` | `int` | |
| `unit_price` | `bigint` | rupiah (bilangan bulat) |
| `subtotal` | `bigint` | rupiah (bilangan bulat) |

### 2.11 `notifications`

Menyimpan notifikasi yang dapat ditujukan ke berbagai jenis model melalui relasi polimorfik.

| Kolom | Tipe & Spesifikasi PRD | Constraint / Keterangan |
|---|---|---|
| `id` | `uuid` | primary key (`PK`) |
| `type` | `string (varchar)` | |
| `notifiable_type` | `string (varchar)` | Bagian dari relasi polimorfik |
| `notifiable_id` | `bigint` | Bagian dari relasi polimorfik |
| `data` | `text` | |
| `read_at` | `timestamp` | |

Notifikasi bersifat polimorfik (`notifiable_type` dan `notifiable_id`), sehingga tidak memakai foreign key sungguhan.

## 3. Relasi antar tabel

Daftar berikut memuat 20 relasi antar tabel sesuai struktur database aktif:

| Tabel induk | Tabel anak | Kolom | Makna | Saat induk dihapus |
|---|---|---|---|---|
| `rayons` | `users` | `rayon_id` | Rayon siswa (kosong untuk guru dan kepala sekolah) | `SET NULL` |
| `rombels` | `users` | `rombel_id` | Kelas siswa saat ini | `SET NULL` |
| `rombels` | `collection_submissions` | `rombel_id` | Kelas yang menyetor | `RESTRICT` |
| `users` | `collection_submissions` | `submitted_by` | Sekretaris yang mengirim setoran | `RESTRICT` |
| `users` | `collection_submissions` | `verified_by` | Guru PJ yang memverifikasi | `SET NULL` |
| `collection_submissions` | `submission_fund_totals` | `submission_id` | Ringkasan per dana dalam satu setoran | `CASCADE` |
| `funds` | `submission_fund_totals` | `fund_id` | Dana yang dihitung | `RESTRICT` |
| `collection_submissions` | `contributions` | `submission_id` | Setoran tempat infak dicatat | `CASCADE` |
| `users` | `contributions` | `user_id` | Siswa pemberi infak | `RESTRICT` |
| `funds` | `contributions` | `fund_id` | Dana tujuan infak | `RESTRICT` |
| `users` | `donation_requests` | `requester_user_id` | Akun pengaju (kosong untuk warga tanpa akun) | `SET NULL` |
| `users` | `donation_requests` | `reviewed_by` | Guru PJ pemeriksa pengajuan | `SET NULL` |
| `users` | `donation_requests` | `approved_by` | Kepala sekolah penyetuju pengajuan | `SET NULL` |
| `funds` | `donation_requests` | `fund_id` | Dana sumber bantuan | `SET NULL` |
| `funds` | `expenses` | `fund_id` | Dana yang dipakai | `RESTRICT` |
| `donation_requests` | `expenses` | `donation_request_id` | Pengajuan yang dipenuhi pengeluaran | `SET NULL` |
| `users` | `expenses` | `created_by` | Guru PJ pembuat laporan | `RESTRICT` |
| `users` | `expenses` | `approved_by` | Kepala sekolah penyetuju laporan | `SET NULL` |
| `expenses` | `expense_items` | `expense_id` | Rincian barang pada nota | `CASCADE` |
| `users` | `notifications` | `notifiable_id` | Penerima notifikasi (polimorfik, tanpa foreign key) | |

## 4. Keputusan desain (dari PRD)

- Satu tabel dana untuk kantong uang utama (`masjid` dan `pagi_berbagi`), sehingga infak, pengeluaran, dan saldonya memakai logika yang sama. *(Catatan 2026-12-01: fitur campaign fundraising dihapus sehingga hanya dana tetap yang aktif digunakan.)*
- Saldo tidak disimpan, tetapi dihitung dari jumlah `verified_amount` setoran terverifikasi dikurangi jumlah `total_amount` pengeluaran yang disetujui.
- Tiga angka untuk satu setoran: `digital_amount` per dana di `submission_fund_totals` (input sekretaris), `physical_amount` gabungan se-rombel di `collection_submissions` (hasil smart cash counter, dengan rincian 8 pecahan pada `collection_submissions.cash_breakdown`), dan `verified_amount` per dana di `submission_fund_totals` (diakui guru PJ).
- Persetujuan disimpan langsung di tabel yang disetujui lewat kolom `approved_by`, `approved_at`, dan `rejection_note`; pengajuan bantuan punya dua tahap (`reviewed_*` oleh guru PJ, `approved_*` oleh kepala sekolah).
- Nominal berupa bilangan bulat rupiah, bukan desimal, agar tidak ada selisih pembulatan.
- Notifikasi bersifat polimorfik (`notifiable_type` dan `notifiable_id`), sehingga tidak memakai foreign key sungguhan.
- Akun tidak dihapus permanen (`deleted_at` dan `is_active`) supaya riwayat infak tetap utuh.

## 5. Status data dan perpindahannya (dari PRD)

| Data | Alur status | Pemicu |
|---|---|---|
| Akun pengguna (`users.is_active`) | `aktif` <-> `nonaktif`; Dihapus lembut (`deleted_at`) hanya bila akun salah buat | Guru PJ menonaktifkan siswa yang lulus atau pindah dan dapat mengaktifkannya kembali. Akun yang pernah menyetor tidak dihapus permanen. |
| Setoran (`collection_submissions.status`) | `draft` -> `submitted` -> `verified`; `submitted` -> `revision_requested` -> `draft` | Sekretaris mengirim (`submitted`). Guru PJ memverifikasi (`verified`) atau meminta revisi (`revision_requested`). Saat sekretaris mulai memperbaiki, status kembali ke `draft`. |
| Pengajuan bantuan (`donation_requests.status`) | `pending_guru` -> `pending_kepsek` -> `disbursed` *(otomatis mencatat pengeluaran `approved` + nota saat disetujui Kepsek sejak 2026-12-03; `approved` tetap didukung untuk data historis)*; Semua tahap awal -> `rejected`; sebelum diputuskan -> `cancelled` | Guru PJ meneruskan atau menolak. Kepala sekolah menyetujui (langsung mencatat pengeluaran, mengurangi saldo, menerbitkan nota, & mengubah status ke `disbursed`) atau menolak. |
| Pengeluaran (`expenses.status`) | `draft` -> `pending_approval` -> `approved`; `pending_approval` -> `rejected` -> `draft`; `cancelled` | Guru PJ mengajukan. Kepala sekolah menyetujui (nomor nota terbit, saldo berkurang) atau menolak. Laporan yang ditolak dapat direvisi dan diajukan lagi. |
| Dana Utama (`funds.status`) | `active` <-> `inactive` | Dana tetap (`masjid`, `pagi_berbagi`) secara bawaan `active` dan dapat dinonaktifkan (`inactive`) bila tidak lagi menerima setoran. *(Alur status dan kolom campaign dihapus sejak 2026-12-01.)* |

## 6. Aturan perhitungan dan integritas data (dari PRD)

- **Saldo dana** = jumlah `verified_amount` setoran berstatus `verified` untuk dana itu, dikurangi jumlah `total_amount` pengeluaran berstatus `approved` dari dana itu.
- **Selisih kas** = `collection_submissions.physical_amount` dikurangi jumlah `submission_fund_totals.digital_amount` seluruh dana aktif pada setoran tersebut. Nol berarti cocok.
- **Total pengeluaran** = jumlah `subtotal` semua rincian barang; `subtotal` = `quantity` x `unit_price`.
- **Keunikan data:**
  - Satu setoran per rombel per tanggal (`collection_submissions`: `rombel_id`, `collection_date`).
  - Satu baris infak per setoran, siswa, dan dana (`contributions`: `submission_id`, `user_id`, `fund_id`).
  - Satu ringkasan per dana dalam satu setoran (`submission_fund_totals`: `submission_id`, `fund_id`).
  - Nama rombel unik per tahun ajaran (`rombels`: `name`, `academic_year`) sesuai US-03.
- **Tampil di transparansi:** hanya pengeluaran `approved` dengan `is_public` aktif, dan angka masuk hanya dari setoran `verified`.
- **Batas pengeluaran:** Pengeluaran melebihi saldo dana ditolak sistem saat diajukan (usulan).

## 7. Hal yang perlu diperhatikan oleh AI agent dan developer

- Gunakan nilai `enum` persis sebagaimana tercantum pada Bagian 2 dan Bagian 5 (jangan menambah atau mengganti nilai enum di luar PRD tanpa konfirmasi).
- Terapkan aturan penghapusan (`ON DELETE`: `CASCADE`, `RESTRICT`, `SET NULL`) serta nullability FK sesuai Bagian 2 dan Bagian 3.
- `contributions` dan `submission_fund_totals` sama-sama menyimpan informasi nominal terkait submission dan fund. Jangan menyamakan keduanya: tabel pertama mencatat kontribusi per siswa, per dana, per setoran (`amount`), sedangkan tabel kedua menyimpan agregat/rekap per dana (`digital_amount`, `verified_amount`). Sementara itu, total fisik (`physical_amount`) dan rincian 8 pecahan (`cash_breakdown`) disimpan gabungan satu rombel di `collection_submissions`.
- Seluruh nominal uang disimpan sebagai bilangan bulat rupiah (`bigint`), bukan desimal.
- `notifications` menggunakan relasi polimorfik (`notifiable_type`, `notifiable_id`); jangan membuat FK tunggal dari `notifiable_id` ke `users.id`.
- Unique key tunggal yang tercantum pada ERD & Data Type: `rayons.code`, `users.email`, `users.nis`, `users.nip`, `funds.code`, `donation_requests.ticket_code`, dan `expenses.receipt_number`.
- Kolom `created_at` dan `updated_at` tidak digambar di ERD; periksa migration/model untuk memastikan penggunaannya.
- Nullability untuk kolom non-FK yang tidak disebutkan secara eksplisit pada bagian Data Type PRD (seperti `users.email`, `users.nis`, `users.nip`, `submitted_at`, `verified_at`, `approved_at`, `reviewed_at`, `rejection_note`, `receipt_number`, dll.) serta index non-unique perlu diverifikasi bersama migration dan aturan validasi pada User Stories PRD.

## 8. Panduan untuk AI agent saat mengubah database

Sebelum membuat perubahan:
1. Periksa migration, model/ORM, factory, seeder, dan controller/service terkait untuk memastikan struktur aktual selaras dengan PRD ini.
2. Telusuri semua penggunaan FK yang terdampak beserta aturan `ON DELETE` (`CASCADE`, `RESTRICT`, `SET NULL`), termasuk relasi Eloquent/ORM dan query.
3. Pertahankan konsistensi data antara `contributions`, `submission_fund_totals`, dan perhitungan saldo dana (`verified_amount` setoran `verified` dikurangi `total_amount` pengeluaran `approved`).
4. Untuk alur persetujuan, bedakan peran setiap kolom (`created_by`, `submitted_by`, `verified_by`, `reviewed_by`, `approved_by`); jangan menganggap perannya sama.
5. Pertahankan seluruh nilai enum dan alur perpindahan status sesuai Bagian 5.
6. Jaga agar akun pengguna tidak dihapus permanen (gunakan `is_active` dan `deleted_at`) supaya riwayat infak tetap utuh.
7. Jangan menghapus atau mengganti nama kolom/tabel yang dipakai fitur lain tanpa menelusuri dependensinya.