# Design System & UI/UX Guidelines — PagiBagi (`design.md`)

> **PERINGATAN WAJIB UNTUK AI AGENT & DEVELOPER:**  
> Dokumen ini adalah **Single Source of Truth (SSOT)** untuk seluruh tampilan visual, warna, tipografi, tata letak, komponen, dan gaya ilustrasi di projek **PagiBagi (Pagi Berbagi)**.  
> **DILARANG KERAS** membuat gaya desain baru, mengganti palet warna (seperti memakai warna biru/ungu standar Tailwind `indigo-600` / `blue-600`, background putih polos `#FFFFFF` untuk halaman, atau dark mode futuristik/neon), maupun membuat komponen yang menyimpang dari spesifikasi mockup yang didokumentasikan di sini.

---

## 1. Filosofi Visual & Karakter Brand ("Warm Editorial & Pastoral School")

Desain **PagiBagi** mengusung estetika **Warm Editorial, Friendly Illustrated, & High-Trust Transparency** yang menggabungkan kehangatan komunitas sekolah di pagi hari dengan kerapian laporan keuangan bergaya editorial/buku catatan:

1. **Suasana Pagi yang Hangat & Cerah (Morning Sky & Warm Cream Paper):**
   - Tidak menggunakan latar belakang halaman putih mencolok (`#FFFFFF`) atau abu-abu dingin (`#F3F4F6`).
   - Seluruh kanvas halaman bergantian secara harmonis antara **Morning Sky Blue** (`#74A8DA` – `#5B91C5`), **Warm Cream Paper** (`#FAF5EB`), dan **Soft Sand Beige** (`#EFE8D8`).
2. **Transisi Organik & Ilustrasi Alam (Pastoral Illustration):**
   - Perpindahan dari Hero (langit biru) ke konten utama (kertas krem) menggunakan **potongan siluet awan bergelombang (organic cloud silhouette divider)** berwarna krem `#FAF5EB`.
   - Dihiasi elemen ilustrasi minimalis bertekstur lembut: **burung terbang kecil** di sudut ruang kosong, **pepohonan biru bergaya lukisan tangan (hand-drawn blue foliage tree)**, **semak terakota (`#E58565`) dan sage (`#C5CEAD`)**, serta **padang rumput bergaris melengkung (`#ADB37E`)** di bagian kaki halaman (footer).
3. **Editorial Financial Transparency & Tactile Notebook Cards:**
   - Tabel laporan penyaluran, timeline proses, dan daftar peran disajikan secara **editorial** (bersih, rata kiri yang tegas, garis pemisah tipis `#DDD5C7`, tanpa kotak-kotak kartu yang berlebihan).
   - Sebaliknya, elemen **Gamifikasi & Buku Kas/Kartu Cap Jumat** menggunakan gaya **Tactile Notebook / Folder Card** (kartu putih `#FFFFFF` dengan border tegas `1.5px solid #2C343C`, sudut membulat `12px`, dan tab berbentuk map/folder di bagian atas).

---

## 2. Sistem Warna (Color Palette & Tokens)

Agent **WAJIB** menggunakan variabel warna berikut (didefinisikan di `resources/css/app.css` / konfigurasi Tailwind) dan tidak boleh mengarang warna di luar palet ini:

### 2.1. Warna Latar (Background Surfaces)
| Token / Nama | Hex Code | Penggunaan Utama |
| :--- | :--- | :--- |
| `bg-sky-hero` | `#74A8DA` (Gradien atas `#5A90C2` → bawah `#78AEE0`) | Latar utama **Hero Section** dan **Footer Landscape**. |
| `bg-cream` | `#FAF5EB` | Latar utama halaman (Section Laporan Penyaluran, Section 4 Peran, Section Bantuan & Lacak Tiket). |
| `bg-sand` | `#EFE8D8` | Latar kontras hangat (Section Timeline *"Dari Jumat Pagi hingga Transparansi Publik"* & Section *"Jejak Konsistensi Partisipasi"*). |
| `bg-card-white` | `#FFFFFF` | Permukaan dalam kartu interaktif (Kartu Cap Jumat, Papan Konsistensi Rombel, Input Lacak Tiket, Pill Tombol Sekunder). |

### 2.2. Warna Teks & Ink (Typography Colors)
| Token / Nama | Hex Code | Penggunaan Utama |
| :--- | :--- | :--- |
| `ink-primary` | `#1E252B` | Judul utama (H2/H3), nominal rupiah pada latar terang, teks utama tabel, dan border tegas. |
| `ink-secondary` | `#4E565E` | Paragraf deskripsi, sub-informasi tabel, penjelasan peran. |
| `ink-muted` | `#7C7A72` | Label kolom tabel (`TANGGAL`, `URAIAN`), teks meta/caption kecil, placeholder input. |
| `ink-on-sky` | `#FFFFFF` | Judul H1 dan angka nominal besar di atas latar biru langit (`bg-sky-hero`). |
| `ink-on-sky-muted` | `#E8F2FC` | Paragraf pengantar dan sub-label di atas latar biru langit. |

### 2.3. Warna Aksen & Semantik (Brand & Status Accents)
| Token / Nama | Hex Code | Tint / Latar Lembut | Penggunaan Utama |
| :--- | :--- | :--- | :--- |
| **Terracotta / Coral** (`accent-coral`) | `#E87B5A` (Hover: `#D66A4A`) | `#FCEAE3` | Tombol CTA utama (*"Lihat Transparansi Dana"*, *"Ajukan Bantuan"*), Eyebrow/Label seksi, Langkah 02, Badge dana/kategori, Progress bar utama, Semak ilustrasi. |
| **Sage Olive Green** (`accent-sage`) | `#8FA36B` (Dark: `#6E824C`) | `#EDF3E4` | Langkah 03, Status terverifikasi/sukses, Progress bar kedua, Kartu cap Jumat selesai (hijau), Ilustrasi semak & padang rumput. |
| **Morning Blue** (`accent-blue`) | `#69A1D4` (Dark: `#4A80B0`) | `#E6F0FA` | Langkah 01, Kartu cap Jumat selesai (biru), Progress bar ketiga, Ikon peran Sekretaris, Pohon ilustrasi. |
| **Charcoal Navy** (`accent-navy`) | `#232F3A` (Hover: `#161F27`) | `#E4E7EB` | Langkah 04, Tombol aksi gelap (*"Lacak Tiket"*), Teks di dalam tombol putih, Border kartu buku catatan (`#2C343C`). |
| **Border Hairline** (`border-warm`) | `#DDD5C7` | — | Garis pembatas baris tabel, garis penghubung timeline, garis vertikal pemisah kolom, dan outline tipis. |

---

## 3. Sistem Tipografi (Typography)

Kombinasi tipografi memadukan **Humanist/Geometric Sans-Serif yang bersih** untuk informasi produk & tabel dengan **Editorial Serif berkarakter hangat** khusus pada bagian apresiasi/gamifikasi, serta **Tabular Numerals** untuk seluruh angka nominal rupiah.

1. **Font Family Standar:**
   - **Primary Sans (`--font-sans`):** `'Plus Jakarta Sans'`, `'Inter'`, atau `'DM Sans'` — digunakan pada Navbar, Hero H1, Judul Seksi umum (H2), Tabel, Formulir, dan Body Text.
   - **Editorial Display Serif (`--font-serif`):** `'Fraunces'`, `'Newsreader'`, atau `'Playfair Display'` (SemiBold/Bold) — digunakan secara spesifik untuk memberi sentuhan buku catatan/apresiasi klasik seperti pada judul seksi **"Kartu Cap Jumat & Jejak Konsistensi"** serta subjudul **"Rombel Paling Konsisten"**.
   - **Monospace / Tabular Numbers (`font-variant-numeric: tabular-nums`):** Wajib diaktifkan pada seluruh nominal `Rp`, nomor nota (`NOTA/PB/2026/...`), kode tiket, tanggal, dan persentase agar sejajar lurus secara vertikal.

2. **Skala & Hierarki Tipografi:**
   - **Eyebrow / Section Kicker:** `11px` – `12px` (`0.75rem`), `font-weight: 700`, `UPPERCASE`, `letter-spacing: 0.08em`, warna **Terracotta** (`#E87B5A`) atau **Dark Blue/Slate** (`#4A80B0`). Selalu berada di atas judul H2.
   - **Hero Display (H1):** `40px` – `52px` (`2.5rem` – `3.25rem`), `font-weight: 800`, `line-height: 1.12`, `letter-spacing: -0.02em`, warna `#FFFFFF`.
   - **Hero Stat Nominal (`Rp 42.850.000`):** `32px` – `40px` (`2rem` – `2.5rem`), `font-weight: 800`, `tabular-nums`, warna `#FFFFFF`.
   - **Section Heading (H2):** `28px` – `34px` (`1.75rem` – `2.125rem`), `font-weight: 700`, `line-height: 1.2`, warna `#1E252B`.
   - **Card / Feature Title (H3):** `16px` – `18px` (`1rem` – `1.125rem`), `font-weight: 700`, warna `#1E252B`.
   - **Body Copy:** `14px` – `15px` (`0.875rem` – `0.9375rem`), `font-weight: 400`, `line-height: 1.65`, warna `#4E565E`.
   - **Table Header & Meta Labels:** `11px` (`0.6875rem`), `font-weight: 600`, `UPPERCASE`, `letter-spacing: 0.06em`, warna `#7C7A72`.

---

## 4. Tata Letak, Grid, & Ritme Spasi (Layout & Spacing)

1. **Container & Lebar Maksimum:**
   - Gunakan container terpusat dengan `max-width: 1160px` (atau `max-w-6xl` di Tailwind) dengan padding horizontal responsif `px-5 sm:px-8 lg:px-12`.
2. **Ritme Vertikal & Pergantian Latar (Section Alternating Rhythm):**
   - Setiap seksi memiliki padding vertikal yang lega (`py-16 lg:py-24`) agar halaman terasa tenang dan tidak penuh sesak.
   - **Urutan Latar Halaman Landing Page (Wajib Dipertahankan):**
     1. **Navbar + Hero Section:** Latar `bg-sky-hero` (`#74A8DA`) → ditutup di bagian bawah oleh **SVG Cloud Silhouette Divider** berwarna `#FAF5EB`.
     2. **Seksi 2 — Laporan Penyaluran Dana:** Latar `bg-cream` (`#FAF5EB`) → dihiasi siluet semak terakota & awan lembut di kanan bawah.
     3. **Seksi 3 — Dari Jumat Pagi hingga Transparansi Publik:** Latar `bg-sand` (`#EFE8D8`) → dihiasi siluet semak hijau sage di kiri bawah.
     4. **Seksi 4 — Satu Sistem untuk Empat Peran di Sekolah:** Latar `bg-cream` (`#FAF5EB`) → kolom kiri bawah memiliki ilustrasi pohon biru & semak terakota.
     5. **Seksi 5 — Jejak Konsistensi Partisipasi (Podium Leaderboard):** Latar `bg-sand` (`#EFE8D8`) → menampilkan podium horizontal 3 peringkat teratas (`2 | 1 | 3`) langsung di atas latar sand tanpa card putih pembungkus.
     6. **Seksi 6 — Butuh Bantuan untuk Siswa atau Warga Sekitar?:** Latar `bg-cream` (`#FAF5EB`) → dibagi 2 kolom dengan garis pemisah vertikal tipis.
     7. **Seksi 7 — Footer & Ilustrasi Lanskap Sekolah:** Diawali **SVG Wave/Cloud Top Edge** menuju latar `bg-sky-hero` (`#74A8DA`), ditutup ilustrasi panorama awan krem, pohon biru, semak terakota, dan padang rumput hijau (`#ADB37E`) di bagian paling bawah.

---

## 5. Spesifikasi Detail Per Seksi & Komponen (Landing Page Blueprint)

### 5.1. Navbar (`<x-navbar />`)
- **Gaya:** Menyatu secara transparan di atas latar biru `bg-sky-hero` (tanpa kotak putih melayang atau shadow berat).
- **Kiri (Brand Identity):**
  - Ikon kotak membulat (`rounded-xl`, `w-9 h-9`, latar putih `#FFFFFF`) berisi logo resmi PagiBagi (`public/images/logo-pagibagi.svg` via `<x-brand-logo />`).
  - Teks **"PagiBagi"** (`font-bold`, teks gelap `#1E252B` atau putih kontras tinggi sesuai keterbacaan).
- **Tengah (Navigasi Publik):**
  - Tautan horizontal bersih: `Cara Kerja`, `Peran`, `Transparansi`, `Ajukan Bantuan`.
  - Ukuran `13px`–`14px`, `font-medium`, jarak antar tautan `gap-6 lg:gap-8`.
- **Kanan (Aksi Cepat):**
  - Tautan teks `Lacak Tiket` di sebelah kiri tombol.
  - Tombol pill **`Masuk ->`**: Latar putih `#FFFFFF`, teks gelap `#1E252B`, `rounded-full`, `px-4 py-1.5`, `font-semibold`, `text-sm`.

### 5.2. Hero Section ("Setiap Jumat Berbagi, Setiap Rupiah Terjaga.")
- **Grid 2 Kolom Asimetris (`lg:grid-cols-12`, `gap-10`):**
  - **Kolom Kiri (7 kolom):**
    - H1 berukuran besar: `"Setiap Jumat Berbagi, Setiap Rupiah Terjaga."`
    - Paragraf deskripsi singkat (3 baris) tentang pencatatan infak Jumat mingguan sekolah dari sekretaris kelas hingga laporan penggunaan dana yang disetujui kepala sekolah.
    - **Grup Tombol CTA (`flex flex-wrap items-center gap-3.5`):**
      1. **Primary CTA Pill:** Latar `#E87B5A` (Terracotta Coral), teks putih `#FFFFFF`, `rounded-full`, `px-6 py-3`, `font-semibold`, teks `"Lihat Transparansi Dana ->"`.
      2. **Secondary CTA Pill:** Latar putih `#FFFFFF`, teks gelap `#1E252B`, `rounded-full`, `px-6 py-3`, `font-semibold`, teks `"Ajukan Bantuan"`.
  - **Kolom Kanan (5 kolom) — Live Summary Metrics:**
    - Tanpa kotak card berlatar putih; teks langsung di atas latar langit biru, dipisahkan oleh garis horizontal tipis semi-transparan (`border-white/30`).
    - **Metrik 1:** Label kecil uppercase di atas → Nominal besar **`Rp 42.850.000`** → Sub-keterangan dana masuk terverifikasi (Infak Masjid & Pagi Berbagi).
    - **Metrik 2:** Label kecil uppercase di atas → Nominal besar **`Rp 18.420.000`** → Sub-keterangan dana tersalurkan & disetujui disertai nota resmi.
    - **Metrik Baris Bawah (2 kolom kecil di bawah garis pemisah):** Contoh: **`36 Rombel`** (*Aktif menyetor tiap Jumat*) dan **`100% Bernota`** (*Disetujui Kepala Sekolah*).
- **Ornamen & Transisi Bawah:**
  - Siluet burung putih/biru muda terbang di dekat judul/metrik kanan atas.
  - Pembatas bawah berupa gelombang awan organik berwarna `#FAF5EB`.

### 5.3. Seksi Laporan Penyaluran Dana (Latar `#FAF5EB`)
- **Header Seksi:**
  - Eyebrow terracotta: `TRANSPARANSI DANA`
  - Judul H2 (di kiri): `"Laporan Penyaluran Dana"` beserta sub-deskripsi.
  - **Filter Tabs (di kanan atas):** Tab teks minimalis (`Semua Dana`, `Infak Masjid`, `Pagi Berbagi`) dengan garis bawah tipis (`border-b-2 border-[#1E252B]`) pada tab aktif.
- **Konten Utama (Lebar Penuh — Tabel Editorial Laporan Penyaluran):**
  - **Bukan tabel berkotak/bordered penuh!** Hanya menggunakan garis horizontal halus (`border-b border-[#DDD5C7]`).
  - Kolom: `TANGGAL` (`12 Nov 2026`), `URAIAN PENGELUARAN` (judul tebal + sub-baris penerima/keterangan), `SUMBER DANA` (teks berwarna terracotta `#E87B5A` atau sage `#6E824C`), `NO. NOTA` (`NOTA/PB/2026/018` dengan font tabular/mono), dan `NOMINAL` (rata kanan, tebal, contoh `Rp 1.500.000`).
  - Footer tabel di bawah baris ke-5: keterangan ringkas di kiri & tautan `"Lihat Transparansi Lengkap ->"` di kanan.

### 5.4. Seksi Alur Kerja — "Dari Jumat Pagi hingga Transparansi Publik" (Latar `#EFE8D8`)
- **Header 2 Kolom:**
  - Kiri: Eyebrow + Judul H2 `"Dari Jumat Pagi hingga Transparansi Publik"`.
  - Kanan: Paragraf pengantar tentang bagaimana pencatatan ganda dihapus dan diganti alur 4 langkah yang terverifikasi.
- **Horizontal 4-Step Stepper:**
  - 4 lingkaran bernomor (`w-9 h-9 rounded-full font-bold text-xs flex items-center justify-center text-white`) yang dihubungkan oleh garis horizontal tipis `1px solid #CFC6B4`:
    - **Langkah `01`:** Lingkaran **Morning Blue** (`#69A1D4`) — Label kecil `Jumat Pagi di Kelas`, Judul **`Input Infak Sekretaris`**, deskripsi input nominal infak per siswa secara langsung pada lembar setoran.
    - **Langkah `02`:** Lingkaran **Terracotta Coral** (`#E87B5A`) — Label kecil `Hitung Fisik Otomatis`, Judul **`Smart Cash Counter`**, deskripsi hitung pecahan uang kertas & koin hingga cocok dengan angka digital.
    - **Langkah `03`:** Lingkaran **Sage Olive Green** (`#8FA36B`) — Label kecil `Validasi Uang & Map`, Judul **`Verifikasi & Persetujuan`**, deskripsi verifikasi setoran oleh Guru PJ dan persetujuan pengeluaran oleh Kepala Sekolah.
    - **Langkah `04`:** Lingkaran **Charcoal Navy** (`#232F3A`) — Label kecil `Akuntabilitas Sekolah`, Judul **`Nota PDF & Transparansi`**, deskripsi penerbitan nomor nota otomatis dan publikasi ke halaman transparansi.

### 5.5. Seksi Peran — "Satu Sistem untuk Empat Peran di Sekolah" (Latar `#FAF5EB`)
- **Grid 12 Kolom (`lg:col-span-4` Kiri + `lg:col-span-8` Kanan):**
  - **Kolom Kiri:**
    - Eyebrow + Judul H2 `"Satu Sistem untuk Empat Peran di Sekolah"`.
    - Paragraf penjelasan bahwa setiap akun masuk ke dashboard khusus sesuai tanggung jawabnya.
    - Tautan aksi teks tebal `"Masuk sesuai peran Anda ->"`.
    - **Ilustrasi Pohon Biru & Semak Terakota** di ruang bawah kolom kiri.
  - **Kolom Kanan (4 Baris Editorial Berurutan dengan Pembatas `border-b border-[#DDD5C7]`):**
    - Setiap baris terbagi menjadi **Sub-kolom Nama Peran (kiri)** dengan ikon bulat kecil dan **Sub-kolom Deskripsi & Highlight Fitur (kanan)**:
      1. **Sekretaris Rombel** (ikon biru `#69A1D4`) — Input setoran Jumat per siswa & *Smart Cash Counter*.
      2. **Guru Penanggung Jawab** (ikon terracotta `#E87B5A`) — Verifikasi setoran kelas, kelola akun siswa, dan buat laporan pengeluaran beserta nota PDF.
      3. **Kepala Sekolah** (ikon sage `#8FA36B`) — Persetujuan pengajuan bantuan dan laporan pengeluaran beserta pantauan saldo.
      4. **Siswa** (ikon charcoal `#232F3A`) — Pantau rekap infak pribadi, kartu cap Jumat (di halaman profil), papan konsistensi, dan transparansi dana.

### 5.6. Seksi Gamifikasi — "Jejak Konsistensi Partisipasi" (Latar `#EFE8D8`)
- **Aturan Etika Visual & Data:**
  - Sesuai PRD, gamifikasi **merayakan konsistensi dan kekompakan partisipasi mingguan**, **BUKAN** memamerkan besar nominal infak pribadi siswa.
- **Podium Horizontal Tanpa Card Pembungkus (Selaras dengan Gaya Pastoral Editorial):**
  - Menggunakan judul sans-serif standar (`Plus Jakarta Sans`, `text-2xl sm:text-[32px] font-bold`), bar subjudul + **segmented pill tab switcher** (`Rombel` | `Rayon` berlatar `#FAF5EB` dengan pill aktif Charcoal Navy `#232F3A`), dan tautan cepat `"Lihat Papan Lengkap ->"`.
  - **Podium 3 Kolom Horizontal (`grid-cols-3 items-end gap-0`, urutan `2 | 1 | 3`):** Tampil langsung di atas latar sand `#EFE8D8` tanpa kartu putih pembungkus.
    - Setiap posisi menampilkan ikon **trofi SVG**, nama rombel/rayon, persentase keaktifan & poin (`tabular-nums`), dan lencana penghargaan di atas blok podium bertingkat:
      - **Peringkat 1 (Tengah, tertinggi):** Soft Sage (`#EDF3E4`), border atas `#8FA36B`, angka besar `1` (`#4E6330`), progress bar `#6E824C`.
      - **Peringkat 2 (Kiri, sedang):** Soft Sky Blue (`#E7F1FC`), border atas `#69A1D4`, angka besar `2` (`#346392`), progress bar `#4A80B0`.
      - **Peringkat 3 (Kanan, terendah):** Soft Coral (`#FCEAE3`), border atas `#E87B5A`, angka besar `3` (`#A84628`), progress bar `#D66A4A`.
  - *(Catatan: Komponen Kartu Cap Jumat tetap digunakan di halaman internal Profil Siswa `/siswa/profil` pada `US-23`.)*

### 5.7. Seksi Pengajuan & Pelacakan — "Butuh Bantuan untuk Siswa atau Warga Sekitar?" (Latar `#FAF5EB`)
- **Grid 2 Kolom dengan Garis Pemisah Vertikal (`border-l border-[#DDD5C7]`):**
  - **Kolom Kiri (Ajukan Bantuan):**
    - Eyebrow terracotta: `PENGAJUAN BANTUAN & PELACAKAN TIKET`
    - Judul H2: `"Butuh Bantuan untuk Siswa atau Warga Sekitar?"`
    - Paragraf penjelasan bahwa siswa, warga sekolah, maupun warga sekitar tanpa akun dapat mengajukan permohonan bantuan dengan melampirkan dokumen pendukung.
    - Tombol CTA Pill Terracotta (`#E87B5A`): **`"Ajukan Bantuan ->"`** didampingi teks informasi singkat di sebelahnya.
  - **Kolom Kanan (Lacak Status Tiket):**
    - Label kecil uppercase: `SUDAH MENGAJUKAN? LACAK STATUS DENGAN KODE TIKET`
    - **Baris Input + Tombol Pill:**
      - Input teks berbentuk pill (`rounded-full`, `bg-white`, `border border-[#D5CEC0]`, `px-4 py-2.5`) dengan placeholder kode tiket (mis. `PB-TIKET-2026-0042`).
      - Tombol submit pill di sebelahnya: latar **Charcoal Navy** (`#232F3A`), teks putih `#FFFFFF`, `rounded-full`, `px-5 py-2.5`, teks **`"Lacak Tiket"`**.
    - **Vertical Status Stepper (4 Tahap Status Tiket):**
      - Menampilkan pratinjau alur status pengajuan secara vertikal dengan ikon bulat kecil di kiri:
        1. Bulat Hijau Sage (`#8FA36B`): **`Pengajuan Diterima Sistem`** (*Kode tiket terbit otomatis*)
        2. Bulat Hijau Sage (`#8FA36B`): **`Pemeriksaan Kelayakan oleh Guru PJ`** (*Verifikasi dokumen & alasan permohonan*)
        3. Bulat Terracotta (`#E87B5A`): **`Keputusan Kepala Sekolah`** (*Persetujuan nominal & sumber dana bantuan*)
        4. Bulat Abu/Outline (`#C5BEB0`): **`Dana Disalurkan & Nota Terbit`** (*Tercatat resmi pada laporan pengeluaran*)

### 5.8. Footer & Ilustrasi Lanskap Pagi (`<x-footer />`)
- **Transisi Atas:** Menggunakan SVG gelombang organik dari `#FAF5EB` masuk ke latar biru langit `#74A8DA`.
- **Bagian Atas Footer (Di Atas Latar Biru Langit):**
  - **Kiri (4 kolom):** Logo kotak putih + teks **"Pagi Berbagi"**, diikuti deskripsi singkat 2 baris tentang platform pengelolaan infak Jumat dan transparansi dana sekolah.
  - **Kanan (3 kolom menu navigasi):** `Navigasi`, `Layanan`, dan `Sekolah` dengan daftar tautan rapi.
- **Bagian Bawah Footer (Illustrated Pastoral Landscape):**
  - Lapisan-lapisan ilustrasi SVG/vektor bergaya buku cerita:
    1. **Gumpalan awan krem hangat (`#FAF1E2`)** yang membentang di sepanjang horizon.
    2. **Pohon berdaun biru (`#5E95C9`)** di sisi kiri di atas bukit.
    3. **Semak-semak terakota (`#E58565`)** yang merambat di lereng kanan dan kiri.
    4. **Padang rumput hijau zaitun (`#ADB37E`)** dengan garis-garis lengkung perspektif berwarna krem muda (`#F4ECC8`).
  - Teks hak cipta (`© 2026 Pagi Berbagi...`) di kiri bawah di atas padang rumput, serta tautan kebijakan/ketentuan di kanan di atas awan krem.

---

## 6. Panduan Gaya untuk Halaman Internal (Auth, Dashboard Siswa, Sekretaris, Guru PJ, Kepala Sekolah)

Saat agent membangun halaman selain Landing Page (seperti `/login`, dashboard peran, tabel DataTables, form setoran, smart cash counter, dan detail transparansi), **WAJIB menjaga kesatuan DNA visual** berikut:

1. **Jangan Berubah Menjadi Template Admin Standar yang Kaku/Gelap:**
   - Latar utama seluruh halaman internal tetap menggunakan **Warm Cream (`#FAF5EB`)** dengan area sekunder/sidebar menggunakan **Soft Sand (`#EFE8D8`)** atau putih bersih (`#FFFFFF`) ber-border `#DDD5C7`.
2. **Kartu & Panel Kerja:**
   - Kartu utama/penting (seperti lembar **Smart Cash Counter**, **Kartu Rekap Infak Siswa**, atau **Ringkasan Persetujuan Kepala Sekolah**) menggunakan gaya border tegas `1px`–`1.5px solid #2C343C` atau `#DDD5C7` dengan `rounded-xl`, tanpa `box-shadow` blur abu-abu tebal.
3. **Tombol & Status Badge Konsisten:**
   - **Tombol Utama (Primary Action):** Pill `rounded-full` atau `rounded-lg` dengan warna **Terracotta (`#E87B5A`)** atau **Charcoal Navy (`#232F3A`)**.
   - **Badge Status Data (Sesuai Enum PRD):**
     - `verified` / `approved` / `active` / `disbursed` → Latar **Soft Sage (`#EDF3E4`)**, teks **`#4E6330`**, border **`#C5D6B0`**.
     - `submitted` / `pending_guru` / `pending_kepsek` / `pending_approval` → Latar **Soft Sky Blue (`#E7F1FC`)**, teks **`#346392`**, border **`#B9D4F1`**.
     - `revision_requested` / `rejected` → Latar **Soft Coral (`#FCEAE3`)**, teks **`#A84628`**, border **`#F2C2B0`**.
     - `draft` / `completed` / `cancelled` → Latar **Warm Sand (`#EFE8D8`)**, teks **`#5C584F`**, border **`#D6CFC0`**.
4. **Gaya Kustom Yajra DataTables (`.pb-dt-wrapper` di `resources/css/app.css`):**
   - Seluruh tabel rekapan informasi dashboard menggunakan Yajra DataTables (`jquery` + `datatables.net` via Vite) yang di-style ulang sepenuhnya agar menyatu dengan tema *Warm Editorial* (tanpa tema bawaan biru/abu DataTables):
     - Baris toolbar atas & bawah memakai latar `#FFFDF9` dengan hairline `#EFE8D8`.
     - Dropdown jumlah baris & input pencarian berbentuk pill (`rounded-full`, border `#D5CEC0`, latar `#FAF5EB` fokus `#FFFFFF` border `#69A1D4`).
     - Indikator urutan header menggunakan aksen Terracotta (`#E87B5A`) saat aktif.
     - Tombol paginasi berbentuk pill bulat (`rounded-full`, aktif Charcoal Navy `#232F3A` teks `#FFFFFF`; normal `#FFFFFF` border `#DDD5C7` hover `#FAF5EB`).
     - Indikator *processing* berupa pill bergaya buku catatan (`border: 1.5px solid #2C343C`, latar `#FAF5EB`).
   - Pengecualian: lembar pengisian setoran rombel oleh Sekretaris (`sekretaris/setoran/show.blade.php`) tetap menggunakan tabel matriks input autosave biasa (tanpa DataTables).

---

## 7. Daftar Larangan Visual (Strict Anti-Patterns untuk AI Agent)

Ketika menulis kode Blade, CSS, atau Tailwind untuk **PagiBagi**, agent **DILARANG**:
- ❌ Menggunakan latar belakang putih murni (`#FFFFFF`) atau abu-abu dingin (`bg-slate-50`, `bg-gray-100`) sebagai warna dasar halaman.
- ❌ Menggunakan warna biru elektrik, ungu/indigo (`bg-indigo-600`, `bg-purple-600`), atau hijau neon (`bg-emerald-500`) yang bertabrakan dengan palet **Morning Sky (`#74A8DA`)**, **Terracotta (`#E87B5A`)**, dan **Sage Olive (`#8FA36B`)**.
- ❌ Membuat efek *glassmorphism* berlebihan (`backdrop-blur` neon), *dark mode cyberpunk*, atau *floating card* dengan bayangan blur besar (`shadow-2xl`).
- ❌ Membungkus setiap baris tabel atau langkah proses ke dalam kotak-kotak kartu kecil yang sempit; gunakan garis pembatas halus (`border-[#DDD5C7]`) bergaya editorial seperti pada mockup.
- ❌ Menampilkan perbandingan nominal rupiah antar siswa di halaman publik atau papan peringkat (papan peringkat wajib berfokus pada persentase/poin konsistensi partisipasi).
- ❌ Menghilangkan elemen ilustrasi organik (pembatas awan `#FAF5EB`, siluet burung, pohon biru, semak terakota/sage, dan lanskap footer) pada halaman publik.

---

## 8. Contoh Konfigurasi CSS Variables / Tailwind (`resources/css/app.css`)

Gunakan token berikut di `resources/css/app.css` agar seluruh komponen Blade merujuk ke nilai warna yang sama:

```css
@layer base {
    :root {
        /* Surfaces */
        --pb-sky-top: #5A90C2;
        --pb-sky-main: #74A8DA;
        --pb-sky-bottom: #78AEE0;
        --pb-cream: #FAF5EB;
        --pb-sand: #EFE8D8;
        --pb-surface-white: #FFFFFF;

        /* Typography / Ink */
        --pb-ink-primary: #1E252B;
        --pb-ink-secondary: #4E565E;
        --pb-ink-muted: #7C7A72;

        /* Brand & Accents */
        --pb-coral: #E87B5A;
        --pb-coral-hover: #D66A4A;
        --pb-coral-tint: #FCEAE3;

        --pb-sage: #8FA36B;
        --pb-sage-dark: #6E824C;
        --pb-sage-tint: #EDF3E4;

        --pb-blue: #69A1D4;
        --pb-blue-dark: #4A80B0;
        --pb-blue-tint: #E7F1FC;

        --pb-navy: #232F3A;
        --pb-notebook-border: #2C343C;
        --pb-divider: #DDD5C7;
        --pb-meadow: #ADB37E;
    }

    body {
        background-color: var(--pb-cream);
        color: var(--pb-ink-primary);
        font-feature-settings: "cv02", "cv03", "cv04", "cv11";
    }

    .tabular-nums {
        font-variant-numeric: tabular-nums;
    }
}
```
