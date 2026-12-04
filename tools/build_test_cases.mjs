import fs from 'node:fs/promises';
import { Workbook, SpreadsheetFile } from 'file:///C:/Program%20Files/WindowsApps/OpenAI.CodexPrimaryRuntime.v26-1123-915-0_26.1123.915.0_x64__3k8sg7r9htsxt/dependencies/node/node_modules/@oai/artifact-tool/dist/artifact_tool.mjs';

const outputDir = 'outputs/test-cases-pagibagi';
const commonPre = 'Database seeded; akun dan data prasyarat sesuai tiket tersedia.';
const F = [
['DB-01','Fondasi database',[
['Positif','Kritis','Jalankan migrate:fresh --seed pada MySQL lalu periksa 11 tabel, 22 FK, enum, indeks unik, dan data seeder.','Migrasi dan seeder selesai tanpa error; skema, relasi, bigint nominal, serta 4 peran dan 2 dana tetap sesuai ERD.'],
['Negatif','Kritis','Coba membuat record dengan nilai enum di luar spesifikasi atau nominal decimal/float.','DB/validasi menolak nilai tidak sah; nominal tidak dapat tersimpan sebagai decimal/float.'],
['Negatif','Tinggi','Coba memasukkan NIS, kode rayon, tiket bantuan, atau kombinasi unique yang sudah ada.','Constraint unik tunggal/komposit menolak duplikasi tanpa data parsial.'],
['Edge','Tinggi','Buat dua siswa hanya dengan NIS berbeda tanpa email/NIP; ulangi db:seed.','Keduanya tersimpan; email/NIP nullable unik; seeder idempoten dan tidak menggandakan data.'],
['Edge','Tinggi','Hapus parent pada relasi cascade/restrict/set null yang mewakili relasi ERD.','Perilaku penghapusan sesuai aturan FK ERD dan tidak menghasilkan orphan.']]],
['US-01','Login, logout, dan proteksi peran',[
['Positif','Kritis','Login memakai NIS, NIP, dan email yang valid untuk tiap peran.','Login sukses, session diregenerasi, dan redirect ke dashboard sesuai peran.'],
['Negatif','Kritis','Login dengan kredensial salah, akun nonaktif, atau akun soft-deleted.','Autentikasi ditolak dengan pesan jelas; tidak ada sesi aktif.'],
['Negatif','Tinggi','Akses dashboard peran lain, GET /logout, dan /register.','Akses lintas peran 403; GET logout 405; register 404.'],
['Edge','Kritis','Login akun must_change_password lalu coba membuka URL fitur lain.','Selalu dialihkan ke ganti kata sandi kecuali logout; setelah password valid dashboard dapat diakses.'],
['Edge','Tinggi','Kirim 6 POST /login gagal dalam satu menit dan uji identifier dengan spasi/case berbeda.','Request ke-6 mendapat 429; identifier valid tetap dikenali setelah trim/case-insensitive.']]],
['US-02','Manajemen akun siswa dan sekretaris',[
['Positif','Kritis','Guru PJ membuat siswa dengan NIS, nama, rombel, rayon valid lalu menunjuknya sebagai sekretaris.','Akun siswa aktif dibuat dengan password awal sekali tampil; sekretaris rombel ditetapkan dan sekretaris lama diturunkan.'],
['Negatif','Kritis','Kirim form tambah/ubah siswa dengan NIS duplikat (aktif/nonaktif/soft-deleted) atau field wajib kosong.','Validasi menjelaskan error; tidak ada akun baru tersimpan.'],
['Negatif','Tinggi','Manipulasi ID akun guru_pj/kepala_sekolah pada edit, reset, status, atau hapus.','Ditolak 403/404; akun peran terlarang tidak bocor dari daftar.'],
['Edge','Tinggi','Pindahkan atau nonaktifkan sekretaris aktif; coba hapus siswa yang sudah punya contribution/submission.','Sekretaris otomatis menjadi siswa; penghapusan ber-riwayat ditolak dan diarahkan untuk nonaktifkan.'],
['Edge','Sedang','Lakukan reset kata sandi lalu reload halaman daftar akun.','Kata sandi awal baru tampil sekali di banner; plaintext tidak tersimpan di DB dan must_change_password aktif kembali.']]],
['US-03','Master rombel, rayon, dan tahun ajaran',[
['Positif','Tinggi','Buat rombel nama sama pada tahun ajaran berbeda dan lakukan bulk move ke rombel aktif.','Kedua rombel valid; siswa berpindah atomik dan sekretaris yang ikut pindah menjadi siswa.'],
['Negatif','Tinggi','Buat rombel duplikat pada tahun sama, rayon dengan kode duplikat, atau target pindah nonaktif.','Masing-masing ditolak 422/validasi.'],
['Negatif','Tinggi','Coba hapus rombel/rayon yang masih direferensikan users atau submissions.','Delete ditolak; data historis tidak rusak.'],
['Edge','Tinggi','Nonaktifkan rombel yang masih memiliki siswa aktif.','Ditolak dengan instruksi memindahkan/menonaktifkan siswa lebih dahulu.'],
['Edge','Sedang','Filter daftar berdasarkan tahun, tingkat, aktif serta periksa pagination.','Data dan count siswa/status sekretaris tepat; parameter filter bertahan.']]],
['US-04','Membuka setoran Jumat',[
['Positif','Kritis','Pada hari Jumat, sekretaris membuka setoran baru dengan siswa dan dana aktif.','Satu draft dibuat atomik beserta fund totals nol; hanya siswa aktif rombelnya yang termuat.'],
['Negatif','Kritis','Kirim POST mulai setoran pada hari selain Jumat atau sebagai peran selain sekretaris.','Server menolak dengan pesan jelas/403 dan tidak membuat setoran.'],
['Negatif','Tinggi','Akses submission rombel lain atau coba mengubah submission submitted/verified.','Akses lain 403; status akhir tampil read-only.'],
['Edge','Kritis','Klik Mulai Setoran dua kali/paralel pada Jumat yang sama.','Tidak ada duplikasi (rombel,tanggal); keduanya menuju draft yang sama.'],
['Edge','Sedang','Login sekretaris tanpa rombel_id.','Dashboard menampilkan peringatan dan memblokir pembuatan setoran.']]],
['US-05','Input infak per siswa dan autosave',[
['Positif','Kritis','Isi nominal bulat positif pada satu sel draft lalu reload halaman.','Contribution tersimpan; total siswa, dana, kelas, dan digital_amount konsisten setelah reload.'],
['Negatif','Tinggi','Kirim nominal negatif, desimal, teks, dana tidak aktif, atau user luar rombel.','API 422/403; tidak ada perubahan data/totals.'],
['Negatif','Kritis','Patch contribution pada submission bukan draft atau milik sekretaris lain.','Ditolak 403/422 dan autosave tidak mengubah data.'],
['Edge','Tinggi','Ubah nilai positif menjadi 0/kosong lalu kirim autosave.','Baris contribution dihapus dan total digital dihitung ulang nol.'],
['Edge','Tinggi','Kirim perubahan cepat/bersamaan untuk kombinasi submission-user-fund yang sama.','Hanya satu record unik tersisa dan total akhir konsisten.']]],
['US-06','Quick Fill dan Bulk Fill',[
['Positif','Kritis','Jalankan Quick Fill dana aktif lalu Bulk Fill siswa terpilih dengan preview dan apply.','Preview count/total akurat; perubahan atomik dan digital total diperbarui.'],
['Negatif','Tinggi','Tempel data dengan NIS tidak dikenal, nama ambigu, duplikat, nominal negatif/nonbulat.','Seluruh paste ditolak, semua baris salah terlapor, tidak ada perubahan.'],
['Negatif','Tinggi','Panggil endpoint Quick/Bulk pada submission submitted/verified.','Tombol tersembunyi dan server menolak 422.'],
['Edge','Tinggi','Quick Fill default pada siswa yang sudah bernilai >0, lalu ulang dengan Overwrite.','Default tidak menimpa; Overwrite menimpa kecuali pengecualian sesuai aturan.'],
['Edge','Tinggi','Terapkan aksi lalu Undo, kemudian tekan Undo kedua kali.','Snapshot memulihkan nilai dan total; undo kedua tidak dapat mengubah data.']]],
['US-07','Smart Cash Counter',[
['Positif','Kritis','Masukkan 8 pecahan valid pada satu dana dan simpan.','Subtotal dan physical_amount dihitung server; cash_breakdown JSON dimuat ulang identik.'],
['Negatif','Tinggi','Kirim pecahan negatif/desimal atau fund tidak aktif/submission rombel lain.','Validasi 422/403; total klien tidak dipercaya.'],
['Negatif','Tinggi','Edit cash counter ketika submission submitted/verified.','Ditolak dan tampilan tetap read-only.'],
['Edge','Tinggi','Buat physical lebih besar dan lebih kecil dari digital lalu set sama.','UI menampilkan selisih lebih/kurang merah, lalu Cocok hijau pada nilai sama.'],
['Edge','Sedang','Reload setelah kombinasi pecahan nol dan nonnol.','Semua 8 input tetap benar; tidak ada catatan alasan selisih.']]],
['US-08','Kirim setoran ke Guru PJ',[
['Positif','Kritis','Kirim draft dengan total digital >0, seluruh cash breakdown ada, dan physical=digital.','Status menjadi submitted, timestamp/history tersimpan, input terkunci, notifikasi dikirim ke semua guru PJ aktif.'],
['Negatif','Kritis','Kirim setoran kosong, selisih fisik-digital, atau dana tanpa breakdown.','UI/server menolak 422 dan status tetap draft.'],
['Negatif','Tinggi','Sekretaris rombel lain mengirim atau kirim ulang submission submitted/verified.','Ditolak 403/422 tanpa notifikasi duplikat.'],
['Edge','Tinggi','Ubah physical_form_handed_over pada draft lalu submitted sebelum verifikasi.','Nilai dapat diperbarui dan tercatat; setelah verified tidak lagi dapat diubah.'],
['Edge','Tinggi','Kirim request bersamaan/double click.','Satu transisi/history/notifikasi unik tercipta.']]],
['US-09','Permintaan revisi setoran',[
['Positif','Kritis','Guru PJ minta revisi; sekretaris pemilik membuka detail, mulai perbaikan, lalu kirim ulang.','Notifikasi relevan terbaca; banner/catatan tetap tampak; history berurutan dan notifikasi pengiriman ulang baru terkirim.'],
['Negatif','Tinggi','Sekretaris rombel lain atau status selain revision_requested memanggil mulai-revisi.','Ditolak 403/422 dan status tidak berubah.'],
['Negatif','Tinggi','Coba mengubah kontribusi/cash counter sebelum tekan Mulai Perbaiki.','Input tetap terkunci dan endpoint menolak.'],
['Edge','Tinggi','Revisi berulang pada submission sama.','Catatan dan setiap transisi tersimpan kronologis tanpa menghapus jejak lama.'],
['Edge','Sedang','Buka detail dari notifikasi lebih dari sekali.','Notifikasi ditandai terbaca idempoten; data tidak berubah selain read_at pertama.']]],
['US-10','Daftar setoran Guru PJ',[
['Positif','Tinggi','Guru PJ buka dashboard dengan submitted serta gunakan filter status/tanggal/rombel.','Antrean submitted diprioritaskan, total dan tabel per dana tepat, query filter bertahan di pagination.'],
['Negatif','Tinggi','Akses dashboard sebagai siswa/sekretaris/kepala sekolah.','HTTP 403.'],
['Negatif','Sedang','Gunakan notification_id milik user lain.','Notifikasi orang lain tidak ditandai dibaca.'],
['Edge','Tinggi','Pilih Jumat tanpa setoran dan dengan draft/revision_requested.','Panel menampilkan rombel aktif belum menyetor beserta status sementara/seketaris yang benar.'],
['Edge','Sedang','Pilih rentang tanggal kosong atau filter tanpa hasil.','Tabel kosong informatif, ringkasan tetap stabil, tanpa error.']]],
['US-11','Verifikasi setoran',[
['Positif','Kritis','Guru PJ memverifikasi submitted dengan verified_amount valid dan map belum diserahkan.','Verifikasi tetap boleh; amounts, verifier/time/status, saldo, history dan notifikasi sekretaris tercatat.'],
['Negatif','Kritis','Verifikasi dengan amount berbeda dari digital tanpa catatan atau minta revisi dengan catatan <5 karakter.','422, status/saldo tidak berubah.'],
['Negatif','Kritis','Putuskan draft, revision_requested, atau verified.','Ditolak 422; verified immutable.'],
['Edge','Tinggi','Verifikasi untuk satu dana dengan jumlah berbeda dan note valid.','Hanya amount terverifikasi yang menambah saldo; catatan tersimpan.'],
['Edge','Tinggi','Dua keputusan serentak pada submission submitted.','lock memastikan hanya satu transisi berhasil; saldo tidak dobel.']]],
['US-12','Rekap dan ekspor Excel',[
['Positif','Kritis','Bandingkan empat tab laporan dan ekspor 1 sheet/paket lengkap pada filter sama.','Angka layar=Excel; file berisi sheet/filename/format numerik sesuai jenis dan periode.'],
['Negatif','Tinggi','Akses laporan/ekspor sebagai siswa atau sekretaris.','HTTP 403.'],
['Negatif','Tinggi','Masukkan transaksi non-verified/non-approved pada periode laporan.','Tidak ikut seluruh rekap maupun file.'],
['Edge','Tinggi','Rekap siswa pada periode yang memuat siswa nonaktif/soft-deleted berkontribusi dan siswa aktif Rp0.','Keduanya muncul sesuai aturan, total periode tetap akurat.'],
['Edge','Tinggi','Ekspor teks berawalan =, +, -, atau @.','Nilai teks disanitasi anti formula-injection; nominal tetap integer dapat SUM.']]],
['US-13','Pengajuan bantuan publik',[
['Positif','Kritis','Guest mengirim form valid dengan dokumen valid lalu lacak kode tiketnya.','Record pending_guru, tiket aman unik, file private, notifikasi Guru PJ dan tracker tersamar tampil.'],
['Negatif','Kritis','Kirim tanpa dokumen, tipe/ukuran invalid, atau honeypot terisi.','Ditolak; honeypot tidak menyimpan data/notifikasi.'],
['Negatif','Tinggi','Kirim empat pengajuan dari IP sama dalam 10 menit atau lacak kode tak ada.','Request ke-4 limited; tracker memberi pesan tiket tidak ditemukan tanpa bocor data.'],
['Edge','Tinggi','Siswa login mengirim lalu membatalkan pending_guru; coba batalkan status lain/milik orang lain.','Hanya pemilik pending dapat cancel; lainnya ditolak.'],
['Edge','Tinggi','Periksa tracker publik untuk phone/document dan nama pengaju.','Phone/path tidak tampil; nama tersamarkan dan tidak ada akses file langsung.']]],
['US-14','Pemeriksaan pengajuan bantuan',[
['Positif','Kritis','Guru PJ membuka pending_guru, akses dokumen, lalu teruskan dengan/tanpa review_note.','Detail penuh tersedia, notifikasi dibaca, status pending_kepsek dan notifikasi kepsek tercipta.'],
['Negatif','Tinggi','Peran selain Guru PJ akses pemeriksaan/aksi.','403.'],
['Negatif','Kritis','Tolak tanpa alasan atau <5 karakter; aksi pada status non-pending_guru.','422 dan status tidak berubah.'],
['Edge','Tinggi','Akses private document sebagai pemohon sah, user lain, kepsek, dan guest.','Hanya pemohon, Guru PJ, Kepsek dapat akses; pihak lain/guest ditolak.'],
['Edge','Tinggi','Dua aksi lanjut/tolak serentak.','Satu keputusan saja sukses; state akhir konsisten dan notification tidak dobel.']]],
['US-15','Persetujuan pengajuan bantuan',[
['Positif','Kritis','Kepala sekolah menyetujui pending_kepsek dengan dana aktif dan nominal dalam saldo.','Approved_by/time/fund/amount tersimpan dan notifikasi Guru PJ dikirim.'],
['Negatif','Kritis','Setujui dengan fund nonaktif, nominal 0/>requested, atau >saldo.','422; status dan saldo tidak berubah.'],
['Negatif','Tinggi','Tolak tanpa rejection_note valid atau ubah pengajuan final.','422; approved/rejected/disbursed/cancelled immutable.'],
['Edge','Tinggi','Saldo berubah sebelum persetujuan karena transaksi bersamaan.','lock/check ulang menolak jika saldo aktual tidak cukup.'],
['Edge','Sedang','Buka detail melalui notifikasi milik Kepala Sekolah.','Notifikasi entity sendiri dibaca, data pengajuan tetap lengkap.']]],
];

// The remaining feature cases are appended below to keep scenario ownership explicit.
F.push(
['US-16','Laporan pengeluaran',[['Positif','Kritis','Guru PJ membuat draft dengan item lalu ajukan dengan bukti dan saldo cukup.','Total dihitung server; status pending_approval dan notifikasi Kepsek dibuat.'],['Negatif','Kritis','Ajukan tanpa bukti/item atau total melebihi saldo.','422; tetap bukan pending_approval.'],['Negatif','Tinggi','Edit/batalkan pending_approval, approved, atau cancelled.','Ditolak; state immutable.'],['Edge','Tinggi','Ganti bukti pada draft/rejected dan ajukan ulang.','Bukti lama terhapus, rejection_note tampak, data baru tersimpan.'],['Edge','Tinggi','Simpan draft total melebihi saldo.','Diizinkan sebagai draft dengan peringatan, tetapi tak dapat diajukan.']]],
['US-17','Persetujuan pengeluaran',[['Positif','Kritis','Kepsek menyetujui pending expense dengan saldo cukup.','Approved, nota unik berurutan, saldo berkurang dan Guru PJ dinotifikasi.'],['Negatif','Kritis','Setujui saat saldo kurang atau tolak tanpa alasan valid.','422; tidak ada nota/status/saldo berubah.'],['Negatif','Tinggi','Ubah expense approved atau akses sebagai peran lain.','422/403.'],['Edge','Tinggi','Setujui expense tertaut donation request approved.','Donation request menjadi disbursed persis sekali.'],['Edge','Tinggi','Setujui dua expense paralel yang memakai saldo terakhir.','Lock mencegah overspend dan nomor nota duplikat.']]],
['US-18','Nota PDF otomatis',[['Positif','Kritis','Guru PJ/Kepsek unduh dan preview nota expense approved.','PDF A4 valid, header dan seluruh data receipt/items/signature lengkap; download ulang konsisten.'],['Negatif','Tinggi','Akses sebagai guest/siswa/sekretaris.','Redirect login atau 403.'],['Negatif','Tinggi','Minta PDF expense non-approved atau tanpa receipt number.','403/404; tidak menghasilkan PDF.'],['Edge','Sedang','Expense dengan donation request dan banyak item.','Ticket code dan semua item/totals tampil tanpa clipping.'],['Edge','Sedang','Mode preview vs download.','Konten identik, disposition dan nama file sesuai mode.']]],
['US-19','Kelola campaign',[['Positif','Kritis','Guru PJ buat draft campaign valid lalu ajukan dan menutup campaign active.','Code/slug unik; notifikasi Kepsek; completed hilang dari input setoran baru.'],['Negatif','Tinggi','Buat target <=0/end<start/cover invalid atau akses non-Guru PJ.','422/403.'],['Negatif','Tinggi','Akses fund non-campaign atau batalkan active/completed.','404/422.'],['Edge','Tinggi','Ubah target/tanggal active sambil ubah description/cover.','Parameter terkunci; description/cover boleh dan file lama terhapus.'],['Edge','Sedang','Buat judul campaign sama.','Slug unik dengan suffix; code tidak bertabrakan.']]],
['US-20','Persetujuan campaign',[['Positif','Kritis','Kepsek menyetujui campaign pending_approval.','Status active, approver/time tersimpan, notifikasi Guru PJ dan visibilitas input/publik aktif.'],['Negatif','Tinggi','Approve/reject dana tetap atau akses oleh peran lain.','404/403.'],['Negatif','Tinggi','Tolak tanpa alasan valid atau putuskan campaign status final.','422; state tidak berubah.'],['Edge','Tinggi','Sesudah active, coba ubah target/periode melalui request langsung.','Server menolak/mengabaikan; parameter asli tetap.'],['Edge','Sedang','Buka detail dari notifikasi Kepsek.','Hanya notifikasi terkait miliknya yang dibaca.']]],
['US-21','Campaign publik dan progres',[['Positif','Tinggi','Buka list/detail campaign active dan completed dengan kontribusi verified.','Hanya status valid tampil; collected/progress/sisa/partisipasi akurat.'],['Negatif','Tinggi','Akses slug draft/pending/rejected/cancelled atau fund tetap.','404.'],['Negatif','Tinggi','Tambahkan contribution submitted/draft.','Tidak memengaruhi collected/progress.'],['Edge','Tinggi','Collected melebihi target.','Persentase aktual >100 dan badge target tercapai; bar maksimum 100.'],['Edge','Tinggi','Periksa expense public vs private serta penerima personal.','Hanya approved public dirinci, private diberi catatan, nama personal tersamar.']]],
['US-22','Transparansi dana publik',[['Positif','Kritis','Buka transparansi dengan filter dana/bulan dan bandingkan dengan laporan resmi.','Masuk, keluar, saldo dan daftar approved public sesuai FundBalanceService/US-12.'],['Negatif','Tinggi','Akses detail expense draft/rejected/private.','404 dan tidak membocorkan data.'],['Negatif','Tinggi','Cari nominal/rincian contribution siswa di respons publik.','Tidak ada nominal/rincian infak per siswa.'],['Edge','Tinggi','Ada approved expense private.','Tetap masuk total/saldo namun hilang dari daftar/detail dan catatan private tampil.'],['Edge','Tinggi','Bandingkan mask personal vs beneficiary nonpersonal.','Bantuan siswa/warga berupa inisial; kategori lain nama utuh.']]],
['US-23','Profil dan rekap infak siswa',[['Positif','Kritis','Siswa/sekretaris buka profil dengan verified dan pending contributions.','Metrik hanya verified; riwayat pending berlabel tepat; filter/pagination berfungsi.'],['Negatif','Tinggi','Guru PJ/Kepsek akses profil atau paksa user ID lain.','403; data tidak dapat diakses lintas siswa.'],['Negatif','Tinggi','Upload avatar format invalid atau >2MB.','422 dan avatar lama tidak hilang.'],['Edge','Tinggi','Multi-dana satu Jumat verified lalu absen Jumat berikutnya.','Hitungan Jumat satu kali; streak putus dan best/current tepat.'],['Edge','Sedang','Ganti lalu hapus avatar.','File lama dihapus saat ganti/hapus; avatar inisial muncul setelah hapus.']]],
['US-24','Gamifikasi',[['Positif','Kritis','Buat empat Jumat verified berpartisipasi termasuk multi-dana.','Skor 45, streak/lencana sesuai; multi-dana tetap 10 per Jumat.'],['Negatif','Tinggi','Gunakan submitted/draft atau coba temukan nominal rupiah dalam leaderboard response.','Tidak menambah skor; response tidak memuat nominal pribadi.'],['Negatif','Tinggi','Guest buka /gamifikasi atau role tak sah ubah privasi siswa lain.','Guest diarahkan login; hanya diri sendiri dapat toggle.'],['Edge','Tinggi','Siswa opt-out leaderboard.','Poin/lencana/rata-rata rombel tetap dihitung, tetapi nama hilang dari tab siswa.'],['Edge','Tinggi','Bandingkan rombel kecil 100% dengan rombel besar 50%.','Ranking berdasar rata-rata poin; publik hanya tab Rombel/Rayon.']]],
['US-25','Notifikasi dashboard',[['Positif','Kritis','Trigger event lalu cek bell, dropdown, halaman, open item dan mark-all.','Unread count akurat, maksimal 10 terbaru, read_at/redirect internal benar.'],['Negatif','Tinggi','Siswa akses notifikasi atau buka UUID notifikasi user lain.','403 atau 404 tanpa perubahan milik user lain.'],['Negatif','Kritis','Dispatch event_key sama dua kali untuk penerima sama.','Tepat satu notification; event_key baru boleh menambah satu.'],['Edge','Tinggi','Set target_url eksternal atau //domain lalu buka.','Open redirect ditolak dan fallback ke dashboard aman.'],['Edge','Tinggi','Polling ketika tab hidden lalu aktif, serta respons 401/419.','Polling berhenti saat hidden/sesi habis dan refresh langsung saat aktif tanpa interval ganda.']]]
);

const rows=[];
for (const [code, feature, cases] of F) {
  cases.forEach((c, i) => rows.push([
    `${code}-TC-${String(i+1).padStart(2,'0')}`, code, feature, c[0], c[1], commonPre,
    c[2], 'Sesuaikan dengan data fixture/seeder dan state yang disebut pada langkah.', c[3],
    c[0] === 'Positif' ? 'API/UI end-to-end' : 'API/feature test', 'Belum Dijalankan'
  ]));
}

const wb=Workbook.create();
const summary=wb.worksheets.add('Ringkasan');
const tests=wb.worksheets.add('Test Cases');
const guide=wb.worksheets.add('Panduan');
for (const s of [summary,tests,guide]) { s.showGridLines=false; const used=s.getUsedRange(); if (used) used.format.font={name:'Arial',size:10}; }

summary.getRange('A2:F2').merge(); summary.getRange('A2').values=[['PagBagi — Master Test Cases']];
summary.getRange('A3').values=[['Dokumen berbasis kebutuhan di docs/tickets. Siap dipetakan ke automation API/UI.']];
summary.getRange('A5:F5').values=[['Metrik','Nilai','','Distribusi tipe','Jumlah','']];
summary.getRange('A6:B10').values=[['Total test case',rows.length],['Fitur/tiket',F.length],['Positif',rows.filter(r=>r[3]==='Positif').length],['Negatif',rows.filter(r=>r[3]==='Negatif').length],['Edge case',rows.filter(r=>r[3]==='Edge').length]];
summary.getRange('D6:E10').values=[['Positif',rows.filter(r=>r[3]==='Positif').length],['Negatif',rows.filter(r=>r[3]==='Negatif').length],['Edge case',rows.filter(r=>r[3]==='Edge').length],['Kritis',rows.filter(r=>r[4]==='Kritis').length],['Tinggi',rows.filter(r=>r[4]==='Tinggi').length]];
summary.getRange('A12:F12').values=[['Cara pakai','','','','','']];
summary.getRange('A13:F16').merge(true); summary.getRange('A13:A16').values=[['Filter kolom Tiket atau Tipe pada sheet Test Cases. Kolom Automation Candidate menunjukkan level awal otomatisasi. Jalankan dan isi Status Aktual, Bukti, atau Bug ID pada salinan test run agar master ini tetap menjadi baseline.']];
tests.getRange(`A1:K${rows.length+1}`).values=[['Case ID','Tiket','Fitur','Tipe','Prioritas','Prasyarat','Langkah Uji','Data Uji','Hasil yang Diharapkan','Kandidat Automation','Status'],...rows];
tests.tables.add(`A1:K${rows.length+1}`,true,'TestCasesTable');
guide.getRange('A2:F2').merge(); guide.getRange('A2').values=[['Panduan Eksekusi & Automation']];
guide.getRange('A4:B9').values=[['Kolom','Makna'],['Case ID','ID stabil untuk script automation dan hasil eksekusi.'],['Tipe','Positif, Negatif, atau Edge Case.'],['Prasyarat','State data minimum sebelum pengujian.'],['Kandidat Automation','Saran bentuk awal: API/feature test atau UI E2E.'],['Status','Baseline belum dieksekusi; gunakan hasil run terpisah untuk evidensi.']];
guide.getRange('A11:B15').values=[['Urutan rekomendasi automation',''],['1','DB-01 dan US-01 sebagai fixture/auth dasar.'],['2','US-02 s.d. US-12 untuk alur setoran dan laporan.'],['3','US-13 s.d. US-22 untuk bantuan, pengeluaran, campaign, dan publik.'],['4','US-23 s.d. US-25 untuk profil, gamifikasi, dan notifikasi.']];

const navy='#232F3A', terracotta='#E87B5A', cream='#FAF5EB', sand='#EFE8D8', sage='#EDF3E4', coral='#FCEAE3', blue='#E7F1FC';
for (const [s,titleRange] of [[summary,'A2:F2'],[guide,'A2:F2']]) { s.getRange(titleRange).format={fill:cream,font:{name:'Arial',size:14,bold:true,color:navy},verticalAlignment:'center'}; s.getRange(titleRange).format.rowHeight=28; }
summary.getRange('A5:F5').format={fill:navy,font:{name:'Arial',bold:true,color:'#FFFFFF'},horizontalAlignment:'center'};
summary.getRange('A12:F12').format={fill:sand,font:{name:'Arial',bold:true,color:navy}};
summary.getRange('A13:F16').format={wrapText:true,verticalAlignment:'top'};
summary.getRange('A5:F16').format.borders={preset:'outside',style:'thin',color:'#DDD5C7'};
guide.getRange('A4:B4').format={fill:navy,font:{name:'Arial',bold:true,color:'#FFFFFF'}};
guide.getRange('A11:B11').format={fill:sand,font:{name:'Arial',bold:true,color:navy}};
guide.getRange('A4:B15').format.borders={preset:'outside',style:'thin',color:'#DDD5C7'};
tests.getRange('A1:K1').format={fill:navy,font:{name:'Arial',bold:true,color:'#FFFFFF'},horizontalAlignment:'center',verticalAlignment:'center',wrapText:true};
tests.getRange(`A2:K${rows.length+1}`).format.verticalAlignment='top';
tests.getRange(`A2:K${rows.length+1}`).format.wrapText=true;
tests.getRange(`D2:D${rows.length+1}`).conditionalFormats.add('containsText',{text:'Positif',format:{fill:{color:sage},font:{color:'#4E6330',bold:true}}});
tests.getRange(`D2:D${rows.length+1}`).conditionalFormats.add('containsText',{text:'Negatif',format:{fill:{color:coral},font:{color:'#A84628',bold:true}}});
tests.getRange(`D2:D${rows.length+1}`).conditionalFormats.add('containsText',{text:'Edge',format:{fill:{color:blue},font:{color:'#346392',bold:true}}});
tests.getRange(`E2:E${rows.length+1}`).conditionalFormats.add('containsText',{text:'Kritis',format:{fill:{color:coral},font:{color:'#A84628',bold:true}}});
tests.getRange(`E2:E${rows.length+1}`).conditionalFormats.add('containsText',{text:'Tinggi',format:{fill:{color:'#FFF3D6'},font:{color:'#765A10',bold:true}}});
tests.freezePanes.freezeRows(1); tests.freezePanes.freezeColumns(3);
tests.getRange(`A1:K${rows.length+1}`).format.borders={preset:'outside',style:'thin',color:'#DDD5C7'};
summary.getRange('A1:F20').format.font={name:'Arial',size:10}; guide.getRange('A1:F20').format.font={name:'Arial',size:10};
for(const [s,widths] of [[summary,[26,16,4,22,14,4]],[guide,[30,95]],[tests,[16,12,31,12,12,34,62,42,62,24,18]]]) widths.forEach((w,i)=>s.getRangeByIndexes(0,i,1,1).format.columnWidth=w);
summary.getRange('A13').format.rowHeight=56; guide.getRange('A4:B15').format.autofitRows(); tests.getRange(`A1:K${rows.length+1}`).format.autofitRows();
wb.recalculate();
const inspected=await wb.inspect({kind:'table',range:`Test Cases!A1:K8`,include:'values',tableMaxRows:8,tableMaxCols:11});
console.log(inspected.ndjson);
const errors=await wb.inspect({kind:'match',searchTerm:'#REF!|#DIV/0!|#VALUE!|#NAME\\?|#N/A',options:{useRegex:true,maxResults:50},summary:'formula error scan'});
console.log(errors.ndjson);
await fs.mkdir(outputDir,{recursive:true});
const preview=await wb.render({sheetName:'Test Cases',range:'A1:K14',scale:1.4,format:'png'});
await fs.writeFile(`${outputDir}/preview.png`,new Uint8Array(await preview.arrayBuffer()));
const out=await SpreadsheetFile.exportXlsx(wb); await out.save(`${outputDir}/pagibagi-master-test-cases.xlsx`);
console.log(JSON.stringify({rows:rows.length,output:`${outputDir}/pagibagi-master-test-cases.xlsx`}));
