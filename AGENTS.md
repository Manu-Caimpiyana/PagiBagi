# Aturan Projek PagBagi

## Wajib Membaca & Mematuhi Folder `docs/`

Sebelum menjalankan perintah, membuat/mengubah kode, merancang fitur, atau membuat keputusan arsitektur apa pun di projek **PagBagi**, agent **WAJIB**:

1. **Memeriksa dan membaca ulang seluruh file dokumentasi yang ada di folder `docs/`** (terutama `docs/arsitektur-dan-struktur-folder.md`, `docs/prd_PagiBagi.md`, `docs/erd_PagiBagi.md`, `docs/design.md`, serta `design.md` di root projek) untuk memastikan tidak ada perubahan atau aturan terbaru yang terlewat.
2. **Mematuhi sepenuhnya** seluruh standar arsitektur, struktur folder, pola routing, middleware, penamaan, relasi model, service/export layer, view components, konfigurasi database (**Laravel + MySQL**), serta **panduan sistem desain & UI/UX (`docs/design.md` / `design.md`)** yang ditetapkan di dalam folder `docs/`. Dilarang membuat gaya visual baru yang menyimpang dari `design.md`.
3. **Menjaga konsistensi dokumentasi:** Jika ada penambahan struktur, modul, atau perubahan arsitektur besar yang disetujui user, perbarui dokumentasi di `docs/` agar tetap sinkron dengan kode.
4. **Konfirmasi jika terjadi konflik:** Jika suatu permintaan bertentangan dengan aturan yang tertulis di `docs/`, informasikan ke user terlebih dahulu sebelum menyimpang dari standar di `docs/`.

---

## Wajib Mengisi & Memperbarui Engineering Docs di Notion dan `docs/tickets/`

Untuk setiap fitur/tiket di projek **PagBagi**, agent **WAJIB** mendokumentasikannya di database Notion **PagBagi** (`Project Board`) **DAN** menyimpannya secara lokal sebagai file Markdown di folder `docs/tickets/`:

- **Project Board:** `https://app.notion.com/p/423269c75b5281b3b21ef74e1cc7f457`
- **Database Data Source:** `collection://423269c7-5b52-81bc-aaf7-000b30ee7e8b`
- **Template Card:** `[Template Engineering Docs]` (`https://app.notion.com/p/423269c75b5281e6a246d2bf582952ec`)
- **Folder Tiket Lokal:** `docs/tickets/` dengan penamaan `US-XX-<slug-fitur>.md` (atau `<kode>-<slug-fitur>.md`)

Aturan eksekusi per fitur/tiket:
1. **Saat membuat atau memulai tiket/fitur baru:**
   - Buat page/card baru di database Notion **PagBagi** dengan mengikuti struktur 12 bagian dari `[Template Engineering Docs]` (`Objective`, `Acceptance Criteria`, `Table`, `Controller & Route`, `View (Blade)`, `Flow`, `Code`/`Example`, `Edge Cases`, `Testing`, `Deployment`, `Changelog & Catatan`, `Definition of Done`). Set status ke `Not started` jika baru membuat tiket backlog, atau `In progress` saat langsung mulai dikerjakan.
   - **Segera setelah selesai membuat tiket di Notion**, buat juga salinan file Markdown tiket tersebut di `docs/tickets/<kode>-<slug-fitur>.md` lengkap dengan metadata (`Kode User Story`, `Status`, `Priority`, dan link `Notion Ticket`) serta seluruh 12 bagian isinya agar sinkron antara Notion dan repositori lokal.
2. **Saat fitur selesai:** Perbarui dan lengkapi seluruh isi Engineering Docs fitur tersebut **baik di Notion maupun di file lokal `docs/tickets/`** sesuai implementasi aktual (tabel/kolom, controller, route, validasi, Blade view, alur, contoh kode, edge cases, testing, deployment, changelog, dan checklist DoD), lalu perbarui `Status` (`Done`) dan `Start value` / `End value`.
3. **Saat lanjut ke fitur berikutnya:** Setelah fitur sebelumnya selesai dan dokumentasinya di Notion serta `docs/tickets/` diperbarui, buat tiket baru lagi di kedua tempat untuk fitur yang baru.
