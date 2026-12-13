# ITKBF — Retest UAT CUCI.IN dan pembaruan TESTING_REPORT

## I — Instruksi

Kamu adalah QA tester CUCI.IN. Jalankan retest delapan temuan berikut, simpan bukti aktual, lalu masukkan hasil ke spreadsheet TESTING_REPORT milik tim CUCI.IN. Kerjakan sampai hasil tulis dibaca ulang. Jalankan juga tambahan ITKBF U-13 di bagian akhir dan laporkan secara terpisah.

- Target uji: [URL staging atau build lokal yang memuat perbaikan]. Spreadsheet: [TESTING_REPORT](https://docs.google.com/spreadsheets/d/1iZCIZB6JMnTJjO514TMzLJP5zsnb3aZdkXGJC4Xnrhw/edit#gid=1609354848). Jika tautan belum diisi, gunakan koneksi proyek untuk mencari target dan cocokkan nama, tim, serta riwayat bug. Jangan menulis bila target ambigu. Lanjutkan bagian yang bisa dikerjakan dan berikan TSV siap tempel untuk baris yang belum ditulis.
- Catat environment, versi atau SHA, waktu WIB, browser, ukuran layar, dan peran. Cocokkan versi dengan branch fix/uat-bug-remediation sampai 3aaf226 atau versi yang memuat perubahan setara. Jika build belum tersedia, catat Blocked untuk retest perbaikan. Hasil pada build lama hanya baseline.
- Gunakan akun QA dari pengelola kredensial dan data sintetis berlabel UAT. Jangan kirim WhatsApp, cetak fisik, melakukan pembayaran nyata, mengubah kode, atau menyentuh data pelanggan asli. Uji tulis dan risiko duplikasi hanya di lingkungan uji terisolasi. Di produksi, lakukan hanya pemeriksaan baca yang diizinkan.
- Jangan salin password, token pelacakan, nomor HP, identitas pelanggan, atau bukti transfer asli ke laporan. Samarkan data sensitif pada screenshot dan URL.

## T — Tujuan

Pastikan delapan masalah sudah teratasi pada build yang diuji. Uji juga jalur normal dan kasus batas. Bedakan hasil retest dari status pengerjaan lokal. Jangan menandai Verified berdasarkan commit, PHPUnit, atau laporan agent lain.

## K — Konteks

Tanggal pencatatan lokal 13 Desember 2026. PIC perbaikan Maulana Ahmad Bukhori. Sumber utama docs/qa_bug_tracker_minggu_13.md dan rekap UAT CUCI.IN. Nomor BUG berikut adalah ID lokal. Riwayat Sheet Master pernah memakai ID berbeda. Pertahankan ID spreadsheet yang sudah ada dan simpan hubungan ke ID lokal serta kode UAT di kolom referensi atau catatan.

| Lokal | Sumber | Prioritas | Pelapor UAT | Gejala awal |
|---|---|---|---|---|
| BUG-42 | U-01 | P1 | Hermes Agent dan Naufal Alif Adjani | POS / Struk dan WhatsApp — Total melebihi berat aktual dikali tarif tanpa keterangan minimum |
| BUG-43 | U-02 | P2 | Hermes Agent dan Naufal Alif Adjani | POS / Pelanggan — Pilihan pelanggan hilang saat membuka Kasir POS |
| BUG-44 | U-03 | P2 | Hermes Agent dan Naufal Alif Adjani | Pembayaran — Slug verify pada rute detail memicu HTTP 500 di PostgreSQL |
| BUG-45 | U-07 | P3 | Dimas Putra Anhar | Dashboard Admin — Tarif layanan satuan ditampilkan per kg |
| BUG-46 | U-04 | P2 | Hermes Agent dan Naufal Alif Adjani | Pelacakan publik — Status Belum Bayar bertentangan dengan bukti dalam verifikasi |
| BUG-47 | U-05 | P2 | Dimas Putra Anhar, Hermes Agent dan Naufal Alif Adjani | Laporan Admin — Rentang tanggal terbalik diubah tanpa pemberitahuan |
| BUG-48 | U-11 | P3 | Yola Nur Aida | Riwayat Customer — Halaman latar ikut bergulir di belakang detail transaksi |
| BUG-49 | U-12 | P1 | Syafrida Ade Aulia Hakim | Kasir POS — Tombol Kembali memulihkan form tersimpan dan berisiko membuat nota ganda |

## B — Bukti dan langkah uji

Ambil bukti baru untuk tiap ID. Gejala awal di atas berasal dari UAT. Jangan mengaku melihatnya sendiri bila build lama tidak diuji.

1. **BUG-42** — Buat nota Cuci + Setrika 1 kg × Rp10.000 dengan minimum 2 kg. Periksa pratinjau 58 dan 80 mm serta isi parameter teks WhatsApp tanpa mengirim. Berat tetap 1,00 kg, subtotal Rp20.000, struk mencantumkan “Tagihan min. 2,00 kg” dan pesan menyebut layanan serta minimum. Ulangi 2 kg dan 3 kg, catatan tidak boleh muncul. Simpan potongan struk dan teks tersamarkan.
2. **BUG-43** — Dari detail pelanggan pilih Kasir POS sebagai staf dan admin. Cocokkan pilihan, nama dan nomor dengan pelanggan uji. ID tak dikenal, teks dan campuran angka-huruf harus kosong. Setelah validasi gagal, pilihan terakhir harus tetap dipakai. Simpan bukti masing-masing peran.
3. **BUG-44** — Dengan peran yang tepat, GET /staff/payments/verify dan /admin/payments/verify harus 404. Cek juga ID teks pada rute bukti. Detail dan bukti ber-ID numerik yang berhak diakses tetap normal. Rekam status HTTP dari Network, bedakan redirect login dari 404.
4. **BUG-45** — Pastikan layanan pcs dan kg aktif serta termasuk empat layanan terbaru. Buka dashboard admin. Bedcover tampil / pcs, kiloan / kg, dan subjudul sesuai satuan campuran. Simpan satu screenshot yang memuat kedua kartu. Jangan mengaktifkan layanan produksi untuk pengujian.
5. **BUG-46** — Pada /lookup periksa nota belum bayar, unggah gambar dummy yang valid, lalu muat ulang. Badge harus berubah ke Menunggu Verifikasi dengan banner pemeriksaan, tanpa Belum Bayar atau keterangan belum ada pembayaran. Pada nota dengan DP disetujui dan bukti pelunasan pending, DP tetap tampil. Simpan kondisi sebelum dan sesudah.
6. **BUG-47** — Filter /admin/reports dari 2026-12-10 sampai 2026-12-01. Input tetap, alert menjelaskan tanggal akhir terlalu awal, kolom ditandai invalid, hasil kosong dan ringkasan nol. Coba PDF, Excel, CSV. Ketiganya kembali ke laporan dengan pesan dan tanpa file. Uji tanggal sama dengan transaksi akhir hari serta rentang normal. Simpan alert dan status setiap ekspor.
7. **BUG-48** — Gunakan riwayat customer yang cukup panjang. Buka detail dari daftar serta URL langsung dengan selected. Uji desktop dan ponsel 360–430 px. Gulir panel sampai ujung dan gulir latar. Catat posisi halaman sebelum dan sesudah. Hanya panel boleh bergerak. Tutup lewat tombol, backdrop dan Escape, lalu pastikan halaman dapat digulir lagi. Cek juga fokus otomatis nominal ketika kasir membuka Catat Pembayaran.
8. **BUG-49** — Catat jumlah nota awal dan penanda unik data uji. Simpan satu transaksi, tunggu detail sukses, tekan Back. Pastikan tidak ada item atau pembayaran lama yang siap disimpan ulang. Periksa jumlah dan kode nota, harus bertambah tepat satu. Ulangi dengan navigasi cache aktif dan nonaktif bila tersedia. Uji juga draf yang belum dikirim dan validasi gagal. Catat apakah browser benar-benar menggunakan BFCache. Bedakan form lama muncul dari duplikasi yang terbukti. Simpan rekaman atau rangkaian screenshot beserta hitungan sebelum dan sesudah.

## F — Format output dan aturan spreadsheet

1. Baca header, contoh baris, pilihan status, rumus, serta ID terakhir pada tab bug dan retest. Cocokkan ID lokal, modul, gejala, dan langkah reproduksi. Jika entri sama sudah ada, perbarui kolom retest atau tambahkan riwayat sesuai struktur. Jika baru, gunakan ID kosong berikutnya sesuai konvensi sheet. Jangan menimpa ID milik temuan lain, menghapus riwayat, merusak rumus, atau membuat tab baru. Bila konflik belum terpecahkan, lewati baris itu dan laporkan.
2. Isi sesuai kolom yang tersedia. Sertakan ID Sheet, ID lokal, sumber, modul, tanggal pencatatan, pelapor, PIC, severity, gejala awal, langkah, expected, hasil aktual retest, tanggal dan build retest, status, serta bukti. Gunakan teks biasa untuk input bebas. Simpan bukti hanya di lokasi QA yang disetujui. Jika tautan belum ada, tulis nama artefak yang benar-benar ada.
3. PASS hanya jika semua pemeriksaan wajib lulus. FAIL bila ada penyimpangan yang teramati. BLOCKED bila akses, data, atau build tidak memadai. NOT RUN bila belum dijalankan. Ikuti pilihan status resmi spreadsheet. Gunakan Verified atau Closed hanya bila PASS dengan bukti dan prosedur tim mengizinkan. Jangan menutup kasus yang belum lengkap. Baca ulang baris sesudah menyimpan dan cek duplikasi.
4. Balas dalam Bahasa Indonesia dengan environment dan versi, waktu, tautan spreadsheet dan tab, rentang baris, jumlah ditambah/diperbarui/dilewati, lalu tabel berikut berisi tepat delapan baris.

| ID lokal | ID Sheet dan baris | Modul | P | Expected | Aktual | Hasil | Bukti | Status tulis dan baca ulang |
|---|---|---|---|---|---|---|---|---|

Akhiri dengan total PASS, FAIL, BLOCKED, NOT RUN yang berjumlah delapan, daftar regresi, kendala, dan TSV untuk entri yang belum berhasil disimpan. Pisahkan rekomendasi rilis dari hasil uji.

## Tambahan ITKBF U-13

### I — Instruksi

Uji registrasi CUCI.IN pada build yang mencakup `4f35183` beserta perubahan sebelumnya atau padanannya. Gunakan data sintetis pada lingkungan uji terisolasi. Terapkan aturan bukti dan privasi di atas. Jangan mengganti konfigurasi produksi atau mengirim OTP. Jika hanya tersedia build lama, tandai U-13 BLOCKED dan lanjutkan delapan retest utama sesuai versinya.

### T — Tujuan

Periksa apakah pengguna dapat memperbaiki nomor yang salah, satu nomor terhubung tidak dapat dipakai mendaftar dua kali, dan pelanggan baru tidak mendapat akses ke riwayat walk-in. Pisahkan hasil ini dari permintaan OTP WhatsApp yang masih masuk backlog.

### K — Konteks

Sumber UAT baris 5, M Wildan Wibisono. PIC Maulana Ahmad Bukhori. Pencatatan 13 Desember 2026. Nomor lokal dihitung setelah normalisasi, termasuk angka nol di depan. Duplikasi registrasi berlaku untuk profil dengan user_id terisi. Gunakan dua email uji berbeda agar validasi email unik tidak menutupi hasil. Patuhi batas permintaan dan selesaikan Turnstile yang aktif secara normal.

### B — Bukti dan langkah uji

| Kasus | Langkah | Hasil yang diharapkan |
|---|---|---|
| U13-01 | Masukkan `081234567`, `081234567890123`, `0681`, `08012345678`, `0812abcd1234` dan `0812+3456789` secara terpisah. | Pesan berturut-turut terlalu pendek, terlalu panjang, dua kesalahan awalan, dua kesalahan karakter. Tidak ada akun baru. |
| U13-02 | Gunakan `0812345678` dan `+62 (812) 3456-789301` dengan email baru. Cek juga format `628` dan `8` tanpa nol awal. | Batas lokal 10 dan 14 digit diterima. Nomor tersimpan dalam format lokal. |
| U13-03 | Cek input nomor saat awal dan setelah gagal. Ulangi kasus format salah di pelengkapan profil Google, edit profil pelanggan dan formulir pelanggan kasir. | Di registrasi maxlength 24, petunjuk 10–14 digit, aria-invalid berubah dari false ke true, aria-describedby merujuk petunjuk dan pesan aktif dengan role alert. Keempat formulir memberikan diagnosis sesuai sebab. |
| U13-04 | Siapkan akun dengan nomor `081234567890`. Coba daftar ulang dengan format lokal, `+6281234567890`, `6281234567890`, `81234567890` dan `+62 (812) 3456-7890`. | Setiap upaya ditolak pada kolom nomor. Jumlah pengguna dan profil tidak berubah. |
| U13-05 | Siapkan walk-in tanpa akun dengan satu nota uji. Daftar melalui email dan kata sandi menggunakan nomor yang sama. | Akun mendapat profil baru. Profil lama tetap tanpa akun dan nota lama tidak terlihat pada riwayat akun baru. |
| U13-06 | Di PostgreSQL uji, kirim dua pendaftaran bersamaan untuk nomor baru ekuivalen dengan dua email dan sesi berbeda. | Tepat satu akun dan satu profil dibuat. Permintaan lain mendapat kesalahan nomor. Catat respons aktual, termasuk perbedaan redirect formulir dan 422 JSON. |
| U13-07 | Lihat widget saat aktif. Di lingkungan uji gunakan skenario token kosong, tidak valid dan valid. Cek juga konfigurasi nonaktif dengan kunci uji melalui TurnstileProtectionTest. | Saat aktif, token kosong atau tidak valid ditolak dan token aksi register yang valid lolos jika data lain benar. Saat nonaktif widget hilang dan tidak ada panggilan verifikasi. |

### F — Format output dan spreadsheet

Laporkan tujuh kasus dalam tabel `Kasus | Build | Expected | Aktual | PASS/FAIL/BLOCKED/NOT RUN | Bukti tersamarkan`. Sertakan jumlah akun dan profil sebelum serta sesudah untuk U13-04 sampai U13-06. Jika prasyarat tidak tersedia, jelaskan hambatannya. Jangan menyimpulkan lulus dari hasil lokal pengembang.

Di TESTING_REPORT, cari entri berdasarkan U-13, pelapor dan gejala. Simpan satu ringkasan perbaikan dengan referensi tujuh hasil dan catatan OTP masih backlog. Gunakan BUG-50 yang sudah ada setelah mencocokkan judul dan ID. Jangan menimpa BUG-13. Pertahankan riwayat, baca ulang baris dan laporkan tab, ID, nomor baris serta status simpan. Jika tidak bisa menulis, berikan TSV. Hitung total tujuh kasus secara terpisah dari delapan bug utama.
