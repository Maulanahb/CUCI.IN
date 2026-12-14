# Panduan Demo Presentasi CUCI.IN (Bahasa Santai & Siap Baca)

Panduan ini disusun jadi **1 cerita utuh dari awal pelanggan datang sampai cucian selesai** supaya tiap anak tinggal ikuti urutan klik dan contoh omongannya. Tidak ada istilah pemrograman yang ribet, jadi gampang dipahami dan enak dibawakan saat presentasi.

- **Link Web Utama:** `https://portal-cuciin.web.id`
- **Total Waktu:** Sekitar 10 - 12 menit (2 menitan per orang).

---

## 1. Urutan Tampil & Pembagian Tugas

```text
[1. Maulana] Buka web, kelola akun, kasir buat nota & cetak struk
      |
      v
[2. Ayin]    Atur harga layanan & unduh laporan PDF/Excel
      |
      v
[3. Nora]    Lacak cucian, upload bukti transfer & kasir setujui
      |
      v
[4. Daysyani] Halaman pelanggan, kirim & tangani komplain
      |
      v
[5. Zaky]    Ubah status cucian, ringkasan omset, keamanan login & cek sistem
```

| Urutan | Nama | Bagian yang Didemokan | Estimasi |
| :---: | :--- | :--- | :---: |
| **1** | **Maulana** | Pembuka web online, atur akun Admin/Kasir/Pelanggan, buat transaksi di Kasir, cetak struk | 2,5 menit |
| **2** | **Ayin** | Ubah harga & jenis layanan, cek kalkulator harga otomatis, unduh laporan PDF & Excel/CSV | 2,0 menit |
| **3** | **Nora** | Pelanggan lacak cucian pakai kode nota/scan QR, kirim foto bukti transfer, kasir konfirmasi lunas | 2,5 menit |
| **4** | **Daysyani** | Tampilan akun pelanggan, kirim komplain + foto noda pakaian, kasir selesaikan komplain | 2,5 menit |
| **5** | **Zaky** | Jalankan status cucian sampai diambil, tunjukkan ringkasan omset, coba keamanan salah password, bukti pengecekan sistem | 2,5 menit |

---

## 2. Persiapan 15 Menit Sebelum Maju

**Buka 3 jendela browser sekaligus sebelum maju** supaya tidak ribet keluar-masuk akun di depan dosen:
1. **Jendela 1 (Normal):** Sudah login sebagai **Admin / Kasir** (dipakai Maulana, Ayin, Nora, Daysyani, Zaky).
2. **Jendela 2 (Profil lain):** Sudah login sebagai **Pelanggan** (dipakai Daysyani).
3. **Jendela 3 (Mode Tamu / Incognito):** Belum login, buka halaman depan `https://portal-cuciin.web.id` (dipakai Maulana di awal, Nora saat lacak tanpa login, dan Zaky saat coba salah password).

**Siapkan 2 gambar contoh di Desktop laptop:**
1. 1 gambar contoh **bukti transfer / QRIS** (untuk bagian Nora).
2. 1 gambar contoh **foto baju bernoda** (untuk bagian Daysyani).

**Akun Demo yang Disiapkan:**
- **Admin:** `admin@cuci.in` (atau akun admin demo yang aktif di server)
- **Kasir / Staff:** `staff@cuci.in`
- **Pelanggan:** `customer@cuci.in` (atas nama **Rina Wulandari**)

---

## 3. Panduan Klik & Omongan per Anak

### 1. Maulana (Pembuka, Atur Akun, Kasir & Cetak Struk)
**Menu yang dibuka:** Halaman Depan -> Login -> Manajemen Pengguna -> Transaksi Baru (Kasir) -> Cetak Struk

**Langkah klik di layar:**
1. Tunjukkan halaman depan `https://portal-cuciin.web.id` di jendela Incognito. Tunjukkan sekilas halaman Login (bisa login biasa atau pakai akun Google khusus pelanggan).
2. Pindah ke jendela Admin, buka menu **Pengguna / User** (`/admin/users`):
   - Tunjukkan daftar akun yang sudah dibedakan hak aksesnya: Admin, Staff/Kasir, dan Pelanggan.
   - Tunjukkan tombol **Aktif / Nonaktif** (kalau ada karyawan keluar, akunnya tinggal dinonaktifkan supaya tidak bisa masuk lagi).
3. Buka menu **Transaksi Baru / Kasir** (`/staff/transactions/create`):
   - Pilih pelanggan **Rina Wulandari**.
   - Pilih 2 jenis layanan (misal: **Cuci + Setrika 3 Kg** dan **Cuci Bedcover 1 Pcs**). Tunjukkan total harga langsung terhitung otomatis.
   - Pilih pembayaran **Bayar Nanti / DP dulu** (jangan langsung lunas tunai semua, supaya nota ini bisa dipakai Nora untuk kirim bukti transfer).
   - Klik **Simpan / Proses Transaksi** (jelaskan tombol otomatis terkunci sesaat ketika diproses, jadi meskipun kasir tidak sengaja klik dua kali atau internet lambat, nota tidak akan dobel).
4. Klik **Cetak Nota** (`/staff/transactions/{id}/print`):
   - Tunjukkan tampilan struk kasir lengkap dengan **kode nota (`TRX-XXXX`)** dan **QR Code**.
   - **Salin atau ingat kode `TRX-XXXX` ini** untuk dipakai Nora.

**Contoh omongan santai:**
> "Selamat pagi/siang Bapak/Ibu. Ini aplikasi CUCI.IN yang sudah online dan bisa langsung dibuka lewat browser. Di sini tiap pengguna dibedakan aksesnya sebagai Admin, Kasir, dan Pelanggan, bahkan Admin bisa menonaktifkan akun karyawan sewaktu-waktu. Sekarang saya contohkan alur kasir saat ada pelanggan atas nama Ibu Rina datang membawa cucian kiloan dan bedcover. Totalnya otomatis terhitung, dan saat tombol simpan ditekan, sistem otomatis mencegah nota dobel kalau internet sedang lambat atau terklik dua kali. Setelah tersimpan, kasir langsung bisa cetak struk yang sudah ada kode nota dan QR Code-nya."

**Kalimat oper ke Ayin:**
> "Nah, daftar layanan dan harga yang tadi muncul di kasir bisa diatur sendiri oleh pemilik laundry, dan semua transaksi ini langsung masuk ke laporan keuangan. Bagian pengaturan layanan dan laporan akan dilanjutkan oleh Ayin."

---

### 2. Ayin (Atur Layanan & Unduh Laporan)
**Menu yang dibuka:** Katalog Layanan -> Kalkulator di Halaman Depan -> Laporan

**Langkah klik di layar:**
1. Di jendela Admin, buka menu **Layanan** (`/admin/services`):
   - Tunjukkan daftar paket cucian (ada yang per kilo, ada yang per potong/pcs, ada juga paket kilat/express).
   - Klik **Edit** di salah satu layanan, coba ubah harga atau lama pengerjaannya, lalu klik **Simpan**.
2. Pindah sebentar ke halaman depan (`/#estimasi`) dan refresh:
   - Tunjukkan bahwa harga yang baru diubah tadi langsung ikut berubah di kalkulator perkiraan biaya di halaman depan.
3. Kembali ke jendela Admin, buka menu **Laporan** (`/admin/reports`):
   - Pilih rentang tanggal transaksi (jelaskan menu laporan ini khusus Admin, kasir tidak bisa buka).
   - Klik **Unduh PDF** -> buka sebentar file PDF-nya untuk menunjukkan rekap laporan siap cetak.
   - Klik **Unduh Excel / CSV** -> buka sebentar filenya untuk menunjukkan data rapi dan siap diolah, serta aman dari karakter aneh di spreadsheet.

**Contoh omongan santai:**
> "Terima kasih Maulana. Di menu Layanan ini, Admin bisa leluasa mengubah harga, minimal berat pesanan, estimasi jam selesai, maupun menandai layanan kilat. Begitu diubah, tarif di kasir maupun di kalkulator perkiraan biaya halaman depan langsung ikut terbarui otomatis. Selanjutnya di menu Laporan, Admin bisa memfilter transaksi berdasarkan tanggal tertentu, lalu mengunduh rekapnya dalam bentuk PDF yang siap dicetak maupun Excel dan CSV untuk pembukuan. Menu laporan ini juga dibatasi hanya bisa dibuka oleh Admin."

**Kalimat oper ke Nora:**
> "Setelah nota dicetak dan masuk pembukuan, bagaimana caranya pelanggan mengecek cuciannya dari rumah dan mengirim bukti transfer? Selanjutnya akan didemokan oleh Nora."

---

### 3. Nora (Lacak Cucian, Kirim Bukti Transfer & Kasir Setujui)
**Menu yang dibuka:** Halaman Depan -> Lacak Cucian (`/lookup`) -> Verifikasi Pembayaran (`/staff/payments`)

**Langkah klik di layar:**
1. Buka jendela **Incognito (tanpa login)** di halaman depan `https://portal-cuciin.web.id`:
   - Ketik **kode nota `TRX-XXXX`** dari Maulana tadi di kolom lacak cucian, lalu klik **Lacak**.
   - Tunjukkan pelanggan langsung bisa melihat progres cuciannya tanpa perlu login dulu.
   - Klik sebentar tombol **Scan QR** untuk memperlihatkan pelanggan juga bisa langsung scan QR yang ada di struk.
   - *(Opsional kalau dosen tanya soal data pelacakan: tunjukkan bahwa nama dan nomor HP pelanggan di tampilan publik sengaja disamarkan sebagian supaya data pribadi tetap aman.)*
2. Masih di halaman detail nota yang belum lunas tadi:
   - Pilih metode bayar **Transfer Bank** atau **QRIS**.
   - Pilih file gambar bukti transfer dari Desktop, lalu klik **Kirim Bukti Pembayaran**.
   - Tunjukkan statusnya berubah jadi **Menunggu Verifikasi**.
3. Pindah ke jendela **Admin/Kasir**, buka menu **Verifikasi Pembayaran** (`/staff/payments`):
   - Tunjukkan kiriman bukti bayar dari Ibu Rina langsung masuk antrean kasir.
   - Klik tombol lihat foto bukti bayarnya.
   - Klik tombol **Setujui / Approve** -> tunjukkan status tagihan otomatis berubah menjadi **Lunas** (sambil sebutkan kalau fotonya tidak sesuai, kasir juga bisa klik **Tolak** dengan alasan).

**Contoh omongan santai:**
> "Terima kasih Ayin. Dari sisi pelanggan, tanpa perlu login pun mereka bisa langsung memantau status cucian cukup dengan memasukkan kode nota atau scan QR Code di struk. Data pribadi seperti nomor HP juga disamarkan agar aman. Karena tadi Ibu Rina belum melunasi pembayaran, di halaman ini pelanggan bisa langsung memilih metode Transfer atau QRIS dan mengunggah foto bukti bayarnya. Setelah terkirim, di layar kasir langsung muncul di daftar Verifikasi Pembayaran. Kasir cukup mengecek fotonya lalu klik Setujui, dan status transaksi otomatis berubah menjadi Lunas."

**Kalimat oper ke Daysyani:**
> "Pembayarannya sudah lunas. Lalu bagaimana kalau pelanggan punya akun sendiri dan ingin mengajukan keluhan, misalnya baju masih bernoda setelah dicuci? Alur halaman pelanggan dan komplain akan dilanjutkan oleh Daysyani."

---

### 4. Daysyani (Halaman Pelanggan & Pengaduan / Komplain)
**Menu yang dibuka:** Dashboard Pelanggan -> Pengaduan -> Daftar Komplain Admin/Kasir

**Langkah klik di layar:**
1. Pindah ke **Jendela 2 (sudah login sebagai Rina Wulandari)**:
   - Tunjukkan **Dashboard Pelanggan** (`/customer/dashboard`): ada ringkasan cucian yang sedang berjalan dan riwayat pesanan sebelumnya.
2. Buka menu **Pengaduan -> Buat Pengaduan** (`/customer/complaints/create`):
   - Pilih salah satu nota cucian yang sudah selesai.
   - Isi keterangan keluhan (misal: *"Masih ada noda di bagian kerah baju"*).
   - Pilih foto contoh noda pakaian dari Desktop, lalu klik **Kirim Pengaduan**.
   - Tunjukkan tiket pengaduan baru muncul dengan status **Menunggu**.
   - Jelaskan singkat: foto keluhan ini disimpan di tempat khusus yang terkunci — **hanya pemilik nota dan kasir yang boleh melihat**, pelanggan lain tidak bisa mengintip meskipun tahu link-nya.
3. Pindah ke jendela **Admin/Kasir**, buka menu **Pengaduan / Komplain** (`/admin/complaints`):
   - Buka pengaduan yang baru dikirim Ibu Rina.
   - Tunjukkan kasir bisa melihat foto buktinya.
   - Ubah status pengaduan dari **Menunggu -> Diproses -> Selesai**, lalu isi catatan penyelesaian (misal: *"Pakaian sudah dicuci ulang gratis dan siap diambil"*), klik **Simpan**.

**Contoh omongan santai:**
> "Terima kasih Nora. Bagi pelanggan yang memiliki akun, mereka punya halaman khusus untuk memantau seluruh riwayat cucian dan status pembayarannya. Jika ada kendala, misalnya baju masih ada noda, pelanggan cukup masuk ke menu Pengaduan, pilih nomor notanya, tulis keluhan, dan lampirkan foto bukti. Ukuran foto otomatis diringankan sistem dan disimpan secara privat, sehingga hanya pemilik cucian dan pihak laundry yang bisa membuka fotonya. Di sisi kasir, pengaduan langsung masuk ke daftar komplain untuk ditindaklanjuti dari status Menunggu, Diproses, sampai Selesai lengkap dengan catatan penyelesaiannya."

**Kalimat oper ke Zaky:**
> "Seluruh alur dari transaksi sampai komplain sudah berjalan. Terakhir, untuk melihat bagaimana proses cucian dikawal sampai diambil, ringkasan omset pemilik, keamanan login, dan hasil pengecekan sistem, akan ditutup oleh Zaky."

---

### 5. Zaky (Alur Status Cucian, Ringkasan Omset, Keamanan Login & Cek Sistem)
**Menu yang dibuka:** Detail Transaksi -> Dashboard Admin -> Halaman Login (Incognito) -> Layar Terminal

**Langkah klik di layar:**
1. Di jendela Admin, buka detail transaksi `TRX-XXXX` yang dibuat Maulana tadi (`/admin/transactions/{id}`):
   - Tunjukkan bahwa alur pengerjaan cucian harus urut: **Diterima -> Diproses -> Selesai -> Diambil**.
   - Klik **Mulai Proses** lalu **Selesai Cuci**, tunjukkan tombol **Tandai Diambil** baru muncul setelah cucian benar-benar selesai diproses (jadi kasir tidak salah klik diambil padahal belum dicuci).
   - Sebutkan sekilas: kalau pelanggan mencuci di bawah berat minimal, sistem juga otomatis menghitung sesuai minimal order.
2. Buka menu **Dashboard Admin** (`/admin/dashboard`):
   - Tunjukkan kartu ringkasan omset, jumlah transaksi aktif, cucian selesai, serta perbandingan pembayaran **Tunai dan Non-Tunai**.
   - Jelaskan semua angka ini dihitung langsung dari database sehingga cepat dan tetap akurat sampai akhir hari.
3. Pindah ke jendela **Incognito** ke halaman **Login** (`/login`) untuk tes keamanan:
   - **PENTING:** Pakai email pura-pura seperti `tes.keamanan@cuci.in`, **jangan** pakai `admin@cuci.in` atau `staff@cuci.in` supaya akun demo tidak ikut terkunci.
   - Ketik password sembarang dan klik **Masuk** sebanyak **5 kali**.
   - Pada percobaan **ke-6**, tunjukkan sistem otomatis memblokir sementara dan muncul peringatan terlalu banyak percobaan — bukti akun aman dari percobaan tebak-tebakan password.
4. Buka **Terminal** di laptop sebagai penutup:
   - Jalankan perintah pengecekan otomatis:
     ```powershell
     php artisan test --compact --filter="AuthRateLimitTest|IdempotencyTransactionTest|CustomerComplaintTest|TrackingApiTest|ReportExportTest"
     ```
   - Tunjukkan semua baris hasil pengecekan berwarna **hijau (lulus semua)** tanpa ada error.

**Contoh omongan santai:**
> "Terima kasih Daysyani. Di detail transaksi, sistem mengawal alur cucian secara berurutan dari Diterima, Diproses, Selesai, baru bisa ditandai Diambil agar tidak ada langkah yang terlewat. Semua data transaksi langsung dirangkum di Dashboard Admin ini—mulai dari total omset, cucian aktif, sampai perbandingan pembayaran tunai dan non-tunai. Dari sisi keamanan, kalau ada orang mencoba menebak-nebak password di halaman login sampai 5 kali salah, percobaan keenam otomatis ditahan sementara oleh sistem. Sebagai bukti terakhir, seluruh fitur utama dan keamanan ini juga sudah kami uji secara otomatis dan seluruhnya lulus tanpa kendala. Sekian demo dari kelompok CUCI.IN, terima kasih."

---

## 4. Kalau Waktunya Mepet / Internet Lemot (Rencana Darurat)

- **Kalau internet kampus lemot:** Langsung pindah ke aplikasi versi lokal di laptop (`Laragon`), tampilannya 100% sama.
- **Kalau kamera laptop tidak bisa buka QR Scanner (bagian Nora):** Tidak apa-apa, cukup ketik langsung kode `TRX-XXXX` dari Maulana di kolom pelacakan.
- **Kalau dosen minta cepat (cuma dikasih 6-7 menit):**
  - Maulana langsung buat nota + cetak struk (lewati menu Pengguna).
  - Ayin cukup ubah 1 harga layanan + unduh 1 file laporan saja (PDF atau Excel).
  - Nora langsung lacak kode nota -> upload bukti bayar -> kasir setujui.
  - Daysyani langsung kirim komplain pakai nota yang sudah ada -> kasir ubah ke Selesai.
  - Zaky langsung tunjukkan Dashboard omset -> coba blokir login -> tunjukkan hasil test hijau.
