/**
 * Penutup Otomatis BUG-51 s.d. BUG-54 pada Tab "Bug report" — CUCI.IN M3
 * (Menjaga riwayat Retest & Regression lama tetap utuh, menambahkan bukti PHPUnit 2026-12-15,
 *  dan mengubah Status Lifecycle F554, F565, F576, F587 menjadi "Closed" -> 53/53 Closed, 0 Open)
 *
 * Cara Pakai:
 * 1. Buka Google Spreadsheet QA CUCI.IN M3 -> Extensions -> Apps Script.
 * 2. Buat file baru (mis. CloseBug51_54.gs) atau paste di akhir Code.gs, lalu Save.
 * 3. Pilih fungsi `tutupBug51Sampai54` lalu klik Run.
 */
function tutupBug51Sampai54() {
  var ss = SpreadsheetApp.getActiveSpreadsheet();
  var sheet = ss.getSheetByName('Bug report');
  if (!sheet) {
    throw new Error('Sheet "Bug report" tidak ditemukan.');
  }

  var updates = [
    {
      id: 'BUG-51',
      statusCell: 'F554',
      retestCell: 'E563',
      note: 'Retest 2026-12-15 (PHPUnit Bug51To54VerificationTest 4/4 PASS + AdminUserManagementTest & StaffCustomerManagementTest PASS, 99/99 suite PASS): direct DELETE pelanggan tertaut ditolak untuk Admin & Staff; nonaktif/hapus akun mencabut seluruh baris sessions & personal_access_tokens target tanpa mengganggu akun lain. Closed.'
    },
    {
      id: 'BUG-52',
      statusCell: 'F565',
      retestCell: 'E574',
      note: 'Retest 2026-12-15 (PHPUnit Bug51To54VerificationTest 5/5 PASS + ReportExportTest PASS): ekspor CSV & Excel ?month=2026-11 hanya memuat nota November (bukan Desember), PDF valid header %PDF-, dan ?month=2026-13 ditolak validasi tanpa HTTP 500. Closed.'
    },
    {
      id: 'BUG-53',
      statusCell: 'F576',
      retestCell: 'E585',
      note: 'Fix & Retest 2026-12-15 (staff/payments/index.blade.php L46 sm:min-w-[340px] sm:max-w-md & L80 Payment::PENDING_STATUS + npm run build + PHPUnit Bug51To54VerificationTest 3/3 PASS): lebar input pencarian tidak menyempit, placeholder "Cari kode nota atau nama..." utuh, tombol Reset tersembunyi saat filter default kosong dan tampil saat search aktif. Closed.'
    },
    {
      id: 'BUG-54',
      statusCell: 'F587',
      retestCell: 'E596',
      note: 'Retest 2026-12-15 (PHPUnit Bug51To54VerificationTest 2/2 PASS + CustomerComplaintTest & GuestPaymentProofLookupTest PASS): form /customer/complaints/create memakai novalidate tanpa tooltip title native; POST /lookup/payment-proof menampilkan toast "Bukti Pembayaran Terkirim!" tepat 1 kali dan hilang setelah reload. Closed.'
    }
  ];

  for (var i = 0; i < updates.length; i++) {
    var item = updates[i];
    var statusRange = sheet.getRange(item.statusCell);
    var retestRange = sheet.getRange(item.retestCell);

    var prev = String(retestRange.getValue() || '').trim();
    if (prev.indexOf('Bug51To54VerificationTest') === -1) {
      var nextVal = prev ? prev + '\n' + item.note : item.note;
      retestRange.setValue(nextVal);
    }

    statusRange.setValue('Closed');
    Logger.log(item.id + ' -> Closed (' + item.statusCell + ', ' + item.retestCell + ')');
  }

  Logger.log('Selesai: BUG-51..54 Closed. Ringkasan Bug & Metrik QA otomatis menjadi 53 Closed, 0 Open.');
}
