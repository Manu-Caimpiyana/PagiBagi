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
| **Exports** | `app/Exports/` | Menangani logika ekspor data (mis. `FinancialReportWorkbookExport.php` ke Excel `.xlsx` berbasis `phpoffice/phpspreadsheet`). |
| **Notifications** | `app/Notifications/` | Kelas notifikasi database dalam aplikasi (`BaseAppNotification` + 6 notifikasi domain PagiBagi). |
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
│   ├── Exports/                       # Kelas ekspor data Excel (.xlsx)
│   │   └── FinancialReportWorkbookExport.php
│   ├── Http/
│   │   ├── Controllers/               # Pengendali alur request per domain/resource (mengirim data ke Blade memakai compact())
│   │   │   ├── Controller.php         # Base controller
│   │   │   ├── HomeController.php     # Halaman publik beranda
│   │   │   ├── UserController.php     # Auth (login, logout ke beranda, ganti kata sandi awal — tanpa daftar mandiri)
│   │   │   └── <Domain>Controller.php # Verification, StudentAccount, Rombel, Rayon, CollectionSubmission, Expense, Approval, Report, Profile, Gamification, Transparency, Notification, DonationRequest*
│   │   └── Middleware/                # Filter akses kustom
│   │       ├── CheckRole.php          # Otorisasi 4 peran (siswa, sekretaris, guru_pj, kepala_sekolah) -> abort(403)
│   │       ├── IsGuest.php            # Hanya mengizinkan pengunjung yang belum login
│   │       └── IsLoggedIn.php         # Cek sesi login, akun aktif (is_active), & paksa ganti sandi (must_change_password)
│   ├── Models/                        # Eloquent Model (1 model = 1 tabel MySQL)
│   │   ├── User.php
│   │   └── <Entity>.php               # Rayon, Rombel, Fund, CollectionSubmission, Contribution, SubmissionFundTotal, DonationRequest, Expense, ExpenseItem
│   ├── Notifications/                 # Notifikasi database dalam aplikasi (BaseAppNotification + 6 event domain)
│   ├── Providers/
│   │   └── AppServiceProvider.php     # Registrasi service & konfigurasi boot aplikasi
│   ├── Services/                      # Logika bisnis terpisah per domain
│   │   └── <Domain>/                  # Accounts, Collections, Donations, Expenses, Funds, Gamification, MasterData, Notifications, Pdf, Reports, Students, Transparency
│   └── View/
│       └── Components/                # Class-based Blade Components
│           ├── Navbar.php             # Mengambil data global navbar & render view
│           └── Footer.php             # Render komponen footer
│
├── bootstrap/
│   └── app.php                        # Pendaftaran alias middleware (isGuest, isLoggedIn, role)
│
├── config/
│   └── pagibagi.php                   # Konfigurasi kop sekolah Nota PDF & Mode Testing non-Jumat (US-26)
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
│   │   └── app.css                    # Tailwind CSS v4 + token warna design.md + tema editorial .pb-dt-wrapper (DataTables)
│   ├── js/
│   │   ├── app.js                     # Entrypoint Vite
│   │   ├── datatables-init.js         # Helper reusable window.initPagiBagiDataTable() (jquery + datatables.net)
│   │   ├── sekretaris-contributions.js
│   │   └── sekretaris-cash-counter.js
│   └── views/
│       ├── layouts/
│       │   ├── app.blade.php          # Master layout publik (@section('public_layout')) & internal (@yield('content'))
│       │   └── guest.blade.php        # Layout khusus halaman autentikasi bergaya kartu buku catatan (design.md)
│       ├── components/
│       │   ├── brand-logo.blade.php
│       │   ├── navbar.blade.php       # Template dari App\View\Components\Navbar
│       │   ├── notification-bell.blade.php
│       │   └── footer.blade.php       # Template dari App\View\Components\Footer
│       ├── auth/
│       │   └── change-password.blade.php # Halaman wajib ganti kata sandi awal (must_change_password)
│       ├── errors/
│       │   ├── layout.blade.php       # Layout error kustom bergaya PagiBagi
│       │   └── 401..503.blade.php     # Halaman error kustom (401, 403, 404, 405, 419, 429, 500, 503)
│       ├── bantuan/                   # Halaman publik pengajuan bantuan (create, submitted, track)
│       ├── transparansi/              # Halaman publik transparansi dana (index, show)
│       ├── gamifikasi/                # Papan peringkat Rombel & Rayon + Kartu Cap Jumat
│       ├── laporan/                   # Rekap Keuangan 4 tab + Ekspor Excel (Guru PJ & Kepala Sekolah)
│       ├── notifikasi/                # Pusat notifikasi dalam aplikasi
│       ├── pdf/                       # Template Nota PDF resmi DomPDF (expense-receipt.blade.php)
│       ├── siswa/                     # Halaman khusus peran siswa (/siswa/profil, /siswa/pengajuan-bantuan)
│       ├── sekretaris/                # Halaman khusus peran sekretaris (/sekretaris/setoran)
│       ├── guru-pj/                   # Halaman khusus peran guru PJ (verifikasi, akun, rombel, rayon, pengajuan-bantuan, pengeluaran)
│       ├── kepala-sekolah/            # Halaman khusus peran kepala sekolah (/kepala-sekolah/persetujuan)
│       ├── home.blade.php             # Halaman beranda publik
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
   - Halaman beranda (`/`), transparansi dana, formulir pengajuan bantuan, dan pelacakan status tiket.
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
- **Server-Side DataTables (`yajra/laravel-datatables-oracle` v13):** Seluruh **19 tabel rekapan informasi di seluruh dashboard** (`Guru PJ`, `Kepala Sekolah`, `Laporan /laporan`, `Sekretaris` khusus riwayat setoran, `Siswa`, `Gamifikasi`, dan `Transparansi`) memakai pola dual-response pada method index yang sama *(pengecualian eksplisit: matriks input pengisian setoran rombel oleh sekretaris di `sekretaris/setoran/show.blade.php` tidak menggunakan DataTables)*:
  - Jika `$request->ajax()` bernilai `true` → mengembalikan JSON dari `DataTables::eloquent($query)->...->toJson()` atau `DataTables::collection($rows)->...->toJson()`.
  - Jika request biasa (non-AJAX) → mengembalikan view Blade dengan `compact(...)` (`return view(..., compact(...))`).
- **Pengiriman Data ke Blade:** Seluruh controller yang mengirim variabel ke view wajib menggunakan `compact(...)` agar penamaan variabel konsisten dan mudah dilacak.
- **Upload File:**
  - File publik (foto bukti pengeluaran & avatar profil siswa) disimpan pada disk `public` (`storage/app/public/...`) dan file lama dihapus saat diperbarui.
  - Dokumen pendukung pengajuan bantuan bersifat sensitif sehingga disimpan pada disk **private (`local`)** (`storage/app/private/donation-requests/...`) dan hanya diakses lewat rute terautentikasi `bantuan.document` (`DonationRequestReviewController@document`).
- **Database Transaction:** Untuk proses multi-tabel (seperti membuat transaksi + detail item + menghapus keranjang), wajib dibungkus `DB::beginTransaction()`, `DB::commit()`, dan `DB::rollBack()` di blok `catch` agar integritas data di MySQL tetap terjaga.

---

### 4.3. `app/Http/Controllers/` ↔ `app/Services/`
Folder `app/Services/` memisahkan logika bisnis kompleks per domain agar Controller tetap ramping dan fokus pada alur HTTP (validasi, routing respons AJAX/Blade, redirect):
- `Accounts/` (`PasswordGeneratorService`)
- `Collections/` (`CollectionSubmissionService`, `VerificationService`)
- `Donations/` (`DonationRequestService`, `DonationRequestReviewService`, `DonationRequestApprovalService`)
- `Expenses/` (`ExpenseService`, `ExpenseApprovalService`, `ReceiptNumberGeneratorService`)
- `Funds/` (`FundBalanceService`)
- `Gamification/` (`GamificationService`)
- `MasterData/` (`AcademicTransitionService`)
- `Notifications/` (`NotificationDispatcherService`)
- `Pdf/` (`ExpenseReceiptPdfService` berbasis `dompdf/dompdf`)
- `Reports/` (`FinancialReportService` sebagai *Single Source of Truth* layar & Excel)
- `Students/` (`StudentContributionSummaryService`)
- `Transparency/` (`PublicTransparencyService`)

---

### 4.4. `app/Http/Controllers/` ↔ `app/Exports/`
Logika ekspor Excel `.xlsx` dipisahkan ke `app/Exports/FinancialReportWorkbookExport.php` berbasis `phpoffice/phpspreadsheet`:
- `ReportController@export` memanggil `$this->workbookExport->download($type, $filters, $this->reportService)` untuk menghasilkan unduhan 1 sheet per tab aktif maupun paket lengkap 4 sheet (`type=semua`).
- Dilengkapi format angka rupiah (`#,##0`), *freeze pane*, *auto-size* kolom, dan sanitasi anti *formula injection* (`safeCellText()`).

---

### 4.5. `app/Http/Controllers/` ↔ `resources/views/` ↔ `app/View/Components/`
Tampilan dibangun dengan sistem pewarisan template Blade dan komponen berbasis class:
- **Master Layout (`resources/views/layouts/app.blade.php`)**:
  - Memuat aset CSS/JS global melalui Vite (`resources/css/app.css` dengan Tailwind CSS v4 + tema `.pb-dt-wrapper`, serta `resources/js/app.js` yang mem-bundle `jquery` + `datatables.net` secara lokal tanpa CDN).
  - Menyediakan helper antrean `window.pbOnDtReady`, slot `@stack('styles')`, `@section('public_layout')` / `@yield('content')`, dan `@stack('scripts')`.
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

### Skenario B: Kepala Sekolah Menyetujui Pengajuan Bantuan & Penerbitan Nota PDF Otomatis
1. Kepala Sekolah membuka `GET /kepala-sekolah/persetujuan` → middleware `isLoggedIn` & `role:kepala_sekolah` lolos → view Blade dirender via `compact(...)` dan tabel antrean dimuat via Yajra DataTables AJAX.
2. Kepala Sekolah membuka detail pengajuan dan submit `POST /kepala-sekolah/persetujuan/bantuan/{donationRequest}/setujui`.
3. `ApprovalController@approveDonationRequest` memvalidasi `fund_id` dan `amount_approved`, lalu memanggil `DonationRequestApprovalService::approve()` di dalam `DB::transaction` dengan `lockForUpdate()`.
4. Service mengecek kecukupan saldo (`FundBalanceService`), mencatat `Expense` berstatus `approved` + 1 `ExpenseItem`, menerbitkan nomor nota `NOTA/PB/YYYY/NNN` (`ReceiptNumberGeneratorService`), mengubah status `DonationRequest` menjadi `disbursed`, dan mengirim notifikasi ke Guru PJ.
5. Guru PJ, Kepala Sekolah (`/pengeluaran/{expense}/nota-pdf`), serta pemohon (`/lacak-tiket/{ticketCode}/nota-pdf`) dapat langsung mengunduh Nota PDF melalui `ExpenseReceiptPdfService`.

---

## 6. Standar & Konvensi Pengembangan PagBagi

Agar seluruh kode di projek **PagBagi** tetap konsisten dengan arsitektur ini:
1. **Penamaan URL & Folder View:** Gunakan `kebab-case` untuk prefix/segmen URL dan folder view resource (contoh: `guru-pj/pengajuan-bantuan/index.blade.php`).
2. **Penamaan Class & File PHP:** Gunakan `PascalCase` sesuai PSR-4 (`DonationRequestController`, `CollectionSubmission`, `FinancialReportWorkbookExport`).
3. **Penamaan Tabel & Kolom MySQL:** Gunakan `snake_case` plural untuk tabel (`collection_submissions`) dan `snake_case` singular untuk kolom (`collection_date`).
4. **Pengiriman Data Controller ke Blade:** Gunakan `compact(...)` pada seluruh pemanggilan `return view(..., compact(...))` di `app/Http/Controllers/`.
5. **Tabel Rekapan Dashboard:** Gunakan Yajra DataTables server-side (`$request->ajax()`) dengan helper `window.initPagiBagiDataTable()` untuk seluruh tabel rekapan informasi dashboard (kecuali matriks pengisian setoran rombel sekretaris).
6. **Urutan Route:** Selalu letakkan rute statis/khusus (seperti `/tambah`, `/pindah-massal`, `/ekspor`) **sebelum** rute berparameter `{id}` / `{model}`.
7. **Pemisahan Tanggung Jawab:** Pisahkan logika bisnis, PDF, dan ekspor Excel ke `app/Services/` dan `app/Exports/`.
8. **Keamanan:** Gunakan `#[Fillable]` pada setiap Model, lindungi rute login, ganti kata sandi, dan pengajuan publik dengan `throttle`, regenerasi session saat login/logout (logout mengarah ke beranda `/`), nonaktifkan *Remember Me* agar batas sesi idle 2 jam (`SESSION_LIFETIME=120`) selalu berlaku, escape seluruh string teks dengan `e(...)` pada `rawColumns` DataTables, dan selalu validasi request sebelum menyentuh database.
