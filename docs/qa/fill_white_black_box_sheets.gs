/**
 * Pengisi Otomatis Tab "Laporan Uji White Box" (80 Jalur) & "Laporan Uji Black Box" (70 TC)
 * Spreadsheet QA CUCI.IN Milestone 3
 *
 * Cara Pakai:
 * 1. Buka Google Spreadsheet QA CUCI.IN M3.
 * 2. Klik menu Extensions -> Apps Script.
 * 3. Buat file script baru (atau paste di Code.gs), salin seluruh kode file ini, lalu Save.
 * 4. Pilih fungsi `isiSemuaLaporanWhiteDanBlackBox` pada dropdown di atas, lalu klik Run.
 * 5. Jika diminta izin akses Google Sheets, klik Review Permissions -> Allow.
 * 6. Selesai: Tab White Box (A14:J93) & Black Box (A15:I84) langsung terisi rapi dan seluruh
 *    rumus kalkulator otomatis di baris atas langsung terhitung tanpa terganggu.
 */

function onOpen() {
  SpreadsheetApp.getUi()
    .createMenu('CUCI.IN QA Helper')
    .addItem('Isi White Box (80) + Black Box (70)', 'isiSemuaLaporanWhiteDanBlackBox')
    .addItem('Isi Laporan Uji White Box Saja', 'isiLaporanWhiteBox')
    .addItem('Isi Laporan Uji Black Box Saja', 'isiLaporanBlackBox')
    .addToUi();
}

function isiSemuaLaporanWhiteDanBlackBox() {
  isiLaporanWhiteBox();
  isiLaporanBlackBox();
  Logger.log('Selesai mengisi Laporan Uji White Box (' + WHITE_BOX_ROWS.length + ' baris) dan Laporan Uji Black Box (' + BLACK_BOX_ROWS.length + ' baris).');
}

function isiLaporanWhiteBox() {
  var ss = SpreadsheetApp.getActiveSpreadsheet();
  var sheet = ss.getSheetByName('Laporan Uji White Box');
  if (!sheet) {
    throw new Error('Sheet "Laporan Uji White Box" tidak ditemukan.');
  }

  var startRow = 14; // Baris 13 adalah header tabel; formula metrik berada di baris 1-10
  var numRows = WHITE_BOX_ROWS.length;
  var numCols = 10;

  ensureEnoughRows_(sheet, startRow + numRows + 5);

  // Bersihkan area data lama mulai baris 14 tanpa menyentuh header/formula
  var clearRows = Math.max(sheet.getLastRow() - startRow + 1, numRows);
  if (clearRows > 0) {
    sheet.getRange(startRow, 1, clearRows, numCols).clearContent();
  }

  var range = sheet.getRange(startRow, 1, numRows, numCols);
  range.setValues(WHITE_BOX_ROWS);
  formatQaTable_(range, 9); // Kolom I (index 9) = Status
  Logger.log('Laporan Uji White Box terisi: ' + numRows + ' baris (A14:J' + (startRow + numRows - 1) + ').');
}

function isiLaporanBlackBox() {
  var ss = SpreadsheetApp.getActiveSpreadsheet();
  var sheet = ss.getSheetByName('Laporan Uji Black Box');
  if (!sheet) {
    throw new Error('Sheet "Laporan Uji Black Box" tidak ditemukan.');
  }

  var startRow = 15; // Baris 14 adalah header tabel; formula metrik berada di baris 1-11
  var numRows = BLACK_BOX_ROWS.length;
  var numCols = 9;

  ensureEnoughRows_(sheet, startRow + numRows + 5);

  var clearRows = Math.max(sheet.getLastRow() - startRow + 1, numRows);
  if (clearRows > 0) {
    sheet.getRange(startRow, 1, clearRows, numCols).clearContent();
  }

  var range = sheet.getRange(startRow, 1, numRows, numCols);
  range.setValues(BLACK_BOX_ROWS);
  formatQaTable_(range, 7); // Kolom G (index 7) = Status
  Logger.log('Laporan Uji Black Box terisi: ' + numRows + ' baris (A15:I' + (startRow + numRows - 1) + ').');
}

function ensureEnoughRows_(sheet, requiredRows) {
  var maxRows = sheet.getMaxRows();
  if (maxRows < requiredRows) {
    sheet.insertRowsAfter(maxRows, requiredRows - maxRows);
  }
}

function formatQaTable_(range, statusColOneBased) {
  range.setWrap(true);
  range.setVerticalAlignment('top');
  range.setFontFamily('Arial');
  range.setFontSize(10);
  range.setBorder(true, true, true, true, true, true, '#cbd5e1', SpreadsheetApp.BorderStyle.SOLID);

  var sheet = range.getSheet();
  var startRow = range.getRow();
  var values = range.getValues();
  var statusBgs = [];
  var statusFgs = [];

  for (var i = 0; i < values.length; i++) {
    var st = String(values[i][statusColOneBased - 1] || '').toUpperCase();
    if (st === 'PASS') {
      statusBgs.push(['#d9ead3']);
      statusFgs.push(['#137333']);
    } else if (st === 'FAIL') {
      statusBgs.push(['#f4cccc']);
      statusFgs.push(['#a61c00']);
    } else if (st === 'BLOCKED') {
      statusBgs.push(['#fce5cd']);
      statusFgs.push(['#b45f06']);
    } else {
      statusBgs.push(['#e2e8f0']);
      statusFgs.push(['#334155']);
    }
  }

  var statusRange = sheet.getRange(startRow, statusColOneBased, values.length, 1);
  statusRange.setBackgrounds(statusBgs);
  statusRange.setFontColors(statusFgs);
  statusRange.setFontWeight('bold');
  statusRange.setHorizontalAlignment('center');
}

var WHITE_BOX_ROWS = [
  [
    "WB-01",
    "Maulana Ahmad Bukhori",
    "App\\Http\\Middleware\\EnsureIdempotency::handle (L20-27)",
    "D1: blank($key)",
    "T",
    "POST /staff/transactions tanpa header Idempotency-Key maupun input idempotency_key",
    "Pass-through langsung ke $next($request) tanpa membuat record idempotency_keys (backward compatibility)",
    "PASS — Request diteruskan ke controller dan transaksi tercipta normal tanpa entri idempotency_keys (PHPUnit IdempotencyTransactionTest)",
    "PASS",
    "tests/Feature/IdempotencyTransactionTest.php (build c8d53c0, 97/97 PASS)"
  ],
  [
    "WB-02",
    "Maulana Ahmad Bukhori",
    "App\\Http\\Middleware\\EnsureIdempotency::handle (L58-71)",
    "D1: blank($key); D2: !$isNewRecord; D3: isExpired(); D4: status==='processing'",
    "F -> T -> F -> T",
    "POST /staff/transactions dengan Idempotency-Key yang statusnya masih 'processing' di DB",
    "Menolak request konkuren dengan HTTP 409 Conflict dan pesan 'Permintaan sedang diproses. Mohon tunggu sesaat.'",
    "PASS — HTTP 409 JSON dikembalikan sesuai kontrak, transaksi tidak terbuat ganda",
    "PASS",
    "tests/Feature/IdempotencyTransactionTest.php (build c8d53c0)"
  ],
  [
    "WB-03",
    "Maulana Ahmad Bukhori",
    "App\\Http\\Middleware\\EnsureIdempotency::handle (L73-83)",
    "D1: blank($key); D2: !$isNewRecord; D4: status==='processing'; D5: request_hash!==$currentHash",
    "F -> T -> F -> F -> T",
    "POST /staff/transactions memakai Idempotency-Key yang sudah selesai tetapi payload item/customer diubah",
    "Menolak dengan HTTP 422 Unprocessable Content ('Idempotency key payload mismatch.')",
    "PASS — HTTP 422 dikembalikan; hash SHA-256 kanonis mendeteksi perubahan payload dan memblokir replay",
    "PASS",
    "tests/Feature/IdempotencyTransactionTest.php (build c8d53c0)"
  ],
  [
    "WB-04",
    "Maulana Ahmad Bukhori",
    "App\\Http\\Middleware\\EnsureIdempotency::handle (L44-83, L220-250)",
    "D1..D5: F, T, F, F, F; D6: status==='completed'",
    "F -> T -> F -> F -> F -> T",
    "POST /staff/transactions ulang dengan Idempotency-Key, user_id, route, dan payload identik",
    "Replay respons tersimpan dengan header Idempotent-Replayed: true tanpa insert transaksi baru",
    "PASS — Redirect & flash direplay identik dengan header Idempotent-Replayed: true; jumlah transaksi tetap 1",
    "PASS",
    "tests/Feature/IdempotencyTransactionTest.php (build c8d53c0)"
  ],
  [
    "WB-05",
    "Maulana Ahmad Bukhori",
    "App\\Services\\TransactionCalculator::calculate (L31-33, L64-66)",
    "D1: $items===[]; D2: !is_numeric($weight) || weight<=0",
    "F -> T",
    "TransactionCalculator::calculate([['service_id' => $svc->id, 'weight' => 0]])",
    "Melempar InvalidArgumentException ('Berat cucian ... harus berupa angka lebih besar dari 0.')",
    "PASS — InvalidArgumentException terlempar sesuai guard L64-66; kalkulasi negatif/nol ditolak",
    "PASS",
    "tests/Feature/TransactionCalculatorTest.php (build c8d53c0)"
  ],
  [
    "WB-06",
    "Maulana Ahmad Bukhori",
    "App\\Services\\TransactionCalculator::calculate (L88-96)",
    "D1..D4: valid; D5: minimum_order>0 && weight<minimum_order",
    "T",
    "TransactionCalculator::calculate([['service_id' => $svcMin2Kg->id, 'weight' => '1.20']]) dengan harga Rp10.000/kg",
    "is_minimum_order_applied=true, weight='1.20', billable_weight='2.00', subtotal='20000.00' (BUG-08)",
    "PASS — Berat fisik 1.20 kg tetap tercatat, billable_weight=2.00 kg, subtotal=20000.00 terverifikasi",
    "PASS",
    "tests/Feature/TransactionCalculatorTest.php (build c8d53c0)"
  ],
  [
    "WB-07",
    "Daysyani Sophi Masayu",
    "App\\Policies\\ComplaintPolicy::view (L22-27)",
    "D1: in_array($user->role, ['admin','staff'], true)",
    "T",
    "Gate::forUser($staffUser)->allows('view', $complaint)",
    "Mengembalikan true (admin dan staff berhak melihat seluruh tiket & foto komplain operasional)",
    "PASS — ComplaintPolicy::view mengembalikan true untuk role admin dan staff",
    "PASS",
    "tests/Unit/ComplaintPolicyTest.php (build c8d53c0)"
  ],
  [
    "WB-08",
    "Daysyani Sophi Masayu",
    "App\\Policies\\ComplaintPolicy::view (L25-32)",
    "D1: admin/staff; D2: role==='customer' && customer!==null; D3: transaction->customer_id===user->customer->id",
    "F -> T -> T",
    "Gate::forUser($ownerCustomer)->allows('view', $ownComplaint)",
    "Mengembalikan true (pelanggan pemilik transaksi berhak mengakses tiket & foto komplain miliknya)",
    "PASS — ComplaintPolicy::view mengembalikan true saat customer_id transaksi cocok dengan pemilik",
    "PASS",
    "tests/Unit/ComplaintPolicyTest.php (build c8d53c0)"
  ],
  [
    "WB-09",
    "Daysyani Sophi Masayu",
    "App\\Policies\\ComplaintPolicy::view (L25-34)",
    "D1: admin/staff; D2: customer && customer!==null; D3: transaction->customer_id===user->customer->id",
    "F -> T -> F",
    "Gate::forUser($otherCustomer)->allows('view', $complaintCustomerA)",
    "Mengembalikan false (mencegah IDOR lintas pelanggan; route mengembalikan HTTP 403)",
    "PASS — ComplaintPolicy::view mengembalikan false untuk pelanggan non-pemilik (Anti-IDOR lulus)",
    "PASS",
    "tests/Unit/ComplaintPolicyTest.php (build c8d53c0)"
  ],
  [
    "WB-10",
    "Daysyani Sophi Masayu",
    "App\\Policies\\ComplaintPolicy::create & delete (L40-43, L56-59)",
    "D1(create): role==='customer' && customer!==null; D1(delete): role==='admin'",
    "T / F",
    "create() dipanggil oleh customer tanpa profil vs customer berprofil; delete() dipanggil staff vs admin",
    "create() true hanya untuk customer berprofil; delete() true hanya untuk admin",
    "PASS — Seluruh guard create, update, dan delete sesuai matriks peran Policy",
    "PASS",
    "tests/Unit/ComplaintPolicyTest.php (build c8d53c0)"
  ],
  [
    "WB-11",
    "Daysyani Sophi Masayu",
    "App\\Policies\\TransactionPolicy::view (L22-35)",
    "D1: admin/staff; D2: customer && customer!==null; D3: transaction->customer_id===user->customer->id",
    "F -> T -> T",
    "Gate::forUser($ownerCustomer)->allows('view', $ownTransaction)",
    "Mengembalikan true untuk pemilik transaksi",
    "PASS — TransactionPolicy::view mengembalikan true untuk pemilik nota",
    "PASS",
    "tests/Unit/TransactionPolicyTest.php (build c8d53c0)"
  ],
  [
    "WB-12",
    "Daysyani Sophi Masayu",
    "App\\Policies\\TransactionPolicy::view & delete (L25-35, L56-59)",
    "D1: admin/staff; D2: customer && customer!==null; D3: customer_id match; D4(delete): role==='admin'",
    "F -> T -> F; F",
    "view() oleh customer lain pada nota orang lain; delete() oleh staff",
    "view() mengembalikan false (anti-IDOR); delete() mengembalikan false untuk staff",
    "PASS — Isolasi akses transaksi lintas customer & larangan delete oleh staff terverifikasi",
    "PASS",
    "tests/Unit/TransactionPolicyTest.php (build c8d53c0)"
  ],
  [
    "WB-13",
    "Nayla Annora Nobel Widyonarko",
    "App\\Services\\PublicTransactionLookup::resolveForWeb (L128-151)",
    "D1: hasRawNullByte; D2: rawTokenStr!==''; D3: containsNullByte || !isValidPublicToken",
    "F -> T -> F",
    "resolveForWeb('AbCd1234EfGh5678', null, null, null) dengan token QR valid di DB",
    "Mengembalikan transaction valid dengan searched=true dan requires_phone_verification=false",
    "PASS — Jalur akses instan QR/tautan WA melalui public_token valid langsung menampilkan transaksi",
    "PASS",
    "tests/Feature/TransactionLookupTest.php (build c8d53c0)"
  ],
  [
    "WB-14",
    "Nayla Annora Nobel Widyonarko",
    "App\\Services\\PublicTransactionLookup::resolveForWeb (L166-176)",
    "D1..D3: F; D4: rawCodeStr===''; D5: containsNullByte || !isValidTransactionCode",
    "F -> F -> T",
    "resolveForWeb(null, \"TRX-0001\\0\", null, null) atau format kode rusak",
    "Menolak sebelum menyentuh DB: transaction=null, searched=true, requires_phone_verification=false",
    "PASS — Input NUL byte / format kode tidak valid ditolak aman tanpa query PostgreSQL",
    "PASS",
    "tests/Feature/TransactionLookupTest.php & TrackingApiTest.php (build c8d53c0)"
  ],
  [
    "WB-15",
    "Nayla Annora Nobel Widyonarko",
    "App\\Services\\PublicTransactionLookup::resolveForWeb (L197-225)",
    "D4: rawCodeStr!==''; D6: canBypassPhoneVerification($user); D7: rawPhoneStr===''",
    "F -> F -> T",
    "resolveForWeb(null, 'TRX-0001', '', null) oleh Guest tanpa 4 digit HP",
    "Tanpa existence oracle global: transaction=null, searched=false, requires_phone_verification=true",
    "PASS — Guest diminta memasukkan 4 digit akhir HP tanpa membocorkan apakah kode nota ada atau tidak",
    "PASS",
    "tests/Feature/TransactionLookupTest.php (build c8d53c0)"
  ],
  [
    "WB-16",
    "Nayla Annora Nobel Widyonarko",
    "App\\Services\\PublicTransactionLookup::matchesCustomerPhoneLast4 (L59-72)",
    "D1: !isValidPhoneLast4; D2: strlen($digits)<4; D3: hash_equals(last4, input)",
    "F -> F -> T / F",
    "matchesCustomerPhoneLast4($trxPhone081234567890, '7890') vs '0000'",
    "Mengembalikan true untuk '7890' dan false untuk '0000' secara constant-time (hash_equals)",
    "PASS — Validasi 4 digit akhir HP lulus untuk input cocok dan menolak input salah",
    "PASS",
    "tests/Feature/TransactionLookupTest.php & GuestPaymentProofLookupTest.php (build c8d53c0)"
  ],
  [
    "WB-17",
    "Nayla Annora Nobel Widyonarko",
    "App\\Services\\VerifyPayment::execute (L24-32)",
    "D1: !in_array($decision, [APPROVE, REJECT]); D2: decision===REJECT && notes===null",
    "F -> T",
    "VerifyPayment::execute($pendingPayment, VerifyPayment::REJECT, $staff->id, '   ')",
    "Melempar InvalidArgumentException ('Alasan penolakan wajib diisi agar pelanggan tahu apa yang perlu diperbaiki.')",
    "PASS — Penolakan bukti bayar tanpa catatan alasan ditolak oleh guard L30-32 (20/20 PASS, 78 assertions)",
    "PASS",
    "tests/Feature/CashierPaymentVerificationTest.php (build c8d53c0)"
  ],
  [
    "WB-18",
    "Nayla Annora Nobel Widyonarko",
    "App\\Services\\VerifyPayment::execute (L46-68, L77-81)",
    "D3: !isPendingVerification; D4: decision===APPROVE; D5: status===Dibatalkan; D6: amount>remaining",
    "F -> T -> F -> F",
    "VerifyPayment::execute($pendingPayment, VerifyPayment::APPROVE, $staff->id) dengan nominal <= remaining_amount",
    "Status berubah ke 'Terverifikasi', payment_type dihitung ulang, dan bukti pending stale ditutup otomatis",
    "PASS — Approval atomik sukses, transaksi menjadi Lunas, dan stale pending proofs ditutup (20/20 PASS)",
    "PASS",
    "tests/Feature/CashierPaymentVerificationTest.php & Unit/TransactionPaymentTest.php"
  ],
  [
    "WB-19",
    "Gargarina Nanda Iswati (Ayin)",
    "App\\Http\\Resources\\TransactionResource::toArray (L20-39)",
    "D1: whenLoaded('customer'); D2: whenLoaded('details'); D3: remaining_amount<=0",
    "T -> T -> T",
    "(new TransactionResource($trx->load(['customer', 'details'])))->toArray($request) saat lunas",
    "Mengembalikan integer uang, ISO 8601 timestamp, is_paid=true, customer.name tersamar, tanpa field customer.phone",
    "PASS — Struktur JSON sesuai kontrak OpenAPI; tidak ada kebocoran nomor HP maupun nama penuh (BUG-13)",
    "PASS",
    "tests/Feature/Api/TransactionResourceTest.php (build c8d53c0)"
  ],
  [
    "WB-20",
    "Gargarina Nanda Iswati (Ayin)",
    "App\\Http\\Resources\\TransactionResource::toArray (L25-37)",
    "D1: whenLoaded('customer'); D2: whenLoaded('details')",
    "F -> F",
    "(new TransactionResource($trxWithoutRelations))->toArray($request)",
    "Relasi customer dan items tidak di-query lazy (proteksi N+1 via MissingValue)",
    "PASS — Relasi tidak termuat dihilangkan dari output tanpa memicu kueri tambahan",
    "PASS",
    "tests/Feature/Api/TransactionResourceTest.php (build c8d53c0)"
  ],
  [
    "WB-21",
    "Gargarina Nanda Iswati (Ayin)",
    "App\\Http\\Resources\\TransactionResource::maskCustomerName (L44-55)",
    "D1: $trimmed===''",
    "T / F",
    "maskCustomerName('') vs maskCustomerName('Budi Santoso')",
    "Input kosong -> 'Pelanggan Umum'; input multi-kata -> 'B*** S******'",
    "PASS — Fallback nama kosong dan masking per kata Str::mask(..., '*', 1) terverifikasi",
    "PASS",
    "tests/Feature/Api/TransactionResourceTest.php (build c8d53c0)"
  ],
  [
    "WB-22",
    "Gargarina Nanda Iswati (Ayin)",
    "App\\Services\\MasterDataCsv::hasFormulaPrefix (L126-139)",
    "D1: value===''; D2: starts_with(\\t|\\r); D3: ltrim[0] in ['=','+','-','@']",
    "F -> F -> T",
    "hasFormulaPrefix('=CMD|\" /C calc\"!A0') dan hasFormulaPrefix(\" +SUM(A1:A2)\")",
    "Mengembalikan true untuk awalan formula spreadsheet berbahaya (=, +, -, @, tab, CR)",
    "PASS — Deteksi Spreadsheet Formula Injection aktif pada seluruh prefix berbahaya (BUG-16)",
    "PASS",
    "tests/Feature/MasterDataCsvImportTest.php (build c8d53c0)"
  ],
  [
    "WB-23",
    "Gargarina Nanda Iswati (Ayin)",
    "App\\Services\\MasterDataCsv::parse (L40-68)",
    "D1: firstLine===false; D2: BOM UTF-8; D3: !mb_check_encoding; D4: detectDelimiter===null",
    "F -> T -> F -> T",
    "parse($csvWrongHeader, ['nama', 'no_hp', 'alamat'])",
    "Melempar ValidationException ('Header CSV tidak sesuai template. Kolom wajib berurutan: ...')",
    "PASS — Header CSV tidak sesuai template ditolak sebelum proses insert database",
    "PASS",
    "tests/Feature/MasterDataCsvImportTest.php (build c8d53c0)"
  ],
  [
    "WB-24",
    "Gargarina Nanda Iswati (Ayin)",
    "App\\Services\\MasterDataCsv::parse (L81-103)",
    "D5: count($cells)!==$expectedCount; D6: count($rows)>=MAX_ROWS (1000)",
    "F -> T",
    "parse($csvWith1001Rows, $expectedHeaders)",
    "Melempar ValidationException ('Jumlah data melebihi batas maksimal 1.000 baris per impor.')",
    "PASS — Batas maksimal 1.000 baris per impor ditegakkan dan mencegah overload memori",
    "PASS",
    "tests/Feature/MasterDataCsvImportTest.php (build c8d53c0)"
  ],
  [
    "WB-25",
    "Muh. Zaky Dawamul Busro",
    "App\\Http\\Middleware\\EnsureUserHasRole::handle (L16-22)",
    "D1: !$user",
    "T",
    "GET /admin/reports oleh Guest (belum login)",
    "Redirect ke route('login') (HTTP 302)",
    "PASS — Guest diarahkan ke halaman /login sebelum menyentuh controller",
    "PASS",
    "tests/Feature/Auth/LoginTest.php (build c8d53c0)"
  ],
  [
    "WB-26",
    "Muh. Zaky Dawamul Busro",
    "App\\Http\\Middleware\\EnsureUserHasRole::handle (L20-28)",
    "D1: !$user; D2: !in_array($user->role, $roles, true)",
    "F -> T",
    "GET /admin/reports oleh user ber-role 'staff' pada grup middleware role:admin",
    "Abort HTTP 403 Forbidden ('Akses ditolak. Anda tidak memiliki izin untuk mengakses halaman ini.')",
    "PASS — Staff ditolak HTTP 403 pada rute khusus admin (BUG-17 teratasi)",
    "PASS",
    "tests/Feature/Auth/LoginTest.php & ReportExportTest.php (build c8d53c0)"
  ],
  [
    "WB-27",
    "Muh. Zaky Dawamul Busro",
    "App\\Http\\Middleware\\EnsureUserIsActive::handle (L17-33)",
    "D1: $user && !$user->is_active",
    "T",
    "Request terautentikasi oleh user dengan is_active=false",
    "Auth::logout(), session invalidate & regenerateToken, redirect ke /login dengan error akun dinonaktifkan",
    "PASS — Sesi user nonaktif langsung dicabut dan dialihkan ke /login dengan pesan error",
    "PASS",
    "tests/Feature/Auth/LoginTest.php (build c8d53c0)"
  ],
  [
    "WB-28",
    "Muh. Zaky Dawamul Busro",
    "App\\Support\\IndonesianMobileNumber::validationError (L21-26)",
    "D1: !preg_match('/^\\+?[0-9]+\\z/', $compact)",
    "T",
    "IndonesianMobileNumber::validationError('0812-abc-999')",
    "Mengembalikan pesan error karakter non-angka / posisi tanda + tidak valid",
    "PASS — Input non-numerik ditolak pada guard L24-26",
    "PASS",
    "tests/Unit/IndonesianMobileNumberTest.php (build c8d53c0)"
  ],
  [
    "WB-29",
    "Muh. Zaky Dawamul Busro",
    "App\\Support\\IndonesianMobileNumber::validationError (L28-37)",
    "D1: F; D2: !preg_match('/^08[1-9]/', $local); D3: match strlen <10 / >14 / default",
    "F -> F -> <10 (T)",
    "IndonesianMobileNumber::validationError('0812345') (7 digit) dan '0681' (BUG-06)",
    "Mengembalikan pesan error terlalu pendek (<10 digit) atau prefix bukan 08/+628",
    "PASS — Nomor HP 4–9 digit dan prefix invalid ditolak secara konsisten",
    "PASS",
    "tests/Unit/IndonesianMobileNumberTest.php (build c8d53c0)"
  ],
  [
    "WB-30",
    "Muh. Zaky Dawamul Busro",
    "App\\Support\\IndonesianMobileNumber::normalize & localCandidate (L11-16, L43-51)",
    "D1(match): +628 / 628 / 8 / default; D2: preg_match(LocalPattern, $local)",
    "+628 -> T",
    "IndonesianMobileNumber::normalize('+62 812-3456-7890')",
    "Menghapus pemisah dan menormalisasi ke format lokal '081234567890'",
    "PASS — Normalisasi +628, 628, dan pemisah spasi/strip menghasilkan '081234567890'",
    "PASS",
    "tests/Unit/IndonesianMobileNumberTest.php (build c8d53c0)"
  ],
  [
    "WB-31",
    "Maulana Ahmad Bukhori",
    "App\\Services\\CreateTransaction::execute (L57-59)",
    "D1: empty($createdBy)",
    "T",
    "execute(['customer_id'=>$customer->id,'items'=>[['service_id'=>$service->id,'weight'=>2]]])",
    "Tolak transaksi tanpa ID staf",
    "PASS — InvalidArgumentException dengan pesan sesuai /created by/i (PHPUnit CreateTransactionTest::test_rejects_missing_created_by_in_payload)",
    "PASS",
    "tests/Feature/CreateTransactionTest.php (build c8d53c0)"
  ],
  [
    "WB-32",
    "Maulana Ahmad Bukhori",
    "App\\Services\\RecordPayment::execute (L70-73)",
    "D1: $amount > $remaining",
    "T",
    "POST staff.transactions.payments.store, Tunai 60000, sisa 50000",
    "Tolak pembayaran berlebih",
    "PASS — Galat amount, tabel payments kosong (PHPUnit RecordPaymentTest::test_cannot_record_payment_exceeding_remaining_amount)",
    "PASS",
    "tests/Feature/RecordPaymentTest.php (build c8d53c0)"
  ],
  [
    "WB-33",
    "Maulana Ahmad Bukhori",
    "App\\Enums\\TransactionStatus::isRollbackTo (L60-64)",
    "D1: Target tidak valid, Dibatalkan, atau status asal terminal",
    "F",
    "Diproses->isRollbackTo(Selesai) melalui PATCH staff.transactions.status tanpa notes",
    "Teruskan perbandingan rank, perpindahan maju tidak memerlukan alasan",
    "PASS — Status Selesai, riwayat tersimpan dengan notes=null (PHPUnit TransactionStatusRollbackTest::test_forward_progression_does_not_require_notes)",
    "PASS",
    "tests/Feature/TransactionStatusRollbackTest.php (build c8d53c0)"
  ],
  [
    "WB-34",
    "Maulana Ahmad Bukhori",
    "App\\Http\\Controllers\\Staff\\TransactionController::updateStatus (L218-222)",
    "D1: isRollbackTo($newStatus) && empty($notes)",
    "T",
    "PATCH staff.transactions.status, Selesai → Diproses, notes=''",
    "Wajibkan alasan koreksi",
    "PASS — Galat notes, status tetap Selesai (PHPUnit TransactionStatusRollbackTest::test_rollback_requires_reason_notes)",
    "PASS",
    "tests/Feature/TransactionStatusRollbackTest.php (build c8d53c0)"
  ],
  [
    "WB-35",
    "Maulana Ahmad Bukhori",
    "App\\Http\\Controllers\\Staff\\TransactionController::updateStatus (L204-208)",
    "D2: Target Dibatalkan && !canBeCancelled()",
    "T",
    "PATCH staff.transactions.status dari Diproses dan Selesai ke Dibatalkan dengan alasan",
    "Tolak pembatalan setelah proses dimulai",
    "PASS — Galat status, kedua status asal tetap (PHPUnit TransactionStatusRollbackTest::test_cannot_cancel_transaction_when_status_is_diproses_or_selesai)",
    "PASS",
    "tests/Feature/TransactionStatusRollbackTest.php (build c8d53c0)"
  ],
  [
    "WB-36",
    "Maulana Ahmad Bukhori",
    "App\\Http\\Controllers\\Staff\\TransactionController::updateStatus (L211-215)",
    "D3: Target Dibatalkan && empty($notes)",
    "T",
    "PATCH staff.transactions.status, Diterima → Dibatalkan, notes=''",
    "Minta alasan pembatalan",
    "PASS — Galat notes, status tetap Diterima (PHPUnit TransactionStatusRollbackTest::test_cancelling_requires_cancellation_reason)",
    "PASS",
    "tests/Feature/TransactionStatusRollbackTest.php (build c8d53c0)"
  ],
  [
    "WB-37",
    "Maulana Ahmad Bukhori",
    "App\\Http\\Controllers\\Staff\\TransactionController::updateStatus (L225-229)",
    "D4: Target Diambil && status asal bukan Selesai",
    "T",
    "PATCH staff.transactions.status, Diterima → Diambil, Tunai 50000 dari 50000",
    "Cegah pengambilan sebelum cucian selesai",
    "PASS — Galat status, transaksi tetap Diterima (PHPUnit TransactionStatusPickupPaymentProtectionTest::test_cannot_set_status_to_diambil_directly_from_diterima_even_when_paid_off)",
    "PASS",
    "tests/Feature/TransactionStatusPickupPaymentProtectionTest.php (build c8d53c0)"
  ],
  [
    "WB-38",
    "Maulana Ahmad Bukhori",
    "App\\Http\\Controllers\\Staff\\TransactionController::updateStatus (L231-235)",
    "D5: Target Diambil && !$current->isPaidOff()",
    "T",
    "PATCH staff.transactions.status, Selesai → Diambil tanpa pembayaran",
    "Tahan penyerahan hingga lunas",
    "PASS — Galat status, transaksi tetap Selesai (PHPUnit TransactionStatusPickupPaymentProtectionTest::test_cannot_set_status_to_diambil_if_unpaid)",
    "PASS",
    "tests/Feature/TransactionStatusPickupPaymentProtectionTest.php (build c8d53c0)"
  ],
  [
    "WB-39",
    "Maulana Ahmad Bukhori",
    "App\\Http\\Requests\\StoreTransactionRequest::prepareForValidation (L46-53)",
    "D1: Berat mengandung koma tanpa titik",
    "T",
    "POST staff.transactions.store, items[0][weight]='2,5', tarif 10000",
    "Normalisasi koma desimal sebelum perhitungan",
    "PASS — Berat 2.50, subtotal 25000.00 (PHPUnit StoreTransactionTest::test_store_accepts_comma_decimal_weight_and_pos_view_avoids_one_decimal_rounding)",
    "PASS",
    "tests/Feature/StoreTransactionTest.php (build c8d53c0)"
  ],
  [
    "WB-40",
    "Maulana Ahmad Bukhori",
    "App\\Http\\Middleware\\AddSecurityHeaders::handle (L24-26)",
    "D1: !headers->has('X-Frame-Options')",
    "T",
    "GET /",
    "Tambahkan X-Frame-Options jika belum ada",
    "PASS — HTTP 200, X-Frame-Options=SAMEORIGIN (PHPUnit PublicLookupSecurityAuditTest::test_security_headers_are_attached_to_responses)",
    "PASS",
    "tests/Feature/PublicLookupSecurityAuditTest.php (build c8d53c0)"
  ],
  [
    "WB-41",
    "Daysyani Sophi Masayu",
    "App\\Http\\Requests\\Customer\\StoreComplaintRequest::rules (L55-59)",
    "D1: $status === 'Dibatalkan'",
    "T",
    "POST customer.complaints.store, nota sendiri Dibatalkan, subjek Komplain nota dibatalkan",
    "Tolak komplain untuk nota batal",
    "PASS — Sesi memuat galat transaction_id (PHPUnit CustomerComplaintTest::test_customer_cannot_complaint_canceled_transaction)",
    "PASS",
    "tests/Feature/CustomerComplaintTest.php (build c8d53c0)"
  ],
  [
    "WB-42",
    "Daysyani Sophi Masayu",
    "App\\Http\\Requests\\Customer\\StoreComplaintRequest::rules (L62-68)",
    "D2: $hasActiveComplaint",
    "T",
    "POST customer.complaints.store kedua untuk nota dengan tiket Menunggu",
    "Cegah dua tiket aktif untuk nota yang sama",
    "PASS — Sesi memuat galat transaction_id (PHPUnit CustomerComplaintTest::test_customer_cannot_submit_duplicate_active_complaint)",
    "PASS",
    "tests/Feature/CustomerComplaintTest.php (build c8d53c0)"
  ],
  [
    "WB-43",
    "Daysyani Sophi Masayu",
    "App\\Http\\Controllers\\Customer\\ComplaintController::store (L145-161)",
    "D1: hasFile('photo') && $photoPath terisi",
    "T",
    "POST customer.complaints.store, photo=baju_noda.jpg",
    "Simpan foto privat dan antrekan kompresi setelah commit",
    "PASS — Berkas ada di PHOTO_DISK, CompressComplaintPhoto memuat ID tiket yang benar (PHPUnit CustomerComplaintTest::test_customer_can_upload_complaint_photo_and_dispatches_compress_job)",
    "PASS",
    "tests/Feature/CustomerComplaintTest.php (build c8d53c0)"
  ],
  [
    "WB-44",
    "Daysyani Sophi Masayu",
    "App\\Http\\Controllers\\Customer\\ComplaintController::photo (L199-215)",
    "D1: !Storage::disk($disk)->exists($complaint->photo_path)",
    "F",
    "GET complaints.photo sebagai pemilik, fake_noda.jpg tersedia di disk privat",
    "Sajikan foto langsung dari disk privat",
    "PASS — HTTP 200, Content-Disposition inline dengan filename=\"fake_noda.jpg\" (PHPUnit CustomerComplaintTest::test_authorized_customer_can_view_complaint_photo)",
    "PASS",
    "tests/Feature/CustomerComplaintTest.php (build c8d53c0)"
  ],
  [
    "WB-45",
    "Daysyani Sophi Masayu",
    "App\\Http\\Controllers\\Customer\\ComplaintController::photo (L194-196)",
    "D2: !$complaint->photo_path",
    "T",
    "GET complaints.photo sebagai pemilik, photo_path=null",
    "Hentikan permintaan foto tanpa lokasi berkas",
    "PASS — HTTP 404 (PHPUnit CustomerComplaintTest::test_returns_404_when_complaint_photo_does_not_exist)",
    "PASS",
    "tests/Feature/CustomerComplaintTest.php (build c8d53c0)"
  ],
  [
    "WB-46",
    "Daysyani Sophi Masayu",
    "App\\Http\\Controllers\\Staff\\ComplaintController::index (L33-36)",
    "D1: Status termasuk Menunggu, Diproses, Selesai",
    "T",
    "GET staff.complaints.index?status=Menunggu dengan tiket Menunggu dan Selesai",
    "Tampilkan hanya tiket Menunggu",
    "PASS — HTTP 200, subjek tiket Menunggu terlihat dan tiket Selesai tidak terlihat (PHPUnit StaffComplaintManagementTest::test_staff_can_filter_complaints_by_status)",
    "PASS",
    "tests/Feature/StaffComplaintManagementTest.php (build c8d53c0)"
  ],
  [
    "WB-47",
    "Daysyani Sophi Masayu",
    "App\\Http\\Controllers\\Staff\\ComplaintController::update (L111-118)",
    "D1: array_key_exists('response', $validated)",
    "T",
    "PATCH staff.complaints.update, status=Diproses, response='Kami sedang mencarikan kancing cadangan yang sesuai dan akan segera kami pasang kembali.'",
    "Simpan tanggapan dan identitas staf",
    "PASS — Tanggapan cocok, status Diproses, handled_by sesuai staf dan handled_at terisi (PHPUnit StaffComplaintManagementTest::test_staff_can_update_complaint_status_and_response_successfully)",
    "PASS",
    "tests/Feature/StaffComplaintManagementTest.php (build c8d53c0)"
  ],
  [
    "WB-48",
    "Daysyani Sophi Masayu",
    "App\\Services\\ComplaintCodeGenerator::generate (L30-36)",
    "D1: Tiket terakhir ada dan kodenya cocok pola CMP-angka",
    "F",
    "POST customer.complaints.store pertama, subjek Baju kemeja putih tertukar",
    "Mulai penomoran CMP- dari 1",
    "PASS — Tiket Menunggu dibuat, awalan CMP- terkonfirmasi (PHPUnit CustomerComplaintTest::test_customer_can_store_complaint_successfully)",
    "PASS",
    "tests/Feature/CustomerComplaintTest.php (build c8d53c0)"
  ],
  [
    "WB-49",
    "Daysyani Sophi Masayu",
    "App\\Jobs\\CompressComplaintPhoto::handle (L70-83)",
    "D1: $dimensions === null",
    "F",
    "handle() untuk keluhan.jpg 2400×1800",
    "Perkecil foto sambil mempertahankan rasio",
    "PASS — Dimensi akhir 1280×960 (PHPUnit OptimizePaymentProofTest::test_compress_complaint_photo_resizes_valid_image_and_skips_pixel_flood)",
    "PASS",
    "tests/Feature/OptimizePaymentProofTest.php (build c8d53c0)"
  ],
  [
    "WB-50",
    "Daysyani Sophi Masayu",
    "App\\Jobs\\CompressComplaintPhoto::handle (L70-77)",
    "D1: $dimensions === null",
    "T",
    "handle() untuk header bomb-keluhan.png 6000×6000",
    "Lewati foto yang melampaui batas piksel",
    "PASS — Dimensi tetap 6000×6000 (PHPUnit OptimizePaymentProofTest::test_compress_complaint_photo_resizes_valid_image_and_skips_pixel_flood)",
    "PASS",
    "tests/Feature/OptimizePaymentProofTest.php (build c8d53c0)"
  ],
  [
    "WB-51",
    "Nayla Annora Nobel Widyonarko",
    "App\\Services\\SubmitPaymentProof::execute (L56-58)",
    "D1: $status->isTerminal()",
    "T",
    "POST customer.transactions.payment-proofs.store, Dibatalkan, Transfer 50000, bukti-transfer.jpg",
    "Tolak bukti dan bersihkan unggahan",
    "PASS — Galat amount, 0 pembayaran, disk kosong dan antrean kosong (PHPUnit CustomerPaymentProofUploadTest::test_cannot_upload_proof_for_cancelled_transaction)",
    "PASS",
    "tests/Feature/CustomerPaymentProofUploadTest.php (build c8d53c0)"
  ],
  [
    "WB-52",
    "Nayla Annora Nobel Widyonarko",
    "App\\Services\\SubmitPaymentProof::execute (L60-62)",
    "D2: remaining_amount <= 0",
    "T",
    "POST customer.transactions.payment-proofs.store, Transfer 50000 setelah tagihan 50000 lunas",
    "Tolak pembayaran tambahan",
    "PASS — Galat amount menyatakan transaksi sudah lunas (PHPUnit CustomerPaymentProofUploadTest::test_cannot_upload_proof_for_paid_off_transaction)",
    "PASS",
    "tests/Feature/CustomerPaymentProofUploadTest.php (build c8d53c0)"
  ],
  [
    "WB-53",
    "Nayla Annora Nobel Widyonarko",
    "App\\Services\\SubmitPaymentProof::execute (L71-73)",
    "D3: $amount > $submittable",
    "T",
    "POST customer.transactions.payment-proofs.store, Transfer 25000, sisa yang dapat diajukan 20000",
    "Perhitungkan bukti yang menunggu verifikasi",
    "PASS — Galat amount menyebut Rp 25.000 dan Rp 20.000, tersisa 1 pembayaran dan disk kosong (PHPUnit CustomerPaymentProofUploadTest::test_amount_cannot_exceed_bill_minus_pending_proofs)",
    "PASS",
    "tests/Feature/CustomerPaymentProofUploadTest.php (build c8d53c0)"
  ],
  [
    "WB-54",
    "Nayla Annora Nobel Widyonarko",
    "App\\Http\\Requests\\GuestPaymentProofRequest::rules (L38-44)",
    "D1: Rule::dimensions()->maxWidth(4096)->maxHeight(4096) terpenuhi",
    "F",
    "POST transactions.lookup.payment-proof, phone_last_4=7890, Transfer 50000, oversized_guest_proof.jpg 4097×1",
    "Tolak gambar tamu yang terlalu lebar",
    "PASS — Galat proof_file, 0 pembayaran (PHPUnit GuestPaymentProofLookupTest::test_guest_cannot_upload_payment_proof_exceeding_max_dimensions)",
    "PASS",
    "tests/Feature/GuestPaymentProofLookupTest.php (build c8d53c0)"
  ],
  [
    "WB-55",
    "Nayla Annora Nobel Widyonarko",
    "App\\Http\\Requests\\Customer\\StorePaymentProofRequest::rules (L50-53)",
    "D1: Dimensi tidak terbaca atau lebar/tinggi > 4096",
    "T",
    "POST customer.transactions.payment-proofs.store, Transfer 50000, oversized-proof.jpg 4097×200",
    "Tolak gambar pelanggan di atas batas lebar",
    "PASS — Galat proof_file, 0 pembayaran (PHPUnit CustomerPaymentProofUploadTest::test_customer_cannot_upload_payment_proof_exceeding_max_dimensions)",
    "PASS",
    "tests/Feature/CustomerPaymentProofUploadTest.php (build c8d53c0)"
  ],
  [
    "WB-56",
    "Nayla Annora Nobel Widyonarko",
    "App\\Http\\Controllers\\Api\\TrackingController::show (L39-44)",
    "D1: $transaction === null",
    "T",
    "GET /api/v1/track/TRK-NOT-FOUND",
    "Kembalikan respons gagal untuk nota yang tidak ditemukan",
    "PASS — HTTP 404, success=false, pesan Transaksi tidak ditemukan. (PHPUnit TrackingApiTest::test_tracking_api_returns_404_when_transaction_not_found)",
    "PASS",
    "tests/Feature/Api/TrackingApiTest.php (build c8d53c0)"
  ],
  [
    "WB-57",
    "Nayla Annora Nobel Widyonarko",
    "App\\Http\\Controllers\\Api\\TrackingController::show (L39-50)",
    "D1: $transaction === null",
    "F",
    "GET /api/v1/track/TRK-TEST-001?phone_last_4= diikuti empat digit terakhir pelanggan",
    "Kirim TransactionResource jika verifikasi cocok",
    "PASS — HTTP 200, data.transaction_code=TRK-TEST-001 (PHPUnit TrackingApiTest::test_tracking_api_returns_200_when_transaction_exists)",
    "PASS",
    "tests/Feature/Api/TrackingApiTest.php (build c8d53c0)"
  ],
  [
    "WB-58",
    "Nayla Annora Nobel Widyonarko",
    "App\\Jobs\\OptimizePaymentProof::handle (L52-65)",
    "D1: $dimensions === null",
    "F",
    "handle() untuk bukti.jpg 2400×1800",
    "Optimalkan bukti dengan rasio 4:3",
    "PASS — Berkas hasil berukuran 1280×960 (PHPUnit OptimizePaymentProofTest::test_large_proof_image_is_resized_within_bounds)",
    "PASS",
    "tests/Feature/OptimizePaymentProofTest.php (build c8d53c0)"
  ],
  [
    "WB-59",
    "Nayla Annora Nobel Widyonarko",
    "App\\Jobs\\OptimizePaymentProof::handle (L52-59)",
    "D1: $dimensions === null",
    "T",
    "handle() untuk header pixel-bomb.png 6000×6000",
    "Pertahankan berkas saat optimasi ditolak",
    "PASS — ImageOptimizer mengembalikan null, dimensi tetap 6000×6000 (PHPUnit OptimizePaymentProofTest::test_oversized_pixel_image_is_skipped_before_gd_decompression)",
    "PASS",
    "tests/Feature/OptimizePaymentProofTest.php (build c8d53c0)"
  ],
  [
    "WB-60",
    "Nayla Annora Nobel Widyonarko",
    "App\\Services\\BarcodeService::generateCode128Svg (L128-134)",
    "D1: $cleanCode === ''",
    "F",
    "generateCode128Svg('TRK-20261015-PRINT')",
    "Gunakan kode masukan untuk membuat Code 128",
    "PASS — SVG memuat viewBox, path dan fill=\"#000000\" (PHPUnit BarcodeServiceTest::test_it_generates_valid_code128_svg)",
    "PASS",
    "tests/Unit/BarcodeServiceTest.php (build c8d53c0)"
  ],
  [
    "WB-61",
    "Gargarina Nanda Iswati (Ayin)",
    "App\\Services\\ImportCustomers::insertNewCustomers (L95-99)",
    "D1: isset($existingPhones[$phone])",
    "T",
    "Unggah template-pelanggan.csv yang sama dua kali melalui import admin",
    "Lewati nomor yang sudah tersimpan",
    "PASS — Impor kedua menghasilkan imported=0, skipped=3, failed=0 (PHPUnit CustomerImportTest::test_reimporting_the_downloaded_template_skips_all_three_customers)",
    "PASS",
    "tests/Feature/CustomerImportTest.php (build c8d53c0)"
  ],
  [
    "WB-62",
    "Gargarina Nanda Iswati (Ayin)",
    "App\\Services\\ImportCustomers::validationErrors (L129-132)",
    "D1: hasFormulaPrefix($data[$field])",
    "T",
    "Impor nama dan alamat berawalan =, +, -, @ sebelum SUM(1), serta Aman;+6281234567890;",
    "Tolak formula dan terima nomor internasional valid",
    "PASS — 4 galat nama, 4 alamat, 2 telepon, Aman tersimpan dengan 081234567890 (PHPUnit CustomerImportTest::test_formula_prefixes_are_rejected_except_for_valid_mobile_numbers)",
    "PASS",
    "tests/Feature/CustomerImportTest.php (build c8d53c0)"
  ],
  [
    "WB-63",
    "Gargarina Nanda Iswati (Ayin)",
    "App\\Services\\ImportServices::normalize (L127-135)",
    "D1: is_express kosong dan service_type menjadi express",
    "T",
    "Impor Cepat;8000,50;PCS;EXPRESS;;1,75;01;;0",
    "Turunkan is_express dari tipe dan normalkan desimal",
    "PASS — Tipe express, unit pcs, harga 8000.50 dan minimum 1.75 (PHPUnit ServiceImportTest::test_import_defaults_empty_fields_and_preserves_dot_and_comma_decimals)",
    "PASS",
    "tests/Feature/ServiceImportTest.php (build c8d53c0)"
  ],
  [
    "WB-64",
    "Gargarina Nanda Iswati (Ayin)",
    "App\\Services\\ImportServices::import (L55-57)",
    "D1: service_type === 'express' && is_express === '0'",
    "T",
    "Impor Kilat;9000;kg;express;0;1;6;;1",
    "Tolak penanda express yang bertentangan",
    "PASS — Galat is_express, 0 layanan tersimpan (PHPUnit ServiceImportTest::test_express_service_cannot_explicitly_disable_express)",
    "PASS",
    "tests/Feature/ServiceImportTest.php (build c8d53c0)"
  ],
  [
    "WB-65",
    "Gargarina Nanda Iswati (Ayin)",
    "App\\Http\\Requests\\ServiceRequest::prepareForValidation (L37-43)",
    "D1: $rawMin === null atau kosong setelah trim",
    "F",
    "PUT admin.services.update, price='10000', minimum_order='26', unit=kg",
    "Pertahankan nilai minimum yang diisi admin",
    "PASS — Harga 10000.00 dan minimum_order 26.00 tersimpan (PHPUnit ServiceManagementTest::test_admin_can_update_service_with_round_price_and_decimal_minimum_order)",
    "PASS",
    "tests/Feature/ServiceManagementTest.php (build c8d53c0)"
  ],
  [
    "WB-66",
    "Gargarina Nanda Iswati (Ayin)",
    "App\\Http\\Controllers\\ReportController::sanitizeSpreadsheetCell (L267-273)",
    "D1: Teks tidak kosong dan awalan cocok pola formula",
    "T",
    "GET admin.reports.export.csv, nama pelanggan +SUM(A1:A2)",
    "Tambahkan apostrof sebelum formula",
    "PASS — CSV memuat '+SUM(A1:A2) dan tidak memuat ;+SUM (PHPUnit ReportExportTest::test_csv_export_neutralizes_spreadsheet_formula_injection)",
    "PASS",
    "tests/Feature/ReportExportTest.php (build c8d53c0)"
  ],
  [
    "WB-67",
    "Gargarina Nanda Iswati (Ayin)",
    "App\\Http\\Controllers\\ReportController::validateDateRange (L281-294)",
    "D1: $validator->fails() untuk month",
    "T",
    "GET admin.reports.index dan ekspor pdf, excel, csv dengan month=2026-13",
    "Tolak bulan di luar rentang",
    "PASS — Daftar kosong dengan pesan Bulan tidak valid, ekspor dialihkan dengan galat month (PHPUnit ReportExportTest::test_reports_rejects_invalid_month_format)",
    "PASS",
    "tests/Feature/ReportExportTest.php (build c8d53c0)"
  ],
  [
    "WB-68",
    "Gargarina Nanda Iswati (Ayin)",
    "App\\Services\\Reports\\DateRange::__construct (L35-37)",
    "D1: $this->from->isAfter($this->to)",
    "T",
    "DateRange::make('2026-10-20','2026-10-15')",
    "Tolak rentang terbalik",
    "PASS — InvalidArgumentException sesuai ekspektasi (PHPUnit DateRangeTest::test_rejects_reversed_date_range)",
    "PASS",
    "tests/Feature/DateRangeTest.php (build c8d53c0)"
  ],
  [
    "WB-69",
    "Gargarina Nanda Iswati (Ayin)",
    "App\\Services\\Reports\\PeriodBreakdown::get (L248-253)",
    "D1: match(strtolower($interval)) memilih default",
    "T",
    "PeriodBreakdown::forRange(DateRange::make('2026-10-01','2026-10-02'))->get('yearly')",
    "Tolak interval di luar harian, mingguan dan bulanan",
    "PASS — InvalidArgumentException untuk yearly (PHPUnit PeriodBreakdownTest::test_get_dispatches_correctly_or_throws_on_invalid_interval)",
    "PASS",
    "tests/Feature/PeriodBreakdownTest.php (build c8d53c0)"
  ],
  [
    "WB-70",
    "Gargarina Nanda Iswati (Ayin)",
    "App\\Http\\Resources\\TransactionDetailResource::toArray (L23-30)",
    "D1: whenLoaded('service') dengan relasi termuat",
    "T",
    "GET api.tracking.show dengan transaction_code=$this->transaction->public_token, weight=3",
    "Sertakan nama layanan dan nominal rupiah bulat",
    "PASS — Satu item Cuci Kering Wangi, unit_price=12000 dan subtotal=36000 (PHPUnit TransactionResourceTest::test_tracking_api_returns_transaction_resource_structure)",
    "PASS",
    "tests/Feature/Api/TransactionResourceTest.php (build c8d53c0)"
  ],
  [
    "WB-71",
    "Muh. Zaky Dawamul Busro",
    "App\\Services\\Reports\\PeriodBreakdown::getDailyRows (L81-83)",
    "D1: CASE WHEN status != Dibatalkan pada transaksi batal",
    "F",
    "daily() tanggal 2026-10-02, TRX-ACT-1 Diterima 30000 dan TRX-CNCL-1 Dibatalkan 100000",
    "Keluarkan transaksi batal dari omzet, tetap hitung dalam jumlah total",
    "PASS — count=1, total_count=2, cancelled_count=1, omset=30000.0 (PHPUnit PeriodBreakdownTest::test_daily_excludes_cancelled_transactions_from_omset)",
    "PASS",
    "tests/Feature/PeriodBreakdownTest.php (build c8d53c0)"
  ],
  [
    "WB-72",
    "Muh. Zaky Dawamul Busro",
    "App\\Services\\Reports\\RevenueSummary::aggregatePayments (L87-89)",
    "D1: $this->paymentData !== null",
    "T",
    "Periode 2026-10-01 s.d. 2026-10-05, panggil omsetKotor(), penerimaanRiil(), piutang(), paymentMethods(), paymentMethodsDetail(), toArray() pada objek yang sama",
    "Gunakan kembali hasil agregasi pembayaran",
    "PASS — Log database mencatat tepat 2 kueri untuk seluruh rangkaian (PHPUnit RevenueSummaryTest::test_executes_minimal_queries_at_database_level)",
    "PASS",
    "tests/Feature/RevenueSummaryTest.php (build c8d53c0)"
  ],
  [
    "WB-73",
    "Muh. Zaky Dawamul Busro",
    "App\\Services\\TurnstileVerifier::verify (L82-89)",
    "D1: Action terisi dan berbeda dari expectedAction",
    "T",
    "POST /register, cf-turnstile-response=replayed-login-token, action=login, expectedAction=register",
    "Tolak token dari aksi lain",
    "PASS — Galat cf-turnstile-response, akun turnstile@example.com tidak dibuat (PHPUnit TurnstileProtectionTest::test_registration_requires_valid_turnstile_token_when_enabled)",
    "PASS",
    "tests/Feature/Auth/TurnstileProtectionTest.php (build c8d53c0)"
  ],
  [
    "WB-74",
    "Muh. Zaky Dawamul Busro",
    "App\\Http\\Controllers\\Auth\\ResetPasswordController::store (L43-45)",
    "D1: Schema::hasTable('sessions')",
    "T",
    "POST /reset-password untuk customer@cuci.in dengan Password::createToken($user) dan sesi session_12345",
    "Hapus sesi lama setelah reset berhasil",
    "PASS — Redirect ke login, session_12345 untuk pengguna tersebut tidak ditemukan (PHPUnit PasswordResetTest::test_active_sessions_are_deleted_when_password_is_reset)",
    "PASS",
    "tests/Feature/Auth/PasswordResetTest.php (build c8d53c0)"
  ],
  [
    "WB-75",
    "Muh. Zaky Dawamul Busro",
    "App\\Http\\Controllers\\Auth\\ResetPasswordController::store (L51-56)",
    "D2: $status === Password::PASSWORD_RESET",
    "F",
    "POST /reset-password, email=customer@cuci.in, token=invalid-token-string, password dan konfirmasi=newpassword123",
    "Tolak token tidak sah tanpa mengganti kata sandi",
    "PASS — Galat email dan hash lama masih cocok dengan oldpassword123 (PHPUnit PasswordResetTest::test_password_cannot_be_reset_with_invalid_token)",
    "PASS",
    "tests/Feature/Auth/PasswordResetTest.php (build c8d53c0)"
  ],
  [
    "WB-76",
    "Muh. Zaky Dawamul Busro",
    "App\\Http\\Requests\\Auth\\RegisterRequest::passedValidation (L121-125)",
    "D1: !empty($this->input('_hp_website'))",
    "T",
    "POST /register, _hp_website=http://spam-link-promo.com, _hp_timestamp=time()-5",
    "Tolak formulir dengan kolom jebakan terisi",
    "PASS — Sesi berisi galat, tetap tamu dan bot@spammer.com tidak terdaftar (PHPUnit RegisterTest::test_registration_blocked_by_honeypot_trap_if_bot_fills_hidden_field)",
    "PASS",
    "tests/Feature/Auth/RegisterTest.php (build c8d53c0)"
  ],
  [
    "WB-77",
    "Muh. Zaky Dawamul Busro",
    "App\\Http\\Requests\\Auth\\RegisterRequest::passedValidation (L138-142)",
    "D2: ($now - $timestamp) < 2",
    "T",
    "POST /register, _hp_website='', _hp_timestamp=time()",
    "Tolak formulir yang dikirim terlalu cepat",
    "PASS — Sesi berisi galat, tetap tamu dan fast@bot.com tidak terdaftar (PHPUnit RegisterTest::test_registration_blocked_if_submitted_faster_than_threshold)",
    "PASS",
    "tests/Feature/Auth/RegisterTest.php (build c8d53c0)"
  ],
  [
    "WB-78",
    "Muh. Zaky Dawamul Busro",
    "App\\Rules\\ValidTurnstileToken::validate (L30-32)",
    "D1: !is_string($value) atau verifier->verify() gagal",
    "T",
    "POST /register, cf-turnstile-response=bad-token, respons verifikasi HTTP 200 dengan success=false",
    "Laporkan kegagalan verifikasi token",
    "PASS — Galat cf-turnstile-response, akun turnstile@example.com tidak dibuat (PHPUnit TurnstileProtectionTest::test_registration_requires_valid_turnstile_token_when_enabled)",
    "PASS",
    "tests/Feature/Auth/TurnstileProtectionTest.php (build c8d53c0)"
  ],
  [
    "WB-79",
    "Muh. Zaky Dawamul Busro",
    "App\\Rules\\ValidIndonesianMobileNumber::validate (L25-28)",
    "D1: $error !== null",
    "T",
    "POST register.store dengan phone='0681'",
    "Tampilkan alasan penolakan awalan nomor",
    "PASS — Galat phone memuat diawali 08 atau +628, 0 pengguna dibuat (PHPUnit RegisterTest::test_registration_returns_specific_phone_error_messages_for_too_short_too_long_non_mobile_and_letters)",
    "PASS",
    "tests/Feature/Auth/RegisterTest.php (build c8d53c0)"
  ],
  [
    "WB-80",
    "Muh. Zaky Dawamul Busro",
    "App\\Services\\TransactionCodeGenerator::generate (L30-36)",
    "D1: Transaksi terakhir ada dan kode cocok pola TRX-angka",
    "T",
    "CreateTransaction::execute dua kali dengan pelanggan dan staf sama, layanan Cuci Kering 7000, berat 1 lalu 2",
    "Naikkan nomor urut untuk transaksi kedua",
    "PASS — Kedua kode berawalan TRX- dan berbeda (PHPUnit CreateTransactionTest::test_transaction_code_is_generated_and_unique)",
    "PASS",
    "tests/Feature/CreateTransactionTest.php (build c8d53c0)"
  ]
];

var BLACK_BOX_ROWS = [
  [
    "BB-01",
    "TS-AUT-001 / FR-01.1 | Autentikasi (F1)",
    "Equivalence Partitioning",
    "Verifikasi login staf/admin/customer berhasil dengan kredensial valid. Data uji: Email: staff@cuci.in, Password: password",
    "Dialihkan ke /staff/dashboard, profil 'Staff CUCI.IN' tampil di sidebar/navbar. | DB/HTTP: Sesi autentikasi tersimpan di DB; setelah reload tetap di dashboard.",
    "Retest live 2026-12-09 (akun UAT): Admin (uat.admin@cuci.in) → /admin/dashboard ('Admin Demo UAT' / Admin); Staff (uat.staff@cuci.in) → /staff/dashboard ('Staff Demo UAT' / Staff); Customer (uat.customer@cuci.in) → /customer/dashboard ('Pelanggan Demo UAT' / Customer). Reload di tiap dashboard tetap di dashboard (sesi tersimpan).",
    "PASS",
    "Maulana Ahmad Bukhori",
    "TC-AUT-001 | Live retest 2026-12-09 (akun UAT) — tests/Feature/Auth/LoginTest.php (traceability kartu); Build 478c12e (develop); live https://portal-cuciin.web.id/login → /admin/dashboard, /staff/dashboard, /customer/dashboard. | tests/Feature/Auth/LoginTest.php & tests/e2e/test_login_cuciin.py"
  ],
  [
    "BB-02",
    "TS-AUT-001 / FR-01.1 | Autentikasi (F1)",
    "Boundary Value Analysis",
    "Verifikasi penolakan login saat kata sandi salah atau akun nonaktif. Data uji: Email: staff@cuci.in, Password salah: PasswordSalah123!",
    "Muncul pesan error validasi login di layar. | DB/HTTP: Tetap berada di /login; tidak ada sesi autentikasi terbentuk.",
    "Retest live 2026-12-09: tepat 2x percobaan password salah untuk uat.staff → error inline 'Email atau password yang Anda masukkan salah.', tetap di /login, tidak ada sesi terbentuk (batas 2x dipatuhi, throttle tidak terpicu). Login akun '[QA-TEST] Staf Batch3' yang Nonaktif → 'Akun Anda sedang dinonaktifkan. Silakan hubungi administrator.', tetap di /login. Akun [QA-TEST] lalu dihapus via /admin/users (lihat ADM-001).",
    "PASS",
    "Maulana Ahmad Bukhori",
    "TC-AUT-002 | Live retest 2026-12-09 — tests/Feature/Auth/LoginTest.php (traceability kartu); Build 478c12e (develop); live https://portal-cuciin.web.id/login. | tests/Feature/Auth/LoginTest.php & tests/e2e/test_login_cuciin.py"
  ],
  [
    "BB-03",
    "TS-UI-02 / FR-01.1, FR-01.3 | Autentikasi / UI",
    "UI / E2E / Compatibility",
    "Verifikasi hanya 1 ikon mata show/hide password tampil di Edge/Chromium. Data uji: Ketik 'rahasia123' pada input Kata Sandi.",
    "Hanya muncul 1 ikon mata kustom Blade/Alpine. | DB/HTTP: Pseudo-elemen ::-ms-reveal dan ::-ms-clear disembunyikan via CSS.",
    "Retest live 2026-12-09 (guest, Chrome): /login — tepat 1 ikon mata kustom ('Lihat password') di sisi kanan field password, termasuk setelah mengetik 'test1234'. /register — tepat 1 ikon mata per field (Password dan Konfirmasi Password), termasuk setelah mengetik di keduanya. Tidak ada ikon mata kedua/natif. Kedua form tidak disubmit (tidak ada akun dibuat).",
    "PASS",
    "Maulana Ahmad Bukhori",
    "TC-UI-02 | EV-10 / BUG-10 (Closed) — Bug report BUG-10; tests/Feature/AppCssTest.php (PHPUnit PASS, develop 82bfd33); commit https://github.com/Maulanahb/CUCI.IN/commit/82bfd33; live https://portal-cuciin.web.id/login & /register (retest live 2026-12-09, Chrome). | resources/css/app.css & auth/login.blade.php"
  ],
  [
    "BB-04",
    "TS-ADM-001 / FR-02 | Manajemen Pengguna",
    "State Transition Testing",
    "CRUD tambah pengguna staf baru & nonaktifkan akun di /admin/users memblokir login. Data uji: Nama: E2E Staf Baru, Role: staff, Email unik, Password: Password123!",
    "Akun tampil di daftar user dengan status Nonaktif; login ditolak dengan pesan akun dinonaktifkan. | DB/HTTP: Record users tersimpan dengan is_active = false dan sesi tidak terbentuk saat login.",
    "Retest live 2026-12-09 (akun UAT admin): /admin/users buat akun '[QA-TEST] Staf Batch3' (qatest.staf.batch3@cuci.in, role staff) — toast 'Akun pengguna baru berhasil ditambahkan.', muncul di daftar (total 24 user, 4 staff). Toggle Nonaktifkan → toast 'Status akun [QA-TEST] Staf Batch3 berhasil dinonaktifkan.', status Nonaktif. Login akun itu ditolak (lihat AUT-002). Akun lalu dihapus via tombol Hapus — toast 'Akun pengguna [QA-TEST] Staf Batch3 berhasil dihapus dari sistem.' (total kembali 23 user / 3 staff).",
    "PASS",
    "Maulana Ahmad Bukhori",
    "TC-ADM-001 | Live retest 2026-12-09 (akun UAT admin) — Admin/UserController.php & tests/e2e/test_admin_operations_cuciin.py (traceability kartu); Build 478c12e (develop); live https://portal-cuciin.web.id/admin/users. | tests/e2e/test_admin_operations_cuciin.py & Admin/UserController.php"
  ],
  [
    "BB-05",
    "TS-RBAC-002 / FR-01.5 | RBAC / Guest Guard",
    "Decision Table",
    "Guard autentikasi guest mengalihkan seluruh rute terproteksi ke /login (HTTP 302). Data uji: URL: /admin/users, /admin/reports, /staff/transactions, /customer/dashboard",
    "Seluruh rute mengalihkan pengguna ke halaman /login. | DB/HTTP: Middleware auth menolak akses tanpa sesi dan tidak membocorkan data HTML terproteksi.",
    "Retest live 2026-12-09 (guest, belum login): /admin/dashboard, /staff/dashboard, /customer/dashboard dan /customer/profile semuanya dialihkan (302) ke /login. Tidak ada data terproteksi yang bocor.",
    "PASS",
    "Maulana Ahmad Bukhori",
    "TC-RBAC-002 | Live retest 2026-12-09 (guest) — tests/e2e/test_auth_and_rbac_cuciin.py & routes/web.php (traceability kartu); Build 478c12e (develop); live https://portal-cuciin.web.id/admin/dashboard, /staff/dashboard, /customer/dashboard, /customer/profile. | tests/e2e/test_auth_and_rbac_cuciin.py & routes/web.php"
  ],
  [
    "BB-06",
    "TS-RBAC-003 / FR-01.5 | RBAC / Role Middleware",
    "Decision Table",
    "Isolasi otorisasi silang peran: Staff & Customer ditolak 403 pada rute terlarang. Data uji: Staff -> /admin/users, /admin/reports; Customer -> /staff/transactions, /admin/users, /admin/services",
    "Halaman error 403 Forbidden ditampilkan pada rute di luar wewenang peran. | DB/HTTP: Middleware role memblokir permintaan dengan kode status HTTP 403.",
    "Retest live 2026-12-09: Staff (uat.staff) membuka /admin/users, /admin/services dan /customer/dashboard — ketiganya 403 Forbidden (halaman 'Akses ditolak. Anda tidak memiliki izin untuk mengakses halaman ini.', judul 'Forbidden'). Customer (uat.customer) membuka /staff/dashboard dan /admin/dashboard — keduanya halaman 403 yang sama. (Catatan: satu login staff sempat redirect ke URL yang dituju sebelumnya /customer/profile dan juga menghasilkan halaman 403.)",
    "PASS",
    "Maulana Ahmad Bukhori",
    "TC-RBAC-003 | Live retest 2026-12-09 — tests/e2e/test_auth_and_rbac_cuciin.py & EnsureUserHasRole (traceability kartu); Build 478c12e (develop); live https://portal-cuciin.web.id/admin/users, /admin/services, /customer/dashboard, /staff/dashboard, /admin/dashboard. | tests/e2e/test_auth_and_rbac_cuciin.py & EnsureUserHasRole"
  ],
  [
    "BB-07",
    "TS-POS-001 / FR-05, FR-08 | POS Kasir (F2)",
    "Boundary Value Analysis",
    "Verifikasi pembuatan transaksi POS multi-item & cetak nota termal. Data uji: Pelanggan: Rina Wulandari, Item: Cuci Kering (3.0 kg x Rp7.000), Tunai: Rp25.000",
    "Flash sukses tampil, kembalian Rp4.000 akurat, nota termal + QR Code tampil. | DB/HTTP: Transaksi TRX-XXXX & detail tersimpan; status Diterima; bayar Lunas.",
    "Retest live 2026-12-09 (akun UAT staff): TRX-0042 (/staff/transactions/44), '[QA-TEST] Pelanggan Batch3', multi-item Cuci + Setrika 3,00 kg Rp30.000 + Setrika 2,00 kg Rp10.000 = total Rp40.000, Bayar Nanti. Detail Diterima + Belum Bayar, persisten setelah reload, estimasi selesai 11 Des 2026, 23:57 WIB. Pratinjau struk termal /staff/transactions/44/print lengkap: barcode TRX-0042, QR 'PINDAI QR LACAK STATUS', kedua item + berat, total, BELUM BAYAR, DITERIMA. Bagian kembalian tunai tidak berlaku (Bayar Nanti).",
    "PASS",
    "Maulana Ahmad Bukhori",
    "TC-POS-001 | Live retest 2026-12-09 (TRX-0042) — StoreTransactionTest.php & ThermalReceiptQrCodeTest.php (traceability kartu); Build 478c12e (develop); live https://portal-cuciin.web.id/staff/transactions/create & /staff/transactions/44/print. | StoreTransactionTest.php & ThermalReceiptQrCodeTest.php"
  ],
  [
    "BB-08",
    "TS-POS-002 / FR-05 (BR-POS-01) | POS Idempotency (F2)",
    "Error Guessing / Security",
    "Idempotency Key anti double-submit & isolasi scope per user_id + route. Data uji: Header Idempotency-Key: K1 dikirim ulang oleh User A (replay) dan User B (user berbeda).",
    "User A mendapat replay respons pertama tanpa duplikasi; User B diproses normal. | DB/HTTP: Tabel idempotency_keys memakai unique(user_id, route, key) + payload hash mencakup path().",
    "Retest live 2026-12-09 (akun UAT staff): transaksi TEST Customer Muse, Setrika 1,00 kg Rp5.000, Bayar Nanti — klik 'Simpan Transaksi' dua kali cepat → tepat 1 transaksi terbentuk: TRX-0040 (/staff/transactions/42), 'Transaksi berhasil disimpan dengan kode nota TRX-0040.' Pencarian 'TRX-0040' di /staff/transactions menampilkan 1 nota. TRX-0040 lalu dibatalkan untuk bersih-bersih (Dibatalkan, memo '[QA-TEST] Batalkan transaksi uji double-submit POS-002').",
    "PASS",
    "Maulana Ahmad Bukhori",
    "TC-POS-002 | EV-15 / BUG-15 (Closed) — Bug report BUG-15; tests/Feature/IdempotencyTransactionTest.php (PHPUnit PASS, develop 82bfd33); commit https://github.com/Maulanahb/CUCI.IN/commit/82bfd33; live https://portal-cuciin.web.id/staff/transactions/create (retest live 2026-12-09: TRX-0040, double-submit → 1 nota). | EnsureIdempotency.php & IdempotencyTransactionTest.php"
  ],
  [
    "BB-09",
    "TS-POS-004 / FR-05, FR-07 | POS Kasir (F2)",
    "Boundary Value Analysis",
    "Quick-Add pelanggan instan & simpan transaksi kasir mode Bayar Nanti persisten. Data uji: Quick customer baru, 1 layanan kiloan 4 kg, opsi Bayar Nanti",
    "Redirect ke detail nota menampilkan status cucian Diterima dan status bayar Belum Bayar. | DB/HTTP: Baris customers dan transactions tersimpan di DB dengan total_paid = 0 dan remain = total_amount.",
    "Retest live 2026-12-09 (akun UAT staff): Quick-Add di /staff/transactions/create membuat pelanggan '[QA-TEST] Pelanggan Batch3' (HP 081200003333, 'Jl. QA Test No. 3, Malang') — otomatis terpilih di dropdown POS. Transaksi multi-item (Cuci + Setrika 3,00 kg + Setrika 2,00 kg, Bayar Nanti) tersimpan sebagai TRX-0042 (/staff/transactions/44), total Rp40.000, status Diterima + Belum Bayar, persisten setelah reload (total_paid 0, sisa = total).",
    "PASS",
    "Maulana Ahmad Bukhori",
    "TC-POS-004 | Live retest 2026-12-09 (TRX-0042) — tests/e2e/test_pos_and_receipt_cuciin.py & Staff/TransactionController.php (traceability kartu); Build 478c12e (develop); live https://portal-cuciin.web.id/staff/transactions/create & /staff/transactions/44. | tests/e2e/test_pos_and_receipt_cuciin.py & Staff/TransactionController.php"
  ],
  [
    "BB-10",
    "TS-EC2-001 / FR-28..31 | Produksi EC2",
    "Equivalence Partitioning",
    "Smoke & Load Test 1.000+ transaksi di server produksi EC2 + PostgreSQL 16. Data uji: Dataset >= 1.000 transaksi pada /admin/reports & /admin/reports/export/csv",
    "Laporan & ekspor CSV terunduh tanpa timeout 502/504. | DB/HTTP: Query PostgreSQL berjalan mulus; tidak ada failed_jobs.",
    "Belum dieksekusi (NOT RUN — menunggu jadwal uji lingkungan AWS EC2 t3.micro (1GB RAM) + PostgreSQL 16).",
    "NOT RUN",
    "Maulana Ahmad Bukhori",
    "TC-EC2-001 | docs/sistem.md & .github/workflows/ci-cd.yml"
  ],
  [
    "BB-11",
    "TS-AUT-002 / FR-01.1 (BR-AUT-01) | Keamanan Auth (F1)",
    "Error Guessing / Security",
    "Rate limit login 5x gagal & ketahanan terhadap spoofing X-Forwarded-For. Data uji: POST /login 6x berturut-turut dengan header X-Forwarded-For berbeda.",
    "Muncul pesan terlalu banyak upaya login. | DB/HTTP: Percobaan ke-6 wajib HTTP 429 meski header X-Forwarded-For diubah.",
    "bootstrap/app.php (L23-36) telah membatasi trustProxies (TRUSTED_PROXIES / default 127.0.0.1, ::1) dan mengecualikan HEADER_X_FORWARDED_HOST. Verifikasi PHPUnit AuthRateLimitTest pada develop (82bfd33) PASS (percobaan ke-6 tetap diblokir HTTP 429 + Retry-After meski X-Forwarded-For diacak).",
    "PASS",
    "Muh. Zaky Dawamul Busro",
    "TC-AUT-003 | EV-14 / BUG-14 (Closed) — Bug report BUG-14; tests/Feature/AuthRateLimitTest.php (PHPUnit PASS, develop 82bfd33); commit https://github.com/Maulanahb/CUCI.IN/commit/82bfd33; live https://portal-cuciin.web.id/login (percobaan ke-6 diblokir 429 + Retry-After meski X-Forwarded-For diacak). | bootstrap/app.php (L23-36) & tests/Feature/AuthRateLimitTest.php"
  ],
  [
    "BB-12",
    "TS-AUT-004 / FR-01.4, FR-01.5 | Keamanan Auth",
    "Boundary Value Analysis",
    "Invalidasi sesi aktif DB pasca reset password & throttle guest auth 6,1. Data uji: POST /reset-password valid; 7x POST /register & /forgot-password.",
    "Browser 1 ter-logout otomatis ke /login; request ke-7 diblokir 429. | DB/HTTP: Baris sessions milik user_id terhapus; route tamu ber-throttle:6,1.",
    "ResetPasswordController.php (L43-44) menghapus baris tabel sessions milik user_id pasca reset password dan routes/web.php (L88-104) memasang throttle:6,1 pada auth tamu. Verifikasi PHPUnit PasswordResetTest & PublicAuthThrottleTest pada develop (82bfd33) PASS.",
    "PASS",
    "Muh. Zaky Dawamul Busro",
    "TC-AUT-005 | EV-19 / BUG-19 (Closed) — Bug report BUG-19; tests/Feature/PasswordResetTest.php & PublicAuthThrottleTest.php (PHPUnit PASS, develop 82bfd33); commit https://github.com/Maulanahb/CUCI.IN/commit/82bfd33; live https://portal-cuciin.web.id/login. | ResetPasswordController.php (L43-44), routes/web.php (L88-104), PasswordResetTest.php, PublicAuthThrottleTest.php"
  ],
  [
    "BB-13",
    "TS-POS-003 / FR-06 | Kalkulasi POS",
    "Boundary Value Analysis",
    "Penerapan batas minimum_order pada perhitungan subtotal POS & TransactionCalculator. Data uji: service_id = Cuci + Setrika (min 2.00 kg, Rp10.000/kg), weight = 1.0 kg",
    "Sesuai keputusan aturan bisnis BUG-08: input < minimum_order ditolak validasi POS/request (Opsi A) ATAU ditagih minimum charge 2.00 kg = Rp20.000 dengan label minimum order (Opsi B). | DB/HTTP: StoreTransactionRequest / TransactionCalculator menegakkan minimum_order = 2.00 kg secara konsisten.",
    "Berat 1.0 kg pada layanan Cuci + Setrika (minimum_order = 2.00 kg) tetap lolos dengan subtotal Rp 10.000 karena StoreTransactionRequest & TransactionCalculator belum menerapkan minimum_order (BUG-08 masih Open menunggu keputusan Opsi A/B). Retest live 2026-12-08 (produksi): 1 kg Cuci+Setrika ditagih minimum charge 2 kg = Rp20.000 dengan warning, tidak ada transaksi tersimpan — PASS.",
    "PASS",
    "Muh. Zaky Dawamul Busro",
    "TC-POS-003 | EV-08 / BUG-08 (Closed) — Bug report BUG-08; tests/Feature/TransactionCalculatorTest.php 12/12 & StoreTransactionTest.php 21/21 (CR-03 Opsi B Minimum Charge); commit https://github.com/Maulanahb/CUCI.IN/commit/c13eaae (deploy https://github.com/Maulanahb/CUCI.IN/commit/e55613e); live https://portal-cuciin.web.id/staff/transactions/create (retest live 2026-12-08 23:52: 1 kg Cuci+Setrika ditagih Rp20.000 + peringatan minimum). | app/Services/TransactionCalculator.php (L83-88), StoreTransactionRequest.php & create.blade.php"
  ],
  [
    "BB-14",
    "TS-PAY-001 / FR-09 (BR-PAY-01) | Pembayaran (F3)",
    "Boundary Value Analysis",
    "Penolakan pembayaran tunai kurang & nominal melebihi sisa tagihan. Data uji: Tunai diterima Rp24.000 untuk bayar Rp25.000; atau bayar Rp60.000 (> sisa).",
    "Muncul pesan penolakan nominal tidak valid. | DB/HTTP: Tabel payments tidak bertambah dan status bayar tidak berubah.",
    "Sistem berhasil menolak nominal uang diterima kurang dan nominal melebihi sisa tagihan via InvalidArgumentException.",
    "PASS",
    "Muh. Zaky Dawamul Busro",
    "TC-PAY-001 | EV-TC-PAY-001 — Initial Run 2026-11-20; RecordPaymentTest.php & tests/e2e/test_pembayaran_kurang_cuciin.py; live https://portal-cuciin.web.id/staff/transactions (penolakan nominal kurang/lebih via InvalidArgumentException). | RecordPayment.php, RecordPaymentTest.php & test_pembayaran_kurang_cuciin.py"
  ],
  [
    "BB-15",
    "TS-PAY-005 / FR-09, FR-15 | Pembayaran & Proteksi",
    "State Transition Testing",
    "Pembayaran DP parsial memblokir transisi status cucian ke Diambil (Pickup Protection). Data uji: Transaksi berstatus pembayaran DP, pilih status baru: Diambil",
    "Muncul pesan penolakan server bahwa status Diambil tidak diizinkan selama pembayaran belum lunas. | DB/HTTP: Status transaksi tetap Diterima/Diproses (tidak berubah menjadi Diambil).",
    "Perubahan status ke Diambil ditolak validasi karena nota masih DP dan status di basis data tidak berubah.",
    "PASS",
    "Muh. Zaky Dawamul Busro",
    "TC-PAY-005 | EV-TC-PAY-005 — Initial Run 2026-11-20; tests/e2e/test_pembayaran_kurang_cuciin.py & TransactionStatusPickupPaymentProtectionTest.php; live https://portal-cuciin.web.id/staff/transactions (status ke Diambil ditolak saat nota masih DP). | tests/e2e/test_pembayaran_kurang_cuciin.py & TransactionStatusPickupPaymentProtectionTest.php"
  ],
  [
    "BB-16",
    "TS-PAY-006 / FR-09, FR-10 | Pembayaran (F3)",
    "Boundary Value Analysis",
    "Pelunasan tunai dengan uang diterima lebih besar menghitung kembalian & melunasi nota. Data uji: Nominal Pembayaran: 30000, Uang Diterima: 50000",
    "Notifikasi sukses tampil, badge berubah menjadi Lunas, dan riwayat memuat Kembali Rp 20.000. | DB/HTTP: Record payments menyimpan amount = 30000, cash_received = 50000, change_amount = 20000.",
    "Pelunasan tunai berhasil menghitung kembalian Rp 20.000, tersimpan di tabel payments, dan badge nota berubah Lunas.",
    "PASS",
    "Muh. Zaky Dawamul Busro",
    "TC-PAY-006 | EV-TC-PAY-006 — Initial Run 2026-11-20; tests/e2e/test_pembayaran_kurang_cuciin.py & app/Services/RecordPayment.php; live https://portal-cuciin.web.id/staff/transactions (pelunasan tunai, kembalian Rp20.000, badge Lunas). | tests/e2e/test_pembayaran_kurang_cuciin.py & app/Services/RecordPayment.php"
  ],
  [
    "BB-17",
    "TS-TRX-001 / FR-17 (BR-TRX-01) | Pembatalan (F2)",
    "State Transition Testing",
    "Verifikasi pembatalan transaksi saat status masih Diterima dengan alasan wajib. Data uji: status = Dibatalkan, notes = 'Pelanggan salah memilih paket'",
    "Notifikasi batal muncul; badge berubah menjadi Dibatalkan. | DB/HTTP: Status di DB menjadi Dibatalkan dan histori perubahan tercatat.",
    "Transaksi Diterima berhasil dibatalkan dan alasan pembatalan tersimpan di tabel laundry_status_histories.",
    "PASS",
    "Muh. Zaky Dawamul Busro",
    "TC-TRX-001 | EV-TC-TRX-001 — Initial Run 2026-11-20; TransactionController::updateStatus() & tests/e2e/test_pembatalan_transaksi_cuciin.py; live https://portal-cuciin.web.id/staff/transactions (pembatalan Diterima + alasan tersimpan di laundry_status_histories). | TransactionController::updateStatus() & test_pembatalan_transaksi_cuciin.py"
  ],
  [
    "BB-18",
    "TS-TRX-001 / FR-15, FR-17 | Alur Status & Rollback",
    "State Transition Testing",
    "Larangan batal di Diproses / tanpa alasan, rollback wajib alasan, & kunci Diambil. Data uji: PATCH status = Dibatalkan saat Diproses; PATCH rollback tanpa notes.",
    "Tombol batal nonaktif saat Diproses; pesan error validasi muncul jika dipaksa. | DB/HTTP: Status di DB tidak berubah setelah reload.",
    "Rollback tanpa alasan ditolak (PASS), namun Staff/TransactionController::updateStatus() hanya memblokir status terminal (Diambil/Dibatalkan) sehingga transaksi berstatus Diproses masih dapat dibatalkan bila notes diisi (melanggar FR-17). Retest live 2026-12-08 (produksi): pembatalan saat Selesai ditolak 422; hanya status Diterima yang dapat dibatalkan — PASS.",
    "PASS",
    "Muh. Zaky Dawamul Busro",
    "TC-TRX-002 | EV-34 / BUG-34 (Closed) — Bug report BUG-34; tests/Feature/TransactionStatusRollbackTest.php 10/10 & SeoAndBugNotesTest.php 8/8; commit https://github.com/Maulanahb/CUCI.IN/commit/ab23e4f (deploy https://github.com/Maulanahb/CUCI.IN/commit/e55613e); live https://portal-cuciin.web.id/staff/transactions (retest live 2026-12-09 00:20: TRX-0036 Selesai tidak bisa dibatalkan, 422). | Staff/TransactionController.php (L145-175), TransactionStatusRollbackTest.php & test_pembatalan_transaksi_cuciin.py"
  ],
  [
    "BB-19",
    "TS-TRX-002 / FR-14, FR-15 | Alur Status Kasir",
    "State Transition Testing",
    "Urutan status operasional Diterima -> Diproses -> Selesai -> Diambil pada nota lunas. Data uji: Transaksi lunas status Diterima di /staff/transactions/{id}.",
    "Header memprioritaskan tombol 'Mulai Cuci' (Diproses), lalu 'Selesai Cuci', baru 'Tandai Diambil'. | DB/HTTP: Lompatan langsung Diterima -> Diambil ditolak oleh controller.",
    "Header show.blade.php (L263-278) memprioritaskan tombol Mulai Cuci -> Tandai Selesai -> baru Tandai Diambil, dan Staff/TransactionController (L185-189) menolak lompatan status ke Diambil sebelum Selesai. Verifikasi PHPUnit TransactionStatusPickupPaymentProtectionTest pada develop (82bfd33) PASS.",
    "PASS",
    "Muh. Zaky Dawamul Busro",
    "TC-TRX-003 | EV-05 / BUG-05 (Closed) — Bug report BUG-05; tests/Feature/TransactionStatusPickupPaymentProtectionTest.php (PHPUnit PASS, develop 82bfd33); commit https://github.com/Maulanahb/CUCI.IN/commit/22f0c97; live https://portal-cuciin.web.id/staff/transactions (retest PHPUnit 2026-12-03). | resources/views/staff/transactions/show.blade.php (L263-278), Staff/TransactionController.php (L185-189) & TransactionStatusPickupPaymentProtectionTest.php"
  ],
  [
    "BB-20",
    "TS-TRX-004 / FR-16 | Riwayat & Monitoring",
    "UI / E2E / Compatibility",
    "Pencarian kode nota, filter status, & drawer ringkasan di daftar transaksi staf. Data uji: Kata kunci TRX-E2E-..., filter status: Diproses",
    "Tabel menampilkan baris transaksi sesuai pencarian/filter; klik buka mengarah ke halaman detail. | DB/HTTP: Query filter mengembalikan transaksi yang cocok dengan status dan pencarian.",
    "Pencarian kata kunci nomor nota dan filter status 'Diproses' berhasil menyaring tabel transaksi secara responsif.",
    "PASS",
    "Muh. Zaky Dawamul Busro",
    "TC-TRX-004 | EV-TC-TRX-004 — Initial Run 2026-11-20; tests/e2e/test_riwayat_cuciin.py & Staff/TransactionController.php; live https://portal-cuciin.web.id/staff/transactions (pencarian nota + filter 'Diproses'). | tests/e2e/test_riwayat_cuciin.py & Staff/TransactionController.php"
  ],
  [
    "BB-21",
    "TS-UI-01 / FR-01 | Landing Page / Mobile",
    "UI / E2E / Compatibility",
    "Verifikasi tombol hamburger menu navigasi mobile pada viewport 375px. Data uji: Klik tombol toggle menu mobile.",
    "Drawer navigasi mobile terbuka menampilkan semua tautan. | DB/HTTP: State Alpine mobileMenuOpen = true, aria-expanded = 'true'.",
    "Retest 2026-11-20 (Nora): Lulus di Chrome DevTools mobile 375px.",
    "PASS",
    "Nayla Annora Nobel Widyonarko",
    "TC-UI-01 | EV-04 / BUG-04 (Closed) — Bug report BUG-04; commit https://github.com/Maulanahb/CUCI.IN/commit/22f0c97 (PR #28, merge 918193d); live https://portal-cuciin.web.id/ (retest 2026-11-20, Nora: Chrome DevTools mobile 375px). | resources/views/welcome.blade.php (L164-230) & tests/Feature/LandingPageTest.php"
  ],
  [
    "BB-22",
    "TS-MOB-001 / FR-01..27 | Mobile Matrix",
    "UI / E2E / Compatibility",
    "Compatibility & Responsive Test Mobile Chrome/Safari 360px-430px. Data uji: Halaman /, /lookup, /staff/transactions/create, /customer/dashboard",
    "Tidak ada tombol terpotong, modal tertutup nav, atau overflow horizontal. | DB/HTTP: Layout responsif konsisten di semua breakpoint.",
    "Playwright Responsive Matrix lokal 2026-12-10 (Chrome v158): 5/5 skenario @pytest.mark.mobile PASS dalam 81.80s — test_landing_page_mobile_hamburger_dan_tanpa_overflow (375x812 pada /) dan test_responsive_mobile_matrix_lintas_halaman_tanpa_overflow di tests/e2e/test_ui_mobile_matrix_cuciin.py pada viewport 360x800, 375x812, 430x932, dan 768x1024 lintas 9 rute (guest: /, /lookup, /lookup?code=...&phone_last_4=..., /login; customer: /customer/dashboard; staff: /staff/transactions/create, /staff/transactions; admin: /admin/dashboard, /admin/users) beserta asersi anti-redirect \"/login\". Seluruh rute HTTP 200, heading h1 & kontrol primer di dalam viewport, nol overflow horizontal (scrollWidth <= innerWidth + 1).",
    "PASS",
    "Nayla Annora Nobel Widyonarko",
    "TC-MOB-001 | Playwright Responsive Matrix Lokal (Chrome v158) · 2026-12-10 — tests/e2e/test_ui_mobile_matrix_cuciin.py (https://github.com/Maulanahb/CUCI.IN/commit/d642adf / https://github.com/Maulanahb/CUCI.IN/commit/d0588aa). Caveat tersisa: Mobile Safari (WebKit) belum dijalankan karena binary Playwright WebKit tidak terpasang. Build d0588aa (develop). | tests/Feature/MobilePosLayoutTest.php & MobileTransactionIndexLayoutTest.php"
  ],
  [
    "BB-23",
    "TS-LKP-001 / FR-18 | Pelacakan / Landing",
    "UI / E2E / Compatibility",
    "Pencarian kode nota dari Hero Form Landing Page langsung tampil di /lookup. Data uji: Ketik 'TRX-0001' di form hero landing page -> klik Lacak Sekarang.",
    "Detail status cucian & rincian tagihan langsung muncul di /lookup. | DB/HTTP: Parameter query GET bernama ?code= terbaca oleh TransactionLookupController.",
    "Retest live 2026-12-09 (guest): isi TRX-UAT-0001 di form Hero landing page, klik 'Lacak Sekarang' → mendarat di /lookup?code=TRX-UAT-0001 dengan kode terisi; setelah masukkan 7890, detail tampil (Diterima, Setrika 3 kg, Rp15.000, Belum Bayar, nama tersamarkan 'P*** D*** U***', estimasi 10 Desember 2026, 20:53 WIB).",
    "PASS",
    "Nayla Annora Nobel Widyonarko",
    "TC-LKP-001 | EV-09 / BUG-09 (Closed) — Bug report BUG-09; tests/Feature/TransactionLookupTest.php (PHPUnit PASS, develop 82bfd33); commit https://github.com/Maulanahb/CUCI.IN/commit/82bfd33; live https://portal-cuciin.web.id/ & /lookup?code=TRX-UAT-0001 (retest live 2026-12-09). | resources/views/welcome.blade.php (L253-266) & TransactionLookupController.php (L21)"
  ],
  [
    "BB-24",
    "TS-LKP-002 / FR-18 | Pelacakan Publik",
    "Error Guessing / Security",
    "Pelacakan publik /lookup case-insensitive menampilkan nota valid & menangani nota fiktif. Data uji: Kode valid huruf kecil (trx-...) + public_token / 4 digit HP benar; tanpa verifikasi; kode fiktif (TRX-TIDAK-ADA-9999)",
    "Nota valid tampil lengkap beserta masking nama pelanggan hanya setelah verifikasi; tanpa verifikasi tampil halaman verifikasi/404 generik yang sama untuk nota fiktif. | DB/HTTP: Pencarian lookup case-insensitive; respons 404 generik identik untuk nota fiktif maupun nota valid tanpa verifikasi (zero-oracle).",
    "Retest live 2026-12-09 (guest): /lookup 'trx-0042' (huruf kecil) + 3333 → detail TRX-0042 tampil (Diterima, Rp40.000, Belum Bayar) — case-insensitive. TRX-9999 + 1234 → 'Transaksi Tidak Ditemukan — Nomor nota TRX-9999 belum tercatat di sistem kami...'. Kode valid tanpa 4 digit → validasi browser 'Please fill out this field.'; akses langsung /lookup?code=TRX-0042 hanya menampilkan panel 'Verifikasi 4 Digit Terakhir Nomor HP', tanpa detail.",
    "PASS",
    "Nayla Annora Nobel Widyonarko",
    "TC-LKP-002 | Live retest 2026-12-09 (TRX-0042) — tests/e2e/test_landing_and_lookup_cuciin.py & TransactionLookupController.php (traceability kartu); Build 478c12e (develop); live https://portal-cuciin.web.id/lookup. | tests/e2e/test_landing_and_lookup_cuciin.py & TransactionLookupController.php"
  ],
  [
    "BB-25",
    "TS-LKP-003 / FR-18 | Pelacakan Publik / QR",
    "UI / E2E / Compatibility",
    "Pembukaan dan penutupan dialog pemindai QR nota di halaman /lookup. Data uji: Klik tombol 'Pindai QR' lalu tombol 'Tutup'",
    "Modal dialog QR terbuka rapi dan tertutup tanpa error JavaScript. | DB/HTTP: Halaman tetap pada /lookup tanpa mengubah state transaksi.",
    "Retest live 2026-12-09 (guest): /lookup, klik 'Pindai QR' → dialog 'Pindai QR Nota — Arahkan kamera ke QR Code di struk fisik' terbuka ('Menyiapkan modul kamera...'). Klik 'Tutup' → dialog tertutup, halaman tetap di /lookup, tanpa error.",
    "PASS",
    "Nayla Annora Nobel Widyonarko",
    "TC-LKP-003 | Live retest 2026-12-09 — tests/e2e/test_rapuh_pos_cuciin.py & lookup/_content.blade.php (traceability kartu); Build 478c12e (develop); live https://portal-cuciin.web.id/lookup. | tests/e2e/test_rapuh_pos_cuciin.py & lookup/_content.blade.php"
  ],
  [
    "BB-26",
    "TS-PAY-002 / FR-12 | Bukti Bayar (F4)",
    "Boundary Value Analysis",
    "Unggah bukti transfer/QRIS valid oleh customer & tamu (/lookup). Data uji: File: transfer_valid.jpg (450 KB), phone_last_4 cocok.",
    "Notifikasi sukses tampil; status pembayaran menjadi Menunggu Verifikasi. | DB/HTTP: Record Payment tersimpan di DB; file tersimpan di disk privat 'local'.",
    "Retest live 2026-12-09 (guest, TRX-0042): unggah qa-test-proof.png (Transfer, Rp40.000, 4 digit 3333) via /lookup → 'Bukti Pembayaran Terkirim! Bukti transfer sebesar Rp 40.000 berhasil dikirim! Kasir kami akan segera memverifikasinya.' + bagian 'BUKTI PEMBAYARAN SEDANG DIVERIFIKASI'; nota tetap Belum Bayar menunggu verifikasi; URL menjadi /lookup?t=STy18lwuGtesZK019g1JbUOn.",
    "PASS",
    "Nayla Annora Nobel Widyonarko",
    "TC-PAY-002 | Live retest 2026-12-09 (TRX-0042) — GuestPaymentProofLookupTest.php & OptimizePaymentProofTest.php (traceability kartu); Build 478c12e (develop); live https://portal-cuciin.web.id/lookup. | GuestPaymentProofLookupTest.php & OptimizePaymentProofTest.php"
  ],
  [
    "BB-27",
    "TS-PAY-002 / FR-12 | Bukti Bayar (F4)",
    "Boundary Value Analysis",
    "Penolakan upload bukti bayar non-gambar, ukuran > batas, atau pixel flood (>4096px). Data uji: File > 5MB, ekstensi .php/.txt, atau gambar resolusi > 4096x4096.",
    "Muncul pesan error validasi format/ukuran/dimensi. | DB/HTTP: HTTP 422/redirect with errors; tidak ada file tersimpan di storage.",
    "Retest live 2026-12-09 (guest, TRX-0042): unggah qa-test-notimage.txt (.txt) dengan 4 digit benar 3333 → ditolak 'Berkas bukti pembayaran harus berupa gambar.'; tidak ada record, status tetap Belum Bayar. Catatan: percobaan pertama sempat redirect ke /lookup kosong tanpa pesan error yang terlihat; percobaan ulang menampilkan error inline — inkonsistensi tampilan error. Uji pixel flood >4096px TIDAK dilakukan live (batasan, sesuai penugasan).",
    "PASS",
    "Nayla Annora Nobel Widyonarko",
    "TC-PAY-003 | Live retest 2026-12-09 (TRX-0042) — ImageOptimizer.php & StorePaymentProofRequest.php (traceability kartu); Build 478c12e (develop); live https://portal-cuciin.web.id/lookup. | ImageOptimizer.php & StorePaymentProofRequest.php"
  ],
  [
    "BB-28",
    "TS-PAY-003 / FR-13 (BR-PAY-02) | Verifikasi Bayar (F4)",
    "State Transition Testing",
    "Alur antrean Menunggu Verifikasi -> Approve kasir untuk pembayaran non-tunai POS. Data uji: Metode: QRIS, Jenis: Pembayaran Penuh, butuh verifikasi mutasi.",
    "Transaksi non-tunai bertanda perlu cek mutasi muncul di tab Menunggu beserta tombol Setujui. | DB/HTTP: Saat disetujui, verification_status berubah menjadi Terverifikasi & nota Lunas.",
    "Retest live 2026-12-09 (akun UAT staff): TRX-0039 (/staff/transactions/41), TEST Customer Muse, Setrika 1,00 kg Rp5.000, Bayar Lunas via QRIS + bukti dummy (checkbox 'Dana sudah masuk' TIDAK dicentang). Muncul di /staff/payments 'Menunggu Verifikasi' (3 item; TRX-0039, 09 Dec 2026 23:03, QRIS, Rp5.000). Tinjau → 'Setujui Pembayaran' → 'Pembayaran Rp5.000 berhasil diverifikasi.' Antrean 3 → 2 (sisa 2 item TRX-0028 lama). TRX-0039 berakhir Lunas (artefak uji).",
    "PASS",
    "Nayla Annora Nobel Widyonarko",
    "TC-PAY-004 | EV-11 / BUG-11 (Closed) — Bug report BUG-11; tests/Feature/PosNonCashVerificationTest.php (PHPUnit PASS, develop 82bfd33); commit https://github.com/Maulanahb/CUCI.IN/commit/82bfd33; live https://portal-cuciin.web.id/staff/payments (retest live 2026-12-09: TRX-0039). | app/Services/RecordPayment.php (L29, L79-83) & resources/views/staff/payments/index.blade.php"
  ],
  [
    "BB-29",
    "TS-PAY-007 / FR-12, FR-18 | Bukti Bayar Tamu",
    "Boundary Value Analysis",
    "Validasi 4 digit terakhir telepon saat guest unggah bukti bayar di /lookup. Data uji: 4 digit salah: '0000' -> ditolak; 4 digit benar: '5678' + PNG valid 240x240",
    "Input '0000' ditolak pesan '4 digit terakhir nomor telepon tidak cocok'; '5678' tampil 'Bukti Pembayaran Sedang Diverifikasi'. | DB/HTTP: Record payments baru tercipta hanya pada percobaan valid dengan verification_status = Menunggu Verifikasi.",
    "Retest live 2026-12-09 (guest, TRX-0042): /lookup, klik 'Kirim Bukti Pembayaran', masukkan 4 digit SALAH 0000 + file bukti dummy → ditolak inline 'Nomor nota atau 4 digit terakhir nomor telepon tidak sesuai.'; tidak ada record pembayaran baru ('Belum ada pembayaran tercatat.').",
    "PASS",
    "Nayla Annora Nobel Widyonarko",
    "TC-PAY-007 | Live retest 2026-12-09 (TRX-0042) — tests/e2e/test_landing_and_lookup_cuciin.py & GuestPaymentProofRequest.php (traceability kartu); Build 478c12e (develop); live https://portal-cuciin.web.id/lookup. | tests/e2e/test_landing_and_lookup_cuciin.py & GuestPaymentProofRequest.php"
  ],
  [
    "BB-30",
    "TS-PAY-008 / FR-13 (BR-PAY-02) | Verifikasi Bayar (F4)",
    "Boundary Value Analysis",
    "Penolakan (Reject) bukti transfer oleh staf kasir menampilkan alasan penolakan ke customer. Data uji: Alasan penolakan: 'Nominal transfer buram dan tidak terbaca.'",
    "Staff melihat status Ditolak; Customer melihat badge Ditolak beserta alasan penolakan kasir. | DB/HTTP: verification_status = Ditolak, rejection_reason tercatat, dan nota tetap Belum Bayar.",
    "Retest live 2026-12-09 (TRX-0042, 09–10 Des 2026): Staff /staff/payments menolak bukti Transfer Rp40.000 (Menunggu Verifikasi, diunggah 10 Des 2026 00:04) dengan alasan 'Nominal transfer buram dan tidak terbaca.' — toast 'Pembayaran Rp 40.000 ditolak.', antrean 3 Menunggu / 4 Ditolak. DEFECT: sebagai guest di /lookup (kode + 3333) alasan penolakan TIDAK terlihat di mana pun — halaman hanya menampilkan 'Belum Bayar' dan 'Belum ada pembayaran tercatat.' (dicek tampilan detail utama, form pembayaran yang diperluas, dan URL token bertanda tangan). Nota tetap Belum Bayar (benar). Customer tidak pernah tahu buktinya ditolak atau mengapa — temuan defect untuk tim. RETEST PASS 2026-12-10 (TRX-0043, '[QA-TEST] Customer Retest' 081200004444, build c15cb1e): guest /lookup unggah qa-test-proof.png (Transfer, Rp20.000) → Menunggu Verifikasi; staff tolak dengan alasan '[QA-TEST] Alasan retest BUG-39: nominal buram, tidak terbaca.' → Ditolak. Cek /lookup via URL token DAN via kode + 4444 — keduanya menampilkan kotak 'BUKTI PEMBAYARAN SEBELUMNYA DITOLAK': 'Bukti Transfer sebesar Rp 20.000 (10 Des 2026, 00:49 WIB) ditolak oleh kasir.' + 'Alasan ditolak: [QA-TEST] Alasan retest BUG-39: nominal buram, tidak terbaca.' + ajakan unggah ulang. Nota tetap Belum Bayar. TRX-0043 lalu dibatalkan (memo QA-TEST).",
    "PASS",
    "Nayla Annora Nobel Widyonarko",
    "TC-PAY-008 | Retest live 2026-12-10 (TRX-0043) — PASS pasca-fix c15cb1e: kotak 'BUKTI PEMBAYARAN SEBELUMNYA DITOLAK' + alasan tampil di /lookup (token & kode+4444); fix commit https://github.com/Maulanahb/CUCI.IN/commit/4e72eeb, merge https://github.com/Maulanahb/CUCI.IN/commit/c15cb1e; TransactionLookupController.php & lookup/_content.blade.php; live https://portal-cuciin.web.id/lookup (TRX-0043). Temuan awal (Batch 3, TRX-0042, build 478c12e): alasan penolakan tidak tampil — lihat Actual. | tests/e2e/test_payment_verification_cuciin.py & Staff/PaymentController.php"
  ],
  [
    "BB-31",
    "TS-AUT-003 / FR-01.3, FR-03 | Autentikasi / Akun",
    "Boundary Value Analysis",
    "Validasi registrasi customer & pelanggan menolak nomor HP < 10 digit. Data uji: Nama: Uji Akun, Email: uji@contoh.id, Password: Password123!, Phone: 0681",
    "Muncul pesan error format nomor telepon seluler Indonesia minimal 10-13 digit. | DB/HTTP: HTTP 422 / redirect kembali ke form; user & customer tidak dibuat.",
    "Sistem menolak registrasi, halaman tetap berada di /register tanpa membentuk sesi login, serta muncul pesan error: \"Nomor WhatsApp / HP harus berupa nomor seluler Indonesia yang valid (contoh: 081234567890).\" serta data user dan customer tidak tersimpan di database.",
    "PASS",
    "Daysyani Sophi Masayu",
    "TC-AUT-004 | EV-06 / BUG-06 (Closed) — Bug report BUG-06; tests/Feature/RegisterTest.php (PASS); commit https://github.com/Maulanahb/CUCI.IN/commit/82bfd33; live https://portal-cuciin.web.id/register (retest manual 2026-11-30: registrasi HP tidak valid ditolak, tanpa sesi login). | app/Http/Requests/Auth/RegisterRequest.php (L28) & CustomerRequest.php"
  ],
  [
    "BB-32",
    "TS-CMP-006 / FR-18, FR-21 | Pelacakan / Pengaduan",
    "Decision Table",
    "Visibilitas tombol Ajukan Pengaduan di /lookup khusus customer berprofil lengkap. Data uji: Buka /lookup?code=TRX-0001 pada masing-masing sesi peran.",
    "Guest melihat CTA \"Masuk untuk Ajukan Pengaduan\"; Staff/Admin tidak melihat tombol komplain; hanya Customer berprofil lengkap yang melihat tombol langsung tanpa 403. | DB/HTTP: Tidak ada respon HTTP 403 Forbidden bagi Guest/non-customer dari alur UI /lookup.",
    "Retest live 2026-12-09: /lookup?code=TRX-UAT-0001 (7890) — Guest hanya melihat CTA login 'Masuk untuk Ajukan Pengaduan' (tanpa tombol komplain); Staff tidak melihat tombol (hanya tautan 'Tanya Kasir'); Admin sama; Customer pemilik (uat.customer) melihat tombol 'Ajukan Pengaduan' — diklik, membuka /customer/complaints/create?transaction_code=TRX-UAT-0001 (form saja, tidak disubmit).",
    "PASS",
    "Daysyani Sophi Masayu",
    "TC-CMP-006 | EV-26 / BUG-26 (Closed) — Bug report BUG-26; tests/Feature/TransactionLookupTest.php (PHPUnit PASS, develop 82bfd33); commit https://github.com/Maulanahb/CUCI.IN/commit/82bfd33; live https://portal-cuciin.web.id/lookup?code=TRX-UAT-0001 (retest live 2026-12-09). | resources/views/lookup/_content.blade.php (L180-188, L679-708) & TransactionLookupTest.php"
  ],
  [
    "BB-33",
    "TS-CUS-001 / FR-03 | Direktori Pelanggan",
    "UI / E2E / Compatibility",
    "Pencarian direktori pelanggan & inspeksi drawer detail riwayat nota di /staff/customers. Data uji: Query nama pelanggan unik E2E di kotak cari /staff/customers",
    "Drawer detail menampilkan nomor telepon dan kode nota transaksi milik pelanggan. | DB/HTTP: Query pencarian memfilter daftar customers secara akurat beserta relasi transaksi.",
    "Baris pelanggan 'ipin' di /staff/customers berhasil diklik dan membuka drawer profil samping kanan secara interaktif. Drawer menampilkan nomor WhatsApp (081987260987), ringkasan belanja (4 Nota), serta daftar riwayat nota transaksi terakhir (TRX-0015) secara presisi tanpa error.",
    "PASS",
    "Daysyani Sophi Masayu",
    "TC-CUS-001 | TC-CUS-001 — Manual 2026-11-30; tests/e2e/test_admin_operations_cuciin.py; live https://portal-cuciin.web.id/staff/customers (drawer profil pelanggan 'ipin'). | tests/e2e/test_admin_operations_cuciin.py & CustomerController.php"
  ],
  [
    "BB-34",
    "TS-CUS-002 / FR-19, FR-20 | Dashboard Customer",
    "Boundary Value Analysis",
    "Pemantauan Dashboard Customer & halaman riwayat cucian mandiri (/customer/dashboard). Data uji: Login akun Customer -> /customer/dashboard & /customer/transactions",
    "Dashboard menampilkan nama pelanggan yang login, daftar nota milik sendiri, dan status cucian terkini. | DB/HTTP: Hanya transaksi milik customer_id pengguna aktif yang dimuat.",
    "Retest live 2026-12-09 (uat.customer): /customer/dashboard tampil 'Selamat Datang, Pelanggan Demo UAT' — 3 aktif, Rp20.000 pending, 9 total nota. /customer/transactions memuat 9 nota milik akun itu saja, termasuk TRX-UAT-0001 (Setrika, 3,00 kg, Rp15.000, Belum Bayar, Diterima). Tidak ada nota pelanggan lain yang tampil.",
    "PASS",
    "Daysyani Sophi Masayu",
    "TC-CUS-002 | Live retest 2026-12-09 (akun UAT customer) — tests/e2e/test_auth_and_rbac_cuciin.py & CustomerTransactionTest.php (traceability kartu); Build 478c12e (develop); live https://portal-cuciin.web.id/customer/dashboard & /customer/transactions. | tests/e2e/test_auth_and_rbac_cuciin.py & CustomerTransactionTest.php"
  ],
  [
    "BB-35",
    "TS-CMP-001 / FR-21..23 (BR-CMP-01) | Pengaduan (F5)",
    "State Transition Testing",
    "Pengajuan komplain pelanggan & tindak lanjut status oleh staf. Data uji: Subject: Noda kerah, Deskripsi valid >= 10 karakter.",
    "Tiket komplain terbit dan perubahan status tampil di dashboard customer. | DB/HTTP: Data complaints tersimpan dengan handled_by & response terisi.",
    "Retest live 2026-12-09 (CMP-0012, milik uat.customer, TRX-UAT-0001, '[QA-TEST] Noda di celana belum bersih', diajukan Batch 2): Staff /staff/complaints menemukan tiket via filter/pencarian, ubah status menjadi Selesai Ditangani + tanggapan resmi ('Mohon maaf atas ketidaknyamanannya. Noda pada celana sudah kami cuci ulang dan sudah bersih. Pakaian siap diambil kembali di outlet. Terima kasih.') — badge Selesai, handled_by Staff Demo UAT, 10 Des 2026, 00:07 WIB. Customer /customer/complaints/12 menampilkan 'Tuntas Selesai', timeline 'Tuntas & Solusi — 10 Des, 00:07', 'Tanggapan Resmi Tim Staf CUCI.IN', 'Ditindaklanjuti oleh: Staff Demo UAT', SLA 'Pengaduan tuntas tepat waktu'. Catatan: perubahan status dengan tanggapan KOSONG sempat diterima tanpa validasi — defect itu dicatat pada TC-CMP-005 (FAIL), bukan di sini.",
    "PASS",
    "Daysyani Sophi Masayu",
    "TC-CMP-001 | Live retest 2026-12-09 (CMP-0012) — CustomerComplaintTest.php, StaffComplaintManagementTest.php & test_complaint_cuciin.py (traceability kartu); Build 478c12e (develop); live https://portal-cuciin.web.id/staff/complaints & /customer/complaints/12. | CustomerComplaintTest.php, StaffComplaintManagementTest.php & test_complaint_cuciin.py"
  ],
  [
    "BB-36",
    "TS-CMP-001 / FR-21 | Komplain / Validasi",
    "Error Guessing / Security",
    "Tolak komplain pada transaksi Dibatalkan tanpa Validation Oracle lintas user. Data uji: POST /customer/complaints dengan transaction_id milik Customer B.",
    "Hanya mengembalikan error kepemilikan/tidak ditemukan tanpa membocorkan status transaksi milik B. | DB/HTTP: Rule memakai 'bail' dan closure memfilter customer_id sejak query awal.",
    "Retest live 2026-12-09 (akun UAT customer): dropdown transaksi di form Ajukan Pengaduan hanya berisi 8 nota milik customer itu: TRX-UAT-0001, TRX-0021, TRX-0020, TRX-0019, TRX-0018, TRX-0017, TRX-0016, TRX-0015 (sesuai riwayat dashboard). Tidak ada nota pelanggan lain (TRX-0038/0039, TRX-0037, TRX-0028).",
    "PASS",
    "Daysyani Sophi Masayu",
    "TC-CMP-002 | EV-18 / BUG-18 (Closed) — Bug report BUG-18; tests/Feature/CustomerComplaintTest.php (PHPUnit PASS, develop 82bfd33); commit https://github.com/Maulanahb/CUCI.IN/commit/82bfd33; live https://portal-cuciin.web.id/customer/complaints/create (retest live 2026-12-09). | app/Http/Requests/Customer/StoreComplaintRequest.php (L33-66)"
  ],
  [
    "BB-37",
    "TS-CMP-002 / FR-21 (BR-CMP-02) | Privasi Komplain (F6)",
    "Error Guessing / Security",
    "Privasi foto bukti komplain di disk privat 'local' & otorisasi Anti-IDOR 403. Data uji: URL Complaint::photo_url dari tiket Customer A.",
    "Guest diarahkan ke login (302); Customer pemilik & Staff/Admin operasional mendapat 200 OK; Customer lain non-pemilik mendapat 403 Forbidden (Anti-IDOR via ComplaintPolicy::view). | DB/HTTP: Foto disimpan di disk privat 'local' (Complaint::PHOTO_DISK), bukan 'public'; disajikan lewat route complaints.photo ber-Gate::authorize('view') (ComplaintPolicy L22-35); tidak bisa diakses publik via /storage/....",
    "Retest ulang 2026-12-09 setelah klarifikasi tim (ComplaintPolicy::view L22-35: Staff/Admin 200 disengaja; customer non-pemilik 403): foto CMP-0012 {LIVE}/complaints/12/photo — Guest → 302 ke /login; Customer pemilik (uat.customer) → 200, foto tampil; Staff (uat.staff) → 200, foto tampil; Admin (uat.admin) → 200, foto tampil; Customer lain non-pemilik '[QA-TEST] Customer Lain' (qatest.customerlain@cuci.in, dashboard 0 transaksi) → 403 Forbidden ('This action is unauthorized.', URL tetap di /complaints/12/photo). Status kode diverifikasi lewat perilaku yang terlihat di browser (halaman 403, redirect login, gambar tampil), bukan header HTTP mentah. CMP-0012 tidak bisa dihapus via UI — tersisa sebagai artefak uji; akun [QA-TEST] Customer Lain juga tersisa (akun uji, non-pemilik).",
    "PASS",
    "Daysyani Sophi Masayu",
    "TC-CMP-003 | EV-03 / BUG-03 (Closed) — Bug report BUG-03; app/Policies/ComplaintPolicy.php (L22-35 view) & tests/Feature/CustomerComplaintTest.php (L418-447 staff/admin assertOk; L291 customer non-pemilik 403) (PHPUnit PASS, develop 82bfd33); commit https://github.com/Maulanahb/CUCI.IN/commit/82bfd33; live https://portal-cuciin.web.id/complaints/12/photo (retest ulang 2026-12-09: Guest 302, pemilik 200, Staff/Admin 200, customer lain 403). BUG-03 tetap Closed. | app/Policies/ComplaintPolicy.php (L22-35 view), app/Http/Controllers/Customer/ComplaintController.php (L146, L190-217), app/Models/Complaint.php (L16, L73-80) & tests/Feature/CustomerComplaintTest.php (L418-447 staff/admin 200; L291 customer non-pemilik ditolak 403 oleh ComplaintPolicy)."
  ],
  [
    "BB-38",
    "TS-CMP-004 / FR-21 (BR-CMP-02) | Keamanan Anti-IDOR",
    "Error Guessing / Security",
    "Otorisasi Anti-IDOR 403 lintas Customer pada detail komplain, foto, & halaman transaksi. Data uji: URL /customer/complaints/{id_A} & POST /customer/transactions/{trx_A}/payment-proofs",
    "Seluruh percobaan akses silang oleh Customer B ditolak HTTP 403 Forbidden. | DB/HTTP: ComplaintPolicy dan TransactionPolicy memblokir mutasi dan pembacaan milik pengguna lain.",
    "Retest live 2026-12-09: akun Google kemaulan666@gmail.com login via 'Masuk dengan Google' (tanpa isi nomor WhatsApp — 'Lewati dulu, lanjut ke Dashboard'; dashboard 'Selamat Datang, Kemaulan', 0 transaksi, 0 komplain — bukan pemilik TRX-UAT-0001). /customer/complaints/12 → 403 'This action is unauthorized.'; /complaints/12/photo → 403 'This action is unauthorized.' (Akun qatest.customerlain@cuci.in tidak bisa dipakai — password registrasi Batch 2 hilang/tidak tercatat; akun '[QA-TEST] Customer Lain 2' sempat dibuat sebagai jalan sementara dan juga 403, tapi Lana memutuskan pakai akun Google kemaulan666.)",
    "PASS",
    "Daysyani Sophi Masayu",
    "TC-CMP-004 | Live retest 2026-12-09 (CMP-0012) — tests/e2e/test_complaint_cuciin.py & app/Policies/ComplaintPolicy.php (traceability kartu); Build 478c12e (develop); live https://portal-cuciin.web.id/customer/complaints/12 & /complaints/12/photo. | tests/e2e/test_complaint_cuciin.py & app/Policies/ComplaintPolicy.php"
  ],
  [
    "BB-39",
    "TS-CMP-005 / FR-22, FR-23 | Pengaduan Staf",
    "UI / E2E / Compatibility",
    "Penanganan & filter tiket komplain oleh staf kasir di /staff/complaints. Data uji: Filter status/pencarian, ubah status -> Selesai + tanggapan resmi staf",
    "Submit tanpa tanggapan ditolak validasi; setelah diisi, badge Selesai dan tanggapan tampil di panel staf & customer. | DB/HTTP: Tabel complaints menyimpan status Selesai, response, handled_by, dan handled_at terisi.",
    "Retest live 2026-12-09 (CMP-0012, /staff/complaints): tiket ditemukan via filter/pencarian (Pelanggan Demo UAT, TRX-UAT-0001, '[QA-TEST] Noda di celana belum bersih', Menunggu). DEFECT: ubah status ke 'Selesai Ditangani' dengan tanggapan KOSONG DITERIMA — toast 'Tiket pengaduan CMP-0012 berhasil diperbarui.', badge Selesai, handled_by Staff Demo UAT, 10 Des 2026, 00:06 WIB, response kosong. Tidak ada error validasi, padahal expected 'Submit tanpa tanggapan ditolak validasi'. Setelah itu tanggapan resmi staf disimpan ('Mohon maaf atas ketidaknyamanannya. Noda pada celana sudah kami cuci ulang dan sudah bersih...') — Selesai, handled_by Staff Demo UAT, 10 Des 2026, 00:07 WIB; tampil di panel staf & customer. Temuan defect untuk tim. RETEST PASS 2026-12-10 (CMP-0014, TRX-0043, build c15cb1e): komplain '[QA-TEST] Retest CMP-005' diajukan customer [QA-TEST] (10 Des 00:45). (a) Detail /staff/complaints/14: Selesai + tanggapan kosong DITOLAK ('Please fill out this field.' pada kolom Tanggapan), status tetap Menunggu. (b) Drawer /staff/complaints: percobaan sama DITOLAK, drawer tetap terbuka, CMP-0014 tetap Menunggu (5 Menunggu, 0 Diproses). (c) 'Sedang Diproses' + tanggapan kosong TERSIMPAN (00:47 WIB). (d) 'Selesai Ditangani' + tanggapan '[QA-TEST] Tanggapan retest BUG-40: sudah ditindaklanjuti.' TERSIMPAN — badge Selesai, handled_by Staff Demo UAT, 00:47 WIB. (e) Customer /customer/complaints/14: 'Tuntas Selesai' + 'Tanggapan Resmi Tim Staf CUCI.IN' tampil. Catatan: penolakan ditegakkan validasi required di form (HTML5) pada kedua titik masuk; aturan server di UpdateComplaintRequest (commit 4e72eeb) tidak di-probe terpisah via POST langsung. Observasi bersih-bersih: hapus akun [QA-TEST] Customer Retest via /admin/users gagal 2x ('500 | Server Error', user id 32) — akun masih Aktif; kemungkinan FK riwayat transaksi tanpa pesan ramah. Dicatat sebagai artefak, bukan bagian TC ini.",
    "PASS",
    "Daysyani Sophi Masayu",
    "TC-CMP-005 | Retest live 2026-12-10 (CMP-0014) — PASS pasca-fix c15cb1e: Selesai + tanggapan kosong DITOLAK validasi di detail & drawer; Sedang Diproses kosong tersimpan; Selesai + tanggapan terisi tersimpan & tampil di customer; fix commit https://github.com/Maulanahb/CUCI.IN/commit/4e72eeb, merge https://github.com/Maulanahb/CUCI.IN/commit/c15cb1e; UpdateComplaintRequest.php & staff/complaints show/index blade; live https://portal-cuciin.web.id/staff/complaints/14 & /customer/complaints/14. Temuan awal (Batch 3, CMP-0012, build 478c12e): Selesai tanpa tanggapan diterima — lihat Actual. | app/Http/Controllers/Staff/ComplaintController.php & UpdateComplaintRequest.php"
  ],
  [
    "BB-40",
    "TS-E2E-001 / FR-05..18 | E2E Penuh",
    "Equivalence Partitioning",
    "Playwright E2E Alur Penuh: POS -> Bayar -> Verifikasi -> Status -> Lookup. Data uji: Skenario terintegrasi dari pembuatan nota hingga pelacakan tamu.",
    "Seluruh alur berjalan mulus tanpa error konsol atau layar putih. | DB/HTTP: Seluruh tabel transaksi, pembayaran, dan status history sinkron.",
    "Playwright E2E penuh lokal 2026-12-10 (Chrome v158): 43 passed, 0 failed, 0 skipped, 0 deselected dalam 454.53s (0:07:34) via \"python -m pytest tests/e2e --browser-channel=chrome -v -x --setup-show\" terhadap PostgreSQL lokal. 7 regresi defect M3 di tests/e2e/test_known_bugs_m3_cuciin.py (BUG-03, BUG-05..08, BUG-11..12) resmi dipromosikan keluar dari xfail/bug_open dan lulus penuh.",
    "PASS",
    "Daysyani Sophi Masayu",
    "TC-E2E-001 | Playwright E2E Penuh Lokal (Chrome v158) · 2026-12-10 — Commit: https://github.com/Maulanahb/CUCI.IN/commit/d642adf | Merge develop: https://github.com/Maulanahb/CUCI.IN/commit/d0588aa. Build d0588aa (develop); PHPUnit 631/631 passed (4.153 assertions). | tests/e2e/ (ekspansi skrip E2E M3)"
  ],
  [
    "BB-41",
    "TS-SRV-001 / FR-04 | Master Layanan",
    "Boundary Value Analysis",
    "Verifikasi simpan layanan tarif bulat Rp10.000 & order minimum 26 di /admin/services. Data uji: Tarif Satuan: 10000, Order Minimum: 26, Durasi: 24 jam.",
    "Modal menerima input bulat dan menutup dengan notifikasi sukses. | DB/HTTP: Data service tersimpan di DB (price=10000.00, minimum_order=26.00).",
    "Retest live 2026-12-09 (akun UAT admin): /admin/services tambah '[QA-TEST] Layanan Batch2', tarif Rp10.000, minimum order 26, durasi 24 jam → 'Layanan berhasil ditambahkan' (terdaftar 'Rp10.000 / Kg, Min: 26 Kg, 24 Jam (1 Hari), Tersedia, 0 order'). Tanpa error step HTML5 untuk minimum_order=26. Catatan: percobaan simpan pertama sempat diblokir validasi required HTML5 pada Estimasi Durasi — field menampilkan '24' tapi tidak berisi nilai sampai diketik. Layanan dihapus via Hapus Permanen → daftar kembali 6 layanan.",
    "PASS",
    "Gargarina Nanda Iswati (Ayin)",
    "TC-SRV-001 | EV-07 / BUG-07 (Closed) — Bug report BUG-07; tests/Feature/ServiceManagementTest.php (PHPUnit PASS, develop 82bfd33); commit https://github.com/Maulanahb/CUCI.IN/commit/82bfd33; live https://portal-cuciin.web.id/admin/services (retest live 2026-12-09). | resources/views/services/index.blade.php (L607, L650, L814, L856) & ServiceManagementTest.php"
  ],
  [
    "BB-42",
    "TS-SRV-002 / FR-04 | Master Layanan",
    "State Transition Testing",
    "Toggle nonaktifkan layanan di /admin/services menyembunyikan paket dari katalog kasir POS. Data uji: Layanan 'E2E Layanan Admin ...' di-toggle dari Aktif ke Nonaktif",
    "Status layanan berubah Nonaktif di daftar master dan tidak muncul di katalog aktif kasir POS. | DB/HTTP: Kolom is_active di tabel services terbarui menjadi false.",
    "Retest live 2026-12-09 (akun UAT admin): layanan '[QA-TEST] Layanan Batch3' di-toggle Nonaktif → toast 'Layanan [QA-TEST] Layanan Batch3 berhasil dinonaktifkan.' Pencarian 'QA-TEST' di katalog POS (/staff/transactions/create) mengembalikan 'Tidak ada layanan yang cocok dengan kata kunci QA-TEST.' Layanan lalu dihapus — toast 'Layanan [QA-TEST] Layanan Batch3 berhasil dihapus dari sistem.' (total kembali 6 layanan).",
    "PASS",
    "Gargarina Nanda Iswati (Ayin)",
    "TC-SRV-002 | Live retest 2026-12-09 — tests/e2e/test_admin_operations_cuciin.py & ServiceController.php (traceability kartu); Build 478c12e (develop); live https://portal-cuciin.web.id/admin/services & /staff/transactions/create. | tests/e2e/test_admin_operations_cuciin.py & ServiceController.php"
  ],
  [
    "BB-43",
    "TS-SRV-003 / FR-04 | Master Layanan",
    "Equivalence Partitioning",
    "Ubah tarif, durasi estimasi, & paket kilat layanan dengan validasi ServiceRequest. Data uji: Update harga layanan, ubah estimasi durasi, serta uji harga <= 0 / nama kosong",
    "Input tidak valid menampilkan pesan error validasi; perubahan valid tersimpan dan langsung muncul di POS. | DB/HTTP: Tabel services memperbarui kolom price, estimated_duration, dan is_express.",
    "Retest live 2026-12-09 (akun UAT admin): edit '[QA-TEST] Layanan Batch3' — simpan dengan tarif 0 DITOLAK ('Value must be greater than or equal to 1.'). Edit valid tersimpan: tarif Rp13.000, durasi 48 Jam, flag KILAT aktif — toast 'Data layanan [QA-TEST] Layanan Batch3 berhasil diperbarui.' Perubahan tampil di POS.",
    "PASS",
    "Gargarina Nanda Iswati (Ayin)",
    "TC-SRV-003 | Live retest 2026-12-09 — app/Http/Controllers/ServiceController.php & app/Http/Requests/ServiceRequest.php (traceability kartu); Build 478c12e (develop); live https://portal-cuciin.web.id/admin/services. | app/Http/Controllers/ServiceController.php & app/Http/Requests/ServiceRequest.php"
  ],
  [
    "BB-44",
    "TS-LND-001 / FR-04, FR-06 | Landing / Kalkulator",
    "Boundary Value Analysis",
    "Sinkronisasi paket dan tarif kalkulator estimasi landing page dengan database. Data uji: Tarif Reguler di DB diubah menjadi Rp10.000/kg.",
    "Kartu & perhitungan kalkulator menampilkan Rp10.000/kg sesuai DB. | DB/HTTP: Route '/' mengirim Service::where('is_active', true)->get() ke Alpine.",
    "Retest live 2026-12-08 23:33 WIB (Maulana): 5 layanan aktif DB cocok dengan homepage.",
    "PASS",
    "Gargarina Nanda Iswati (Ayin)",
    "TC-LND-001 | EV-12 / BUG-12 (Closed) — Bug report BUG-12; tests/Feature/LandingPageTest.php 5/5, ExampleTest, WelcomeCalculatorAssetsTest; commit https://github.com/Maulanahb/CUCI.IN/commit/b2781fd (deploy https://github.com/Maulanahb/CUCI.IN/commit/e55613e); live https://portal-cuciin.web.id/ (retest live 2026-12-08 23:33: 5 layanan DB cocok dengan homepage). | routes/web.php (L56-74) & resources/views/welcome.blade.php (L324-372)"
  ],
  [
    "BB-45",
    "TS-API-001 / FR-18 | Tracking API (F7)",
    "Error Guessing / Security",
    "Masking data pelanggan (nama & telepon) pada GET /api/v1/track/{code}. Data uji: GET /api/v1/track/{transaction_code} tanpa autentikasi; dengan public_token; dengan phone_last_4 benar/salah",
    "N/A (JSON API Response). | DB/HTTP: Tanpa verifikasi: HTTP 404 generik tanpa data pelanggan. Setelah verifikasi: nama disamarkan (Str::mask) dan nomor telepon disamarkan penuh (4 digit terakhir tidak bocor sebelum verifikasi).",
    "Retest live 2026-12-09: GET /api/v1/track/TRX-UAT-0001 tanpa token → {\"success\":false,\"message\":\"Transaksi tidak ditemukan.\"} (body 404 generik). Dengan ?phone_last_4=7890 → {\"success\":true, ...} nama 'P******** D*** U***' (tersamarkan), TIDAK ADA field phone sama sekali; total_amount 15000, created_at '2026-12-09T20:53:37+07:00'. Dengan ?phone_last_4=0000 → body 404 generik yang sama. (Status numerik tidak tampil di JSON viewer browser; dinilai dari body respons.)",
    "PASS",
    "Gargarina Nanda Iswati (Ayin)",
    "TC-API-001 | EV-13 / BUG-13 (Closed) — Bug report BUG-13; tests/Feature/Api/TrackingApiTest.php & TransactionResourceTest.php (PHPUnit PASS, develop 82bfd33); commit https://github.com/Maulanahb/CUCI.IN/commit/82bfd33; live https://portal-cuciin.web.id/api/v1/track/TRX-UAT-0001 (retest live 2026-12-09). | app/Http/Resources/TransactionResource.php (L20-55), docs/openapi.yaml & tests/Feature/Api/TrackingApiTest.php"
  ],
  [
    "BB-46",
    "TS-API-002 / FR-18 | Tracking API (F7)",
    "Equivalence Partitioning",
    "Kontrak respon 404 Not Found & lookup case-insensitive pada GET /api/v1/track/{code}. Data uji: GET /api/v1/track/trx-... (huruf kecil) tanpa verifikasi; dengan public_token; GET /api/v1/track/TRX-TIDAK-ADA-999; code dengan %00",
    "N/A (JSON API Response). | DB/HTTP: Kode huruf kecil + public_token mengembalikan HTTP 200 dengan data.transaction_code; tanpa verifikasi & kode fiktif mengembalikan HTTP 404 generik yang identik; %00 ditolak sebelum query DB.",
    "Retest live 2026-12-09: GET /api/v1/track/trx-0042?phone_last_4=3333 → 200, {\"success\":true, ...} data.transaction_code 'TRX-0042', status Diterima, total_amount 40000, items Cuci + Setrika (3 kg) & Setrika (2 kg). GET /api/v1/track/TRX-9999 → {\"success\":false,\"message\":\"Transaksi tidak ditemukan.\"} (404 generik). GET /api/v1/track/trx-0042%00 → Cloudflare '400 Bad Request' — ditolak di edge, bukan 404 aplikasi dan bukan 500. (Status numerik dinilai dari body respons & halaman error; JSON viewer browser tidak menampilkan kode status.)",
    "PASS",
    "Gargarina Nanda Iswati (Ayin)",
    "TC-API-002 | Live retest 2026-12-09 (TRX-0042) — tests/Feature/Api/TrackingApiTest.php & docs/openapi.yaml (traceability kartu); Build 478c12e (develop); live https://portal-cuciin.web.id/api/v1/track/trx-0042?phone_last_4=3333. | tests/Feature/Api/TrackingApiTest.php & docs/openapi.yaml"
  ],
  [
    "BB-47",
    "TS-RBAC-001 / FR-01.5, FR-28 | RBAC Laporan",
    "Boundary Value Analysis",
    "Pembatasan akses /admin/reports* khusus Admin (403 untuk Staff & Customer). Data uji: GET /admin/reports dan GET /admin/reports/export/csv",
    "Halaman menolak akses dengan 403 Forbidden. | DB/HTTP: Route reports berada di grup middleware role:admin (selaras docs/sistem.md & PRD).",
    "Retest live 2026-12-09 (akun UAT): staff -> /admin/reports 403 Forbidden; customer -> /admin/reports 403 Forbidden; admin -> /admin/reports 200 'Laporan Operasional & Keuangan' (Omzet Rp182.630, 13 transaksi).",
    "PASS",
    "Gargarina Nanda Iswati (Ayin)",
    "TC-RBAC-001 | EV-17 / BUG-17 (Closed) — Bug report BUG-17; tests/Feature/ReportExportTest.php (per EV-17, develop 82bfd33); commit https://github.com/Maulanahb/CUCI.IN/commit/82bfd33; live https://portal-cuciin.web.id/admin/reports (retest live 2026-12-09: staff 403, customer 403, admin 200). | routes/web.php (L154-164), docs/prd.md (L531) & tests/Feature/ReportExportTest.php"
  ],
  [
    "BB-48",
    "TS-RPT-001 / FR-27, FR-28 | Pelaporan Admin",
    "Boundary Value Analysis",
    "Filter multi-kriteria (tanggal endOfDay, status cucian/bayar, pencarian) di /admin/reports. Data uji: Filter rentang tanggal termasuk transaksi 23:59 + status Diproses/Selesai + search nota",
    "Tabel pratinjau hanya memuat nota sesuai filter; kartu total omset & metode bayar ikut terfilter akurat. | DB/HTTP: ReportController menggunakan endOfDay() agar transaksi penghujung hari tidak terpotong.",
    "Retest live 2026-12-09 (akun UAT admin): /admin/reports, rentang 01–09 Des 2026 (termasuk hari ini). Status Diproses → 2 baris (TRX-0031 Rp50.400 Lunas; TRX-0028 Rp29.850 Belum Bayar), kartu Omzet Rp50.400 / Bruto Rp80.250 / Piutang Rp29.850 / Rerata Rp40.125 — semua rekonsiliasi. Cari TRX-0038 → 1 baris, Omzet/Bruto/Rerata Rp25.000, Piutang Rp0. Status bayar Belum Bayar → 4 baris (TRX-0042 40.000, TRX-0041 70.000, TRX-UAT-0001 15.000, TRX-0028 29.850), Bruto Rp154.850, Omzet Rp0, Rerata Rp38.713.",
    "PASS",
    "Gargarina Nanda Iswati (Ayin)",
    "TC-RPT-001 | Live retest 2026-12-09 — app/Http/Controllers/ReportController.php (L201-240) & ReportExportTest.php (traceability kartu); Build 478c12e (develop); live https://portal-cuciin.web.id/admin/reports. | app/Http/Controllers/ReportController.php (L201-240) & ReportExportTest.php"
  ],
  [
    "BB-49",
    "TS-EXP-001 / FR-28 | Ekspor Laporan (F7)",
    "Error Guessing / Security",
    "Ekspor laporan transaksi CSV/Excel streaming & sanitasi Formula Injection. Data uji: GET /admin/reports/export/csv & /admin/reports/export/excel",
    "File terunduh lancar (streaming lazyById tanpa OOM). | DB/HTTP: Sel berawalan =, +, -, @, \\t, \\r diawali karakter petik tunggal (').",
    "Retest live 2026-12-09 (akun UAT admin): /admin/reports (01–09 Des 2026, 14 transaksi) — ekspor CSV Streaming (3 KB) dan Excel .xls (13 KB) terunduh, tidak kosong. Isi file diverifikasi langsung dari file unduhan: CSV 1 header + 14 baris; sel '+6285791402413 (TRX-0037, No Telepon) dan '- (TRX-UAT-0001, Metode Pembayaran) diawali tanda petik tunggal; tidak ada sel berawalan =, +, -, @ tanpa '. File Excel (tabel HTML) juga menampilkan &#039;+6285791402413. PHPUnit: ReportExportTest tercakup dalam suite 622/622 (develop 478c12e).",
    "PASS",
    "Gargarina Nanda Iswati (Ayin)",
    "TC-EXP-001 | EV-16 / BUG-16 (Closed) — Bug report BUG-16; tests/Feature/ReportExportTest.php (PHPUnit PASS, develop 82bfd33; tercakup dalam suite 622/622 di 478c12e); commit https://github.com/Maulanahb/CUCI.IN/commit/82bfd33; live https://portal-cuciin.web.id/admin/reports (retest live 2026-12-09: CSV 3 KB + XLS 13 KB, escaping terverifikasi dari isi file). | app/Http/Controllers/ReportController.php (L177-191) & resources/views/admin/reports/excel.blade.php (L76-78)"
  ],
  [
    "BB-50",
    "TS-EXP-002 / FR-28 | Ekspor Laporan (F7)",
    "UI / E2E / Compatibility",
    "Filter rentang tanggal & ekspor laporan operasional format PDF (DomPDF). Data uji: Preset '7 Hari Terakhir' -> klik Terapkan Filter -> tombol Ekspor PDF",
    "Tabel pratinjau terfilter rapi dan tautan PDF mengembalikan dokumen PDF siap cetak. | DB/HTTP: HTTP 200 dengan Content-Type application/pdf dan signature '%PDF-' di awal body.",
    "Retest live 2026-12-09 (akun UAT admin): /admin/reports preset '7 Hari Terakhir' → 03–09 Des 2026, 3 nota tampil. Ekspor PDF terunduh (12 KB, 1 halaman, 'Laporan Operasional Laundry CUCI.IN', Periode 03–09 Desember 2026, 3 Pesanan, Omzet Rp0, Bruto Rp125.000, Piutang Rp125.000, baris TRX-0042 / TRX-0041 / TRX-UAT-0001). Isi file diverifikasi langsung dari file unduhan: signature %PDF-1.7, 12.029 byte.",
    "PASS",
    "Gargarina Nanda Iswati (Ayin)",
    "TC-EXP-002 | Live retest 2026-12-09 — tests/e2e/test_admin_operations_cuciin.py & ReportController.php (traceability kartu); Build 478c12e (develop); live https://portal-cuciin.web.id/admin/reports (PDF 12 KB, %PDF-1.7). | tests/e2e/test_admin_operations_cuciin.py & ReportController.php"
  ],
  [
    "BB-51",
    "TS-AUT-006 / FR-01.6 | Autentikasi / OAuth (F1)",
    "Equivalence Partitioning",
    "Login Google OAuth 2.0 & lengkapi nomor HP dan alamat di complete-profile. Data uji: Akun Google baru; nomor HP 081234567890; alamat 'Jl. Contoh No. 1, Malang' (maks 500 karakter)",
    "Setelah complete-profile, dialihkan ke /customer/dashboard dengan profil Customer aktif. | DB/HTTP: User + customer tersimpan dengan phone & address terisi; login ulang via Google langsung masuk tanpa complete-profile.",
    "Retest live 2026-12-09 (browser): /login -> Masuk dengan Google -> /auth/google/callback -> /auth/google/complete-profile ('Lengkapi Nomor WhatsApp', tombol 'Lewati dulu, lanjut ke Dashboard') -> klik Lewati -> /customer/dashboard termuat (0 transaksi, Rp0 tagihan). Akun Google sudah tertaut sebelum uji; tanpa isi HP/alamat.",
    "PASS",
    "Maulana Ahmad Bukhori",
    "TC-AUT-006 | TC-AUT-006 — Retest live 2026-12-09 (browser); commit https://github.com/Maulanahb/CUCI.IN/commit/478c12e (feature/google-onboarding-skip-ux); live https://portal-cuciin.web.id/auth/google/complete-profile -> https://portal-cuciin.web.id/customer/dashboard. | routes/web.php (auth/google), app/Http/Controllers/Auth/GoogleController.php & CustomerProfileTest.php"
  ],
  [
    "BB-52",
    "TS-CUS-003 / FR-27 (BUG-37) | Profil Customer",
    "Boundary Value Analysis",
    "Akses GET/PATCH /customer/profile dan ganti kata sandi (throttle:6,1). Data uji: PATCH name/phone/address (maks 500); PATCH password lama & baru; akses sebagai admin/staff",
    "Profil tampil & tersimpan dengan pesan sukses; form kata sandi menolak kata sandi lama yang salah. | DB/HTTP: GET/PATCH profile & PATCH password 200 untuk customer; 403 untuk admin/staff; kata sandi baru berlaku saat login berikutnya.",
    "Retest live 2026-12-09 (akun UAT, browser): /customer/profile 200 customer (form Profil Saya); PATCH alamat tersimpan & dikembalikan ke semula; PATCH password tersimpan (password baru harus berbeda — sempat ganti sementara lalu dikembalikan, login ulang terverifikasi); admin & staff 403 Forbidden.",
    "PASS",
    "Daysyani Sophi Masayu",
    "TC-CUS-003 | EV-37 / BUG-37 (Closed) — Bug report BUG-37; tests/Feature/CustomerProfileTest.php 13/13, PrivatePageHeadingAndTopbarTest.php 4/4 (full suite 607/607); commit https://github.com/Maulanahb/CUCI.IN/commit/0ce62ac (deploy https://github.com/Maulanahb/CUCI.IN/commit/e55613e); live https://portal-cuciin.web.id/customer/profile (retest live 2026-12-09: customer 200, admin & staff 403). | app/Http/Controllers/Customer/ProfileController.php, UpdateCustomerProfileRequest.php & CustomerProfileTest.php (13 tests)"
  ],
  [
    "BB-53",
    "TS-SEC-003 / FR-18, NFR-02 (BUG-36) | Keamanan / Lookup & API",
    "Error Guessing / Security",
    "Anti-enumerasi /lookup & GET /api/v1/track/{code}: 404 generik tanpa token/4 digit HP, tolak null-byte %00. Data uji: GET /lookup?code=TRX-0033 tanpa phone_last_4; GET /api/v1/track/TRX-0033 tanpa public_token; code TRX-0033%00x; akses sah dengan public_token / phone_last_4=7890",
    "Tanpa verifikasi tampil halaman verifikasi 4 digit HP / 404 generik yang identik untuk nota ada maupun fiktif. | DB/HTTP: HTTP 404 generik tanpa detail nota; %00 ditolak bersih sebelum query DB; akses sah 200; throttle:lookup menolak berlebih dengan 429.",
    "Retest 2026-12-08 (Maulana): PASS — 594/594 PHPUnit + verifikasi live EC2 TRUSTED_PROXIES=cloudflare.",
    "PASS",
    "Maulana Ahmad Bukhori",
    "TC-SEC-03 | EV-36 / BUG-36 (Closed) — Bug report BUG-36; tests/Feature/PublicLookupSecurityAuditTest.php (594/594 PHPUnit); commit https://github.com/Maulanahb/CUCI.IN/commit/57f7030; live https://portal-cuciin.web.id/lookup & https://portal-cuciin.web.id/api/v1/track/TRX-UAT-0001 (retest 2026-12-08: 36/36 public_token terisi). | app/Http/Controllers/Api/TrackingController.php, TransactionLookupController.php, app/Services/PublicTransactionLookup.php & PublicLookupSecurityAuditTest.php (12 tests)"
  ],
  [
    "BB-54",
    "TS-SEC-004 / FR-12, FR-18 (BUG-38) | Keamanan / Lookup Payment Proof",
    "Error Guessing / Security",
    "Guest payment-proof oracle: POST /lookup/payment-proof kembalikan error generik identik. Data uji: Kode fiktif TRX-TIDAK-ADA + phone_last_4 7890; kode valid + phone_last_4 salah 0000; file PNG valid",
    "Kedua percobaan gagal menampilkan pesan error generik yang identik (tanpa membedakan nota ada/tidak). | DB/HTTP: Status HTTP & body respons identik untuk kedua kasus gagal; throttle:10,1 aktif; hanya percobaan valid yang menyimpan record payments.",
    "Retest live 2026-12-08 23:33 WIB (Maulana): POST /lookup/payment-proof TRX-9999 vs TRX-0033 + HP salah → respons byte-identik.",
    "PASS",
    "Maulana Ahmad Bukhori",
    "TC-SEC-04 | EV-38 / BUG-38 (Closed) — Bug report BUG-38; tests/Feature/GuestPaymentProofLookupTest.php 6/6 (full suite 614/614, 4.030 assertions); commit https://github.com/Maulanahb/CUCI.IN/commit/1f08915 (deploy https://github.com/Maulanahb/CUCI.IN/commit/e55613e); live https://portal-cuciin.web.id/lookup/payment-proof (retest live 2026-12-08 23:33: TRX-9999 vs TRX-0033 respons byte-identik). | TransactionLookupController.php (payment-proof), GuestPaymentProofRequest.php & GuestPaymentProofLookupTest.php"
  ],
  [
    "BB-55",
    "TS-TRX-005 / FR-17, FR-28 (BUG-29) | Pembatalan & Laporan",
    "Boundary Value Analysis",
    "Transaksi Dibatalkan tidak dihitung ke Total Belanja & agregasi omzet /admin/reports. Data uji: Nota Dibatalkan (status bayar sebelumnya Lunas); nota aktif Lunas",
    "Total Belanja pelanggan & kartu omzet laporan turun sejumlah nominal nota yang dibatalkan. | DB/HTTP: Nota Dibatalkan tidak lagi berstatus bayar Lunas dan dikecualikan dari Total Belanja serta agregasi omzet; nota aktif tetap terhitung.",
    "Retest live 2026-12-03 (Maulana): nota TEST TRX-0035 dibatalkan permanen; Total Belanja turun Rp10.000 -> Rp5.000.",
    "PASS",
    "Muh. Zaky Dawamul Busro",
    "TC-TRX-005 | EV-29 / BUG-29 (Closed) — Bug report BUG-29; tests/Feature/SeoAndBugNotesTest.php (8 tests PASS, 565 PHPUnit PASS); commit https://github.com/Maulanahb/CUCI.IN/commit/70d5c29; live https://portal-cuciin.web.id/customer/transactions (retest live 2026-12-03: TRX-0035 dibatalkan, Total Belanja Rp10.000 -> Rp5.000). | app/Http/Controllers/ReportController.php, Staff/TransactionController.php & SeoAndBugNotesTest.php"
  ],
  [
    "BB-56",
    "TS-SEC-001 / FR-18 (BUG-02) | Keamanan / Lookup & Rate Limit",
    "Error Guessing / Security",
    "Rate limit /lookup & POST /lookup/payment-proof: 429 melewati ambang. Data uji: 21x GET /lookup dalam 1 menit; 11x POST /lookup/payment-proof dalam 1 menit",
    "Request melewati ambang menampilkan pesan 429 Too Many Requests. | DB/HTTP: Request melewati ambang ditolak HTTP 429 (throttle:20,1 untuk /lookup, throttle:10,1 untuk payment-proof).",
    "Retest 2026-11-18 (Nora): 429 terverifikasi, regression lookup lulus.",
    "PASS",
    "Maulana Ahmad Bukhori",
    "TC-SEC-01 | EV-02 / BUG-02 (Closed) — Bug report BUG-02; tests/Feature/GuestPaymentProofLookupTest.php (PHPUnit PASS); commit https://github.com/Maulanahb/CUCI.IN/commit/63b5b08 (PR #27); live https://portal-cuciin.web.id/lookup (retest 2026-11-18, Nora: 429 terverifikasi). | routes/web.php (L23-28), GuestPaymentProofLookupTest.php & PR #27 (63b5b08)"
  ],
  [
    "BB-57",
    "TS-SEC-002 / FR-05, FR-18 (BUG-20) | Frontend / Keamanan DOM",
    "Error Guessing / Security",
    "SRI integrity CDN html5-qrcode@2.3.8 di /lookup & anti-XSS .innerHTML POS. Data uji: Tag script CDN html5-qrcode@2.3.8; payload uji XSS pada field POS",
    "Pemindai QR berfungsi; payload XSS tampil sebagai teks biasa, tidak dieksekusi. | DB/HTTP: Tag script CDN membawa integrity hash SRI yang valid; tidak ada eksekusi script dari input pengguna.",
    "Retest live 2026-12-08 23:33 WIB (Maulana): script.integrity terverifikasi di /lookup; TransactionLookupCameraTest 14/14.",
    "PASS",
    "Maulana Ahmad Bukhori",
    "TC-SEC-02 | EV-20 / BUG-20 (Closed) — Bug report BUG-20; tests/Feature/TransactionLookupCameraTest.php 14/14; commit https://github.com/Maulanahb/CUCI.IN/commit/1f08915 (deploy https://github.com/Maulanahb/CUCI.IN/commit/e55613e); live https://portal-cuciin.web.id/lookup (retest live 2026-12-08 23:33: script.integrity sha384-... terverifikasi). | lookup/_content.blade.php (L883), staff/transactions/create.blade.php & TransactionLookupCameraTest.php (14 tests)"
  ],
  [
    "BB-58",
    "TS-LND-002 / FR-01 (BUG-21) | Landing Page / Navigasi",
    "UI / E2E / Compatibility",
    "Klik menu \"Fitur Layanan\" (#fitur) di landing page menggulir tepat ke bagian fitur. Data uji: Klik tautan \"Fitur Layanan\" (href=\"#fitur\") di navbar desktop, menu mobile, atau footer.",
    "Halaman menggulir halus menuju section Fitur Layanan yang memiliki atribut id=\"fitur\". | DB/HTTP: Elemen target #fitur ditemukan di DOM dan menjadi posisi akhir scroll.",
    "Retest live 2026-12-09 (guest): klik 'Fitur Layanan' di navbar menggulir ke section Fitur Layanan, URL menjadi https://portal-cuciin.web.id/#fitur (judul 'Semua Kebutuhan Laundry dalam Satu Sistem', 4 kartu terlihat).",
    "PASS",
    "Nayla Annora Nobel Widyonarko",
    "TC-LND-002 | EV-21 / BUG-21 (Closed) — Bug report BUG-21; resources/views/welcome.blade.php L120, L192, L236, L679; live https://portal-cuciin.web.id/#fitur (retest live 2026-12-09). | resources/views/welcome.blade.php (L120, L192, L236, L679)"
  ],
  [
    "BB-59",
    "TS-POS-008 / FR-05 (BUG-22) | POS / Ringkasan",
    "Equivalence Partitioning",
    "Label satuan di ringkasan POS tampil sesuai satuan layanan (kg/pcs/m2), bukan hardcoded \"unit\". Data uji: Layanan kiloan dengan berat 3.00 kg; layanan satuan/pcs dan m2 bila tersedia.",
    "Ringkasan menampilkan satuan aktual layanan (misal \"3,00 kg\" untuk kiloan, atau rincian per satuan bila multi-unit). | DB/HTTP: Satuan di ringkasan sama dengan satuan layanan di katalog (kg/pcs/m2).",
    "Retest 2026-12-08 (Maulana): getWeightSummary() menampilkan satuan Kg/Pcs sesuai layanan di POS.",
    "PASS",
    "Nayla Annora Nobel Widyonarko",
    "TC-POS-008 | EV-22 / BUG-22 (Closed) — Bug report BUG-22; Screenshot QA Nora 2026-11-30 + inspeksi resources/views/staff/transactions/create.blade.php L502 (getWeightSummary()); commit https://github.com/Maulanahb/CUCI.IN/commit/a54faf6 (PR #46); live https://portal-cuciin.web.id/staff/transactions/create (retest 2026-12-08: satuan Kg/Pcs sesuai layanan). | resources/views/staff/transactions/create.blade.php (L495) & fix/pos-summary-weight-kg"
  ],
  [
    "BB-60",
    "TS-ADM-002 / FR-25 (BUG-23) | Dashboard Admin / Grafik",
    "UI / E2E / Compatibility",
    "Grafik pemasukan 7 hari di /admin/dashboard terender utuh tanpa error template SVG. Data uji: Buka /admin/dashboard lalu hover/klik titik grafik 7 hari sambil membuka DevTools Console.",
    "Grafik, garis crosshair, titik aktif, dan tooltip tampil mulus tanpa console error baik saat berisi data maupun Rp 0. | DB/HTTP: Data grafik 7 hari termuat; tidak ada error template SVG di console.",
    "Retest live 2026-12-09 (akun UAT admin): grafik Pemasukan 7 Hari Terakhir terender utuh — 7 titik 03/12–09/12, Total Rp140.200, Rata-rata Rp20.029, Puncak Kam Rp90.200; hover Kam 03/12 tampil tooltip 'Rp90.200 — Di atas rata-rata'. Console DevTools tidak berhasil dibuka di browser (cek error console belum terverifikasi).",
    "PASS",
    "Maulana Ahmad Bukhori",
    "TC-ADM-002 | EV-23 / BUG-23 (Closed) — Bug report BUG-23; inspeksi resources/views/admin/dashboard.blade.php L315-408; live https://portal-cuciin.web.id/admin/dashboard (retest live 2026-12-09: grafik 7 hari utuh + tooltip; console DevTools belum terverifikasi). | resources/views/admin/dashboard.blade.php (L315-408) & fix/ui-auth-polish"
  ],
  [
    "BB-61",
    "TS-PAY-009 / FR-12, FR-13 (BUG-24) | Pembayaran / Verifikasi",
    "State Transition Testing",
    "Status bukti pembayaran sinkron dengan status transaksi Lunas, tidak tertinggal Menunggu Verifikasi. Data uji: Lunasi sisa tagihan nota tersebut via metode Tunai atau verifikasi bukti lain hingga remaining_amount = 0.",
    "Bukti usang tidak lagi tampil di antrean Menunggu setelah nota Lunas. | DB/HTTP: Saat nota sudah Lunas (remaining_amount <= 0), bukti Menunggu Verifikasi usang pada nota tersebut otomatis ditutup/ditolak dengan catatan audit.",
    "Retest live 2026-12-09 (TRX-0038, Belum Bayar): guest /lookup unggah bukti dummy Transfer Bank Rp25.000 → 'Bukti Pembayaran Terkirim!' (Menunggu Verifikasi, dikonfirmasi di detail staff 22:58). Staff lunasi via Catat Pembayaran (TUNAI Rp25.000, uang pas) → Lunas. Bukti tadi otomatis berubah 'Ditolak' — 'Alasan Penolakan: Ditutup otomatis karena nota telah dilunasi melalui pembayaran lain.' Tab Menunggu /admin/payments tidak lagi berisi TRX-0038 (muncul di Ditolak). TRX-0038 berakhir Lunas (artefak uji).",
    "PASS",
    "Maulana Ahmad Bukhori",
    "TC-PAY-009 | EV-24 / BUG-24 (Closed) — Bug report BUG-24; app/Services/RecordPayment.php & VerifyPayment.php; commit https://github.com/Maulanahb/CUCI.IN/commit/0d7b330; live https://portal-cuciin.web.id/lookup/payment-proof & /admin/payments (retest live 2026-12-09: TRX-0038). | app/Services/RecordPayment.php (L64-99), app/Services/VerifyPayment.php (L50-78) & fix/ui-auth-polish"
  ],
  [
    "BB-62",
    "TS-POS-005 / FR-05, FR-06 (BUG-25) | POS / Transaksi",
    "Boundary Value Analysis",
    "Perhitungan & format desimal 2 angka berat (Kg) konsisten di POS dan detail transaksi. Data uji: Input berat desimal 2.55 (atau 2,55) kg.",
    "Berat tampil konsisten 2 desimal sesuai nilai presisi (2,55 kg) tanpa pembulatan sepihak ke 1 desimal serta menerima format koma/titik. | DB/HTTP: Berat tersimpan 2.55 kg dan tampil sama di POS, daftar, dan detail transaksi.",
    "Retest live 2026-12-09 (akun UAT staff): TRX-0038 (/staff/transactions/40), TEST Customer Muse, Cuci + Setrika 2.50 kg Rp25.000 — berat tampil '2,50' (2 desimal) di badge kartu layanan ('2,50 kg'), input stepper ('2.50'), ringkasan kanan ('Total Berat / Kuantitas: 2,50 Kg'), daftar staff ('Cuci + Setrika 2,50 kg') dan detail ('1 layanan · 2,50 kg', tabel '2,50 kg', 'Total 2,50 kg'). Catatan: tabel /lookup guest menampilkan berat yang sama sebagai '2,5 kg' (1 desimal) — di luar checkpoint TC ini tapi tidak konsisten dengan tampilan 2 desimal di tempat lain.",
    "PASS",
    "Maulana Ahmad Bukhori",
    "TC-POS-005 | EV-25 / BUG-25 (Closed) — Bug report BUG-25; inspeksi resources/views/staff/transactions/create.blade.php / index.blade.php / _content.blade.php; commit https://github.com/Maulanahb/CUCI.IN/commit/0d7b330; live https://portal-cuciin.web.id/staff/transactions/create & /staff/transactions/40 (retest live 2026-12-09: TRX-0038, 2.50 kg). | create.blade.php (L232, L502, L1124), index.blade.php (L50, L62, L717, L898, L1485), lookup/_content.blade.php (L319, L356) & fix/ui-auth-polish"
  ],
  [
    "BB-63",
    "TS-LKP-004 / FR-18 (BUG-27) | Pelacakan / WhatsApp",
    "Equivalence Partitioning",
    "Tombol \"Tanya Kasir\" di /lookup mengarah ke tautan WhatsApp nomor tujuan kasir yang valid. Data uji: Klik tombol \"Tanya Kasir\" di kartu bantuan bagian bawah.",
    "Tautan WhatsApp terbuka dengan pesan berisi kode nota otomatis. | DB/HTTP: URL tombol mengarah ke https://wa.me/<nomor_outlet_terkonfigurasi>?text=... beserta pesan kode nota otomatis.",
    "Retest live 2026-12-09 (guest): /lookup TRX-UAT-0001 + 7890 tampil nota Diterima (Cuci Setrika 3 kg Rp5.000, Total Rp15.000, Belum Bayar); tombol 'Tanya Kasir' mengarah ke https://wa.me/6282140800577?text=Halo Kasir CUCI.IN, saya ingin menanyakan status cucian untuk nomor nota: TRX-UAT-0001 (dicatat, WhatsApp tidak dibuka).",
    "PASS",
    "Muh. Zaky Dawamul Busro",
    "TC-LKP-004 | EV-27 / BUG-27 (Closed) — Bug report BUG-27; resources/views/lookup/_content.blade.php L625-L647; live https://portal-cuciin.web.id/lookup?code=TRX-UAT-0001&phone_last_4=7890 (retest live 2026-12-09: tombol Tanya Kasir -> wa.me/6282140800577). | resources/views/lookup/_content.blade.php (L625-L647), config/app.php (L136), .env.example (L71) & fix/bug-27-lookup-whatsapp"
  ],
  [
    "BB-64",
    "TS-POS-006 / FR-08, FR-18 (BUG-28) | Nota / Zona Waktu",
    "UI / E2E / Compatibility",
    "Waktu transaksi di nota termal, detail transaksi, dan /lookup memakai WIB / UTC+7. Data uji: Buka /staff/transactions/{id}/print atau /lookup pada transaksi baru.",
    "Nota termal dan /lookup menampilkan jam WIB yang sama dengan jam pembuatan. | DB/HTTP: Aplikasi menggunakan timezone Asia/Jakarta (UTC+7) sehingga nota dan halaman pelacakan menampilkan jam WIB yang akurat.",
    "Retest live 2026-12-09 (TRX-0038, dibuat ~22:57 WIB): pratinjau cetak struk termal /staff/transactions/40/print 'Tanggal: 09/12/2026 22:57 WIB'; daftar staff '09 Dec 2026, 22:57'; /lookup (guest, TRX-0038 + 1234) estimasi '11 Desember 2026, 22:57 WIB'. Semua jam absolut WIB (UTC+7) sesuai jam sebenarnya; tidak ada jam UTC. Halaman detail hanya menampilkan waktu relatif ('Dibuat 0 detik yang lalu'), tanpa jam.",
    "PASS",
    "Muh. Zaky Dawamul Busro",
    "TC-POS-006 | EV-28 / BUG-28 (Closed) — Bug report BUG-28; config/app.php 'timezone' => 'Asia/Jakarta'; commit https://github.com/Maulanahb/CUCI.IN/commit/0d7b330; live https://portal-cuciin.web.id/staff/transactions/40/print & /lookup?code=TRX-0038 (retest live 2026-12-09). | config/app.php (L68), print.blade.php (L479, L563), show.blade.php (L195) & fix/bug-28-app-timezone-wib"
  ],
  [
    "BB-65",
    "TS-UI-03 / NFR-01 (BUG-30) | UI / Notifikasi Layout",
    "State Transition Testing",
    "Banner notifikasi sukses session('status') tampil tunggal tanpa duplikasi bertumpuk. Data uji: Buat/edit pelanggan \"TEST Pelanggan Muse 20261203\", buat/edit/nonaktifkan layanan, atau batalkan nota TRX-0032.",
    "Banner notifikasi sukses hanya tampil 1 kali secara konsisten melalui layout utama. | DB/HTTP: Satu elemen banner sukses di DOM setelah redirect.",
    "Retest live 2026-12-03 (Maulana): notifikasi sukses tampil satu kali (buat & batalkan transaksi).",
    "PASS",
    "Maulana Ahmad Bukhori",
    "TC-UI-03 | EV-30 / BUG-30 (Closed) — Bug report BUG-30; tests/Feature/SeoAndBugNotesTest.php (8 tests PASS, 565 PHPUnit PASS); commit https://github.com/Maulanahb/CUCI.IN/commit/70d5c29; live https://portal-cuciin.web.id/staff/transactions/create (retest live 2026-12-03: banner sukses tampil 1x). | resources/views/layouts/app.blade.php, services/index.blade.php, staff/customers/index.blade.php, customer/transactions/index.blade.php, customer/complaints/{index,show}.blade.php, staff/complaints/{index,show}.blade.php, staff/transactions/{create,show}.blade.php & fix/seo-and-bug-notes"
  ],
  [
    "BB-66",
    "TS-POS-007 / FR-05 (BUG-31) | POS / Keranjang Item",
    "Boundary Value Analysis",
    "Memilih layanan di Kasir POS tidak menyisakan baris item awal 0.00 Kg. Data uji: Klik layanan dari katalog layanan di panel kiri saat keranjang baru dibuka.",
    "Saat layanan diklik dari katalog, baris awal yang masih kosong langsung terisi layanan tersebut (atau baris kosong diabaikan saat validasi simpan). | DB/HTTP: Tidak ada baris item 0.00 Kg tersisa di keranjang setelah memilih layanan.",
    "Retest live 2026-12-03 (Maulana): memilih layanan dari katalog mengisi Item #1, tidak menyisakan baris kosong 0.00 Kg.",
    "PASS",
    "Maulana Ahmad Bukhori",
    "TC-POS-007 | EV-31 / BUG-31 (Closed) — Bug report BUG-31; tests/Feature/SeoAndBugNotesTest.php (8 tests PASS, 565 PHPUnit PASS); commit https://github.com/Maulanahb/CUCI.IN/commit/70d5c29 (fix/seo-and-bug-notes); live https://portal-cuciin.web.id/staff/transactions/create (retest live 2026-12-03). | resources/views/staff/transactions/create.blade.php, app/Http/Requests/StoreTransactionRequest.php & fix/seo-and-bug-notes"
  ],
  [
    "BB-67",
    "TS-SEO-001 / FR-01, FR-18, NFR-01 (BUG-32) | UI Heading & SEO Publik",
    "Equivalence Partitioning",
    "Hanya 1 tag h1 di halaman privat & endpoint SEO publik (/robots.txt, /sitemap.xml) valid. Data uji: Domain canonical https://portal-cuciin.web.id + WhatsApp outlet 6282140800577 (tanpa alamat mitra fisik).",
    "Setiap halaman memiliki tepat 1 elemen <h1>; /robots.txt dan /sitemap.xml tersedia. | DB/HTTP: Halaman publik memakai meta canonical, robots, Open Graph, dan Schema.org JSON-LD adaptif.",
    "Retest live 2026-12-03 (Maulana): H1 terverifikasi 1 di halaman admin, customer, dan staff.",
    "PASS",
    "Maulana Ahmad Bukhori",
    "TC-SEO-001 | EV-32 / BUG-32 (Closed) — Bug report BUG-32; tests/Feature/SeoAndBugNotesTest.php (8 tests PASS, 565 PHPUnit PASS); commit https://github.com/Maulanahb/CUCI.IN/commit/70d5c29; live https://portal-cuciin.web.id/robots.txt & https://portal-cuciin.web.id/sitemap.xml (retest 2026-12-03: H1=1 di halaman admin, customer, staff). | resources/views/layouts/app.blade.php, layouts/guest.blade.php, welcome.blade.php, lookup/index.blade.php, seo/sitemap.blade.php, public/robots.txt, routes/web.php, config/app.php & fix/seo-and-bug-notes"
  ],
  [
    "BB-68",
    "TS-RPT-002 / FR-28..31 (BUG-33) | Laporan Admin / Ringkasan",
    "Equivalence Partitioning",
    "Kartu ringkasan laporan (Omzet Masuk, Piutang, metode bayar) ikut berubah sesuai filter pencarian/status. Data uji: Buka /admin/reports lalu isi filter pencarian \"Cari Nota / Nama\" (misal nama pelanggan/kode nota) atau pilih status cucian/bayar.",
    "Kartu ringkasan & rincian metode bayar berubah mengikuti hasil filter. | DB/HTTP: Seluruh kartu ringkasan (Omzet Masuk, Nilai Tagihan Bruto, Piutang Berjalan, Rerata Per Nota), rincian metode bayar, dan evaluasi durasi FR-31 menampilkan agregasi dari transaksi hasil filter.",
    "Retest 2026-12-03 (Maulana): filter TRX-0033 — Omzet Masuk Rp5.000, Piutang Rp0, Tunai Rp0, QRIS Rp0, Transfer Rp5.000.",
    "PASS",
    "Maulana Ahmad Bukhori",
    "TC-RPT-002 | EV-33 / BUG-33 (Closed) — Bug report BUG-33; tests/Feature/ReportExportTest.php :: test_report_summary_cards_follow_search_status_and_payment_filters (566 PHPUnit PASS); commit https://github.com/Maulanahb/CUCI.IN/commit/70d5c29; live https://portal-cuciin.web.id/admin/reports (retest 2026-12-03: filter TRX-0033). | app/Http/Controllers/ReportController.php, app/Services/Reports/ServiceTurnaroundEvaluation.php & fix/seo-and-bug-notes"
  ],
  [
    "BB-69",
    "TS-CUS-004 / FR-19, FR-20 (BUG-35) | Panel Customer / Dashboard",
    "Boundary Value Analysis",
    "Presisi berat 2 angka desimal tampil konsisten tanpa pembulatan ke atas di Customer & Dashboard Admin. Data uji: Berat transaksi 2.35 kg; bandingkan panel customer, dashboard admin, dan detail transaksi.",
    "Berat tampil 2.35 kg (2 angka desimal) di panel customer & dashboard admin. | DB/HTTP: Berat tampil konsisten 2 angka desimal tanpa pembulatan ke atas di semua tampilan.",
    "Retest live 2026-12-09: panel customer (uat.customer) menampilkan TRX-UAT-0001 sebagai 'Setrika (3,00 kg)'; sisi admin menampilkan TRX-0038 (Cuci + Setrika, TEST Customer Muse) sebagai '2,50 kg' di detail admin dan 'Cuci + Setrika (2,50 kg)' di tabel laporan — tidak dibulatkan ke atas (bukan 2,6 / 3). Berat konsisten 2 desimal dengan detail transaksi. Template BUG-35 di tab Bug report TIDAK diisi (tugas Ayin).",
    "PASS",
    "Gargarina Nanda Iswati (Ayin)",
    "TC-CUS-004 | Live retest 2026-12-09 (BUG-35) — Panel Customer / Dashboard & ad83069 (develop) (traceability kartu); Build 478c12e (develop); live https://portal-cuciin.web.id/customer/transactions & /admin/transactions (TRX-0038, TRX-UAT-0001). | Panel Customer / Dashboard & ad83069 (develop)"
  ],
  [
    "BB-70",
    "TS-ADM-003 / FR-02 | Manajemen Pengguna",
    "State Transition Testing",
    "Proteksi hapus akun pengguna ber-riwayat di /admin/users tampil Terkunci & tolak ramah tanpa 500, sedangkan akun kosong tanpa transaksi tetap bisa dihapus. Data uji: Akun ber-riwayat: qatest.customerretest@cuci.in (TRX-0043, CMP-0014); akun kosong: qatest.customerlain2@cuci.in bila tanpa histori, atau [QA-TEST] baru",
    "Akun ber-riwayat menampilkan lencana 'Terkunci' (bukan tombol Hapus); bila dipaksa hapus, muncul pesan ramah 'tidak dapat dihapus karena masih memiliki riwayat...' tanpa error 500. Akun kosong berhasil dihapus dengan toast sukses. | DB/HTTP: Record akun ber-riwayat tetap ada; record akun kosong terhapus dari users.",
    "RETEST PASS 2026-12-10 (admin uat.admin): /admin/users menampilkan lencana 'Terkunci' (ikon gembok) pada akun ber-riwayat — qatest.customerretest@cuci.in (TRX-0043 + CMP-0014, tooltip 'Akun [QA-TEST] Customer Retest terkunci karena memiliki riwayat operasional'), uat.staff@cuci.in dan uat.customer@cuci.in (teks 'Terkunci: Akun memiliki riwayat transaksi atau aktivitas operasional. Nonaktifkan akun sebagai gantinya.') — tanpa tombol Hapus. Akun uat.admin sendiri (ditandai 'Anda') tidak punya tombol Hapus (hanya Edit, toggle nonaktif disabled). Akun kosong qatest.customerlain2@cuci.in tampil tombol Hapus; konfirmasi hapus berhasil, toast 'Akun pengguna [QA-TEST] Customer Lain 2 berhasil dihapus dari sistem.', total akun 28 → 27 (22 Pelanggan, 26 aktif), pencarian ulang 'Tidak ada data pengguna'. Tidak ada error 500 di sepanjang tes. Catatan: penolakan hapus akun ber-riwayat terblokir di level UI (tombol Hapus tidak ada), sehingga pesan flash error ramah di controller tidak terpicu via UI; pemblokiran level controller tercakup oleh test baru di AdminUserManagementTest.php (commit 0ee556d).",
    "PASS",
    "Maulana Ahmad Bukhori",
    "TC-ADM-003 | EV-41 / BUG-41 (Closed) — Bug report BUG-41; retest live 2026-12-10; fix commit https://github.com/Maulanahb/CUCI.IN/commit/0ee556d (User.php hasOperationalHistory L107, UserController destroy, index.blade.php Terkunci, 4 test baru AdminUserManagementTest); merge https://github.com/Maulanahb/CUCI.IN/commit/ce95970; Build ce95970 (develop); live https://portal-cuciin.web.id/admin/users. | app/Models/User.php (hasOperationalHistory), app/Http/Controllers/Admin/UserController.php (destroy), resources/views/admin/users/index.blade.php, tests/Feature/AdminUserManagementTest.php"
  ]
];
