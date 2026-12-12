# Buku Panduan Pengguna (Manual Book) — Sistem Informasi Manajemen Laundry CUCI.IN

**Aplikasi** [https://portal-cuciin.web.id](https://portal-cuciin.web.id)

| Nama | Tanggung jawab pengembangan |
| --- | --- |
| Maulana Ahmad Bukhori | Koordinasi proyek, hak akses pengguna, POS, dan cetak nota |
| Muh. Zaky Dawamul Busro | Arsitektur aplikasi, pengolahan laporan, dan stabilisasi operasional |
| Daysyani Sophi Masayu | Dasbor pelanggan, pengaduan, dan pengujian regresi |
| Gargarina Nanda Iswati | Katalog layanan, ekspor laporan, dan kontrak API |
| Nayla Annora Nobel Widyonarko | Bukti pembayaran, verifikasi kasir, dan API pelacakan |

## Daftar Isi

1. [Bab 1 — Pendahuluan](#bab-1-pendahuluan) · Gambaran sistem, perangkat, dan hak akses.
2. [Bab 2 — Panduan Akses dan Autentikasi](#bab-2-panduan-akses-dan-autentikasi) · Akses, registrasi, masuk, atur ulang kata sandi, dan keluar.
3. [Bab 3 — Panduan Pelanggan](#bab-3-panduan-pelanggan) · Pelacakan nota, bukti bayar, riwayat, pengaduan, dan profil.
4. [Bab 4 — Panduan Kasir dan Staf Operasional](#bab-4-panduan-kasir-dan-staf-operasional) · Meja kasir, POS, cetak nota, status cucian, dan verifikasi.
5. [Bab 5 — Panduan Admin dan Owner](#bab-5-panduan-admin-dan-owner) · Layanan, pelanggan, pengguna, tindak lanjut, dan laporan.
6. [Bab 6 — Referensi API Pelacakan Publik](#bab-6-referensi-api-pelacakan-publik) · Parameter, contoh JSON, dan kode respons.
7. [Bab 7 — Pemecahan Masalah dan FAQ](#bab-7-pemecahan-masalah-dan-faq) · Kendala umum dan langkah penanganan.

## Bab 1. Pendahuluan

### 1.1 Gambaran sistem dan tujuan panduan

CUCI.IN mencatat pesanan laundry sejak nota dibuat hingga cucian diserahkan. Pelanggan dapat melacak cucian dan mengirim bukti bayar. Pelanggan berakun juga dapat melihat riwayat dan mengajukan pengaduan. Kasir menangani transaksi harian, sedangkan Administrator mengelola akses, tarif, dan laporan. Gunakan bab yang sesuai dengan pekerjaan Anda.

### 1.2 Perangkat dan prasyarat

| Kebutuhan | Keterangan |
| --- | --- |
| Perangkat | Komputer, tablet, atau ponsel dengan koneksi internet. Komputer memudahkan penggunaan POS dan pencetakan nota. |
| Peramban | Gunakan peramban modern, seperti Chrome, Edge, Firefox, atau Safari. Aktifkan JavaScript dan izinkan kuki untuk masuk. |
| Kamera | Diperlukan jika memakai **Pindai QR**. Beri izin kamera pada situs saat diminta. |
| Akses akun | Siapkan alamat surel aktif untuk registrasi dan pemulihan kata sandi. Gunakan nomor seluler yang tercatat di outlet agar riwayat dapat ditautkan. |
| Printer termal | Opsional bagi kasir. Hubungkan printer ke perangkat dan siapkan kertas 58 mm atau 80 mm sesuai printer. |

### 1.3 Matriks hak akses

Peran akun di aplikasi adalah Pelanggan (`customer`), Staf / Kasir (`staff`), dan Administrator (`admin`). Guest berarti pengunjung tanpa sesi masuk. Owner memperoleh akses melalui akun Administrator. Tanda — berarti fitur tidak tersedia dengan hak akses pada kolom tersebut.

| Fitur | Guest / publik | Customer | Kasir | Admin | Owner |
| --- | --- | --- | --- | --- | --- |
| Lacak nota dan pindai QR | Ya, lihat Bab 3 | Ya | Ya | Ya | Ya |
| Unggah bukti Transfer Bank / QRIS | Melalui pelacakan | Nota sendiri atau jalur publik | Saat mencatat pembayaran | Saat mencatat pembayaran | Saat mencatat pembayaran |
| Dasbor, riwayat, dan profil pelanggan | — | Milik sendiri | — | — | — |
| Ajukan dan pantau pengaduan | — | Milik sendiri | — | — | — |
| Dasbor staf **Meja Kasir** | — | — | Ya | — | — |
| Dasbor Administrator | — | — | — | Ya | Ya |
| POS, catat pembayaran, cetak, dan ubah status cucian | — | — | Ya | Ya | Ya |
| Tinjau bukti dan tindak lanjuti pengaduan | — | — | Ya | Ya | Ya |
| Kelola data pelanggan outlet | — | — | Ya | Ya | Ya |
| Katalog layanan operasional | — | — | Lihat | Kelola | Kelola |
| Kelola pengguna dan peran | — | — | — | Ya | Ya |
| Lihat dan ekspor laporan | — | — | — | Ya | Ya |

## Bab 2. Panduan Akses dan Autentikasi

### 2.1 Membuka aplikasi

1. Buka [alamat produksi CUCI.IN](https://portal-cuciin.web.id) pada peramban.
2. Pilih **Masuk** untuk menggunakan akun atau **Lacak Cucian** untuk mencari nota tanpa masuk. Pada tampilan seluler, buka navigasi bila pilihan tersebut terlipat.

**Hasil yang diharapkan.** Pengunjung melihat halaman publik dan dapat membuka halaman masuk atau pelacakan. Pengguna yang masih masuk diarahkan ke dasbor sesuai perannya.

![Gambar 2.1: Beranda publik](images/manual-book/gambar-2-1-beranda-publik.png)
*Gambar 2.1: Beranda publik*

### 2.2 Mendaftarkan akun pelanggan

1. Dari **Masuk**, pilih **Daftar Pelanggan**. Halaman registrasi berada di `/register`.
2. Isi **Nama Lengkap**, **Nomor WhatsApp / HP**, dan **Email**. Isi **Alamat (Opsional)** bila diperlukan. Gunakan nomor seluler Indonesia, misalnya `081234567890`, dan alamat surel yang belum digunakan untuk akun lain.
3. Isi **Password** dengan sedikitnya delapan karakter. Ketik kata sandi yang sama di **Konfirmasi Password**.
4. Selesaikan pemeriksaan keamanan jika tampil, lalu pilih **Daftar Sekarang**.

**Hasil yang diharapkan.** Akun dan profil Pelanggan dibuat, lalu dasbor terbuka di `/customer/dashboard`. Alur Google pada bagian 2.4 dapat menautkan profil outlet yang belum memiliki akun.

![Gambar 2.2: Daftar Akun Pelanggan](images/manual-book/gambar-2-2-daftar-akun-pelanggan.png)
*Gambar 2.2: Daftar Akun Pelanggan*

### 2.3 Masuk dengan surel dan kata sandi

1. Buka **Masuk** (`/login`).
2. Isi **Email** dan **Password**. Gunakan **Ingat saya** hanya pada perangkat pribadi bila sesi perlu dipertahankan.
3. Selesaikan pemeriksaan keamanan jika tampil, lalu pilih **Masuk**.

**Hasil yang diharapkan.** Akun aktif diarahkan ke `/customer/dashboard`, `/staff/dashboard`, atau `/admin/dashboard` sesuai peran. Sistem membatasi pengiriman formulir masuk hingga lima kali per menit untuk kombinasi alamat surel dan alamat IP. Permintaan keenam dalam jendela batas dapat menghasilkan HTTP 429. Tunggu sesuai waktu yang ditampilkan sebelum mencoba lagi.

![Gambar 2.3: Masuk ke CUCI.IN](images/manual-book/gambar-2-3-masuk-cuci-in.png)
*Gambar 2.3: Masuk ke CUCI.IN*

### 2.4 Masuk atau mendaftar dengan Google

1. Pilih **Masuk dengan Google** pada halaman masuk atau **Daftar dengan Google** pada halaman registrasi.
2. Pilih akun Google yang akan digunakan. Opsi ini tersedia untuk akun Pelanggan.
3. Jika halaman **Lengkapi Nomor WhatsApp** tampil, isi **Nomor WhatsApp / HP** dan pilih **Simpan & Lanjutkan ke Dashboard**. Untuk melengkapi nanti, gunakan **Lewati dulu, lanjut ke Dashboard**. Lengkapi profil sebelum memakai layanan yang memerlukan data pelanggan, seperti pengajuan pengaduan.

**Hasil yang diharapkan.** Dasbor pelanggan terbuka. Bila nomor cocok dengan profil outlet yang belum tertaut, riwayat transaksi pada profil itu ikut terhubung.

![Gambar 2.4: Lengkapi Nomor WhatsApp](images/manual-book/gambar-2-4-lengkapi-nomor-whatsapp.png)
*Gambar 2.4: Lengkapi Nomor WhatsApp*

### 2.5 Mengatur ulang kata sandi

1. Dari halaman masuk, pilih **Lupa Password?** untuk membuka `/forgot-password`.
2. Isi **Email Terdaftar**, selesaikan pemeriksaan keamanan bila muncul, lalu pilih **Kirim Tautan Reset Password**.
3. Buka tautan pemulihan dari surel. Periksa folder spam bila pesan belum terlihat.
4. Pada **Atur Ulang Kata Sandi**, periksa **Email Akun**, isi **Password Baru** dengan minimal delapan karakter, dan ulangi di **Ulangi Password Baru**.
5. Pilih **Simpan Kata Sandi Baru**, lalu masuk dengan kata sandi baru.

**Hasil yang diharapkan.** Kata sandi berubah dan halaman **Masuk ke CUCI.IN** terbuka kembali. Jaga kerahasiaan tautan pemulihan dan kata sandi.

![Gambar 2.5: Lupa Kata Sandi dan Atur Ulang Kata Sandi](images/manual-book/gambar-2-5-lupa-dan-atur-ulang-kata-sandi.png)
*Gambar 2.5: Lupa Kata Sandi dan Atur Ulang Kata Sandi*

### 2.6 Mengakhiri sesi

1. Buka navigasi akun. Pada layar kecil, buka menu bila tombol belum terlihat.
2. Pilih **Keluar**. Akhiri sesi setelah memakai perangkat bersama.

**Hasil yang diharapkan.** Halaman masuk terbuka dengan pesan “Anda telah berhasil keluar dari sistem.”

![Gambar 2.6: Navigasi pengguna](images/manual-book/gambar-2-6-navigasi-keluar.png)
*Gambar 2.6: Navigasi pengguna*

## Bab 3. Panduan Pelanggan

### 3.1 Melacak cucian tanpa masuk

**Dengan nomor nota**

1. Dari beranda pilih **Lacak Cucian**, atau buka `/lookup`.
2. Salin kode lengkap dari nota ke **Masukkan Kode Transaksi / Nomor Nota**, misalnya `TRX-0001`.
3. Isi **4 Digit Terakhir No. HP** dengan empat angka terakhir nomor yang tercatat pada nota, termasuk nol di awal bila ada.
4. Pilih **Cek Transaksi**. Jika panel **Verifikasi 4 Digit Terakhir Nomor HP** tampil, lengkapi digit yang diminta dan ulangi pencarian.

**Dengan QR nota**

1. Pada halaman yang sama, pilih **Pindai QR** dan izinkan akses kamera.
2. Arahkan kamera ke QR pada nota cucian. Gunakan **Ganti Kamera** jika kamera yang terbuka kurang sesuai. Bila pemindaian gagal, pilih **Tutup** dan gunakan nomor nota.
3. Tunggu halaman membuka hasil pelacakan. QR pada nota berisi tautan bertoken yang dapat langsung membuka hasil.

**Hasil yang diharapkan.** Halaman menampilkan kode nota, status cucian, rincian layanan, ringkasan pembayaran, dan estimasi selesai bila tersedia. Status operasional meliputi **Diterima**, **Diproses**, **Selesai**, **Diambil**, dan **Dibatalkan**. **Selesai** berarti cucian siap diambil setelah pembayaran lunas.

![Gambar 3.1: Cek Status Cucian dan Pindai QR Nota](images/manual-book/gambar-3-1-lacak-cucian-dan-qr.png)
*Gambar 3.1: Cek Status Cucian dan Pindai QR Nota*

### 3.2 Mengirim bukti pembayaran Transfer Bank atau QRIS

Gunakan foto atau tangkapan layar JPG, JPEG, PNG, atau WEBP. Ukuran berkas maksimal 5 MB, dengan lebar dan tinggi masing-masing paling besar 4.096 piksel. Unggahan melalui riwayat pelanggan juga mensyaratkan minimal 200 × 200 piksel. Nominal minimal Rp100 dan tidak boleh melebihi sisa yang dapat diajukan. Nominal bukti yang masih menunggu verifikasi mengurangi batas pengajuan berikutnya.

**Melalui pelacakan publik**

1. Buka hasil pelacakan nota yang masih dapat menerima bukti pembayaran.
2. Pada bagian **Bayar Non-Tunai & Kirim Bukti Transfer**, pilih **Kirim Bukti Pembayaran** untuk membuka formulir.
3. Pilih **Metode Pembayaran** sesuai metode yang digunakan dan isi **Nominal Pembayaran (Rp)**.
4. Isi **Verifikasi 4 Digit Terakhir No. WhatsApp / HP Terdaftar**, termasuk saat hasil pelacakan dibuka melalui QR.
5. Gunakan **Lampirkan Foto Bukti Transfer / Struk QRIS**, lalu pilih **Kirim Bukti Pembayaran**.

**Melalui akun pelanggan**

1. Buka **Riwayat Transaksi**, cari nota milik Anda, lalu pilih **Detail**.
2. Pada bagian **Sudah Transfer / Bayar QRIS?**, pilih **Metode**, isi **Nominal (Rp)**, dan lampirkan **Foto Bukti Pembayaran**.
3. Pilih **Kirim Bukti Pembayaran**. Buka kembali detail untuk melihat **Riwayat Pembayaran**.

**Hasil yang diharapkan.** Sistem mengonfirmasi pengiriman dan bukti berstatus **Menunggu Verifikasi**. Tagihan baru berkurang setelah bukti **Terverifikasi**. Jika **Ditolak**, baca alasan yang ditampilkan dan kirim ulang bukti yang benar jika nota masih dapat menerima pembayaran.

![Gambar 3.2: Formulir bukti pembayaran publik dan pelanggan](images/manual-book/gambar-3-2-formulir-bukti-pembayaran.png)
*Gambar 3.2: Formulir bukti pembayaran publik dan pelanggan*

### 3.3 Memantau dasbor dan riwayat transaksi

1. Setelah masuk, pilih **Beranda** di area pelanggan. Periksa bagian **Cucian Sedang Berjalan** dan **Riwayat Pesanan Terbaru**.
2. Pilih **Riwayat Transaksi** (`/customer/transactions`) untuk melihat seluruh nota yang tertaut.
3. Isi **Cari Transaksi** atau pilih **Status Cucian** dan **Pembayaran**, lalu pilih **Terapkan**. Pilih **Reset** untuk menghapus filter.
4. Pilih **Detail** pada nota yang dicari untuk memeriksa rincian layanan dan riwayat pembayaran.

**Hasil yang diharapkan.** Daftar menampilkan transaksi milik akun, termasuk status cucian serta informasi pembayaran. Untuk nota yang belum tertaut, gunakan **Lacak Kode Nota** atau hubungi kasir untuk memeriksa nomor telepon yang tercatat.

![Gambar 3.3: Dasbor dan Riwayat Transaksi pelanggan](images/manual-book/gambar-3-3-dasbor-dan-riwayat-pelanggan.png)
*Gambar 3.3: Dasbor dan Riwayat Transaksi pelanggan*

### 3.4 Mengajukan pengaduan

1. Masuk sebagai Pelanggan dan pastikan profil terkait sudah tersedia. Dari **Pengaduan**, pilih **Ajukan Pengaduan** untuk membuka `/customer/complaints/create`.
2. Pada **Pilih Nota Transaksi**, pilih nota milik akun Anda. Nota **Dibatalkan** atau nota dengan pengaduan **Menunggu** atau **Diproses** tidak dapat dipakai untuk pengaduan baru.
3. Isi **Subjek / Judul Kendala** dengan 5–150 karakter dan **Rincian Kendala & Kronologi Lengkap** dengan 10–2.000 karakter.
4. Bila ada foto, gunakan **Foto Bukti Pakaian Kendala / Noda (opsional)**. Pilih JPG, JPEG, PNG, atau WEBP hingga 5 MB dan paling besar 4.096 × 4.096 piksel.
5. Pilih **Kirim Pengaduan**.

**Hasil yang diharapkan.** Sistem membuka rincian tiket dengan nomor pengaduan dan status awal **Menunggu**. Foto dapat dilihat melalui tiket oleh pelanggan pemilik serta petugas yang berwenang.

![Gambar 3.4: Formulir Pengaduan Pelanggan](images/manual-book/gambar-3-4-formulir-pengaduan-pelanggan.png)
*Gambar 3.4: Formulir Pengaduan Pelanggan*

### 3.5 Memantau tindak lanjut pengaduan

1. Buka **Pengaduan** (`/customer/complaints`). Gunakan **Cari** bila daftar panjang.
2. Pilih tiket yang sesuai. Pada panel ringkasan, pilih **Buka Halaman Lengkap** untuk membaca rincian.
3. Periksa **Tahapan Penanganan Tiket Keluhan** dan **Tanggapan Resmi Tim Staf CUCI.IN** saat tanggapan tersedia.

**Hasil yang diharapkan.** Tiket menampilkan status **Menunggu**, **Diproses**, atau **Selesai**, serta tanggapan yang sudah disimpan petugas. Gunakan tenggat pada detail tiket sebagai acuan. Saat tiket dibuat, sistem menetapkan tenggat dua hari sejak pengajuan.

![Gambar 3.5: Rincian pengaduan pelanggan](images/manual-book/gambar-3-5-rincian-pengaduan-pelanggan.png)
*Gambar 3.5: Rincian pengaduan pelanggan*

### 3.6 Memperbarui profil dan kata sandi

1. Buka **Profil Saya** (`/customer/profile`).
2. Pada **Data Diri & Alamat**, perbarui **Nama Lengkap**, **Nomor WhatsApp / HP**, atau **Alamat (Opsional)**. Pilih **Simpan Perubahan**.
3. Jika formulir **Keamanan Akun** tersedia dan kata sandi perlu diganti, isi **Kata Sandi Saat Ini**, **Kata Sandi Baru**, dan **Konfirmasi Kata Sandi Baru**, lalu pilih **Perbarui Kata Sandi**.

**Hasil yang diharapkan.** Data profil atau kata sandi diperbarui sesuai formulir yang dikirim.

![Gambar 3.6: Profil Saya](images/manual-book/gambar-3-6-profil-saya.png)
*Gambar 3.6: Profil Saya*

## Bab 4. Panduan Kasir dan Staf Operasional

### 4.1 Membaca dasbor operasional

1. Masuk dengan akun Staf / Kasir dan pilih **Dashboard** (`/staff/dashboard`).
2. Pada **Meja Kasir**, tinjau nota masuk hari ini, **Antrean Prioritas Pengerjaan**, dan **Kas Hari Ini**.
3. Pilih **Detail** pada nota untuk melanjutkan pekerjaan. Gunakan **Buka Kasir POS** untuk pesanan baru atau **Semua Nota** untuk membuka daftar transaksi.

**Hasil yang diharapkan.** Kasir dapat melihat antrean dan langsung membuka nota atau formulir transaksi baru.

![Gambar 4.1: Meja Kasir](images/manual-book/gambar-4-1-meja-kasir.png)
*Gambar 4.1: Meja Kasir*

### 4.2 Membuat transaksi di Kasir POS

1. Buka **Kasir POS** (`/staff/transactions/create`). Administrator menggunakan `/admin/transactions/create`.
2. Di **Data Pelanggan**, cari dan pilih nama atau nomor telepon pelanggan. Jika belum terdaftar, pilih **Pelanggan Baru**, isi **Nama Pelanggan**, **Nomor Telepon / WhatsApp**, dan alamat bila ada, lalu pilih **Simpan & Pilih**.
3. Pilih layanan dari **Katalog Layanan**. Gunakan **Paket Kilat** untuk menampilkan layanan kilat. Untuk menambah baris secara langsung, pilih **Tambah Baris** dan isi pilihan layanan pada baris tersebut.
4. Masukkan jumlah atau berat aktual tiap layanan dan periksa total. Jika kuantitas di bawah **Order Minimum**, sistem tetap mencatat kuantitas aktual dan menghitung tarif berdasarkan kuantitas minimum. Estimasi nota memakai durasi terlama dari layanan yang dipilih.
5. Pilih **Bayar Nanti**, **Bayar Lunas**, atau **Bayar DP**. Untuk DP, isi **Nominal DP (Uang Muka)**. Untuk Transfer Bank atau QRIS, lampirkan **Bukti Pembayaran**. Centang **Dana sudah masuk ke rekening outlet.** hanya jika dana sudah dipastikan masuk. Biarkan kosong untuk memasukkannya ke antrean verifikasi.
6. Pilih **Simpan Transaksi (Cetak Struk)** sekali, lalu tunggu. Tombol dinonaktifkan saat pengiriman berlangsung dan sistem melindungi pengiriman ulang dengan kunci transaksi. Jika hasil belum jelas karena koneksi terputus, periksa **Kelola Transaksi** sebelum membuat nota baru.

**Hasil yang diharapkan.** **Detail Transaksi** terbuka dengan pesan “Transaksi berhasil disimpan dengan kode nota …”. Nota mulai berstatus **Diterima**. Gunakan langkah 4.3 untuk mencetak.

![Gambar 4.2: Kasir POS](images/manual-book/gambar-4-2-kasir-pos.png)
*Gambar 4.2: Kasir POS*

### 4.3 Mencetak nota termal

1. Buka **Kelola Transaksi**, cari nomor nota, lalu buka **Detail Transaksi**.
2. Pilih **Cetak Nota Thermal**. Jika dialog cetak langsung muncul, tutup dialog untuk mengatur ukuran di pratinjau. Pilih **58mm** atau **80mm** sesuai kertas.
3. Pilih **Print Struk**. Pilih printer dan ukuran kertas yang sesuai pada dialog cetak peramban, lalu jalankan pencetakan.
4. Periksa nomor nota, QR pelacakan, rincian dan total tagihan pada hasil cetak sebelum menyerahkannya.

**Hasil yang diharapkan.** Printer menghasilkan nota dengan lebar yang dipilih dan QR yang dapat dipindai.

![Gambar 4.3: Pratinjau nota termal](images/manual-book/gambar-4-3-pratinjau-nota-termal.png)
*Gambar 4.3: Pratinjau nota termal*

### 4.4 Memperbarui status dan mencatat pelunasan

1. Buka nota di **Kelola Transaksi**. Pada nota **Diterima**, pilih **Mulai Cuci** ketika pengerjaan dimulai.
2. Ketika cucian siap diserahkan, pilih **Tandai Selesai** pada nota **Diproses**.
3. Jika tagihan belum lunas, pilih **Catat Pembayaran**. Isi metode dan nominal. Untuk **Tunai**, isi **Uang Diterima (Rp)**. Untuk **Transfer Bank** atau **QRIS**, lampirkan bukti dan pastikan status kotak konfirmasi dana sesuai kondisi. Pilih **Konfirmasi & Simpan**.
4. Saat cucian **Selesai** dan pembayaran **Lunas**, pilih **Tandai Diambil** lalu **Ya, Tandai Diambil** ketika cucian diserahkan.
5. Jika perlu koreksi mundur, gunakan **Ubah Status**, pilih status tujuan, isi **Alasan Koreksi Status**, lalu pilih **Perbarui Status**. Untuk membatalkan nota yang masih **Diterima**, gunakan **Batalkan transaksi**, isi **Alasan pembatalan**, lalu pilih **Ya, Batalkan Transaksi**.

**Hasil yang diharapkan.** Status berubah dan riwayat operasional mencatat pembaruan. **Diambil** dan **Dibatalkan** adalah status akhir. Pada nota batal, status pembayaran **Perlu Refund** menandakan ada pembayaran yang sudah tercatat.

![Gambar 4.4: Detail Transaksi](images/manual-book/gambar-4-4-detail-transaksi.png)
*Gambar 4.4: Detail Transaksi*

### 4.5 Memverifikasi bukti pembayaran digital

1. Buka **Verifikasi Pembayaran** (`/staff/payments`, atau `/admin/payments` untuk Administrator).
2. Pada antrean **Menunggu Verifikasi**, temukan nota lalu pilih **Tinjau**. Cocokkan metode, nominal, dan bukti dengan dana yang masuk. Gunakan **Buka Ukuran Penuh** jika rincian gambar belum terbaca.
3. Jika sesuai, pilih **Setujui Pembayaran**. Pada halaman **Tinjau Pembayaran**, tombolnya berlabel **Setujui**.
4. Jika tidak sesuai, pilih **Tolak Bukti** atau **Tolak** pada halaman penuh. Isi **Alasan Penolakan** hingga 500 karakter, lalu pilih **Konfirmasi Tolak**.
5. Periksa bukti pada filter **Terverifikasi** atau **Ditolak** dan periksa sisa tagihan nota.

**Hasil yang diharapkan.** Bukti yang disetujui berstatus **Terverifikasi** dan diperhitungkan sebagai pembayaran. Bukti yang ditolak berstatus **Ditolak** dan tidak mengurangi tagihan. Ketika nota menjadi **Lunas**, bukti lain yang masih menunggu pada nota tersebut ditutup otomatis dengan status **Ditolak**.

![Gambar 4.5: Verifikasi Pembayaran](images/manual-book/gambar-4-5-verifikasi-pembayaran.png)
*Gambar 4.5: Verifikasi Pembayaran*

## Bab 5. Panduan Admin dan Owner

Gunakan akun Administrator untuk membuka dasbor, pengelolaan pengguna, dan laporan. Dasbor di `/admin/dashboard` menampilkan ringkasan akun, pelanggan, layanan, transaksi, pemasukan tujuh hari, pembayaran, dan antrean cucian. Owner menggunakan akun dengan peran yang sama. Kasir juga dapat mengelola pelanggan dan menindaklanjuti pengaduan melalui menu di area staf.

### 5.1 Mengelola katalog layanan dan paket kilat

1. Buka **Master Layanan** (`/admin/services`), lalu pilih **Tambah Layanan**. Untuk memperbarui layanan, pilih ikon **Ubah layanan** pada baris yang sesuai.
2. Isi **Nama Layanan**, **Satuan Hitung (Unit)**, **Tipe / Paket Layanan**, **Tarif Satuan**, dan **Estimasi Durasi (Jam)**. Durasi diisi dengan bilangan bulat 1–720 jam. Isi **Order Minimum** bila diperlukan. Jika kosong, sistem memakai satu unit.
3. Untuk paket kilat, pilih **Paket Kilat / Express** dan aktifkan **Tandai Sebagai Paket Kilat**. Isi **Deskripsi Layanan** bila diperlukan.
4. Saat menambah, atur **Aktifkan Layanan Sekarang**, lalu pilih **Simpan Layanan**. Saat mengubah, atur **Ketersediaan Layanan**, lalu pilih **Simpan Perubahan**.
5. Untuk menghapus layanan yang belum dipakai pada transaksi, gunakan ikon **Hapus layanan**, lalu pilih **Hapus Permanen**. Jika layanan sudah digunakan, nonaktifkan melalui pengaturan ketersediaan.

**Hasil yang diharapkan.** Katalog menampilkan tarif, durasi, dan status terbaru. Layanan aktif tersedia di POS. Perubahan tarif berlaku untuk transaksi baru, sedangkan nilai transaksi lama mengikuti harga yang tersimpan pada nota.

![Gambar 5.1: Katalog Layanan Laundry](images/manual-book/gambar-5-1-katalog-layanan.png)
*Gambar 5.1: Katalog Layanan Laundry*

### 5.2 Mengelola data pelanggan outlet

1. Buka **Data Pelanggan** (`/admin/customers` atau `/staff/customers`). Cari pelanggan berdasarkan nama atau nomor telepon pada daftar.
2. Untuk data baru, pilih **Tambah Pelanggan**. Isi **Nama Pelanggan**, **Nomor Telepon / WhatsApp**, dan **Alamat Domisili (Opsional)**, lalu pilih **Daftarkan Pelanggan**.
3. Untuk mengubah data, buka profil pelanggan, pilih **Edit Profil**, perbaiki data, lalu pilih **Simpan Perubahan**. Periksa **Riwayat Nota Cucian Terakhir** jika memerlukan konteks transaksi.
4. Bila perlu menghapus data, pilih **Hapus** dan baca konfirmasi sebelum memilih **Ya, Hapus Pelanggan**. Sistem melindungi data pelanggan yang masih memiliki transaksi.

**Hasil yang diharapkan.** Daftar menampilkan data terbaru dan pelanggan dapat dipilih di POS. Pendaftaran melalui menu ini membuat data pelanggan outlet. Akun masuk dibuat melalui registrasi atau pengelolaan pengguna.

![Gambar 5.2: Data Pelanggan](images/manual-book/gambar-5-2-data-pelanggan.png)
*Gambar 5.2: Data Pelanggan*

### 5.3 Mengelola akun dan peran

1. Buka **Kelola Pengguna** (`/admin/users`). Cari berdasarkan nama atau surel, gunakan filter peran atau status, lalu pilih **Terapkan**.
2. Pilih **Tambah Pengguna** untuk membuka formulir **Tambah Akun Pengguna Baru**.
3. Isi **Nama Lengkap** dan **Alamat Email**. Pada **Peran & Hak Akses**, pilih **Staf / Kasir**, **Administrator**, atau **Pelanggan** sesuai tugas. Isi **Kata Sandi** dan **Konfirmasi Kata Sandi**, atur **Aktifkan Akun Langsung**, lalu pilih **Simpan Pengguna Baru**.
4. Untuk memperbarui akun, pilih **Edit**, sesuaikan data atau **Status Akun Aktif**, lalu pilih **Simpan Perubahan**. Pengubahan peran akan mengubah menu dan rute yang dapat dibuka akun tersebut.
5. Untuk menghapus akun yang memenuhi syarat, pilih **Hapus** lalu **Ya, Hapus Akun**. Untuk akun yang terkunci karena riwayat operasional, gunakan penonaktifan.

**Hasil yang diharapkan.** Daftar menampilkan peran dan status akun yang disimpan. Akun nonaktif tidak dapat masuk. Administrator tidak dapat mencabut peran Administrator, menonaktifkan, atau menghapus akun yang sedang dipakainya sendiri.

![Gambar 5.3: Manajemen Pengguna](images/manual-book/gambar-5-3-manajemen-pengguna.png)
*Gambar 5.3: Manajemen Pengguna*

### 5.4 Menindaklanjuti tiket pengaduan

1. Buka **Pengaduan** (`/admin/complaints` atau `/staff/complaints`). Cari tiket berdasarkan informasi pengaduan atau nota, lalu klik **Tindak Lanjuti**.
2. Baca rincian dan foto bila tersedia. Gunakan **Buka Nota POS** jika diperlukan untuk memeriksa transaksi.
3. Pada **Status Penanganan**, pilih **Sedang Diproses** ketika pengerjaan dimulai. Isi **Tanggapan / Solusi untuk Pelanggan** bila ada informasi yang perlu disampaikan.
4. Jika penyelesaian telah diberikan, pilih **Selesai Ditangani** dan isi tanggapan. Tanggapan wajib saat menutup tiket dan maksimal 2.000 karakter.
5. Pilih **Simpan Tindak Lanjut**. Jika membuka **Buka Halaman Penuh**, gunakan **Simpan Pembaruan** pada halaman itu.

**Hasil yang diharapkan.** Status tiket berubah dan tanggapan yang disimpan tersedia pada rincian pengaduan pelanggan.

![Gambar 5.4: Tindak lanjut pengaduan](images/manual-book/gambar-5-4-tindak-lanjut-pengaduan.png)
*Gambar 5.4: Tindak lanjut pengaduan*

### 5.5 Menyaring dan mengekspor laporan

1. Buka **Laporan** (`/admin/reports`). Isi **Dari Tanggal** dan **Sampai Tanggal**, atau pilih **Hari Ini**, **7 Hari Terakhir**, **Bulan Ini**, atau **Bulan Lalu**.
2. Bila diperlukan, pilih **Status Cucian**, **Status Bayar**, atau isi **Cari Nota / Nama**. Pilih **Terapkan** sebelum mengekspor. Pilih **Reset** untuk menghapus pilihan filter.
3. Periksa ringkasan tagihan, pemasukan, piutang, dan **Evaluasi Durasi Operasional per Layanan**, serta **Pratinjau Data Transaksi Operasional**.
4. Pilih **Cetak PDF** untuk membuka laporan PDF di tab baru, lalu simpan atau cetak dari penampil PDF. Rincian pada PDF dibatasi hingga 100 transaksi terbaru yang memenuhi filter.
5. Pilih **Ekspor Excel (.xls)** untuk mengunduh lembar kerja berformat, atau **CSV Streaming** untuk mengunduh arsip baris transaksi, terutama untuk data berjumlah besar.

**Hasil yang diharapkan.** Ringkasan dan ekspor menggunakan filter yang diterapkan. Excel dan CSV tersedia di unduhan peramban. Pembayaran yang menunggu verifikasi atau ditolak tidak dihitung sebagai pembayaran sah.

![Gambar 5.5: Laporan Operasional & Keuangan](images/manual-book/gambar-5-5-laporan-operasional-keuangan.png)
*Gambar 5.5: Laporan Operasional & Keuangan*

## Bab 6. Referensi API Pelacakan Publik

### 6.1 Meminta status nota

1. Gunakan metode `GET` pada `/api/v1/track/{transaction_code}`. Jika memakai kode nota untuk akses publik, tambahkan parameter `phone_last_4` dengan empat digit terakhir nomor yang tercatat.
2. Untuk jalur berbasis QR, gunakan nilai token pelacakan publik sebagai pengganti `{transaction_code}`. Pada tautan QR nota, token berada di parameter `t`. Untuk jalur token, parameter `phone_last_4` tidak diperlukan. Simpan token sebagaimana tercantum pada tautan.
3. Baca kode HTTP dan JSON yang dikembalikan. Admin dan Staf yang terautentikasi melalui Sanctum dapat melacak menggunakan kode nota saja. Pelanggan yang terautentikasi melalui Sanctum dapat memakai kode tanpa empat digit untuk nota milik sendiri.

```http
GET /api/v1/track/TRX-0001?phone_last_4=7890
Accept: application/json
```

**Hasil yang diharapkan.** Permintaan yang cocok mengembalikan HTTP 200. Contoh berikut menggunakan data ilustrasi. Nama hanya mempertahankan huruf pertama setiap kata. Nomor telepon tidak disertakan. Nominal berbentuk bilangan bulat dalam rupiah dan waktu memakai ISO 8601. Implementasi juga menyertakan `service_type`, yang bernilai sama dengan `service_category` dan belum tercantum di skema OpenAPI.

```json
{
  "success": true,
  "message": "Data transaksi berhasil ditemukan.",
  "data": {
    "transaction_code": "TRX-0001",
    "status": "Diproses",
    "customer": {"name": "R*** W********"},
    "total_amount": 35000,
    "total_paid": 35000,
    "remaining_amount": 0,
    "is_paid": true,
    "estimated_completed_at": "2026-11-09T14:00:00+07:00",
    "created_at": "2026-11-07T10:00:00+07:00",
    "last_updated_at": "2026-11-07T10:05:00+07:00",
    "items": [
      {
        "id": 1,
        "service_name": "Cuci Komplit Reguler",
        "service_type": "reguler",
        "service_category": "reguler",
        "is_express": false,
        "weight": 3.5,
        "unit": "kg",
        "unit_price": 10000,
        "subtotal": 35000
      }
    ]
  }
}
```

| HTTP | Arti |
| --- | --- |
| 200 | Transaksi ditemukan. Gunakan objek `data` untuk membaca status dan rincian. |
| 404 | Kode atau token tidak cocok, atau verifikasi empat digit gagal. JSON berisi `"success": false` dan pesan “Transaksi tidak ditemukan.” |
| 429 | Batas pelacakan tercapai. Halaman web dan API pelacakan memakai batas yang sama, 10 permintaan per menit per alamat IP. Gunakan `Retry-After` atau `retry_after` pada JSON untuk mengetahui waktu tunggu dalam detik. |

![Gambar 6.1: Respons API pelacakan publik](images/manual-book/gambar-6-1-respons-api-pelacakan.png)
*Gambar 6.1: Respons API pelacakan publik*

## Bab 7. Pemecahan Masalah dan FAQ

### 7.1 Kendala yang umum terjadi

| Kendala | Penyebab yang mungkin | Langkah penanganan |
| --- | --- | --- |
| Masuk gagal atau HTTP 429 | Kredensial salah atau pengiriman melebihi batas lima kali per menit. | Tunggu sesuai waktu yang ditampilkan. Periksa **Email** dan **Password** sebelum mencoba sekali lagi. Gunakan **Lupa Password?** bila kata sandi lupa. |
| Akses ditolak dengan HTTP 403 | Peran tidak sesuai dengan halaman atau nota, foto, atau tiket tidak dimiliki akun. | Kembali ke dasbor, buka fitur dari menu akun, dan periksa akun yang sedang dipakai. Hubungi Administrator jika hak akses kerja perlu disesuaikan. |
| Bukti bayar ditolak saat unggah | Format, ukuran, dimensi, atau nominal melanggar ketentuan. | Gunakan gambar JPG, JPEG, PNG, atau WEBP hingga 5 MB. Periksa dimensi menurut langkah 3.2 dan nominal yang masih dapat diajukan, lalu kirim kembali. |
| Foto pengaduan ditolak | Berkas bukan gambar yang didukung atau melebihi batas. | Ubah ke JPG, JPEG, PNG, atau WEBP hingga 5 MB dan paling besar 4.096 × 4.096 piksel. Foto bersifat opsional. |
| **Transaksi Tidak Ditemukan** | Kode nota atau empat digit salah, atau tautan QR tidak sesuai. | Salin ulang kode dan empat digit nomor yang tercatat. Coba QR pada nota yang sama. Hubungi kasir bila data masih tidak ditemukan. |
| Kamera tidak terbuka | Izin kamera ditolak, kamera sedang digunakan, atau perangkat tidak memiliki kamera yang tersedia. | Izinkan kamera pada pengaturan situs, tutup aplikasi lain yang memakai kamera, lalu buka **Pindai QR** lagi. Nomor nota tetap dapat digunakan. |
| Nota tidak muncul di riwayat pelanggan | Nomor telepon transaksi berbeda atau profil pelanggan belum tertaut. | Lengkapi nomor di **Profil Saya** atau pada halaman **Lengkapi Nomor WhatsApp**. Tanyakan kepada kasir nomor yang tercatat bila nota belum muncul. |
| Bukti tercatat, tetapi tagihan belum lunas | Bukti masih **Menunggu Verifikasi**, **Ditolak**, atau nominal hanya menutup sebagian tagihan. | Periksa **Riwayat Pembayaran** atau hasil pelacakan. Jika ditolak, baca alasannya. Kirim ulang hanya jika nota masih menerima bukti. |
| Tombol **Tandai Diambil** belum tersedia | Cucian belum **Selesai** atau pembayaran belum **Lunas**. | Selesaikan pencatatan pengerjaan dan periksa pelunasan. Serahkan cucian setelah kedua syarat terpenuhi. |
| Nota tidak tercetak atau terpotong | Printer, lebar kertas, atau pengaturan dialog cetak tidak sesuai. | Buka **Cetak Nota Thermal**, sesuaikan **58mm** atau **80mm**, pilih printer yang benar, dan periksa pratinjau. |
| Tombol **Ajukan Pengaduan** tidak tersedia atau nota tidak dapat dipilih | Profil belum lengkap, nota bukan milik akun, nota dibatalkan, atau tiket sebelumnya masih aktif. | Lengkapi profil, buka **Riwayat Transaksi** untuk memeriksa nota, dan lanjutkan melalui tiket yang masih aktif bila ada. |
| Kasir tidak dapat membuka laporan | Menu dan rute laporan memerlukan akun Administrator. | Minta Administrator membuka **Laporan** dan menghasilkan berkas sesuai rentang tanggal yang dibutuhkan. |

### 7.2 Pertanyaan yang sering diajukan

**Bisakah nota dilacak tanpa membuat akun?**  
Bisa. Buka **Lacak Cucian** dengan kode dan empat digit terakhir nomor yang tercatat, atau pindai QR nota.

**Apakah status cucian Selesai berarti pembayaran sudah lunas?**  
**Selesai** menunjukkan pengerjaan cucian sudah berakhir. Periksa status pembayaran secara terpisah. **Tandai Diambil** tersedia setelah cucian **Selesai** dan pembayaran **Lunas**.

**Apakah pengunjung bisa mengajukan pengaduan dari halaman pelacakan?**  
Pengunjung dapat memilih **Masuk untuk Ajukan Pengaduan**. Setelah masuk sebagai Pelanggan dengan profil tersedia, gunakan nota yang tertaut dan memenuhi syarat pengajuan.

**Format laporan mana yang digunakan untuk mencetak atau mengolah data?**  
Gunakan **Cetak PDF** untuk ringkasan siap cetak, **Ekspor Excel (.xls)** untuk lembar kerja berformat, dan **CSV Streaming** untuk pengolahan baris transaksi.

### Acuan dokumen

- Rute dan hak akses diperiksa pada [routes/web.php](../routes/web.php) dan [routes/api.php](../routes/api.php). Perilaku dan label diperiksa pada pengendali, validasi, kebijakan akses, layanan, dan templat Blade di repositori.
- Cakupan produk, alamat produksi, dan kontrak pelacakan dirujuk dari [PRD CUCI.IN](prd.md), [dokumentasi sistem](sistem.md), dan [kontrak OpenAPI](openapi.yaml). Jika spesifikasi dan implementasi berbeda, langkah panduan mengikuti kode.
