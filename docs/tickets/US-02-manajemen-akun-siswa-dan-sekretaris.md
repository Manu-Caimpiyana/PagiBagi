# US-02: Membuat dan Mengelola Akun Siswa dan Sekretaris

- **Kode User Story:** `US-02` (PRD Bagian E — Stories 1.b, Prioritas PRD: **Must**)
- **Status:** `Done`
- **Priority:** `High`
- **Progress:** `Start value: 100` / `End value: 100`
- **Notion Ticket:** [US-02: Membuat dan Mengelola Akun Siswa dan Sekretaris](https://app.notion.com/p/424269c75b5281a29473d9a86cf3d8df)
- **Dependensi / Prasyarat:** [DB-01: Fondasi Database 11 Tabel ERD, Model Eloquent & Seeder Awal](DB-01-fondasi-database-erd-dan-seeder.md) dan [US-01: Masuk Sesuai Peran (Login, Logout & Proteksi Peran)](US-01-masuk-sesuai-peran.md) harus selesai terlebih dahulu (tabel `users`, `rombels`, `rayons`, `contributions`, `collection_submissions`, middleware `isLoggedIn` & `role:guru_pj`, serta `layouts/app.blade.php`).
- **Acuan Desain:** `docs/design.md` (*Warm Editorial & Pastoral School*)
- **Acuan Arsitektur:** `docs/arsitektur-dan-struktur-folder.md` & `docs/erd_PagiBagi.md`

---

## 1. Objective

Membangun modul manajemen akun siswa dan sekretaris pada dashboard **Guru PJ** (`/guru-pj/akun`) agar hanya siswa terdaftar yang dapat masuk ke sistem **PagiBagi (Pagi Berbagi)** dan setiap rombel aktif memiliki sekretaris yang tepat, tanpa adanya pendaftaran mandiri.

**Cakupan Utama:**
- Daftar akun `siswa` dan `sekretaris` dengan pencarian (`NIS` / `Nama`), filter (`Rombel`, `Rayon`, `Peran`, `Status`), pagination standar Laravel, serta **banner peringatan** untuk rombel yang memiliki siswa aktif namun belum memiliki sekretaris aktif.
- Pembuatan akun siswa **satu per satu** (`NIS`, `Nama`, `Rombel`, `Rayon`) dengan kata sandi awal acak 8 karakter yang hanya ditampilkan sekali dan wajib diganti saat login pertama (`must_change_password = true`).
- **Impor massal via Excel (`.xlsx`)** menggunakan `phpoffice/phpspreadsheet` dengan alur unduh template (termasuk sheet referensi Rombel & Rayon), unggah + halaman pratinjau validasi menyeluruh, aturan ***all-or-nothing*** (menolak seluruh impor jika ada minimal 1 baris gagal), serta tombol **unduh sekali** daftar kata sandi awal hasil impor (`.xlsx`).
- Pengelolaan peran **Sekretaris**: menunjuk siswa aktif sebagai sekretaris rombelnya (sekretaris lama pada rombel yang sama otomatis turun menjadi `siswa`), mencabut peran sekretaris secara manual, serta *auto-demote* menjadi `siswa` apabila sekretaris dipindah rombel atau dinonaktifkan.
- Siklus hidup akun: ubah data siswa (termasuk pindah rombel satuan), **reset kata sandi** (menghasilkan kata sandi awal acak baru + `must_change_password = true`), **aktifkan/nonaktifkan satuan maupun massal**, serta ***soft delete* (`deleted_at`)** khusus untuk akun salah buat yang belum pernah memiliki riwayat setoran/infak.
- Proteksi ketat: Guru PJ **hanya** dapat melihat dan mengelola akun berperan `siswa` dan `sekretaris`; akun `guru_pj` dan `kepala_sekolah` tidak ditampilkan dan tidak dapat diubah/dihapus dari menu ini.

**Di Luar Cakupan US-02:**
- Field opsional `email` dan `phone` tidak dimasukkan pada form tambah/edit akun siswa di tiket ini (fokus 4 field inti PRD: `NIS`, `Nama`, `Rombel`, `Rayon`).
- Pindah rombel massal (*bulk move*) untuk pergantian tahun ajaran masuk cakupan **US-03**.

---

## 2. Acceptance Criteria

- [x] Tidak ada pendaftaran mandiri; pembuatan akun `siswa` dan `sekretaris` hanya dapat dilakukan oleh pengguna ber-peran `guru_pj` melalui `/guru-pj/akun`.
- [x] Daftar akun di `/guru-pj/akun` hanya menampilkan akun dengan `role IN ('siswa', 'sekretaris')` dan `deleted_at IS NULL`, dilengkapi pencarian `NIS`/`Nama`, filter `Rombel`, `Rayon`, `Peran`, `Status`, dan pagination standar Laravel.
- [x] Guru PJ **tidak dapat** melihat, mengedit, mereset kata sandi, mengubah status/peran, maupun menghapus akun ber-peran `guru_pj` atau `kepala_sekolah` (percobaan akses langsung melalui manipulasi ID URL menghasilkan `403` atau `404`).
- [x] Form tambah dan edit siswa memvalidasi 4 field wajib (`NIS`, `Nama`, `Rombel`, `Rayon`) dengan `NIS` unik di tabel `users` (termasuk terhadap baris *soft-deleted* karena constraint `UNIQUE(nis)` di MySQL).
- [x] Pembuatan akun baru (satuan maupun impor) menetapkan `role = 'siswa'`, `is_active = true`, `must_change_password = true`, dan menghasilkan kata sandi awal acak **8 karakter** tanpa karakter ambigu (`0/O/1/I/l`) yang disimpan dalam bentuk hash (`bcrypt`).
- [x] Kata sandi awal hasil pembuatan akun satuan atau reset kata sandi hanya ditampilkan **sekali** pada layar (via flash session) disertai tombol salin, dan tidak pernah disimpan dalam bentuk plaintext di database.
- [x] Fitur **Unduh Template Excel (`.xlsx`)** menyediakan kolom `nis`, `nama`, `rombel`, `tahun_ajaran`, `rayon` pada Sheet 1 beserta Sheet 2 berisi daftar referensi Rombel dan Rayon yang tersedia di database.
- [x] Fitur **Impor Excel** menampilkan halaman pratinjau seluruh baris beserta status (`Valid` / `Gagal`) dan alasan kegagalan per baris (`NIS` kosong/duplikat di DB/duplikat di file, nama kosong, rombel tidak ditemukan atau ambigu lintas tahun ajaran, rayon tidak ditemukan).
- [x] Impor Excel menerapkan kebijakan ***all-or-nothing***: apabila terdapat minimal 1 baris gagal pada pratinjau (atau saat re-validasi ketika konfirmasi), tombol simpan dinonaktifkan dan sistem tidak menyimpan satu pun baris hingga Guru PJ memperbaiki file dan mengunggah ulang.
- [x] Setelah konfirmasi impor berhasil (seluruh baris valid disimpan dalam satu `DB::transaction`), sistem menyediakan tombol **Unduh Daftar Kata Sandi Awal (`.xlsx`)** yang hanya dapat diunduh **satu kali** dari penyimpanan sesi sementara (otomatis terhapus setelah diunduh).
- [x] Penunjukan **Jadikan Sekretaris** hanya berlaku untuk akun `siswa` yang berstatus `is_active = true` dan memiliki `rombel_id`; dalam satu `DB::transaction`, sekretaris lama pada `rombel_id` yang sama otomatis kembali menjadi `siswa`.
- [x] Tersedia aksi **Cabut Sekretaris** secara manual untuk menurunkan `sekretaris` kembali menjadi `siswa`.
- [x] Apabila akun ber-peran `sekretaris` dipindahkan ke rombel lain (melalui Edit) atau dinonaktifkan (melalui toggle satuan maupun aksi massal), perannya otomatis berubah menjadi `siswa`.
- [x] Halaman `/guru-pj/akun` menampilkan **banner peringatan** yang merinci daftar rombel yang memiliki minimal 1 akun aktif (`siswa`/`sekretaris`) tetapi belum memiliki `sekretaris` aktif.
- [x] Aksi **Reset Kata Sandi** menghasilkan kata sandi awal acak baru (8 karakter), menyimpan hash-nya, menyetel `must_change_password = true`, dan menampilkannya sekali di layar.
- [x] Aksi **Nonaktifkan / Aktifkan Kembali** tersedia baik secara satuan maupun **massal** (*bulk select* checkbox); akun nonaktif (`is_active = false`) tidak dapat login (sesuai `US-01`) dan tidak muncul pada daftar siswa lembar setoran, tanpa menghapus riwayat setoran.
- [x] Aksi **Hapus (*Soft Delete*)** mengisi `deleted_at` khusus untuk akun salah buat **hanya jika** siswa belum pernah memiliki catatan pada `contributions` maupun `collection_submissions` (`submitted_by`). Jika sudah memiliki riwayat, penghapusan ditolak dengan pesan yang mengarahkan Guru PJ untuk menggunakan **Nonaktifkan**.
- [x] Seluruh tampilan blade mematuhi `docs/design.md` (latar `#FAF5EB`, tabel editorial bergaris `#DDD5C7`, kartu border `#2C343C`, badge status & peran sesuai token palet, angka NIS memakai `tabular-nums`, tanpa jQuery/Yajra DataTables).

---

## 3. Table

> **Catatan Dependensi:** Seluruh tabel berikut sudah dibuat melalui tiket [DB-01](DB-01-fondasi-database-erd-dan-seeder.md). Tiket `US-02` **tidak memerlukan penambahan migrasi atau perubahan skema tabel** apa pun.

### 3.1. Tabel `users` (Baca & Tulis Utama)

| Kolom | Tipe Data | Constraint | Penggunaan di US-02 |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | `PK`, AI | Identifier aksi edit, reset sandi, ubah peran, toggle/bulk status, soft delete |
| `name` | `varchar(255)` | `NOT NULL` | Input wajib tambah/edit/impor & target pencarian |
| `email` | `varchar(255)` | `NULLABLE`, `UNIQUE` | Tidak diisi pada form US-02 (`NULL` untuk siswa/sekretaris) |
| `nis` | `varchar(50)` | `NULLABLE`, `UNIQUE` | Input wajib & unik pada tambah/edit/impor; target pencarian |
| `nip` | `varchar(50)` | `NULLABLE`, `UNIQUE` | Tidak digunakan oleh siswa/sekretaris (`NULL`) |
| `password` | `varchar(255)` | `NOT NULL` | Diisi hash kata sandi awal acak (8 karakter) saat buat akun, impor, dan reset sandi |
| `role` | `enum` | `'siswa'`, `'sekretaris'`, `'guru_pj'`, `'kepala_sekolah'` | Scope US-02 hanya `'siswa'` & `'sekretaris'`; diubah saat tunjuk/cabut/auto-demote sekretaris |
| `phone` | `varchar(30)` | `NULLABLE` | Tidak diisi pada form US-02 |
| `rayon_id` | `bigint unsigned` | `NULLABLE`, `FK -> rayons.id` (`SET NULL`) | Input wajib tambah/edit/impor & filter daftar akun |
| `rombel_id` | `bigint unsigned` | `NULLABLE`, `FK -> rombels.id` (`SET NULL`) | Input wajib tambah/edit/impor, filter, & penentu lingkup sekretaris per rombel |
| `is_active` | `boolean` | `DEFAULT true` | Diubah lewat toggle satuan & aksi massal; akun `false` tidak bisa ditunjuk jadi sekretaris |
| `must_change_password` | `boolean` | `DEFAULT true` | Diset `true` saat akun dibuat (manual/impor) dan saat reset kata sandi |
| `deleted_at` | `timestamp` | `NULLABLE` | Diisi lewat `SoftDeletes` hanya untuk akun salah buat tanpa riwayat setoran/infak |

### 3.2. Tabel Pendukung (Baca Saja di US-02)

| Tabel | Kolom yang Dibaca | Tujuan di US-02 |
| :--- | :--- | :--- |
| `rombels` | `id`, `name`, `academic_year`, `grade_level` | Dropdown form & filter, pencocokan impor Excel (`name` + `academic_year`), sheet referensi template, serta deteksi rombel tanpa sekretaris |
| `rayons` | `id`, `name`, `code`, `mentor_name` | Dropdown form & filter, pencocokan impor Excel (`name` atau `code`), dan sheet referensi template |
| `contributions` | `user_id` | Guard *soft delete*: melarang penghapusan akun yang sudah memiliki riwayat infak (`exists()`) |
| `collection_submissions` | `submitted_by` | Guard *soft delete*: melarang penghapusan akun yang pernah membuat/mengirim setoran sebagai sekretaris (`exists()`) |

### 3.3. Definisi Deteksi "Rombel Belum Punya Sekretaris"

Karena tabel `rombels` pada `docs/erd_PagiBagi.md` tidak memiliki kolom `is_active`, rombel yang dipantau pada banner peringatan adalah rombel yang:
1. Memiliki minimal 1 akun siswa aktif (`users.role IN ('siswa', 'sekretaris')`, `users.is_active = true`, `users.deleted_at IS NULL`), **DAN**
2. Tidak memiliki akun sekretaris aktif (`users.role = 'sekretaris'`, `users.is_active = true`, `users.deleted_at IS NULL`).

---

## 4. Controller & Route

### 4.1. Pemisahan Lapisan Class (`app/`)

Sesuai konvensi `docs/arsitektur-dan-struktur-folder.md`, logika pemrosesan Excel dan pembangkitan kata sandi dipisahkan dari Controller:

| Lapisan | Class | Tanggung Jawab |
| :--- | :--- | :--- |
| **Controller** | `App\Http\Controllers\StudentAccountController` | Mengelola seluruh HTTP request CRUD akun siswa/sekretaris, filter/pagination, tunjuk/cabut sekretaris, reset sandi, aksi massal status, soft delete guard, serta orkestrasi alur impor Excel. |
| **Service** | `App\Services\Accounts\PasswordGeneratorService` | Menghasilkan kata sandi awal acak 8 karakter yang aman dan mudah dibaca (tanpa karakter ambigu `0`, `O`, `1`, `I`, `l`), minimal memuat huruf besar, huruf kecil, dan angka. |
| **Service** | `App\Services\Accounts\StudentImportService` | Membaca file `.xlsx` dengan `PhpOffice\PhpSpreadsheet\IOFactory`, memvalidasi header & seluruh baris (NIS unik di DB termasuk soft-deleted & unik internal file, pemetaan rombel + tahun ajaran, pemetaan rayon), menghasilkan ringkasan pratinjau, serta menyimpan seluruh baris secara *all-or-nothing* dalam `DB::transaction`. |
| **Export** | `App\Exports\StudentImportTemplateExport` | Menyusun workbook `.xlsx` template impor (Sheet 1 `Data Siswa`: header `nis`, `nama`, `rombel`, `tahun_ajaran`, `rayon` + 1 baris contoh; Sheet 2 `Referensi`: daftar Rombel & Rayon dari database). |
| **Export** | `App\Exports\InitialCredentialsExport` | Menyusun workbook `.xlsx` daftar kredensial sementara (`No`, `NIS`, `Nama`, `Rombel`, `Rayon`, `Kata Sandi Awal`, `Catatan`) dengan styling rapi untuk diunduh sekali setelah impor berhasil. |

### 4.2. Daftar Route (`routes/web.php`)

Seluruh rute berada di dalam grup `Route::prefix('guru-pj')->name('guru-pj.')->middleware(['isLoggedIn', 'role:guru_pj'])`. Sesuai standar `docs/arsitektur-dan-struktur-folder.md`, seluruh rute statis (`/tambah`, `/impor/*`, `/status-massal`) **WAJIB diletakkan sebelum** rute berparameter `{user}` agar tidak tertangkap sebagai parameter ID.

| HTTP | URL | Named Route | Controller@Method | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/guru-pj/akun` | `guru-pj.akun.index` | `StudentAccountController@index` | Daftar akun siswa & sekretaris (filter, cari, pagination, banner peringatan) |
| `GET` | `/guru-pj/akun/tambah` | `guru-pj.akun.create` | `StudentAccountController@create` | Form tambah akun siswa satu per satu |
| `POST` | `/guru-pj/akun` | `guru-pj.akun.store` | `StudentAccountController@store` | Simpan siswa baru + generate kata sandi awal acak |
| `GET` | `/guru-pj/akun/impor` | `guru-pj.akun.import.form` | `StudentAccountController@showImportForm` | Halaman unggah file Excel impor siswa |
| `GET` | `/guru-pj/akun/impor/template` | `guru-pj.akun.import.template` | `StudentAccountController@downloadTemplate` | Unduh template `.xlsx` + sheet referensi Rombel & Rayon |
| `POST` | `/guru-pj/akun/impor/pratinjau` | `guru-pj.akun.import.preview` | `StudentAccountController@previewImport` | Parse & validasi `.xlsx`, simpan payload pratinjau ke session, redirect ke tampilan pratinjau (PRG) |
| `GET` | `/guru-pj/akun/impor/pratinjau` | `guru-pj.akun.import.preview.show` | `StudentAccountController@showImportPreview` | Tampilkan tabel pratinjau seluruh baris (`Valid` / `Gagal` + alasan error) |
| `POST` | `/guru-pj/akun/impor/konfirmasi` | `guru-pj.akun.import.confirm` | `StudentAccountController@confirmImport` | Simpan seluruh baris valid (*all-or-nothing*) dalam `DB::transaction` |
| `GET` | `/guru-pj/akun/impor/unduh-kredensial` | `guru-pj.akun.import.credentials` | `StudentAccountController@downloadImportCredentials` | Unduh sekali file `.xlsx` daftar kata sandi awal hasil impor, lalu hapus dari session |
| `PATCH` | `/guru-pj/akun/status-massal` | `guru-pj.akun.bulk-status` | `StudentAccountController@bulkUpdateStatus` | Aktifkan / nonaktifkan banyak akun siswa sekaligus |
| `GET` | `/guru-pj/akun/{user}/edit` | `guru-pj.akun.edit` | `StudentAccountController@edit` | Form ubah data akun siswa/sekretaris |
| `PUT` | `/guru-pj/akun/{user}` | `guru-pj.akun.update` | `StudentAccountController@update` | Perbarui data akun (auto-demote jika sekretaris pindah rombel) |
| `PATCH` | `/guru-pj/akun/{user}/jadikan-sekretaris` | `guru-pj.akun.appoint-secretary` | `StudentAccountController@appointSecretary` | Tunjuk siswa aktif sebagai sekretaris rombelnya |
| `PATCH` | `/guru-pj/akun/{user}/cabut-sekretaris` | `guru-pj.akun.revoke-secretary` | `StudentAccountController@revokeSecretary` | Cabut peran sekretaris secara manual (kembali jadi `siswa`) |
| `PATCH` | `/guru-pj/akun/{user}/reset-kata-sandi` | `guru-pj.akun.reset-password` | `StudentAccountController@resetPassword` | Generate kata sandi awal baru + set `must_change_password = true` |
| `PATCH` | `/guru-pj/akun/{user}/toggle-status` | `guru-pj.akun.toggle-status` | `StudentAccountController@toggleStatus` | Aktifkan / nonaktifkan 1 akun (auto-demote jika sekretaris dinonaktifkan) |
| `DELETE` | `/guru-pj/akun/{user}` | `guru-pj.akun.destroy` | `StudentAccountController@destroy` | Soft delete akun salah buat (dengan guard riwayat setoran/infak) |

### 4.3. Aturan Validasi Input

- **`store` (Tambah Siswa Satuan):**
  - `nis`: `required|string|max:50|unique:users,nis` *(di-`trim`, memeriksa seluruh baris `users` termasuk soft-deleted)*
  - `name`: `required|string|max:255` *(di-`trim`)*
  - `rombel_id`: `required|integer|exists:rombels,id`
  - `rayon_id`: `required|integer|exists:rayons,id`
- **`update` (Edit Siswa / Sekretaris):**
  - `nis`: `required|string|max:50|unique:users,nis,{user.id}`
  - `name`: `required|string|max:255`
  - `rombel_id`: `required|integer|exists:rombels,id`
  - `rayon_id`: `required|integer|exists:rayons,id`
  - Jika `$user->role === 'sekretaris'` dan `$validated['rombel_id'] != $user->rombel_id`: set `$user->role = 'siswa'` secara otomatis dan sertakan catatan pada flash message bahwa peran sekretaris dicabut karena pindah rombel.
- **`previewImport` (Unggah File Excel):**
  - `file`: `required|file|mimes:xlsx|max:2048` (maksimal 2 MB, format `.xlsx`).
  - Batas maksimal baris data: `500` baris per unggahan (menjaga performa & waktu eksekusi request).
  - Header wajib pada baris 1 (case-insensitive, trim spasi): `nis`, `nama`, `rombel`, `rayon` (kolom `tahun_ajaran` bersifat opsional namun direkomendasikan di template).
  - Validasi per baris data:
    - `nis`: wajib, maks 50 karakter, tidak boleh duplikat dengan baris lain di file, dan tidak boleh sudah ada di tabel `users` (termasuk `deleted_at IS NOT NULL`).
    - `nama`: wajib, maks 255 karakter.
    - `rombel` (+ `tahun_ajaran`): wajib cocok dengan data di tabel `rombels` (case-insensitive). Jika `tahun_ajaran` dikosongkan dan ada lebih dari 1 rombel bernama sama di tahun ajaran berbeda, baris ditandai **Gagal** dengan pesan *"Nama rombel ditemukan di lebih dari satu tahun ajaran; isi kolom tahun_ajaran."*
    - `rayon`: wajib cocok dengan `rayons.name` atau `rayons.code` (case-insensitive).
- **`bulkUpdateStatus` (Aksi Massal Status):**
  - `action`: `required|in:activate,deactivate`
  - `user_ids`: `required|array|min:1`
  - `user_ids.*`: `integer|exists:users,id`
  - Server menyaring ulang agar hanya memproses `users` dengan `role IN ('siswa', 'sekretaris')` dan `deleted_at IS NULL`; jika ada ID di luar cakupan (mis. `guru_pj`/`kepala_sekolah`), request ditolak dengan `403`.
  - Jika `action === 'deactivate'`, setiap akun `sekretaris` dalam daftar otomatis diubah `role = 'siswa'` bersamaan dengan `is_active = false` dalam `DB::transaction`.

---

## 5. View (Blade)

Seluruh halaman menggunakan master layout `resources/views/layouts/app.blade.php` dan mematuhi **Design System `docs/design.md`** (*Warm Editorial & Pastoral School*, Tailwind v4 + Vite, tanpa jQuery/DataTables):

| File Blade | Elemen & Panduan Visual (`docs/design.md`) |
| :--- | :--- |
| `resources/views/guru-pj/akun/index.blade.php` | Header seksi dengan eyebrow terracotta `MANAJEMEN AKUN`, judul H2 *"Daftar Akun Siswa & Sekretaris"*, tombol aksi utama pill Terracotta (`#E87B5A`) *"Tambah Siswa"* & tombol sekunder putih border `#2C343C` *"Impor Excel"*.<br/>Di bawah header: **Banner Peringatan Soft Coral (`#FCEAE3` border `#F2C2B0`)** bila ada rombel yang memiliki siswa aktif tetapi belum punya sekretaris.<br/>Jika baru membuat akun, mereset sandi, atau menyelesaikan impor: tampilkan **Kartu Kredensial Sekali Tampil** (`partials/credential-banner.blade.php`).<br/>Baris filter (pencarian `NIS/Nama`, dropdown `Rombel`, `Rayon`, `Peran`, `Status`) + toolbar aksi massal (*Aktifkan Terpilih* / *Nonaktifkan Terpilih*) yang muncul saat minimal 1 checkbox dipilih.<br/>**Tabel Editorial** bergaris horizontal `#DDD5C7` (tanpa kartu per baris) dengan kolom: Checkbox, `NIS` (`tabular-nums`), `Nama Siswa`, `Rombel & Rayon`, `Peran` (badge Soft Sky Blue `#E7F1FC` untuk `Sekretaris`, Warm Sand `#EFE8D8` untuk `Siswa`), `Status` (badge Soft Sage `#EDF3E4` untuk `Aktif`, Warm Sand `#EFE8D8` untuk `Nonaktif` + indikator kecil *"Belum ganti sandi"* bila `must_change_password = true`), dan menu `Aksi` (Edit, Jadikan/Cabut Sekretaris, Reset Sandi, Aktifkan/Nonaktifkan, Hapus). Ditutup pagination Laravel standar. |
| `resources/views/guru-pj/akun/partials/credential-banner.blade.php` | Kartu bergaya *Tactile Notebook* (`#FFFFFF`, border `1.5px solid #2C343C`, `rounded-xl`, `shadow-[0_3px_0_#2C343C]`):<br/>- **Mode Satuan / Reset Sandi:** Menampilkan `Nama`, `NIS`, dan `Kata Sandi Awal` (font monospace `tabular-nums`) beserta tombol *"Salin Kredensial"* (Clipboard API vanilla JS) dan peringatan *"Kata sandi ini hanya ditampilkan sekali. Bagikan ke siswa karena mereka wajib menggantinya saat login pertama."*<br/>- **Mode Pasca-Impor:** Menampilkan jumlah akun berhasil dibuat + tombol pill Charcoal Navy (`#232F3A`) **"Unduh Daftar Kata Sandi Awal (.xlsx)"** beserta catatan bahwa file hanya dapat diunduh satu kali. |
| `resources/views/guru-pj/akun/create.blade.php` | Kartu form (`#FFFFFF`, border `#2C343C`, `rounded-xl`, `max-w-2xl`) di atas latar `#FAF5EB` dengan 4 input wajib (`NIS`, `Nama Lengkap`, `Rombel`, `Rayon`), informasi bahwa kata sandi awal acak akan dibuat otomatis oleh sistem, tombol pill Terracotta *"Simpan Akun Siswa"*, dan tautan batal ke daftar akun. |
| `resources/views/guru-pj/akun/edit.blade.php` | Form serupa `create.blade.php` yang terisi data akun saat ini. Jika akun sedang ber-peran `sekretaris`, tampilkan info badge Soft Sky Blue (`#E7F1FC`) yang menjelaskan *"Mengubah rombel akun ini akan otomatis mencabut peran sekretarisnya."* |
| `resources/views/guru-pj/akun/import.blade.php` | Halaman unggah `.xlsx` berisi: (1) Kartu panduan format kolom (`nis`, `nama`, `rombel`, `tahun_ajaran`, `rayon`) & aturan *all-or-nothing*, (2) Tombol pill sekunder **"Unduh Template Excel (.xlsx)"** yang menyertakan sheet referensi Rombel & Rayon, (3) Input unggah file `.xlsx` (maks. 2 MB / 500 baris) dan tombol pill Terracotta *"Unggah & Pratinjau"*. |
| `resources/views/guru-pj/akun/import-preview.blade.php` | Ringkasan angka pratinjau (`Total Baris`, `Valid` bertint Soft Sage, `Gagal` bertint Soft Coral) dengan `tabular-nums`.<br/>Jika `Gagal > 0`: tampilkan banner error Soft Coral (*"Impor tidak dapat dilanjutkan karena masih ada baris bermasalah. Perbaiki file Excel lalu unggah ulang."*), tombol *"Konfirmasi & Simpan Impor"* dinonaktifkan (`disabled`), dan tampilkan tombol *"Unggah Ulang File"*.<br/>Jika `Gagal == 0` dan `Valid > 0`: tampilkan tombol pill Terracotta *"Konfirmasi & Simpan {N} Akun Siswa"*.<br/>Tabel editorial pratinjau menampilkan nomor baris Excel, `NIS`, `Nama`, `Rombel`, `Rayon`, `Status`, dan kolom `Keterangan / Alasan Error` (baris bermasalah ditonjolkan dengan latar Soft Coral lembut `#FCEAE3/50`). |

---

## 6. Flow

```mermaid
flowchart TD
    A["Guru PJ buka /guru-pj/akun"] --> B["Cek rombel aktif tanpa sekretaris dan tampilkan daftar akun"]
    B --> C{"Pilih aksi manajemen akun"}

    C -- "Tambah satuan" --> D1["Isi NIS, Nama, Rombel, Rayon"]
    D1 --> D2["Validasi NIS unik di users"]
    D2 --> D3["Generate password acak 8 karakter + hash + must_change_password = true"]
    D3 --> D4["Tampilkan password awal sekali di banner"]

    C -- "Impor Excel" --> E1["Unduh template .xlsx opsional lalu unggah file .xlsx"]
    E1 --> E2["StudentImportService parse dan validasi semua baris"]
    E2 --> E3["Tampilkan halaman pratinjau baris valid dan gagal"]
    E3 --> E4{"Ada minimal 1 baris gagal?"}
    E4 -- "Ya (All-or-Nothing)" --> E5["Tolak simpan; Guru PJ perbaiki file dan unggah ulang"]
    E4 -- "Tidak (Semua valid)" --> E6["Konfirmasi impor: re-validasi + simpan DB::transaction + buat password acak"]
    E6 --> E7["Simpan kredensial sementara di session untuk 1x unduh .xlsx"]

    C -- "Kelola Sekretaris" --> F1{"Tunjuk atau Cabut?"}
    F1 -- "Tunjuk sekretaris" --> F2["Validasi akun siswa aktif; DB::transaction: sekretaris lama rombel tsb jadi siswa, target jadi sekretaris"]
    F1 -- "Cabut sekretaris" --> F3["Ubah peran sekretaris menjadi siswa"]

    C -- "Edit / Pindah Rombel" --> G1["Validasi data baru; jika sekretaris pindah rombel -> otomatis jadi siswa"]

    C -- "Reset Sandi" --> H1["Generate password acak baru + hash + must_change_password = true; tampilkan sekali"]

    C -- "Toggle / Bulk Status" --> I1["Ubah is_active satuan atau massal; jika sekretaris dinonaktifkan -> otomatis jadi siswa"]

    C -- "Hapus (Soft Delete)" --> J1{"Punya riwayat contributions atau collection_submissions?"}
    J1 -- "Ya" --> J2["Tolak hapus; arahkan ke Nonaktifkan"]
    J1 -- "Tidak" --> J3["Set role = siswa jika sekretaris, lalu Soft Delete deleted_at"]
```

---

## 7. Code / Example

### 7.1. Definisi Route Grup Guru PJ (`routes/web.php`)

```php
Route::prefix('guru-pj')
    ->name('guru-pj.')
    ->middleware(['isLoggedIn', 'role:guru_pj'])
    ->group(function () {
        // Rute statis WAJIB sebelum parameter {user}
        Route::get('akun', [StudentAccountController::class, 'index'])->name('akun.index');
        Route::get('akun/tambah', [StudentAccountController::class, 'create'])->name('akun.create');
        Route::post('akun', [StudentAccountController::class, 'store'])->name('akun.store');

        Route::get('akun/impor', [StudentAccountController::class, 'showImportForm'])->name('akun.import.form');
        Route::get('akun/impor/template', [StudentAccountController::class, 'downloadTemplate'])->name('akun.import.template');
        Route::post('akun/impor/pratinjau', [StudentAccountController::class, 'previewImport'])->name('akun.import.preview');
        Route::get('akun/impor/pratinjau', [StudentAccountController::class, 'showImportPreview'])->name('akun.import.preview.show');
        Route::post('akun/impor/konfirmasi', [StudentAccountController::class, 'confirmImport'])->name('akun.import.confirm');
        Route::get('akun/impor/unduh-kredensial', [StudentAccountController::class, 'downloadImportCredentials'])->name('akun.import.credentials');

        Route::patch('akun/status-massal', [StudentAccountController::class, 'bulkUpdateStatus'])->name('akun.bulk-status');

        Route::get('akun/{user}/edit', [StudentAccountController::class, 'edit'])->name('akun.edit');
        Route::put('akun/{user}', [StudentAccountController::class, 'update'])->name('akun.update');
        Route::patch('akun/{user}/jadikan-sekretaris', [StudentAccountController::class, 'appointSecretary'])->name('akun.appoint-secretary');
        Route::patch('akun/{user}/cabut-sekretaris', [StudentAccountController::class, 'revokeSecretary'])->name('akun.revoke-secretary');
        Route::patch('akun/{user}/reset-kata-sandi', [StudentAccountController::class, 'resetPassword'])->name('akun.reset-password');
        Route::patch('akun/{user}/toggle-status', [StudentAccountController::class, 'toggleStatus'])->name('akun.toggle-status');
        Route::delete('akun/{user}', [StudentAccountController::class, 'destroy'])->name('akun.destroy');
    });
```

### 7.2. Pembangkit Kata Sandi Awal Aman (`app/Services/Accounts/PasswordGeneratorService.php`)

```php
<?php

namespace App\Services\Accounts;

class PasswordGeneratorService
{
    // Tanpa karakter ambigu: 0, O, 1, I, l
    private const UPPER = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    private const LOWER = 'abcdefghjkmnpqrstuvwxyz';
    private const DIGITS = '23456789';

    public function generate(int $length = 8): string
    {
        $pool = self::UPPER . self::LOWER . self::DIGITS;
        $chars = [
            self::UPPER[random_int(0, strlen(self::UPPER) - 1)],
            self::LOWER[random_int(0, strlen(self::LOWER) - 1)],
            self::DIGITS[random_int(0, strlen(self::DIGITS) - 1)],
        ];

        for ($i = count($chars); $i < $length; $i++) {
            $chars[] = $pool[random_int(0, strlen($pool) - 1)];
        }

        // Fisher-Yates shuffle berbasis random_int (cryptographically secure)
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }
}
```

### 7.3. Guard Cakupan Akun, Penunjukan Sekretaris & Guard Soft Delete (`StudentAccountController.php`)

```php
private function ensureManageableStudent(User $user): void
{
    if (! in_array($user->role, ['siswa', 'sekretaris'], true)) {
        abort(403, 'Guru PJ hanya dapat mengelola akun berperan siswa dan sekretaris.');
    }
}

public function appointSecretary(User $user): RedirectResponse
{
    $this->ensureManageableStudent($user);

    if (! $user->is_active) {
        return back()->with('error', 'Akun siswa nonaktif tidak dapat ditunjuk sebagai sekretaris.');
    }

    if (! $user->rombel_id) {
        return back()->with('error', 'Siswa harus terdaftar pada suatu rombel sebelum ditunjuk sebagai sekretaris.');
    }

    DB::transaction(function () use ($user): void {
        User::where('rombel_id', $user->rombel_id)
            ->where('role', 'sekretaris')
            ->where('id', '!=', $user->id)
            ->update(['role' => 'siswa']);

        $user->update(['role' => 'sekretaris']);
    });

    return back()->with('success', "{$user->name} berhasil ditunjuk sebagai sekretaris rombel.");
}

public function destroy(User $user): RedirectResponse
{
    $this->ensureManageableStudent($user);

    $hasHistory = $user->contributions()->exists()
        || $user->submittedCollections()->exists();

    if ($hasHistory) {
        return back()->with(
            'error',
            'Akun yang sudah memiliki riwayat infak atau setoran tidak dapat dihapus. Gunakan fitur Nonaktifkan.'
        );
    }

    DB::transaction(function () use ($user): void {
        if ($user->role === 'sekretaris') {
            $user->update(['role' => 'siswa']);
        }

        $user->delete(); // Soft delete (mengisi deleted_at)
    });

    return redirect()->route('guru-pj.akun.index')
        ->with('success', "Akun {$user->name} berhasil dihapus (soft delete).");
}
```

### 7.4. Query Banner Peringatan Rombel Tanpa Sekretaris

```php
$rombelsWithoutSecretary = Rombel::query()
    ->whereHas('users', function ($query): void {
        $query->whereIn('role', ['siswa', 'sekretaris'])
            ->where('is_active', true);
    })
    ->whereDoesntHave('users', function ($query): void {
        $query->where('role', 'sekretaris')
            ->where('is_active', true);
    })
    ->orderBy('academic_year', 'desc')
    ->orderBy('name')
    ->get();
```

---

## 8. Edge Cases

| Skenario Edge Case | Perilaku Sistem yang Diharapkan |
| :--- | :--- |
| Guru PJ memanipulasi URL (mis. `/guru-pj/akun/{id_kepsek}/edit` atau mengirim ID `guru_pj`/`kepala_sekolah` pada `bulk-status`) | `ensureManageableStudent()` / pemeriksaan scope menolak request dengan **HTTP 403**; akun `guru_pj` dan `kepala_sekolah` tidak pernah tersentuh. |
| NIS yang dimasukkan sudah dipakai oleh akun yang sebelumnya di-*soft delete* (`deleted_at IS NOT NULL`) | Validasi `unique:users,nis` tetap menolak dengan pesan spesifik (*"NIS sudah terdaftar di sistem, termasuk pada arsip akun terhapus."*), mencegah `QueryException` duplicate entry dari indeks `UNIQUE(nis)` MySQL. |
| Di dalam file Excel impor terdapat 2 baris dengan `NIS` yang sama (meski belum ada di DB) | `StudentImportService` menandai baris duplikat sebagai **Gagal** pada pratinjau dengan keterangan nomor baris pembanding, dan kebijakan *all-or-nothing* memblokir penyimpanan. |
| File impor berisi nama rombel yang muncul di 2 tahun ajaran berbeda (mis. `PPLG XI-1` di `2025/2026` dan `2026/2027`) tanpa mengisi kolom `tahun_ajaran` | Baris ditandai **Gagal** dengan pesan meminta pengisian kolom `tahun_ajaran` agar penempatan rombel tidak salah sasaran. |
| *Race condition*: antara tahap pratinjau valid dan klik Konfirmasi Impor, ada NIS sama yang baru dibuat di tab lain | `confirmImport()` menjalankan ulang pemeriksaan keunikan NIS dan eksistensi Rombel/Rayon di dalam `DB::transaction`; bila ada konflik, seluruh transaksi dibatalkan (*all-or-nothing*) dan Guru PJ dikembalikan dengan pesan error jelas. |
| Guru PJ menembak langsung endpoint `POST /guru-pj/akun/impor/konfirmasi` ketika pratinjau masih memiliki baris gagal atau sesi pratinjau kosong | Ditolak secara server-side dengan redirect ke halaman impor + flash error; tombol UI yang `disabled` tidak menjadi satu-satunya pengaman. |
| File unggahan impor bukan `.xlsx`, berukuran > 2 MB, kosong (0 baris data), melebihi 500 baris, atau nama header tidak sesuai template | Ditolak pada tahap validasi unggah dengan pesan error berbahasa Indonesia yang jelas. |
| Guru PJ mencoba menunjuk siswa **nonaktif** (`is_active = false`) sebagai sekretaris | Ditolak dengan pesan error *"Akun siswa nonaktif tidak dapat ditunjuk sebagai sekretaris."* |
| Siswa yang sedang menjabat `sekretaris` dipindahkan rombelnya melalui Edit, dinonaktifkan satuan, atau ikut terpilih pada **Nonaktifkan Massal** | Perannya otomatis turun menjadi `siswa` (dalam `DB::transaction`); rombel lamanya langsung muncul pada banner peringatan *"Rombel belum memiliki sekretaris"* bila masih memiliki siswa aktif lain. |
| Guru PJ menekan **Hapus (*Soft Delete*)** pada siswa yang pernah tercatat di `contributions` atau pernah mengirim `collection_submissions` | Ditolak dengan pesan jelas agar Guru PJ memakai aksi **Nonaktifkan**; riwayat keuangan tetap utuh 100%. |
| Guru PJ mengunduh file daftar kata sandi awal hasil impor untuk kedua kalinya atau setelah sesi berakhir | Data kredensial sementara langsung dihapus (`session()->pull(...)`) setelah unduhan pertama berhasil, sehingga permintaan ulang mengembalikan redirect dengan pesan bahwa daftar kata sandi awal sudah tidak tersedia (gunakan fitur **Reset Kata Sandi** bila diperlukan). |
| Siswa dinonaktifkan saat sedang login di browser lain | Sesuai mekanisme `IsLoggedIn` di `US-01`, request berikutnya dari siswa tersebut otomatis di-logout dan diarahkan ke `/login` dengan pesan akun dinonaktifkan. |
| Guru PJ melakukan reset kata sandi untuk siswa yang sudah pernah mengganti kata sandi sebelumnya | Kata sandi lama langsung diganti hash baru dan `must_change_password` dikembalikan menjadi `true`, sehingga siswa wajib mengganti sandi lagi saat login berikutnya. |

---

## 9. Testing

Pengujian otomatis ditulis menggunakan PHPUnit dengan `RefreshDatabase`:

### 9.1. `tests/Feature/GuruPj/StudentAccountManagementTest.php`
- [x] **Otorisasi peran:** Hanya `guru_pj` yang bisa mengakses seluruh rute `/guru-pj/akun*`; peran `siswa`, `sekretaris`, dan `kepala_sekolah` mendapat `403`.
- [x] **Daftar, cari, filter & pagination:** Daftar hanya menampilkan `siswa` & `sekretaris` (tidak pernah menampilkan `guru_pj`, `kepala_sekolah`, maupun akun *soft-deleted*); filter `rombel_id`, `rayon_id`, `role`, `is_active`, serta pencarian `NIS`/`Nama` bekerja akurat.
- [x] **Tambah siswa satuan:** Berhasil membuat akun dengan `role = 'siswa'`, `is_active = true`, `must_change_password = true`, password ter-hash (cocok dengan password awal 8 karakter pada flash session, bukan plaintext di DB).
- [x] **Validasi NIS unik:** Gagal jika `NIS` sudah ada di akun aktif, akun nonaktif, maupun akun *soft-deleted*.
- [x] **Edit siswa & proteksi akun non-siswa:** Berhasil mengubah `NIS`, `Nama`, `Rombel`, `Rayon`; mencoba edit/reset/toggle/delete akun `guru_pj` atau `kepala_sekolah` menghasilkan `403`.
- [x] **Reset kata sandi:** Hash berubah, kata sandi awal baru muncul sekali di flash session, `must_change_password` menjadi `true`, dan siswa dapat login dengan sandi baru lalu dicegat ke `/ganti-kata-sandi`.
- [x] **Toggle status satuan & aksi massal:** Menonaktifkan dan mengaktifkan kembali 1 atau banyak siswa bekerja; mengirim ID `kepala_sekolah` pada bulk action ditolak `403`.
- [x] **Soft delete guard:** Akun tanpa riwayat berhasil di-*soft delete* (`deleted_at != null`); akun yang memiliki `Contribution` atau `CollectionSubmission` ditolak hapus dan tetap utuh di DB.

### 9.2. `tests/Feature/GuruPj/StudentSecretaryRoleTest.php`
- [x] **Tunjuk sekretaris:** Siswa aktif berubah menjadi `sekretaris`, dan sekretaris lama pada `rombel_id` yang sama otomatis turun menjadi `siswa` (sekretaris di rombel lain tidak terpengaruh).
- [x] **Tolak tunjuk siswa nonaktif:** Siswa dengan `is_active = false` tidak dapat ditunjuk menjadi sekretaris.
- [x] **Cabut sekretaris manual:** Sekretaris berubah menjadi `siswa`.
- [x] **Auto-demote saat pindah rombel:** Mengubah `rombel_id` milik sekretaris otomatis mengubah `role` menjadi `siswa`.
- [x] **Auto-demote saat nonaktifkan (satuan & massal):** Menonaktifkan sekretaris otomatis mengubah `role` menjadi `siswa`.
- [x] **Banner peringatan rombel tanpa sekretaris:** Rombel yang memiliki siswa aktif tanpa sekretaris muncul di view data `rombelsWithoutSecretary`, dan hilang begitu sekretaris ditunjuk.

### 9.3. `tests/Feature/GuruPj/StudentImportTest.php`
- [x] **Unduh template Excel:** Endpoint mengembalikan file `.xlsx` valid (`200 OK`) berisi 2 sheet (`Data Siswa` dan `Referensi`).
- [x] **Pratinjau & All-or-Nothing (ada baris gagal):** Mengunggah `.xlsx` dengan 2 baris valid + 1 baris gagal (NIS duplikat / rombel tidak ditemukan / duplikat internal file) menampilkan pratinjau error lengkap; pemanggilan endpoint `confirm` ditolak dan **0 baris** tersimpan di tabel `users`.
- [x] **Pratinjau & Konfirmasi sukses:** Mengunggah `.xlsx` yang seluruh barisnya valid lalu klik konfirmasi menyimpan seluruh siswa dalam transaksi dengan `role = 'siswa'`, `is_active = true`, `must_change_password = true`, dan hash password valid.
- [x] **One-time download kredensial:** Endpoint `downloadImportCredentials` mengembalikan file `.xlsx` berisi daftar NIS & kata sandi awal yang cocok dengan hash di DB pada permintaan pertama, dan menolak/redirect pada permintaan kedua (sudah dihapus dari session).
- [x] **Validasi file & batas ukuran/header:** Menolak file non-`.xlsx`, file kosong, atau header tidak sesuai.

### 9.4. Verifikasi Build & Gaya Kode
- [x] `php artisan test` lulus 100% (**45 passed, 377 assertions**).
- [x] `npm run build` & `vendor/bin/pint --test` lulus tanpa error.

---

## 10. Deployment

1. Pastikan tiket prasyarat **`DB-01`** dan **`US-01`** telah terpasang dan migrasi berjalan di MySQL.
2. Pasang paket **`phpoffice/phpspreadsheet`** (kompatibel PHP 8.3 & Laravel 13) melalui Composer:
   ```bash
   composer require phpoffice/phpspreadsheet
   ```
3. Pastikan ekstensi PHP yang dibutuhkan `PhpSpreadsheet` aktif di server (`ext-zip`, `ext-xml`, `ext-gd` atau `ext-mbstring`).
4. Build aset frontend jika ada penyesuaian utilitas Tailwind:
   ```bash
   npm run build
   ```
5. Jalankan seluruh test suite terkait manajemen akun dan bersihkan cache aplikasi:
   ```bash
   php artisan test --filter=Student
   php artisan optimize:clear
   ```

---

## 11. Changelog & Catatan

- **2026-11-26 — Pembuatan Tiket Lokal & Sinkronisasi ke Notion (`Not started`):**
  - Tiket `US-02` dibuat secara lokal di `docs/tickets/US-02-manajemen-akun-siswa-dan-sekretaris.md` dan telah disinkronkan ke Project Board Notion **PagiBagi** ([US-02: Membuat dan Mengelola Akun Siswa dan Sekretaris](https://app.notion.com/p/424269c75b5281a29473d9a86cf3d8df)).
  - Seluruh keputusan desain & cakupan yang telah dikonfirmasi langsung bersama user:
    1. **Kata sandi awal & reset:** Acak oleh sistem (8 karakter tanpa karakter ambigu), tampil sekali di layar + tombol unduh 1x daftar kredensial `.xlsx` hasil impor, selalu menyetel `must_change_password = true`.
    2. **Impor Excel:** Kebijakan ***all-or-nothing*** (menolak seluruh impor bila ada minimal 1 baris gagal) dilengkapi unduh template `.xlsx` + sheet referensi Rombel & Rayon.
    3. **Aturan Sekretaris:** Otomatis turun menjadi `siswa` saat pindah rombel atau dinonaktifkan (satuan/massal), tersedia tombol cabut sekretaris manual, dan banner peringatan untuk rombel yang memiliki siswa aktif namun belum punya sekretaris.
    4. **Cakupan tambahan US-02:** Memasukkan *soft delete* terbatas untuk akun salah buat (tanpa riwayat setoran/infak) dan aksi massal aktifkan/nonaktifkan; mengecualikan field `email`/`phone` (fokus 4 field inti PRD) serta menempatkan pindah rombel massal di `US-03`.
    5. **Pilihan teknis:** Menggunakan tabel Blade editorial + pagination/filter standar Laravel sesuai `docs/design.md` (tanpa jQuery/Yajra DataTables) dan `phpoffice/phpspreadsheet` langsung untuk pemrosesan `.xlsx` demi kompatibilitas penuh dengan Laravel 13.
- **2026-11-29 — Implementasi Penuh & Penyelesaian Tiket (`Done`):**
  - Memasang `phpoffice/phpspreadsheet` (`^5.12`) di `composer.json`.
  - Membangun `PasswordGeneratorService`, `StudentImportService`, `StudentImportTemplateExport`, `InitialCredentialsExport`, `StudentAccountController`, dan 17 rute `/guru-pj/akun*` di `routes/web.php` (serta menautkan menu `Kelola Akun` pada dashboard Guru PJ).
  - Membangun 6 Blade view di `resources/views/guru-pj/akun/` (`index`, `create`, `edit`, `import`, `import-preview`, dan `partials/credential-banner`) sesuai `docs/design.md`.
  - Menulis dan meluluskan 3 suite feature test (`StudentAccountManagementTest`, `StudentSecretaryRoleTest`, `StudentImportTest`) dengan total keseluruhan **45 passed (377 assertions)**, `npm run build` sukses, dan `vendor/bin/pint --test` lulus. Status diperbarui menjadi `Done`.

---

## 12. Definition of Done

- [x] Prasyarat `DB-01` dan `US-01` sudah selesai dan berjalan normal.
- [x] Paket `phpoffice/phpspreadsheet` terpasang di `composer.json`.
- [x] `StudentAccountController`, `PasswordGeneratorService`, `StudentImportService`, `StudentImportTemplateExport`, dan `InitialCredentialsExport` selesai diimplementasi sesuai spesifikasi.
- [x] Seluruh route `/guru-pj/akun*` terdaftar di `routes/web.php` dengan urutan rute statis sebelum parameter `{user}` dan dilindungi `middleware(['isLoggedIn', 'role:guru_pj'])`.
- [x] Seluruh Blade view di `resources/views/guru-pj/akun/` selesai dibangun mengikuti 100% aturan visual `docs/design.md`.
- [x] Seluruh automated test (`StudentAccountManagementTest`, `StudentSecretaryRoleTest`, `StudentImportTest`) lulus 100% (`php artisan test`: 45 passed, 377 assertions).
- [x] Build frontend (`npm run build`) dan cek gaya kode (`vendor/bin/pint --test`) lulus tanpa error.
- [x] Dokumentasi tiket di Notion dan file lokal `docs/tickets/US-02-manajemen-akun-siswa-dan-sekretaris.md` diperbarui sesuai implementasi aktual dan status diubah menjadi `Done` (`Start value: 100`, `End value: 100`).
