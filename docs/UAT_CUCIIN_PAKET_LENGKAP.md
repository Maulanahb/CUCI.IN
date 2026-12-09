# Paket Lengkap User Acceptance Testing (UAT) — CUCI.IN

**Sistem:** CUCI.IN (Sistem Informasi Manajemen Operasional Laundry)  
**URL Aplikasi:** `https://portal-cuciin.web.id`  
**Target Responden:** Teman sekelas / mahasiswa (simulasi seluruh peran: Guest, Customer, Staff/Kasir, Admin)  
**Metode Evaluasi:** Functional Pass/Fail per Skenario + System Usability Scale (SUS) + Laporan Bug & Saran  

---

## Bagian 1: Checklist Pre-Flight Sebelum Share UAT

Lakukan 5 langkah berikut sebelum menyebarkan tautan UAT agar responden tidak terhambat error teknis:

1. **Sinkronisasi Server Produksi**
   - Pastikan kode terbaru sudah ter-deploy di `https://portal-cuciin.web.id` (`git pull`, `php artisan migrate --force`, `npm run build`, `php artisan optimize`).
   - Pastikan background worker aktif (`sudo systemctl status cuciin-queue --no-pager`).
2. **Backup Database PostgreSQL**
   - Ambil snapshot database sebelum UAT dimulai agar data dummy hasil pengujian mudah dibersihkan setelah selesai:
     ```bash
     pg_dump -U postgres -d cuci_in > ~/backup_pre_uat_$(date +%Y%m%d_%H%M).sql
     ```
3. **Siapkan Akun Demo Khusus UAT (Jangan Gunakan Akun Pribadi)**
   - Buat/siapkan minimal 3 akun khusus UAT dengan password seragam (misalnya `UatCuciin2026!`) lalu nonaktifkan atau reset passwordnya setelah UAT selesai:
     - **Admin:** `uat.admin@cuci.in`
     - **Staff/Kasir:** `uat.staff@cuci.in`
     - **Customer:** `uat.customer@cuci.in` (beserta profil `customers` dengan nomor HP contoh, misal `081234567890`)
4. **Siapkan 1 Kode Nota Aktif untuk Skenario Guest**
   - Buat 1 transaksi berstatus `Belum Lunas` untuk pelanggan dengan nomor HP `081234567890` (4 digit akhir: `7890`).
   - Catat kode notanya (contoh: `TRX-20261209-XXXX`) dan masukkan ke pesan WhatsApp agar tester bisa langsung menguji fitur `/lookup` dan unggah bukti bayar.
5. **Smoke Test 3 Menit**
   - Coba login ketiga akun di browser mode incognito.
   - Uji singkat: buka `/`, buka `/lookup`, buka `/staff/transactions/create`, dan buka `/admin/reports`. Pastikan tidak ada error 500.

---

## Bagian 2: Tabel Skenario UAT (Berdasarkan Role)

> **Aturan Pembagian Role ke Teman Sekelas:**  
> Agar tester tidak kelelahan (estimasi 5-10 menit per orang), bagi responden ke dalam 3 kelompok peran (atau minta mereka memilih 1 peran utama di Google Form):
> - **Kelompok A (Guest & Customer):** UAT-01 s.d. UAT-07 (7 skenario)
> - **Kelompok B (Staff / Kasir):** UAT-08 s.d. UAT-13 (6 skenario)
> - **Kelompok C (Administrator):** UAT-14 s.d. UAT-18 (5 skenario)

### A. Modul Publik (Guest) & Pelanggan (Customer)

| ID | Modul / Fitur | Prasyarat | Langkah Pengujian | Hasil yang Diharapkan (Expected Result) | Status (Lulus/Gagal) | Catatan / Bukti |
| :--- | :--- | :--- | :--- | :--- | :---: | :--- |
| **UAT-01** | Landing Page & Kalkulator Estimasi | Belum login | 1. Buka `https://portal-cuciin.web.id`.<br>2. Pilih salah satu layanan pada kalkulator estimasi dan masukkan berat/jumlah (misal 3 kg). | Halaman tampil rapi (responsif di HP/laptop) dan kalkulator otomatis menghitung estimasi total biaya sesuai tarif layanan. | [ ] Lulus<br>[ ] Gagal | |
| **UAT-02** | Lacak Status Cucian Tanpa Login (`/lookup`) | Punya kode nota UAT | 1. Buka menu **Lacak Cucian** (`/lookup`).<br>2. Masukkan kode nota UAT yang diberikan lalu klik cari. | Sistem menampilkan progres status cucian, detail layanan, total tagihan, dan nama pelanggan dalam bentuk tersamarkan (privasi terjaga). | [ ] Lulus<br>[ ] Gagal | |
| **UAT-03** | Unggah Bukti Bayar Publik | Transaksi belum lunas & tahu 4 digit HP | 1. Di halaman hasil `/lookup`, buka formulir unggah bukti pembayaran.<br>2. Masukkan 4 digit akhir nomor HP, pilih metode Transfer/QRIS, unggah gambar contoh (JPG/PNG < 2MB), lalu kirim. | Sistem menerima unggahan, menampilkan notifikasi berhasil, dan status pembayaran berubah menjadi menunggu verifikasi kasir. | [ ] Lulus<br>[ ] Gagal | |
| **UAT-04** | Registrasi / Login Customer | Akun baru atau akun demo | 1. Buka `/register` dan daftar akun baru (atau gunakan tombol **Masuk dengan Google** lalu lengkapi nomor HP).<br>2. Atau login memakai akun demo Customer. | Pengguna berhasil masuk dan diarahkan ke `/customer/dashboard`. | [ ] Lulus<br>[ ] Gagal | |
| **UAT-05** | Dashboard & Riwayat Transaksi Customer | Login sebagai Customer | 1. Buka menu **Dashboard** dan **Riwayat Transaksi** (`/customer/transactions`).<br>2. Cek daftar cucian beserta status pembayarannya. | Hanya transaksi milik akun Customer tersebut yang tampil beserta status cucian dan rincian biayanya. | [ ] Lulus<br>[ ] Gagal | |
| **UAT-06** | Pengajuan Tiket Komplain & Foto | Login sebagai Customer & punya transaksi | 1. Buka menu **Komplain** -> **Buat Komplain** (`/customer/complaints/create`).<br>2. Pilih nota transaksi, isi deskripsi kendala, unggah 1 foto contoh, lalu kirim.<br>3. Buka detail komplain yang baru dibuat. | Tiket komplain tersimpan dengan status awal *Menunggu* dan foto kendala dapat dilihat pada halaman detail komplain. | [ ] Lulus<br>[ ] Gagal | |
| **UAT-07** | Pengaturan Profil Customer | Login sebagai Customer | 1. Buka menu **Profil** (`/customer/profile`).<br>2. Ubah nama/alamat/nomor HP lalu simpan. | Data profil terbarui dengan pesan sukses tanpa error. | [ ] Lulus<br>[ ] Gagal | |

### B. Modul Operasional Kasir (Staff)

| ID | Modul / Fitur | Prasyarat | Langkah Pengujian | Hasil yang Diharapkan (Expected Result) | Status (Lulus/Gagal) | Catatan / Bukti |
| :--- | :--- | :--- | :--- | :--- | :---: | :--- |
| **UAT-08** | Login Staff & Dashboard Kasir | Akun demo Staff | 1. Buka `/login` dan masuk dengan akun Staff.<br>2. Amati ringkasan di `/staff/dashboard`. | Berhasil masuk ke area Staff dan menampilkan ringkasan antrean/transaksi operasional. | [ ] Lulus<br>[ ] Gagal | |
| **UAT-09** | Tambah Data Pelanggan | Login sebagai Staff | 1. Buka menu **Pelanggan** (`/staff/customers`).<br>2. Tambah pelanggan baru dengan nama dummy dan nomor HP valid (misal `085700001122`). | Pelanggan baru muncul di daftar dan bisa dipilih saat membuat transaksi POS. | [ ] Lulus<br>[ ] Gagal | |
| **UAT-10** | Buat Transaksi POS Baru | Login sebagai Staff | 1. Buka **Transaksi Baru** (`/staff/transactions/create`).<br>2. Pilih pelanggan, tambahkan 1-2 layanan, isi berat/jumlah, pilih metode bayar, lalu klik simpan (coba klik cepat). | Transaksi berhasil dibuat **hanya satu kali** (tidak dobel), kode nota `TRX-...` terbentuk, dan diarahkan ke detail transaksi. | [ ] Lulus<br>[ ] Gagal | |
| **UAT-11** | Cetak Struk Thermal & Update Status Cucian | Punya transaksi di area Staff | 1. Dari detail transaksi, klik **Cetak Struk** (`/staff/transactions/{id}/print`).<br>2. Kembali ke detail transaksi, ubah status cucian ke tahap berikutnya (misal Diterima -> Dicuci). | Pratinjau struk 58mm/80mm tampil rapi lengkap dengan QR code nota; status cucian berhasil berpindah dan tersimpan. | [ ] Lulus<br>[ ] Gagal | |
| **UAT-12** | Verifikasi Bukti Pembayaran Digital | Ada bukti bayar berstatus menunggu | 1. Buka menu **Pembayaran** (`/staff/payments`).<br>2. Buka detail bukti bayar, periksa foto struk, lalu klik **Setujui** atau **Tolak** dengan catatan. | Foto bukti bayar tampil jelas; status pembayaran berubah sesuai keputusan kasir dan status lunas transaksi ikut diperbarui jika disetujui. | [ ] Lulus<br>[ ] Gagal | |
| **UAT-13** | Tindak Lanjut Komplain & Batasan Hak Akses Staff | Login sebagai Staff | 1. Buka `/staff/complaints`, pilih 1 tiket, ubah status ke *Diproses*/*Selesai* + isi tanggapan.<br>2. Ketik manual URL `/admin/reports` di address bar browser. | Status komplain berhasil diperbarui. Saat mencoba membuka `/admin/reports`, sistem **menolak akses** (403 Forbidden). | [ ] Lulus<br>[ ] Gagal | |

### C. Modul Manajemen & Pelaporan (Administrator)

| ID | Modul / Fitur | Prasyarat | Langkah Pengujian | Hasil yang Diharapkan (Expected Result) | Status (Lulus/Gagal) | Catatan / Bukti |
| :--- | :--- | :--- | :--- | :--- | :---: | :--- |
| **UAT-14** | Login Admin & Dashboard Ringkasan | Akun demo Admin | 1. Masuk via `/login` menggunakan akun Admin.<br>2. Periksa metrik KPI di `/admin/dashboard`. | Berhasil masuk ke Dashboard Admin dengan data ringkasan operasional & omzet tampil akurat. | [ ] Lulus<br>[ ] Gagal | |
| **UAT-15** | Kelola Master Layanan (CRUD & Toggle) | Login sebagai Admin | 1. Buka **Layanan** (`/admin/services`).<br>2. Tambah 1 layanan uji (nama, tarif, estimasi durasi), edit tarifnya, lalu coba nonaktifkan/aktifkan lewat tombol toggle. | Layanan baru tersimpan, perubahan tarif tampil, dan status aktif/nonaktif berubah tanpa error. | [ ] Lulus<br>[ ] Gagal | |
| **UAT-16** | Manajemen Pengguna & Toggle Status | Login sebagai Admin | 1. Buka **Pengguna** (`/admin/users`).<br>2. Tambah 1 akun Staff uji coba, lalu uji tombol nonaktifkan/aktifkan status akun tersebut. | Akun berhasil dibuat dan status aktif/nonaktif berubah (akun nonaktif tidak dapat login). | [ ] Lulus<br>[ ] Gagal | |
| **UAT-17** | Filter Laporan Keuangan & Operasional | Login sebagai Admin | 1. Buka **Laporan** (`/admin/reports`).<br>2. Pilih rentang tanggal awal dan tanggal akhir (termasuk hari ini) lalu klik filter. | Tabel transaksi dan total agregasi omzet menampilkan seluruh transaksi dalam rentang tanggal tersebut (termasuk transaksi hari terakhir). | [ ] Lulus<br>[ ] Gagal | |
| **UAT-18** | Ekspor Laporan (PDF, Excel, CSV) | Login sebagai Admin | 1. Pada halaman `/admin/reports`, klik tombol ekspor **PDF**, **Excel**, dan **CSV** satu per satu.<br>2. Buka file hasil unduhan. | Ketiga format berkas berhasil terunduh tanpa error, tidak kosong, dan kolom angka/teks terbaca rapi. | [ ] Lulus<br>[ ] Gagal | |

---

## Bagian 3: Draft Struktur Google Form (Siap Salin)

Buat Google Form baru dengan judul: **`UAT (User Acceptance Testing) — Aplikasi Laundry CUCI.IN`**

**Deskripsi Form:**
> Terima kasih telah membantu menguji aplikasi **CUCI.IN** (`https://portal-cuciin.web.id`).  
> Pengujian ini bertujuan memastikan seluruh fitur berjalan sesuai kebutuhan pengguna sebelum rilis akhir. Estimasi waktu pengisian: **5-10 menit**.  
> **Catatan Privasi:** Harap gunakan data contoh (nama/nomor HP/gambar dummy), bukan data pribadi atau bukti transfer asli.

### Section 1: Identitas Responden & Pemilihan Peran
1. **Nama Lengkap** *(Short answer, Wajib)*
2. **NIM / Kelas (Opsional)** *(Short answer)*
3. **Perangkat & Browser yang Digunakan** *(Multiple choice, Wajib)*
   - Laptop/PC — Chrome / Edge
   - Laptop/PC — Firefox / Safari
   - Smartphone Android — Chrome / Browser lain
   - Smartphone iOS — Safari / Chrome
4. **Peran yang Anda Uji pada Sesi Ini** *(Multiple choice, Wajib — aktifkan "Go to section based on answer")*
   - Guest & Customer -> *Lanjut ke Section 2A*
   - Staff / Kasir -> *Lanjut ke Section 2B*
   - Administrator -> *Lanjut ke Section 2C*

### Section 2A: Pengujian Fungsional — Guest & Customer
*(Setelah selesai section ini, arahkan ke **Section 3**)*
Gunakan tipe **Multiple Choice Grid** (Wajib diisi per baris):
- **Kolom:** `Berhasil (Lulus)` | `Gagal / Error` | `Tidak Dicoba`
- **Baris:**
  1. `UAT-01: Membuka halaman utama & menghitung biaya di kalkulator estimasi`
  2. `UAT-02: Melacak status cucian tanpa login di /lookup memakai kode nota`
  3. `UAT-03: Mengunggah bukti pembayaran via /lookup dengan 4 digit akhir HP`
  4. `UAT-04: Mendaftar akun baru / Login (biasa atau Google) sebagai Customer`
  5. `UAT-05: Melihat dashboard dan daftar riwayat transaksi di area Customer`
  6. `UAT-06: Mengajukan tiket komplain beserta unggah foto kendala`
  7. `UAT-07: Memperbarui data profil Customer`
- **Pertanyaan Tambahan:** `Jika ada skenario yang Gagal/Error, jelaskan kendalanya di sini` *(Paragraph, Opsional)*

### Section 2B: Pengujian Fungsional — Staff / Kasir
*(Setelah selesai section ini, arahkan ke **Section 3**)*
Gunakan tipe **Multiple Choice Grid** (Wajib diisi per baris):
- **Kolom:** `Berhasil (Lulus)` | `Gagal / Error` | `Tidak Dicoba`
- **Baris:**
  1. `UAT-08: Login sebagai Staff dan membuka Dashboard Kasir`
  2. `UAT-09: Menambahkan data pelanggan baru`
  3. `UAT-10: Membuat transaksi baru di halaman POS (tidak terjadi transaksi dobel)`
  4. `UAT-11: Membuka pratinjau cetak struk thermal & mengubah status cucian`
  5. `UAT-12: Memverifikasi (Setujui/Tolak) bukti pembayaran digital pelanggan`
  6. `UAT-13: Memperbarui status tiket komplain & memastikan akses /admin/reports ditolak (403)`
- **Pertanyaan Tambahan:** `Jika ada skenario yang Gagal/Error, jelaskan kendalanya di sini` *(Paragraph, Opsional)*

### Section 2C: Pengujian Fungsional — Administrator
*(Setelah selesai section ini, arahkan ke **Section 3**)*
Gunakan tipe **Multiple Choice Grid** (Wajib diisi per baris):
- **Kolom:** `Berhasil (Lulus)` | `Gagal / Error` | `Tidak Dicoba`
- **Baris:**
  1. `UAT-14: Login sebagai Admin dan melihat ringkasan KPI Dashboard`
  2. `UAT-15: Menambah, mengedit, dan toggle status aktif/nonaktif master layanan`
  3. `UAT-16: Menambah akun pengguna baru dan toggle status aktif/nonaktif`
  4. `UAT-17: Memfilter laporan operasional & keuangan berdasarkan rentang tanggal`
  5. `UAT-18: Mengunduh laporan dalam format PDF, Excel, dan CSV`
- **Pertanyaan Tambahan:** `Jika ada skenario yang Gagal/Error, jelaskan kendalanya di sini` *(Paragraph, Opsional)*

### Section 3: Evaluasi Usability — System Usability Scale (SUS)
Gunakan tipe **Linear Scale (1 = Sangat Tidak Setuju, 5 = Sangat Setuju)** atau **Multiple Choice Grid (1 sampai 5)** untuk 10 pernyataan standar SUS berikut (semua Wajib):

1. Saya rasa saya akan sering menggunakan aplikasi CUCI.IN ini jika dibutuhkan.
2. Saya merasa aplikasi ini terlalu rumit padahal seharusnya bisa lebih sederhana.
3. Saya merasa aplikasi CUCI.IN mudah digunakan.
4. Saya merasa membutuhkan bantuan orang teknis agar dapat menggunakan aplikasi ini.
5. Saya merasa berbagai fitur dalam aplikasi ini terintegrasi dengan baik.
6. Saya merasa terlalu banyak ketidakkonsistenan (tampilan/alur) dalam aplikasi ini.
7. Saya membayangkan kebanyakan orang akan cepat belajar menggunakan aplikasi ini.
8. Saya merasa aplikasi ini sangat merepotkan/canggung untuk digunakan.
9. Saya merasa sangat percaya diri saat menggunakan aplikasi ini.
10. Saya perlu mempelajari banyak hal terlebih dahulu sebelum bisa menggunakan aplikasi ini.

> **Rumus Perhitungan Skor SUS (untuk Laporan MPSI/PMPL):**  
> - Pernyataan **ganjil (1, 3, 5, 7, 9):** `Skor - 1`  
> - Pernyataan **genap (2, 4, 6, 8, 10):** `5 - Skor`  
> - Jumlahkan seluruh nilai (maksimal 40), lalu **kalikan 2,5** -> rentang skor **0 - 100**.  
> - Patokan kelulusan standar industri: **Skor >= 68** (Layak / *Acceptable*, Grade C-A).

### Section 4: Laporan Bug, Screenshot & Saran Perbaikan
1. **Apakah Anda menemukan bug, tampilan berantakan, atau teks yang membingungkan?** *(Paragraph, Opsional)*
2. **Unggah Screenshot Kendala / Bug (jika ada)** *(File upload: Gambar/PDF, maks 5 MB, Opsional)*
3. **Saran fitur atau perbaikan prioritas untuk CUCI.IN** *(Paragraph, Opsional)*
4. **Penilaian Keseluruhan: Apakah aplikasi CUCI.IN sudah layak digunakan untuk operasional laundry?** *(Multiple choice, Wajib)*
   - Ya, sangat layak
   - Layak dengan perbaikan minor
   - Belum layak, perlu perbaikan mayor

---

## Bagian 4: Template Pesan WhatsApp Siap Share

### Opsi 1 — Gaya Santai (Grup Kelas / Teman Dekat)

```text
Halo teman-teman, minta tolong bantuannya sebentar (5-10 menit) buat uji coba (UAT) web proyek laundry kelompok kami: CUCI.IN.

Link Web: https://portal-cuciin.web.id
Link Form UAT: [TEMPEL_LINK_GOOGLE_FORM]

Silakan coba peran di bawah (boleh semua atau pilih yang sempat dicoba; yang tidak dicoba cukup pilih "Tidak Dicoba"):
1) Guest & Customer:
   - Kode Nota uji (/lookup): TRX-UAT-0001 (4 digit akhir HP: 7890)
   - Akun Customer: uat.customer@cuci.in | Pass: UatCuciin2026!
   (atau boleh coba daftar akun baru / Login Google)
2) Staff / Kasir:
   - Email: uat.staff@cuci.in | Pass: UatCuciin2026!
3) Admin:
   - Email: uat.admin@cuci.in | Pass: UatCuciin2026!

Catatan:
- Pakai nama, nomor HP, dan gambar contoh/dummy ya (jangan unggah bukti transfer atau foto pribadi asli).
- Kalau nemu error atau tampilan aneh, boleh langsung ditulis di form.
- Batas pengisian: [ISI_HARI_TANGGAL_JAM].

Terima kasih banyak sebelumnya!
```

### Opsi 2 — Gaya Semi-Formal (Untuk Responden Umum / Luar Kelompok)

```text
Permisi, perkenalkan saya [NAMA_ANDA] dari kelompok proyek CUCI.IN (D4 SIB).
Kami sedang melaksanakan tahap User Acceptance Testing (UAT) untuk aplikasi manajemen operasional laundry berbasis web dan memohon kesediaannya meluangkan waktu 5-10 menit untuk menguji sistem kami.

- Tautan Aplikasi: https://portal-cuciin.web.id
- Tautan Kuesioner UAT: [TEMPEL_LINK_GOOGLE_FORM]
- Akun Demo ([PERAN]): [EMAIL_DEMO] | Password: [ISI_PASSWORD_UAT]
- Kode Nota Uji (/lookup): [ISI_KODE_NOTA_TRX] (4 digit akhir HP: [ISI_4_DIGIT])

Mohon gunakan data contoh (dummy) saat mengisi form atau mengunggah gambar. Masukan yang diberikan sangat membantu penyempurnaan sistem kami sebelum rilis akhir.

Terima kasih atas waktu dan bantuannya.
```

---

## Bagian 5: Format Rekapitulasi & Lembar UAT Sign-Off (Untuk Laporan)

### Ringkasan Hasil Pengujian Fungsional

| Kelompok Peran | Jumlah Responden | Total Skenario | Lulus (Pass) | Gagal (Fail) | Tingkat Keberhasilan (%) |
| :--- | :---: | :---: | :---: | :---: | :---: |
| Guest & Customer (UAT-01 s.d. UAT-07) | ... | 7 | ... | ... | ...% |
| Staff / Kasir (UAT-08 s.d. UAT-13) | ... | 6 | ... | ... | ...% |
| Administrator (UAT-14 s.d. UAT-18) | ... | 5 | ... | ... | ...% |
| **Total / Rata-rata** | **...** | **18** | **...** | **...** | **...%** |

- **Rata-rata Skor SUS:** `... / 100` (Kategori: `...`)
- **Kriteria Penerimaan (Acceptance Criteria):**
  1. Seluruh skenario kritis (Login, POS, Lacak Nota, Verifikasi Pembayaran, Laporan) memiliki tingkat keberhasilan >= 90% tanpa bug blocker (Severity Critical/High).
  2. Rata-rata skor SUS >= 68 (Acceptable).

### Lembar Persetujuan (UAT Sign-Off)

| Peran | Nama | Status Persetujuan | Tanggal | Tanda Tangan |
| :--- | :--- | :--- | :---: | :---: |
| Project Leader | Maulana Ahmad Bukhori | [ ] Disetujui / [ ] Revisi | ... | |
| QA Lead | Daysyani Sophi Masayu | [ ] Disetujui / [ ] Revisi | ... | |
| Perwakilan Pengguna / Responden | ... | [ ] Disetujui / [ ] Revisi | ... | |
