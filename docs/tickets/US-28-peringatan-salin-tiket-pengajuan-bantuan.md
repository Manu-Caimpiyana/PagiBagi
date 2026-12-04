# US-28: Peringatan Salin & Simpan Kode Tiket Pengajuan Bantuan

- **Kode User Story:** `US-28` (Peningkatan UX Pengajuan Bantuan — Pelengkap `US-13`)
- **Status:** `Done`
- **Priority:** `Medium`
- **Progress:** `Start value: 100` / `End value: 100`
- **Notion Ticket:** [Revisi Pasca Presentasi & Bedah Code (US-27 & US-28)](https://app.notion.com/p/42c269c75b5281baa563ca4697cb1c66) *(digabungkan bersama `US-27` dalam satu card revisi)*
- **Dependensi / Prasyarat:** [US-13: Mengajukan Penerimaan Bantuan](US-13-mengajukan-penerimaan-bantuan.md)
- **Acuan Desain:** `docs/design.md` (*Warm Editorial & Pastoral School*)
- **Acuan Arsitektur:** `docs/arsitektur-dan-struktur-folder.md`

---

## 1. Objective

Menambahkan **kotak peringatan (warning)** yang jelas dan menonjol saat pengguna mengajukan permintaan bantuan baru (`/ajukan-bantuan` dan `/ajukan-bantuan/terkirim`) agar pengguna **tidak lupa menyalin (*copy*) dan menyimpan kode tiket** pengajuan mereka, sehingga dapat terus melacak perkembangan status pengajuan di `/lacak-tiket`.

---

## 2. Acceptance Criteria

- [x] Halaman formulir pengajuan bantuan (`resources/views/bantuan/create.blade.php`) menampilkan peringatan (`#bantuan-create-ticket-warning`) bahwa setelah pengajuan dikirim, sistem menerbitkan kode tiket satu kali yang wajib disalin dan disimpan oleh pemohon.
- [x] Halaman konfirmasi pengajuan terkirim (`resources/views/bantuan/submitted.blade.php`) menampilkan banner **Peringatan Penting** (`#bantuan-submitted-warning`) bergaya Soft Coral (`#FCEAE3` / `#F2C2B0` / `#A84628`, `docs/design.md`) untuk segera meng-copy dan menyimpan kode tiket sebelum menutup atau memuat ulang halaman.
- [x] Tombol **Salin Kode Tiket** (`#copy-ticket-btn`) mendukung `navigator.clipboard` maupun fallback `execCommand('copy')` untuk lingkungan HTTP lokal.
- [x] Pengujian otomatis di `tests/Feature/DonationRequestSubmissionTest.php` lulus 100% (`5 passed, 51 assertions`).

---

## 3. Table

Tidak ada perubahan skema database atau migrasi baru.

---

## 4. Controller & Route

Menggunakan rute dan method eksisting pada `App\Http\Controllers\DonationRequestController`:
- `GET /ajukan-bantuan` (`bantuan.create`)
- `GET /ajukan-bantuan/terkirim` (`bantuan.submitted`)

---

## 5. View (Blade)

- `resources/views/bantuan/create.blade.php`: menambahkan `#bantuan-create-ticket-warning` (`role="alert"`, palet `#FCEAE3` / `#F2C2B0` / `#A84628`, ikon `!` `#E87B5A`) tepat di atas tombol kirim.
- `resources/views/bantuan/submitted.blade.php`: menambahkan `#bantuan-submitted-warning` (`role="alert"`, palet `#FCEAE3` / `#F2C2B0` / `#A84628`) dan meningkatkan script `#copy-ticket-btn` dengan fallback `document.execCommand('copy')` + feedback `"Tersalin! Pastikan sudah disimpan"`.

---

## 6. Flow

1. Pemohon mengisi formulir di `/ajukan-bantuan` → melihat peringatan bahwa kode tiket akan terbit satu kali setelah kirim dan wajib disalin serta disimpan.
2. Pemohon mengirim formulir → diarahkan ke `/ajukan-bantuan/terkirim` → melihat kode tiket besar beserta banner **Peringatan Penting** untuk segera menyalin & menyimpan kode tiket melalui tombol **Salin Kode Tiket**.

---

## 7. Code / Example

```html
<div id="bantuan-submitted-warning" role="alert" class="mt-5 flex items-start gap-3 rounded-xl border border-[#F2C2B0] bg-[#FCEAE3] px-4 py-3.5 text-left text-xs text-[#A84628]">
    <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#E87B5A] text-[11px] font-extrabold text-white">!</span>
    <div class="space-y-1">
        <p id="bantuan-submitted-warning-title" class="font-extrabold">
            Peringatan Penting: Segera Salin &amp; Simpan Kode Tiket Anda!
        </p>
        <p id="bantuan-submitted-warning-desc" class="leading-relaxed">
            Kode tiket <strong class="tabular-nums font-mono">{{ $ticketCode }}</strong> hanya ditampilkan satu kali di halaman ini...
        </p>
    </div>
</div>
```

---

## 8. Edge Cases

- Browser pada HTTP lokal non-HTTPS membatasi `navigator.clipboard`: tombol salin tetap berfungsi lewat fallback textarea tersembunyi + `document.execCommand('copy')`.
- Halaman `/ajukan-bantuan/terkirim` memakai session flash sekali tampil, sehingga pesan peringatan menekankan agar menyalin sebelum menutup atau me-refresh halaman.

---

## 9. Testing

- `php artisan test --filter=DonationRequestSubmissionTest`: **5 passed (51 assertions)**.
- `npm run build`: **berhasil** (`app-B4BJWB81.css`, `app-zuttqI6k.js`).
- `.\vendor\bin\pint --test tests/Feature/DonationRequestSubmissionTest.php`: **passed**.

---

## 10. Deployment

```bash
npm run build
php artisan test --filter=DonationRequestSubmissionTest
```

---

## 11. Changelog & Catatan

- **2026-12-04:** Menambahkan banner warning di `bantuan/create.blade.php` dan `bantuan/submitted.blade.php`, fallback clipboard copy, serta assertion test di `DonationRequestSubmissionTest`. Status diperbarui ke `Done`.

---

## 12. Definition of Done

- [x] Warning salin & simpan tiket tampil jelas di `bantuan/create.blade.php` dan `bantuan/submitted.blade.php` sesuai `docs/design.md`.
- [x] `npm run build`, `pint`, dan `php artisan test --filter=DonationRequestSubmissionTest` lulus.
- [x] Dokumentasi Notion dan `docs/tickets/US-28-peringatan-salin-tiket-pengajuan-bantuan.md` diperbarui ke `Done`.
