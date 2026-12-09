/**
 * Generator Otomatis Google Form UAT — CUCI.IN (Mode 1 Halaman / One-Shot)
 *
 * Cara pakai (1 menit):
 * 1. Buka https://script.new (login dengan akun Google Anda).
 * 2. Hapus seluruh isi editor, lalu paste seluruh kode file ini.
 * 3. Klik tombol "Run" (pilih fungsi: createCuciinUatForm).
 * 4. Saat muncul pop-up izin akses Google Forms & Sheets, klik Review Permissions -> Allow.
 * 5. Lihat tab "Execution log" di bawah untuk menyalin:
 *    - Link Share ke Responden (Published URL)
 *    - Link Edit Form (Editor URL)
 *    - Link Google Sheets Rekap Jawaban
 */
function createCuciinUatForm() {
  var form = FormApp.create('UAT (User Acceptance Testing) - Aplikasi Laundry CUCI.IN');

  form.setDescription(
    'Terima kasih telah membantu menguji aplikasi CUCI.IN (https://portal-cuciin.web.id).\n' +
    'Semua skenario ditampilkan dalam 1 halaman agar praktis diisi dari atas ke bawah. Jika ada peran/fitur yang tidak sempat dicoba, cukup pilih "Tidak Dicoba".\n\n' +
    'Kredensial Akun Demo UAT:\n' +
    '- Guest (/lookup): Kode Nota TRX-UAT-0001 | 4 Digit Akhir HP: 7890\n' +
    '- Customer : uat.customer@cuci.in | Pass: UatCuciin2026!\n' +
    '- Staff    : uat.staff@cuci.in | Pass: UatCuciin2026!\n' +
    '- Admin    : uat.admin@cuci.in | Pass: UatCuciin2026!\n\n' +
    'Catatan Privasi: Gunakan data contoh (nama, nomor HP, dan gambar dummy), bukan data pribadi atau bukti transfer asli.'
  );

  form.setCollectEmail(false);
  form.setProgressBar(false);
  form.setConfirmationMessage(
    'Terima kasih banyak! Hasil pengujian UAT Anda untuk CUCI.IN telah tercatat dan sangat membantu penyempurnaan sistem kami.'
  );

  // =========================================================================
  // 1. IDENTITAS RESPONDEN
  // =========================================================================
  form.addSectionHeaderItem()
    .setTitle('1. Identitas Responden');

  form.addTextItem()
    .setTitle('Nama Lengkap')
    .setRequired(true);

  form.addTextItem()
    .setTitle('NIM / Kelas (Opsional)')
    .setRequired(false);

  form.addMultipleChoiceItem()
    .setTitle('Perangkat & Browser yang Digunakan')
    .setChoiceValues([
      'Laptop/PC - Chrome / Edge',
      'Laptop/PC - Firefox / Safari',
      'Smartphone Android - Chrome / Browser lain',
      'Smartphone iOS - Safari / Chrome'
    ])
    .setRequired(true);

  // =========================================================================
  // 2A. PENGUJIAN GUEST & CUSTOMER (UAT-01 s.d. UAT-07)
  // =========================================================================
  form.addSectionHeaderItem()
    .setTitle('2A. Pengujian Peran Guest & Customer (UAT-01 s.d. UAT-07)')
    .setHelpText(
      'Web: https://portal-cuciin.web.id | Lookup: TRX-UAT-0001 (4 digit HP: 7890)\n' +
      'Akun Customer: uat.customer@cuci.in | Pass: UatCuciin2026! (atau daftar baru / Login Google)'
    );

  form.addGridItem()
    .setTitle('Checklist Skenario Guest & Customer')
    .setRows([
      'UAT-01: Buka halaman utama & hitung estimasi biaya pada kalkulator',
      'UAT-02: Lacak status cucian tanpa login di /lookup (TRX-UAT-0001)',
      'UAT-03: Unggah bukti bayar via /lookup memakai 4 digit akhir HP (7890)',
      'UAT-04: Daftar akun baru / Login (biasa atau Google) sebagai Customer',
      'UAT-05: Cek Dashboard & Riwayat Transaksi di area Customer',
      'UAT-06: Ajukan tiket komplain baru beserta unggah 1 foto contoh',
      'UAT-07: Ubah dan simpan data profil Customer'
    ])
    .setColumns(['Berhasil (Lulus)', 'Gagal / Error', 'Tidak Dicoba'])
    .setRequired(true);

  // =========================================================================
  // 2B. PENGUJIAN STAFF / KASIR (UAT-08 s.d. UAT-13)
  // =========================================================================
  form.addSectionHeaderItem()
    .setTitle('2B. Pengujian Peran Staff / Kasir (UAT-08 s.d. UAT-13)')
    .setHelpText(
      'Login: https://portal-cuciin.web.id/login\n' +
      'Akun Staff: uat.staff@cuci.in | Pass: UatCuciin2026!'
    );

  form.addGridItem()
    .setTitle('Checklist Skenario Staff / Kasir')
    .setRows([
      'UAT-08: Login sebagai Staff dan membuka Dashboard Kasir',
      'UAT-09: Menambahkan data pelanggan dummy baru di /staff/customers',
      'UAT-10: Membuat transaksi POS baru (uji klik cepat, tidak terjadi dobel)',
      'UAT-11: Membuka pratinjau cetak struk thermal & mengubah status cucian',
      'UAT-12: Memverifikasi (Setujui/Tolak) bukti pembayaran digital di /staff/payments',
      'UAT-13: Update status komplain di /staff/complaints & pastikan /admin/reports ditolak (403)'
    ])
    .setColumns(['Berhasil (Lulus)', 'Gagal / Error', 'Tidak Dicoba'])
    .setRequired(true);

  // =========================================================================
  // 2C. PENGUJIAN ADMINISTRATOR (UAT-14 s.d. UAT-18)
  // =========================================================================
  form.addSectionHeaderItem()
    .setTitle('2C. Pengujian Peran Administrator (UAT-14 s.d. UAT-18)')
    .setHelpText(
      'Login: https://portal-cuciin.web.id/login\n' +
      'Akun Admin: uat.admin@cuci.in | Pass: UatCuciin2026!'
    );

  form.addGridItem()
    .setTitle('Checklist Skenario Administrator')
    .setRows([
      'UAT-14: Login sebagai Admin dan memeriksa ringkasan KPI Dashboard',
      'UAT-15: Tambah, edit, dan toggle status aktif/nonaktif master layanan (/admin/services)',
      'UAT-16: Tambah akun pengguna baru dan toggle status aktif/nonaktif (/admin/users)',
      'UAT-17: Filter laporan operasional & keuangan berdasarkan rentang tanggal (/admin/reports)',
      'UAT-18: Unduh ekspor laporan dalam format PDF, Excel, dan CSV'
    ])
    .setColumns(['Berhasil (Lulus)', 'Gagal / Error', 'Tidak Dicoba'])
    .setRequired(true);

  // =========================================================================
  // 3. EVALUASI KEMUDAHAN PENGGUNAAN (SYSTEM USABILITY SCALE - SUS)
  // =========================================================================
  form.addSectionHeaderItem()
    .setTitle('3. Evaluasi Kemudahan Penggunaan (SUS)')
    .setHelpText('Skala: 1 = Sangat Tidak Setuju, 2 = Tidak Setuju, 3 = Netral, 4 = Setuju, 5 = Sangat Setuju.');

  form.addGridItem()
    .setTitle('Berikan penilaian (1 sampai 5) untuk setiap pernyataan berikut')
    .setRows([
      '1. Saya rasa saya akan sering menggunakan aplikasi CUCI.IN ini jika dibutuhkan.',
      '2. Saya merasa aplikasi ini terlalu rumit padahal seharusnya bisa lebih sederhana.',
      '3. Saya merasa aplikasi CUCI.IN mudah digunakan.',
      '4. Saya merasa membutuhkan bantuan orang teknis agar dapat menggunakan aplikasi ini.',
      '5. Saya merasa berbagai fitur dalam aplikasi ini terintegrasi dengan baik.',
      '6. Saya merasa terlalu banyak ketidakkonsistenan (tampilan/alur) dalam aplikasi ini.',
      '7. Saya membayangkan kebanyakan orang akan cepat belajar menggunakan aplikasi ini.',
      '8. Saya merasa aplikasi ini sangat merepotkan/canggung untuk digunakan.',
      '9. Saya merasa sangat percaya diri saat menggunakan aplikasi ini.',
      '10. Saya perlu mempelajari banyak hal terlebih dahulu sebelum bisa menggunakan aplikasi ini.'
    ])
    .setColumns(['1 (STS)', '2 (TS)', '3 (Netral)', '4 (S)', '5 (SS)'])
    .setRequired(true);

  // =========================================================================
  // 4. LAPORAN BUG, SARAN & PENILAIAN AKHIR
  // =========================================================================
  form.addSectionHeaderItem()
    .setTitle('4. Laporan Bug, Saran & Penilaian Akhir')
    .setHelpText('Opsional: Anda dapat menambahkan 1 item "File upload" secara manual di sini jika ingin responden mengunggah screenshot langsung ke Drive.');

  form.addParagraphTextItem()
    .setTitle('Catatan Error / Bug atau Tampilan Aneh yang Ditemukan (jika ada)')
    .setRequired(false);

  form.addTextItem()
    .setTitle('Tautan Screenshot Kendala / Bug (Opsional, misal link Google Drive / Lightshot)')
    .setRequired(false);

  form.addParagraphTextItem()
    .setTitle('Saran Perbaikan Prioritas untuk CUCI.IN (Opsional)')
    .setRequired(false);

  form.addMultipleChoiceItem()
    .setTitle('Penilaian Keseluruhan: Apakah aplikasi CUCI.IN sudah layak digunakan untuk operasional laundry?')
    .setChoiceValues([
      'Ya, sangat layak',
      'Layak dengan perbaikan minor',
      'Belum layak, perlu perbaikan mayor'
    ])
    .setRequired(true);

  // =========================================================================
  // HUBUNGKAN OTOMATIS KE GOOGLE SHEETS REKAP JAWABAN
  // =========================================================================
  var sheet = SpreadsheetApp.create('Rekap Jawaban UAT - CUCI.IN');
  form.setDestination(FormApp.DestinationType.SPREADSHEET, sheet.getId());

  Logger.log('=== GOOGLE FORM UAT CUCI.IN (1 HALAMAN ONE-SHOT) BERHASIL DIBUAT ===');
  Logger.log('Link Share ke Responden : ' + form.getPublishedUrl());
  Logger.log('Link Edit Form          : ' + form.getEditUrl());
  Logger.log('Link Rekap Google Sheet : ' + sheet.getUrl());
}
