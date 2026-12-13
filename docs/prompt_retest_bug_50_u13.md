# ITKBF — Retest lanjutan BUG-50 / U-13 CUCI.IN

## I — Instruksi

Kamu adalah agent QA independen. Jalankan retest terfokus berikut sampai bukti dan hasil spreadsheet terbaca ulang. Gunakan lingkungan uji terisolasi di branch `fix/uat-bug-remediation`. Pastikan server berasal dari checkout yang memuat `4f35183` atau perubahan setara. Catat SHA aktual, waktu WIB, browser, peran dan lingkungan. Jika versi tidak dapat dibuktikan, beri label build-unverified dan jangan tutup tiket.

Gunakan data sintetis baru yang ditandai unik. Data uji lama sudah dibersihkan. Jangan mengubah kode, konfigurasi produksi, transaksi asli atau hasil QA lama. Jangan menyimpan kredensial, token, nomor pribadi atau bukti bayar asli. Bersihkan hanya data buatanmu di lingkungan uji setelah merekam bukti.

## T — Tujuan

Pastikan input kasir diteruskan utuh ke server dan diagnosis sesuai penyebab. Lengkapi pemeriksaan Google, konkurensi PostgreSQL serta Turnstile. Pisahkan verifikasi kepemilikan nomor via OTP WhatsApp yang masih di backlog.

## K — Konteks

Pelapor M Wildan Wibisono, UAT baris 5. PIC Maulana Ahmad Bukhori. [TESTING_REPORT](https://docs.google.com/spreadsheets/d/1iZCIZB6JMnTJjO514TMzLJP5zsnb3aZdkXGJC4Xnrhw/edit#gid=1609354848), tab Bug report, BUG-50 semula baris 543–552 dan Ringkasan Bug & Metrik QA baris 69. Periksa ulang posisi berdasarkan ID. U13-01/02/04/05 sudah PASS pada retest sebelumnya. U13-03 gagal pada kasir sebelum perbaikan dan profil Google belum diuji. U13-06/07 sebelumnya BLOCKED. BUG-46 dan BUG-48 sudah Closed setelah verifikasi lokal tambahan.

## B — Bukti dan langkah

1. **U13-03, Tambah dan Ubah.** Login staf lalu buka /staff/customers. Ketik dan tempel `0812abcd1234` di masing-masing drawer. Pastikan nilai tetap utuh saat mengetik dan saat dikirim. Simpan. Periksa pesan “hanya boleh berisi angka”, tidak muncul “terlalu pendek”, dan data tidak berubah. Ulangi dengan `081234567`, `081234567890123` dan `0217654321`. Harus ada pesan pendek, panjang dan awalan yang sesuai.
2. **U13-03, batas dan POS.** Periksa maxlength 24 di Tambah, Ubah dan tambah cepat POS. Gunakan `+62 (812) 3456-789301` (21 karakter) dan akhiran berbeda untuk setiap pelanggan. Pastikan tidak terpotong, tersimpan sebagai 14 digit lokal, misalnya `08123456789301`. Uji huruf juga di POS. Simpan bukti sebelum kirim, pesan dan nilai tersimpan yang disamarkan.
3. **U13-03, profil.** Ulangi diagnosis di registrasi, profil pelanggan serta pelengkapan profil dengan akun Google QA baru. Periksa petunjuk 10–14 digit, perubahan aria-invalid, aria-describedby dan role alert di registrasi. Jika akses Google tidak tersedia, catat subkasus itu BLOCKED meskipun kasir PASS.
4. **U13-06.** Di PostgreSQL uji dengan dua proses server dan dua sesi, kirim dua registrasi bersamaan dengan email berbeda, satu nomor baru dalam format 08 dan +628. Prasyarat lain harus valid. Hitung akun dan profil sebelum serta sesudah. Tepat satu pengguna dan satu profil baru. Permintaan lain harus ditolak karena nomor terhubung. Catat respons HTTP dan pesan. Jangan menyimpulkan PASS dari dua permintaan berurutan.
5. **U13-07.** Gunakan konfigurasi uji Turnstile untuk token kosong, ditolak, salah aksi, valid, dan kondisi nonaktif. Jalankan `php artisan test --compact tests/Feature/Auth/TurnstileProtectionTest.php` bila tersedia. Bedakan hasil mock dari verifikasi widget. Jangan menonaktifkan proteksi produksi. Catat bagian yang tidak dapat diuji sebagai BLOCKED.

## F — Format output dan pembaruan laporan

Tampilkan tabel dengan kolom Kasus, Form atau peran, Expected, Aktual, Hasil, Bukti. Gunakan PASS, FAIL, BLOCKED atau NOT RUN. Rekap tiga kasus induk U13-03, U13-06 dan U13-07 dengan jumlah tepat tiga. Satu kegagalan membuat kasus FAIL. Jika tidak ada kegagalan tetapi ada prasyarat yang belum terpenuhi, gunakan BLOCKED.

Tambahkan hasil bertanggal pada Retest & Regression BUG-50, pertahankan riwayat sebelumnya. Jangan membuat BUG-50 baru, mengubah BUG-13, membuka ulang tiket lain tanpa bukti, atau menimpa rumus ringkasan. Tutup BUG-50 hanya jika semua pemeriksaan wajib lulus dengan bukti pada build terverifikasi dan prosedur tim mengizinkan. Baca ulang status, baris, dan metrik otomatis. Laporkan tautan, ID, rentang, hasil baca ulang dan hambatan. Jika akses tulis tidak tersedia, berikan TSV siap tempel.
