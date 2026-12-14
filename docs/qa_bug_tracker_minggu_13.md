# DOKUMEN DEFECT & BUG TRACKER — MINGGU 13
**Sistem Informasi Manajemen Laundry: CUCI.IN (Tahap Stabilisasi & QA Hardening)**  
*Mata Kuliah Terintegrasi PBL: Pemrograman Web / Framework Lanjut (PWL), Rekayasa Perangkat Lunak (RPL), dan Penjaminan Mutu Perangkat Lunak (PMPL / QA)*  
*Periode: Minggu 13 (Pasca-Milestone 2 Menuju Rilis Final)*

---

## 1. Konteks & Tujuan Dokumen

Dokumen ini berfungsi sebagai pusat pencatatan, pelacakan (*tracking*), dan remediasi seluruh kendala fungsional (*defects / bugs*) yang ditemukan selama fase penjaminan mutu Minggu 13 pada sistem [CUCI.IN](https://portal-cuciin.web.id). 

Setiap temuan baru wajib dicatat mengikuti matriks tingkat keparahan standar, dialokasikan ke penanggung jawab teknis, dan dilengkapi berkas uji otomatis (*automated test*) sebelum status dinyatakan selesai (*verified*).

---

## 2. Matriks Tingkat Keparahan Bug (Severity & Priority Matrix)

| Tingkat (*Severity*) | Prioritas | Definisi & Kriteria Dampak Operasional | Standar Waktu Remediasi |
| :--- | :--- | :--- | :--- |
| **Critical (Blocker)** | **P0** | Sistem lumpuh total, integritas basis data korup/hilang, kebocoran data privat (IDOR), atau alur pembayaran/transaksi tidak dapat diselesaikan tanpa alternatif solusi (*workaround*). | Wajib diselesaikan seketika (<= 24 jam) sebelum rilis produksi. |
| **Major (High)** | **P1** | Fungsi bisnis inti gagal bekerja, kalkulasi nominal transaksi/order minimum keliru, form master terblokir validasi browser, atau kegagalan validasi masukan data pelanggan. | Prioritas perbaikan sprint berjalan; wajib diuji regresi sebelum serah terima. |
| **Medium (Moderate)** | **P2** | Fungsi sekunder terganggu atau navigasi responsif antarmuka tidak merespons di peramban tertentu, namun alur bisnis inti masih dapat diselesaikan. | Perbaikan terjadwal pada iterasi antarmuka/tampilan berikutnya. |
| **Minor (Low)** | **P3** | Ketidaksesuaian visual/layout minor, typo teks/label, atau tautan menu panduan sekunder yang salah rute. | Diselesaikan bersamaan dengan pemeliharaan rutin (*code cleanup*). |

---

## 3. Tabel Master Rekapitulasi Temuan Bug (Master Defect Log)

*Gunakan tabel ini untuk melihat ringkasan status seluruh defect. Untuk menambahkan temuan baru, gunakan format BUG-XX secara berurutan.*

> **Catatan Pemetaan Silang ID ke `TESTING_REPORT` (Google Sheet):** Pada Sheet Master, `BUG-13..20` mencatat temuan Audit Keamanan/Hardening (API PII, `TrustProxies`, Idempotency, Formula CSV, RBAC Laporan, `StoreComplaintRequest` Oracle, Sesi Reset/Throttle, & SRI QR), sementara entri `BUG-14..21` di dokumen lokal ini tercatat di Sheet Master pada nomor **`BUG-21..28`** (`#fitur` = `BUG-21`, Label `'unit'` POS = `BUG-22`, Grafik Admin = `BUG-23`, Bukti Pending saat Lunas = `BUG-24`, Desimal Berat = `BUG-25`, Tombol Komplain `/lookup` = `BUG-26`, WhatsApp Tanya Kasir = `BUG-27`, Zona Waktu WIB = `BUG-28`). Pada rekap awal, seluruh 40 defect aktif berstatus **Closed**.

> **Rekap lokal 15 Desember 2026 — 53/53 Closed, 0 Open (100%).** Rekap mengikuti penomoran `BUG-02..BUG-54` di TESTING_REPORT. Hasil ini mencakup regresi Playwright E2E 10/10 untuk `BUG-42..50`, perbaikan `BUG-53`, enam modul PHPUnit 99/99 PASS, dan retest HTTP serta browser untuk `BUG-51` dan `BUG-54`. Pembaruan ini hanya berlaku pada tracker lokal. Rekap terakhir yang dilaporkan dari spreadsheet masih 51 Closed dan 2 Open.

**Bukti retest bersama BUG-51 dan BUG-54** pada cabang `feature/master-data-csv-import`, 15 Desember 2026

- HTTP dan browser menggunakan PostgreSQL lokal `cuci_in`. PHPUnit berjalan terpisah di SQLite in-memory. Output [Bug51To54VerificationTest.php](../tests/Feature/Bug51To54VerificationTest.php) adalah `{"tool":"phpunit","result":"passed","tests":14,"passed":14,"assertions":73,"duration_ms":1867}`.
- Setelah retest, tim menghapus dua akun, dua pelanggan, dua transaksi, dua pembayaran, dua berkas gambar dan dua job TEST. Jumlah pengguna kembali ke 20, sama dengan sebelum pengujian. Hasil pemeriksaan akhir PostgreSQL adalah `{"current_database":"cuci_in","users":20,"test_users":0,"test_customers":0,"test_trx":0,"test_payments":0,"test_jobs":0,"test_sessions":0}`.

| ID | Tanggal | Modul / Area | Deskripsi Singkat Masalah | Tingkat | Penemu | PIC Perbaikan | Status | Cabang Git |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **BUG-01** | 2026-11-10 | Staf / Navigasi | *(Dihapus — entri dummy awal; tidak ada fitur Panduan Kasir di aplikasi)* | Minor (P3) | Internal QA | - | **Invalid (Dummy)** | - |
| **BUG-02** | 2026-11-14 | Keamanan / Tracking | Endpoint pencarian nota publik `/lookup` belum diproteksi rate limiter | Major (P1) | Internal QA | Maulana Ahmad Bukhori | **Closed** | `fix/tracking-lookup-security` |
| **BUG-03** | 2026-11-15 | Privasi / Pengaduan | Berkas foto komplain tersimpan di disk publik tanpa otorisasi (IDOR) | Critical (P0) | Internal QA | Daysyani Sophi M. | **Closed** | `fix/complaint-photo-privacy` |
| **BUG-04** | 2026-11-19 | Landing Page / Mobile | Ikon hamburger menu navigasi mobile tidak bisa diklik | Medium (P2) | Tim QA | Nayla Annora Nobel W. | **Closed** | `fix/mobile-hamburger-navigation` |
| **BUG-05** | 2026-11-19 | Workflow / Kasir | Status cucian bisa langsung melompat ke `Diambil` tanpa lewat `Selesai` (tombol header, dropdown, drawer, & backend) | Major (P1) | Nayla Annora Nobel W. | Maulana Ahmad Bukhori | **Closed** | `fix/ui-auth-polish` |
| **BUG-06** | 2026-11-19 | Autentikasi / Akun | Registrasi customer menerima nomor telepon 4 digit (`0681`) | Major (P1) | Daysyani Sophi M. | Muh. Zaky Dawamul B. | **Closed** | `fix/proxy-trust-and-auth-hardening` |
| **BUG-07** | 2026-11-19 | Master Layanan | Tombol simpan modal ubah layanan macet akibat step mismatch (`10001` vs `10000`) | Major (P1) | Ayin | Gargarina Nanda Iswati | **Closed** | `fix/service-modal-step-validation` |
| **BUG-08** | 2026-11-19 | POS / Kalkulasi | Batas `minimum_order` (mis. `Cuci + Setrika` min 2 kg) diabaikan pada POS, validasi request, & kalkulator | Major (P1) | Gargarina Nanda I. (Ayin) | Maulana Ahmad Bukhori | **Closed** | `fix/m13-remaining-bugs-and-qa-sync` (`c13eaae`) |
| **BUG-09** | 2026-11-19 | Pelacakan / Landing | Input kode nota di landing page tidak diteruskan ke halaman `/lookup` (wajib ketik ulang) | Medium (P2) | Nayla Annora Nobel W. | Nayla Annora Nobel W. | **Closed** | `fix/tracking-lookup-security` |
| **BUG-10** | 2026-11-19 | Autentikasi / UI | Duplikasi ikon mata (show/hide password) pada input kata sandi di browser Chromium/Edge | Minor (P3) | Nayla Annora Nobel W. | Nayla Annora Nobel W. | **Closed** | `fix/password-reveal-edge` |
| **BUG-11** | 2026-11-19 | Verifikasi Pembayaran | Pembayaran non-tunai di kasir POS otomatis terverifikasi sepihak sehingga tombol Setujui tidak muncul di panel kasir | Medium (P2) | Nayla Annora Nobel W. | Nayla Annora Nobel W. | **Closed** | `fix/cashier-payment-verification-flow` |
| **BUG-12** | 2026-11-19 | Landing Page / Kalkulator | Tarif paket pada kalkulator estimasi di landing page di-hardcode statis sehingga tidak sinkron dengan database | Medium (P2) | Nayla Annora Nobel W. | Maulana Ahmad Bukhori | **Closed** | `fix/m13-remaining-bugs-and-qa-sync` (`b2781fd`, `7e6e768`) |
| **BUG-13** | 2026-11-29 | Autentikasi / Login | Validasi checkbox Remember Me pada form login gagal jika input tidak ternormalisasi | Medium (P2) | Internal QA | Maulana Ahmad Bukhori | **Closed** | `develop` (`65efd5e`) |
| **BUG-14** | 2026-11-30 | Landing Page / Navigasi | Menu "Fitur Layanan" (`#fitur`) pada header desktop, menu mobile, dan footer tidak menuju ke section mana pun *(Sheet: `BUG-21`)* | Medium (P2) | Nayla Annora Nobel W. | Nayla Annora Nobel W. | **Closed** | `develop` (`welcome.blade.php` `#fitur`) |
| **BUG-15** | 2026-11-30 | Dashboard Admin / Grafik | Grafik pemasukan 7 hari di dashboard admin error akibat `<template x-if>` dalam `<svg>` dan SVG `objectBoundingBox` *(Sheet: `BUG-23`)* | Major (P1) | Nayla Annora Nobel W. | Maulana Ahmad Bukhori | **Closed** | `fix/ui-auth-polish` |
| **BUG-16** | 2026-11-30 | Pembayaran / Verifikasi | Bukti bayar non-tunai masih berstatus `Menunggu Verifikasi` padahal nota transaksi sudah berstatus `Lunas` *(Sheet: `BUG-24`)* | Major (P1) | Nayla Annora Nobel W. | Maulana Ahmad Bukhori | **Closed** | `fix/ui-auth-polish` |
| **BUG-17** | 2026-11-30 | POS / Transaksi | Format dan pembulatan desimal berat (`Kg`) tidak konsisten (`2,55` tampil `2.6`, `2.5`, atau `2,5` antar tampilan) *(Sheet: `BUG-25`)* | Major (P1) | Nayla Annora Nobel W. | Maulana Ahmad Bukhori | **Closed** | `fix/ui-auth-polish` |
| **BUG-18** | 2026-11-30 | Pelacakan / Pengaduan | Tombol `Ajukan Pengaduan` di `/lookup` muncul bagi non-customer/guest dan menghasilkan HTTP `403 Forbidden` *(Sheet: `BUG-26`)* | Medium (P2) | Nayla Annora Nobel W. | Daysyani Sophi M. | **Closed** | `fix/lookup-complaint-button-access` |
| **BUG-19** | 2026-11-30 | Pelacakan / WhatsApp | Tombol `Tanya Kasir` di `/lookup` belum menyertakan nomor WhatsApp kasir/outlet (`https://wa.me/?text=...`) *(Sheet: `BUG-27`)* | Medium (P2) | Nayla Annora Nobel W. | Muh. Zaky Dawamul B. | **Closed** | `fix/bug-27-lookup-whatsapp` |
| **BUG-20** | 2026-11-30 | Nota / Zona Waktu | Jam pada nota thermal, detail transaksi, dan pelacakan masih memakai `UTC` (selisih -7 jam dari `UTC+7` / `Asia/Jakarta` WIB) *(Sheet: `BUG-28`)* | Medium (P2) | Nayla Annora Nobel W. | Muh. Zaky Dawamul B. | **Closed** | `fix/bug-28-app-timezone-wib` (`PR #42`) |
| **BUG-21** | 2026-11-30 | POS / Ringkasan | Label `Total Berat / Kuantitas` pada kasir POS di-hardcode `'unit'` (`3.00 unit`) alih-alih satuan layanan (`kg`/`pcs`/`m²`) *(Sheet: `BUG-22`)* | Minor (P3) | Nayla Annora Nobel W. | Nayla Annora Nobel W. | **Closed** | `fix/pos-summary-weight-kg` (`0420549` / PR #46) |
| **BUG-29** | 2026-12-03 | Keuangan / Transaksi | Nota berstatus `Dibatalkan` tetap berstatus bayar `Lunas`, masuk `Total Belanja` pelanggan, dan terhitung di laporan | Major (P1) | Audit / Testing | Maulana Ahmad Bukhori | **Closed** | `fix/seo-and-bug-notes` |
| **BUG-30** | 2026-12-03 | UI / Notifikasi | Notifikasi sukses (`session('status')`) ter-render ganda di header layout dan halaman anak (pelanggan, layanan, dll.) | Minor (P3) | Audit / Testing | Maulana Ahmad Bukhori | **Closed** | `fix/seo-and-bug-notes` |
| **BUG-31** | 2026-12-03 | Kasir POS / Item | Baris item awal `0.00 Kg` tertinggal saat memilih layanan lain dari katalog POS | Medium (P2) | Audit / Testing | Maulana Ahmad Bukhori | **Closed** | `fix/seo-and-bug-notes` |
| **BUG-32** | 2026-12-03 | SEO / Aksesibilitas | Heading `<h1>` ganda di seluruh halaman ber-layout `app.blade.php`, serta belum ada `sitemap.xml`, meta `robots`/`canonical`, & schema | Medium (P2) | Audit SEO | Maulana Ahmad Bukhori | **Closed** | `fix/seo-and-bug-notes` |
| **BUG-33** | 2026-12-03 | Laporan Admin / Ringkasan | Kartu ringkasan laporan (`Omzet Masuk`, `Piutang Berjalan`, metode bayar, & durasi `FR-31`) mengabaikan filter pencarian/status | Major (P1) | QA / Testing (2026-12-03) | Maulana Ahmad Bukhori | **Closed** | `fix/seo-and-bug-notes` |
| **BUG-34** | 2026-11-20 | Alur Status & Pembatalan | Transaksi berstatus `Diproses` masih dapat dibatalkan via `PATCH` status jika `notes` diisi (melanggar `FR-17`) | Major (P1) | Muh. Zaky Dawamul B. | Maulana Ahmad Bukhori | **Closed** | `fix/m13-remaining-bugs-and-qa-sync` (`ab23e4f`) |
| **BUG-35** | 2026-12-01 | Panel Customer / Dashboard | Berat cucian tidak sinkron karena dibulatkan ke atas (1 desimal) di panel customer & dashboard admin | Major (Tinggi / P2) | Gargarina Nanda Iswati | Gargarina Nanda Iswati | **Closed** | `develop` (`ad83069`) |
| **BUG-36** | 2026-12-08 | Keamanan / Lookup & Edge | Enumerasi nota publik `/lookup` & `/api/v1/track/*`, null-byte `%00` lolos ke PostgreSQL, rate limit macet di balik Cloudflare (`env()` setelah `config:cache`), & header keamanan belum terpasang | Critical (Kritis / P1) | Audit Keamanan (`portal-cuciin-audit`) | Maulana Ahmad Bukhori | **Closed** | `fix/audit-lookup-security-and-headers` (`57f7030`) |
| **BUG-37** | 2026-12-08 | Portal Customer / Profil & Registrasi | `LOGIC-1`: Customer tidak dapat mengisi atau mengoreksi alamat sendiri saat registrasi/OAuth dan rute `/customer/profile` (404) serta menu Profil belum tersedia | Medium (Sedang / P2) | Audit Logika / UX (`LOGIC-1`) | Maulana Ahmad Bukhori | **Closed** | `feature/customer-profile-and-address` (`0ce62ac`) |
| **BUG-38** | 2026-12-08 | Keamanan / Lookup & Payment Proof | `Probe 4`: Guest payment-proof existence oracle (`exists:transactions` vs pesan `phone_last_4` berbeda) pada `POST /lookup/payment-proof` serta pemasangan SRI SHA-384 `html5-qrcode@2.3.8` (`BUG-20` Sheets) | Minor (Rendah / P3) | Audit Probe Live (`2026-12-08`) | Maulana Ahmad Bukhori | **Closed** | `fix/m13-remaining-bugs-and-qa-sync` (`1f08915`) |
| **BUG-39** | 2026-12-10 | Verifikasi Pembayaran / Lookup | Alasan penolakan bukti bayar oleh kasir tidak ditampilkan ke customer di halaman pelacakan publik `/lookup` (`TC-PAY-008`) | Medium (Sedang / P2) | Batch 3 QA Live (`2026-12-10`) | Maulana Ahmad Bukhori | **Closed** | `fix/qa-batch3-pay-rejection-and-complaint-response` (`4e72eeb`) |
| **BUG-40** | 2026-12-10 | Pengaduan / Penanganan Staff | Tiket pengaduan dapat ditutup ke status `Selesai` dengan kolom tanggapan staf kosong di halaman detail maupun drawer (`TC-CMP-005`) | Medium (Sedang / P2) | Batch 3 QA Live (`2026-12-10`) | Maulana Ahmad Bukhori | **Closed** | `fix/qa-batch3-pay-rejection-and-complaint-response` (`4e72eeb`) |
| **BUG-41** | 2026-12-10 | Manajemen Pengguna / Admin | Error `500` (FK `restrictOnDelete`) saat menghapus akun pengguna ber-riwayat operasional di `/admin/users` (`TC-ADM-003`) | Major (Tinggi / P1) | Batch 3 QA Live (`2026-12-10`) | Maulana Ahmad Bukhori | **Closed** | `fix/bug-41-safe-user-delete` (`0ee556d`) |
| **BUG-42** | 2026-12-13 | POS / Struk dan WhatsApp | Total melebihi berat aktual dikali tarif tanpa keterangan minimum (U-01) | Major (P1) | Hermes Agent dan Naufal Alif Adjani | Maulana Ahmad Bukhori | **Closed** | `fix/uat-bug-remediation` (062c193) |
| **BUG-43** | 2026-12-13 | POS / Pelanggan | Pilihan pelanggan hilang saat membuka Kasir POS (U-02) | Medium (P2) | Hermes Agent dan Naufal Alif Adjani | Maulana Ahmad Bukhori | **Closed** | `fix/uat-bug-remediation` (a13a29d) |
| **BUG-44** | 2026-12-13 | Pembayaran | Slug verify pada rute detail memicu HTTP 500 di PostgreSQL (U-03) | Medium (P2) | Hermes Agent dan Naufal Alif Adjani | Maulana Ahmad Bukhori | **Closed** | `fix/uat-bug-remediation` (88dfa40) |
| **BUG-45** | 2026-12-13 | Dashboard Admin | Tarif layanan satuan ditampilkan per kg (U-07) | Minor (P3) | Dimas Putra Anhar | Maulana Ahmad Bukhori | **Closed** | `fix/uat-bug-remediation` (c83f729, 3aaf226) |
| **BUG-46** | 2026-12-13 | Pelacakan publik | Status Belum Bayar bertentangan dengan bukti dalam verifikasi (U-04) | Medium (P2) | Hermes Agent dan Naufal Alif Adjani | Maulana Ahmad Bukhori | **Closed** | `fix/uat-bug-remediation` (9ff36f6) |
| **BUG-47** | 2026-12-13 | Laporan Admin | Rentang tanggal terbalik diubah tanpa pemberitahuan (U-05) | Medium (P2) | Dimas Putra Anhar, Hermes Agent dan Naufal Alif Adjani | Maulana Ahmad Bukhori | **Closed** | `fix/uat-bug-remediation` (03722b4) |
| **BUG-48** | 2026-12-13 | Riwayat Customer | Halaman latar ikut bergulir di belakang detail transaksi (U-11) | Minor (P3) | Yola Nur Aida | Maulana Ahmad Bukhori | **Closed** | `fix/uat-bug-remediation` (4e01b6b, d787a5f) |
| **BUG-49** | 2026-12-13 | Kasir POS | Tombol Kembali memulihkan form tersimpan dan berisiko membuat nota ganda (U-12) | Major (P1) | Syafrida Ade Aulia Hakim | Maulana Ahmad Bukhori | **Closed** | `fix/uat-bug-remediation` (ddc6773) |
| **BUG-50** | 2026-12-13 | Registrasi dan pelanggan | U-13, diagnosis nomor HP di form kasir (U13-03) dan pencegahan akun ganda | Medium (P2) | M Wildan Wibisono / QA | Maulana Ahmad Bukhori | **Closed** | `fix/uat-bug-remediation` (`2a07ed2`, E2E `c8d53c0`) |
| **BUG-51** | 2026-12-14 | Manajemen Pengguna & Pelanggan | Menghapus pelanggan tertaut akun login menyisakan akun `users` yatim; nonaktif/hapus akun belum mencabut sesi & token aktif | Major (P1) | Internal QA | Maulana Ahmad Bukhori | **Closed** | `feature/master-data-csv-import` |
| **BUG-52** | 2026-12-14 | Laporan Admin & Ekspor | Ekspor PDF/Excel/CSV tidak sinkron dengan perubahan filter live & belum mendukung parameter bulan historis (`month=YYYY-MM`) | Major (P1) | Internal QA | Maulana Ahmad Bukhori | **Closed** | `feature/master-data-csv-import` |
| **BUG-53** | 2026-12-14 | Verifikasi Pembayaran / UI | Placeholder pencarian pada `/admin/payments` dan `/staff/payments` terpotong karena kotak input terlalu sempit | Minor (P3) | Internal QA | Maulana Ahmad Bukhori | **Closed** | `feature/master-data-csv-import` |
| **BUG-54** | 2026-12-14 | UI Global / Validasi & Tooltip | Popup validasi hitam native browser (41 form & `reportValidity`), tooltip `title` native terpotong (63 elemen), dan duplikasi flash alert | Medium (P2) | Internal QA / Audit UI | Maulana Ahmad Bukhori | **Closed** | `feature/master-data-csv-import` |

---

## 4. Rincian Teknis & Rencana Tindakan Defect Aktif

---

### BUG-05: Alur Status Pengerjaan Cucian Melompati Tahap Operasional (Langsung `Diambil` Tanpa `Selesai`)
- **Status:** **Closed** *(Diperluas oleh temuan QA 2026-11-30 & diselesaikan pada cabang `fix/ui-auth-polish`)*
- **Tingkat Keparahan:** **Major (P1)**
- **Pelapor (Penemu):** Esha & Nayla Annora Nobel Widyonarko (Nora)
- **Penanggung Jawab (PIC):** Maulana Ahmad Bukhori *(diambil alih sesuai koordinasi 2026-11-30; sebelumnya Muh. Zaky Dawamul Busro)*
- **Cabang Git:** `fix/ui-auth-polish`
- **Gejala Masalah:**
  Transaksi yang berstatus `Diterima` atau `Diproses` (khususnya yang sudah lunas) dapat langsung diubah ke status `Diambil` tanpa melewati tahap `Selesai` terlebih dahulu — baik melalui tombol aksi header `"Tandai Diambil"`, dropdown `"Ubah Status"`, drawer daftar transaksi, maupun request PATCH langsung ke backend.
- **Langkah Reproduksi:**
  1. Login sebagai kasir/admin, buat transaksi baru dan lunasi langsung (atau buka nota lunas berstatus `Diterima` / `Diproses`).
  2. Pada [show.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/show.blade.php), header langsung memunculkan tombol `"Tandai Diambil"` dan dropdown `Ubah Status` mengizinkan memilih `4. Diambil`.
  3. Pada drawer daftar transaksi [index.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/index.blade.php), opsi `Diambil` juga dapat dipilih selama `remaining_amount == 0` meskipun status belum `Selesai`.
- **Akar Masalah Teknis:**
  1. Tombol aksi header [show.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/show.blade.php#L228-L242) hanya mengecek `! $isCancelled && ! $isPickedUp && $isPaidOff` tanpa syarat `$statusValue === 'Selesai'`.
  2. Dropdown `<select name="status">` di [show.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/show.blade.php#L1108-L1132) tidak menonaktifkan opsi `Diambil` ketika status saat ini bukan `Selesai`.
  3. Drawer daftar transaksi [index.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/index.blade.php#L153-L175) pada `canSelectStatus()` dan `canSubmitStatus()` hanya mengecek `remaining_amount > 0` tanpa syarat `selectedTrx.status === 'Selesai'`.
  4. Backend [TransactionController.php](file:///c:/laragon/www/cuci-in/app/Http/Controllers/Staff/TransactionController.php#L184-L189) langkah 5 hanya memeriksa `$current->isPaidOff()`, belum menolak transisi ke `TransactionStatus::Diambil` bila `$currentStatus !== TransactionStatus::Selesai`.
- **Rencana Tindakan:**
  1. Tambahkan guard backend di [TransactionController.php](file:///c:/laragon/www/cuci-in/app/Http/Controllers/Staff/TransactionController.php#L184-L190): tolak status `Diambil` jika `$currentStatus !== TransactionStatus::Selesai` dengan `ValidationException`.
  2. Perbarui kondisi tombol header & dropdown [show.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/show.blade.php) agar tombol `"Tandai Diambil"` dan opsi `Diambil` hanya aktif saat status saat ini sudah `Selesai` dan lunas.
  3. Sinkronkan guard Alpine.js `canSelectStatus()`, `canSubmitStatus()`, dan `advanceStatus()` di [index.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/index.blade.php).
  4. Tambahkan feature test di [TransactionStatusPickupPaymentProtectionTest.php](file:///c:/laragon/www/cuci-in/tests/Feature/TransactionStatusPickupPaymentProtectionTest.php) yang memastikan lompatan `Diterima`/`Diproses` -> `Diambil` ditolak (422 / validation error) meski sudah lunas.

---

### BUG-06: Pendaftaran Akun Pelanggan Meloloskan Nomor Telepon 4 Digit
- **Status:** **Closed** *(Tergabung di `develop` via PR #37 `d636377`)*
- **Tingkat Keparahan:** **Major (P1)**
- **Pelapor (Penemu):** Esha
- **Penanggung Jawab (PIC):** Muh. Zaky Dawamul Busro (Dawamul)
- **Cabang Git:** `fix/proxy-trust-and-auth-hardening`
- **Gejala Masalah:**
  Formulir registrasi customer publik (`/register`) menerima nomor telepon pendek seperti `0681` dan langsung membuat akun serta sesi masuk.
- **Langkah Reproduksi:**
  1. Akses form registrasi publik di `/register`.
  2. Isi Nama, Email valid, Password, dan pada nomor telepon isi `0681`.
  3. Klik tombol Daftar Akun. Sistem berhasil memproses pendaftaran.
- **Akar Masalah Teknis:**
  Aturan validasi di [RegisterRequest.php](file:///c:/laragon/www/cuci-in/app/Http/Requests/Auth/RegisterRequest.php#L28) dan [CustomerRequest.php](file:///c:/laragon/www/cuci-in/app/Http/Requests/CustomerRequest.php#L72-L80) hanya memuat `'phone' => ['required', 'string', 'max:20']` tanpa panjang minimal atau pola regex seluler.
- **Rencana Tindakan:**
  1. Pasang aturan regex nomor ponsel Indonesia di [RegisterRequest.php](file:///c:/laragon/www/cuci-in/app/Http/Requests/Auth/RegisterRequest.php):
     ```php
     'phone' => ['required', 'string', 'regex:/^(?:\+62|62|0)8[1-9][0-9]{7,11}$/'],
     ```
  2. Selaraskan validasi yang sama pada [CustomerRequest.php](file:///c:/laragon/www/cuci-in/app/Http/Requests/CustomerRequest.php).
  3. Tambahkan atribut HTML5 `minlength="10" maxlength="15" inputmode="tel"` di [register.blade.php](file:///c:/laragon/www/cuci-in/resources/views/auth/register.blade.php).
  4. Tambahkan feature test di [RegistrationTest.php](file:///c:/laragon/www/cuci-in/tests/Feature/Auth/RegistrationTest.php).

---

### BUG-07: Form Ubah Data Layanan Macet Akibat Step Mismatch HTML5
- **Status:** **Closed** *(Tergabung di `develop` via PR #36 `7b9a5dc`)*
- **Tingkat Keparahan:** **Major (P1)**
- **Pelapor (Penemu):** Gargarina Nanda Iswati (Ayin)
- **Penanggung Jawab (PIC):** Gargarina Nanda Iswati (Ayin)
- **Cabang Git:** `fix/service-modal-step-validation`
- **Gejala Masalah:**
  Pada modal Ubah Data Layanan di `/admin/services`, tombol "Simpan Perubahan" gagal submit dan memunculkan error validasi native browser: *"Please enter a valid value. The two nearest valid values are 25.6 and 26.1"*. Input nominal `10000` ditolak, sedangkan `10001` lolos.
- **Langkah Reproduksi:**
  1. Login sebagai Admin, buka `/admin/services`.
  2. Klik ikon/tombol Ubah pada salah satu layanan.
  3. Masukkan tarif Rp 10.000 atau order minimum 26.
  4. Klik tombol Simpan Perubahan. Browser memblokir submit form.
- **Akar Masalah Teknis:**
  Pada [services/index.blade.php](file:///c:/laragon/www/cuci-in/resources/views/services/index.blade.php#L813-L864):
  - Input tarif satuan menggunakan `min="1" step="100"`: kelipatan dimulai dari 1 (`1 + 100k`), sehingga angka bulat kelipatan 100 seperti `10000` dinyatakan invalid oleh browser (`stepMismatch: true`).
  - Input order minimum menggunakan `min="0.1" step="0.5"`: kelipatan dimulai dari 0.1 (`0.1 + 0.5k`), sehingga angka bulat genap/ganjil seperti `1, 2, 26` dinyatakan invalid.
- **Rencana Tindakan:**
  1. Ubah tarif satuan menjadi `min="0"` dan `step="1"` (atau `step="100"` dengan `min="0"`).
  2. Ubah minimum order menjadi `min="0.1"` dan `step="any"` atau `step="0.1"`.
  3. Pastikan state Alpine.js tombol submit `:disabled` aktif secara dinamis saat input berubah tanpa perlu menekan tombol Enter tambahan.

---

### BUG-08: Batas Minimum Order Diabaikan pada POS Kasir, Validasi Request, & Service Kalkulator
- **Status:** **Closed** *(Disetujui via `CR-03` Opsi B Minimum Charge; selesai pada `fix/m13-remaining-bugs-and-qa-sync` `c13eaae`)*
- **Tingkat Keparahan:** **Major (P1)**
- **Pelapor (Penemu):** Gargarina Nanda Iswati (Ayin)
- **Penanggung Jawab (PIC):** Muh. Zaky Dawamul Busro (Dawamul)
- **Cabang Git:** `fix/workflow-status-and-minimum-order`
- **Gejala Masalah:**
  - Layanan kiloan default pada [ServiceSeeder.php](file:///c:/laragon/www/cuci-in/database/seeders/ServiceSeeder.php) (`Cuci Kering`, `Cuci + Setrika`, `Cuci Express`) memiliki `minimum_order = 2.00` kg, namun pesanan dengan berat **1 kg** masih bisa dibuat di kasir POS tanpa ditolak ataupun dikenai tagihan minimum.
  - Contoh terverifikasi (update **2026-12-01**, laporan ulang penemu Gargarina): memilih `Cuci + Setrika` (`price = 10000`, `minimum_order = 2.00` kg) lalu menginput `1 kg` tetap meloloskan transaksi dengan subtotal **Rp 10.000** (bukan minimal 2 kg / Rp 20.000 maupun tertolak validasi). Demikian pula bila layanan diatur `minimum_order = 26 kg`, input `1 kg` tetap dihitung $1 \times \text{tarif}$.
- **Langkah Reproduksi:**
  1. Buka menu Transaksi Baru di kasir (`/staff/transactions/create`).
  2. Pilih layanan kiloan berbatas minimum order (contoh default seeder: `Cuci + Setrika` dengan `minimum_order = 2.00` kg, atau layanan lain dengan `minimum_order = 26` kg).
  3. Masukkan berat `1` kg pada input berat item, lalu periksa ringkasan subtotal dan simpan transaksi (`POST /staff/transactions`).
  4. Hasil aktual: transaksi lolos tersimpan dan subtotal tetap dihitung Rp 10.000 ($1 \times \text{Rp } 10.000$).
- **Akar Masalah Teknis:**
  1. **Backend Validation ([StoreTransactionRequest.php](file:///c:/laragon/www/cuci-in/app/Http/Requests/StoreTransactionRequest.php)):** Aturan `rules()` pada `items.*.weight` hanya memeriksa `['required', 'numeric', 'gt:0']` tanpa memvalidasi terhadap `$service->minimum_order`.
  2. **Backend Calculator ([TransactionCalculator.php](file:///c:/laragon/www/cuci-in/app/Services/TransactionCalculator.php)):** Metode `calculate()` langsung menghitung subtotal dari `$unitPrice * $weight` tanpa membaca kolom `$service->minimum_order`.
  3. **Frontend POS ([create.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/create.blade.php)):** Objek `servicesList` dan `servicesMap` sebenarnya sudah mengirim field `minimum_order` dari `$services` JSON ke Alpine.js, tetapi `selectServiceCard()`, `stepWeight()`, input berat, dan `getSubtotal()` belum pernah menggunakan `minimum_order`.
- **Keputusan Desain (Perlu Konfirmasi Sebelum Implementasi):**
  - **Opsi A (Validasi / Tolak Input):** Blokir input POS & tolak request di [StoreTransactionRequest.php](file:///c:/laragon/www/cuci-in/app/Http/Requests/StoreTransactionRequest.php) jika `weight < minimum_order` (tampilkan pesan validasi bahwa berat minimal layanan adalah `minimum_order` kg, atau set nilai awal input = `minimum_order`).
  - **Opsi B (Minimum Charge):** Tetap terima pesanan dengan berat fisik $< \text{minimum\_order}$, tetapi hitung kuantitas tagihan efektif `max($weight, $minimumOrder)` di [TransactionCalculator.php](file:///c:/laragon/www/cuci-in/app/Services/TransactionCalculator.php) dan POS (contoh: `1 kg` pada `Cuci + Setrika` min 2 kg ditagih `2 x Rp 10.000 = Rp 20.000` + label indikator minimum order).
- **Rencana Tindakan:**
  1. Konfirmasi dengan tim/PO pilihan **Opsi A (Tolak Input)** atau **Opsi B (Minimum Charge)**.
  2. Terapkan aturan yang dipilih secara konsisten pada frontend POS [create.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/create.blade.php), [StoreTransactionRequest.php](file:///c:/laragon/www/cuci-in/app/Http/Requests/StoreTransactionRequest.php) (bila Opsi A), dan [TransactionCalculator.php](file:///c:/laragon/www/cuci-in/app/Services/TransactionCalculator.php) (bila Opsi B, serta tampilkan keterangan minimum order pada item).
  3. Tambahkan test case regresi PHPUnit untuk `Cuci + Setrika` (`minimum_order = 2.00` kg) dengan input `weight = 1.0`.

---

### BUG-09: Input Kode Transaksi di Landing Page Hilang / Wajib Ketik Ulang di /lookup
- **Status:** **Closed** *(Tergabung di `develop`; input `welcome.blade.php` sudah menggunakan `name="code"`)*
- **Tingkat Keparahan:** **Medium (P2)**
- **Pelapor (Penemu):** Nayla Annora Nobel Widyonarko (Nora)
- **Penanggung Jawab (PIC):** Nayla Annora Nobel Widyonarko (Nora)
- **Cabang Git:** `fix/tracking-lookup-security`
- **Gejala Masalah:**
  Pengguna yang mengisi kode nota transaksi pada kotak pencarian cepat di Hero Section Landing Page (`/`), lalu mengklik tombol "Lacak Sekarang", diarahkan ke `/lookup` dengan input kosong. Transaksi tidak otomatis terlacak dan pengguna dipaksa mengetik ulang kode yang sama dari awal.
- **Langkah Reproduksi:**
  1. Buka landing page (`/`).
  2. Pada input Hero "Masukkan kode nota (contoh: TRX-20261024-0001)...", ketikkan kode nota valid.
  3. Klik tombol "Lacak Sekarang".
  4. Halaman berpindah ke `/lookup`, namun input kode nota kembali kosong dan data cucian belum ditampilkan.
- **Akar Masalah Teknis:**
  Inkonsistensi nama parameter input query GET antar-komponen:
  - Pada [welcome.blade.php](file:///c:/laragon/www/cuci-in/resources/views/welcome.blade.php#L166), form menggunakan `<input name="transaction_code">`. URL hasil submit adalah `/lookup?transaction_code=TRX-...`.
  - Pada [TransactionLookupController.php](file:///c:/laragon/www/cuci-in/app/Http/Controllers/TransactionLookupController.php#L21), controller hanya membaca `$request->input('code', '')`.
  - Akibatnya variabel `$code` bernilai string kosong `""`, blok pelacakan `$transaction` tidak dieksekusi, dan form [resources/views/lookup/_content.blade.php](file:///c:/laragon/www/cuci-in/resources/views/lookup/_content.blade.php#L16) merender `value=""`.
- **Rencana Tindakan:**
  1. Ganti atribut `name="transaction_code"` menjadi `name="code"` pada [welcome.blade.php](file:///c:/laragon/www/cuci-in/resources/views/welcome.blade.php).
  2. Tambahkan kompatibilitas mundur (*backward compatibility*) di [TransactionLookupController.php](file:///c:/laragon/www/cuci-in/app/Http/Controllers/TransactionLookupController.php):
     ```php
     $code = trim((string) ($request->input('code') ?? $request->input('transaction_code', '')));
     ```
  3. Buat skenario pengujian di `tests/Feature/TransactionLookupTest.php` untuk memastikan parameter `code` maupun `transaction_code` langsung mengeksekusi pencarian nota.

---

### BUG-10: Duplikasi Ikon Mata (Show/Hide Password) pada Input Sandi di Browser Edge/Chromium
- **Status:** **Closed** *(Tergabung di `develop`; reset `::-ms-reveal` dan `::-ms-clear` sudah aktif di `resources/css/app.css`)*
- **Tingkat Keparahan:** **Minor (P3)**
- **Pelapor (Penemu):** Nayla Annora Nobel Widyonarko (Nora)
- **Penanggung Jawab (PIC):** Nayla Annora Nobel Widyonarko (Nora)
- **Cabang Git:** `fix/password-reveal-edge` (atau digabung ke `fix/tracking-lookup-security`)
- **Gejala Masalah:**
  Saat pengguna mengetikkan kata sandi pada halaman login (`/login`) atau register (`/register`) menggunakan browser Microsoft Edge atau Chromium di Windows, muncul dua ikon mata sekaligus yang saling berdampingan di sisi kanan kolom input password.
- **Langkah Reproduksi:**
  1. Buka peramban Microsoft Edge di Windows.
  2. Buka halaman `/login` atau `/register`.
  3. Ketikkan beberapa karakter pada kolom input Password.
  4. Perhatikan sisi kanan input: muncul ikon mata bawaan browser (native reveal) di sebelah kiri ikon mata kustom Alpine.js/Lucide.
- **Akar Masalah Teknis:**
  Browser berbasis Chromium/Edge pada Windows secara otomatis menambahkan pseudo-elemen `::-ms-reveal` dan `::-ms-clear` ke dalam `<input type="password">`. Bersamaan dengan itu, antarmuka Blade [login.blade.php](file:///c:/laragon/www/cuci-in/resources/views/auth/login.blade.php#L82-L90) juga meletakkan tombol kustom `<x-lucide-eye>` di posisi `absolute right-0`, sehingga kedua tombol tampil ganda dan bertumpukan.
- **Rencana Tindakan:**
  1. Tambahkan CSS reset pada [resources/css/app.css](file:///c:/laragon/www/cuci-in/resources/css/app.css):
     ```css
     input[type="password"]::-ms-reveal,
     input[type="password"]::-ms-clear {
         display: none;
     }
     ```
  2. Pastikan pseudo-elemen tersebut disembunyikan di semua form autentikasi ([login.blade.php](file:///c:/laragon/www/cuci-in/resources/views/auth/login.blade.php), [register.blade.php](file:///c:/laragon/www/cuci-in/resources/views/auth/register.blade.php), [reset-password.blade.php](file:///c:/laragon/www/cuci-in/resources/views/auth/reset-password.blade.php)).

---

### BUG-11: Pembayaran Non-Tunai Kasir POS Otomatis Terverifikasi Sepihak Tanpa Opsi Approval
- **Status:** **Closed** *(Tergabung di `develop`; parameter `$isConfirmed` di `RecordPayment` & checkbox `is_confirmed` di POS sudah tersedia)*
- **Tingkat Keparahan:** **Medium (P2)**
- **Pelapor (Penemu):** Nayla Annora Nobel Widyonarko (Nora)
- **Penanggung Jawab (PIC):** Nayla Annora Nobel Widyonarko (Nora)
- **Cabang Git:** `fix/cashier-payment-verification-flow`
- **Gejala Masalah:**
  Saat kasir mencatat pembayaran non-tunai (Transfer Bank / QRIS) pada menu Kasir POS (`/transactions/create`) dan mengunggah foto struk/bukti, pembayaran tersebut secara sepihak langsung berstatus `Terverifikasi`. Akibatnya, antrean verifikasi di `/admin/payments` selalu kosong (0 data pending), dan tombol aksi persetujuan ("Setujui Pembayaran" / "Tolak Bukti") tidak pernah muncul di panel kasir, bertentangan dengan panduan skenario uji QA/UAT.
- **Langkah Reproduksi:**
  1. Login sebagai kasir/admin, buka menu Transaksi Baru di Kasir POS.
  2. Input data cucian, pilih metode bayar QRIS atau Transfer Bank, dan unggah foto bukti transfer.
  3. Simpan transaksi, lalu buka menu Verifikasi Pembayaran (`/admin/payments`).
  4. Tab "Menunggu" kosong, data langsung masuk ke tab "Terverifikasi". Saat modal detail dibuka, tombol "Setujui" dan "Tolak" disembunyikan.
- **Akar Masalah Teknis:**
  1. Pada backend service [RecordPayment.php](file:///c:/laragon/www/cuci-in/app/Services/RecordPayment.php#L73), sistem secara permanen menetapkan `$verificationStatus = 'Terverifikasi'` untuk setiap transaksi non-tunai kasir.
  2. Form checkout POS [create.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/create.blade.php) tidak menyediakan opsi checkbox verifikasi (berbeda dengan form pelunasan di detail nota yang memiliki opsi uncheck untuk verifikasi mutasi oleh Owner).
  3. Di sisi antarmuka [payments/index.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/payments/index.blade.php#L329), tombol persetujuan hanya dirender jika `is_pending === true`.
- **Rencana Tindakan:**
  1. Sediakan opsi/kendali pada checkout POS atau sesuaikan [RecordPayment.php](file:///c:/laragon/www/cuci-in/app/Services/RecordPayment.php) agar jika kasir membutuhkan verifikasi mutasi oleh Admin/Owner (atau saat mode uji approval), pembayaran masuk sebagai `'Menunggu Verifikasi'`.
  2. Pastikan transaksi berstatus `'Menunggu Verifikasi'` muncul di tab "Menunggu" `/admin/payments` dan menampilkan tombol aksi "Setujui Pembayaran" serta "Tolak Bukti".
  3. Tulis skenario pengujian di `tests/Feature/CashierPaymentVerificationTest.php`.

---

### BUG-12: Tarif & Layanan pada Kalkulator Landing Page Hardcoded Statis (Tidak Sinkron Database)
- **Status:** **Closed** *(Selesai pada `fix/m13-remaining-bugs-and-qa-sync` `b2781fd` & `7e6e768`)*
- **Tingkat Keparahan:** **Medium (P2)**
- **Pelapor (Penemu):** Nayla Annora Nobel Widyonarko (Nora)
- **Penanggung Jawab (PIC):** Esha
- **Cabang Git:** `fix/landing-calculator-pricing-sync`
- **Gejala Masalah:**
  Pilihan paket dan tarif pada Kalkulator Estimasi Biaya Laundry di Hero Section Landing Page (`#estimasi`) tidak terhubung ke basis data. Tarif yang tampil adalah data statis (Reguler Rp 6.000/kg, Express Rp 10.000/kg, Super Express Rp 15.000/kg, Setrika Rp 4.000/kg). Jika Admin memperbarui harga di master data `/admin/services`, angka kalkulator di depan tidak pernah berubah, berpotensi menimbulkan keluhan selisih tarif (*misleading pricing*) bagi calon pelanggan.
- **Langkah Reproduksi:**
  1. Buka landing page (`/`) lalu scroll ke bagian Kalkulator Estimasi (`#estimasi`).
  2. Perhatikan tarif per kg pada setiap kartu paket (misal Cuci Kering Setrika tertulis Rp 6.000/kg).
  3. Buka master layanan `/admin/services` sebagai Admin: tarif riil di database berbeda (misal Rp 10.001/kg).
  4. Ubah harga layanan di Admin: kalkulator landing page tidak berubah karena tidak memuat data dinamis dari model `Service`.
- **Akar Masalah Teknis:**
  Rute `/` di [routes/web.php](file:///c:/laragon/www/cuci-in/routes/web.php#L31) langsung merender view `welcome.blade.php` tanpa me-load data model `Service::where('is_active', true)->get()`. Di sisi tampilan [welcome.blade.php](file:///c:/laragon/www/cuci-in/resources/views/welcome.blade.php#L225-L260), array objek layanan didefinisikan secara hardcoded pada `x-data`.
- **Rencana Tindakan:**
  1. Pada [routes/web.php](file:///c:/laragon/www/cuci-in/routes/web.php#L31), lewatkan koleksi layanan aktif ke view:
     ```php
     $services = Service::where('is_active', true)->orderBy('unit_price')->get();
     return view('welcome', compact('services'));
     ```
  2. Pada [welcome.blade.php](file:///c:/laragon/www/cuci-in/resources/views/welcome.blade.php), inisialisasi properti Alpine.js `services` secara dinamis menggunakan `@json($services)`.
  3. Terapkan perhitungan batas bawah order minimum:
     ```javascript
     const billable = Math.max(this.weight, this.current.minimum_order || 0);
     this.total = Math.round(billable * this.current.unit_price);
     ```
  4. Buat feature test di `tests/Feature/LandingPageTest.php` untuk memastikan layanan dinamis dari database ter-render pada kalkulator.

---

### BUG-14: Menu "Fitur Layanan" di Landing Page Tidak Menuju ke Mana-mana (`#fitur` Hilang)
- **Status:** **Closed** *(Tergabung di `develop`; `id="fitur"` sudah terpasang pada `<section id="fitur">` di `welcome.blade.php` L236)*
- **Tingkat Keparahan:** **Medium (P2)**
- **Pelapor (Penemu):** Nayla Annora Nobel Widyonarko (Nora)
- **Penanggung Jawab (PIC):** Nayla Annora Nobel Widyonarko (Nora)
- **Cabang Git:** `fix/landing-fitur-and-pos-unit`
- **Gejala Masalah:**
  Ketika pengguna mengklik tautan menu `"Fitur Layanan"` di navigasi desktop, menu mobile, maupun footer pada halaman landing page (`/`), halaman tidak menggulir atau berpindah ke bagian mana pun.
- **Langkah Reproduksi:**
  1. Buka landing page (`/`).
  2. Klik tautan `"Fitur Layanan"` pada navbar atas, menu hamburger mobile, atau footer kolom Jelajahi.
  3. URL berubah menjadi `/#fitur`, tetapi posisi halaman diam karena target anchor tidak ditemukan.
- **Akar Masalah Teknis:**
  Pada [welcome.blade.php](file:///c:/laragon/www/cuci-in/resources/views/welcome.blade.php#L32) (navbar desktop), [L104](file:///c:/laragon/www/cuci-in/resources/views/welcome.blade.php#L104) (menu mobile), dan [L581](file:///c:/laragon/www/cuci-in/resources/views/welcome.blade.php#L581) (footer), seluruh link menggunakan `href="#fitur"`. Namun tidak ada satupun elemen `<section id="fitur">` di dalam `welcome.blade.php` (section yang memiliki `id` hanya `#estimasi`, `#keunggulan`, dan `#alur`).
- **Rencana Tindakan:**
  1. Tambahkan section katalog/fitur layanan dengan `id="fitur"` (atau pasangkan `id="fitur"` pada section target yang sesuai beserta `scroll-mt-20` agar tidak tertutup sticky header) di [welcome.blade.php](file:///c:/laragon/www/cuci-in/resources/views/welcome.blade.php).
  2. Pastikan ketiga tautan (`desktop`, `mobile`, `footer`) mengarah ke anchor yang benar-benar ada di DOM.
  3. Verifikasi via browser test / feature test bahwa atribut `id="fitur"` ter-render di `/`.

---

### BUG-15: Grafik Pemasukan 7 Hari di Dashboard Admin Error
- **Status:** **Closed** *(Diselesaikan pada cabang `fix/ui-auth-polish`)*
- **Tingkat Keparahan:** **Major (P1)**
- **Pelapor (Penemu):** Nayla Annora Nobel Widyonarko (Nora)
- **Penanggung Jawab (PIC):** Maulana Ahmad Bukhori
- **Cabang Git:** `fix/ui-auth-polish`
- **Gejala Masalah:**
  Grafik area `"Pemasukan 7 Hari Terakhir"` pada halaman Dashboard Admin (`/admin/dashboard`) mengalami error runtime JavaScript/Alpine dan gangguan render SVG (crosshair/titik aktif gagal muncul saat hover, error di console browser, serta garis kurva dapat menghilang pada kondisi pemasukan datar/nol).
- **Langkah Reproduksi:**
  1. Login sebagai Administrator dan buka `/admin/dashboard`.
  2. Amati kartu `"Pemasukan 7 Hari Terakhir"`, buka DevTools Console, lalu arahkan kursor (*hover*) atau klik titik hari pada grafik.
  3. Terjadi error Alpine.js pada elemen SVG dan interaksi garis crosshair/titik aktif gagal bekerja.
- **Akar Masalah Teknis:**
  1. Pada [admin/dashboard.blade.php](file:///c:/laragon/www/cuci-in/resources/views/admin/dashboard.blade.php#L377-L408), terdapat dua tag `<template x-if="activeIdx !== null">` di dalam elemen `<svg>`. Sesuai spesifikasi HTML5, `<template>` di dalam namespace SVG diperlakukan sebagai `SVGElement` biasa (bukan `HTMLTemplateElement`), sehingga `el.content` bernilai `undefined` dan anak-anaknya (`<line :x1="points[activeIdx].x">` serta `<circle :cx="points[activeIdx].x" :cy="points[activeIdx].y">`) menjadi node DOM aktif. Saat load (`activeIdx === null`), Alpine langsung mengevaluasi `points[null].x` (melempar `TypeError: Cannot read properties of undefined (reading 'x')`), dan saat hover `x-if` melempar `Cannot read properties of undefined (reading 'cloneNode')`.
  2. Pada cabang `develop`, `<path>` kurva memakai `stroke="url(#revenueLineGrad)"` dan `filter="url(#areaGlow)"` dengan default `objectBoundingBox`; ketika seluruh 7 hari memiliki nominal datar/Rp 0 (tinggi bounding box = 0), browser menyembunyikan garis tersebut sepenuhnya. Selain itu `preserveAspectRatio="none"` mendistorsi bentuk `<circle>` dan `<text>`.
- **Rencana Tindakan:**
  1. Hapus seluruh `<template x-if>` dari dalam `<svg>` pada [admin/dashboard.blade.php](file:///c:/laragon/www/cuci-in/resources/views/admin/dashboard.blade.php), ganti dengan elemen `<line>` dan `<circle>` langsung memakai `x-show="activeIdx !== null"` serta binding aman optional chaining (`:x1="points[activeIdx]?.x ?? 0"`, `:cx="points[activeIdx]?.x ?? 0"`, `:cy="points[activeIdx]?.y ?? 0"`).
  2. Gunakan `stroke` solid (atau `gradientUnits="userSpaceOnUse"`) tanpa filter `objectBoundingBox` yang rentan pada garis datar, serta pastikan tidak ada teks terdistorsi di dalam `<svg preserveAspectRatio="none">`.
  3. Verifikasi di browser nyata tanpa console error (baik saat semua hari Rp 0 maupun berisi data) dan pertahankan kelulusan [AdminDashboardTest.php](file:///c:/laragon/www/cuci-in/tests/Feature/AdminDashboardTest.php).

---

### BUG-16: Bukti Pembayaran Masih Berstatus "Menunggu Verifikasi" Padahal Nota Sudah Lunas
- **Status:** **Closed** *(Diselesaikan pada cabang `fix/ui-auth-polish` + migrasi rekonsiliasi data)*
- **Tingkat Keparahan:** **Major (P1)**
- **Pelapor (Penemu):** Nayla Annora Nobel Widyonarko (Nora)
- **Penanggung Jawab (PIC):** Maulana Ahmad Bukhori
- **Cabang Git:** `fix/ui-auth-polish`
- **Gejala Masalah:**
  Terdapat catatan bukti pembayaran non-tunai (Transfer/QRIS) yang masih berstatus `"Menunggu Verifikasi"` di panel `/admin/payments` (tab Menunggu) dan pada riwayat pembayaran detail transaksi, meskipun nota transaksi terkait sudah berstatus `Lunas` (`remaining_amount = 0`).
- **Langkah Reproduksi:**
  1. Buat transaksi belum lunas, lalu unggah bukti Transfer/QRIS (melalui `/lookup`, portal customer, atau POS dengan checkbox konfirmasi tidak dicentang) sehingga tercatat pembayaran berstatus `Menunggu Verifikasi`.
  2. Sebelum bukti tersebut diputuskan, kasir melunasi nota menggunakan metode lain (misal Tunai via modal `Catat Pembayaran`) atau menyetujui bukti lain hingga sisa tagihan menjadi Rp 0 (`Lunas`).
  3. Buka `/admin/payments` tab `Menunggu` atau riwayat pembayaran pada detail nota: bukti sebelumnya tetap menggantung berstatus `Menunggu Verifikasi`.
- **Akar Masalah Teknis:**
  1. Pada [RecordPayment.php](file:///c:/laragon/www/cuci-in/app/Services/RecordPayment.php#L64-L99), pelunasan transaksi hanya mengecek `$lockedTransaction->remaining_amount` dan tidak menangani bukti `Menunggu Verifikasi` yang masih terbuka ketika sisa tagihan transaksi sudah menjadi `0` (lunas).
  2. Pada [VerifyPayment.php](file:///c:/laragon/www/cuci-in/app/Services/VerifyPayment.php#L50-L78), penyetujuan satu bukti yang melunasi nota juga tidak otomatis membatalkan/menolak bukti `Menunggu Verifikasi` lain yang sudah usang pada transaksi yang sama.
  3. *(Temuan terkait saat inspeksi)*: Pada modal `Catat Pembayaran` di [show.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/show.blade.php#L826-L882), terdapat duplikasi blok checkbox `name="is_confirmed"`, duplikasi pratinjau foto bukti, dan tag penutup `</div>` berlebih di luar wadah `x-show="method === 'Transfer' || method === 'QRIS'"`.
- **Rencana Tindakan:**
  1. Pada [RecordPayment.php](file:///c:/laragon/www/cuci-in/app/Services/RecordPayment.php) dan [VerifyPayment.php](file:///c:/laragon/www/cuci-in/app/Services/VerifyPayment.php), setelah pembayaran sah membuat `remaining_amount <= 0`, tandai otomatis seluruh bukti `Menunggu Verifikasi` tersisa pada transaksi tersebut sebagai `'Ditolak'` dengan catatan audit otomatis (misal `"Ditutup otomatis karena nota telah dilunasi melalui pembayaran lain."`) beserta `verified_by` & `verified_at` (atau blokir pencatatan pelunasan ganda tanpa konfirmasi).
  2. Bersihkan duplikasi blok `is_confirmed`, pratinjau gambar, dan tag `</div>` berlebih pada [show.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/show.blade.php#L826-L882).
  3. Tulis feature test di [CashierPaymentVerificationTest.php](file:///c:/laragon/www/cuci-in/tests/Feature/CashierPaymentVerificationTest.php) dan [RecordPaymentTest.php](file:///c:/laragon/www/cuci-in/tests/Feature/RecordPaymentTest.php) yang memastikan tidak ada bukti `Menunggu Verifikasi` tersisa setelah nota lunas, serta jalankan migrasi rekonsiliasi [2026_12_01_074500_close_stale_pending_payments_on_paid_transactions.php](file:///c:/laragon/www/cuci-in/database/migrations/2026_12_01_074500_close_stale_pending_payments_on_paid_transactions.php).

---

### BUG-17: Perhitungan & Format Desimal Berat (`Kg`) di POS dan Transaksi Tidak Konsisten
- **Status:** **Closed** *(Diselesaikan pada cabang `fix/ui-auth-polish`)*
- **Tingkat Keparahan:** **Major (P1)**
- **Pelapor (Penemu):** Nayla Annora Nobel Widyonarko (Nora)
- **Penanggung Jawab (PIC):** Maulana Ahmad Bukhori
- **Cabang Git:** `fix/ui-auth-polish`
- **Gejala Masalah:**
  Input berat desimal pada kasir POS (misalnya `2,55` kg atau `2,5` kg) ditampilkan secara berbeda-beda di berbagai tempat: input menggunakan koma (`2,55`), badge kartu layanan membulatkan 1 desimal dengan titik (`2.6 kg`), ringkasan POS menampilkan 2 desimal bertitik (`2.55`), daftar transaksi membulatkan 1 desimal berkoma (`2,6 kg`), item drawer & lookup menampilkan float bertitik tanpa nol belakang (`2.5 kg` / `2.55 kg`), sementara detail nota dan struk thermal menampilkan 2 desimal berkoma (`2,55 kg`).
- **Langkah Reproduksi:**
  1. Buka Kasir POS (`/staff/transactions/create` atau `/admin/transactions/create`), pilih layanan kiloan, dan ketik berat `2.55` (atau `2,55`).
  2. Bandingkan angka pada kartu layanan kiri (tampil `2.6 kg`), input stepper tengah (`2,55`), dan ringkasan bawah (`2.55`).
  3. Simpan transaksi, lalu bandingkan tampilan berat pada daftar transaksi (`/staff/transactions` tampil `2,6 kg`), drawer detail item (`2.55 kg`), halaman detail (`/staff/transactions/{id}` tampil `2,55 kg`), dan halaman `/lookup` (`2.55 kg`).
- **Akar Masalah Teknis:**
  Tidak ada standar helper pemformatan berat (presisi 2 desimal dan pemisah desimal lokal Indonesia `,`) lintas front-end dan Blade:
  1. Badge kartu layanan [create.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/create.blade.php#L232) memakai `.toFixed(1)` (membulatkan `2.55` -> `2.6` dengan titik).
  2. Ringkasan POS [create.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/create.blade.php#L502) & `stepWeight()` ([L1124](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/create.blade.php#L1124)) memakai `.toFixed(2)` bertitik.
  3. Daftar transaksi [index.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/index.blade.php#L50), [L717](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/index.blade.php#L717), dan [L898](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/index.blade.php#L898) memakai `number_format($totalWeight, 1, ',', '.')` (membulatkan `2.55` -> `2,6`), sementara payload item drawer ([L62](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/index.blade.php#L62), [L1485](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/index.blade.php#L1485)) memakai `(float) $d->weight`.
  4. Pelacakan publik [lookup/_content.blade.php](file:///c:/laragon/www/cuci-in/resources/views/lookup/_content.blade.php#L319) dan [L356](file:///c:/laragon/www/cuci-in/resources/views/lookup/_content.blade.php#L356) memakai `(float) $detail->weight` bertitik dan selalu menempelkan label `kg`.
- **Rencana Tindakan:**
  1. Standarkan presisi tampilan berat/kuantitas hingga **2 desimal** (selaras dengan kolom DB `decimal(8,2)` dan [TransactionCalculator.php](file:///c:/laragon/www/cuci-in/app/Services/TransactionCalculator.php#L84)) serta pemisah desimal lokal Indonesia (`Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })` di Alpine.js dan `number_format(..., 2, ',', '.')` di Blade — tanpa pembulatan paksa ke 1 desimal).
  2. Perbarui badge kartu layanan dan ringkasan pada [create.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/create.blade.php), daftar & drawer pada [index.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/index.blade.php), serta rincian layanan pada [lookup/_content.blade.php](file:///c:/laragon/www/cuci-in/resources/views/lookup/_content.blade.php) agar konsisten dengan [show.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/show.blade.php) dan [print.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/print.blade.php).
  3. Pastikan kalkulasi subtotal JS di `create.blade.php` menggunakan pembulatan presisi yang identik dengan [TransactionCalculator.php](file:///c:/laragon/www/cuci-in/app/Services/TransactionCalculator.php) (`2.55` tidak pernah dibulatkan ke `2.6` atau `2.5`) dan tambahkan regression test di [StoreTransactionTest.php](file:///c:/laragon/www/cuci-in/tests/Feature/StoreTransactionTest.php), [StaffTransactionPageTest.php](file:///c:/laragon/www/cuci-in/tests/Feature/StaffTransactionPageTest.php), dan [ReportExportTest.php](file:///c:/laragon/www/cuci-in/tests/Feature/ReportExportTest.php).

---

### BUG-18: Pengaduan untuk Guest / Non-Customer Menampilkan Tombol di `/lookup` dan Mengembalikan HTTP 403
- **Status:** **Closed** *(Diselesaikan pada cabang `fix/lookup-complaint-button-access`)*
- **Tingkat Keparahan:** **Medium (P2)**
- **Pelapor (Penemu):** Nayla Annora Nobel Widyonarko (Nora)
- **Penanggung Jawab (PIC):** Daysyani Sophi Masayu
- **Cabang Git:** `fix/lookup-complaint-button-access`
- **Gejala Masalah:**
  Fitur pengaduan ditetapkan khusus untuk pelanggan yang sudah login (`role:customer` dengan profil `Customer` tertaut). Namun pada halaman pelacakan publik `/lookup`, tombol `"Ajukan Pengaduan"` tetap tampil bagi guest maupun akun non-customer (admin/staff), dan akses dari akun non-customer atau customer yang belum melengkapi profil menghasilkan halaman error mentah `HTTP 403 Forbidden`.
- **Langkah Reproduksi:**
  1. Buka `/lookup` dan cari kode nota valid (dalam keadaan guest, login sebagai staff/admin, atau login sebagai customer Google OAuth yang belum melengkapi nomor HP).
  2. Klik tombol `"Ajukan Pengaduan"` di bagian bawah hasil pelacakan.
  3. Pengguna non-customer atau customer tanpa profil `Customer` langsung mendapati respon `403 Forbidden` (sementara guest diarahkan ke endpoint internal `/customer/complaints/create` tanpa penjelasan bahwa fitur ini khusus pelanggan login).
- **Akar Masalah Teknis:**
  1. Di cabang `develop`, [lookup/_content.blade.php](file:///c:/laragon/www/cuci-in/resources/views/lookup/_content.blade.php#L656-L665) merender tombol `Ajukan Pengaduan` secara terbuka hanya dengan `@if (Route::has('customer.complaints.create'))` tanpa mengecek status login dan peran pengguna.
  2. Di cabang lokal (`fix/ui-auth-polish`), kondisi `$canCustomerSubmitComplaint` ([lookup/_content.blade.php](file:///c:/laragon/www/cuci-in/resources/views/lookup/_content.blade.php#L178-L180)) masih bernilai `true` untuk guest, admin, dan staff.
  3. Rute `/customer/complaints/create` ([routes/web.php](file:///c:/laragon/www/cuci-in/routes/web.php#L326-L348)) dilindungi middleware `role:customer` dan [ComplaintPolicy::create](file:///c:/laragon/www/cuci-in/app/Policies/ComplaintPolicy.php#L40-L43) (`$user->role === 'customer' && $user->customer !== null`), sehingga memicu 403 bila diakses selain customer yang valid.
- **Rencana Tindakan:**
  1. Pada [lookup/_content.blade.php](file:///c:/laragon/www/cuci-in/resources/views/lookup/_content.blade.php), tampilkan tombol langsung `"Ajukan Pengaduan"` **hanya** untuk pengguna terautentikasi dengan `role === 'customer'` dan profil `$user->customer !== null` (serta nota tidak dibatalkan).
  2. Untuk guest yang belum login, sembunyikan tombol langsung ke `/customer/complaints/create` atau tampilkan tautan eksplisit `"Masuk untuk Ajukan Pengaduan"` ke `route('login')`; untuk admin/staff, sembunyikan tombol tersebut.
  3. Untuk customer login yang belum melengkapi profil (`$user->customer === null`), arahkan ke `route('auth.google.complete-profile')` dengan pesan informatif alih-alih 403.
  4. Tambahkan feature test di [TransactionLookupTest.php](file:///c:/laragon/www/cuci-in/tests/Feature/TransactionLookupTest.php) untuk memverifikasi visibilitas tombol pada role guest, customer, admin, dan staff.

---

### BUG-19: Tombol "Tanya Kasir" di `/lookup` Belum Memiliki Nomor WhatsApp Tujuan
- **Status:** **Closed** *(Tergabung di `develop` via PR #39 `00f99b5` / `fix/bug-27-lookup-whatsapp`)*
- **Tingkat Keparahan:** **Medium (P2)**
- **Pelapor (Penemu):** Nayla Annora Nobel Widyonarko (Nora)
- **Penanggung Jawab (PIC):** Muh. Zaky Dawamul Busro (Dawamul)
- **Cabang Git:** `fix/bug-27-lookup-whatsapp`
- **Gejala Masalah:**
  Saat pelanggan mengklik tombol `"Tanya Kasir"` pada halaman pelacakan nota (`/lookup`), WhatsApp terbuka tanpa nomor tujuan (meminta pengguna memilih kontak sendiri) karena URL hanya berisi `https://wa.me/?text=...`.
- **Langkah Reproduksi:**
  1. Buka `/lookup` dan cari kode transaksi valid.
  2. Gulir ke kartu bantuan bagian bawah dan klik tombol `"Tanya Kasir"`.
  3. Browser membuka `https://wa.me/?text=Halo%20Kasir%20CUCI.IN...` tanpa nomor WhatsApp outlet.
- **Akar Masalah Teknis:**
  Pada [lookup/_content.blade.php](file:///c:/laragon/www/cuci-in/resources/views/lookup/_content.blade.php), atribut `:href` sebelumnya ditulis langsung `'https://wa.me/?text=' . rawurlencode(...)` tanpa menyisipkan nomor WhatsApp outlet dari konfigurasi aplikasi.
- **Implementasi & Verifikasi:**
  1. Konfigurasi `OUTLET_WHATSAPP_NUMBER` ditambahkan di [.env.example](file:///c:/laragon/www/cuci-in/.env.example) dan `outlet_whatsapp` di [config/app.php](file:///c:/laragon/www/cuci-in/config/app.php) (default `6282140800577`).
  2. Tombol `"Tanya Kasir"` di [lookup/_content.blade.php](file:///c:/laragon/www/cuci-in/resources/views/lookup/_content.blade.php) menormalisasi awalan `620`/`0`/`8` menjadi `62...` dan membentuk tautan `https://wa.me/{nomor}?text=...`.
  3. Terverifikasi oleh `test_lookup_tanya_kasir_button_uses_configured_outlet_whatsapp_number()` pada [TransactionLookupTest.php](file:///c:/laragon/www/cuci-in/tests/Feature/TransactionLookupTest.php). *(Catatan: nomor kontak statis pada header cetak thermal [print.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/print.blade.php) terpisah dari perbaikan `/lookup` ini).*

---

### BUG-20: Zona Waktu Jam di Nota & Transaksi Masih Menggunakan UTC (Belum UTC+7 / WIB)
- **Status:** **Closed** *(Tergabung di `develop` via PR #42 `f096302` / `fix/bug-28-app-timezone-wib`)*
- **Tingkat Keparahan:** **Medium (P2)**
- **Pelapor (Penemu):** Nayla Annora Nobel Widyonarko (Nora)
- **Penanggung Jawab (PIC):** Muh. Zaky Dawamul Busro (Dawamul)
- **Cabang Git:** `fix/bug-28-app-timezone-wib`
- **Gejala Masalah:**
  Jam transaksi dan estimasi selesai yang tercetak pada struk nota thermal, detail transaksi, daftar transaksi, riwayat pembayaran, serta halaman pelacakan `/lookup` lebih lambat 7 jam dari waktu Indonesia Barat (WIB / UTC+7). Pada `/lookup`, tampilan bahkan menuliskan akhiran `"WIB"` padahal jam yang ditampilkan masih `UTC`.
- **Langkah Reproduksi:**
  1. Buat transaksi baru pada pukul 22:40 WIB.
  2. Buka halaman Cetak Nota Thermal (`/staff/transactions/{id}/print`) atau `/lookup`.
  3. Kolom `Tanggal` dan `Estimasi Selesai` menampilkan jam `15:40` (UTC), selisih -7 jam dari waktu lokal WIB.
- **Akar Masalah Teknis:**
  Pada [config/app.php](file:///c:/laragon/www/cuci-in/config/app.php#L68), nilai `'timezone'` masih hardcoded `'UTC'` (tidak membaca `env('APP_TIMEZONE', 'Asia/Jakarta')`), dan [.env.example](file:///c:/laragon/www/cuci-in/.env.example) belum menetapkan `APP_TIMEZONE=Asia/Jakarta`. Dampaknya juga menjalar ke `today()` pada [DashboardController.php](file:///c:/laragon/www/cuci-in/app/Http/Controllers/DashboardController.php#L27) dan [L346](file:///c:/laragon/www/cuci-in/app/Http/Controllers/DashboardController.php#L346) sehingga pergantian hari rekap kas/grafik terjadi pukul 07:00 WIB alih-alih 00:00 WIB.
- **Rencana Tindakan:**
  1. Ubah `'timezone' => env('APP_TIMEZONE', 'Asia/Jakarta')` di [config/app.php](file:///c:/laragon/www/cuci-in/config/app.php#L68) dan tambahkan `APP_TIMEZONE=Asia/Jakarta` di [.env.example](file:///c:/laragon/www/cuci-in/.env.example) (serta pastikan `.env` produksi EC2 menyetel `APP_TIMEZONE=Asia/Jakarta` dan menjalankan `php artisan config:clear`).
  2. Pastikan format tampilan jam pada [print.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/print.blade.php#L479), [show.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/show.blade.php#L195), dan [lookup/_content.blade.php](file:///c:/laragon/www/cuci-in/resources/views/lookup/_content.blade.php#L230) merender zona waktu `Asia/Jakarta` dengan label `WIB` yang akurat.
  3. Tambahkan test verifikasi `config('app.timezone') === 'Asia/Jakarta'` dan format jam WIB pada nota cetak.

---

### BUG-21: Label Satuan Ringkasan POS Hardcoded `'unit'` Alih-alih `'kg'` / Satuan Layanan
- **Status:** **Closed** *(Tergabung di `develop` via PR #46 `0420549` / `a54faf6` oleh Nora)*
- **Tingkat Keparahan:** **Minor (P3)**
- **Pelapor (Penemu):** Nayla Annora Nobel Widyonarko (Nora)
- **Penanggung Jawab (PIC):** Nayla Annora Nobel Widyonarko (Nora)
- **Cabang Git:** `fix/landing-fitur-and-pos-unit`
- **Gejala Masalah:**
  Pada panel ringkasan kalkulasi di halaman Kasir POS (`/staff/transactions/create` & `/admin/transactions/create`), baris `Total Berat / Kuantitas` selalu menampilkan akhiran `'unit'` (contoh: `3.00 unit`) meskipun seluruh layanan yang dipilih di keranjang bersatuan kilogram (`kg`).
- **Langkah Reproduksi:**
  1. Buka halaman Transaksi Baru (Kasir POS).
  2. Pilih layanan kiloan (misal berat `3.00` kg).
  3. Lihat kartu ringkasan tagihan di kanan: tertulis `Total Berat / Kuantitas: 3.00 unit`, padahal seharusnya `3,00 kg`.
- **Akar Masalah Teknis:**
  Pada [create.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/create.blade.php#L502), teks ringkasan di-hardcode:
  ```html
  <span class="font-mono font-bold tabular-nums text-slate-900" x-text="getTotalWeight().toFixed(2) + ' unit'">0.00 unit</span>
  ```
  Teks tersebut tidak mengecek satuan (`service.unit`) item yang ada di keranjang (`kg`, `pcs`, `m²`).
- **Rencana Tindakan:**
  1. Tambahkan helper Alpine.js di [create.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/create.blade.php) untuk menampilkan satuan aktual layanan: jika semua item bersatuan sama tampilkan satuannya (misal `3,00 kg` atau `2 pcs`), dan jika keranjang mencampur beberapa satuan tampilkan rincian per satuan (misal `3,00 kg + 2 pcs`).
  2. Perbarui fallback teks awal dari `0.00 unit` menjadi `0,00 kg`.
  3. Verifikasi di tampilan POS untuk skenario 1 layanan kiloan, 1 layanan satuan (`pcs`), dan kombinasi multi-satuan.

---

### BUG-29: Nota `Dibatalkan` Tetap Berstatus Bayar `Lunas` & Masuk Total Belanja / Laporan
- **Status:** **Closed** *(Diselesaikan pada cabang `fix/seo-and-bug-notes`)*
- **Tingkat Keparahan:** **Major (P1)**
- **Pelapor (Penemu):** Pengujian QA `2026-12-03` (`BUG-NOTES.md`)
- **Penanggung Jawab (PIC):** Maulana Ahmad Bukhori
- **Cabang Git:** `fix/seo-and-bug-notes`
- **Gejala Masalah:**
  Nota berstatus `Dibatalkan` (contoh kasus `TRX-0032` senilai Rp1.000) tetap menampilkan status pembayaran `Lunas`, masuk ke `Total Belanja` pelanggan, dan pembayaran yang sudah tercatat ikut terhitung ke penerimaan/omzet laporan keuangan serta dashboard.
- **Akar Masalah Teknis:**
  1. [Transaction.php](file:///c:/laragon/www/cuci-in/app/Models/Transaction.php) (`getPaymentStatusAttribute()` dan `getRemainingAmountAttribute()`), [TransactionLookupController.php](file:///c:/laragon/www/cuci-in/app/Http/Controllers/TransactionLookupController.php), serta beberapa view pelanggan tidak memeriksa status `Dibatalkan`.
  2. [Staff\CustomerController.php](file:///c:/laragon/www/cuci-in/app/Http/Controllers/Staff/CustomerController.php) menjumlahkan `$c->transactions->sum('total_amount')` tanpa mengecualikan status `Dibatalkan`.
  3. [ValidPayments.php](file:///c:/laragon/www/cuci-in/app/Services/Reports/ValidPayments.php), [ReportController.php](file:///c:/laragon/www/cuci-in/app/Http/Controllers/ReportController.php), dan [DashboardController.php](file:///c:/laragon/www/cuci-in/app/Http/Controllers/DashboardController.php) menghitung `Payment::paid()` tanpa mengecualikan transaksi berstatus `Dibatalkan`.
- **Implementasi & Verifikasi:**
  1. Membedakan status bayar nota `Dibatalkan`: `'Dibatalkan'` bila `total_paid == 0` dan `'Perlu Refund'` bila `total_paid > 0`, serta menyetel `remaining_amount = 0.0` pada [Transaction.php](file:///c:/laragon/www/cuci-in/app/Models/Transaction.php).
  2. Menambahkan scope `forActiveTransactions()` di [Payment.php](file:///c:/laragon/www/cuci-in/app/Models/Payment.php) dan menerapkannya di [ValidPayments.php](file:///c:/laragon/www/cuci-in/app/Services/Reports/ValidPayments.php), [ReportController.php](file:///c:/laragon/www/cuci-in/app/Http/Controllers/ReportController.php), dan [DashboardController.php](file:///c:/laragon/www/cuci-in/app/Http/Controllers/DashboardController.php); serta `withSum` non-batal di [Staff\CustomerController.php](file:///c:/laragon/www/cuci-in/app/Http/Controllers/Staff/CustomerController.php).
  3. Terverifikasi melalui [SeoAndBugNotesTest.php](file:///c:/laragon/www/cuci-in/tests/Feature/SeoAndBugNotesTest.php).

---

### BUG-30: Notifikasi Sukses (`session('status')`) Ter-render Ganda
- **Status:** **Closed** *(Diselesaikan pada cabang `fix/seo-and-bug-notes`)*
- **Tingkat Keparahan:** **Minor (P3)**
- **Pelapor (Penemu):** Pengujian QA `2026-12-03` (`BUG-NOTES.md`)
- **Penanggung Jawab (PIC):** Maulana Ahmad Bukhori
- **Cabang Git:** `fix/seo-and-bug-notes`
- **Gejala Masalah:**
  Banner notifikasi sukses muncul dua kali bertumpuk saat membuat/mengubah pelanggan, menambah/mengubah/menonaktifkan layanan, dan aksi lain yang memakai `session('status')`.
- **Akar Masalah Teknis:**
  [app.blade.php](file:///c:/laragon/www/cuci-in/resources/views/layouts/app.blade.php#L173-L177) sudah merender `@if (session('status'))`, namun 8 view turunan ([services/index.blade.php](file:///c:/laragon/www/cuci-in/resources/views/services/index.blade.php), [staff/customers/index.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/customers/index.blade.php), `customer/*`, `staff/complaints/*`, dan `staff/transactions/create.blade.php`) juga merender `@if (session('status'))` kedua.
- **Implementasi & Verifikasi:**
  Menghapus blok duplikat `@if (session('status'))` pada ke-8 view turunan dan menyisakan satu perender terpusat di [app.blade.php](file:///c:/laragon/www/cuci-in/resources/views/layouts/app.blade.php), serta menambahkan guard anti-double-submit pada form pembatalan di [show.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/show.blade.php).

---

### BUG-31: Baris Item Kosong `0.00 Kg` Tertinggal di Kasir POS
- **Status:** **Closed** *(Diselesaikan pada cabang `fix/seo-and-bug-notes`)*
- **Tingkat Keparahan:** **Medium (P2)**
- **Pelapor (Penemu):** Pengujian QA `2026-12-03` (`BUG-NOTES.md`)
- **Penanggung Jawab (PIC):** Maulana Ahmad Bukhori
- **Cabang Git:** `fix/seo-and-bug-notes`
- **Gejala Masalah:**
  Saat kasir memilih layanan dari katalog di `/admin/transactions/create` (atau `/staff/transactions/create`), baris awal `Item #1` tetap tertinggal dengan berat `0.00 Kg` sehingga harus dihapus manual sebelum menyimpan.
- **Akar Masalah Teknis:**
  [create.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/create.blade.php) mengisi nilai awal `items[0].service_id` dengan layanan pertama sementara `weight: ''`. Saat layanan lain diklik dari katalog, `selectServiceCard()` menganggap baris pertama sudah terisi sehingga menambahkan `items[1]` baru. Selain itu [StoreTransactionRequest.php](file:///c:/laragon/www/cuci-in/app/Http/Requests/StoreTransactionRequest.php) belum mengabaikan baris kosong placeholder saat submit.
- **Implementasi & Verifikasi:**
  Menjadikan state awal `items` kosong (`[['service_id' => '', 'weight' => '']]`), memperbarui `selectServiceCard()` agar mengisi baris kosong yang tersedia, melonggarkan `:required` pada baris tambahan yang masih kosong, serta menyaring baris kosong di `StoreTransactionRequest::prepareForValidation()`.

---

### BUG-32: Tag `<h1>` Ganda di Area Privat & Kelengkapan SEO Publik
- **Status:** **Closed** *(Diselesaikan pada cabang `fix/seo-and-bug-notes`)*
- **Tingkat Keparahan:** **Medium (P2)**
- **Pelapor (Penemu):** Audit SEO `2026-12-03` (`cuciin-seo-fix`)
- **Penanggung Jawab (PIC):** Maulana Ahmad Bukhori
- **Cabang Git:** `fix/seo-and-bug-notes`
- **Gejala Masalah:**
  Seluruh halaman customer, admin, dan staf memiliki 2 tag `<h1>` (satu di header layout dan satu di konten utama); `robots.txt` masih default, `sitemap.xml` belum tersedia, serta meta `canonical`, `robots`, Open Graph, dan JSON-LD belum terpasang.
- **Implementasi & Verifikasi:**
  1. Mengubah judul top bar [app.blade.php](file:///c:/laragon/www/cuci-in/resources/views/layouts/app.blade.php) dari `<h1>` menjadi `<p>` agar setiap halaman hanya memiliki 1 `<h1>`.
  2. Memasang `/robots.txt` ([public/robots.txt](file:///c:/laragon/www/cuci-in/public/robots.txt) + rute [web.php](file:///c:/laragon/www/cuci-in/routes/web.php)), `/sitemap.xml` ([seo/sitemap.blade.php](file:///c:/laragon/www/cuci-in/resources/views/seo/sitemap.blade.php)), meta `canonical`/`robots`/`og:*`/`twitter:*`, dan JSON-LD adaptif (`Organization` dengan WA outlet, otomatis ke `LaundryOrDryCleaner` saat env alamat mitra terisi) di [welcome.blade.php](file:///c:/laragon/www/cuci-in/resources/views/welcome.blade.php), [lookup/index.blade.php](file:///c:/laragon/www/cuci-in/resources/views/lookup/index.blade.php), dan [guest.blade.php](file:///c:/laragon/www/cuci-in/resources/views/layouts/guest.blade.php).

---

### BUG-33: Kartu Ringkasan Laporan Tidak Mengikuti Filter Pencarian & Status
- **Status:** **Closed** *(Diselesaikan pada cabang `fix/seo-and-bug-notes`; sinkron dengan `TESTING_REPORT`)*
- **Tingkat Keparahan:** **Major (P1)**
- **Pelapor (Penemu):** Pengujian QA `2026-12-03`
- **Penanggung Jawab (PIC):** Maulana Ahmad Bukhori
- **Cabang Git:** `fix/seo-and-bug-notes`
- **Gejala Masalah:**
  Saat membuka `/admin/reports` dan memakai kolom pencarian (`search` kode nota / nama / telepon pelanggan) maupun filter `status` / `payment_status`, tabel transaksi dan kartu `Nilai Tagihan Bruto` / `Rerata Per Nota` berubah sesuai filter, tetapi kartu `Omzet Masuk`, komposisi metode bayar (`Tunai`/`QRIS`/`Transfer`), `Piutang Berjalan`, dan panel evaluasi durasi `FR-31` tetap menampilkan agregasi seluruh transaksi periode tanpa mengikuti filter pencarian.
- **Akar Masalah Teknis:**
  1. Pada [ReportController.php](file:///c:/laragon/www/cuci-in/app/Http/Controllers/ReportController.php#L318-L355), `calculateSummary()` mengkueri `$paidQuery` berdasarkan `paid_at` saja tanpa menyaring `transaction_id` terhadap hasil `$baseQuery` (`buildReportQuery`), dan pencarian `search` masih memakai `LIKE` biasa tanpa `LOWER(...)` (case-sensitive di PostgreSQL).
  2. Pada [ServiceTurnaroundEvaluation.php](file:///c:/laragon/www/cuci-in/app/Services/Reports/ServiceTurnaroundEvaluation.php#L31-L45), `evaluate()` selalu membuat kueri `Transaction::query()` baru berdasarkan tanggal saja tanpa menerima `$baseQuery`.
- **Implementasi & Verifikasi:**
  1. Mengikat `$paidQuery` di [ReportController.php](file:///c:/laragon/www/cuci-in/app/Http/Controllers/ReportController.php#L326-L345) ke `(clone $activeTransactionQuery)->select('id')` agar `total_revenue`, `payment_methods`, dan `total_receivables` selalu sinkron dengan transaksi terfilter non-`Dibatalkan`, menormalkan `search` dengan `LOWER(...) LIKE ?`, serta meneruskan `$baseQuery` ke [ServiceTurnaroundEvaluation.php](file:///c:/laragon/www/cuci-in/app/Services/Reports/ServiceTurnaroundEvaluation.php#L31-L45).
  2. Terverifikasi melalui `test_report_summary_cards_follow_search_status_and_payment_filters` di [ReportExportTest.php](file:///c:/laragon/www/cuci-in/tests/Feature/ReportExportTest.php#L324-L482) dan suite penuh PHPUnit (`566 passed`, `3255 assertions`).

---

### BUG-35: Berat Cucian Tidak Sinkron karena Dibulatkan ke Atas di Panel Customer
- **Status:** **Closed** *(Tergabung di `develop` pada `ad83069`; sinkron dengan `TESTING_REPORT`)*
- **Tingkat Keparahan:** **Major (Tinggi / P2)**
- **Pelapor (Penemu):** Gargarina Nanda Iswati
- **Penanggung Jawab (PIC):** Gargarina Nanda Iswati
- **Cabang Git:** `develop` (`ad83069`)
- **Gejala Masalah:**
  Berat cucian dengan presisi 2 angka desimal (misal `2,55 kg`) tampil dibulatkan ke atas menjadi 1 desimal (`2,6 kg`) di tampilan panel customer dan dashboard admin, sehingga tidak sinkron dengan berat aktual pada detail nota dan POS.
- **Implementasi & Verifikasi:**
  1. Mempertahankan presisi 2 desimal (`number_format(..., 2, ',', '.')`) pada [customer/dashboard.blade.php](file:///c:/laragon/www/cuci-in/resources/views/customer/dashboard.blade.php), [customer/transactions/index.blade.php](file:///c:/laragon/www/cuci-in/resources/views/customer/transactions/index.blade.php), [customer/complaints/show.blade.php](file:///c:/laragon/www/cuci-in/resources/views/customer/complaints/show.blade.php), dan [admin/dashboard.blade.php](file:///c:/laragon/www/cuci-in/resources/views/admin/dashboard.blade.php).
  2. Terverifikasi melalui [CustomerTransactionTest.php](file:///c:/laragon/www/cuci-in/tests/Feature/CustomerTransactionTest.php) dan [AdminDashboardTest.php](file:///c:/laragon/www/cuci-in/tests/Feature/AdminDashboardTest.php).

---

### BUG-36: Enumerasi Nota Publik, Null-Byte `%00`, Rate-Limit Macet di Balik Cloudflare, & Security Headers
- **Status:** **Closed** *(Tergabung di `develop` pada `57f7030` & terverifikasi live di `https://portal-cuciin.web.id`)*
- **Tingkat Keparahan:** **Critical (Kritis / P1)**
- **Pelapor (Penemu):** Audit Keamanan (`portal-cuciin-audit.zip`)
- **Penanggung Jawab (PIC):** Maulana Ahmad Bukhori
- **Cabang Git:** `fix/audit-lookup-security-and-headers`
- **Gejala Masalah:**
  1. Nota publik di `/lookup?code=TRX-XXXX` dan `/api/v1/track/TRX-XXXX` dapat dienumerasi secara berurutan tanpa faktor verifikasi kedua.
  2. Input null-byte (`%00`) pada query/URI lolos ke kueri PostgreSQL dan memicu error encoding.
  3. Counter `X-RateLimit-Remaining` di `/lookup` macet di angka maksimum setelah `php artisan optimize` di balik edge Cloudflare.
  4. Header keamanan (`Referrer-Policy`, `Permissions-Policy`, `Strict-Transport-Security`, dan `Content-Security-Policy-Report-Only`) belum terpasang secara global.
- **Akar Masalah Teknis:**
  1. Lookup publik hanya mengandalkan kode nota sekuensial (`TRX-XXXX`) tanpa `public_token` acak maupun verifikasi 4 digit terakhir nomor HP.
  2. Middleware `TrimStrings` memotong karakter `\0` di akhir string sebelum sampai controller dan format kode belum divalidasi dengan whitelist ketat.
  3. [bootstrap/app.php](file:///c:/laragon/www/cuci-in/bootstrap/app.php) memanggil `env('TRUSTED_PROXIES')` langsung di luar direktori `config/`, sehingga bernilai `null` pasca-`config:cache` dan tidak mempercayai CIDR proxy Cloudflare.
- **Implementasi & Verifikasi:**
  1. Menambahkan migrasi `public_token` + backfill pada [2026_12_08_180710_add_public_token_to_transactions_table.php](file:///c:/laragon/www/cuci-in/database/migrations/2026_12_08_180710_add_public_token_to_transactions_table.php), resolver terpusat [PublicTransactionLookup.php](file:///c:/laragon/www/cuci-in/app/Services/PublicTransactionLookup.php) (`public_token` 1-klik atau `code` + `phone_last_4` *zero-oracle*), serta penolakan `%00` pada raw `QUERY_STRING`/`REQUEST_URI`.
  2. Memindahkan resolusi CIDR proxy Cloudflare ke [CloudflareProxies.php](file:///c:/laragon/www/cuci-in/app/Support/CloudflareProxies.php) + [trustedproxy.php](file:///c:/laragon/www/cuci-in/config/trustedproxy.php), menerapkan named limiter `lookup` (`10/menit`), dan memasang global middleware [AddSecurityHeaders.php](file:///c:/laragon/www/cuci-in/app/Http/Middleware/AddSecurityHeaders.php).
  3. Terverifikasi melalui [PublicLookupSecurityAuditTest.php](file:///c:/laragon/www/cuci-in/tests/Feature/PublicLookupSecurityAuditTest.php), suite penuh PHPUnit (`594/594 passed`), dan pengecekan live produksi (`TRUSTED_PROXIES=cloudflare`, `CACHE_STORE=database`).

---

### BUG-37: `LOGIC-1` — Customer Tidak Bisa Mengisi/Mengoreksi Alamat Sendiri & Ketiadaan Halaman `/customer/profile`
- **Status:** **Closed** *(Tergabung di `develop` pada `0ce62ac`)*
- **Tingkat Keparahan:** **Medium (Sedang / P2)**
- **Pelapor (Penemu):** Audit Logika / UX (`LOGIC-1`)
- **Penanggung Jawab (PIC):** Maulana Ahmad Bukhori
- **Cabang Git:** `feature/customer-profile-and-address`
- **Gejala Masalah:**
  Formulir registrasi (`/register`) dan pelengkapan profil Google OAuth (`/auth/google/complete-profile`) hanya meminta nama, WhatsApp, email, dan password tanpa kolom alamat. Selain itu, tidak ada rute `/customer/profile` (`404 Not Found`) maupun menu `Profil Saya` di navigasi pelanggan, sehingga alamat hanya bisa diisi atau diperbarui oleh staf/admin lewat Data Pelanggan.
- **Akar Masalah Teknis:**
  1. [RegisterRequest.php](file:///c:/laragon/www/cuci-in/app/Http/Requests/Auth/RegisterRequest.php), [RegisterController.php](file:///c:/laragon/www/cuci-in/app/Http/Controllers/Auth/RegisterController.php), [CompleteGoogleProfileRequest.php](file:///c:/laragon/www/cuci-in/app/Http/Requests/Auth/CompleteGoogleProfileRequest.php), dan [GoogleAuthController.php](file:///c:/laragon/www/cuci-in/app/Http/Controllers/Auth/GoogleAuthController.php) belum menerima maupun menyimpan kolom opsional `address` meski kolom `customers.address` sudah tersedia di skema.
  2. Grup rute `role:customer` pada [routes/web.php](file:///c:/laragon/www/cuci-in/routes/web.php) dan menu `$navigation['customer']` pada [app.blade.php](file:///c:/laragon/www/cuci-in/resources/views/layouts/app.blade.php) belum menyediakan fitur edit profil mandiri.
- **Implementasi & Verifikasi:**
  1. Menambahkan input opsional `Alamat (Opsional)` (`nullable|string|max:500`, `autocomplete="street-address"`) di [register.blade.php](file:///c:/laragon/www/cuci-in/resources/views/auth/register.blade.php) dan [complete-google-profile.blade.php](file:///c:/laragon/www/cuci-in/resources/views/auth/complete-google-profile.blade.php) beserta validasi dan penyimpanan (menjaga alamat walk-in kasir bila input dikosongkan saat penautan Google OAuth).
  2. Membangun halaman mandiri `/customer/profile` ([ProfileController.php](file:///c:/laragon/www/cuci-in/app/Http/Controllers/Customer/ProfileController.php), [UpdateCustomerProfileRequest.php](file:///c:/laragon/www/cuci-in/app/Http/Requests/Customer/UpdateCustomerProfileRequest.php), [UpdateCustomerPasswordRequest.php](file:///c:/laragon/www/cuci-in/app/Http/Requests/Customer/UpdateCustomerPasswordRequest.php), [edit.blade.php](file:///c:/laragon/www/cuci-in/resources/views/customer/profile/edit.blade.php)) dengan sinkronisasi transaksional `users` & `customers`, anti-duplikat nomor HP lintas format (`08`/`628`/`+628`), email read-only, ubah password ber-`throttle:6,1` (khusus non-Google) dengan invalidasi sesi perangkat lain, serta menu `Profil Saya` (`Portal Pelanggan / Akun`).
  3. Terverifikasi melalui [CustomerProfileTest.php](file:///c:/laragon/www/cuci-in/tests/Feature/CustomerProfileTest.php) (`13/13 passed`), [PrivatePageHeadingAndTopbarTest.php](file:///c:/laragon/www/cuci-in/tests/Feature/PrivatePageHeadingAndTopbarTest.php), dan suite penuh PHPUnit (`607/607 passed`, `3.955 assertions`).

---

### BUG-34: Pembatalan Transaksi Masih Lolos pada Status `Diproses` / `Selesai` (Pelanggaran `FR-17`)
- **Status:** **Closed** *(Selesai pada `fix/m13-remaining-bugs-and-qa-sync` `ab23e4f`)*
- **Tingkat Keparahan:** **Major (Tinggi / P1)**
- **Pelapor (Penemu):** Muh. Zaky Dawamul Busro
- **Penanggung Jawab (PIC):** Maulana Ahmad Bukhori
- **Cabang Git:** `fix/m13-remaining-bugs-and-qa-sync` (`ab23e4f`)
- **Gejala Masalah:**
  Transaksi yang sudah memasuki status `Diproses` atau `Selesai` masih dapat dibatalkan (`Dibatalkan`) melalui `PATCH /staff/transactions/{id}/status` selama kolom `notes` diisi, bertentangan dengan `FR-17` yang hanya mengizinkan pembatalan pada kondisi operasional awal (`Diterima`).
- **Implementasi & Verifikasi:**
  1. Menambahkan `TransactionStatus::canBeCancelled(): bool` pada [TransactionStatus.php](file:///c:/laragon/www/cuci-in/app/Enums/TransactionStatus.php) (`$this === self::Diterima`) dan menolak transisi `Dibatalkan` pada status non-`Diterima` di [TransactionController.php](file:///c:/laragon/www/cuci-in/app/Http/Controllers/Staff/TransactionController.php).
  2. Menyembunyikan blok zona berbahaya `"Batalkan transaksi"` saat status bukan `Diterima` pada [show.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/show.blade.php) serta menonaktifkan opsi radio `Dibatalkan` di drawer [index.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/transactions/index.blade.php).
  3. Terverifikasi melalui [TransactionStatusRollbackTest.php](file:///c:/laragon/www/cuci-in/tests/Feature/TransactionStatusRollbackTest.php) (`10/10 passed`).

---

### BUG-38: `Probe 4` — Guest Payment-Proof Existence Oracle & SRI `html5-qrcode@2.3.8` (`BUG-20` Sheets)
- **Status:** **Closed** *(Selesai pada `fix/m13-remaining-bugs-and-qa-sync` `1f08915`)*
- **Tingkat Keparahan:** **Minor (Rendah / P3)**
- **Pelapor (Penemu):** Audit Probe Live (`2026-12-08`) & Audit Keamanan (`BUG-20` Sheets)
- **Penanggung Jawab (PIC):** Maulana Ahmad Bukhori
- **Cabang Git:** `fix/m13-remaining-bugs-and-qa-sync` (`1f08915`)
- **Gejala Masalah:**
  1. Pada `POST /lookup/payment-proof`, validasi `exists:transactions,transaction_code` di [GuestPaymentProofRequest.php](file:///c:/laragon/www/cuci-in/app/Http/Requests/GuestPaymentProofRequest.php) menghasilkan pesan error berbeda antara kode transaksi yang tidak ada (`transaction_code`) dan kode transaksi valid dengan 4 digit HP salah (`phone_last_4`), sehingga membuka existence oracle apabila penyerang mengunggah berkas gambar valid.
  2. Pemuatan skrip CDN `https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js` di [lookup/_content.blade.php](file:///c:/laragon/www/cuci-in/resources/views/lookup/_content.blade.php) belum dilengkapi atribut Subresource Integrity (`integrity` + `crossOrigin`).
- **Implementasi & Verifikasi:**
  1. Menghapus `exists:transactions,transaction_code` dari [GuestPaymentProofRequest.php](file:///c:/laragon/www/cuci-in/app/Http/Requests/GuestPaymentProofRequest.php) dan menyatukan error untuk format tidak valid, null-byte, nota tidak ditemukan, serta 4 digit HP salah ke satu pesan generik identik (`phone_last_4`: `'Nomor nota atau 4 digit terakhir nomor telepon tidak sesuai.'`) pada [TransactionLookupController.php](file:///c:/laragon/www/cuci-in/app/Http/Controllers/TransactionLookupController.php).
  2. Menambahkan `script.integrity = 'sha384-c9d8RFSL+u3exBOJ4Yp3HUJXS4znl9f+z66d1y54ig+ea249SpqR+w1wyvXz/lk+'` dan `script.crossOrigin = 'anonymous'` pada [lookup/_content.blade.php](file:///c:/laragon/www/cuci-in/resources/views/lookup/_content.blade.php).
  3. Terverifikasi melalui [GuestPaymentProofLookupTest.php](file:///c:/laragon/www/cuci-in/tests/Feature/GuestPaymentProofLookupTest.php) (`6/6 passed`), [TransactionLookupCameraTest.php](file:///c:/laragon/www/cuci-in/tests/Feature/TransactionLookupCameraTest.php) (`14/14 passed`), dan suite penuh PHPUnit (`614/614 passed`, `4.030 assertions`).

---

### BUG-39: Alasan Penolakan Bukti Pembayaran Tidak Tampil di `/lookup` (`TC-PAY-008`)
- **Status:** **Closed** *(Selesai pada `fix/qa-batch3-pay-rejection-and-complaint-response` `4e72eeb`, merge `c15cb1e`)*
- **Tingkat Keparahan:** **Medium (Sedang / P2)**
- **Pelapor (Penemu):** Batch 3 QA Live (`2026-12-10`)
- **Penanggung Jawab (PIC):** Maulana Ahmad Bukhori
- **Cabang Git:** `fix/qa-batch3-pay-rejection-and-complaint-response`
- **Gejala Masalah:**
  Setelah kasir menolak bukti transfer/QRIS dengan `verification_notes`, pelanggan pada `/lookup` (via `public_token` maupun `code + phone_last_4`) hanya melihat status `Belum Bayar` tanpa tahu bahwa bukti sebelumnya ditolak beserta alasannya.
- **Implementasi & Verifikasi:**
  1. Menambahkan `latest_rejected_payment` pada `$paymentSummary` di [TransactionLookupController.php](file:///c:/laragon/www/cuci-in/app/Http/Controllers/TransactionLookupController.php#L38-L82) apabila transaksi terverifikasi identitas, tidak dibatalkan, memiliki sisa tagihan, tidak memiliki bukti pending baru, dan verifikasi terakhir berstatus `Ditolak` ber-catatan.
  2. Menampilkan kartu peringatan `role="alert"` **"Bukti Pembayaran Sebelumnya Ditolak"** beserta nominal, metode, waktu verifikasi (WIB), dan `Alasan ditolak:` pada [lookup/_content.blade.php](file:///c:/laragon/www/cuci-in/resources/views/lookup/_content.blade.php#L471-L545).
  3. Terverifikasi melalui [TransactionLookupTest.php](file:///c:/laragon/www/cuci-in/tests/Feature/TransactionLookupTest.php#L616-L725) dan retest live (`TRX-0043`).

---

### BUG-40: Komplain Dapat Ditutup ke `Selesai` dengan Tanggapan Kosong (`TC-CMP-005`)
- **Status:** **Closed** *(Selesai pada `fix/qa-batch3-pay-rejection-and-complaint-response` `4e72eeb`, merge `c15cb1e`)*
- **Tingkat Keparahan:** **Medium (Sedang / P2)**
- **Pelapor (Penemu):** Batch 3 QA Live (`2026-12-10`)
- **Penanggung Jawab (PIC):** Maulana Ahmad Bukhori
- **Cabang Git:** `fix/qa-batch3-pay-rejection-and-complaint-response`
- **Gejala Masalah:**
  Kasir/admin dapat menyimpan tindak lanjut pengaduan ke status `Selesai` dengan `response` kosong tanpa penolakan validasi.
- **Implementasi & Verifikasi:**
  1. Menambahkan `Rule::requiredIf(fn (): bool => $this->input('status') === 'Selesai')` pada [UpdateComplaintRequest.php](file:///c:/laragon/www/cuci-in/app/Http/Requests/Staff/UpdateComplaintRequest.php#L34-L66).
  2. Menambahkan `:required="statusValue === 'Selesai'"`, indikator `*` kondisional, dan `@error('response')` pada [staff/complaints/show.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/complaints/show.blade.php#L256-L335) serta [staff/complaints/index.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/complaints/index.blade.php#L611-L627).
  3. Terverifikasi melalui [StaffComplaintManagementTest.php](file:///c:/laragon/www/cuci-in/tests/Feature/StaffComplaintManagementTest.php#L270-L332) dan retest live (`CMP-0014`).

---

### BUG-41: Error `500` Saat Menghapus Akun Pengguna Ber-Riwayat Operasional di `/admin/users` (`TC-ADM-003`)
- **Status:** **Closed** *(Selesai pada `fix/bug-41-safe-user-delete` `0ee556d`, merge `ce95970`)*
- **Tingkat Keparahan:** **Major (Tinggi / P1)**
- **Pelapor (Penemu):** Batch 3 QA Live (`2026-12-10`)
- **Penanggung Jawab (PIC):** Maulana Ahmad Bukhori
- **Cabang Git:** `fix/bug-41-safe-user-delete`
- **Gejala Masalah:**
  Penghapusan akun pengguna yang memiliki relasi operasional (`transactions`, `payments`, `laundry_status_histories`, atau `complaints`) lewat `/admin/users` memicu exception FK `restrictOnDelete` sehingga mengembalikan `500 | Server Error`.
- **Implementasi & Verifikasi:**
  1. Menambahkan helper `hasOperationalHistory(): bool` pada [User.php](file:///c:/laragon/www/cuci-in/app/Models/User.php#L104-L139).
  2. Memuat `withExists` pada `index()`, memblokir penghapusan akun ber-riwayat dengan flash `error` ramah, menghapus profil `Customer` kosong dalam `DB::transaction()`, dan menjaga `try/catch (QueryException)` di [UserController.php](file:///c:/laragon/www/cuci-in/app/Http/Controllers/Admin/UserController.php#L27-L202).
  3. Menampilkan lencana `Terkunci` tanpa tombol Hapus untuk akun ber-riwayat pada [admin/users/index.blade.php](file:///c:/laragon/www/cuci-in/resources/views/admin/users/index.blade.php#L11-L445).
  4. Terverifikasi melalui [AdminUserManagementTest.php](file:///c:/laragon/www/cuci-in/tests/Feature/AdminUserManagementTest.php#L244-L359) (`27/27 passed` bersama isolasi & otorisasi) serta retest live `/admin/users`.

---

### Catatan Klarifikasi QA (Bukan Bug)
- **Rekap Kas Hari Ini di Dashboard Staff (`Kas Hari Ini`):** Pada diskusi QA 2026-11-30 dikonfirmasi bahwa kartu `"Kas Hari Ini"` pada [staff/dashboard.blade.php](file:///c:/laragon/www/cuci-in/resources/views/staff/dashboard.blade.php#L284-L326) memang **disengaja** menghitung seluruh pembayaran sah outlet pada hari berjalan — termasuk pembayaran yang diterima/dicatat oleh Admin (`DashboardController::staff()` pada [DashboardController.php](file:///c:/laragon/www/cuci-in/app/Http/Controllers/DashboardController.php#L392-L399) tanpa filter `created_by`). *(Catatan: akurasi batas hari `whereDate('paid_at', $today)` akan ikut terkoreksi otomatis setelah **BUG-20** mengubah timezone ke `Asia/Jakarta`).*

---

### Hasil UAT 13 Desember 2026 (BUG-42 sampai BUG-49)

Perbaikan diuji pada cabang `fix/uat-bug-remediation` hingga `3aaf226` dengan SQLite terisolasi. PHPUnit lulus 652 tes dan 4.368 assertion. Pint dan build Vite berhasil. Pemeriksaan browser lokal menggunakan data demo. Status Fixed belum berarti Verified di server tujuan. Cocokkan ID Sheet Master sebelum mencatat hasil retest.

### BUG-42: Total melebihi berat aktual dikali tarif tanpa keterangan minimum
- **Status:** Closed pada retest lokal, belum diverifikasi di produksi
- **Tingkat Keparahan:** Major (P1)
- **Pelapor (U-01):** Hermes Agent dan Naufal Alif Adjani
- **PIC:** Maulana Ahmad Bukhori di `fix/uat-bug-remediation`
- **Langkah reproduksi:** Cetak nota 1 kg dengan minimum 2 kg dan buka pratinjau WhatsApp.
- **Akar masalah dan tindakan:** Kedua tampilan belum menjelaskan subtotal. Tampilkan minimum yang ditagih hanya jika berlaku.
- **Bukti lokal (062c193):** Struk lokal dan teks WhatsApp memuat minimum 2,00 kg untuk 1,00 kg dengan total Rp20.000.

### BUG-43: Pilihan pelanggan hilang saat membuka Kasir POS
- **Status:** Closed pada retest lokal, belum diverifikasi di produksi
- **Tingkat Keparahan:** Medium (P2)
- **Pelapor (U-02):** Hermes Agent dan Naufal Alif Adjani
- **PIC:** Maulana Ahmad Bukhori di `fix/uat-bug-remediation`
- **Langkah reproduksi:** Buka detail pelanggan lalu pilih Kasir POS.
- **Akar masalah dan tindakan:** Form hanya membaca input lama. Isi pelanggan dari ID valid dan dahulukan input lama saat validasi gagal.
- **Bukti lokal (a13a29d):** Nama dan nomor pelanggan demo terisi di POS staf. PHPUnit juga menguji admin, ID tidak valid dan input lama.

### BUG-44: Slug verify pada rute detail memicu HTTP 500 di PostgreSQL
- **Status:** Closed pada retest lokal, belum diverifikasi di produksi
- **Tingkat Keparahan:** Medium (P2)
- **Pelapor (U-03):** Hermes Agent dan Naufal Alif Adjani
- **PIC:** Maulana Ahmad Bukhori di `fix/uat-bug-remediation`
- **Langkah reproduksi:** Akses GET /staff/payments/verify dan /admin/payments/verify sesuai peran.
- **Akar masalah dan tindakan:** Parameter payment menerima teks. Batasi ke angka dan pastikan slug tidak dikenal menghasilkan 404.
- **Bukti lokal (88dfa40):** GET slug verify menghasilkan 404 untuk staf dan admin. Batasan numerik diuji pada seluruh rute payment.

### BUG-45: Tarif layanan satuan ditampilkan per kg
- **Status:** Closed pada retest lokal, belum diverifikasi di produksi
- **Tingkat Keparahan:** Minor (P3)
- **Pelapor (U-07):** Dimas Putra Anhar
- **PIC:** Maulana Ahmad Bukhori di `fix/uat-bug-remediation`
- **Langkah reproduksi:** Buka kartu layanan aktif Cuci Bedcover dengan satuan pcs.
- **Akar masalah dan tindakan:** Katalog memakai kg tetap. Tampilkan satuan master per layanan.
- **Bukti lokal (c83f729, 3aaf226):** Kartu Bedcover aktif tampil per pcs berdampingan dengan layanan kg. Subjudul mendukung satuan campuran.

### BUG-46: Status Belum Bayar bertentangan dengan bukti dalam verifikasi
- **Status:** Closed pada retest lokal, belum diverifikasi di produksi
- **Tingkat Keparahan:** Medium (P2)
- **Pelapor (U-04):** Hermes Agent dan Naufal Alif Adjani
- **PIC:** Maulana Ahmad Bukhori di `fix/uat-bug-remediation`
- **Langkah reproduksi:** Unggah bukti pada nota belum dibayar lalu cek /lookup.
- **Akar masalah dan tindakan:** Badge hanya membaca pembayaran terkonfirmasi. Tampilkan Menunggu Verifikasi dan pertahankan DP yang sudah disetujui.
- **Bukti lokal (9ff36f6):** Unggahan dummy menampilkan Menunggu Verifikasi tanpa pesan belum bayar. PHPUnit menguji DP terkonfirmasi.

### BUG-47: Rentang tanggal terbalik diubah tanpa pemberitahuan
- **Status:** Closed pada retest lokal, belum diverifikasi di produksi
- **Tingkat Keparahan:** Medium (P2)
- **Pelapor (U-05):** Dimas Putra Anhar, Hermes Agent dan Naufal Alif Adjani
- **PIC:** Maulana Ahmad Bukhori di `fix/uat-bug-remediation`
- **Langkah reproduksi:** Filter 10 Desember sampai 1 Desember 2026 lalu coba ekspor PDF, Excel dan CSV.
- **Akar masalah dan tindakan:** Controller mengganti tanggal awal. Pertahankan input, beri pesan kesalahan, kosongkan hasil dan tolak ekspor.
- **Bukti lokal (03722b4):** Tanggal terbalik menampilkan alert dan aria-invalid. Ekspor PDF, Excel dan CSV kembali ke laporan tanpa file.

### BUG-48: Halaman latar ikut bergulir di belakang detail transaksi
- **Status:** Closed pada retest lokal, belum diverifikasi di produksi
- **Tingkat Keparahan:** Minor (P3)
- **Pelapor (U-11):** Yola Nur Aida
- **PIC:** Maulana Ahmad Bukhori di `fix/uat-bug-remediation`
- **Langkah reproduksi:** Buka detail melalui parameter selected lalu gulir di dalam panel dan pada latar.
- **Akar masalah dan tindakan:** Watcher melewatkan status awal terbuka. Kunci latar sejak awal dan lepaskan saat panel ditutup.
- **Bukti lokal (4e01b6b, d787a5f):** Panel terbuka langsung mengunci latar. Panel bergulir 159 px, halaman tetap di 0 dan kembali dapat digulir setelah ditutup. Fokus nominal pembayaran juga diuji.

### BUG-49: Tombol Kembali memulihkan form tersimpan dan berisiko membuat nota ganda
- **Status:** Closed pada retest lokal, belum diverifikasi di produksi
- **Tingkat Keparahan:** Major (P1)
- **Pelapor (U-12):** Syafrida Ade Aulia Hakim
- **PIC:** Maulana Ahmad Bukhori di `fix/uat-bug-remediation`
- **Langkah reproduksi:** Simpan satu nota uji lalu tekan Kembali dan cek isi form serta jumlah nota.
- **Akar masalah dan tindakan:** Pemulihan halaman mengganti kunci tanpa membersihkan form. Cegah penggunaan ulang form sukses dan pertahankan draf yang belum disimpan. Duplikasi aktual perlu retest.
- **Bukti lokal (ddc6773):** Setelah Simpan dan Kembali, POS kosong. Jumlah nota dari satu menjadi dua setelah satu simpan. Mode BFCache belum dikonfirmasi.

---

### Retest lokal 13 Desember 2026

[TESTING_REPORT, tab Bug report](https://docs.google.com/spreadsheets/d/1iZCIZB6JMnTJjO514TMzLJP5zsnb3aZdkXGJC4Xnrhw/edit#gid=1609354848) mencatat BUG-42 sampai BUG-49 Closed. Retest awal QA tidak menampilkan SHA. Pemeriksaan tambahan menggunakan build lokal `4f35183` dan data terisolasi. PHPUnit lulus 660 tes dengan 4.474 assertion.

- **BUG-46** Unggahan PNG dummy melalui form publik berhasil. Badge Menunggu Verifikasi dan banner pemeriksaan tampil tanpa Belum Bayar. QA sebelumnya telah memeriksa status DP.
- **BUG-48** Chrome dengan emulasi sentuh 360×640 dan 430×640 menggeser isi panel 317 dan 285 px, sementara posisi halaman tetap 0. Setelah Escape atau Tutup, halaman kembali bergulir. Perangkat fisik belum diuji.
- **Data uji** Nota TRX-0048 sampai TRX-0052, lima akun dan tujuh profil uji terkait sudah dibersihkan dari database lokal. Buat data sintetis baru untuk pengujian berikutnya.

### U-13 — Validasi nomor HP dan pencegahan registrasi ganda

- **Sumber** M Wildan Wibisono, baris 5 UAT, 13 Desember 2026. PIC Maulana Ahmad Bukhori.
- **Status** **Closed** di Sheet (penutupan 13 Des 2026 build `2a07ed2` setelah `U13-01..07` lulus + diperkuat regresi Playwright E2E 10/10 pada 15 Des 2026 build `c8d53c0`). OTP WhatsApp tetap di backlog terpisah.
- **U13-03** QA menemukan `0812abcd1234` berubah menjadi `08121234` akibat penyaringan di browser. Perbaikan `4f35183` menghapus penyaringan dan memberi batas 24 karakter pada Tambah, Ubah dan tambah cepat POS. Pada retest browser, kedua drawer menolak huruf dengan pesan karakter dan Ubah menyimpan `+62 (812) 3456-789301` sebagai `08123456789301`. Validasi backend tetap sama.
- **Verifikasi Penutupan (13 Des 2026 & E2E 15 Des 2026):** `U13-01..05` PASS browser (termasuk pelengkapan profil Google); `U13-06` PASS uji konkurensi 2 server PostgreSQL 15.14 (`ThreadPoolExecutor + Barrier`, 3 ronde simultan `08` vs `+628`: satu 302 + satu 422, 0 duplikat, 0 HTTP 500); `U13-07` PASS `TurnstileProtectionTest` (7/7, 74 assertions).
- **Perubahan** Pesan panjang, awalan dan karakter konsisten di registrasi, pelengkapan profil Google, profil pelanggan dan pengelolaan pelanggan (`0ff4913`, `21fdacb`). Form registrasi memiliki petunjuk dan hubungan aksesibel dengan pesan kesalahan (`54e4e99`).
- **Bukti lokal** Dua POST serentak dari dua proses aplikasi ke PostgreSQL 15 dengan email berbeda dan nomor ekuivalen menghasilkan satu redirect 302 dan satu respons 422. Tersimpan satu pengguna dan satu profil. Tes terpisah memastikan registrasi tidak mengambil alih profil walk-in.
- **Turnstile** Pengujian konfigurasi dan [checklist EC2](sistem.md) ada di `256558a`. Pemeriksaan baca-saja pada 13 Desember 2026 menunjukkan verifier aktif dan halaman registrasi memuat widget. Perilaku token diuji secara lokal. Pemeriksaan ini tidak membuktikan U-13 sudah dirilis.

### Regresi Playwright E2E 15 Desember 2026 (BUG-42 sampai BUG-50)

Seluruh **BUG-42 sampai BUG-50** terverifikasi **Closed** dengan tambahan bukti regresi Playwright E2E **10/10 PASS** (`10 passed, 1 warning, 86.61s`) pada `127.0.0.1:8000` cabang `feature/master-data-csv-import` basis `c8d53c0` (tercatat di `TESTING_REPORT` tab `Bug report` sel `E453, E475, E486, E497, E508, E519, E530, E541, E552`):
- `test_uat_pos_remediation_cuciin.py`: `BUG-42`, `BUG-43`, `BUG-49` (`PASS`).
- `test_uat_payment_admin_remediation_cuciin.py`: `BUG-44`, `BUG-45`, `BUG-46`, `BUG-47` (`PASS`).
- `test_uat_customer_auth_remediation_cuciin.py`: `BUG-48`, `BUG-50` (2 skenario: registrasi lintas format/isolasi walk-in & form pelanggan kasir, `PASS`).

---

### BUG-51: Akun Yatim di Data Pelanggan & Sesi Aktif Tidak Dicabut Saat Nonaktif/Hapus Akun
- **Status:** **Closed** *(Retest 2026-12-15: PASS penuh — direct DELETE pelanggan tertaut ditolak untuk Admin & Staff; nonaktif/hapus akun langsung mencabut seluruh baris `sessions` & token `personal_access_tokens` target via `Bug51To54VerificationTest` 4/4 PASS + `AdminUserManagementTest` & `StaffCustomerManagementTest` PASS)*
- **Retest HTTP dan browser lokal, 15 Desember 2026 — PASS**
  1. **Proteksi hapus.** Admin mengirim `DELETE /admin/customers/473` untuk `TEST-QA51K8 linked` dengan `user_id=317` dan `trx=0`. Server mengembalikan `302 Location: /admin/customers?q=TEST-QA51K8`. Permintaan GET ke tujuan menghasilkan `200` dengan pesan “Pelanggan ini terhubung dengan akun login terdaftar. Kelola penghapusan atau penonaktifan melalui menu Manajemen Pengguna.” Data sesudahnya tetap `{"id":473,"user_id":317,"name":"TEST-QA51K8 linked","is_active":true}`. HTTP 405 muncul saat browser meneruskan DELETE ke URL daftar setelah redirect.
  2. **Pencabutan sesi.** Dua sesi HTTP memakai cookie terpisah. Sebelum penonaktifan, sesi pelanggan A mendapat `GET /customer/dashboard → 200` dan `{"is_active":true,"sessions":1}`. Admin mengirim `PATCH /admin/users/317/toggle-status → 302` dengan pesan “Status akun TEST-QA51K8 customer berhasil dinonaktifkan.” Permintaan berikutnya dari A menghasilkan `302 Location: /login` dan `{"is_active":false,"sessions":0}`. Halaman login mengembalikan `200 Masuk — CUCI.IN`. Permintaan JSON ke dashboard menghasilkan `401 {"message":"Unauthenticated."}`.
  3. **Mobile admin 390 × 844 px.** Pada `/admin/customers?q=TEST-QA51K8`, teks kartu yang terlihat memuat “TEST-QA51K8 linked”, “0 Nota” dan “Akun Terdaftar”. Pemeriksaan DOM kartu menghasilkan `{"buttons":["Edit"],"hapus":0}`.
- **Tingkat Keparahan:** **Major (P1)**
- **Pelapor (Penemu):** Internal QA
- **Penanggung Jawab (PIC):** Maulana Ahmad Bukhori
- **Cabang Git:** `feature/master-data-csv-import`
- **Akar Masalah Teknis:**
  1. Menghapus pelanggan yang tertaut akun login (`user_id != null`) melalui `/admin/customers` atau `/staff/customers` hanya menghapus baris `customers` dan menyisakan akun `users` yatim yang masih bisa login ke dashboard kosong serta memblokir registrasi ulang email.
  2. Menonaktifkan atau menghapus akun di `/admin/users` tidak langsung menghapus sesi aktif di tabel `sessions` maupun token Sanctum (`personal_access_tokens`).
- **Tindakan Perbaikan:**
  1. `CustomerController::destroy` menolak penghapusan pelanggan dengan `user_id != null` dan UI mengunci tombol `Hapus` menjadi badge `Akun Terdaftar`.
  2. `UserController` (`update`, `toggleStatus`, `destroy`) langsung mencabut sesi aktif di tabel `sessions` dan token Sanctum.
- **Skenario Retest:**
  1. Login **Admin** & **Staff**, buka `/admin/customers` dan `/staff/customers`:
     - Pelanggan yang punya akun login (`user_id != null`) tidak menampilkan tombol `Hapus` (muncul badge `Akun Terdaftar` di desktop & mobile).
     - Tembak langsung `DELETE /admin/customers/{id}` atau `/staff/customers/{id}` untuk pelanggan tertaut akun -> wajib ditolak dengan pesan error dan data `customers` + `users` tetap utuh.
     - Pelanggan walk-in tanpa akun & tanpa transaksi tetap bisa dihapus normal.
  2. Buat akun customer baru (tanpa transaksi), login di sesi/browser kedua agar punya sesi aktif:
     - Di sesi Admin (`/admin/users`), **nonaktifkan** akun tersebut -> sesi kedua wajib langsung ter-logout, gagal login ulang dengan pesan nonaktif, dan registrasi ulang dengan email sama ditolak.
     - Buat 1 akun kosong lagi, login di sesi kedua, lalu **hapus permanen** dari `/admin/users` -> sesi kedua wajib langsung ter-logout, gagal login, dan email yang sama bisa dipakai daftar ulang.

---

### BUG-52: Ekspor Laporan Tidak Sinkron dengan Filter Tanggal & Bulan Historis
- **Status:** **Closed** *(Retest 2026-12-15: PASS penuh — ekspor CSV & Excel `?month=2026-11` terverifikasi hanya memuat nota November, PDF valid header `%PDF-`, dan `?month=2026-13` ditolak validasi tanpa HTTP 500 via `Bug51To54VerificationTest` 5/5 PASS + `ReportExportTest` PASS)*
- **Tingkat Keparahan:** **Major (P1)**
- **Pelapor (Penemu):** Internal QA
- **Penanggung Jawab (PIC):** Maulana Ahmad Bukhori
- **Cabang Git:** `feature/master-data-csv-import`
- **Akar Masalah Teknis:**
  Tombol ekspor PDF, Excel (`.xls`), dan CSV di `/admin/reports` tertahan pada query bulan berjalan/lama jika tanggal diubah di form sebelum klik Terapkan, dan belum mendukung parameter `?month=YYYY-MM` untuk bulan historis.
- **Tindakan Perbaikan:**
  1. `ReportController` mendukung parameter `month=YYYY-MM` dengan validasi format ketat di `index`, `exportPdf`, `exportExcel`, dan `exportCsv`.
  2. Tombol `Cetak PDF`, `Ekspor Excel (.xls)`, dan `CSV Streaming` secara reaktif menyinkronkan query filter live (`start_date`, `end_date`, `status`, `payment_status`, `search`).
- **Skenario Retest:**
  1. Login **Admin**, buka `/admin/reports`, klik tombol pemilih periode -> pilih bulan lalu lewat **Pilih per Bulan** -> pastikan tabel, KPI, dan label periode berubah ke bulan tersebut.
  2. Klik `Cetak PDF`, `Ekspor Excel (.xls)`, dan `CSV Streaming` -> pastikan isi dokumen hanya memuat transaksi bulan terpilih (bukan bulan berjalan).
  3. Ubah `Dari Tanggal` / `Sampai Tanggal` di popover kustom (atau ubah `Status Cucian` / `Status Bayar`) -> cek atribut `href` ketiga tombol ekspor langsung mengikuti parameter terbaru tanpa tertahan periode lama.
  4. Uji negatif: akses `/admin/reports?month=2026-13` dan `/admin/reports/export/csv?month=2026-13` -> wajib ditolak dengan pesan error validasi (`Bulan tidak valid.`), tanpa 500 error.

---

### BUG-53: Placeholder Pencarian Terpotong di Halaman Verifikasi Pembayaran
- **Status:** **Closed** *(Fix & Retest 2026-12-15: PASS penuh — `resources/views/staff/payments/index.blade.php` L46 diperbaiki ke `sm:min-w-[340px] sm:max-w-md` agar input tidak menyempit selebar ikon & L80 ke `Payment::PENDING_STATUS` agar tombol Reset tersembunyi pada filter default kosong; `npm run build` + `Bug51To54VerificationTest` 3/3 PASS)*
- **Tingkat Keparahan:** **Minor (P3)**
- **Pelapor (Penemu):** Internal QA
- **Penanggung Jawab (PIC):** Maulana Ahmad Bukhori
- **Cabang Git:** `feature/master-data-csv-import`
- **Akar Masalah Teknis:**
  Kotak pencarian di `/admin/payments` dan `/staff/payments` terlalu sempit sehingga teks placeholder terpotong (`"Cari kode nota atau nama pelangg"`).
- **Tindakan Perbaikan:**
  Lebar input pencarian & teks placeholder dirapikan agar terbaca penuh di desktop dan mobile, serta diseragamkan dengan tombol `Cari` & `Reset` kondisional.
- **Skenario Retest:**
  1. Login **Admin** (`/admin/payments`) dan **Staff** (`/staff/payments`) pada desktop (1280px+) dan mobile (390px).
  2. Pastikan teks placeholder `"Cari kode nota atau nama..."` tampil utuh tidak terpotong, input & tombol `Cari` sejajar tingginya (`40px` desktop), pencarian berfungsi mempertahankan tab status aktif, dan tombol `Reset` muncul hanya saat filter aktif.

---

### BUG-54: Popup Validasi Hitam Native, Tooltip `title` Native & Duplikasi Flash Alert
- **Status:** **Closed** *(Retest 2026-12-15: PASS penuh — form pengaduan `/customer/complaints/create` memuat `novalidate` tanpa tooltip `title` native, dan unggah bukti `/lookup` merender toast `"Bukti Pembayaran Terkirim!"` tepat sekali via `Bug51To54VerificationTest` 2/2 PASS + `CustomerComplaintTest` & `GuestPaymentProofLookupTest` PASS)*
- **Retest browser guest di `/lookup`, 15 Desember 2026 — PASS**
  1. Pada nota `TRX-TEST-QA54K8`, toast sudah hilang saat diperiksa. Pengujian diulang dengan nota terpisah `TRX-TEST-QA54K8B`. Status awal `Belum Bayar`, metode `Transfer`, nominal Rp50.000, berkas dummy `TEST-QA54B.png` (17.967 byte).
  2. Setelah unggah, browser mencatat `{"count":1,"redirects":1,"status":200,"toast":"Bukti Pembayaran Terkirim!\n\nBukti transfer sebesar Rp 50.000 berhasil dikirim! Kasir kami akan segera memverifikasinya.","visible":101}`. Judul toast muncul **tepat sekali** pada teks halaman yang terlihat. Status berubah menjadi **Menunggu Verifikasi**.
  3. Pemeriksaan pembayaran dan keberadaan berkas menghasilkan `[287,490,"Menunggu Verifikasi",true]` dan `[288,491,"Menunggu Verifikasi",true]` dalam urutan ID pembayaran, ID transaksi, status, dan keberadaan berkas. Setelah pembersihan, kedua berkas menghasilkan `{"deleted":true,"exists":false}`.
- **Tingkat Keparahan:** **Medium (P2)**
- **Pelapor (Penemu):** Internal QA / Audit UI
- **Penanggung Jawab (PIC):** Maulana Ahmad Bukhori
- **Cabang Git:** `feature/master-data-csv-import`
- **Akar Masalah Teknis:**
  1. 41 form belum memakai `novalidate` dan 5 jalur JS memakai `reportValidity()`, sehingga memunculkan bubble validasi hitam bawaan browser.
  2. 63 tombol/badge memakai atribut HTML `title="..."` yang memunculkan tooltip hitam bawaan browser dan terpotong di dalam tabel.
  3. Beberapa halaman merender flash alert duplikat.
- **Tindakan Perbaikan:**
  Seluruh 47 form kini memakai `novalidate` dengan helper validasi inline merah CUCI.IN (`app.js`), seluruh 63 tooltip dimigrasi ke singleton custom `data-tooltip` (`position: fixed`, anti-clipping, `Escape` dismiss), dan flash dikonsolidasikan ke `<x-ui.toast />` global.
- **Skenario Retest:**
  1. Uji submit form kosong/invalid pada minimal 5 modul lintas peran:
     - **Admin:** Modal Tambah Pelanggan (`/admin/customers`), Modal Tambah Layanan (`/admin/services`), Modal Impor CSV, dan Tambah Pengguna (`/admin/users/create`).
     - **Staff/Admin:** Kasir POS (`/admin/transactions/create`) tanpa memilih pelanggan dari daftar (harus tampil pesan inline `"Pilih pelanggan dari daftar"`, bukan bubble hitam browser) dan Modal Catat Pembayaran di detail transaksi.
     - **Customer & Guest:** Formulir Pengaduan (`/customer/complaints/create`), Upload Bukti Bayar di detail transaksi, dan Lacak Nota (`/lookup`).
     - Pastikan 0 bubble validasi hitam browser muncul, pesan error tampil merah inline di bawah field, fokus pindah ke field pertama yang salah, tombol submit tidak terkunci mati, dan error hilang otomatis saat input diperbaiki.
  2. Hover mouse & fokus keyboard (`Tab`) ke tombol ikon/aksi di dalam tabel (`Edit`, `Hapus`, `Reset`, badge `Terkunci` / `Akun Terdaftar`, tombol ekspor laporan, tombol cetak struk):
     - Pastikan 0 tooltip hitam bawaan browser muncul; hanya muncul tooltip custom CUCI.IN (`#cuciin-tooltip`) yang utuh tidak terpotong batas tabel dan langsung hilang saat tekan `Escape` (tanpa menutup modal jika sedang di dalam modal).
  3. Lakukan aksi simpan/update/hapus (misal tambah pelanggan, ubah status layanan, upload bukti bayar di `/lookup`) -> pastikan notifikasi `<x-ui.toast />` muncul tepat 1 kali (tidak dobel), auto-hilang untuk sukses, dan untuk bukti bayar `/lookup` tetap memuat teks `"Bukti Pembayaran Terkirim!"`.

---

## 5. Panduan Menambahkan Temuan Baru (Template Standar)

*Bila menemukan bug baru selama pengujian Minggu 13, tambahkan baris pada Tabel Master (Seksi 3) dan sertakan kartu temuan di bawah ini:*

```markdown
### BUG-XX: [Judul Singkat Masalah]
- **Status:** Open / In Progress / Fixed / Verified
- **Tingkat Keparahan:** Critical (P0) / Major (P1) / Medium (P2) / Minor (P3)
- **Pelapor (Penemu):** [Nama Penemu]
- **Penanggung Jawab (PIC):** [Nama Anggota Tim]
- **Cabang Git:** `fix/[nama-cabang]`
- **Gejala Masalah:**
  [Deskripsi detail apa yang terjadi dan bagaimana dampaknya]
- **Langkah Reproduksi:**
  1. [Langkah 1]
  2. [Langkah 2]
  3. [Langkah 3]
- **Akar Masalah Teknis:**
  [Penyebab teknis di file/kode terkait]
- **Rencana Tindakan:**
  1. [Langkah perbaikan 1 di file target]
  2. [Penulisan skenario uji PHPUnit / Browser]
```

---
*Dokumen ini merupakan artefak resmi pelacakan mutu perangkat lunak CUCI.IN Minggu 13.*
