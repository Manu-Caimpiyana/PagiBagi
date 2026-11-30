# PagiBagi

**Berbagi Dari Pagi**

Dokumen ini disusun oleh Manu Caimpiyana Bhimasena

## A. Highlight

User dan admin dapat mencatat dan mengelola nominal pengeluaran maupun pemasukan yang dilakukan dari uang pagi berbagi, dari input infak mingguan oleh sekretaris sampai laporan penggunaan dana yang disetujui kepala sekolah dan dapat dilihat siswa.

## B. Background & Problem Statement

Projek ini dibuat karena pengelolaan data kegiatan pagi berbagi masih memakai excel / google spreadsheet dan catatan kertas. Alur yang berjalan saat ini:

- Siswa membayarkan infak mingguan (hari Jumat) kepada sekretaris rombel masing-masing.
- Sekretaris mengumpulkan uang dan mencatatnya dua kali: manual di kertas (map fisik) dan digital di spreadsheet.
- Sekretaris mencocokkan total di spreadsheet dengan jumlah uang yang benar-benar terkumpul.
- Jika sudah sesuai, sekretaris mengantar uang dan map pengisian fisik kepada guru penanggung jawab (guru PJ).
- Guru PJ menyimpan uang untuk digunakan nanti: infak masjid untuk pembangunan masjid sekolah, dana Pagi Berbagi untuk membantu siswa atau warga sekitar sekolah yang mengalami kesulitan.

Dari alur tersebut muncul beberapa masalah:

- Pencatatan ganda. Setiap sekretaris mencatat nominal tiap siswa dua kali setiap minggu, di kertas dan di spreadsheet.
- Pencocokan uang masih manual. Total spreadsheet dibandingkan dengan uang fisik tanpa alat bantu hitung per pecahan.
- Penggunaan dana belum tercatat terstruktur. Alur saat ini berhenti di guru PJ yang menyimpan uang; tujuan pengeluaran, penerima, nota, dan persetujuan belum punya tempat pencatatan.
- Siswa belum bisa melihat dana dipakai untuk apa. Padahal merekalah yang mengumpulkannya setiap minggu.

Projek ini menjadi solusi dengan menawarkan beberapa fitur:

- Login untuk empat peran: siswa, sekretaris, guru PJ, kepala sekolah.
- Manajemen akun oleh guru PJ: membuat akun siswa (satu per satu atau impor Excel), menunjuk sekretaris, reset kata sandi, dan menonaktifkan akun. Tidak ada pendaftaran mandiri.
- Dashboard sekretaris: input nominal per siswa, quick fill dan bulk fill, smart cash counter.
- Dashboard guru PJ: verifikasi setoran, laporan pengeluaran, nota PDF otomatis.
- Dashboard kepala sekolah: persetujuan pengeluaran, pengajuan bantuan, dan campaign.
- Notifikasi di dashboard guru PJ dan kepala sekolah untuk setiap data yang perlu diverifikasi atau disetujui.
- Ekspor data ke file Excel.
- Halaman transparansi penggunaan dana untuk siswa dan pengunjung.
- Profil siswa dengan rekap infak, dan gamifikasi untuk siswa, rombel, dan rayon.
- Pengajuan penerimaan donasi oleh warga sekolah, warga sekitar, atau siswa, dengan persetujuan guru PJ lalu kepala sekolah.
- Manajemen fundraising campaign; pembuatannya oleh guru PJ memerlukan persetujuan kepala sekolah.

### Peran pengguna

- **Siswa (Siswa biasa (pengguna umum)):** Melihat profil dan rekap infak sendiri, poin dan peringkat, halaman transparansi dan campaign; mengajukan bantuan.
- **Sekretaris (Siswa yang ditunjuk untuk satu rombel):** Membuka setoran Jumat, menginput infak per siswa (quick fill, bulk fill), menghitung uang fisik, mengirim setoran, menangani revisi.
- **Guru PJ (Guru penanggung jawab kegiatan):** Memverifikasi setoran, memeriksa pengajuan bantuan, membuat laporan pengeluaran dan nota PDF, membuat campaign, mengekspor Excel, membuat dan mengelola akun siswa dan sekretaris, serta mengelola data master.
- **Kepala sekolah (Pimpinan sekolah):** Menyetujui pengeluaran, pengajuan bantuan, dan campaign; memantau saldo dan rekap.
- **Pengunjung (Warga sekolah atau warga sekitar tanpa akun):** Melihat halaman transparansi dan campaign; mengajukan bantuan lewat formulir dan memantau dengan kode tiket.

## C. Objective

- Mempercepat input infak oleh sekretaris dengan quick fill dan bulk fill.
- Memastikan uang fisik cocok dengan catatan digital sebelum diserahkan, lewat smart cash counter.
- Memberi guru PJ jalur verifikasi setoran dan pembuatan laporan pengeluaran, lengkap dengan nota PDF otomatis.
- Memastikan setiap pengeluaran, pengajuan bantuan, dan campaign disetujui kepala sekolah dan terdokumentasi.
- Membuka transparansi: siswa dan warga sekolah dapat melihat dana masuk dan penggunaannya.
- Mendorong partisipasi siswa lewat profil rekap infak dan gamifikasi untuk siswa, rombel, dan rayon.

### Ukuran keberhasilan:

| Indikator | Target awal |
| --- | --- |
| Setoran mingguan tercatat di sistem | Seluruh rombel, setiap Jumat, setelah masa transisi |
| Waktu input infak satu rombel | Turun dibanding pencatatan manual; target awal 5 menit atau kurang |
| Setoran terkirim dengan total digital = total fisik | Mayoritas setoran; selisih selalu disertai catatan |
| Pengeluaran yang memiliki persetujuan dan nota | 100% |
| Pengeluaran tampil di halaman transparansi | Semua yang berstatus disetujui dan ditandai publik |

### Di luar cakupan tahap awal:

- Pembayaran online atau payment gateway: infak tetap dibayar tunai kepada sekretaris.
- Aplikasi mobile native: tahap awal berupa web yang nyaman dibuka di ponsel.
- Integrasi dengan sistem akuntansi atau perbankan.
- Notifikasi lewat WhatsApp atau email: tahap awal hanya notifikasi di dalam aplikasi.

## D. Tech Proposal

> Detail struktur database (ERD, relasi antar tabel, keputusan desain, dan data type) telah dipisahkan ke dalam dokumen tersendiri: `erd_PagiBagi.md`.

## E. User And Data Flow

### User Flow

#### 1. Setoran infak mingguan

```mermaid
flowchart TD
    A(["Jumat pagi: mulai"]) --> B["Terima infak dari siswa"]
    B --> C["Catat di map fisik"]
    C --> D["Input nominal di sistem<br/>(quick fill / bulk fill)"]
    D --> E["Hitung uang fisik<br/>(smart cash counter)"]
    E --> F{"Total digital<br/>= total fisik?"}
    F -- Tidak --> G["Cek ulang input<br/>dan hitungan uang"]
    G --> D
    F -- Ya --> H["Kirim setoran"]
    H --> I["Antar uang dan map fisik<br/>ke guru PJ"]
    H --> J["Notifikasi: setoran<br/>baru masuk"]
    I --> K["Periksa data, terima uang<br/>dan map fisik"]
    J --> K
    K --> L{"Sesuai?"}
    L -- Tidak --> M["Minta revisi<br/>disertai catatan"]
    M --> D
    L -- Ya --> N(["Verifikasi: setoran sah,<br/>saldo dana bertambah"])
```

#### 2. Pengajuan bantuan (kiri) dan laporan pengeluaran (kanan)

**Pengajuan bantuan (kiri):**

```mermaid
flowchart TD
    A(["Pengaju mulai"]) --> B["Isi formulir pengajuan<br/>dan unggah dokumen"]
    B --> C["Terima kode tiket<br/>untuk melacak status"]
    C --> D["Guru PJ menerima<br/>notifikasi pengajuan baru"]
    D --> E{"Pengajuan<br/>layak?"}
    E -- Tidak --> F(["Ditolak disertai alasan,<br/>status terlihat lewat tiket"])
    E -- Ya --> G["Kepala sekolah menerima<br/>notifikasi"]
    G --> H{"Setujui<br/>pengajuan?"}
    H -- Tidak --> F
    H -- Ya --> I(["Disetujui: nominal dan<br/>dana sumber ditetapkan"])
    I --> J["Lanjut ke laporan<br/>pengeluaran"]
```

**Laporan pengeluaran (kanan):**

```mermaid
flowchart TD
    A(["Guru PJ mulai"]) --> B["Buat laporan pengeluaran<br/>(dari pengajuan disetujui<br/>atau kebutuhan lain)"]
    B --> C["Isi rincian barang,<br/>unggah bukti"]
    C --> D["Ajukan persetujuan<br/>laporan"]
    D --> E["Kepala sekolah menerima<br/>notifikasi"]
    E --> F{"Setujui<br/>laporan?"}
    F -- Tidak --> G["Ditolak disertai alasan"]
    G --> B
    F -- Ya --> H["Nomor nota terbit,<br/>saldo dana berkurang"]
    H --> I(["Guru PJ mengunduh<br/>nota PDF"])
    H --> J(["Tampil di halaman<br/>transparansi bila publik"])
```

#### 3. Fundraising campaign

```mermaid
flowchart TD
    A(["Guru PJ mulai"]) --> B["Buat campaign:<br/>judul, target, periode"]
    B --> C["Ajukan ke<br/>kepala sekolah"]
    C --> D{"Kepala sekolah<br/>setujui?"}
    D -- Tidak --> E["Ditolak disertai alasan"]
    E --> B
    D -- Ya --> F["Dana campaign aktif,<br/>muncul sebagai pilihan infak"]
    F --> G["Siswa berinfak ke campaign<br/>lewat setoran kelas Jumat"]
    G --> H["Progres terkumpul vs target<br/>tampil di halaman publik"]
    H --> I(["Guru PJ menutup campaign<br/>saat target atau periode selesai"])
```

#### 4. Pengelolaan akun siswa dan sekretaris oleh guru PJ

```mermaid
flowchart TD
    A(["Guru PJ mulai"]) --> B{"Cara menambah<br/>akun siswa?"}
    B -- Satu per satu --> C["Isi NIS, nama,<br/>rombel, rayon"]
    B -- Impor Excel --> D["Unggah file,<br/>tinjau pratinjau"]
    C --> E["Sistem membuat akun<br/>dan kata sandi awal"]
    D --> E
    E --> F["Guru PJ membagikan<br/>kata sandi awal ke siswa"]
    F --> G(["Siswa login pertama,<br/>wajib ganti kata sandi"])
    E --> H{"Jadikan<br/>sekretaris?"}
    H -- Ya --> I["Peran siswa menjadi sekretaris,<br/>sekretaris lama kembali jadi siswa"]
    I --> J(["Sekretaris membuka<br/>dashboard setoran"])
    H -- Tidak --> K["Kelola akun: ubah data,<br/>reset kata sandi, nonaktifkan"]
```

#### 5. Siswa dan pengunjung

```mermaid
flowchart LR
    A(["Siswa login<br/>dengan NIS"]) --> B["Dashboard siswa"]
    B --> C["Profil saya:<br/>rekap infak per Jumat"]
    B --> D["Gamifikasi: poin, lencana,<br/>peringkat siswa/rombel/rayon"]
    B --> E["Transparansi dana:<br/>saldo dan pengeluaran disetujui"]
    B --> F["Ajukan bantuan<br/>atau lihat campaign"]
    G(["Pengunjung tanpa akun"]) --> E
    G --> F
    E --> H["Detail pengeluaran:<br/>untuk apa, kapan, berapa, no. nota"]
```

### Data Flow

#### Diagram konteks

Nomor merujuk ke tabel aliran data setelah ketiga diagram.

```mermaid
flowchart LR
    Sekretaris["Sekretaris"] -- 1 --> Sistem(("Sistem<br/>Pagi Berbagi"))
    Sistem -- 2 --> Sekretaris
    Siswa["Siswa"] -- 3 --> Sistem
    Sistem -- 4 --> Siswa
    Warga["Warga dan<br/>pengaju bantuan"] -- 5 --> Sistem
    Sistem -- 6 --> Warga
    GuruPJ["Guru PJ"] -- 7 --> Sistem
    Sistem -- 8 --> GuruPJ
    Kepsek["Kepala sekolah"] -- 9 --> Sistem
    Sistem -- 10 --> Kepsek
```

#### Data flow: uang masuk (setoran mingguan)

```mermaid
flowchart LR
    Sekretaris["Sekretaris"] -- 1 --> P1(("1<br/>Catat infak"))
    P1 -- 2 --> D1[("D1 contributions")]
    D1 -- 3 --> P2(("2<br/>Cocokkan uang<br/>dan kirim"))
    Sekretaris -- 4 --> P2
    P2 -- 5 --> D3[("D3 submission_fund_totals")]
    P2 -- 6 --> D2[("D2 collection_submissions")]
    P2 -- 7 --> D4[("D4 notifications")]
    D4 -- 8 --> GuruPJ["Guru PJ"]
    D2 -- 9 --> P3(("3<br/>Verifikasi<br/>setoran"))
    D3 -- 10 --> P3
    GuruPJ -- 11 --> P3
    P3 -- 12 --> D3
    P3 -- 13 --> D2
```

#### Data Flow: uang keluar dan transparansi

```mermaid
flowchart LR
    Pengaju["Warga atau<br/>siswa pengaju"] -- 1 --> P1(("1<br/>Terima dan<br/>periksa<br/>pengajuan"))
    P1 -- 2 --> D1[("D1 donation_requests")]
    GuruPJ["Guru PJ"] -- 3 --> P1
    D1 -- 4 --> P2(("2<br/>Susun laporan<br/>pengeluaran"))
    GuruPJ -- 5 --> P2
    P2 -- 6 --> D2[("D2 expenses")]
    P2 -- 7 --> D3[("D3 expense_items")]
    D2 -- 8 --> P3(("3<br/>Persetujuan<br/>kepala sekolah"))
    Kepsek["Kepala sekolah"] -- 9 --> P3
    P3 -- 10 --> D2
    P3 -- 11 --> D1
    D4[("D4 funds")] -- 12 --> P3
    P3 -- 13 --> GuruPJ
    D2 -- 14 --> P4(("4<br/>Tampilkan<br/>transparansi"))
    D3 -- 15 --> P4
    D4 -- 16 --> P4
    P4 -- 17 --> Publik["Siswa dan<br/>publik"]
```

### Tabel aliran data

#### Diagram konteks:

| No | Dari | Ke | Data yang mengalir |
| --- | --- | --- | --- |
| 1 | Sekretaris | Sistem | Nominal infak per siswa, hitungan uang fisik per pecahan, pengiriman setoran |
| 2 | Sistem | Sekretaris | Rekap setoran kelas, selisih uang, permintaan revisi, status verifikasi |
| 3 | Siswa | Sistem | Login, penggantian kata sandi awal, dan pengajuan bantuan |
| 4 | Sistem | Siswa | Rekap infak pribadi, poin dan peringkat, halaman transparansi, progres campaign |
| 5 | Warga dan pengaju | Sistem | Formulir pengajuan bantuan beserta dokumen pendukung |
| 6 | Sistem | Warga dan pengaju | Kode tiket dan status pengajuan |
| 7 | Guru PJ | Sistem | Hasil verifikasi setoran, pemeriksaan pengajuan, laporan pengeluaran, campaign, akun siswa dan sekretaris, data master |
| 8 | Sistem | Guru PJ | Notifikasi setoran dan pengajuan, kata sandi awal akun baru, nota PDF, ekspor Excel, rekap dan saldo dana |
| 9 | Kepala sekolah | Sistem | Keputusan setuju atau tolak untuk pengajuan, pengeluaran, dan campaign |
| 10 | Sistem | Kepala sekolah | Notifikasi dan detail yang perlu disetujui, rekap saldo |

#### Uang masuk:

| No | Dari | Ke | Data yang mengalir |
| --- | --- | --- | --- |
| 1 | Sekretaris | P1 Catat infak | Nominal infak tiap siswa per dana (lewat input, quick fill, atau bulk fill) |
| 2 | P1 Catat infak | D1 `contributions` | Satu baris per siswa, per dana, per setoran |
| 3 | D1 `contributions` | P2 Cocokkan uang | Total digital per dana |
| 4 | Sekretaris | P2 Cocokkan uang | Jumlah lembar per pecahan hasil menghitung uang fisik |
| 5 | P2 Cocokkan uang | D3 `submission_fund_totals` | `digital_amount`, `physical_amount`, `cash_breakdown` |
| 6 | P2 Cocokkan uang | D2 `collection_submissions` | Setoran berstatus `submitted`, waktu kirim, penanda map fisik diserahkan |
| 7 | P2 Cocokkan uang | D4 `notifications` | Notifikasi setoran baru untuk guru PJ |
| 8 | D4 `notifications` | Guru PJ | Notifikasi yang belum dibaca |
| 9 | D2 `collection_submissions` | P3 Verifikasi setoran | Data setoran yang menunggu verifikasi |
| 10 | D3 `submission_fund_totals` | P3 Verifikasi setoran | Total digital dan fisik untuk dicocokkan |
| 11 | Guru PJ | P3 Verifikasi setoran | Keputusan: sah atau minta revisi, jumlah diterima, catatan |
| 12 | P3 Verifikasi setoran | D3 `submission_fund_totals` | `verified_amount` |
| 13 | P3 Verifikasi setoran | D2 `collection_submissions` | Status `verified` atau `revision_requested`, `verified_by`, waktu, catatan |

#### Uang keluar:

| No | Dari | Ke | Data yang mengalir |
| --- | --- | --- | --- |
| 1 | Warga atau siswa pengaju | P1 Terima pengajuan | Formulir pengajuan dan dokumen pendukung |
| 2 | P1 Terima pengajuan | D1 `donation_requests` | Pengajuan baru, kode tiket, status `pending_guru` |
| 3 | Guru PJ | P1 Terima pengajuan | Hasil pemeriksaan: teruskan atau tolak |
| 4 | D1 `donation_requests` | P2 Susun laporan | Pengajuan yang disetujui, sebagai dasar laporan |
| 5 | Guru PJ | P2 Susun laporan | Judul, tujuan, tanggal, rincian barang, bukti |
| 6 | P2 Susun laporan | D2 `expenses` | Laporan pengeluaran (`draft` atau `pending_approval`) |
| 7 | P2 Susun laporan | D3 `expense_items` | Rincian barang beserta subtotal |
| 8 | D2 `expenses` | P3 Persetujuan | Laporan yang menunggu persetujuan |
| 9 | Kepala sekolah | P3 Persetujuan | Keputusan setuju atau tolak, beserta alasan |
| 10 | P3 Persetujuan | D2 `expenses` | Status `approved` atau `rejected`, nomor nota, penyetuju, waktu |
| 11 | P3 Persetujuan | D1 `donation_requests` | Status pengajuan dan nominal disetujui |
| 12 | D4 `funds` | P3 Persetujuan | Dana sumber; saldo diperiksa terhadap nominal pengeluaran |
| 13 | P3 Persetujuan | Guru PJ | Nota PDF dan pemberitahuan hasil |
| 14 | D2 `expenses` | P4 Transparansi | Pengeluaran `approved` yang ditandai `is_public` |
| 15 | D3 `expense_items` | P4 Transparansi | Rincian barang pengeluaran |
| 16 | D4 `funds` | P4 Transparansi | Nama dana, target dan periode campaign |
| 17 | P4 Transparansi | Siswa dan publik | Halaman transparansi |

### Status data dan perpindahannya:

| Data | Alur status | Pemicu |
| --- | --- | --- |
| Akun pengguna (`users.is_active`) | `aktif` <-> `nonaktif`; Dihapus lembut (`deleted_at`) hanya bila akun salah buat | Guru PJ menonaktifkan siswa yang lulus atau pindah dan dapat mengaktifkannya kembali. Akun yang pernah menyetor tidak dihapus permanen. |
| Setoran (`collection_submissions.status`) | `draft` -> `submitted` -> `verified`; `submitted` -> `revision_requested` -> `draft` | Sekretaris mengirim (`submitted`). Guru PJ memverifikasi (`verified`) atau meminta revisi (`revision_requested`). Saat sekretaris mulai memperbaiki, status kembali ke `draft`. |
| Pengajuan bantuan (`donation_requests.status`) | `pending_guru` -> `pending_kepsek` -> `approved` -> `disbursed`; Semua tahap awal -> `rejected`; sebelum diputuskan -> `cancelled` | Guru PJ meneruskan atau menolak. Kepala sekolah menyetujui atau menolak. `disbursed` terisi saat pengeluaran terkait disetujui. |
| Pengeluaran (`expenses.status`) | `draft` -> `pending_approval` -> `approved`; `pending_approval` -> `rejected` -> `draft`; `cancelled` | Guru PJ mengajukan. Kepala sekolah menyetujui (nomor nota terbit, saldo berkurang) atau menolak. Laporan yang ditolak dapat direvisi dan diajukan lagi. |
| Campaign (`funds.status` (tipe campaign)) | `draft` -> `pending_approval` -> `active` -> `completed`; `pending_approval` -> `rejected`; `cancelled` | Guru PJ mengajukan dan menutup. Kepala sekolah menyetujui (dana campaign mulai menerima infak). Dana tetap (`masjid`, `Pagi Berbagi`) selalu `active`. |

### Aturan perhitungan dan integritas data:

- Saldo dana = jumlah `verified_amount` setoran berstatus `verified` untuk dana itu, dikurangi jumlah `total_amount` pengeluaran berstatus `approved` dari dana itu.
- Selisih kas = `physical_amount` dikurangi `digital_amount`. Nol berarti cocok.
- Total pengeluaran = jumlah subtotal semua rincian barang; subtotal = `quantity` x `unit_price`.
- Progres campaign = saldo masuk dana campaign (setoran terverifikasi) dibagi `target_amount`.
- Keunikan data: satu setoran per rombel per tanggal; satu baris infak per setoran, siswa, dan dana; satu ringkasan per dana dalam satu setoran.
- Tampil di transparansi: hanya pengeluaran `approved` dengan `is_public` aktif, dan angka masuk hanya dari setoran `verified`.
- Pengeluaran melebihi saldo dana ditolak sistem saat diajukan (usulan).

### Stories

#### 1. Akses, akun, dan data master

##### a. US-01 Masuk sesuai peran (Must)

Sebagai pengguna (siswa, sekretaris, guru PJ, atau kepala sekolah), Saya ingin masuk dengan akun saya. Jadi, saya hanya melihat halaman yang sesuai peran saya.

**Detail Flow:**
1. Buka halaman login.
2. Isi NIS (siswa) atau NIP atau email (guru dan kepala sekolah), lalu kata sandi.
3. Sistem memeriksa akun aktif dan kata sandi.
4. Pengguna diarahkan ke dashboard sesuai peran: sekretaris ke input setoran, guru PJ ke daftar verifikasi, kepala sekolah ke daftar persetujuan, siswa ke profil.
5. Keluar lewat menu profil.

**Kriteria Penerimaan:**
- Akun nonaktif (`is_active = false`) ditolak dengan pesan yang jelas.
- Membuka halaman milik peran lain menghasilkan 403.
- Kata sandi tersimpan dalam bentuk hash.
- Akun dengan `must_change_password` diarahkan ke halaman ganti kata sandi sebelum dapat memakai fitur lain.
- Sesi berakhir setelah tidak aktif beberapa waktu (usulan: 2 jam).

##### b. US-02 Membuat dan mengelola akun siswa dan sekretaris (Must)

Sebagai guru PJ, Saya ingin membuat, mengubah, dan menonaktifkan akun siswa serta menunjuk sekretaris tiap rombel. Jadi, hanya siswa kelas kami yang bisa masuk, dan sekretaris selalu orang yang tepat.

**Detail Flow:**
1. Buka menu Akun lalu pilih Tambah siswa, atau Impor Excel untuk banyak siswa sekaligus.
2. Isi NIS, nama, rombel, dan rayon. Untuk impor, unggah file lalu periksa pratinjau sebelum disimpan.
3. Sistem membuat akun dengan peran siswa dan kata sandi awal acak, yang ditampilkan sekali agar dapat dibagikan ke siswa (usulan: dapat diunduh sebagai daftar).
4. Untuk menunjuk sekretaris: buka akun siswa, pilih Jadikan sekretaris. Sekretaris lama pada rombel yang sama otomatis kembali menjadi siswa.
5. Untuk siswa yang lupa kata sandi: pilih Reset kata sandi; sistem membuat kata sandi awal baru.
6. Untuk siswa yang lulus atau pindah: pilih Nonaktifkan. Untuk pindah rombel: ubah rombel pada akun.

**Kriteria Penerimaan:**
- Tidak ada pendaftaran mandiri; akun siswa dan sekretaris hanya dibuat oleh guru PJ.
- NIS harus unik; impor menampilkan baris yang gagal beserta alasannya dan tidak menyimpan baris yang salah.
- Kata sandi awal tersimpan sebagai hash, hanya tampil sekali, dan pengguna wajib menggantinya saat login pertama (`must_change_password`).
- Guru PJ hanya dapat mengelola akun berperan siswa dan sekretaris; akun guru PJ dan kepala sekolah tidak dapat diubah dari menu ini.
- Pergantian peran dan penonaktifan tidak menghapus riwayat setoran; akun nonaktif tidak bisa login dan tidak muncul di lembar setoran.
- Setiap rombel aktif memiliki tepat satu sekretaris (usulan); sistem memberi peringatan bila rombel belum punya sekretaris.

##### c. US-03 Mengelola rombel, rayon, dan tahun ajaran (Should)

Sebagai guru PJ, Saya ingin menambah dan memperbarui data rombel dan rayon serta memindahkan siswa saat tahun ajaran baru. Jadi, data setoran selalu mengikuti tahun ajaran yang berjalan.

**Detail Flow:**
1. Buat rombel baru untuk tahun ajaran baru.
2. Kelola daftar rayon beserta nama pembina.
3. Pindahkan siswa ke rombel baru secara massal (memakai alur akun pada US-02).
4. Nonaktifkan rombel tahun ajaran lama bila sudah tidak dipakai.

**Kriteria Penerimaan:**
- Nama rombel unik per tahun ajaran.
- Rombel lama tetap tersimpan agar riwayat setoran lama tetap menunjuk ke rombel yang benar.
- Rombel atau rayon yang masih dipakai siswa tidak dapat dihapus.

#### 2. Setoran mingguan (sekretaris)

##### a. US-04 Membuka setoran Jumat (Must)

Sebagai sekretaris, Saya ingin lembar setoran kelas saya untuk Jumat ini disiapkan sistem. Jadi, saya bisa langsung mengisi infak teman-teman sekelas.

**Detail Flow:**
1. Login dan buka dashboard.
2. Sistem menampilkan tanggal Jumat terdekat dan status setoran kelas: belum dibuat, draft, terkirim, revisi, atau terverifikasi.
3. Tekan Mulai setoran; sistem membuat setoran berstatus `draft` berisi daftar siswa aktif rombel.
4. Jika draft sudah ada, lanjutkan dari draft tersebut.

**Kriteria Penerimaan:**
- Hanya ada satu setoran per rombel per tanggal.
- Hanya siswa aktif rombel itu yang muncul.
- Setoran berstatus `submitted` atau `verified` tidak dapat diubah sekretaris.
- Tanggal selain Jumat hanya dibuka guru PJ bila Jumat libur (usulan).

##### b. US-05 Menginput infak per siswa (Must)

Sebagai sekretaris, Saya ingin mengisi nominal infak tiap siswa untuk setiap dana. Jadi, rekap kelas akurat.

**Detail Flow:**
1. Buka lembar setoran berstatus `draft`.
2. Tabel menampilkan siswa dalam baris dan dana dalam kolom: Infak Masjid, Pagi Berbagi, dan campaign yang aktif.
3. Ketik nominal tiap siswa; total per kolom dan total kelas ikut berubah.
4. Perubahan tersimpan otomatis sebagai draft.

**Kriteria Penerimaan:**
- Nominal berupa bilangan bulat rupiah, nol atau lebih.
- Sel kosong dianggap nol dan tidak membuat baris `contributions`.
- Hanya satu baris per setoran, siswa, dan dana.
- Data tetap ada bila halaman ditutup sebelum dikirim.

##### c. US-06 Quick fill dan bulk fill (Must)

Sebagai sekretaris, Saya ingin mengisi banyak siswa sekaligus. Jadi, input satu kelas selesai dalam hitungan menit.

**Detail Flow:**
1. Pilih Isi cepat pada lembar setoran.
2. Quick fill: isi satu nominal standar (misalnya Rp 2.000) untuk semua siswa pada satu dana.
3. Centang siswa yang tidak berinfak agar dikosongkan.
4. Bulk fill: pilih beberapa siswa lalu terapkan satu nominal, atau tempel kolom nominal dari spreadsheet.
5. Lihat pratinjau perubahan, terapkan, lalu ubah manual untuk pengecualian.

**Kriteria Penerimaan:**
- Pratinjau menampilkan jumlah siswa terdampak dan total baru sebelum diterapkan.
- Tersedia undo untuk langkah terakhir.
- Hasil tempelan dengan NIS atau nama tidak dikenal ditolak dan ditampilkan.
- Siswa yang sudah terisi tidak berubah kecuali dipilih Timpa.

##### d. US-07 Smart cash counter (Must)

Sebagai sekretaris, Saya ingin menghitung uang fisik per pecahan dan melihat selisihnya dengan catatan digital. Jadi, saya tahu ada kesalahan sebelum uang diserahkan.

**Detail Flow:**
1. Buka Hitung uang dan pilih dana.
2. Isi jumlah lembar atau keping tiap pecahan: 100.000, 50.000, 20.000, 10.000, 5.000, 2.000, 1.000, dan 500.
3. Sistem menjumlahkan total fisik dan membandingkannya dengan total digital.
4. Hijau berarti cocok; merah menampilkan lebih atau kurang beserta nominalnya.
5. Jika selisih, cek input atau hitung ulang, lalu simpan hasil hitung.

**Kriteria Penerimaan:**
- Total fisik dihitung otomatis dari pecahan x jumlah.
- Rincian pecahan tersimpan di `cash_breakdown`.
- Mengirim setoran dengan selisih memerlukan catatan alasan (usulan).
- Perubahan input digital memperbarui selisih seketika.

##### e. US-08 Mengirim setoran ke guru PJ (Must)

Sebagai sekretaris, Saya ingin mengirim setoran kelas ke guru PJ. Jadi, guru tahu data siap diperiksa saat saya menyerahkan uang dan map.

**Detail Flow:**
1. Pastikan total digital dan fisik sudah dibandingkan untuk setiap dana bernominal.
2. Centang Map fisik sudah diserahkan (atau centang saat mengantar).
3. Tekan Kirim.
4. Sistem mengubah status menjadi `submitted`, mengunci input, mencatat waktu, dan memberi notifikasi ke guru PJ.
5. Sekretaris mengantar uang dan map fisik.

**Kriteria Penerimaan:**
- Pengiriman ditolak bila belum ada hitungan fisik untuk dana yang bernominal.
- Setelah dikirim, data hanya dapat dibaca.
- Notifikasi sampai ke guru PJ.
- Waktu kirim tercatat.

##### f. US-09 Menangani permintaan revisi (Must)

Sebagai sekretaris, Saya ingin melihat alasan revisi dari guru dan memperbaiki setoran. Jadi, setoran bisa diverifikasi.

**Detail Flow:**
1. Notifikasi revisi muncul di dashboard.
2. Buka setoran: status `revision_requested` dan catatan guru tampil di bagian atas.
3. Setoran kembali dapat diedit.
4. Perbaiki input atau hitungan uang.
5. Kirim ulang; status kembali `submitted`.

**Kriteria Penerimaan:**
- Catatan guru tampil jelas.
- Riwayat status (dikirim, diminta revisi, dikirim ulang) terlihat.
- Guru PJ diberi tahu saat setoran dikirim ulang.

#### 3. Verifikasi dan rekap (guru PJ)

##### a. US-10 Menerima notifikasi dan melihat daftar setoran (Must)

Sebagai guru PJ, Saya ingin melihat setoran yang masuk dan perlu diverifikasi. Jadi, tidak ada setoran yang terlewat.

**Detail Flow:**
1. Login; lonceng menampilkan jumlah setoran baru.
2. Buka daftar setoran menunggu verifikasi: rombel, tanggal, total per dana, waktu kirim.
3. Saring berdasarkan tanggal, rombel, atau status.
4. Klik satu setoran untuk membuka detailnya.

**Kriteria Penerimaan:**
- Angka di lonceng sama dengan jumlah notifikasi belum dibaca.
- Notifikasi ditandai dibaca saat dibuka.
- Rombel yang belum menyetor pada Jumat tertentu dapat dilihat (usulan).

##### b. US-11 Memverifikasi setoran (Must)

Sebagai guru PJ, Saya ingin mencocokkan data setoran dengan uang dan map fisik, lalu mengesahkan atau meminta revisi. Jadi, hanya uang yang benar-benar diterima yang masuk saldo dana.

**Detail Flow:**
1. Buka detail: rincian per siswa, total digital, dan hitungan fisik dari sekretaris.
2. Terima uang dan map; hitung uang.
3. Isi jumlah diterima per dana (awalnya terisi sama dengan total fisik).
4. Pilih Verifikasi, atau Minta revisi disertai catatan.
5. Pada verifikasi, status menjadi `verified`, `verified_amount` tersimpan, dan saldo dana bertambah.

**Kriteria Penerimaan:**
- Setoran `verified` tidak dapat diubah.
- Catatan wajib bila jumlah diterima berbeda dari total digital, dan wajib pada permintaan revisi.
- Saldo dana bertambah sebesar `verified_amount`.
- Nama guru dan waktu verifikasi tercatat.

##### c. US-12 Rekap dan ekspor ke Excel (Must)

Sebagai guru PJ, Saya ingin mengekspor rekap ke file Excel. Jadi, rekap bisa dilaporkan dan diarsipkan.

**Detail Flow:**
1. Buka menu Laporan.
2. Pilih jenis: rekap setoran, rekap per siswa, rekap pengeluaran, atau saldo dana.
3. Pilih rentang tanggal dan saringan.
4. Tekan Ekspor dan unduh file `.xlsx`.

**Kriteria Penerimaan:**
- Hanya setoran terverifikasi dan pengeluaran disetujui yang masuk rekap resmi.
- Total di file sama dengan total di layar.
- Nama file memuat jenis laporan dan periode.
- Kepala sekolah dapat mengekspor rekap yang sama (usulan).

#### 4. Pengajuan bantuan

##### a. US-13 Mengajukan penerimaan bantuan (Must)

Sebagai warga sekolah, warga sekitar, atau siswa, Saya ingin mengajukan permohonan bantuan. Jadi, kesulitan saya dapat dipertimbangkan.

**Detail Flow:**
1. Buka formulir pengajuan (siswa dapat login, pengunjung tanpa akun).
2. Isi nama, jenis pengaju, kontak, judul, alasan, dan nominal yang diminta; unggah dokumen pendukung.
3. Kirim; sistem memberi kode tiket.
4. Pantau status kapan saja dengan kode tiket.

**Kriteria Penerimaan:**
- Kolom wajib divalidasi.
- Jenis dan ukuran file dibatasi (usulan: PDF, JPG, PNG, maksimal 5 MB).
- Formulir publik dilindungi pembatasan frekuensi dan captcha (usulan).
- Status awal `pending_guru`; guru PJ menerima notifikasi.

##### b. US-14 Memeriksa pengajuan bantuan (Must)

Sebagai guru PJ, Saya ingin memeriksa kelayakan pengajuan sebelum diteruskan. Jadi, kepala sekolah hanya menerima pengajuan yang layak.

**Detail Flow:**
1. Buka notifikasi lalu daftar pengajuan.
2. Baca detail dan dokumen pendukung.
3. Pilih Teruskan ke kepala sekolah (status `pending_kepsek`) atau Tolak dengan alasan.
4. Pengaju melihat perubahan status lewat kode tiket.

**Kriteria Penerimaan:**
- Penolakan wajib disertai alasan.
- Pengajuan yang diteruskan memicu notifikasi ke kepala sekolah.
- Pemeriksa dan waktunya tercatat (`reviewed_by`, `reviewed_at`).

##### c. US-15 Menyetujui pengajuan bantuan (Must)

Sebagai kepala sekolah, Saya ingin menyetujui atau menolak pengajuan bantuan. Jadi, penyaluran dana sesuai kebijakan sekolah.

**Detail Flow:**
1. Buka notifikasi dan detail pengajuan beserta catatan guru.
2. Pilih Setujui: isi nominal disetujui (boleh lebih kecil dari yang diminta) dan pilih dana sumber; atau Tolak dengan alasan.
3. Status menjadi `approved` atau `rejected`.
4. Guru PJ diberi tahu agar menyiapkan laporan pengeluaran.

**Kriteria Penerimaan:**
- Sistem memperingatkan bila nominal melebihi saldo dana sumber.
- Keputusan tercatat (`approved_by`, `approved_at`).
- Pengajuan yang sudah diputuskan tidak dapat diubah.

#### 5. Pengeluaran dan nota

##### a. US-16 Membuat laporan pengeluaran (Must)

Sebagai guru PJ, Saya ingin mencatat penggunaan dana beserta rincian barangnya. Jadi, setiap pengeluaran terdokumentasi dan bisa disetujui.

**Detail Flow:**
1. Pilih Buat pengeluaran, opsional dari pengajuan yang sudah disetujui.
2. Isi judul, jenis tujuan, tanggal, penerima manfaat, deskripsi, dan dana sumber.
3. Tambah rincian barang (nama, jumlah, harga satuan); sistem menghitung subtotal dan total.
4. Unggah foto bukti.
5. Tentukan apakah tampil di halaman transparansi.
6. Tekan Ajukan persetujuan; status `pending_approval` dan kepala sekolah diberi notifikasi.

**Kriteria Penerimaan:**
- Total sama dengan jumlah subtotal rincian.
- Tidak bisa diajukan tanpa sedikitnya satu rincian.
- Total melebihi saldo dana ditolak sistem (usulan).
- Draft dapat disimpan dan diedit sebelum diajukan.

##### b. US-17 Menyetujui pengeluaran (Must)

Sebagai kepala sekolah, Saya ingin menyetujui atau menolak laporan pengeluaran. Jadi, tidak ada dana keluar tanpa persetujuan saya.

**Detail Flow:**
1. Buka notifikasi lalu detail laporan: tujuan, rincian, bukti, saldo dana.
2. Pilih Setujui: status `approved`, nomor nota dibuat otomatis, saldo dana berkurang.
3. Atau pilih Tolak dengan alasan; laporan kembali ke guru PJ untuk direvisi.

**Kriteria Penerimaan:**
- Nomor nota unik dan berurutan (usulan format: `NOTA/PB/tahun/nomor`).
- Laporan `approved` tidak dapat diubah.
- Penolakan wajib disertai alasan.
- Penyetuju dan waktu tercatat.

##### c. US-18 Nota PDF otomatis (Must)

Sebagai guru PJ, Saya ingin mengunduh nota PDF dari pengeluaran yang sudah disetujui. Jadi, saya punya bukti resmi untuk arsip dan penerima manfaat.

**Detail Flow:**
1. Setelah `approved`, tombol Unduh nota muncul.
2. Sistem membuat PDF dari data laporan: kop sekolah, nomor nota, tanggal, dana, penerima manfaat, tabel rincian, total, dan nama penyetuju.
3. Unduh atau cetak.

**Kriteria Penerimaan:**
- Nota hanya dapat dibuat untuk pengeluaran `approved`.
- Isi nota sama persis dengan data laporan.
- Nota dapat diunduh ulang kapan saja dengan isi yang sama.

#### 6. Fundraising campaign

##### a. US-19 Membuat campaign (Must)

Sebagai guru PJ, Saya ingin membuat campaign untuk tujuan khusus, misalnya penggalangan dana korban bencana. Jadi, dana khusus itu terpisah dari dana rutin.

**Detail Flow:**
1. Isi judul, deskripsi, target nominal, tanggal mulai dan selesai, serta gambar sampul.
2. Simpan sebagai draft, atau tekan Ajukan (status `pending_approval`).
3. Kepala sekolah menerima notifikasi.

**Kriteria Penerimaan:**
- Judul dan periode wajib diisi; target lebih dari nol.
- Slug halaman dibuat otomatis dan unik.
- Campaign belum tampil di publik sebelum disetujui.

##### b. US-20 Menyetujui campaign (Must)

Sebagai kepala sekolah, Saya ingin menyetujui atau menolak campaign. Jadi, hanya campaign yang sah yang menerima dana.

**Detail Flow:**
1. Buka pengajuan campaign dan detailnya.
2. Setujui: status `active`; sistem membuat dana campaign yang muncul sebagai kolom di lembar setoran dan di halaman publik.
3. Atau Tolak dengan alasan; guru PJ dapat merevisi dan mengajukan ulang.
4. Guru PJ menutup campaign (`completed`) saat target tercapai atau periode selesai.

**Kriteria Penerimaan:**
- Setelah aktif, target dan periode tidak berubah tanpa persetujuan ulang (usulan).
- Saldo dana campaign yang tersisa disalurkan lewat pengeluaran biasa.
- Campaign `completed` atau `cancelled` tidak muncul sebagai kolom input.

##### c. US-21 Berinfak ke campaign dan memantau progres (Should)

Sebagai siswa, Saya ingin berinfak ke campaign dan melihat progresnya. Jadi, saya tahu sumbangan kelas kami berdampak.

**Detail Flow:**
1. Siswa menyerahkan infak ke sekretaris dan menyebut campaign yang dituju.
2. Sekretaris mengisi kolom campaign pada lembar setoran.
3. Setelah guru PJ memverifikasi, progres di halaman campaign bertambah.
4. Siswa melihat total terkumpul, persentase target, dan sisa waktu.

**Kriteria Penerimaan:**
- Progres hanya menghitung `verified_amount`.
- Halaman campaign tidak menampilkan nominal per siswa.
- Persentase dan total sama dengan rekap guru PJ.

#### 7. Transparansi, profil, dan gamifikasi

##### a. US-22 Melihat transparansi dana (Must)

Sebagai siswa atau pengunjung, Saya ingin melihat dana terkumpul dan untuk apa dipakai. Jadi, saya percaya infak dikelola dengan baik.

**Detail Flow:**
1. Buka halaman Transparansi (tanpa login).
2. Lihat ringkasan per dana: total masuk, total keluar, saldo.
3. Lihat daftar pengeluaran disetujui terbaru: tanggal, judul, tujuan, nominal, nomor nota.
4. Buka detail untuk rincian barang dan foto bukti bila ditandai publik.
5. Saring per dana dan bulan.

**Kriteria Penerimaan:**
- Hanya pengeluaran `approved` dengan `is_public` aktif yang tampil.
- Angka sama dengan rekap guru PJ.
- Nominal infak per siswa tidak ditampilkan.
- Nama penerima bantuan dapat disamarkan menjadi inisial (usulan).

##### b. US-23 Profil dan rekap infak siswa (Must)

Sebagai siswa, Saya ingin melihat rekap infak saya. Jadi, saya tahu berapa dan kapan saya sudah berinfak.

**Detail Flow:**
1. Login lalu buka Profil.
2. Lihat rekap per Jumat: tanggal, dana, nominal, status verifikasi.
3. Lihat total infak per dana, jumlah Jumat berpartisipasi, dan rentetan berturut-turut.

**Kriteria Penerimaan:**
- Siswa hanya melihat data miliknya.
- Infak yang belum diverifikasi ditandai menunggu verifikasi.
- Angka konsisten dengan rekap kelas.

##### c. US-24 Gamifikasi siswa, rombel, dan rayon (Should)

Sebagai siswa, Saya ingin mendapat poin, lencana, dan melihat peringkat. Jadi, saya terdorong berinfak secara rutin.

**Detail Flow:**
1. Setiap setoran `verified` menghasilkan poin partisipasi bagi siswa yang berinfak.
2. Lencana diberikan otomatis saat syarat terpenuhi.
3. Papan peringkat menampilkan siswa, rombel, dan rayon.

**Kriteria Penerimaan:**
- Peringkat berdasarkan partisipasi, bukan besar nominal (usulan, agar tidak membebani siswa).
- Poin rombel dan rayon memakai rata-rata per anggota agar adil.
- Poin dihitung ulang konsisten dari data infak.
- Siswa dapat memilih tidak tampil di papan peringkat (usulan).

#### 8. Notifikasi

##### a. US-25 Notifikasi di dashboard (Must)

Sebagai guru PJ atau kepala sekolah, Saya ingin diberi tahu setiap ada yang perlu diverifikasi atau disetujui. Jadi, tidak ada yang tertunda tanpa saya sadari.

**Detail Flow:**
1. Kejadian terjadi: setoran dikirim, pengajuan masuk, pengeluaran diajukan, atau campaign diajukan.
2. Sistem membuat notifikasi untuk penerima yang sesuai.
3. Lonceng menampilkan jumlah belum dibaca.
4. Klik notifikasi membuka halaman terkait dan menandainya dibaca.
5. Sekretaris juga menerima notifikasi revisi dan verifikasi (usulan).

**Kriteria Penerimaan:**
- Notifikasi hanya untuk peran yang berwenang.
- Satu kejadian tidak menghasilkan notifikasi ganda.
- Jumlah diperbarui berkala tanpa muat ulang manual (usulan: tiap 30 detik).
- Tautan membuka item yang tepat.

## F. Asumsi dan Hal yang Perlu Dikonfirmasi

| No | Hal | Asumsi dalam dokumen ini | Dikonfirmasi oleh |
| --- | --- | --- | --- |
| 1 | Pengelola akun dan data master | Guru PJ membuat dan mengelola akun siswa dan sekretaris (termasuk impor Excel, reset kata sandi, penonaktifan) serta data rombel dan rayon. Tidak ada pendaftaran mandiri. | Guru PJ |
| 2 | Kata sandi awal akun | Dibuat acak oleh sistem, ditampilkan sekali kepada guru PJ, dan wajib diganti saat login pertama. Alternatif: memakai NIS sebagai kata sandi awal (lebih mudah tetapi kurang aman). | Guru PJ |
| 3 | Akun guru PJ dan kepala sekolah | Dibuat oleh pengembang lewat seeder atau perintah khusus, bukan lewat menu Akun. | Kepala sekolah |
| 4 | Pecahan uang pada smart cash counter | 100.000, 50.000, 20.000, 10.000, 5.000, 2.000, 1.000, dan 500. | Guru PJ |
| 5 | Pengeluaran dari dana masjid | Memakai alur persetujuan kepala sekolah yang sama seperti dana Pagi Berbagi. | Kepala sekolah |
| 6 | Aturan poin gamifikasi | 10 poin untuk tiap Jumat siswa berinfak (dana apa pun); bonus 5 poin untuk 4 Jumat berturut-turut. Lencana awal: Infak Pertama, Konsisten 4 Minggu, Satu Kelas Kompak (rombel), Rayon Teraktif (rayon). | Guru PJ |
| 7 | Setoran dengan selisih uang | Boleh dikirim bila disertai catatan alasan; guru PJ memutuskan saat verifikasi. | Guru PJ |
| 8 | Nominal infak standar | Tidak ditetapkan sistem; sekretaris menentukan nominal saat quick fill. | Guru PJ |
| 9 | Privasi penerima bantuan di halaman publik | Nama dapat disamarkan menjadi inisial, dan pengeluaran dapat ditandai tidak publik. | Kepala sekolah |
| 10 | Batas pengeluaran | Pengeluaran tidak boleh melebihi saldo dana sumber. | Kepala sekolah |
| 11 | Pergantian tahun ajaran | Rombel dibuat baru tiap tahun ajaran dan siswa dipindahkan; riwayat setoran lama tetap menunjuk ke rombel lama. | Guru PJ |
