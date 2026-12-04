# US-24: Gamifikasi Siswa, Rombel, dan Rayon

- **Kode User Story:** `US-24` (PRD Bagian E — Stories 7.c & Bagian F No. 6, Prioritas PRD: **Should**)
- **Status:** `Done`
- **Priority:** `Medium`
- **Progress:** `Start value: 100` / `End value: 100`
- **Notion Ticket:** [US-24: Gamifikasi Siswa, Rombel, dan Rayon](https://app.notion.com/p/424269c75b52819b8cdcd0e63cf658b1)
- **Dependensi / Prasyarat:** [DB-01: Fondasi Database 11 Tabel ERD, Model Eloquent & Seeder Awal](DB-01-fondasi-database-erd-dan-seeder.md), [US-01: Masuk Sesuai Peran (Login, Logout & Proteksi Peran)](US-01-masuk-sesuai-peran.md), [US-11: Memverifikasi Setoran Kelas](US-11-memverifikasi-setoran.md) (`verified`), [US-22: Melihat Transparansi Dana](US-22-halaman-transparansi-dana.md) (Beranda Publik `/`), dan [US-23: Profil dan Rekap Infak Siswa](US-23-profil-dan-rekap-infak-siswa.md) harus selesai terlebih dahulu.
- **Acuan Desain:** `docs/design.md` (*Warm Editorial & Pastoral School* — Bagian 5.6 *Kartu Cap Jumat & Folder Card Konsistensi*)
- **Acuan Arsitektur:** `docs/arsitektur-dan-struktur-folder.md` & `docs/erd_PagiBagi.md`

---

## 1. Objective

Membangun sistem **Gamifikasi Partisipasi Konsisten** untuk siswa, rombel, dan rayon — mencakup **poin partisipasi** (berdasarkan kekonsistenan berinfak, bukan besar nominal rupiah), **4 lencana otomatis**, **Kartu Cap Jumat** (ditampilkan pada `/siswa/profil`), serta **Papan Peringkat Konsistensi** (`Rombel` dan `Rayon`) beserta opsi privasi *opt-out* (`users.show_on_leaderboard`) untuk mendorong semangat berbagi setiap Jumat pagi tanpa membebani siswa.

**Cakupan Utama:**
- Menghitung **poin partisipasi dinamis** dari data infak terverifikasi (`contributions` + `collection_submissions.status = 'verified'`) melalui `GamificationService` (tanpa tabel database tambahan):
  - **10 poin** setiap tanggal Jumat `verified` di mana siswa berinfak `> 0` (dana apa pun; multi-dana di hari yang sama tetap 10 poin).
  - **+5 poin bonus** setiap kelipatan **4 Jumat berturut-turut** (*streak*).
- Memberikan **4 lencana awal otomatis** saat syarat terpenuhi: **Infak Pertama** (siswa), **Konsisten 4 Minggu** (siswa), **Satu Kelas Kompak** (rombel), dan **Rayon Teraktif** (rayon).
- Menyediakan halaman internal **`/gamifikasi`** (`GamificationController@index`, dapat diakses semua peran login) yang menampilkan **Papan Peringkat & Jejak Konsistensi 2 Tab (`Rombel` dan `Rayon`)** bergaya *Warm Editorial Honor Roll + Standings Ledger* (dengan tabel klasemen **Yajra DataTables** sejak `US-27`), sementara **Kartu Cap Jumat (Grid 4×2)** + lencana pribadi tampil pada `/siswa/profil` (dapat diakses melalui tombol cepat di hero `/gamifikasi`).
- Menyediakan toggle privasi **`show_on_leaderboard`** bagi siswa/sekretaris pada `/siswa/profil`.
- Mengintegrasikan data riil podium peringkat **Rombel & Rayon** pada **Beranda Publik (`/`)**.

**Aturan Etika Data & Visual (Wajib):**
- Papan peringkat dan seluruh elemen gamifikasi **dilarang keras** menampilkan atau mengurutkan berdasarkan nominal rupiah infak pribadi siswa. Peringkat rombel dan rayon memakai **rata-rata poin partisipasi per anggota aktif** & persentase konsistensi agar adil antar kelas/rayon.

---

## 2. Acceptance Criteria

- [x] **Poin Partisipasi Konsisten:** Setiap setoran `verified` memberi **10 poin** bagi setiap siswa yang memiliki minimal 1 baris `contributions` (`amount > 0`) pada setoran tersebut, ditambah **bonus 5 poin** untuk setiap kelipatan **4 Jumat berturut-turut** (`floor(streak / 4) * 5`, dihitung dari urutan setoran `verified` rombel).
- [x] **Rekalkulasi Konsisten & Cache:** Poin, streak, lencana, dan peringkat selalu dihitung ulang secara deterministik dari tabel `contributions` & `collection_submissions` (`status = 'verified'`), dengan invalidasi cache otomatis saat `VerificationService::verifySubmission()` (`US-11`) mengesahkan setoran baru.
- [x] **4 Lencana Awal Otomatis:**
  - `Infak Pertama` *(Siswa)*: `verified_fridays_count >= 1`.
  - `Konsisten 4 Minggu` *(Siswa)*: `best_streak >= 4`.
  - `Satu Kelas Kompak` *(Rombel)*: Rombel pernah mencapai 100% siswa aktif berinfak (`amount > 0`) pada minimal 1 setoran `verified`.
  - `Rayon Teraktif` *(Rayon)*: Rayon menempati peringkat #1 rata-rata poin per anggota aktif (dengan minimal 1 setoran `verified` di rayon tersebut).
- [x] **Peringkat Adil Rombel & Rayon:** Skor rombel dan rayon dihitung dari **rata-rata poin per anggota aktif** (`total_poin_anggota_aktif / jumlah_anggota_aktif`) agar adil bagi kelas/rayon dengan jumlah siswa berbeda.
- [x] **Privasi & Opt-Out (`users.show_on_leaderboard`):**
  - Siswa/sekretaris dapat mengubah preferensi `show_on_leaderboard` via `PATCH /siswa/profil/privasi-peringkat` (tampil di `/siswa/profil` maupun `/gamifikasi`).
  - Siswa dengan `show_on_leaderboard = false` tetap mendapatkan poin, lencana, & Kartu Cap Jumat pribadi serta tetap dihitung dalam rata-rata rombel/rayonnya, tetapi **tidak ditampilkan** pada daftar peringkat tab `Siswa`.
- [x] **Pemisahan Visibilitas Publik vs Internal (Pasca Redesign `2026-12-01`):**
  - **Beranda Publik (`/`):** Podium horizontal 3 peringkat teratas (`2 | 1 | 3`) untuk **Rombel** dan **Rayon**.
  - **Halaman Internal (`/gamifikasi`):** Menampilkan strip 3 besar *Honor Roll* dan tabel klasemen **Yajra DataTables (`US-27`)** untuk **2 tab (`Rombel` dan `Rayon`)** — tanpa tab peringkat individu `Siswa` agar fokus pada semangat kekompakan kolektif. **Kartu Cap Jumat 4×2** & lencana pribadi siswa ditampilkan di halaman `/siswa/profil`.
- [x] Tidak ada satu pun tampilan gamifikasi atau response yang membandingkan atau menampilkan nominal rupiah antar siswa.
- [x] Tampilan mengikuti 100% `docs/design.md` Bagian 5.6: judul serif `Fraunces` *"Kartu Cap Jumat & Jejak Konsistensi"*, Kartu Cap Jumat 4×2 pastel bergantian (`#EDF3E4`, `#E7F1FC`, `#FCEAE3`, dashed `#FAF7F0`), dan *Tabbed Notebook Folder Card* ber-border `1.5px solid #2C343C` dengan progress bar `#8FA36B`, `#E87B5A`, `#69A1D4`.

---

## 3. Table

> **Catatan Sinkronisasi:** Kolom `show_on_leaderboard` (`boolean`, default `true`) telah ditambahkan pada tabel `users` di `docs/erd_PagiBagi.md` dan tiket [DB-01](DB-01-fondasi-database-erd-dan-seeder.md). Tidak ada tabel baru yang ditambahkan karena poin & lencana dihitung dinamis dari `contributions` dan `collection_submissions`.

| Tabel | Akses | Kolom yang Dibaca / Diubah di US-24 |
| :--- | :--- | :--- |
| `users` | Baca & Tulis | Baca `id`, `name`, `role`, `rombel_id`, `rayon_id`, `is_active`, `show_on_leaderboard`; tulis `show_on_leaderboard` |
| `rombels` & `rayons` | Baca | Daftar rombel & rayon aktif untuk papan peringkat & lencana |
| `collection_submissions` | Baca | `id`, `rombel_id`, `collection_date`, `status` (`status = 'verified'`) |
| `contributions` | Baca | `submission_id`, `user_id`, `amount` (`amount > 0` saja yang dipakai untuk partisipasi; nominal tidak diekspos) |

---

## 4. Controller & Route

### 4.1. Pemisahan Lapisan Class (`app/`)

| Lapisan | Class | Tanggung Jawab |
| :--- | :--- | :--- |
| **Controller** | `App\Http\Controllers\GamificationController` | Menangani halaman `/gamifikasi` (`index`) dan pembaruan preferensi opt-out `updateLeaderboardPrivacy`. |
| **Service** | `App\Services\Gamification\GamificationService` | Menghitung poin partisipasi (`10/Jumat` + `bonus 5 tiap 4 streak`), 8 slot Kartu Cap Jumat, evaluasi 4 lencana otomatis, peringkat rata-rata Rombel, Rayon, & Siswa (`show_on_leaderboard = true`), serta cache + invalidasi. |

### 4.2. Daftar Route (`routes/web.php`)

| HTTP | URL | Named Route | Controller@Method | Middleware |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/gamifikasi` | `gamifikasi.index` | `GamificationController@index` | `isLoggedIn` |
| `PATCH` | `/siswa/profil/privasi-peringkat` | `siswa.profil.leaderboard-privacy` | `GamificationController@updateLeaderboardPrivacy` | `isLoggedIn`, `role:siswa,sekretaris` |

---

## 5. View (Blade)

| File Blade | Elemen & Panduan Visual (`docs/design.md` Bagian 5.6) |
| :--- | :--- |
| `resources/views/gamifikasi/partials/kartu-cap-jumat.blade.php` | Partial reusable (dipakai di `/gamifikasi`, `/siswa/profil`, dan pratinjau Beranda `/`):<br/>- Kartu *Tactile Notebook* (`#FFFFFF`, `border: 1.5px solid #2C343C`, `rounded-xl`, `shadow-[0_3px_0_#2C343C]`).<br/>- Header kartu: Periode & total poin (`tabular-nums`) di kiri + badge pill Soft Sage (`"{N} Minggu Berturut"`).<br/>- **Grid 4×2 (8 Kotak Cap Jumat):** Kotak terisi memakai warna pastel bergantian Soft Sage (`#EDF3E4`), Soft Sky Blue (`#E7F1FC`), dan Soft Coral (`#FCEAE3`) dengan tanda cap `✓`; kotak kosong memakai krem pucat `border-dashed border-[#D6CFC0]`.<br/>- **Deretan Lencana:** 4 badge lencana (*Infak Pertama*, *Konsisten 4 Minggu*, *Satu Kelas Kompak*, *Rayon Teraktif*) dengan status aktif vs terkunci. |
| `resources/views/gamifikasi/partials/folder-leaderboard.blade.php` | Komponen penuh papan peringkat bergaya **Warm Editorial Honor Roll + Standings Ledger** (dipakai di `/gamifikasi`):<br/>- **Toolbar Editorial:** Segmented pill switcher `Rombel` | `Rayon` (dengan jumlah entitas) dan chip posisi milik user (*"Kelas Anda / Rayon Anda · Peringkat #N"*).<br/>- **Strip 3 Besar (Honor Roll Cards):** 3 kartu horizontal beraksen pita atas Sage (`#8FA36B`), Morning Blue (`#69A1D4`), dan Terracotta (`#E87B5A`) menampilkan skor serif `Fraunces`, tingkat keaktifan, jumlah anggota aktif, serta Jumat terverifikasi.<br/>- **Tabel Klasemen Editorial Yajra DataTables (`#folder-leaderboard-rombel-table` & `#folder-leaderboard-rayon-table`, `US-27`):** Tabel 6 kolom (`Peringkat`, `Rombel`/`Rayon`, `Anggota Aktif`, `Setoran Sah`, `Tingkat Keaktifan` + progress bar, `Total Poin`) dengan pencarian & paginasi server-side, menyorot baris kelas/rayon user yang login. |
| `resources/views/gamifikasi/index.blade.php` | Halaman internal lebar penuh tanpa kolom kiri Kartu Cap Jumat (Kartu Cap Jumat tetap diakses lewat `/siswa/profil` melalui tombol cepat di hero), menampilkan judul serif `Fraunces` *"Papan Peringkat & Jejak Konsistensi"* dan komponen papan peringkat penuh `folder-leaderboard`. |

---

## 6. Flow

```mermaid
flowchart TD
    A["Guru PJ verifikasi setoran (US-11)"] --> B["Invalidasi cache gamifikasi"]
    B --> C["Pengunjung buka / (Beranda) atau User login buka /gamifikasi"]
    C --> D["GamificationService hitung partisipasi Jumat verified (bukan nominal): 10 poin/Jumat + 5 poin/4 streak"]
    D --> E["Hitung rata-rata poin & % konsistensi Rombel & Rayon; evaluasi 4 lencana otomatis"]
    E --> F{"Konteks halaman?"}
    F -- "Beranda Publik (/)" --> G["Tampilkan Podium 3 Besar Rombel & Rayon (tanpa nominal)"]
    F -- "Internal (/gamifikasi)" --> H["Tampilkan Honor Roll 3 Besar + Tabel Yajra DataTables 2 tab (Rombel & Rayon); Kartu Cap Jumat diakses di /siswa/profil"]
    H --> I["Siswa ubah toggle privasi -> PATCH /siswa/profil/privasi-peringkat -> update show_on_leaderboard"]
```

---

## 7. Code / Example

### 7.1. Perhitungan Poin Partisipasi & Bonus Streak (`GamificationService.php`)

```php
public function calculateStudentPointsAndStreaks(int $userId, ?int $rombelId): array
{
    $participatedDates = Contribution::query()
        ->join('collection_submissions', 'collection_submissions.id', '=', 'contributions.submission_id')
        ->where('contributions.user_id', $userId)
        ->where('collection_submissions.status', 'verified')
        ->where('contributions.amount', '>', 0)
        ->distinct()
        ->orderBy('collection_submissions.collection_date')
        ->pluck('collection_submissions.collection_date')
        ->map(fn ($d) => (string) $d)
        ->all();

    $rombelDates = $rombelId
        ? CollectionSubmission::query()
            ->where('rombel_id', $rombelId)
            ->where('status', 'verified')
            ->orderBy('collection_date')
            ->pluck('collection_date')
            ->map(fn ($d) => (string) $d)
            ->all()
        : $participatedDates;

    $participatedSet = array_flip($participatedDates);
    $currentStreak = 0;
    $bestStreak = 0;
    $bonusPoints = 0;

    foreach ($rombelDates as $date) {
        if (isset($participatedSet[$date])) {
            $currentStreak++;
            $bestStreak = max($bestStreak, $currentStreak);

            if ($currentStreak % 4 === 0) {
                $bonusPoints += 5;
            }
        } else {
            $currentStreak = 0;
        }
    }

    $basePoints = count($participatedDates) * 10;

    return [
        'verified_fridays_count' => count($participatedDates),
        'current_streak' => $currentStreak,
        'best_streak' => $bestStreak,
        'base_points' => $basePoints,
        'bonus_points' => $bonusPoints,
        'total_points' => $basePoints + $bonusPoints,
        'badges' => [
            'infak_pertama' => count($participatedDates) >= 1,
            'konsisten_4_minggu' => $bestStreak >= 4,
        ],
    ];
}
```

---

## 8. Edge Cases

| Skenario Edge Case | Perilaku Sistem yang Diharapkan |
| :--- | :--- |
| Siswa A berinfak Rp 50.000 sebanyak 1x, Siswa B berinfak Rp 1.000 sebanyak 4 Jumat berturut-turut | Siswa A memperoleh `10 poin` (`1` Jumat), Siswa B memperoleh `45 poin` (`4 × 10 + 5` bonus) — peringkat berbasis konsistensi partisipasi, bukan nominal. |
| Siswa memilih tidak tampil di papan peringkat (`show_on_leaderboard = false`) | Nama siswa disembunyikan dari tab `Siswa` di `/gamifikasi`, tetapi siswa tetap melihat Kartu Cap Jumat & poin pribadinya di `/siswa/profil` dan tetap dihitung dalam rata-rata partisipasi rombel/rayon. |
| Rombel beranggotakan 36 siswa dibandingkan dengan rombel beranggotakan 20 siswa | Peringkat Rombel dan Rayon memakai rata-rata poin per anggota aktif (bukan jumlah total mentah), sehingga kelas kecil tetap berpeluang sama untuk menang. |
| Rombel atau Rayon belum memiliki setoran `verified` sama sekali | Skor rata-rata bernilai `0` dan tidak otomatis menyandang lencana `Satu Kelas Kompak` maupun `Rayon Teraktif`. |
| Pengunjung belum login mencoba mengakses `/gamifikasi` atau melihat tab Siswa di `/` | `/gamifikasi` dicegat middleware `isLoggedIn` ke `/login`; Beranda Publik `/` hanya merender tab `Rombel` & `Rayon`. |

---

## 9. Testing

Pengujian otomatis ditulis menggunakan PHPUnit (`tests/Feature/Gamification/GamificationTest.php`) dengan `RefreshDatabase`:

- [x] **Otorisasi & visibilitas:** `/gamifikasi` dapat diakses seluruh peran login (`isLoggedIn`), ditolak ke `/login` untuk tamu; Beranda Publik `/` hanya menampilkan tab Rombel & Rayon (tidak menampilkan tab Siswa).
- [x] **Perhitungan poin & bonus streak:** 1 Jumat `verified` (termasuk multi-dana) = `10 poin`; 4 Jumat berturut-turut = `45 poin`; setoran `draft`/`submitted` tidak menambah poin.
- [x] **4 Lencana otomatis:** Memverifikasi trigger tepat untuk `Infak Pertama`, `Konsisten 4 Minggu`, `Satu Kelas Kompak` (100% siswa aktif rombel berinfak pada 1 Jumat `verified`), dan `Rayon Teraktif`.
- [x] **Rata-rata Rombel & Rayon:** Memastikan rombel kecil dengan partisipasi 100% mengungguli rombel besar dengan partisipasi 50%.
- [x] **Opt-out `show_on_leaderboard`:** `PATCH /siswa/profil/privasi-peringkat` mengubah nilai DB dan menyembunyikan siswa dari daftar tab `Siswa`, tanpa memengaruhi poin pribadinya atau rata-rata rombelnya.
- [x] **Larangan nominal rupiah:** Memastikan response `/gamifikasi` tidak memunculkan nominal rupiah infak antar siswa.
- [ ] **Manual UI Check:** Verifikasi `Fraunces` heading, Kartu Cap Jumat 4×2 pastel di `/siswa/profil`, dan Papan Peringkat 2 tab (`Rombel` & `Rayon`) berbasis Yajra DataTables pada desktop & mobile sesuai `docs/design.md`.

---

## 10. Deployment

1. Pastikan migrasi terbaru **`DB-01`** (termasuk kolom `users.show_on_leaderboard`) sudah diterapkan di MySQL, serta tiket **`US-01`**, **`US-11`**, **`US-22`**, dan **`US-23`** sudah terpasang.
2. Build aset frontend (termasuk font `Fraunces` di `resources/css/app.css`) dan jalankan pengujian:
   ```bash
   npm run build
   php artisan test --filter=GamificationTest
   php artisan optimize:clear
   ```

---

## 11. Changelog & Catatan

- **2026-11-26 — Pembuatan Tiket Lokal & Sinkronisasi ke Notion (`Not started`):**
  - Tiket `US-24` dibuat di repositori lokal (`docs/tickets/US-24-gamifikasi-siswa-rombel-rayon.md`) dan disinkronkan ke Project Board Notion **PagiBagi** ([US-24: Gamifikasi Siswa, Rombel, dan Rayon](https://app.notion.com/p/424269c75b52819b8cdcd0e63cf658b1)).
  - Keputusan desain yang dikonfirmasi user:
    1. Menambahkan kolom **`users.show_on_leaderboard`** (`boolean`, default `true`) pada `docs/erd_PagiBagi.md` dan `DB-01` untuk fitur opt-out papan peringkat.
    2. Poin (`10/Jumat` + `bonus 5 tiap 4 streak`) dan 4 lencana awal dihitung dinamis dari `contributions` & `collection_submissions` via `GamificationService` (tanpa tabel database baru).
    3. Beranda Publik `/` hanya menampilkan peringkat **Rombel & Rayon**, sedangkan `/gamifikasi` internal menampilkan **Rombel, Rayon, dan Siswa**.

---

- **2026-12-04 — Migrasi Klasemen Gamifikasi ke Yajra DataTables (`US-27`) & Sinkronisasi Dokumentasi:**
  - `GamificationController@index` melayani respons JSON Yajra DataTables (`#folder-leaderboard-rombel-table` & `#folder-leaderboard-rayon-table`) dan mengirim variabel view via `compact(...)`.
  - Menyinkronkan Bagian 1, 2, 6, 9, dan 12 agar konsisten dengan redesign `2026-12-01` (2 tab `Rombel` & `Rayon` di `/gamifikasi`, Kartu Cap Jumat di `/siswa/profil`).
- **2026-12-01 — Redesign Halaman `/gamifikasi` (Lebar Penuh, Hapus Kolom Kiri & Tabel Klasemen Baru):**
  - Menghapus kolom kiri Kartu Cap Jumat dari `resources/views/gamifikasi/index.blade.php` (Kartu Cap Jumat tetap tersedia pada `/siswa/profil` dan dapat diakses melalui tombol cepat di hero) sehingga halaman `/gamifikasi` tampil penuh dengan judul **"Papan Peringkat & Jejak Konsistensi"**.
  - Mendesain ulang `resources/views/gamifikasi/partials/folder-leaderboard.blade.php` mengikuti `docs/design.md` (*Warm Editorial & Pastoral School*): toolbar segmented pill switcher (`Rombel` | `Rayon`) + chip posisi kelas/rayon user + pencarian real-time, strip 3 besar **Editorial Honor Roll** (3 kartu horizontal beraksen Sage/Blue/Terracotta dengan angka `Fraunces`), dan **Tabel Klasemen Editorial Lengkap** 6 kolom (`Peringkat`, `Rombel`/`Rayon`, `Anggota Aktif`, `Setoran Sah`, `Tingkat Keaktifan`, `Total Poin`) dengan sorotan baris milik user.
  - Memperbarui `tests/Feature/Gamification/GamificationTest.php` (`4 passed, 41 assertions`) dan menjalankan `npm run build` (`app-CbfakCZr.css`, `app-DW6k2tCx.js`).

- **2026-11-29 — Implementasi & Verifikasi (`Done`):**
  - Mengimplementasikan `GamificationService` (`calculateStudentPointsAndStreaks()`, `getLeaderboards()`, cache `pagibagi.gamification.leaderboards.v1`, dan `invalidateCache()` pada `VerificationService::verifySubmission()`), `GamificationController` (`index`, `updateLeaderboardPrivacy`), serta mengintegrasikan data peringkat Rombel/Rayon ke `HomeController` dan Kartu Cap Jumat ke `ProfileController`.
  - Membangun view `resources/views/gamifikasi/index.blade.php` serta partial `kartu-cap-jumat.blade.php` & `folder-leaderboard.blade.php` sesuai `docs/design.md` Bagian 5.6, mengintegrasikannya ke `siswa/profil/index.blade.php` dan `home.blade.php` (tanpa tab Siswa di `/`).
  - Menambahkan 4 feature test pada `tests/Feature/Gamification/GamificationTest.php`; hasil `php artisan test`: `155 passed (1422 assertions)`, `vendor/bin/pint` passed, dan `npm run build` berhasil.

## 12. Definition of Done

- [x] Sinkronisasi kolom `users.show_on_leaderboard` di `erd_PagiBagi.md` & `DB-01` selesai dan ter-migrate.
- [x] `GamificationController` dan `GamificationService` selesai diimplementasi (beserta invalidasi cache di `VerificationService` `US-11` dan integrasi Rombel/Rayon di `HomeController` `US-22`).
- [x] Route `/gamifikasi` dan `/siswa/profil/privasi-peringkat` terdaftar di `routes/web.php`.
- [x] View `gamifikasi/index.blade.php` beserta partial `kartu-cap-jumat.blade.php` & `folder-leaderboard.blade.php` selesai dibangun mengikuti 100% `docs/design.md` Bagian 5.6.
- [x] Seluruh automated test pada `GamificationTest` lulus 100% (`php artisan test`).
- [ ] Pengujian manual Kartu Cap Jumat 4×2 di `/siswa/profil`, Papan Peringkat 2 tab (`Rombel` & `Rayon`), 4 lencana, dan toggle opt-out lulus tanpa error.
- [x] Dokumentasi tiket di Notion dan file lokal `docs/tickets/US-24-gamifikasi-siswa-rombel-rayon.md` diperbarui sesuai implementasi aktual dan status diubah menjadi `Done` (`Start value: 100`, `End value: 100`).
