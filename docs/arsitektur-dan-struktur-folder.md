# Arsitektur & Struktur Folder Projek PagBagi (Laravel + MySQL)

Dokumen ini menjadi acuan standar struktur folder, pola arsitektur, serta cara kerja keterhubungan antar lapisan di projek **PagBagi**. Struktur ini diadopsi dari projek Laravel sebelumnya dan disesuaikan untuk berjalan di **Laravel 13** dengan database **MySQL**.

---

## 1. Gambaran Umum Arsitektur

Projek ini menggunakan pola **Laravel MVC (Model–View–Controller)** yang diperluas dengan beberapa lapisan pendukung agar kode tetap rapi, modular, dan mudah dirawat:

| Lapisan | Lokasi Folder | Peran Utama |
| :--- | :--- | :--- |
| **Routing** | `routes/` | Memetakan URL & HTTP method ke Controller serta mengelompokkan hak akses. |
| **Middleware** | `app/Http/Middleware/` | Gerbang autentikasi, wajib ganti kata sandi, & otorisasi 4 peran (`isGuest`, `isLoggedIn`, `role`) sebelum request masuk ke Controller. |
| **Controllers** | `app/Http/Controllers/` | Menerima request, melakukan validasi, mengoordinasikan Model/Service/Export, lalu mengembalikan Response. |
| **Models** | `app/Models/` | Representasi tabel MySQL (Eloquent ORM), definisi atribut (`#[Fillable]`, `#[Hidden]`), dan relasi antar tabel. |
| **Services** | `app/Services/` | Memisahkan logika bisnis kompleks atau integrasi pihak ketiga (mis. payment gateway / API eksternal) dari Controller. |
| **Exports** | `app/Exports/` | Menangani logika ekspor data (mis. ke Excel `.xlsx`) lengkap dengan format kolom dan styling. |
| **View Components** | `app/View/Components/` | Logika PHP untuk komponen UI global yang dipakai berulang (mis. `Navbar`, `Footer`). |
| **Views & Assets** | `resources/` | Template tampilan Blade (Layout, Components, Admin, User, Public) serta aset CSS/JS. |
| **Database** | `database/` | Definisi skema tabel MySQL (`migrations/`), data awal (`seeders/`), dan data dummy/uji (`factories/`). |
| **Bootstrap** | `bootstrap/app.php` | Konfigurasi inti Laravel 13, termasuk pendaftaran alias Middleware dan routing. |

---

## 2. Blueprint Struktur Folder Projek

Berikut adalah struktur direktori standar yang akan diterapkan pada projek **PagBagi**:

```text
PagBagi/
├── app/
│   ├── Exports/                       # Kelas ekspor data (mis. Excel per resource)
│   │   └── <Resource>Export.php
│   ├── Http/
│   │   ├── Controllers/               # Pengendali alur request per domain/resource
│   │   │   ├── Controller.php         # Base controller
│   │   │   ├── HomeController.php     # Halaman publik (beranda, pencarian, filter)
│   │   │   ├── UserController.php     # Auth (login, logout, ganti kata sandi awal — tanpa daftar mandiri)
│   │   │   └── <Resource>Controller.php
│   │   └── Middleware/                # Filter akses kustom
│   │       ├── CheckRole.php          # Otorisasi 4 peran (siswa, sekretaris, guru_pj, kepala_sekolah) -> abort(403)
│   │       ├── IsGuest.php            # Hanya mengizinkan pengunjung yang belum login
│   │       └── IsLoggedIn.php         # Cek sesi login, akun aktif (is_active), & paksa ganti sandi (must_change_password)
│   ├── Models/                        # Eloquent Model (1 model = 1 tabel MySQL)
│   │   ├── User.php
│   │   └── <Entity>.php
│   ├── Providers/
│   │   └── AppServiceProvider.php     # Registrasi service & konfigurasi boot aplikasi
│   ├── Services/                      # Integrasi pihak ketiga / logika bisnis terpisah
│   │   └── <VendorOrDomain>/          # Contoh di referensi: Midtrans/
│   │       ├── <BaseService>.php      # Inisialisasi konfigurasi (dari config/*.php)
│   │       ├── <ActionService>.php    # Pembuatan token / permintaan transaksi
│   │       └── <CallbackService>.php  # Penanganan & verifikasi webhook/callback
│   └── View/
│       └── Components/                # Class-based Blade Components
│           ├── Navbar.php             # Mengambil data global navbar & render view
│           └── Footer.php             # Render komponen footer
│
├── bootstrap/
│   └── app.php                        # Pendaftaran alias middleware (isGuest, isLoggedIn, role)
│
├── database/
│   ├── factories/                     # Factory untuk generate data uji
│   │   └── UserFactory.php
│   ├── migrations/                    # Riwayat skema tabel MySQL secara inkremental
│   │   ├── 0001_01_01_000000_create_users_table.php
│   │   └── YYYY_MM_DD_HHMMSS_<aksi>_<tabel>_table.php
│   └── seeders/                       # Pengisian data awal (akun 4 peran & dana tetap)
│       ├── DatabaseSeeder.php
│       └── UserSeeder.php
│
├── docs/                              # Dokumentasi arsitektur, PRD, ERD, desain, & tiket fitur
│   ├── arsitektur-dan-struktur-folder.md
│   ├── design.md
│   ├── erd_PagiBagi.md
│   ├── prd_PagiBagi.md
│   └── tickets/                       # Salinan lokal tiket Engineering Docs yang sinkron dengan Notion
│       └── US-XX-<slug-fitur>.md
│
├── resources/
│   ├── css/
│   │   └── app.css
│   ├── js/
│   │   └── app.js
│   └── views/
│       ├── layouts/
│       │   ├── app.blade.php          # Master layout publik & internal (<x-navbar />, @yield('content'), <x-footer />)
│       │   └── guest.blade.php        # Layout khusus halaman autentikasi & error bergaya kartu buku catatan (design.md)
│       ├── components/
│       │   ├── navbar.blade.php       # Template dari App\View\Components\Navbar
│       │   └── footer.blade.php       # Template dari App\View\Components\Footer
│       ├── auth/
│       │   └── change-password.blade.php # Halaman wajib ganti kata sandi awal (must_change_password)
│       ├── errors/
│       │   └── 403.blade.php          # Halaman error kustom HTTP 403 (akses peran tidak diizinkan)
│       ├── siswa/                     # Halaman khusus peran siswa (/siswa/profil, dll.)
│       │   └── profil/
│       │       └── index.blade.php
│       ├── sekretaris/                # Halaman khusus peran sekretaris (/sekretaris/setoran, dll.)
│       │   └── setoran/
│       │       └── index.blade.php
│       ├── guru-pj/                   # Halaman khusus peran guru PJ (/guru-pj/verifikasi, akun, pengeluaran, dll.)
│       │   └── verifikasi/
│       │       └── index.blade.php
│       ├── kepala-sekolah/            # Halaman khusus peran kepala sekolah (/kepala-sekolah/persetujuan, dll.)
│       │   └── persetujuan/
│       │       └── index.blade.php
│       ├── home.blade.php             # Halaman publik & autentikasi di root views/
│       └── login.blade.php
│
└── routes/
    ├── web.php                        # Definisi seluruh route aplikasi web
    └── console.php                    # Definisi command Artisan kustom
```

---

## 3. Diagram Alur Kerja & Keterhubungan Antar Folder

Diagram berikut memperlihatkan bagaimana satu HTTP Request mengalir dari browser hingga menghasilkan Response dengan melibatkan seluruh folder di atas:

```mermaid
flowchart TD
    Client["Browser / Client / Webhook"] -->|HTTP Request| Routes["routes/web.php"]
    Routes --> Middleware["app/Http/Middleware/<br/>(IsGuest / IsLoggedIn / CheckRole)<br/>via bootstrap/app.php"]

    Middleware -->|Ditolak| RedirectErr["Redirect ke Login / Ganti Sandi<br/>atau Custom Error 403"]
    Middleware -->|Lolos| Controller["app/Http/Controllers/<br/>(Validasi, Transaksi, Orchestration)"]

    Controller -->|Query & Relasi ORM| Model["app/Models/<br/>(Eloquent + Attributes)"]
    Model <-->|SQL Query| MySQL[("Database MySQL<br/>(Skema dari database/migrations<br/>& data awal database/seeders)")]

    Controller -->|Integrasi Eksternal / Bisnis Kompleks| Service["app/Services/<br/>(Base Config, Action, Callback)"]
    Service <-->|API / Webhook| External["Layanan Pihak Ketiga<br/>(mis. Payment Gateway)"]
    Service -->|Baca/Update Data| Model

    Controller -->|Download Laporan| Export["app/Exports/<br/>(Collection, Heading, Mapping, Style)"]
    Export -->|Ambil Data| Model
    Export -->|File .xlsx| Client

    Controller -->|AJAX DataTables / Webhook| JsonRes["JSON Response"]
    JsonRes --> Client

    Controller -->|Render Halaman| Views["resources/views/<br/>(public / user / admin)"]
    Views -->|@extends| Layout["resources/views/layouts/app.blade.php"]
    Layout -->|&lt;x-navbar /&gt; &amp; &lt;x-footer /&gt;| ViewComp["app/View/Components/<br/>(Navbar.php, Footer.php)"]
    ViewComp -->|Query Data Global| Model
    ViewComp -->|Render| CompBlade["resources/views/components/<br/>(navbar.blade.php, footer.blade.php)"]
    Layout -->|HTML Response| Client
```

---

## 4. Cara Kerja & Keterhubungan Tiap Lapisan

### 4.1. `routes/web.php` ↔ `app/Http/Middleware/` ↔ `bootstrap/app.php`
Semua endpoint web didefinisikan di `routes/web.php` dan dikelompokkan berdasarkan **4 zona akses**:

1. **Zona Publik** (tanpa middleware login):
   - Halaman beranda (`/`), transparansi dana, campaign publik, formulir pengajuan bantuan, dan pelacakan status tiket.
2. **Zona Tamu (`middleware(['isGuest'])`)**:
   - Halaman & aksi `/login` (menggunakan satu input serbaguna `NIS / NIP / Email` + kata sandi, **tanpa pendaftaran mandiri `/register`** sesuai PRD).
   - Rute `POST /login` dilengkapi rate limiter `middleware('throttle:5,1')` untuk mencegah brute-force.
   - Jika user sudah login, `IsGuest` mengarahkan langsung ke dashboard sesuai perannya.
3. **Zona User Login (`middleware(['isLoggedIn'])`)**:
   - Halaman & aksi yang membutuhkan sesi aktif: `/logout` (`POST`), `/ganti-kata-sandi`, serta seluruh grup peran di bawahnya.
   - `IsLoggedIn` menjalankan 3 pemeriksaan berurutan:
     1. Jika belum login → diarahkan ke `login` dengan pesan flash `error`.
     2. Jika akun nonaktif (`is_active = false`) → sesi di-logout/invalidate lalu diarahkan ke `login` dengan pesan error yang jelas.
     3. Jika `must_change_password = true` → dicegat dan diarahkan ke `/ganti-kata-sandi` (hanya rute ganti kata sandi dan `/logout` yang diizinkan sampai kata sandi awal diganti).
4. **Zona Berbasis Peran (`middleware(['isLoggedIn', 'role:<peran>'])`)**:
   - Mendukung 4 peran sesuai PRD (`siswa`, `sekretaris`, `guru_pj`, `kepala_sekolah`) dengan prefix `kebab-case` per peran:
     - `/siswa/...` (`role:siswa`, tujuan awal `/siswa/profil`)
     - `/sekretaris/...` (`role:sekretaris`, tujuan awal `/sekretaris/setoran`)
     - `/guru-pj/...` (`role:guru_pj`, tujuan awal `/guru-pj/verifikasi`)
     - `/kepala-sekolah/...` (`role:kepala_sekolah`, tujuan awal `/kepala-sekolah/persetujuan`)
   - Mendukung rute lintas peran tertentu (mis. ekspor laporan oleh `role:guru_pj,kepala_sekolah`):
     ```php
     Route::prefix('guru-pj')->name('guru-pj.')->middleware(['isLoggedIn', 'role:guru_pj'])->group(function () {
         // Rute custom (seperti export) WAJIB diletakkan SEBELUM Route::resource
         // agar segmen '/export' tidak tertangkap sebagai parameter '{id}'
         Route::get('<resource>/export', [<Resource>Controller::class, 'export'])->name('<resource>.export');
         Route::resource('<resource>', <Resource>Controller::class);
     });
     ```
   - `CheckRole` memeriksa apakah `Auth::user()->role` termasuk dalam parameter peran yang diizinkan. Jika tidak sesuai, sistem memanggil `abort(403)` yang otomatis merender halaman error kustom `resources/views/errors/403.blade.php`.

> **Catatan Laravel 13:** Alias middleware (`isGuest`, `isLoggedIn`, `role`) didaftarkan di `bootstrap/app.php` di dalam `->withMiddleware(function (Middleware $middleware) { $middleware->alias([...]); })`.

---

### 4.2. `app/Http/Controllers/` ↔ `app/Models/` ↔ `database/`
Controller bertindak sebagai koordinator utama:
- **Validasi Input:** Dilakukan langsung dengan `$request->validate([...])` (dapat disertai pesan error berbahasa Indonesia).
- **CRUD & Relasi:** Memanggil Eloquent Model di `app/Models/`. Setiap Model mengikuti gaya Laravel modern:
  - Menggunakan PHP 8 Attributes `#[Fillable([...])]` dan `#[Hidden([...])]` di atas deklarasi class.
  - Mendefinisikan relasi eksplisit dengan return type (`: BelongsTo`, `: HasMany`).
  - Memanfaatkan eager loading (`with(...)`) untuk mencegah N+1 query.
- **Server-Side DataTables:** Pada halaman index admin maupun riwayat profil user, satu method Controller menangani dua jenis request:
  - Jika `$request->ajax()` bernilai `true` → mengembalikan JSON dari `DataTables::eloquent($model)->...->toJson()`.
  - Jika request biasa (non-AJAX) → mengembalikan view Blade (`return view(...)`).
- **Upload File:** Disimpan ke `Storage::disk('public')->putFileAs('<folder>', $file, $namaFile)` dan path publiknya (`Storage::url(...)`) disimpan ke kolom database. Saat update, file lama dihapus terlebih dahulu dari disk `public`.
- **Database Transaction:** Untuk proses multi-tabel (seperti membuat transaksi + detail item + menghapus keranjang), wajib dibungkus `DB::beginTransaction()`, `DB::commit()`, dan `DB::rollBack()` di blok `catch` agar integritas data di MySQL tetap terjaga.

---

### 4.3. `app/Http/Controllers/` ↔ `app/Services/`
Folder `app/Services/` digunakan ketika ada integrasi layanan eksternal atau logika bisnis yang cukup kompleks agar Controller tetap ramping dan fokus pada alur HTTP.

Pola yang digunakan (mengikuti referensi `app/Services/Midtrans/`):
1. **Base Service Class** (mis. `Midtrans.php`): Membaca credential/konfigurasi dari `config/<service>.php` (yang mengambil nilai dari `.env`) dan menginisialisasi SDK.
2. **Action Service Class** (mis. `CreateSnapTokenService.php`): Mewarisi Base Service, menerima Model lewat constructor, menyusun payload, lalu memanggil API eksternal.
3. **Callback/Webhook Service Class** (mis. `CallbackService.php`): Memverifikasi signature keamanan, membaca status notifikasi, dan mengembalikan Model terkait ke Controller agar status di database bisa diperbarui.

---

### 4.4. `app/Http/Controllers/` ↔ `app/Exports/`
Setiap fitur ekspor data memiliki class terpisah di `app/Exports/` (contoh: `BooksExport.php`).
- Controller cukup memiliki method `export()` yang memanggil `Excel::download(new <Resource>Export, '<nama-file>.xlsx')`.
- Class Export mengimplementasikan concern `FromCollection`, `WithHeadings`, `WithMapping`, `WithStyles`, dan `ShouldAutoSize` untuk mengambil data lewat Model, memformat kolom (tanggal, mata uang, relasi), dan merapikan tampilan tabel Excel.

---

### 4.5. `app/Http/Controllers/` ↔ `resources/views/` ↔ `app/View/Components/`
Tampilan dibangun dengan sistem pewarisan template Blade dan komponen berbasis class:
- **Master Layout (`resources/views/layouts/app.blade.php`)**:
  - Memuat aset CSS/JS global (Tabler, Tailwind, DataTables, Font Awesome, jQuery, dll.).
  - Menyediakan slot `@stack('styles')`, `@yield('content')`, dan `@stack('scripts')`.
  - Memanggil komponen global `<x-navbar />` dan `<x-footer />`.
- **Class-based View Components (`app/View/Components/`)**:
  - Ketika `<x-navbar />` dirender oleh layout, Laravel otomatis menjalankan `App\View\Components\Navbar::render()`.
  - Class ini dapat mengambil data global langsung dari Model (misalnya daftar kategori untuk dropdown navigasi) tanpa harus dikirim berulang kali dari setiap Controller, lalu merendernya ke `resources/views/components/navbar.blade.php`.
- **Pengelompokan Halaman di `resources/views/`**:
  - `resources/views/layouts/` → Master layout (`app.blade.php`) dan layout khusus autentikasi/error (`guest.blade.php`).
  - `resources/views/*.blade.php` & `auth/` & `errors/` → Halaman publik (`home`), autentikasi (`login`, `auth/change-password`), dan halaman error kustom (`errors/403`).
  - `resources/views/{siswa,sekretaris,guru-pj,kepala-sekolah}/<feature>/` → Halaman per peran dan fitur menggunakan penamaan folder `kebab-case`.

---

### 4.6. `database/` & Penyesuaian MySQL untuk PagBagi
Pada projek referensi sebelumnya, database lokal menggunakan SQLite (`database/database.sqlite`). Untuk projek **PagBagi**, database menggunakan **MySQL**, dengan struktur folder `database/` yang tetap sama:
- **`database/migrations/`**:
  - Menyimpan struktur tabel secara kronologis dan inkremental (`create_*_table`, lalu jika ada perubahan skema di kemudian hari dibuatkan migration baru `add_*`, `change_*`, atau `drop_*` agar riwayat skema aman di tim maupun produksi).
- **`database/seeders/`**:
  - `DatabaseSeeder.php` sebagai entry point `php artisan db:seed`.
  - Seeder akun awal untuk 4 peran (`guru_pj`, `kepala_sekolah`, serta data uji `sekretaris` & `siswa`) dan dana tetap (`masjid`, `pagi_berbagi`).
- **`database/factories/`**:
  - Digunakan untuk generate data dummy saat pengembangan dan pengujian otomatis.
- **Konfigurasi MySQL di `.env`**:
  ```env
  DB_CONNECTION=mysql
  DB_HOST=127.0.0.1
  DB_PORT=3306
  DB_DATABASE=PagiBagi
  DB_USERNAME=root
  DB_PASSWORD=
  ```

---

## 5. Contoh Alur End-to-End

### Skenario A: Guru PJ Menambah & Mengekspor Data Resource
1. Guru PJ mengakses `GET /guru-pj/<resource>` → `routes/web.php` memeriksa middleware `isLoggedIn` lalu `role:guru_pj`.
2. `<Resource>Controller@index` mengembalikan `resources/views/guru-pj/<resource>/index.blade.php` (mewarisi `layouts/app.blade.php`).
3. Tabel di halaman memanggil URL yang sama via AJAX → Controller mendeteksi `$request->ajax()`, mengambil data lewat `app/Models/<Entity>.php` dari MySQL, lalu mengembalikan JSON DataTables.
4. Guru PJ mengisi form di `create.blade.php` dan submit `POST /guru-pj/<resource>` → Controller memvalidasi input, menyimpan file (jika ada) ke `storage/app/public`, menyimpan record via Model ke MySQL, lalu redirect ke `index` dengan flash session `success`.
5. Guru PJ klik tombol Export (`GET /guru-pj/<resource>/export`) → Controller memanggil `app/Exports/<Resource>Export.php` → data diambil dari Model, diformat, dan diunduh sebagai file `.xlsx`.

### Skenario B: User Melakukan Transaksi dengan Layanan Eksternal
1. User login submit `POST /checkouts` → melewati middleware `isLoggedIn`.
2. `CheckoutController@store` memvalidasi item, membuka `DB::beginTransaction()`, menyimpan header & detail transaksi ke MySQL via Model, menghapus item keranjang, lalu `DB::commit()`.
3. User diarahkan ke `GET /checkouts/{id}` → Controller memanggil `app/Services/.../CreateSnapTokenService` untuk meminta token pembayaran, menyimpan token ke MySQL, dan merender `resources/views/user/checkouts/show.blade.php`.
4. Setelah pembayaran selesai, penyedia pembayaran mengirim webhook ke `POST /payments/...-notification` → `CheckoutController@receive` menggunakan `CallbackService` untuk verifikasi signature dan memperbarui status transaksi di MySQL.

---

## 6. Standar & Konvensi Pengembangan PagBagi

Agar seluruh kode di projek **PagBagi** tetap konsisten dengan arsitektur ini:
1. **Penamaan URL & Folder View:** Gunakan `kebab-case` untuk prefix/segmen URL dan folder view resource (contoh: `admin/book-categories/index.blade.php`).
2. **Penamaan Class & File PHP:** Gunakan `PascalCase` sesuai PSR-4 (`BookCategoryController`, `BookCategory`, `BookCategoriesExport`).
3. **Penamaan Tabel & Kolom MySQL:** Gunakan `snake_case` plural untuk tabel (`book_categories`) dan `snake_case` singular untuk kolom (`book_category_id`).
4. **Urutan Route:** Selalu letakkan rute statis/khusus (seperti `/export`) **sebelum** `Route::resource(...)`.
5. **Pemisahan Tanggung Jawab:** Jangan menaruh logika API pihak ketiga atau format Excel langsung di dalam Controller—pisahkan ke `app/Services/` atau `app/Exports/`.
6. **Keamanan:** Gunakan `#[Fillable]` pada setiap Model, lindungi rute login & ganti kata sandi dengan `throttle`, regenerasi session saat login/logout, nonaktifkan *Remember Me* agar batas sesi idle 2 jam (`SESSION_LIFETIME=120`) selalu berlaku, dan selalu validasi request sebelum menyentuh database.
