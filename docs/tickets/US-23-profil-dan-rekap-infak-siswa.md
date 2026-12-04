# US-23: Profil dan Rekap Infak Siswa

- **Kode User Story:** `US-23` (PRD Bagian E — Stories 7.b, Prioritas PRD: **Must**)
- **Status:** `Done`
- **Priority:** `High`
- **Progress:** `Start value: 100` / `End value: 100`
- **Notion Ticket:** [US-23: Profil dan Rekap Infak Siswa](https://app.notion.com/p/424269c75b52815e810cf04f629ca7a3)
- **Dependensi / Prasyarat:** [DB-01: Fondasi Database 11 Tabel ERD, Model Eloquent & Seeder Awal](DB-01-fondasi-database-erd-dan-seeder.md), [US-01: Masuk Sesuai Peran (Login, Logout & Proteksi Peran)](US-01-masuk-sesuai-peran.md), [US-02: Membuat dan Mengelola Akun Siswa dan Sekretaris](US-02-manajemen-akun-siswa-dan-sekretaris.md), [US-05: Menginput Infak per Siswa](US-05-menginput-infak-per-siswa.md), dan [US-11: Memverifikasi Setoran Kelas](US-11-memverifikasi-setoran.md) harus selesai terlebih dahulu.
- **Acuan Desain:** `docs/design.md` (*Warm Editorial & Pastoral School*)
- **Acuan Arsitektur:** `docs/arsitektur-dan-struktur-folder.md` & `docs/erd_PagiBagi.md`

---

## 1. Objective

Membangun halaman **Profil & Rekap Infak Pribadi** (`/siswa/profil`, menggantikan placeholder `DashboardController@siswa` dari `US-01`) yang dapat diakses oleh peran **`siswa`** dan **`sekretaris`** agar setiap siswa dapat memantau riwayat infak mingguan miliknya sendiri, membedakan kontribusi yang sudah diverifikasi vs yang masih menunggu verifikasi, melihat total infak per dana, jumlah Jumat berpartisipasi, rentetan berturut-turut, serta memperbarui foto profilnya.

**Cakupan Utama:**
- Menggantikan placeholder `/siswa/profil` dengan halaman profil lengkap untuk peran **`siswa` dan `sekretaris`** (`role:siswa,sekretaris`).
- Memastikan isolasi data mutlak: siswa/sekretaris **hanya melihat data infak milik dirinya sendiri** (`auth()->id()`).
- Menampilkan ringkasan metrik pribadi: **Total Infak Terverifikasi per Dana** (`Infak Masjid` dan `Dana Pagi Berbagi`), **Jumlah Jumat Berpartisipasi (`verified`)**, dan **Rentetan Jumat Berturut-turut** (*current streak* & *best streak* terhadap jadwal setoran `verified` rombel).
- Menampilkan daftar riwayat infak per Jumat (filter per **Dana** dan **Bulan**, dengan tabel server-side **Yajra DataTables** sejak `US-27`) dengan status jelas: **Terverifikasi** (`verified`) vs **Menunggu Verifikasi** (`draft`, `submitted`, `revision_requested`).
- Menyediakan fitur unggah/ganti & hapus foto profil siswa (`users.avatar_path`, JPG/PNG/WEBP maks. 2 MB) serta tautan menuju halaman ganti kata sandi (`/ganti-kata-sandi`).

**Di Luar Cakupan US-23:**
- Sistem poin, 4 lencana, Kartu Cap Jumat 4×2, dan papan peringkat konsistensi (dicakup di `US-24`).

---

## 2. Acceptance Criteria

- [x] Rute `GET /siswa/profil` (`siswa.profil.index`), `PATCH /siswa/profil/avatar` (`siswa.profil.avatar.update`), dan `DELETE /siswa/profil/avatar` (`siswa.profil.avatar.destroy`) dapat diakses oleh **`siswa` dan `sekretaris`** (`middleware(['isLoggedIn', 'role:siswa,sekretaris'])`); peran `guru_pj` dan `kepala_sekolah` menerima **HTTP 403**.
- [x] Seluruh query kontribusi dan metrik di halaman `/siswa/profil` selalu terkunci ke `auth()->id()`; tidak ada parameter `{user}` di URL sehingga siswa tidak dapat melihat data infak siswa lain.
- [x] Angka **Total Infak per Dana** dan **Jumlah Jumat Berpartisipasi** hanya menghitung baris `contributions` dari setoran berstatus **`verified`** — sehingga angkanya **konsisten 100%** dengan rekap resmi kelas dan `US-12`.
- [x] Kontribusi milik siswa yang berada pada setoran berstatus `draft`, `submitted`, atau `revision_requested` tetap tampil pada tabel riwayat dengan badge **Menunggu Verifikasi** (`Soft Sky Blue`), namun **tidak** ditambahkan ke total infak terverifikasi maupun hitungan rentetan (*streak*).
- [x] Rentetan berturut-turut (*streak*) dihitung berdasarkan urutan `collection_date` setoran `verified` di rombel siswa: terus bertambah selama siswa memiliki kontribusi `amount > 0` (dana apa pun) pada tiap setoran `verified` berurutan, dan putus jika siswa bernilai `0` pada suatu setoran `verified` rombelnya.
- [x] Siswa/sekretaris dapat mengunggah foto profil baru (`jpg`, `jpeg`, `png`, `webp`, maks. 2 MB) yang disimpan ke disk `public` (`avatars/`), otomatis menghapus foto lama jika diganti atau dihapus, dan kembali menampilkan avatar inisial jika foto dihapus.
- [x] Halaman profil menampilkan tombol/tautan cepat menuju `/ganti-kata-sandi` (`password.change.edit`) agar siswa dapat mengganti kata sandinya kapan saja.
- [x] Seluruh tampilan mematuhi `docs/design.md` (latar `#FAF5EB`, kartu profil *Tactile Notebook* border `#2C343C`, tabel riwayat editorial Yajra DataTables `.pb-dt-wrapper` bergaris `#DDD5C7`, badge status Soft Sage / Soft Sky Blue, angka rupiah & NIS `tabular-nums`).

---

## 3. Table

> **Catatan Dependensi:** Seluruh kolom sudah tersedia pada tabel ERD dari tiket [DB-01](DB-01-fondasi-database-erd-dan-seeder.md). Tidak ada perubahan skema khusus `US-23`.

| Tabel | Akses | Kolom yang Dibaca / Diubah di US-23 |
| :--- | :--- | :--- |
| `users` | Baca & Tulis | Baca `id`, `name`, `nis`, `role`, `rombel_id`, `rayon_id`, `avatar_path`, `show_on_leaderboard`; tulis `avatar_path` |
| `contributions` | Baca | `submission_id`, `user_id`, `fund_id`, `amount` (hanya `where('user_id', auth()->id())`) |
| `collection_submissions` | Baca | `id`, `rombel_id`, `collection_date`, `status` (penentu *verified* vs *menunggu verifikasi* & garis dasar *streak* rombel) |
| `funds`, `rombels`, `rayons` | Baca | Nama dana, nama rombel & tahun ajaran, nama rayon & pembina |

---

## 4. Controller & Route

### 4.1. Pemisahan Lapisan Class (`app/`)

| Lapisan | Class | Tanggung Jawab |
| :--- | :--- | :--- |
| **Controller** | `App\Http\Controllers\ProfileController` | Menangani `index` (profil & riwayat infak pribadi), `updateAvatar` (unggah/ganti foto profil), dan `removeAvatar` (hapus foto profil). |
| **Service** | `App\Services\Students\StudentContributionSummaryService` | Menghitung total infak `verified` per dana, jumlah Jumat `verified`, *current/best streak* terhadap setoran `verified` rombel, serta query riwayat infak terpaginasi milik `auth()->user()`. |

### 4.2. Daftar Route (`routes/web.php`)

Di dalam grup `middleware(['isLoggedIn', 'role:siswa,sekretaris'])`:

| HTTP | URL | Named Route | Controller@Method | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/siswa/profil` | `siswa.profil.index` | `ProfileController@index` | Halaman profil siswa, ringkasan infak, & riwayat per Jumat (menggantikan placeholder `US-01`) |
| `PATCH` | `/siswa/profil/avatar` | `siswa.profil.avatar.update` | `ProfileController@updateAvatar` | Unggah atau ganti foto profil siswa (`avatar_path`) |
| `DELETE` | `/siswa/profil/avatar` | `siswa.profil.avatar.destroy` | `ProfileController@removeAvatar` | Hapus foto profil siswa (kembali ke avatar inisial) |

### 4.3. Aturan Validasi Input

- **`index` (Filter Riwayat):**
  - `fund_id`: `nullable|integer|exists:funds,id`
  - `month`: `nullable|date_format:Y-m`
- **`updateAvatar`:**
  - `avatar`: `required|image|mimes:jpg,jpeg,png,webp|max:2048`

---

## 5. View (Blade)

| File Blade | Elemen & Panduan Visual (`docs/design.md`) |
| :--- | :--- |
| `resources/views/siswa/profil/index.blade.php` | Header eyebrow Morning Blue `PROFIL & REKAP INFAK SAYA`, judul H2 *"Catatan Kebaikan Jumat Pagi"*.<br/>**Kartu Identitas Profil (*Tactile Notebook* `#FFFFFF`, border `1.5px solid #2C343C`, `rounded-xl`, `shadow-[0_3px_0_#2C343C]`):**<br/>- Foto profil (`avatar_path`) atau lingkaran avatar inisial berwarna pastel, nama siswa, `NIS` (`tabular-nums`), `Rombel`, `Rayon`, tombol form unggah/hapus foto profil, serta tautan **"Ganti Kata Sandi →"**.<br/>**Baris 3 Kartu Metrik Ringkasan (`tabular-nums`):** (1) Total Infak Terverifikasi (rincian per dana), (2) Jumlah Jumat Berpartisipasi, (3) Rentetan Berturut-turut (*Current Streak* & *Best Streak*).<br/>**Slot Gamifikasi (`US-24`):** Pratinjau Kartu Cap Jumat & lencana pribadi.<br/>**Filter & Tabel Editorial Yajra DataTables Riwayat Infak per Jumat (`#siswa-profil-history-table`, `US-27`)** (garis `#DDD5C7`): filter `Dana` & `Bulan`, kolom `TANGGAL JUMAT`, `DANA`, `NOMINAL` (`tabular-nums`), dan `STATUS` (`Terverifikasi` Soft Sage `#EDF3E4` vs `Menunggu Verifikasi` Soft Sky Blue `#E7F1FC`). |

---

## 6. Flow

```mermaid
flowchart TD
    A["Siswa atau Sekretaris buka /siswa/profil"] --> B["Ambil data user login (auth()->id()) beserta rombel & rayon"]
    B --> C["Hitung total infak verified per dana, jumlah Jumat berpartisipasi, & streak terhadap jadwal verified rombel"]
    C --> D["Ambil riwayat kontribusi pribadi (verified & non-verified) + filter dana/bulan"]
    D --> E["Render kartu profil, 3 metrik ringkasan, & tabel riwayat"]
    E --> F{"Aksi pengguna?"}
    F -- "Ganti Foto Profil" --> G["PATCH /siswa/profil/avatar -> validasi image <= 2MB -> hapus file lama -> simpan ke public/avatars"]
    F -- "Hapus Foto" --> H["DELETE /siswa/profil/avatar -> hapus file -> set avatar_path = null"]
    F -- "Ganti Sandi" --> I["Buka /ganti-kata-sandi (US-01)"]
```

---

## 7. Code / Example

### 7.1. Kalkulasi Metrik & Streak Siswa (`StudentContributionSummaryService.php`)

```php
public function getMetricsForStudent(User $student): array
{
    $totalsByFund = Contribution::query()
        ->selectRaw('contributions.fund_id, funds.name as fund_name, SUM(contributions.amount) as total_amount')
        ->join('collection_submissions', 'collection_submissions.id', '=', 'contributions.submission_id')
        ->join('funds', 'funds.id', '=', 'contributions.fund_id')
        ->where('contributions.user_id', $student->id)
        ->where('collection_submissions.status', 'verified')
        ->groupBy('contributions.fund_id', 'funds.name')
        ->orderBy('contributions.fund_id')
        ->get();

    // Tanggal Jumat yang berstatus verified di mana siswa berinfak > 0
    $participatedDates = Contribution::query()
        ->join('collection_submissions', 'collection_submissions.id', '=', 'contributions.submission_id')
        ->where('contributions.user_id', $student->id)
        ->where('collection_submissions.status', 'verified')
        ->where('contributions.amount', '>', 0)
        ->distinct()
        ->orderBy('collection_submissions.collection_date')
        ->pluck('collection_submissions.collection_date')
        ->map(fn ($date) => (string) $date)
        ->all();

    // Jadwal seluruh setoran verified milik rombel siswa saat ini
    $rombelVerifiedDates = $student->rombel_id
        ? CollectionSubmission::query()
            ->where('rombel_id', $student->rombel_id)
            ->where('status', 'verified')
            ->orderBy('collection_date')
            ->pluck('collection_date')
            ->map(fn ($date) => (string) $date)
            ->all()
        : $participatedDates;

    $participatedSet = array_flip($participatedDates);
    $currentStreak = 0;
    $bestStreak = 0;

    foreach ($rombelVerifiedDates as $date) {
        if (isset($participatedSet[$date])) {
            $currentStreak++;
            $bestStreak = max($bestStreak, $currentStreak);
        } else {
            $currentStreak = 0;
        }
    }

    return [
        'totals_by_fund' => $totalsByFund,
        'grand_verified_total' => (int) $totalsByFund->sum('total_amount'),
        'verified_fridays_count' => count($participatedDates),
        'current_streak' => $currentStreak,
        'best_streak' => $bestStreak,
    ];
}
```

---

## 8. Edge Cases

| Skenario Edge Case | Perilaku Sistem yang Diharapkan |
| :--- | :--- |
| Siswa sudah berinfak pada setoran Jumat ini, namun sekretaris masih berstatus `draft` atau `submitted` (belum diverifikasi Guru PJ) | Baris muncul di tabel riwayat dengan badge **Menunggu Verifikasi**, sedangkan Total Infak Terverifikasi dan Jumlah Jumat belum bertambah sampai Guru PJ mengesahkan (`verified`). |
| Siswa berinfak ke 2 dana sekaligus (mis. Infak Masjid & Pagi Berbagi) pada hari Jumat yang sama | Di tabel riwayat tampil jelas per dana, total per dana akurat masing-masing, namun **Jumlah Jumat Berpartisipasi** dan **Streak** tetap menghitung hari Jumat tersebut sebagai **1 Jumat**. |
| Siswa berpindah rombel di pertengahan semester (`US-02`) | Riwayat kontribusi lama pada rombel sebelumnya tetap tampil lengkap pada profil karena terikat ke `contributions.user_id`. |
| Siswa mengunggah foto profil baru saat foto lama sudah ada | Foto lama di `storage/app/public/avatars/` langsung dihapus setelah foto baru berhasil tersimpan; avatar tidak menumpuk di storage. |
| Guru PJ atau Kepala Sekolah mencoba mengakses `/siswa/profil` | Middleware `role:siswa,sekretaris` menolak dengan **HTTP 403**. |

---

## 9. Testing

Pengujian otomatis ditulis menggunakan PHPUnit (`tests/Feature/Siswa/StudentProfileTest.php`) dengan `RefreshDatabase` dan `Storage::fake('public')`:

- [x] **Otorisasi peran:** `siswa` dan `sekretaris` dapat mengakses `/siswa/profil` dan mengelola avatarnya; `guru_pj` dan `kepala_sekolah` mendapat `403`.
- [x] **Isolasi data pribadi:** Kontribusi milik siswa lain tidak pernah muncul pada halaman `/siswa/profil` atau ikut dihitung dalam total.
- [x] **Pemisahan `verified` vs *Menunggu Verifikasi*:** Kontribusi `draft`/`submitted`/`revision_requested` tampil di tabel dengan label *Menunggu Verifikasi* namun tidak dihitung pada `grand_verified_total`, `verified_fridays_count`, dan `current_streak`.
- [x] **Akurasi streak & multi-dana:** Berinfak ke 2 dana pada 1 Jumat dihitung 1 Jumat partisipasi; rentetan putus saat absen pada 1 setoran `verified` rombel dan mulai menghitung ulang dari 1 pada partisipasi berikutnya.
- [x] **Filter riwayat & pagination:** Filter `fund_id` dan `month` (`YYYY-MM`) menyaring riwayat secara tepat.
- [x] **Unggah & hapus foto profil:** Unggah gambar valid menyimpan `avatar_path` dan menghapus file lama; file non-gambar atau > 2 MB ditolak; `DELETE /avatar` menghapus file dan mengosongkan `avatar_path`.
- [ ] **Manual UI Check:** Verifikasi tampilan `/siswa/profil` pada desktop & mobile sesuai `docs/design.md`.

---

## 10. Deployment

1. Pastikan tiket prasyarat **`DB-01`**, **`US-01`**, **`US-02`**, **`US-05`**, dan **`US-11`** sudah terpasang.
2. Pastikan `php artisan storage:link` aktif untuk menyajikan foto profil siswa (`avatars/`).
3. Build aset frontend dan jalankan pengujian:
   ```bash
   npm run build
   php artisan test --filter=StudentProfileTest
   php artisan optimize:clear
   ```

---

## 11. Changelog & Catatan

- **2026-11-26 — Pembuatan Tiket Lokal & Sinkronisasi ke Notion (`Not started`):**
  - Tiket `US-23` dibuat di repositori lokal (`docs/tickets/US-23-profil-dan-rekap-infak-siswa.md`) dan disinkronkan ke Project Board Notion **PagiBagi** ([US-23: Profil dan Rekap Infak Siswa](https://app.notion.com/p/424269c75b52815e810cf04f629ca7a3)).
  - Keputusan desain yang dikonfirmasi user:
    1. Profil & rekap pribadi dapat diakses oleh **`siswa` dan `sekretaris`**.
    2. Siswa dapat mengunggah, mengganti, dan menghapus foto profilnya sendiri (`users.avatar_path`).

---

- **2026-12-04 — Migrasi Tabel Riwayat Infak Siswa ke Yajra DataTables (`US-27`):**
  - `ProfileController@index` melayani respons JSON Yajra DataTables (`#siswa-profil-history-table`) dan mengirim variabel view via `compact(...)`.
- **2026-11-29 — Implementasi & Verifikasi (`Done`):**
  - Mengimplementasikan `StudentContributionSummaryService` (total infak terverifikasi per dana, jumlah Jumat berpartisipasi, `current_streak` & `best_streak` terhadap jadwal `verified` rombel, serta riwayat terpaginasi dengan filter `fund_id` & `month`), `ProfileController` (`index`, `updateAvatar`, `removeAvatar` dengan penghapusan file lama di disk `public`), dan rute `siswa.profil.*` untuk `siswa` & `sekretaris`.
  - Membangun view `resources/views/siswa/profil/index.blade.php` sesuai `docs/design.md` serta menambahkan tautan `Profil Saya` untuk `sekretaris` di `components/navbar.blade.php`.
  - Menambahkan 6 feature test pada `tests/Feature/Siswa/StudentProfileTest.php` dan menyesuaikan `RoleAccessTest.php` untuk akses `sekretaris` ke `siswa.profil.index`; hasil `php artisan test`: `151 passed (1386 assertions)`, `vendor/bin/pint` passed, dan `npm run build` berhasil.

## 12. Definition of Done

- [x] Prasyarat `DB-01`, `US-01`, `US-02`, `US-05`, dan `US-11` sudah selesai dan berjalan normal.
- [x] `ProfileController` dan `StudentContributionSummaryService` selesai diimplementasi.
- [x] Route `/siswa/profil*` terdaftar di `routes/web.php` menggantikan placeholder `DashboardController@siswa`.
- [x] View `resources/views/siswa/profil/index.blade.php` selesai dibangun sesuai `docs/design.md`.
- [x] Seluruh automated test pada `StudentProfileTest` lulus 100% (`php artisan test`).
- [ ] Pengujian manual profil, rekap terverifikasi vs menunggu verifikasi, streak, dan ganti foto profil lulus tanpa error.
- [x] Dokumentasi tiket di Notion dan file lokal `docs/tickets/US-23-profil-dan-rekap-infak-siswa.md` diperbarui sesuai implementasi aktual dan status diubah menjadi `Done` (`Start value: 100`, `End value: 100`).
