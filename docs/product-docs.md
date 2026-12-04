# Product Documentation — PagiBagi (Pagi Berbagi)

**Tagline:** *Berbagi Dari Pagi — Setiap Jumat Berbagi, Setiap Rupiah Terjaga.*  
**Versi Dokumen:** 1.1 (Sinkron dengan implementasi aktual `DB-01` s/d `US-28`)  
**Terakhir Diperbarui:** 4 Desember 2026  
**Target Pembaca:** Pihak Sekolah (Kepala Sekolah, Guru PJ, Sekretaris Rombel, Siswa), Tim Produk, & Developer

---

## Daftar Isi

1. [Ringkasan Produk](#1-ringkasan-produk)
2. [Peran Pengguna & Matriks Hak Akses](#2-peran-pengguna--matriks-hak-akses)
3. [Peta Fitur & Modul Produk](#3-peta-fitur--modul-produk)
4. [Alur Kerja End-to-End](#4-alur-kerja-end-to-end)
5. [Siklus Hidup Status & Aturan Bisnis Inti](#5-siklus-hidup-status--aturan-bisnis-inti)
6. [Panduan Operasional Per Peran](#6-panduan-operasional-per-peran)
7. [Identitas Visual & Prinsip UX](#7-identitas-visual--prinsip-ux)
8. [Konfigurasi Produk, Stack Teknis & Mode Testing](#8-konfigurasi-produk-stack-teknis--mode-testing)
9. [Indeks Dokumentasi & Keterlacakan Fitur](#9-indeks-dokumentasi--keterlacakan-fitur)
10. [FAQ Operasional](#10-faq-operasional)

---

## 1. Ringkasan Produk

### 1.1. Tentang PagiBagi

**PagiBagi (Pagi Berbagi)** adalah aplikasi web pengelolaan dana infak Jumat sekolah secara menyeluruh — mulai dari pencatatan setoran mingguan per siswa oleh sekretaris kelas, pencocokan uang fisik lewat *Smart Cash Counter*, verifikasi oleh Guru Penanggung Jawab (Guru PJ), pengajuan bantuan sosial oleh siswa maupun warga sekitar, persetujuan berjenjang oleh Kepala Sekolah, penerbitan nota PDF otomatis, hingga laporan transparansi publik dan gamifikasi partisipasi.

### 1.2. Masalah yang Diselesaikan

Sebelum menggunakan PagiBagi, operasional kegiatan Pagi Berbagi di sekolah menghadapi empat kendala utama:

1. **Pencatatan ganda:** Sekretaris kelas harus menulis nominal infak siswa secara manual di map fisik lalu menyalinnya ulang ke spreadsheet setiap Jumat.
2. **Pencocokan uang fisik rawan selisih:** Total angka digital dibandingkan secara manual dengan uang tunai tanpa alat bantu hitung per pecahan.
3. **Penyaluran dana kurang terdokumentasi:** Pengeluaran, penerima manfaat, bukti transaksi, nomor nota, serta persetujuan Kepala Sekolah belum tercatat dalam satu alur terstruktur.
4. **Minimnya transparansi ke penyumbang:** Siswa yang rutin berinfak setiap Jumat belum memiliki kanal resmi untuk melihat rekap partisipasi maupun realisasi penggunaan dana.

### 1.3. Kantong Dana Utama

PagiBagi berfokus penuh pada **dua kantong dana tetap** yang aktif dikelola sekolah:

| Kode Dana | Nama Dana | Jenis (`funds.type`) | Peruntukan Utama |
| :--- | :--- | :--- | :--- |
| `MASJID` | **Infak Masjid** | `masjid` | Dana rutin pembangunan dan kemakmuran masjid sekolah. |
| `PAGI-BERBAGI` | **Dana Pagi Berbagi** | `pagi_berbagi` | Dana bantuan sosial untuk siswa dan warga sekitar sekolah yang membutuhkan. |

### 1.4. Ruang Lingkup Produk

**Termasuk dalam cakupan saat ini (In-Scope):**
- Portal publik beranda, transparansi penggunaan dana, pengajuan bantuan sosial, dan pelacakan status tiket.
- Autentikasi berbasis peran (4 peran internal + akses publik) tanpa pendaftaran mandiri.
- Manajemen akun siswa & sekretaris serta data master rombel, rayon, dan transisi tahun ajaran.
- Lembar setoran Jumat berbasis matriks per siswa dengan autosave, *Smart Cash Counter* 8 pecahan, dan alur revisi.
- Verifikasi setoran oleh Guru PJ, monitoring rombel yang belum menyetor, dan rekap ekspor Excel `.xlsx`.
- Alur pengajuan bantuan 2 tahap (Guru PJ → Kepala Sekolah), laporan pengeluaran, persetujuan Kepala Sekolah, dan nota PDF otomatis berkop sekolah.
- Profil rekap infak siswa, kartu cap Jumat, papan konsistensi gamifikasi, dan pusat notifikasi dalam aplikasi.

**Di luar cakupan saat ini (Out-of-Scope):**
- Pembayaran online / *payment gateway* (infak tetap dikumpulkan tunai melalui sekretaris kelas).
- Aplikasi mobile native (diakses melalui web responsif di desktop maupun ponsel).
- Integrasi langsung ke sistem akuntansi atau perbankan eksternal.
- Notifikasi melalui WhatsApp atau Email (notifikasi tersedia di dalam aplikasi).


---

## 2. Peran Pengguna & Matriks Hak Akses

PagiBagi melayani **5 kategori pengguna** (4 peran login internal dan 1 peran publik tanpa akun):

| Peran | Identitas Login | Dashboard Awal | Tanggung Jawab Utama |
| :--- | :--- | :--- | :--- |
| **Pengunjung (Publik)** | Tanpa login | `/` (Beranda) | Melihat transparansi penggunaan dana, mengajukan bantuan sosial, dan melacak status tiket. |
| **Siswa** (`siswa`) | NIS + Kata Sandi | `/siswa/profil` | Melihat rekap infak pribadi, kartu cap Jumat, poin/lencana, papan konsistensi, mengajukan & melacak/membatalkan bantuan sendiri. |
| **Sekretaris Rombel** (`sekretaris`) | NIS + Kata Sandi | `/sekretaris/setoran` | Seluruh hak akses Siswa + membuka setoran Jumat kelasnya, menginput infak per siswa, menghitung uang fisik (*Smart Cash Counter*), mengirim setoran, dan memperbaiki revisi. |
| **Guru PJ** (`guru_pj`) | NIP / Email + Kata Sandi | `/guru-pj/verifikasi` | Memverifikasi setoran kelas, memantau rombel belum setor, memeriksa pengajuan bantuan, menyusun laporan pengeluaran, mengunduh nota PDF, mengekspor laporan Excel, mengelola akun siswa/sekretaris, dan mengelola data master rombel/rayon. |
| **Kepala Sekolah** (`kepala_sekolah`) | NIP / Email + Kata Sandi | `/kepala-sekolah/persetujuan` | Menyetujui/menolak pengajuan bantuan (menetapkan nominal & dana sumber), menyetujui/menolak laporan pengeluaran (menerbitkan nomor nota), melihat & mengekspor laporan keuangan, serta mengunduh nota PDF. |

### Matriks Hak Akses per Modul

| Modul / Fitur | Publik | Siswa | Sekretaris | Guru PJ | Kepala Sekolah |
| :--- | :---: | :---: | :---: | :---: | :---: |
| Beranda & Transparansi Dana (`/`, `/transparansi`) | Lihat | Lihat | Lihat | Lihat | Lihat |
| Ajukan Bantuan & Lacak Tiket (`/ajukan-bantuan`, `/lacak-tiket`) | Ya | Ya | Ya | Lihat | Lihat |
| Riwayat & Pembatalan Pengajuan Sendiri (`/siswa/pengajuan-bantuan`) | — | Ya | Ya | — | — |
| Profil Siswa, Avatar, Rekap Infak & Opt-Out Peringkat (`/siswa/profil`) | — | Ya | Ya | — | — |
| Papan Konsistensi Gamifikasi (`/gamifikasi`) | Top 3 di Beranda | Penuh | Penuh | Penuh | Penuh |
| Lembar Setoran Mingguan & Smart Cash Counter (`/sekretaris/setoran`) | — | — | Rombel Sendiri | — | — |
| Verifikasi Setoran & Monitoring Rombel (`/guru-pj/verifikasi`) | — | — | — | Ya | — |
| Manajemen Akun Siswa & Sekretaris (`/guru-pj/akun`) | — | — | — | Ya | — |
| Manajemen Rombel, Rayon & Pindah Massal (`/guru-pj/rombel`, `/guru-pj/rayon`) | — | — | — | Ya | — |
| Pemeriksaan Pengajuan Bantuan (`/guru-pj/pengajuan-bantuan`) | — | — | — | Ya | — |
| Pengelolaan Laporan Pengeluaran (`/guru-pj/pengeluaran`) | — | — | — | Ya | — |
| Persetujuan Bantuan & Pengeluaran (`/kepala-sekolah/persetujuan`) | — | — | — | — | Ya |
| Laporan Keuangan & Ekspor Excel (`/laporan`) | — | — | — | Ya | Ya |
| Unduh Nota PDF Resmi (`/pengeluaran/{id}/nota-pdf` & `/lacak-tiket/{ticketCode}/nota-pdf`) | Tiket Cair | Tiket Cair | Tiket Cair | Ya | Ya |
| Pusat Notifikasi dalam Aplikasi (`/notifikasi`) | — | — | Ya | Ya | Ya |

> **Catatan Keamanan Akses:** Akses ke rute milik peran lain otomatis ditolak dengan halaman **HTTP 403**. Akun dengan `is_active = false` tidak dapat masuk (dan sesi aktifnya langsung dihentikan). Akun dengan `must_change_password = true` wajib mengganti kata sandi awal di `/ganti-kata-sandi` sebelum dapat membuka fitur lain.

---

## 3. Peta Fitur & Modul Produk

### Modul 1: Autentikasi, Keamanan Sesi & Manajemen Akun (`US-01`, `US-02`)

- **Satu Form Login Serbaguna (`/login`):** Menerima `NIS` (siswa/sekretaris) atau `NIP` / `Email` (Guru PJ & Kepala Sekolah). Tidak ada fitur pendaftaran mandiri (`/register`).
- **Keamanan Sesi & Kata Sandi:**
  - *Rate limiting* `5 kali/menit` pada endpoint login dan ganti kata sandi.
  - Sesi otomatis berakhir setelah **2 jam idle** (`SESSION_LIFETIME=120`) tanpa opsi *Remember Me*.
  - Kata sandi baru minimal **8 karakter**, tidak boleh sama dengan kata sandi lama, dan tidak boleh sama dengan `NIS`, `NIP`, maupun `Email` pengguna.
- **Manajemen Akun Siswa & Sekretaris (`/guru-pj/akun`):**
  - Tambah siswa satu per satu melalui formulir dengan validasi keunikan `NIS`, rombel, dan rayon.
  - Sistem membuat **kata sandi awal acak** 8 karakter yang hanya tampil sekali di banner layar dan memaksa ganti sandi saat login pertama.
  - **Penunjukan Sekretaris:** Menunjuk siswa menjadi sekretaris otomatis mengembalikan sekretaris lama di rombel yang sama menjadi `siswa`. Guru PJ juga mendapat indikator jika ada rombel aktif tanpa sekretaris.
  - **Reset Kata Sandi, Nonaktif Massal & Soft Delete:** Akun siswa yang lulus/pindah cukup dinonaktifkan (`is_active = false`) agar riwayat infak tetap utuh. Guru PJ hanya dapat mengelola akun `siswa` dan `sekretaris` (akun `guru_pj` dan `kepala_sekolah` dilindungi dari menu ini).

### Modul 2: Data Master Rombel, Rayon & Tahun Ajaran (`US-03`)

- **Pengelolaan Rombel (`/guru-pj/rombel`):** Nama rombel unik per tahun ajaran (`name` + `academic_year`), dilengkapi tingkat kelas (`grade_level`) dan status aktif (`is_active`).
- **Pengelolaan Rayon (`/guru-pj/rayon`):** Kode rayon unik (`code`), nama rayon, dan nama pembimbing/mentor (`mentor_name`).
- **Transisi Tahun Ajaran (Pindah Rombel Massal — `/guru-pj/rombel/pindah-massal`):** Guru PJ dapat memindahkan siswa dari rombel lama ke rombel tahun ajaran baru secara massal lalu menonaktifkan rombel lama tanpa merusak riwayat setoran terdahulu.
- **Integritas Data:** Rombel atau rayon yang masih digunakan oleh siswa atau riwayat setoran tidak dapat dihapus permanen.

### Modul 3: Setoran Infak Mingguan & Smart Cash Counter (`US-04`, `US-05`, `US-07`, `US-08`, `US-09`, `US-26`)

- **Pembukaan Setoran Jumat (`/sekretaris/setoran`):**
  - Pada hari Jumat (atau hari apa pun saat *Mode Testing* `US-26` aktif), sekretaris menekan **Mulai Setoran** untuk membuat lembar `draft` berisi daftar seluruh siswa aktif di rombelnya.
  - Sistem menjamin maksimal **1 setoran per rombel per tanggal**.
- **Tabel Matriks Input Infak dengan Autosave (`/sekretaris/setoran/{id}`):**
  - Baris menampilkan siswa aktif rombel; kolom menampilkan kantong dana aktif (`Infak Masjid` dan `Dana Pagi Berbagi`).
  - Nominal berupa bilangan bulat rupiah (`>= 0`). Sel kosong atau bernilai `0` tidak membuat baris kontribusi.
  - Setiap perubahan tersimpan otomatis (*autosave*) dan langsung memperbarui total per dana serta total gabungan rombel.
- **Smart Cash Counter Gabungan Rombel:**
  - Sekretaris mengisi jumlah lembar/keping untuk **8 pecahan rupiah**: `Rp 100.000`, `Rp 50.000`, `Rp 20.000`, `Rp 10.000`, `Rp 5.000`, `Rp 2.000`, `Rp 1.000`, dan `Rp 500`.
  - Sistem menghitung total uang fisik secara real-time dan membandingkannya dengan total catatan digital gabungan rombel (`Infak Masjid + Dana Pagi Berbagi`).
  - Indikator **hijau** menandakan cocok (`selisih Rp 0`); indikator **merah** menunjukkan nominal lebih/kurang.
- **Pengiriman Setoran & Penyerahan Map Fisik:**
  - Setoran hanya dapat dikirim (`submitted`) jika total digital `> Rp 0`, rincian pecahan terisi, dan **selisih fisik vs digital = Rp 0**.
  - Sekretaris dapat menandai status **Map fisik sudah diserahkan** saat mengirim atau setelah mengirim (sebelum diverifikasi).
  - Setelah berstatus `submitted`, lembar terkunci (*read-only*) dan notifikasi dikirim ke Guru PJ.
- **Penanganan Revisi:** Jika Guru PJ meminta revisi (`revision_requested`), catatan alasan tampil jelas di bagian atas. Sekretaris membuka kembali lembar menjadi `draft`, memperbaiki input/pecahan, lalu mengirim ulang (`resubmitted`) dengan kronologi terekam pada `status_history`.

### Modul 4: Verifikasi Setoran & Monitoring Kepatuhan (`US-10`, `US-11`)

- **Daftar Antrean & Filter (`/guru-pj/verifikasi`):** Menampilkan tab status (`Menunggu Verifikasi`, `Perlu Revisi`, `Draft`, `Terverifikasi`, `Semua`), filter rombel, dan rentang tanggal.
- **Monitoring Rombel Belum Menyetor:** Menampilkan daftar rombel aktif yang belum mengirimkan setoran pada tanggal Jumat berjalan (atau tanggal hari ini saat *Mode Testing* aktif), lengkap dengan nama sekretaris dan statusnya.
- **Detail & Aksi Verifikasi (`/guru-pj/verifikasi/{id}`):**
  - Guru PJ memeriksa rincian infak per siswa, total digital per dana, dan rincian pecahan uang fisik dari sekretaris.
  - Guru PJ mengonfirmasi nominal diterima (`verified_amount`) per dana (otomatis terisi sama dengan `digital_amount`, dapat disesuaikan disertai catatan wajib jika berbeda), lalu memilih:
    - **Sahkan / Verifikasi (`verified`):** Mengunci setoran secara permanen, menambah saldo dana, memicu pembaruan cache gamifikasi, dan memberi notifikasi ke sekretaris.
    - **Minta Revisi (`revision_requested`):** Wajib menyertakan catatan revisi dan mengirim notifikasi ke sekretaris.

### Modul 5: Pengajuan Bantuan & Pelacakan Tiket (`US-13`, `US-14`, `US-15`)

- **Formulir Pengajuan Bantuan (`/ajukan-bantuan`):**
  - Dapat diakses **publik tanpa login** maupun **siswa/sekretaris yang sudah login** (nama & kategori `siswa` terisi otomatis jika login).
  - Kolom: nama pemohon, kategori (`siswa`, `warga_sekolah`, `warga_sekitar`), nomor HP/WhatsApp, judul permohonan, alasan (min. 20 karakter), nominal diminta (`Rp 10.000` – `Rp 100.000.000`), serta unggah **dokumen pendukung wajib** (`PDF/JPG/JPEG/PNG`, maks. `5 MB`, disimpan di storage private).
  - Dilindungi *rate limit* (`3 pengajuan per 10 menit`) dan *honeypot* anti-bot (`website_url`).
  - Sistem menerbitkan kode tiket unik berformat **`PB-TIKET-YYYY-XXXXXX`**, menampilkan **kotak peringatan (*warning*) agar pemohon segera menyalin & menyimpan kode tiket** (`US-28`, karena kode hanya tampil sekali di halaman konfirmasi), dan mengirim notifikasi ke Guru PJ.
- **Pelacakan Status Tiket Publik (`/lacak-tiket`):**
  - Pengaju memasukkan kode tiket (*rate limit* `30 kali/menit`) untuk memantau progres 4 tahap tanpa perlu login, sekaligus mengunduh **Nota PDF resmi** (`/lacak-tiket/{ticketCode}/nota-pdf`) apabila bantuan telah disetujui & dicairkan.
  - Demi privasi, nama pemohon di halaman publik disamarkan (contoh: `Budi Santoso` → `B*** S******`).
  - Siswa yang login juga memiliki halaman **Pengajuan Saya (`/siswa/pengajuan-bantuan`)** (memakai Yajra DataTables) dan dapat membatalkan pengajuan selama status masih `pending_guru`.
- **Pemeriksaan Tahap 1 oleh Guru PJ (`/guru-pj/pengajuan-bantuan`):**
  - Guru PJ meninjau detail serta dokumen pendukung terautentikasi, lalu **Meneruskan ke Kepala Sekolah** (`pending_kepsek`, opsional catatan telaah) atau **Menolak** (`rejected`, wajib alasan).
- **Persetujuan Tahap 2 oleh Kepala Sekolah (`/kepala-sekolah/persetujuan`):**
  - Kepala Sekolah memilih **Setujui** dengan menentukan **dana sumber** dan **nominal disetujui** (`Rp 1` s/d nominal diminta, divalidasi tidak melebihi saldo dana tersedia), atau **Tolak** (`rejected`, wajib alasan).
  - Saat disetujui, sistem **otomatis** mencatat laporan pengeluaran resmi (`expenses.status = 'approved'`) beserta rincian itemnya, menerbitkan nomor nota **`NOTA/PB/YYYY/NNN`**, langsung mengurangi saldo dana sumber, mengubah status pengajuan langsung menjadi **`disbursed`** (*Dana Disalurkan*), dan mengirim notifikasi beserta nomor nota ke Guru PJ (tanpa perlu membuat ulang laporan pengeluaran secara terpisah).

### Modul 6: Laporan Pengeluaran, Persetujuan & Nota PDF Otomatis (`US-16`, `US-17`, `US-18`)

- **Penyusunan Laporan Pengeluaran oleh Guru PJ (`/guru-pj/pengeluaran`):**
  - Dapat dibuat secara mandiri maupun **ditautkan ke pengajuan bantuan yang sudah `approved`** (1 pengajuan hanya dapat tertaut ke 1 pengeluaran aktif).
  - Memuat: sumber dana, kategori tujuan (`bantuan_siswa`, `bantuan_warga`, `kegiatan`, `pembangunan_masjid`, `operasional`, `lainnya`), tanggal, penerima manfaat, uraian, opsi **tampilkan di transparansi publik (`is_public`)**, foto/dokumen bukti pengeluaran, serta minimal **1 rincian barang** (`nama`, `qty`, `harga satuan` → `subtotal` otomatis).
  - Dapat disimpan sebagai `draft` atau langsung diajukan (`pending_approval`). Saat diajukan, sistem memvalidasi ketersediaan bukti serta memastikan **total pengeluaran tidak melebihi saldo dana tersedia**.
  - Laporan yang ditolak Kepala Sekolah (`rejected`) dapat direvisi dan diajukan ulang, atau dibatalkan (`cancelled`).
- **Persetujuan Pengeluaran oleh Kepala Sekolah (`/kepala-sekolah/persetujuan`):**
  - Kepala Sekolah memeriksa rincian item, bukti pengeluaran, dan perbandingan terhadap saldo dana sumber.
  - Saat disetujui (`approved`):
    1. Sistem memvalidasi ulang kecukupan saldo dengan *database row lock*.
    2. Menerbitkan **Nomor Nota resmi** berurutan per tahun berformat **`NOTA/PB/YYYY/001`**.
    3. Saldo dana sumber berkurang sebesar `total_amount`.
    4. Jika tertaut dengan pengajuan bantuan, status pengajuan otomatis berubah menjadi **`disbursed`** (*Dana Disalurkan*).
    5. Mengirim notifikasi hasil keputusan ke Guru PJ.
- **Nota PDF Otomatis (`/pengeluaran/{id}/nota-pdf` & `/lacak-tiket/{ticketCode}/nota-pdf`):**
  - Hanya tersedia untuk pengeluaran berstatus `approved` dan dapat diunduh ulang kapan saja oleh Guru PJ, Kepala Sekolah, maupun pemohon/siswa melalui halaman Lacak Tiket & Pengajuan Saya untuk tiket bantuan yang sudah dicairkan.
  - Dihasilkan otomatis menggunakan `DomPDF` lengkap dengan **Kop Sekolah resmi** (`config/pagibagi.php`), nomor nota, tanggal, sumber dana, penerima manfaat, tabel rincian item & total, serta nama penyetuju.

### Modul 7: Laporan Keuangan & Ekspor Excel (`US-12`)

- **Pusat Laporan (`/laporan` — Guru PJ & Kepala Sekolah):**
  - Hanya menghitung data resmi: setoran berstatus `verified` dan pengeluaran berstatus `approved`.
  - Menyediakan **4 jenis tampilan laporan** dengan filter rentang tanggal, rombel, rayon, dan dana:
    1. **Saldo Dana 4 Kolom:** Saldo Awal, Masuk Periode, Keluar Periode, Saldo Akhir per dana.
    2. **Rekap Setoran:** Daftar setoran terverifikasi per Jumat per rombel beserta verifikator dan rincian per dana.
    3. **Rekap per Siswa:** Total infak dan jumlah setoran per siswa pada periode terpilih.
    4. **Rekap Pengeluaran:** Daftar pengeluaran disetujui lengkap dengan nomor nota, kategori tujuan, dan penerima manfaat.
- **Ekspor Workbook `.xlsx` (`/laporan/ekspor`):**
  - Mendukung unduhan satu jenis laporan maupun **paket lengkap 4 sheet sekaligus (`semua`)**.
  - Dilengkapi format angka rupiah (`#,##0`), baris total bergaya editorial, *auto-size column*, *freeze header*, dan sanitasi anti *Excel Formula Injection*.

### Modul 8: Transparansi Publik, Profil Siswa, Gamifikasi & Notifikasi (`US-22`, `US-23`, `US-24`, `US-25`)

- **Beranda & Halaman Transparansi Dana (`/`, `/transparansi`):**
  - Menampilkan ringkasan saldo real-time per kantong dana (Total Masuk Terverifikasi, Total Keluar Disetujui, Saldo Tersedia) yang identik dengan laporan internal Guru PJ.
  - Menampilkan tabel pengeluaran `approved` dengan `is_public = true` beserta filter dana dan bulan, serta halaman detail rincian barang dan bukti pengeluaran (`/transparansi/{id}`).
  - **Perlindungan Privasi Penerima & Akurasi Saldo:**
    - Nama penerima manfaat untuk kategori `bantuan_siswa` dan `bantuan_warga` otomatis disamarkan menjadi inisial (contoh: `Budi Santoso` → `B. S.`).
    - Pengeluaran disetujui yang ditandai non-publik (`is_public = false`) tidak ditampilkan rinciannya, tetapi jumlah transaksi dan total nominal agregatnya tetap diinformasikan agar perhitungan saldo tetap transparan.
    - Nominal infak per individu siswa **tidak pernah** ditampilkan ke publik.
- **Profil & Rekap Infak Siswa (`/siswa/profil`):**
  - Menampilkan identitas siswa (NIS, rombel, rayon), unggah/hapus foto avatar (`JPG/JPEG/PNG/WEBP`, maks. `2 MB`), ringkasan total infak per dana, jumlah Jumat berpartisipasi, *streak* aktif, **Kartu Cap Jumat (8 slot terakhir)**, lencana yang diraih, dan tabel riwayat infak per Jumat (dengan status terverifikasi atau menunggu verifikasi).
  - Menyediakan tombol preferensi privasi **Tampil di Papan Peringkat** (`show_on_leaderboard`).
- **Gamifikasi Berbasis Konsistensi (`/gamifikasi` & Podium Beranda):**
  - **Prinsip Etis:** Menilai **konsistensi partisipasi mingguan**, bukan besar kecilnya nominal rupiah agar tidak membebani siswa.
  - **Skema Poin Siswa:** `+10 poin` setiap Jumat siswa berinfak (`amount > 0`, dana apa pun) pada setoran terverifikasi + **bonus `+5 poin`** setiap mencapai kelipatan **4 Jumat berturut-turut** (*streak* berdasarkan jadwal setoran terverifikasi rombel).
  - **Skema Poin Rombel & Rayon:** Akumulasi persentase partisipasi anggota aktif per Jumat terverifikasi (`100%` anggota ikut = `+100 pts`), serta rata-rata persentase konsistensi agar adil lintas ukuran kelas/rayon.
  - **Lencana (Badges):**
    - *Siswa:* **Infak Pertama** (minimal 1 Jumat terverifikasi) & **Konsisten 4 Minggu** (`best_streak >= 4`).
    - *Rombel:* **Satu Kelas Kompak** (100% siswa aktif rombel berpartisipasi pada minimal 1 Jumat terverifikasi).
    - *Rayon:* **Rayon Teraktif** (peringkat #1 rayon dengan total poin `> 0`).
  - Data papan peringkat di-cache 5 menit dan otomatis di-invalidasi saat ada verifikasi setoran baru atau perubahan privasi.
- **Pusat Notifikasi dalam Aplikasi (`/notifikasi`):**
  - Tersedia untuk **Guru PJ**, **Kepala Sekolah**, dan **Sekretaris** dengan ikon lonceng + badge jumlah belum dibaca yang diperbarui berkala lewat endpoint ringkasan JSON (`/notifikasi/ringkasan`).
  - Mendukung tab *Belum Dibaca* & *Semua*, aksi *Tandai Semua Dibaca*, serta tautan klik-langsung yang menandai notifikasi dibaca dan mengarahkan ke item terkait.
  - **6 Kejadian Pemicu Notifikasi:**
    1. Setoran dikirim / dikirim ulang sekretaris → ke Guru PJ.
    2. Setoran diverifikasi / diminta revisi Guru PJ → ke Sekretaris pengirim.
    3. Pengajuan bantuan baru masuk → ke Guru PJ.
    4. Pengajuan bantuan diteruskan Guru PJ → ke Kepala Sekolah.
    5. Pengajuan bantuan disetujui / ditolak Kepala Sekolah → ke Guru PJ.
    6. Laporan pengeluaran diajukan Guru PJ → ke Kepala Sekolah; keputusan Kepala Sekolah → ke Guru PJ pembuat laporan.

---

## 4. Alur Kerja End-to-End

### 4.1. Alur Uang Masuk (Setoran Jumat hingga Saldo & Gamifikasi)

```mermaid
flowchart TD
    A["Jumat Pagi: Sekretaris buka /sekretaris/setoran"] --> B["Mulai Setoran (status: draft)"]
    B --> C["Input nominal per siswa & dana (Autosave)"]
    C --> D["Hitung uang fisik di Smart Cash Counter (8 pecahan)"]
    D --> E{"Total Fisik == Total Digital<br/>dan Total > Rp 0?"}
    E -- "Tidak (Selisih)" --> C
    E -- "Ya (Selisih Rp 0)" --> F["Kirim Setoran (status: submitted)<br/>& Serahkan Uang + Map Fisik"]
    F --> G["Notifikasi masuk ke Guru PJ"]
    G --> H["Guru PJ periksa uang, map fisik & data"]
    H --> I{"Data & Uang Fisik Sesuai?"}
    I -- "Tidak" --> J["Minta Revisi + Catatan<br/>(status: revision_requested)"]
    J --> K["Notifikasi ke Sekretaris -> Buka Revisi (draft)"]
    K --> C
    I -- "Ya" --> L["Sahkan Setoran (status: verified)"]
    L --> M["Saldo Dana Bertambah & Cache Gamifikasi Diperbarui"]
    L --> N["Rekap Profil Siswa, Laporan Excel & Transparansi Terbarui"]
```

### 4.2. Alur Uang Keluar (Pengajuan Bantuan, Pengeluaran, Nota PDF & Transparansi)

```mermaid
flowchart TD
    A["Siswa / Warga isi /ajukan-bantuan + unggah dokumen"] --> B["Terbit Kode Tiket PB-TIKET-YYYY-XXXXXX<br/>(status: pending_guru)"]
    B --> C["Guru PJ periksa kelayakan & dokumen"]
    C --> D{"Layak diteruskan?"}
    D -- "Tidak" --> E["Ditolak + Alasan (status: rejected)"]
    D -- "Ya" --> F["Teruskan ke Kepala Sekolah (status: pending_kepsek)"]
    F --> G{"Kepala Sekolah Setujui?"}
    G -- "Tidak" --> E
    G -- "Ya" --> H["Disetujui: Status langsung disbursed +<br/>Catat Pengeluaran Resmi & Terbit NOTA/PB/YYYY/NNN<br/>Saldo Dana Langsung Berkurang"]
    H --> O["Guru PJ, Kepsek & Pemohon (Lacak Tiket) unduh Nota PDF"]
    H --> P["Tampil di Halaman Transparansi (jika is_public = true)"]
    I2["Kebutuhan Operasional / Masjid Non-Pengajuan"] --> I["Guru PJ buat Laporan Pengeluaran<br/>(rincian item + bukti + opsi publik)"]
    I --> J["Ajukan Persetujuan (cek saldo cukup)<br/>(status: pending_approval)"]
    J --> K{"Kepala Sekolah Setujui Laporan?"}
    K -- "Tidak" --> L["Ditolak + Alasan (status: rejected)<br/>Guru PJ dapat revisi & ajukan ulang"]
    L --> I
    K -- "Ya" --> M["Status: approved + Terbit NOTA/PB/YYYY/NNN<br/>Saldo Dana Berkurang"]
    M --> O
    M --> P
```

---

## 5. Siklus Hidup Status & Aturan Bisnis Inti

### 5.1. Matriks Perpindahan Status

| Entitas | Kolom Status | Alur Status Resmi | Aturan Penguncian |
| :--- | :--- | :--- | :--- |
| **Akun Pengguna** | `users.is_active` | `aktif` ↔ `nonaktif` (soft delete `deleted_at` hanya jika salah buat) | Akun yang pernah menyetor tidak dihapus permanen agar riwayat utuh. |
| **Dana Utama** | `funds.status` | `active` ↔ `inactive` | Hanya dana `active` yang muncul di lembar setoran dan form pengeluaran baru. |
| **Setoran Mingguan** | `collection_submissions.status` | `draft` → `submitted` → `verified`<br/>`submitted` → `revision_requested` → `draft` | `submitted` hanya baca bagi sekretaris; `verified` terkunci permanen bagi semua peran. |
| **Pengajuan Bantuan** | `donation_requests.status` | `pending_guru` → `pending_kepsek` → `disbursed` *(otomatis menerbitkan pengeluaran & nota saat disetujui Kepsek; status `approved` tetap didukung untuk data historis)*<br/>`pending_guru` / `pending_kepsek` → `rejected`<br/>`pending_guru` → `cancelled` (oleh pengaju login) | Keputusan akhir (`approved`/`rejected`/`disbursed`/`cancelled`) tidak dapat diubah lagi. |
| **Laporan Pengeluaran** | `expenses.status` | `draft` → `pending_approval` → `approved`<br/>`pending_approval` → `rejected` → `draft`<br/>`draft` / `rejected` → `cancelled` | `approved` terkunci permanen; nomor nota hanya terbit satu kali saat disetujui. |

### 5.2. Rumus Perhitungan Resmi

- **Saldo Dana Tersedia:**
  $$\text{Saldo Dana} = \sum \text{verified\_amount (setoran verified)} - \sum \text{total\_amount (pengeluaran approved)}$$
  *(Saldo dihitung dinamis dari transaksi sah, tidak disimpan sebagai angka statis.)*
- **Selisih Smart Cash Counter:**
  $$\text{Selisih Kas} = \text{physical\_amount} - \sum_{\text{dana aktif}} \text{digital\_amount}$$
  *(Wajib bernilai `0` sebelum setoran dapat dikirim.)*
- **Total Laporan Pengeluaran:**
  $$\text{Total Pengeluaran} = \sum (\text{quantity} \times \text{unit\_price})$$
- **Poin Siswa (Gamifikasi):**
  $$\text{Total Poin} = (\text{Jumlah Jumat Terverifikasi} \times 10) + \left(\left\lfloor \frac{\text{Streak}}{4} \right\rfloor \times 5\right)$$

### 5.3. Standar Kode Otomatis & Validasi Kunci

| Parameter | Nilai / Format Aktual |
| :--- | :--- |
| **Format Kode Tiket Bantuan** | `PB-TIKET-{YYYY}-{6 karakter alfanumerik aman tanpa 0/1/I/O}` |
| **Format Nomor Nota Pengeluaran** | `NOTA/PB/{YYYY}/{001}` (berurutan per tahun, unik) |
| **Pecahan Smart Cash Counter** | `100.000`, `50.000`, `20.000`, `10.000`, `5.000`, `2.000`, `1.000`, `500` |
| **Dokumen Pengajuan Bantuan** | Wajib, format `PDF / JPG / JPEG / PNG`, maks. `5 MB` (storage private) |
| **Avatar Profil Siswa** | Format `JPG / JPEG / PNG / WEBP`, maks. `2 MB` |
| **Rentang Nominal Pengajuan Bantuan** | Minimal `Rp 10.000` hingga maksimal `Rp 100.000.000` |
| **Rate Limit Publik & Auth** | Login & Ganti Sandi: `5/menit`; Ajukan Bantuan: `3/10 menit`; Lacak Tiket: `30/menit` |
| **Batas Waktu Sesi Idle** | `120 menit` (2 jam), tanpa *Remember Me* |

---

## 6. Panduan Operasional Per Peran

### 6.1. Sekretaris Rombel (Rutinitas Jumat Pagi)
1. Login menggunakan **NIS** dan kata sandi (ganti kata sandi pada login pertama).
2. Buka `/sekretaris/setoran` lalu klik **Mulai Setoran**.
3. Masukkan nominal infak masing-masing siswa pada kolom **Infak Masjid** dan/atau **Dana Pagi Berbagi** (tersimpan otomatis).
4. Hitung seluruh uang tunai yang terkumpul menggunakan panel **Smart Cash Counter** per pecahan hingga status menunjukkan **Cocok (Selisih Rp 0)**.
5. Centang **Map fisik sudah diserahkan** bila siap diserahkan, klik **Kirim Setoran**, lalu serahkan uang tunai beserta map fisik kepada Guru PJ.
6. Jika muncul notifikasi **Perlu Revisi**, buka setoran, baca catatan Guru PJ, klik **Mulai Revisi**, perbaiki data/hitungan, lalu kirim ulang.

### 6.2. Guru PJ (Harian, Mingguan & Awal Tahun Ajaran)
1. **Verifikasi Jumat:** Buka `/guru-pj/verifikasi`, periksa tab *Menunggu Verifikasi* dan daftar *Rombel Belum Menyetor*. Cocokkan uang & map fisik dengan detail setoran, lalu klik **Sahkan Setoran** atau **Minta Revisi**.
2. **Pemeriksaan Bantuan:** Buka `/guru-pj/pengajuan-bantuan`, tinjau alasan dan dokumen pendukung, lalu **Teruskan ke Kepala Sekolah** atau **Tolak**.
3. **Laporan Pengeluaran & Nota:** Buka `/guru-pj/pengeluaran`, buat laporan (dari pengajuan `approved` atau kebutuhan operasional/masjid), isi rincian barang dan bukti foto, tentukan visibilitas publik, lalu **Ajukan Persetujuan**. Setelah disetujui Kepala Sekolah, unduh **Nota PDF** resmi.
4. **Pelaporan:** Buka `/laporan` untuk meninjau saldo 4 kolom dan mengunduh rekap resmi `.xlsx`.
5. **Pengelolaan Akun & Tahun Ajaran:** Kelola siswa/sekretaris di `/guru-pj/akun`, tunjuk sekretaris tiap rombel, dan lakukan pindah rombel massal saat pergantian tahun ajaran di `/guru-pj/rombel/pindah-massal`.

### 6.3. Kepala Sekolah
1. Pantau lonceng notifikasi atau buka langsung `/kepala-sekolah/persetujuan`.
2. **Persetujuan Bantuan:** Tinjau pengajuan berstatus `pending_kepsek` beserta catatan Guru PJ, lalu **Setujui** (pilih dana sumber & nominal sesuai saldo; sistem otomatis mencatat pengeluaran resmi, menerbitkan nomor nota, mengurangi saldo, dan mengubah status ke `disbursed`) atau **Tolak** dengan alasan jelas.
3. **Persetujuan Pengeluaran:** Tinjau rincian barang, foto bukti, dan saldo dana sumber, lalu **Setujui** (menerbitkan nomor nota resmi) atau **Tolak** agar direvisi Guru PJ.
4. Pantau saldo dan unduh laporan Excel atau nota PDF kapan saja melalui `/laporan`.

### 6.4. Siswa & Pengunjung
- **Transparansi:** Buka `/transparansi` (tanpa login) untuk melihat saldo dana masuk, daftar pengeluaran bernota, serta detail barang dan bukti publik.
- **Rekap & Gamifikasi (Siswa):** Login dengan NIS ke `/siswa/profil` untuk memeriksa riwayat infak per Jumat, Kartu Cap Jumat, poin/lencana, dan mengatur privasi papan peringkat di `/gamifikasi`.
- **Ajukan & Lacak Bantuan:** Isi `/ajukan-bantuan`, simpan kode tiket `PB-TIKET-...`, dan pantau progresnya kapan saja di `/lacak-tiket` (atau di `/siswa/pengajuan-bantuan` bagi siswa yang login).

---

## 7. Identitas Visual & Prinsip UX

Antarmuka PagiBagi mengikuti panduan tunggal pada [docs/design.md](design.md) dengan karakter **Warm Editorial & Pastoral School**:

- **Palet Hangat & Konsisten:** Latar utama kertas krem (`#FAF5EB`), sand (`#EFE8D8`), langit pagi (`#74A8DA`), dengan aksen Terracotta (`#E87B5A`), Sage Olive (`#8FA36B`), Morning Blue (`#69A1D4`), dan Charcoal Navy (`#232F3A`).
- **Tipografi & Keterbacaan Angka:** Memadukan `Plus Jakarta Sans` untuk antarmuka & tabel editorial dengan `tabular-nums` pada seluruh angka rupiah, nomor nota, kode tiket, dan persentase agar sejajar rapi.
- **Semantik Badge Status Terpadu:**
  - *Sage Hijau:* `verified`, `approved`, `active`, `disbursed`
  - *Sky Blue:* `submitted`, `pending_guru`, `pending_kepsek`, `pending_approval`
  - *Coral Merah Lembut:* `revision_requested`, `rejected`
  - *Warm Sand:* `draft`, `cancelled`
- **Etika Gamifikasi:** Fokus pada konsistensi partisipasi dan kekompakan kelas/rayon, bukan kompetisi nominal rupiah antar siswa.

---

## 8. Konfigurasi Produk, Stack Teknis & Mode Testing

### 8.1. Stack Teknis Utama

| Komponen | Teknologi |
| :--- | :--- |
| **Backend Framework** | Laravel `13.x` (PHP `^8.3`) |
| **Database** | MySQL (11 tabel inti, 20 relasi — lihat [docs/erd_PagiBagi.md](erd_PagiBagi.md)) |
| **Frontend & Styling** | Blade Templates, Tailwind CSS `v4`, Vite `v7`, `jquery` + `datatables.net` (ter-bundle lokal via Vite) |
| **Tabel Dashboard (Server-Side)** | `yajra/laravel-datatables-oracle` (`^13.3`) untuk seluruh 19 tabel rekapan informasi dashboard *(kecuali matriks pengisian setoran rombel sekretaris)* |
| **Ekspor Excel** | `phpoffice/phpspreadsheet` (`^5.12`) |
| **Generator Nota PDF** | `dompdf/dompdf` (`^3.1`) |
| **Pengujian Otomatis** | PHPUnit `12.x` |

### 8.2. Konfigurasi Khusus Aplikasi (`config/pagibagi.php`)

1. **Identitas Kop Sekolah untuk Nota PDF (`kop_sekolah`):** Dapat disesuaikan melalui variabel `.env`: `SCHOOL_NAME`, `SCHOOL_SHORT_NAME`, `SCHOOL_FOUNDATION`, `SCHOOL_LEVEL`, `SCHOOL_MAJORS`, `SCHOOL_ADDRESS`, `SCHOOL_PHONE`, `SCHOOL_EMAIL`, `SCHOOL_WEBSITE`, dan `SCHOOL_LOGO_PATH`.
2. **Mode Testing Setoran Non-Jumat (`US-26`):**
   - Variabel `.env`: `PAGIBAGI_ALLOW_NON_FRIDAY_SUBMISSION` (default **`false`** untuk produksi).
   - Jika disetel **`true`** di lingkungan lokal/staging, sekretaris dapat membuka, mengisi, dan mengirim setoran pada hari selain Jumat (menggunakan tanggal hari ini), lengkap dengan banner informasi **Mode Testing**, dan Guru PJ otomatis memantau tanggal hari ini.

### 8.3. Akun Seeder Bawaan (Lingkungan Pengembangan / Uji Coba)

Dijalankan melalui `php artisan db:seed` (lihat `database/seeders/UserSeeder.php`):

| Peran | Identitas Login | Kata Sandi Default |
| :--- | :--- | :--- |
| **Guru PJ** | NIP `198501012010011001` / `gurupj@pagibagi.sch.id` | `password123` |
| **Kepala Sekolah** | NIP `197805122005011002` / `kepsek@pagibagi.sch.id` | `password123` |
| **Sekretaris Kelas** | NIS `12345601` | `password123` |
| **Siswa Contoh** | NIS `12345602` | `password123` |

> **Peringatan Produksi:** Ganti seluruh kata sandi akun seeder segera setelah deployment produksi.

---

## 9. Indeks Dokumentasi & Keterlacakan Fitur

### 9.1. Dokumen Inti Projek

| Dokumen | Fokus & Kegunaan |
| :--- | :--- |
| [docs/product-docs.md](product-docs.md) | **Dokumen ini** — Panduan produk menyeluruh, aturan bisnis aktual, alur kerja, dan operasional per peran. |
| [docs/prd_PagiBagi.md](prd_PagiBagi.md) | Product Requirements Document (latar belakang, objective, DFD, dan spesifikasi user stories). |
| [docs/erd_PagiBagi.md](erd_PagiBagi.md) | Skema database 11 tabel, tipe data, constraint, 20 relasi FK, dan aturan integritas data. |
| [docs/arsitektur-dan-struktur-folder.md](arsitektur-dan-struktur-folder.md) | Arsitektur Laravel MVC + Service/Export, struktur folder, middleware, dan konvensi kode. |
| [docs/design.md](design.md) | Single Source of Truth sistem desain *Warm Editorial & Pastoral School*. |

### 9.2. Keterlacakan Implementasi Tiket (`docs/tickets/`)

Seluruh 25 tiket aktif telah selesai diimplementasikan (`Status: Done`):

| Kode | Judul Fitur / Tiket | Area | Status |
| :--- | :--- | :--- | :---: |
| [DB-01](tickets/DB-01-fondasi-database-erd-dan-seeder.md) | Fondasi Database 11 Tabel ERD, Model Eloquent & Seeder Awal | Fondasi | `Done` |
| [US-01](tickets/US-01-masuk-sesuai-peran.md) | Masuk Sesuai Peran (Login, Logout & Proteksi Peran) | Akses & Auth | `Done` |
| [US-02](tickets/US-02-manajemen-akun-siswa-dan-sekretaris.md) | Membuat dan Mengelola Akun Siswa dan Sekretaris | Manajemen Akun | `Done` |
| [US-03](tickets/US-03-mengelola-rombel-rayon-tahun-ajaran.md) | Mengelola Rombel, Rayon, dan Tahun Ajaran | Data Master | `Done` |
| [US-04](tickets/US-04-membuka-setoran-jumat.md) | Membuka Setoran Jumat | Setoran Sekretaris | `Done` |
| [US-05](tickets/US-05-menginput-infak-per-siswa.md) | Menginput Infak per Siswa | Setoran Sekretaris | `Done` |
| [US-07](tickets/US-07-smart-cash-counter.md) | Smart Cash Counter (Gabungan Rombel 8 Pecahan) | Setoran Sekretaris | `Done` |
| [US-08](tickets/US-08-mengirim-setoran-ke-guru-pj.md) | Mengirim Setoran ke Guru PJ | Setoran Sekretaris | `Done` |
| [US-09](tickets/US-09-menangani-permintaan-revisi.md) | Menangani Permintaan Revisi | Setoran Sekretaris | `Done` |
| [US-10](tickets/US-10-daftar-setoran-guru-pj.md) | Notifikasi & Daftar Setoran Guru PJ | Verifikasi | `Done` |
| [US-11](tickets/US-11-memverifikasi-setoran.md) | Memverifikasi Setoran Kelas | Verifikasi | `Done` |
| [US-12](tickets/US-12-rekap-dan-ekspor-excel.md) | Rekap dan Ekspor ke Excel | Pelaporan | `Done` |
| [US-13](tickets/US-13-mengajukan-penerimaan-bantuan.md) | Mengajukan Penerimaan Bantuan | Pengajuan Bantuan | `Done` |
| [US-14](tickets/US-14-memeriksa-pengajuan-bantuan.md) | Memeriksa Pengajuan Bantuan (Guru PJ) | Pengajuan Bantuan | `Done` |
| [US-15](tickets/US-15-menyetujui-pengajuan-bantuan.md) | Menyetujui Pengajuan Bantuan (Kepala Sekolah) | Pengajuan Bantuan | `Done` |
| [US-16](tickets/US-16-membuat-laporan-pengeluaran.md) | Membuat dan Mengelola Laporan Pengeluaran | Pengeluaran | `Done` |
| [US-17](tickets/US-17-menyetujui-pengeluaran.md) | Menyetujui Laporan Pengeluaran | Pengeluaran | `Done` |
| [US-18](tickets/US-18-nota-pdf-otomatis.md) | Nota PDF Otomatis | Pengeluaran | `Done` |
| [US-22](tickets/US-22-halaman-transparansi-dana.md) | Halaman Transparansi Dana | Transparansi | `Done` |
| [US-23](tickets/US-23-profil-dan-rekap-infak-siswa.md) | Profil dan Rekap Infak Siswa | Siswa | `Done` |
| [US-24](tickets/US-24-gamifikasi-siswa-rombel-rayon.md) | Gamifikasi Siswa, Rombel, dan Rayon | Gamifikasi | `Done` |
| [US-25](tickets/US-25-notifikasi-di-dashboard.md) | Notifikasi di Dashboard | Notifikasi | `Done` |
| [US-26](tickets/US-26-mode-testing-setoran-non-jumat.md) | Mode Testing Setoran Non-Jumat untuk Sekretaris | Operasional/QA | `Done` |
| [US-27](tickets/US-27-yajra-datatables-tabel-dashboard.md) | Migrasi Tabel Rekapan Dashboard ke Yajra DataTables | Arsitektur & UI | `Done` |
| [US-28](tickets/US-28-peringatan-salin-tiket-pengajuan-bantuan.md) | Peringatan Salin & Simpan Kode Tiket Pengajuan Bantuan | Pengajuan Bantuan | `Done` |

*(Tiket yang dihapus dari cakupan: `US-06` Quick/Bulk Fill dan `US-19`/`US-20`/`US-21` Fundraising Campaign.)*

---

## 10. FAQ Operasional

**1. Mengapa tombol "Kirim Setoran" sekretaris tidak bisa diklik atau ditolak sistem?**  
Pengiriman setoran hanya diizinkan apabila: (a) total digital lebih dari `Rp 0`, (b) rincian pecahan di *Smart Cash Counter* sudah diisi, dan (c) **selisih antara uang fisik dan total digital gabungan rombel tepat `Rp 0`**. Periksa kembali nominal siswa dan hitungan lembar uang tunai sebelum mengirim.

**2. Bagaimana jika siswa lupa kata sandi?**  
Siswa melapor ke Guru PJ. Guru PJ membuka menu **Manajemen Akun** (`/guru-pj/akun`), memilih akun siswa tersebut, lalu klik **Reset Kata Sandi**. Sistem akan membuat kata sandi awal acak baru yang wajib langsung diganti oleh siswa saat login berikutnya.

**3. Apa yang dilakukan saat siswa lulus, pindah sekolah, atau naik kelas?**  
- *Lulus / Pindah:* Guru PJ **menonaktifkan akun** (`is_active = false`), bukan menghapus permanen, sehingga riwayat infak lama tetap utuh.
- *Naik Kelas / Tahun Ajaran Baru:* Guru PJ membuat rombel baru untuk tahun ajaran baru di `/guru-pj/rombel`, memindahkan siswa melalui **Pindah Massal** (`/guru-pj/rombel/pindah-massal`), lalu menonaktifkan rombel tahun ajaran lama.

**4. Mengapa total pengeluaran di halaman Transparansi terlihat lebih kecil daripada "Total Keluar" di ringkasan saldo?**  
Apabila ada pengeluaran disetujui yang bersifat sensitif dan ditandai **tidak publik (`is_public = false`)**, rinciannya disembunyikan dari tabel publik demi privasi, tetapi nominalnya tetap mengurangi saldo dana. Halaman transparansi menampilkan catatan agregat jumlah dan total nominal pengeluaran non-publik tersebut agar hitungan saldo tetap dapat diverifikasi.

**5. Bagaimana jika kegiatan setoran perlu diuji di luar hari Jumat?**  
Di lingkungan lokal atau staging, aktifkan `PAGIBAGI_ALLOW_NON_FRIDAY_SUBMISSION=true` pada file `.env` (lalu jalankan `php artisan config:clear`). Pastikan variabel ini dikembalikan ke `false` pada lingkungan produksi.
