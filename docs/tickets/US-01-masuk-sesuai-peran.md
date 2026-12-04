# US-01: Masuk Sesuai Peran (Login, Logout & Proteksi Peran)

- **Kode User Story:** `US-01` (PRD Bagian E — Stories 1.a, Prioritas PRD: **Must**)
- **Status:** `Done`
- **Priority:** `High`
- **Progress:** `Start value: 100` / `End value: 100`
- **Notion Ticket:** [US-01: Masuk Sesuai Peran (Login, Logout & Proteksi Peran)](https://app.notion.com/p/423269c75b52815c9f0bef114f98f124)
- **Dependensi / Prasyarat:** [DB-01: Fondasi Database 11 Tabel ERD, Model Eloquent & Seeder Awal](DB-01-fondasi-database-erd-dan-seeder.md) (migrasi lengkap tabel `rayons`, `rombels`, `users`, `sessions`, dll. + seeder akun awal 4 peran) harus diselesaikan terlebih dahulu sebelum implementasi tiket ini dijalankan.
- **Acuan Desain:** `docs/design.md` (*Warm Editorial & Pastoral School*)
- **Acuan Arsitektur:** `docs/arsitektur-dan-struktur-folder.md` & `docs/erd_PagiBagi.md`

---

## 1. Objective

Membangun sistem autentikasi, otorisasi berbasis 4 peran, penggantian kata sandi awal wajib (`must_change_password`), dan manajemen sesi untuk aplikasi **PagiBagi (Pagi Berbagi)** sehingga setiap pengguna (`siswa`, `sekretaris`, `guru_pj`, `kepala_sekolah`) dapat masuk menggunakan **NIS / NIP / Email** dan langsung diarahkan ke ruang kerja sesuai perannya, sementara akses ke halaman peran lain ditolak dengan halaman error kustom **HTTP 403**.

**Cakupan Utama:**
- Login terpadu dengan satu kolom identitas serbaguna (`NIS / NIP / Email`) + kata sandi (tanpa fitur pendaftaran mandiri `/register` dan tanpa *Remember Me* agar batas sesi idle 2 jam selalu aktif).
- Penolakan login yang jelas bagi akun nonaktif (`is_active = false`) maupun akun terhapus lembut (`deleted_at IS NOT NULL`).
- Pencegatan wajib ganti kata sandi pertama kali (`must_change_password = true`) pada middleware `isLoggedIn` sebelum pengguna dapat mengakses fitur apa pun.
- Sistem 3 middleware inti (`isGuest`, `isLoggedIn`, `role`) yang terdaftar di `bootstrap/app.php`.
- Redirect pasca-login ke URL tujuan sesuai peran (`/siswa/profil`, `/sekretaris/setoran`, `/guru-pj/verifikasi`, `/kepala-sekolah/persetujuan`) dilengkapi halaman placeholder bersih & tombol keluar (logout) agar seluruh alur dapat diuji *end-to-end*.
- Tampilan halaman login, ganti kata sandi, dan halaman error kustom `errors/403.blade.php` yang mematuhi sistem desain `docs/design.md`.

---

## 2. Acceptance Criteria

- [x] Pengguna dapat membuka `/login` dan masuk menggunakan **NIS** (siswa/sekretaris) atau **NIP** atau **Email** (guru PJ/kepala sekolah) beserta kata sandi melalui satu kolom input `identifier`.
- [x] Tidak tersedia rute atau tautan pendaftaran mandiri (`/register`); halaman login menampilkan informasi *"Lupa kata sandi? Hubungi Guru PJ untuk reset kata sandi."*
- [x] Kata sandi tersimpan dalam bentuk hash (`bcrypt` / cast `'password' => 'hashed'` pada model `User`) dan tidak pernah disimpan atau ditampilkan dalam plaintext.
- [x] Login untuk akun dengan `is_active = false` ditolak dengan pesan error berbahasa Indonesia yang jelas (*"Akun Anda sedang dinonaktifkan. Hubungi Guru PJ untuk informasi lebih lanjut."*).
- [x] Akun yang dinonaktifkan di tengah sesi aktif otomatis di-logout saat melakukan request berikutnya dan diarahkan ke `/login` dengan pesan error yang jelas.
- [x] Setelah login berhasil, session ID diregenerasi (`$request->session()->regenerate()`) dan pengguna diarahkan ke halaman sesuai perannya:
  - `siswa` → `/siswa/profil`
  - `sekretaris` → `/sekretaris/setoran`
  - `guru_pj` → `/guru-pj/verifikasi`
  - `kepala_sekolah` → `/kepala-sekolah/persetujuan`
- [x] Akun dengan `must_change_password = true` otomatis dicegat oleh middleware `isLoggedIn` dan diarahkan ke `/ganti-kata-sandi` sebelum dapat mengakses fitur atau URL lain (kecuali `/ganti-kata-sandi` dan `/logout`).
- [x] Validasi kata sandi baru pada `/ganti-kata-sandi` menegakkan: minimal 8 karakter, konfirmasi cocok, wajib berbeda dari kata sandi saat ini, dan tidak boleh sama dengan NIS, NIP, atau Email pengguna sendiri. Setelah berhasil, `must_change_password` berubah menjadi `false` dan pengguna diarahkan ke dashboard perannya.
- [x] Mengakses halaman milik peran lain menghasilkan respons **HTTP 403** yang merender halaman kustom `resources/views/errors/403.blade.php` bergaya `docs/design.md`.
- [x] Pengguna dapat keluar (logout) melalui menu profil (`POST /logout`), sesi di-invalidate, CSRF token diregenerasi, dan diarahkan kembali ke beranda `/` (`route('home')`).
- [x] Rute `POST /login` dilindungi rate limiter `throttle:5,1` untuk mencegah *brute-force*.
- [x] Sesi berakhir otomatis setelah tidak aktif selama **2 jam** (`SESSION_LIFETIME=120`, tanpa fitur *Remember Me*).
- [x] Seluruh tampilan (`/` landing page, `/login`, `/ganti-kata-sandi`, `errors/403.blade.php`, dan placeholder dashboard 4 peran) menggunakan logo resmi Pagi Berbagi (`public/images/logo-pagibagi.svg` via `<x-brand-logo />`) dan mengikuti visual mockup referensi & `docs/design.md`.

---

## 3. Table

> **Catatan Dependensi:** Pembuatan migrasi fisik seluruh 11 tabel ERD (termasuk `rayons`, `rombels`, dan perluasan tabel `users`) dikerjakan pada **Tiket Fondasi Database** sebelum implementasi tiket ini. Bagian berikut mendokumentasikan struktur kolom yang dikonsumsi dan diperbarui oleh fitur `US-01`.

### 3.1. Tabel `users` (Konsumsi & Update oleh US-01)

| Kolom | Tipe Data | Constraint | Penggunaan di US-01 |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | `PK`, AI | Identitas sesi autentikasi (`sessions.user_id`) |
| `name` | `varchar(255)` | `NOT NULL` | Ditampilkan pada menu profil & sapaan placeholder dashboard |
| `email` | `varchar(255)` | `NULLABLE`, `UNIQUE` | Identifier login (terutama `guru_pj` & `kepala_sekolah`) |
| `nis` | `varchar(50)` | `NULLABLE`, `UNIQUE` | Identifier login (`siswa` & `sekretaris`) |
| `nip` | `varchar(50)` | `NULLABLE`, `UNIQUE` | Identifier login (`guru_pj` & `kepala_sekolah`) |
| `password` | `varchar(255)` | `NOT NULL` | Hash kata sandi (`bcrypt`); diperbarui di `/ganti-kata-sandi` |
| `role` | `enum` | `'siswa'`, `'sekretaris'`, `'guru_pj'`, `'kepala_sekolah'` | Penentu tujuan redirect pasca-login & otorisasi middleware `role` |
| `phone` | `varchar(30)` | `NULLABLE` | Atribut profil pada Model `User` |
| `avatar_path` | `varchar(255)` | `NULLABLE` | Avatar di menu profil |
| `rayon_id` | `bigint unsigned` | `NULLABLE`, `FK -> rayons.id` (`SET NULL`) | Relasi `belongsTo(Rayon::class)` pada Model `User` |
| `rombel_id` | `bigint unsigned` | `NULLABLE`, `FK -> rombels.id` (`SET NULL`) | Relasi `belongsTo(Rombel::class)` pada Model `User` |
| `is_active` | `boolean` | `DEFAULT true` | Diperiksa saat login & di middleware `isLoggedIn` |
| `must_change_password` | `boolean` | `DEFAULT true` | Diperiksa di middleware `isLoggedIn`; diubah menjadi `false` setelah ganti password |
| `deleted_at` | `timestamp` | `NULLABLE` | Soft delete (`SoftDeletes` pada Model `User`); akun terhapus tidak bisa login |
| `created_at` / `updated_at` | `timestamp` | `NULLABLE` | Timestamp standar Eloquent |

### 3.2. Tabel `sessions` (Bawaan Laravel — Driver Database)

| Kolom | Tipe Data | Keterangan |
| :--- | :--- | :--- |
| `id` | `varchar(255)` (`PK`) | Session ID (diregenerasi saat login & dihapus saat logout) |
| `user_id` | `bigint unsigned` (`NULLABLE`, `INDEX`) | Relasi ke `users.id` |
| `ip_address` | `varchar(45)` (`NULLABLE`) | Alamat IP klien |
| `user_agent` | `text` (`NULLABLE`) | Informasi browser |
| `payload` | `longtext` | Data sesi ter-serialisasi |
| `last_activity` | `int` (`INDEX`) | Acuan idle timeout 120 menit (`SESSION_LIFETIME=120`) |

### 3.3. Konfigurasi Model `App\Models\User`
- Menggunakan PHP 8 Attributes `#[Fillable([...])]` dan `#[Hidden(['password', 'remember_token'])]`.
- Menggunakan trait `SoftDeletes` selain `HasFactory` dan `Notifiable`.
- Cast: `'password' => 'hashed'`, `'is_active' => 'boolean'`, `'must_change_password' => 'boolean'`.
- Helper method di Model `User`: `dashboardRouteName(): string` yang memetakan `role` ke named route tujuan.

---

## 4. Controller & Route

### 4.1. Middleware & Registrasi (`bootstrap/app.php`)

| Alias | Class | Tanggung Jawab |
| :--- | :--- | :--- |
| `isGuest` | `App\Http\Middleware\IsGuest` | Jika `Auth::check()` bernilai `true`, redirect ke dashboard sesuai peran (`Auth::user()->dashboardRouteName()`). |
| `isLoggedIn` | `App\Http\Middleware\IsLoggedIn` | 1) Cek `Auth::check()`; jika belum login → redirect `/login` + flash `error`. 2) Cek `$user->is_active` (dan tidak soft-deleted); jika nonaktif → logout, invalidate session, redirect `/login` + flash `error`. 3) Cek `$user->must_change_password`; jika `true` dan route bukan `password.change.*` atau `logout` → redirect ke `route('password.change.edit')`. |
| `role` | `App\Http\Middleware\CheckRole` | Menerima variadic parameter `string ...$roles`. Jika `!in_array($request->user()->role, $roles, true)` → `abort(403)`. |

### 4.2. Daftar Route (`routes/web.php`)

| HTTP | URL | Named Route | Controller@Method | Middleware |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/login` | `login` | `UserController@showLogin` | `isGuest` |
| `POST` | `/login` | `login.authenticate` | `UserController@authenticate` | `isGuest`, `throttle:5,1` |
| `POST` | `/logout` | `logout` | `UserController@logout` | `isLoggedIn` |
| `GET` | `/ganti-kata-sandi` | `password.change.edit` | `UserController@showChangePassword` | `isLoggedIn` |
| `PUT` | `/ganti-kata-sandi` | `password.change.update` | `UserController@updatePassword` | `isLoggedIn`, `throttle:5,1` |
| `GET` | `/siswa/profil` | `siswa.profil.index` | `DashboardController@siswa` *(placeholder US-01)* | `isLoggedIn`, `role:siswa` |
| `GET` | `/sekretaris/setoran` | `sekretaris.setoran.index` | `DashboardController@sekretaris` *(placeholder US-01)* | `isLoggedIn`, `role:sekretaris` |
| `GET` | `/guru-pj/verifikasi` | `guru-pj.verifikasi.index` | `DashboardController@guruPj` *(placeholder US-01)* | `isLoggedIn`, `role:guru_pj` |
| `GET` | `/kepala-sekolah/persetujuan` | `kepala-sekolah.persetujuan.index` | `DashboardController@kepalaSekolah` *(placeholder US-01)* | `isLoggedIn`, `role:kepala_sekolah` |

> **Catatan:** Rute placeholder dashboard pada `DashboardController` nantinya akan digantikan oleh Controller fitur masing-masing (`ProfileController`, `CollectionSubmissionController`, `VerificationController`, `ApprovalController`) dengan mempertahankan URL dan named route yang sama.

### 4.3. Aturan Validasi di `App\Http\Controllers\UserController`

- **`authenticate(Request $request)`:**
  - `identifier`: `required|string|max:255` (di-`trim` sebelum query).
  - `password`: `required|string`.
  - Pencarian user: `User::where('email', $id)->orWhere('nis', $id)->orWhere('nip', $id)->first()` (otomatis mengecualikan akun `deleted_at IS NOT NULL` karena `SoftDeletes`).
  - Cek urutan:
    1. Jika user tidak ditemukan atau `!Hash::check($password, $user->password)` → `back()->withErrors(['identifier' => 'NIS/NIP/Email atau kata sandi tidak sesuai.'])->onlyInput('identifier')`.
    2. Jika `!$user->is_active` → `back()->withErrors(['identifier' => 'Akun Anda sedang dinonaktifkan. Hubungi Guru PJ untuk informasi lebih lanjut.'])->onlyInput('identifier')`.
    3. Login `Auth::login($user, false)` (explicit `remember = false`), `$request->session()->regenerate()`.
    4. Jika `$user->must_change_password` → `redirect()->route('password.change.edit')`.
    5. Selain itu → `redirect()->route($user->dashboardRouteName())`.
- **`updatePassword(Request $request)`:**
  - `current_password`: `required|string|current_password` (pesan Bahasa Indonesia: *"Kata sandi saat ini tidak sesuai."*).
  - `password`: `required|string|min:8|confirmed` + custom closure validation:
    - Tidak boleh sama dengan kata sandi saat ini (`Hash::check($value, $user->password)`).
    - Tidak boleh sama persis (case-insensitive) dengan `$user->nis`, `$user->nip`, atau `$user->email` (jika terisi).
  - Simpan `$user->update(['password' => $validated['password'], 'must_change_password' => false])`, regenerasi sesi, redirect ke `route($user->dashboardRouteName())` dengan flash `success`.
- **`logout(Request $request)`:**
  - `Auth::logout()`, `$request->session()->invalidate()`, `$request->session()->regenerateToken()`, redirect ke `route('home')` (`/`) dengan flash `success`.

---

## 5. View (Blade)

Seluruh halaman mengikuti **Design System `docs/design.md`** (*Warm Editorial & Pastoral School*, token CSS di `resources/css/app.css` dengan Tailwind v4 + Vite):

| File Blade | Layout Induk | Elemen & Panduan Visual (`docs/design.md`) |
| :--- | :--- | :--- |
| `resources/css/app.css` | — | Definisi CSS variables `--pb-cream` (`#FAF5EB`), `--pb-sand` (`#EFE8D8`), `--pb-sky-main` (`#74A8DA`), `--pb-coral` (`#E87B5A`), `--pb-navy` (`#232F3A`), `--pb-notebook-border` (`#2C343C`), `--pb-divider` (`#DDD5C7`), font `Plus Jakarta Sans` & `Fraunces`. |
| `resources/views/layouts/guest.blade.php` | — | Layout khusus halaman autentikasi & error: latar `#FAF5EB`, aksen halus langit pagi / ornamen organik, header ringkas berlogo kotak putih **Pagi Berbagi** + tautan *"← Kembali ke Beranda"*, konten terpusat (`max-w-md`), tanpa navbar/footer penuh. |
| `resources/views/login.blade.php` | `layouts.guest` | Kartu buku catatan `#FFFFFF` ber-border `1.5px solid #2C343C` (`rounded-xl`, `shadow-[0_3px_0_#2C343C]`), eyebrow terracotta `PORTAL AKUN PAGI BERBAGI`, judul H2 *"Masuk ke Akun Anda"*, input `identifier` (`NIS / NIP / Email`) + `password` (dengan toggle tampilkan/sembunyikan sandi), tombol pill primary Terracotta `#E87B5A` (*"Masuk →"*), alert error soft coral (`#FCEAE3` border `#F2C2B0`), dan catatan bawah *"Lupa kata sandi? Hubungi Guru PJ untuk reset kata sandi."* |
| `resources/views/auth/change-password.blade.php` | `layouts.guest` | Kartu buku catatan `#FFFFFF` border `#2C343C`, banner info soft sky blue (`#E7F1FC`) menjelaskan wajib ganti kata sandi awal sebelum melanjutkan, field `Kata Sandi Saat Ini`, `Kata Sandi Baru` (min. 8 karakter), `Konfirmasi Kata Sandi Baru`, tombol primary Terracotta *"Simpan Kata Sandi Baru"*, serta tombol sekunder/form `POST /logout` jika pengguna ingin keluar. |
| `resources/views/errors/403.blade.php` *(beserta `401`, `404`, `419`, `429`, `500`, `503`)* | `layouts.guest` | Halaman kustom HTTP 403 (dan halaman error status lainnya) bergaya `design.md`: kode status dengan font serif editorial (`Fraunces`), judul *"Akses Halaman Tidak Diizinkan"*, penjelasan ramah bahwa halaman tersebut khusus untuk peran lain, serta tombol kembali ke dashboard sesuai peran (jika login) atau ke beranda. |
| `resources/views/layouts/app.blade.php` | — | Master layout internal awal (latar `#FAF5EB`, header/navbar internal ringkas berlatar `#EFE8D8` atau `#FFFFFF` ber-border `#DDD5C7` menampilkan nama pengguna, badge peran, dan menu profil dengan tombol `POST /logout`). |
| `resources/views/siswa/profil/index.blade.php`, `sekretaris/setoran/index.blade.php`, `guru-pj/verifikasi/index.blade.php`, `kepala-sekolah/persetujuan/index.blade.php` | `layouts.app` | Halaman placeholder bersih per peran dengan badge peran, sapaan pengguna, dan keterangan modul yang akan dibangun pada tiket fitur terkait (US-23, US-04, US-10, US-15/17). |

---

## 6. Flow

```mermaid
flowchart TD
    A(["Pengguna buka /login"]) --> B{"Sudah login?"}
    B -- Ya --> R["Middleware isGuest:<br/>Redirect ke dashboard peran"]
    B -- Tidak --> C["Isi NIS/NIP/Email + Kata Sandi<br/>POST /login (throttle:5,1)"]
    C --> D{"Validasi & cocokkan user<br/>(email / nis / nip + hash)?"}
    D -- Tidak cocok --> E["Kembali ke /login<br/>Error: kredensial tidak sesuai"]
    D -- Cocok --> F{"is_active == true?"}
    F -- Tidak --> G["Kembali ke /login<br/>Error: akun dinonaktifkan"]
    F -- Ya --> H["Auth::login(user, false)<br/>Regenerasi session"]
    H --> I{"must_change_password<br/>== true?"}
    I -- Ya --> J["Redirect ke /ganti-kata-sandi<br/>(Dicegat isLoggedIn di semua route lain)"]
    J --> K["Submit kata sandi baru<br/>(min 8, != lama, != NIS/NIP/Email)"]
    K --> L["Update hash password &<br/>must_change_password = false"]
    L --> M["Redirect ke dashboard peran"]
    I -- Tidak --> M
    M --> N{"Akses halaman<br/>milik peran lain?"}
    N -- Ya --> O["Middleware role -> abort(403)<br/>Render errors/403.blade.php"]
    N -- Sesuai peran --> P["Tampilkan halaman peran"]
    P --> Q["Klik Keluar -> POST /logout<br/>Invalidate session -> / (home)"]
```

---

## 7. Code / Example

### 7.1. Registrasi Middleware (`bootstrap/app.php`)

```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->alias([
        'isGuest' => \App\Http\Middleware\IsGuest::class,
        'isLoggedIn' => \App\Http\Middleware\IsLoggedIn::class,
        'role' => \App\Http\Middleware\CheckRole::class,
    ]);
})
```

### 7.2. Middleware `IsLoggedIn` (`app/Http/Middleware/IsLoggedIn.php`)

```php
public function handle(Request $request, Closure $next): Response
{
    if (! Auth::check()) {
        return redirect()->route('login')
            ->with('error', 'Silakan masuk terlebih dahulu untuk mengakses halaman tersebut.');
    }

    $user = $request->user();

    if (! $user->is_active) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('error', 'Akun Anda sedang dinonaktifkan. Hubungi Guru PJ untuk informasi lebih lanjut.');
    }

    if ($user->must_change_password && ! $request->routeIs('password.change.*', 'logout')) {
        return redirect()->route('password.change.edit')
            ->with('info', 'Demi keamanan, silakan ganti kata sandi awal Anda terlebih dahulu.');
    }

    return $next($request);
}
```

### 7.3. Middleware `CheckRole` (`app/Http/Middleware/CheckRole.php`)

```php
public function handle(Request $request, Closure $next, string ...$roles): Response
{
    if (! $request->user() || ! in_array($request->user()->role, $roles, true)) {
        abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
    }

    return $next($request);
}
```

### 7.4. Helper Mapping Dashboard pada `App\Models\User`

```php
public function dashboardRouteName(): string
{
    return match ($this->role) {
        'siswa' => 'siswa.profil.index',
        'sekretaris' => 'sekretaris.setoran.index',
        'guru_pj' => 'guru-pj.verifikasi.index',
        'kepala_sekolah' => 'kepala-sekolah.persetujuan.index',
        default => 'home',
    };
}
```

---

## 8. Edge Cases

| Skenario Edge Case | Perilaku Sistem yang Diharapkan |
| :--- | :--- |
| Input `identifier` mengandung spasi di awal/akhir atau huruf kapital berbeda pada email | Lakukan `trim($identifier)` sebelum query; cocokkan email secara case-insensitive. |
| Akun nonaktif (`is_active = false`) memasukkan password **benar** vs **salah** | Jika password salah → tetap tampilkan pesan kredensial salah (tidak membocorkan status akun). Jika password benar tapi `is_active = false` → tampilkan pesan akun dinonaktifkan secara jelas. |
| Akun dinonaktifkan oleh Guru PJ saat pengguna masih memiliki sesi login aktif | Request berikutnya otomatis dicegat oleh `IsLoggedIn`, sesi dihapus (`invalidate`), dan diarahkan ke `/login` dengan pesan akun dinonaktifkan. |
| Akun terhapus lembut (`deleted_at IS NOT NULL`) mencoba login | Trait `SoftDeletes` mengecualikan baris tersebut sehingga login ditolak dengan pesan kredensial tidak sesuai. |
| Pengguna dengan `must_change_password = true` mengetik langsung URL `/siswa/profil` atau `/sekretaris/setoran` | `IsLoggedIn` mencegat request dan mengalihkan kembali ke `/ganti-kata-sandi`, sambil tetap mengizinkan `POST /logout`. |
| Pengguna mencoba mengganti kata sandi baru sama dengan kata sandi awal atau sama dengan NIS/NIP/Email miliknya | Validasi menolak dengan pesan error spesifik berbahasa Indonesia; `must_change_password` tetap `true`. |
| Percobaan login gagal melebihi 5 kali dalam 1 menit | Middleware `throttle:5,1` memblokir request sementara (HTTP 429) untuk melindungi dari brute-force. |
| Pengguna yang sudah login membuka `/login` | Middleware `isGuest` mengalihkan ke dashboard sesuai perannya (atau ke `/ganti-kata-sandi` jika `must_change_password = true`). |
| Pengguna mencoba membuka `/register` | Tidak ada rute `/register` (menghasilkan 404). |
| Pengguna idle lebih dari 120 menit (2 jam) | Sesi kedaluwarsa di tabel `sessions`; request berikutnya pada rute `isLoggedIn` diarahkan ke `/login`. |
| Logout diakses dengan metode `GET` | Ditolak (405 Method Not Allowed) karena `/logout` wajib `POST` + `@csrf` untuk mencegah serangan Logout CSRF. |

---

## 9. Testing

Pengujian otomatis ditulis menggunakan PHPUnit (`tests/Feature/Auth/LoginTest.php`, `tests/Feature/Auth/ChangePasswordTest.php`, `tests/Feature/Auth/RoleAccessTest.php`) dengan `RefreshDatabase` (lulus **24 test, 197 assertions** bersama suite `DB-01` & `ExampleTest`):

- [x] **Login dengan NIS (siswa & sekretaris):** Siswa masuk via NIS → redirect `/siswa/profil`; Sekretaris masuk via NIS → redirect `/sekretaris/setoran`.
- [x] **Login dengan NIP dan Email (guru PJ & kepala sekolah):** Guru PJ masuk via NIP maupun Email (case-insensitive + trim) → redirect `/guru-pj/verifikasi`; Kepala Sekolah masuk via NIP maupun Email → redirect `/kepala-sekolah/persetujuan`.
- [x] **Kredensial salah & validasi kosong:** Menampilkan validation error dan tidak terautentikasi.
- [x] **Akun nonaktif (`is_active = false`):** Login ditolak dengan pesan jelas; akun yang dinonaktifkan di tengah sesi otomatis ter-logout pada request berikutnya.
- [x] **Akun soft-deleted (`deleted_at != null`):** Login ditolak.
- [x] **Wajib ganti kata sandi (`must_change_password = true`):**
  - Login pertama redirect ke `/ganti-kata-sandi`.
  - Akses langsung ke dashboard peran dicegat kembali ke `/ganti-kata-sandi`.
  - Gagal jika password baru < 8 karakter, konfirmasi tidak cocok, sama dengan password lama, atau sama dengan NIS/NIP/Email.
  - Berhasil ganti password → hash diperbarui, `must_change_password` menjadi `false`, redirect ke dashboard peran.
- [x] **Proteksi peran (HTTP 403):** Siswa membuka `/sekretaris/setoran`, `/guru-pj/verifikasi`, `/kepala-sekolah/persetujuan` → status 403 dan merender teks halaman kustom `errors/403.blade.php` (beserta seluruh kombinasi lintas 4 peran).
- [x] **Guest redirect (`isGuest`):** User login yang membuka `GET /login` diarahkan ke dashboard perannya (atau `/ganti-kata-sandi` jika `must_change_password = true`).
- [x] **Rate limiting (`throttle:5,1`):** Request `POST /login` ke-6 dalam 1 menit mengembalikan status 429.
- [x] **Logout (`POST /logout`):** Sesi terhapus, user menjadi guest, redirect ke `/` (`route('home')`); `GET /logout` mengembalikan 405; `/register` mengembalikan 404.
- [x] **Session lifetime & tanpa Remember Me:** Memastikan `remember_token` tetap `null` saat login dan `config('session.lifetime') === 120`.
- [ ] **Manual Browser Visual Check:** Verifikasi visual langsung di browser untuk `/`, `/login`, `/ganti-kata-sandi`, `/errors/403`, dan 4 dashboard peran pada viewport desktop & mobile.

---

## 10. Deployment

1. Pastikan **Tiket Fondasi Database** (migrasi 11 tabel ERD & seeder akun awal Guru PJ + Kepala Sekolah) telah dijalankan di environment target:
   ```bash
   php artisan migrate
   php artisan db:seed
   ```
2. Verifikasi konfigurasi `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_DATABASE=pagbagi
   SESSION_DRIVER=database
   SESSION_LIFETIME=120
   ```
3. Build aset frontend (Tailwind v4 + token `docs/design.md`):
   ```bash
   npm install && npm run build
   ```
4. Bersihkan dan optimalkan cache konfigurasi & route saat deploy produksi:
   ```bash
   php artisan optimize:clear
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

---

## 11. Changelog & Catatan

- **2026-11-25 — Pembuatan Tiket (Backlog / `Not started`):**
  - Spesifikasi tiket `US-01` disusun berdasarkan `docs/prd_PagiBagi.md`, `docs/erd_PagiBagi.md`, `docs/design.md`, dan hasil sesi penyelarasan desain (`/grill-me`).
  - Keputusan arsitektur penting yang disepakati:
    1. Migrasi seluruh 11 tabel ERD dipisahkan ke tiket fondasi database tersendiri sebagai prasyarat `US-01`.
    2. Middleware disederhanakan menjadi 3 alias: `isGuest`, `isLoggedIn` (termasuk cek `is_active` & pencegatan `must_change_password`), dan `role` (multi-peran, mengembalikan HTTP 403 ke halaman kustom `errors/403.blade.php`).
    3. URL tujuan 4 peran memakai prefix `kebab-case` (`/siswa/profil`, `/sekretaris/setoran`, `/guru-pj/verifikasi`, `/kepala-sekolah/persetujuan`) dengan placeholder bersih di `US-01`.
    4. Login memakai 1 input serbaguna (`NIS / NIP / Email`) tanpa *Remember Me* agar idle timeout 2 jam selalu aktif.
    5. Layout auth khusus `layouts/guest.blade.php` bergaya *Tactile Notebook* (`docs/design.md`).

- **2026-12-04 — Sinkronisasi Dokumentasi & Perilaku Logout:**
  - Memastikan seluruh halaman error kustom (`401`, `403`, `404`, `419`, `429`, `500`, `503`) tercatat lengkap, memperbarui standar redirect pasca-logout ke beranda `/` (`route('home')`) pada `UserController@logout` beserta test terkait, dan menyeragamkan pengiriman data controller ke Blade dengan `compact(...)`.
  - Mengimplementasi middleware `IsGuest`, `IsLoggedIn`, dan `CheckRole` yang didaftarkan sebagai alias `isGuest`, `isLoggedIn`, dan `role` di `bootstrap/app.php`.
  - Mengimplementasi `UserController`, `DashboardController`, `HomeController`, method `User::dashboardRouteName()` & `User::roleLabel()`, View Components `Navbar` & `Footer`, serta seluruh route autentikasi & peran di `routes/web.php`.
  - Mengintegrasikan logo resmi Pagi Berbagi (`public/images/logo-pagibagi.svg` & `resources/views/components/brand-logo.blade.php`) dan menyelaraskan tampilan `home.blade.php` (landing page), `login.blade.php` (split layout langit pagi & form krem), `layouts/app.blade.php` + 4 dashboard placeholder peran (sky header + floating card), `auth/change-password.blade.php`, dan `errors/403.blade.php` dengan mockup referensi dan `docs/design.md`.
  - Menjalankan `npm run build` (sukses), `vendor/bin/pint --test` (passed), dan `php artisan test` (**24 passed, 197 assertions** termasuk `LoginTest`, `ChangePasswordTest`, dan `RoleAccessTest`).

---

## 12. Definition of Done

- [x] Seluruh prasyarat (Tiket Fondasi Database 11 tabel ERD + seeder akun 4 peran) sudah tersedia dan berjalan di MySQL.
- [x] Middleware `isGuest`, `isLoggedIn`, dan `role` terimplementasi dan terdaftar di `bootstrap/app.php`.
- [x] `UserController`, `DashboardController` (placeholder 4 peran), `HomeController`, dan seluruh route autentikasi & peran di `routes/web.php` selesai diimplementasi.
- [x] Halaman `home.blade.php`, `layouts/guest.blade.php`, `login.blade.php`, `auth/change-password.blade.php`, `errors/403.blade.php`, `layouts/app.blade.php`, komponen `<x-brand-logo />`, `<x-navbar />`, `<x-footer />`, dan 4 halaman placeholder peran selesai dibangun sesuai gambar referensi & `docs/design.md`.
- [x] Seluruh unit & feature test otomatis lulus 100% (`php artisan test`: 24 passed, 197 assertions).
- [x] Build aset frontend (`npm run build`) dan cek gaya kode (`vendor/bin/pint --test`) lulus tanpa error.
- [x] Dokumentasi tiket di Notion dan file lokal `docs/tickets/US-01-masuk-sesuai-peran.md` diperbarui sesuai implementasi aktual dan status diubah menjadi `Done` (`Start value: 100`, `End value: 100`).
