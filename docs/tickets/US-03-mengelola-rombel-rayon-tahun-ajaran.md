# US-03: Mengelola Rombel, Rayon, dan Tahun Ajaran

- **Kode User Story:** `US-03` (PRD Bagian E — Stories 1.c, Prioritas PRD: **Should**)
- **Status:** `Done`
- **Priority:** `Medium`
- **Progress:** `Start value: 100` / `End value: 100`
- **Notion Ticket:** [US-03: Mengelola Rombel, Rayon, dan Tahun Ajaran](https://app.notion.com/p/424269c75b52819ca80cc5efb8f0312c)
- **Dependensi / Prasyarat:** [DB-01: Fondasi Database 11 Tabel ERD, Model Eloquent & Seeder Awal](DB-01-fondasi-database-erd-dan-seeder.md) (dengan `rombels.is_active`), [US-01: Masuk Sesuai Peran (Login, Logout & Proteksi Peran)](US-01-masuk-sesuai-peran.md), serta [US-02: Membuat dan Mengelola Akun Siswa dan Sekretaris](US-02-manajemen-akun-siswa-dan-sekretaris.md).
- **Acuan Desain:** `docs/design.md` (*Warm Editorial & Pastoral School*)
- **Acuan Arsitektur:** `docs/arsitektur-dan-struktur-folder.md` & `docs/erd_PagiBagi.md`

---

## 1. Objective

Membangun modul pengelolaan **Data Master Rombel, Rayon, dan Pergantian Tahun Ajaran** pada dashboard **Guru PJ** agar Guru PJ dapat membuat rombel baru tiap tahun ajaran, mengelola daftar rayon beserta nama pembinanya, memindahkan siswa ke rombel baru secara massal, serta menonaktifkan rombel tahun ajaran lama tanpa merusak riwayat setoran historis.

**Cakupan Utama:**
- Menyediakan CRUD **Rombel** (`/guru-pj/rombel`) dengan kolom `name`, `academic_year`, `grade_level` (`10`/`11`/`12`), dan `is_active` serta validasi unik komposit `(name, academic_year)`.
- Menyediakan aksi **Aktifkan / Nonaktifkan Rombel (`is_active`)** agar rombel tahun ajaran lama tidak lagi muncul sebagai pilihan kelas baru/lembar setoran aktif, namun tetap tersimpan utuh untuk arsip `collection_submissions`.
- Menyediakan halaman **Pindah Rombel Massal** (`/guru-pj/rombel/pindah-massal`) bagi siswa aktif terpilih (mengikuti aturan `US-02`: akun ber-peran `sekretaris` yang dipindah rombelnya otomatis turun kembali menjadi `siswa`).
- Menyediakan CRUD **Rayon** (`/guru-pj/rayon`) dengan kolom `name`, `code` (unik), dan `mentor_name` (nama pembina rayon).
- Melarang penghapusan keras (*delete*) apabila rombel atau rayon masih dipakai oleh data `users` atau `collection_submissions`.

**Di Luar Cakupan US-03:**
- Pembuatan akun siswa, reset kata sandi, dan penunjukan sekretaris per rombel (sudah dicakup di [US-02: Membuat dan Mengelola Akun Siswa dan Sekretaris](US-02-manajemen-akun-siswa-dan-sekretaris.md)).

---

## 2. Acceptance Criteria

- [x] Seluruh rute `/guru-pj/rombel*` dan `/guru-pj/rayon*` hanya dapat diakses oleh `guru_pj` (`middleware(['isLoggedIn', 'role:guru_pj'])`); peran lain menerima **HTTP 403**.
- [x] Pembuatan dan pengubahan **Rombel** memvalidasi keunikan gabungan `(name, academic_year)`; nama rombel yang sama pada tahun ajaran berbeda diizinkan (mis. `PPLG XI-1` di `2026/2027` dan `2027/2028`), sedangkan duplikat pada tahun ajaran sama ditolak (`422`).
- [x] Daftar Rombel mendukung filter berdasarkan `academic_year`, `grade_level`, dan status `is_active`, menampilkan jumlah siswa aktif serta status sekretaris masing-masing rombel.
- [x] **Penonaktifan Rombel (`is_active = false`):** ditolak bila masih terdapat siswa aktif (`users.is_active = true && deleted_at IS NULL`) di rombel tersebut, dengan pesan yang mengarahkan Guru PJ untuk memindahkan siswa atau menonaktifkan siswa lulus terlebih dahulu. Rombel nonaktif tetap tersimpan dan tetap terbaca di riwayat setoran lama.
- [x] Fitur **Pindah Rombel Massal** (`/guru-pj/rombel/pindah-massal`) hanya mengizinkan target rombel yang berstatus `is_active = true`, memperbarui `users.rombel_id` siswa terpilih dalam satu `DB::transaction`, dan otomatis mengubah `role = 'sekretaris'` menjadi `'siswa'` bagi akun sekretaris yang ikut dipindahkan.
- [x] Pembuatan dan pengubahan **Rayon** memvalidasi keunikan `code` (uppercase/trimmed), beserta `name` dan `mentor_name`.
- [x] Penghapusan (`DELETE`) pada Rombel maupun Rayon **ditolak keras** apabila masih direferensikan oleh `users` (termasuk akun nonaktif/soft-deleted) atau `collection_submissions`.
- [x] Seluruh tampilan mematuhi `docs/design.md` (latar `#FAF5EB`, kartu *Tactile Notebook* border `#2C343C`, tabel editorial Yajra DataTables `.pb-dt-wrapper` bergaris `#DDD5C7`, badge Soft Sage / Warm Sand, `tabular-nums`).

---

## 3. Table

> **Catatan Sinkronisasi:** Kolom `rombels.is_active` (`boolean`, default `true`) telah disinkronkan pada `docs/erd_PagiBagi.md` dan [DB-01](DB-01-fondasi-database-erd-dan-seeder.md) agar penonaktifan rombel tahun ajaran lama berjalan eksplisit sesuai kebutuhan `US-03`.

| Tabel | Akses | Kolom yang Dibaca / Diubah di US-03 |
| :--- | :--- | :--- |
| `rombels` | Baca & Tulis | Insert/Update/Delete `name`, `academic_year`, `grade_level`, `is_active` |
| `rayons` | Baca & Tulis | Insert/Update/Delete `name`, `code`, `mentor_name` |
| `users` | Baca & Tulis | Filter siswa per rombel/rayon; update massal `rombel_id` & auto-demote `role` (`sekretaris` → `siswa`) saat pindah rombel; guard hapus |
| `collection_submissions` | Baca | Guard penghapusan rombel agar riwayat setoran historis tidak pernah putus |

---

## 4. Controller & Route

### 4.1. Pemisahan Lapisan Class (`app/`)

| Lapisan | Class | Tanggung Jawab |
| :--- | :--- | :--- |
| **Controller** | `App\Http\Controllers\RombelController` | Menangani CRUD rombel, toggle `is_active`, serta form & eksekusi pindah rombel massal. |
| **Controller** | `App\Http\Controllers\RayonController` | Menangani CRUD rayon dan validasi guard penghapusan. |
| **Service** | `App\Services\MasterData\AcademicTransitionService` | Mengeksekusi pemindahan siswa massal dalam `DB::transaction`, menurunkan peran sekretaris lama secara otomatis, dan memeriksa kelayakan penonaktifan rombel. |

### 4.2. Daftar Route (`routes/web.php`)

Di dalam grup `Route::prefix('guru-pj')->name('guru-pj.')->middleware(['isLoggedIn', 'role:guru_pj'])` *(rute statis `/pindah-massal` wajib diletakkan **sebelum** parameter `{rombel}`)*:

| HTTP | URL | Named Route | Controller@Method | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/guru-pj/rombel` | `guru-pj.rombel.index` | `RombelController@index` | Daftar rombel + filter tahun ajaran & status |
| `GET` | `/guru-pj/rombel/pindah-massal` | `guru-pj.rombel.bulk-move.form` | `RombelController@bulkMoveForm` | Halaman pilih siswa & rombel tujuan pindah massal |
| `POST` | `/guru-pj/rombel/pindah-massal` | `guru-pj.rombel.bulk-move` | `RombelController@bulkMove` | Eksekusi pindah rombel massal dalam transaksi |
| `POST` | `/guru-pj/rombel` | `guru-pj.rombel.store` | `RombelController@store` | Tambah rombel baru |
| `PUT` | `/guru-pj/rombel/{rombel}` | `guru-pj.rombel.update` | `RombelController@update` | Perbarui data rombel |
| `PATCH` | `/guru-pj/rombel/{rombel}/status` | `guru-pj.rombel.toggle-status` | `RombelController@toggleStatus` | Aktifkan / nonaktifkan rombel tahun ajaran lama |
| `DELETE` | `/guru-pj/rombel/{rombel}` | `guru-pj.rombel.destroy` | `RombelController@destroy` | Hapus rombel (hanya bila benar-benar belum pernah dipakai) |
| `GET` | `/guru-pj/rayon` | `guru-pj.rayon.index` | `RayonController@index` | Daftar rayon & pembina |
| `POST` | `/guru-pj/rayon` | `guru-pj.rayon.store` | `RayonController@store` | Tambah rayon baru |
| `PUT` | `/guru-pj/rayon/{rayon}` | `guru-pj.rayon.update` | `RayonController@update` | Perbarui rayon & nama pembina |
| `DELETE` | `/guru-pj/rayon/{rayon}` | `guru-pj.rayon.destroy` | `RayonController@destroy` | Hapus rayon (ditolak jika masih dipakai siswa) |

### 4.3. Aturan Validasi Input

- **Rombel (`store` / `update`):**
  - `name`: `required|string|max:100`
  - `academic_year`: `required|string|max:20|regex:/^\d{4}\/\d{4}$/`
  - `grade_level`: `required|integer|in:10,11,12`
  - Unique composite: `Rule::unique('rombels', 'name')->where('academic_year', $request->academic_year)->ignore($rombelId)`
- **Pindah Rombel Massal (`bulkMove`):**
  - `target_rombel_id`: `required|integer|exists:rombels,id` (wajib berstatus `is_active = true`)
  - `user_ids`: `required|array|min:1`
  - `user_ids.*`: `required|integer|exists:users,id` (hanya `role IN ('siswa', 'sekretaris')`, `is_active = true`)
- **Rayon (`store` / `update`):**
  - `name`: `required|string|max:100`
  - `code`: `required|string|max:50`, unik (`Rule::unique('rayons', 'code')->ignore($rayonId)`)
  - `mentor_name`: `required|string|max:120`

---

## 5. View (Blade)

| File Blade | Elemen & Panduan Visual (`docs/design.md`) |
| :--- | :--- |
| `resources/views/guru-pj/rombel/index.blade.php` | Header eyebrow Sage `DATA MASTER SEKOLAH`, judul H2 *"Kelola Rombel & Tahun Ajaran"*, tombol cepat *"Pindah Rombel Massal →"*, form tambah rombel, dan panel edit `pb-notebook-card`.<br/>**Filter:** Tahun Ajaran, Tingkat (`10/11/12`), Status (`Aktif` / `Nonaktif` / `Semua`).<br/>**Tabel Editorial Yajra DataTables (`#rombel-table`, `#DDD5C7`):** `NAMA ROMBEL`, `TAHUN AJARAN` (`tabular-nums`), `TINGKAT`, `SISWA AKTIF`, `SEKRETARIS`, `STATUS`, dan aksi `Edit`, `Nonaktifkan/Aktifkan`, `Hapus`. |
| `resources/views/guru-pj/rombel/bulk-move.blade.php` | Kartu *Tactile Notebook* pemilih rombel asal (filter daftar siswa), daftar siswa dengan checkbox *"Pilih Semua"* (Vanilla JS), dan pemilih rombel tujuan yang berstatus `aktif`, dilengkapi banner info bahwa sekretaris yang ikut pindah otomatis menjadi `siswa`. |
| `resources/views/guru-pj/rayon/index.blade.php` | Header data master Rayon, kartu ringkas tambah & panel edit rayon (`name`, `code`, `mentor_name`), dan tabel editorial **Yajra DataTables (`#rayon-table`)** daftar rayon beserta jumlah anggota siswa aktif serta tombol aksi `Edit` / `Hapus`. |

---

## 6. Flow

```mermaid
flowchart TD
    A["Guru PJ buka /guru-pj/rombel"] --> B["Buat rombel tahun ajaran baru (is_active = true)"]
    B --> C["Buka /guru-pj/rombel/pindah-massal"]
    C --> D["Pilih siswa aktif rombel lama & rombel tujuan aktif"]
    D --> E["DB::transaction: update rombel_id & turunkan sekretaris yang pindah jadi siswa"]
    E --> F["Kembali ke /guru-pj/rombel -> klik Nonaktifkan pada rombel lama"]
    F --> G{"Masih ada siswa aktif di rombel lama?"}
    G -- "Ya" --> ERR["Tolak nonaktif: pindahkan/nonaktifkan siswa terlebih dahulu"]
    G -- "Tidak" --> DONE["Update rombels.is_active = false (riwayat setoran lama tetap utuh)"]
```

---

## 7. Code / Example

### 7.1. Service Pindah Rombel Massal (`app/Services/MasterData/AcademicTransitionService.php`)

```php
public function moveStudentsToRombel(array $userIds, int $targetRombelId): int
{
    return DB::transaction(function () use ($userIds, $targetRombelId): int {
        $targetRombel = Rombel::query()
            ->whereKey($targetRombelId)
            ->where('is_active', true)
            ->firstOrFail();

        $students = User::query()
            ->whereIn('id', $userIds)
            ->whereIn('role', ['siswa', 'sekretaris'])
            ->where('is_active', true)
            ->lockForUpdate()
            ->get();

        $movedCount = 0;

        foreach ($students as $student) {
            if ((int) $student->rombel_id === $targetRombel->id) {
                continue;
            }

            $student->update([
                'rombel_id' => $targetRombel->id,
                'role' => 'siswa',
            ]);
            $movedCount++;
        }

        return $movedCount;
    });
}
```

---

## 8. Edge Cases

| Skenario Edge Case | Perilaku Sistem yang Diharapkan |
| :--- | :--- |
| Guru PJ membuat rombel `PPLG XI-1` lagi untuk tahun ajaran `2027/2028` | Berhasil disimpan karena constraint unik komposit adalah `(name, academic_year)`. |
| Guru PJ mencoba menonaktifkan rombel yang masih memiliki siswa aktif | Ditolak dengan pesan jelas agar siswa aktif dipindahkan (`pindah-massal`) atau dinonaktifkan (`US-02`) terlebih dahulu. |
| Akun `sekretaris` ikut dicentang pada Pindah Rombel Massal ke kelas tujuan yang sudah punya sekretaris | Peran akun yang dipindah otomatis diturunkan menjadi `'siswa'` sehingga tidak pernah ada dua sekretaris di satu rombel. |
| Guru PJ mencoba menghapus (`DELETE`) rombel atau rayon yang masih memiliki siswa nonaktif/soft-deleted atau setoran lama | Ditolak keras (`422`) untuk menjaga keutuhan Foreign Key (`RESTRICT` / `SET NULL`) dan laporan historis. |
| Guru PJ menargetkan rombel nonaktif sebagai tujuan pindah massal | Ditolak validasi karena hanya rombel `is_active = true` yang dapat menerima siswa baru. |

---

## 9. Testing

Pengujian otomatis ditulis menggunakan PHPUnit (`tests/Feature/GuruPj/MasterDataManagementTest.php`) dengan `RefreshDatabase` (lulus 5 test baru; total keseluruhan **50 passed, 436 assertions**):

- [x] **Otorisasi peran:** Hanya `guru_pj` yang dapat mengakses `/guru-pj/rombel*` dan `/guru-pj/rayon*`; peran lain menerima `403`.
- [x] **Keunikan & status rombel:** Nama rombel sama pada tahun ajaran berbeda berhasil; pada tahun ajaran sama ditolak; nonaktifkan rombel ditolak bila masih ada siswa aktif dan berhasil bila kosong siswa aktif.
- [x] **Pindah rombel massal:** Memindahkan daftar siswa dalam `DB::transaction`, menurunkan sekretaris yang pindah menjadi `siswa`, dan menolak target rombel nonaktif.
- [x] **CRUD & guard hapus rayon/rombel:** Rayon/rombel yang direferensikan `users` atau `collection_submissions` menolak penghapusan; yang bersih dari referensi berhasil dihapus.
- [x] **Verifikasi build & gaya kode:** `npm run build` dan `vendor/bin/pint --test` lulus 100%.

---

## 10. Deployment

1. Pastikan migrasi **`DB-01`** terbaru (termasuk kolom `rombels.is_active`) telah diterapkan di MySQL dan seeder awal berjalan bersih.
2. Build aset dan jalankan pengujian:
   ```bash
   npm run build
   php artisan test --filter=MasterDataManagementTest
   php artisan optimize:clear
   ```

---

## 11. Changelog & Catatan

- **2026-11-26 — Pembuatan Tiket Lokal & Sinkronisasi ke Notion (`Not started`):**
  - Tiket `US-03` dibuat sinkron di lokal dan Project Board Notion **PagiBagi** ([US-03: Mengelola Rombel, Rayon, dan Tahun Ajaran](https://app.notion.com/p/424269c75b52819ca80cc5efb8f0312c)).
  - Keputusan desain yang dikonfirmasi user: menambahkan kolom **`rombels.is_active`** (`boolean`, default `true`) pada `docs/erd_PagiBagi.md` dan `DB-01` agar penonaktifan rombel tahun ajaran lama eksplisit serta aman untuk histori.
- **2026-12-04 — Migrasi Tabel Rombel & Rayon ke Yajra DataTables (`US-27`):**
  - `RombelController@index` dan `RayonController@index` kini melayani JSON server-side Yajra DataTables (`#rombel-table`, `#rayon-table`) dengan panel edit `pb-notebook-card` terintegrasi dan pengiriman variabel view via `compact(...)`.
- **2026-11-29 — Implementasi Penuh & Penyelesaian Tiket (`Done`):**
  - Mengimplementasi `AcademicTransitionService`, `RombelController`, `RayonController`, 11 rute `/guru-pj/rombel*` & `/guru-pj/rayon*` di `routes/web.php`, serta menautkan menu `Rombel & Rayon` pada view Guru PJ.
  - Membangun 3 Blade view (`guru-pj/rombel/index`, `guru-pj/rombel/bulk-move`, `guru-pj/rayon/index`) sesuai `docs/design.md`.
  - Menulis `tests/Feature/GuruPj/MasterDataManagementTest.php` (5 test) dan memverifikasi seluruh suite (`php artisan test`: **50 passed, 436 assertions**), `npm run build`, serta `vendor/bin/pint --test` lulus 100%. Status diperbarui menjadi `Done`.

---

## 12. Definition of Done

- [x] Sinkronisasi kolom `rombels.is_active` di `erd_PagiBagi.md` dan `DB-01` selesai dan ter-migrate.
- [x] `RombelController`, `RayonController`, dan `AcademicTransitionService` selesai diimplementasi.
- [x] Seluruh route `/guru-pj/rombel*` (termasuk `/pindah-massal` sebelum `{rombel}`) dan `/guru-pj/rayon*` terdaftar di `routes/web.php`.
- [x] View `rombel/index`, `rombel/bulk-move`, dan `rayon/index` selesai dibangun sesuai `docs/design.md`.
- [x] Seluruh automated test pada `MasterDataManagementTest` lulus 100% (`php artisan test`: 50 passed, 436 assertions).
- [x] Dokumentasi tiket di Notion dan file lokal `docs/tickets/US-03-mengelola-rombel-rayon-tahun-ajaran.md` diperbarui sesuai implementasi aktual dan status diubah menjadi `Done` (`Start value: 100`, `End value: 100`).
