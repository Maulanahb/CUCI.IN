<?php

namespace Tests\Feature;

use App\Enums\TransactionStatus;
use App\Models\Complaint;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use App\Services\ComplaintCodeGenerator;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionLookupTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test tamu/guest dapat membuka halaman pelacakan transaksi tanpa login.
     */
    public function test_guest_can_access_lookup_page(): void
    {
        $this->withoutVite();

        $response = $this->get(route('transactions.lookup'));

        $response->assertOk();
        $response->assertSee('Cek Status Cucian Anda');
        $response->assertSee('Masukkan Kode Transaksi');
        $response->assertSee('Cek Transaksi');
        $response->assertSee(route('home'));
        $response->assertSee('Beranda');
    }

    /**
     * Test tamu dapat mencari dan melihat rincian transaksi berdasarkan kode nota.
     */
    public function test_guest_can_search_and_find_transaction_details(): void
    {
        $this->withoutVite();

        $customer = Customer::create([
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
        ]);

        $service = Service::create([
            'name' => 'Cuci Kering',
            'price' => 7000,
            'estimated_duration' => 2,
            'is_active' => true,
        ]);

        $transaction = Transaction::create([
            'customer_id' => $customer->id,
            'transaction_code' => 'TRX-0001',
            'total_amount' => 21000,
            'status' => TransactionStatus::Diproses,
            'estimated_completed_at' => Carbon::create(2026, 10, 6, 15, 0),
        ]);

        TransactionDetail::create([
            'transaction_id' => $transaction->id,
            'service_id' => $service->id,
            'weight' => 3,
            'unit_price' => 7000,
            'subtotal' => 21000,
        ]);

        $staff = User::factory()->staff()->create();
        Payment::create([
            'transaction_id' => $transaction->id,
            'amount' => 10000,
            'payment_type' => 'DP',
            'method' => 'Transfer',
            'verification_status' => 'Terverifikasi',
            'paid_at' => now(),
            'created_by' => $staff->id,
        ]);

        $response = $this->get(route('transactions.lookup', ['code' => 'TRX-0001', 'phone_last_4' => '7890']));

        $response->assertOk();
        $response->assertSee('TRX-0001');
        $response->assertSee('B*** S***');
        $response->assertDontSee('Budi Santoso');
        $response->assertSee('Cuci Kering');
        $response->assertSee('3 kg');
        $response->assertSee('21.000');
        $response->assertSee('DP');
        $response->assertSee('Diproses');
        $response->assertSee('2026');

        $responseLowercase = $this->get(route('transactions.lookup', ['code' => 'trx-0001', 'phone_last_4' => '7890']));
        $responseLowercase->assertOk();
        $responseLowercase->assertSee('TRX-0001');
        $responseLowercase->assertSee('B*** S***');
    }

    /**
     * Test pesan notifikasi ketika kode transaksi yang dicari tidak ditemukan.
     */
    public function test_guest_sees_not_found_message_when_transaction_code_is_invalid(): void
    {
        $this->withoutVite();

        $response = $this->get(route('transactions.lookup', ['code' => 'TRX-INVALID-999', 'phone_last_4' => '0000']));

        $response->assertOk();
        $response->assertSee('Transaksi Tidak Ditemukan');
        $response->assertSee('TRX-INVALID-999');
    }

    /**
     * Test status pembayaran Lunas ditampilkan ketika pembayaran sudah penuh.
     */
    public function test_guest_sees_paid_full_status_when_transaction_is_lunas(): void
    {
        $this->withoutVite();

        $customer = Customer::create([
            'name' => 'Siti Aminah',
            'phone' => '08987654321',
        ]);

        $service = Service::create([
            'name' => 'Cuci + Setrika',
            'price' => 10000,
            'estimated_duration' => 2,
            'is_active' => true,
        ]);

        $transaction = Transaction::create([
            'customer_id' => $customer->id,
            'transaction_code' => 'TRX-0002',
            'total_amount' => 30000,
            'status' => TransactionStatus::Selesai,
        ]);

        TransactionDetail::create([
            'transaction_id' => $transaction->id,
            'service_id' => $service->id,
            'weight' => 3,
            'unit_price' => 10000,
            'subtotal' => 30000,
        ]);

        $staff = User::factory()->staff()->create();
        Payment::create([
            'transaction_id' => $transaction->id,
            'amount' => 30000,
            'payment_type' => 'Pembayaran Penuh',
            'method' => 'QRIS',
            'verification_status' => 'Terverifikasi',
            'paid_at' => now(),
            'created_by' => $staff->id,
        ]);

        $response = $this->get(route('transactions.lookup', ['code' => 'TRX-0002', 'phone_last_4' => '4321']));

        $response->assertOk();
        $response->assertSee('TRX-0002');
        $response->assertSee('S*** A***');
        $response->assertDontSee('Siti Aminah');
        $response->assertSee('Lunas');
        $response->assertSee('Selesai');
    }

    /**
     * Test halaman login memiliki tautan cepat menuju cek transaksi publik.
     */
    public function test_login_page_contains_link_to_transaction_lookup(): void
    {
        $this->withoutVite();

        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee(route('transactions.lookup'));
        $response->assertSee('Cek Transaksi');
    }

    /**
     * Test pelanggan terautentikasi melihat halaman pelacakan di dalam layout aplikasi bersidebar.
     */
    public function test_authenticated_customer_sees_lookup_page_inside_app_layout(): void
    {
        $this->withoutVite();

        $user = User::factory()->create(['role' => 'customer']);
        Customer::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->get(route('transactions.lookup'));

        $response->assertOk();
        $response->assertSee('Lacak Nota Fisik');
        $response->assertSee('sidebar');
    }

    /**
     * Test halaman pelacakan memuat tombol pemindai kamera QR Code dan modal scanner.
     */
    public function test_lookup_page_renders_camera_qr_scanner_button_and_modal(): void
    {
        $this->withoutVite();

        $response = $this->get(route('transactions.lookup'));

        $response->assertOk();
        $response->assertSee('id="btn-scan-qr"', false);
        $response->assertSee('Pindai QR');
        $response->assertSee('id="qr-scanner-modal"', false);
        $response->assertSee('id="qr-scanner-view"', false);
        $response->assertSee('id="qr-scanner-loading"', false);
        $response->assertSee('btn-switch-camera');
        $response->assertSee('openQrScannerModal');
        $response->assertSee('closeQrScannerModal');
    }

    /**
     * Test halaman pelacakan memuat kontainer riwayat pencarian cepat nota (LocalStorage chips).
     */
    public function test_lookup_page_renders_recent_searches_section(): void
    {
        $this->withoutVite();

        $response = $this->get(route('transactions.lookup'));

        $response->assertOk();
        $response->assertSee('id="recent-searches-box"', false);
        $response->assertSee('id="recent-searches-chips"', false);
        $response->assertSee('Pencarian Terakhir:');
        $response->assertSee('Hapus Riwayat');
    }

    /**
     * Test pembukaan URL langsung dari hasil pindai QR struk thermal otomatis menampilkan status transaksi.
     */
    public function test_direct_access_via_scanned_receipt_qr_url_loads_transaction_details(): void
    {
        $this->withoutVite();

        $customer = Customer::create([
            'name' => 'Gargarina Nanda',
            'phone' => '087711223344',
        ]);

        $service = Service::create([
            'name' => 'Cuci Kilat Express',
            'price' => 15000,
            'estimated_duration' => 6,
            'is_active' => true,
        ]);

        $transaction = Transaction::create([
            'customer_id' => $customer->id,
            'transaction_code' => 'TRK-20261102-SCANNED',
            'total_amount' => 45000,
            'status' => TransactionStatus::Diproses,
        ]);

        TransactionDetail::create([
            'transaction_id' => $transaction->id,
            'service_id' => $service->id,
            'weight' => 3.0,
            'unit_price' => 15000,
            'subtotal' => 45000,
        ]);

        $scannedUrl = $transaction->public_lookup_url;

        $response = $this->get($scannedUrl);

        $response->assertOk();
        $response->assertSee('TRK-20261102-SCANNED');
        $response->assertSee('G*** N***');
        $response->assertDontSee('Gargarina Nanda');
        $response->assertSee('Cuci Kilat Express');
        $response->assertSee('Diproses');
        $response->assertSee('45.000');
    }

    /**
     * Test halaman pelacakan publik bebas total dari karakter emoji kartun default (Strict Zero Emoji).
     */
    public function test_lookup_page_is_strictly_free_of_default_cartoon_emojis(): void
    {
        $this->withoutVite();

        $customer = Customer::create([
            'name' => 'Ahmad Kasir',
            'phone' => '089988776655',
        ]);

        $transaction = Transaction::create([
            'customer_id' => $customer->id,
            'transaction_code' => 'TRK-EMOJI-CHECK',
            'total_amount' => 20000,
            'status' => TransactionStatus::Diterima,
        ]);

        $response = $this->get($transaction->public_lookup_url);

        $response->assertOk();
        $content = $response->getContent();

        $emojiPattern = '/[\x{1F600}-\x{1F64F}\x{1F300}-\x{1F5FF}\x{1F680}-\x{1F6FF}\x{1F700}-\x{1F77F}\x{1F780}-\x{1F7FF}\x{1F800}-\x{1F8FF}\x{1F900}-\x{1F9FF}\x{1FA00}-\x{1FA6F}\x{1FA70}-\x{1FAFF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}]/u';

        $this->assertDoesNotMatchRegularExpression(
            $emojiPattern,
            $content,
            'Halaman pelacakan status transaksi tidak boleh memuat karakter emoji kartun default.'
        );
    }

    /**
     * Test halaman cetak struk thermal kasir memuat QR Code SVG tajam yang mengarah ke endpoint lookup publik.
     */
    public function test_thermal_receipt_print_view_renders_qr_code_svg_pointing_to_lookup_url(): void
    {
        $staff = User::factory()->staff()->create();
        $customer = Customer::create([
            'name' => 'Maulana Kasir',
            'phone' => '081234567890',
        ]);

        $service = Service::create([
            'name' => 'Cuci Kering Regular',
            'price' => 7000,
            'estimated_duration' => 24,
            'is_active' => true,
        ]);

        $transaction = Transaction::create([
            'customer_id' => $customer->id,
            'created_by' => $staff->id,
            'transaction_code' => 'TRK-20261102-QR01',
            'total_amount' => 35000,
            'status' => TransactionStatus::Diproses,
            'estimated_completed_at' => now()->addDay(),
        ]);

        TransactionDetail::create([
            'transaction_id' => $transaction->id,
            'service_id' => $service->id,
            'weight' => 5.0,
            'unit_price' => 7000,
            'subtotal' => 35000,
        ]);

        $expectedUrl = route('transactions.lookup', ['code' => $transaction->transaction_code]);

        $response = $this->actingAs($staff)
            ->get(route('staff.transactions.print', $transaction));

        $response->assertOk();
        $response->assertSee('<svg', false);
        $response->assertSee('shape-rendering="crispEdges"', false);
        $response->assertSee('Pindai QR Lacak Status');
        $response->assertSee(route('transactions.lookup'));
    }

    /**
     * Test halaman cetak struk thermal kasir memuat tombol WhatsApp jika nomor telepon pelanggan tersedia.
     */
    public function test_thermal_receipt_print_view_renders_whatsapp_share_button_when_phone_available(): void
    {
        $staff = User::factory()->staff()->create();
        $customer = Customer::create([
            'name' => 'Nora Widyonarko',
            'phone' => '081298765432',
        ]);

        $transaction = Transaction::create([
            'customer_id' => $customer->id,
            'created_by' => $staff->id,
            'transaction_code' => 'TRK-20261102-WA-PRINT',
            'total_amount' => 25000,
            'status' => TransactionStatus::Diproses,
        ]);

        $response = $this->actingAs($staff)
            ->get(route('staff.transactions.print', $transaction));

        $response->assertOk();
        $response->assertSee('Kirim WhatsApp');
        $response->assertSee('wa.me/6281298765432', false);
    }

    /**
     * Test accessor whatsapp_share_url pada model Transaction menghasilkan tautan wa.me valid dengan normalisasi nomor dan tanpa emoji.
     */
    public function test_transaction_whatsapp_share_url_normalizes_phone_and_contains_tracking_link(): void
    {
        $customer = Customer::create([
            'name' => 'Budi Santoso',
            'phone' => '+62 (812) 3456-7890',
        ]);

        $transaction = Transaction::create([
            'customer_id' => $customer->id,
            'transaction_code' => 'TRK-20261102-WATEST',
            'total_amount' => 50000,
            'status' => TransactionStatus::Diproses,
        ]);

        $url = $transaction->whatsapp_share_url;

        $this->assertNotNull($url);
        $this->assertStringStartsWith('https://wa.me/6281234567890', $url);

        $parsed = parse_url($url);
        parse_str($parsed['query'] ?? '', $query);
        $message = $query['text'] ?? '';

        $expectedLookupUrl = $transaction->public_lookup_url;
        $this->assertStringContainsString($expectedLookupUrl, $message);
        $this->assertStringContainsString('TRK-20261102-WATEST', $message);
        $this->assertStringContainsString('Budi Santoso', $message);

        // Strict zero cartoon emoji check on WhatsApp URL & message
        $emojiPattern = '/[\x{1F600}-\x{1F64F}\x{1F300}-\x{1F5FF}\x{1F680}-\x{1F6FF}\x{1F700}-\x{1F77F}\x{1F780}-\x{1F7FF}\x{1F800}-\x{1F8FF}\x{1F900}-\x{1F9FF}\x{1FA00}-\x{1FA6F}\x{1FA70}-\x{1FAFF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}]/u';
        $this->assertDoesNotMatchRegularExpression($emojiPattern, $url);
        $this->assertDoesNotMatchRegularExpression($emojiPattern, $message);

        // Edge case: test phone with +620 prefix normalization
        $customer->update(['phone' => '+62081234567890']);
        $transaction->refresh();
        $this->assertStringStartsWith('https://wa.me/6281234567890', $transaction->whatsapp_share_url);
    }

    /**
     * Test halaman detail transaksi kasir (staff.transactions.show) menampilkan tombol aksi WhatsApp.
     */
    public function test_cashier_transaction_show_page_displays_whatsapp_share_action(): void
    {
        $this->withoutVite();

        $staff = User::factory()->staff()->create();
        $customer = Customer::create([
            'name' => 'Dewi Sartika',
            'phone' => '087812345678',
        ]);

        $transaction = Transaction::create([
            'customer_id' => $customer->id,
            'created_by' => $staff->id,
            'transaction_code' => 'TRK-20261102-SHOW-WA',
            'total_amount' => 30000,
            'status' => TransactionStatus::Diproses,
        ]);

        $response = $this->actingAs($staff)
            ->get(route('staff.transactions.show', $transaction));

        $response->assertOk();
        $response->assertSee('wa.me/6287812345678', false);
        $response->assertSee('Kirim WhatsApp');
    }

    /**
     * Test BUG-27 (TC-LKP-002): Tombol "Tanya Kasir" di /lookup mengarah ke nomor WhatsApp outlet terkonfigurasi.
     */
    public function test_lookup_tanya_kasir_button_uses_configured_outlet_whatsapp_number(): void
    {
        $this->withoutVite();

        $customer = Customer::create([
            'name' => 'Rina Kartika',
            'phone' => '081234567890',
        ]);

        $transaction = Transaction::create([
            'customer_id' => $customer->id,
            'transaction_code' => 'TRX-20261130-WA01',
            'total_amount' => 25000,
            'status' => TransactionStatus::Diproses,
        ]);

        // Default config(app.outlet_whatsapp) = 6282140800577
        $response = $this->get($transaction->public_lookup_url);

        $response->assertOk();
        $response->assertSee('Tanya Kasir');
        $response->assertSee('https://wa.me/6282140800577?text=', false);
        $response->assertSee(rawurlencode('TRX-20261130-WA01'), false);

        // Normalisasi format +62 821-4080-0577 atau 0821... menjadi 6282140800577
        config(['app.outlet_whatsapp' => '+62 821-4080-0577']);
        $formattedResponse = $this->get($transaction->public_lookup_url);
        $formattedResponse->assertOk();
        $formattedResponse->assertSee('https://wa.me/6282140800577?text=', false);

        config(['app.outlet_whatsapp' => '082140800577']);
        $localPrefixResponse = $this->get($transaction->public_lookup_url);
        $localPrefixResponse->assertOk();
        $localPrefixResponse->assertSee('https://wa.me/6282140800577?text=', false);
    }

    /**
     * Test BUG-18: Tombol "Ajukan Pengaduan" di /lookup hanya muncul bagi customer pemilik nota berprofil lengkap.
     */
    public function test_lookup_complaint_button_visible_only_for_owning_customer_with_profile(): void
    {
        $this->withoutVite();

        $ownerUser = User::factory()->customer()->create();
        $ownerCustomer = Customer::factory()->create(['user_id' => $ownerUser->id]);

        $otherUser = User::factory()->customer()->create();
        Customer::factory()->create(['user_id' => $otherUser->id]);

        $transaction = Transaction::create([
            'customer_id' => $ownerCustomer->id,
            'transaction_code' => 'TRX-20261202-CMP1',
            'total_amount' => 30000,
            'status' => TransactionStatus::Diproses,
        ]);

        $expectedComplaintUrl = route('customer.complaints.create', ['transaction_code' => $transaction->transaction_code]);

        $ownerResponse = $this->actingAs($ownerUser)
            ->get(route('transactions.lookup', ['code' => $transaction->transaction_code]));

        $ownerResponse->assertOk();
        $ownerResponse->assertSee($expectedComplaintUrl, false);
        $ownerResponse->assertSee('Ajukan Pengaduan');

        $otherResponse = $this->actingAs($otherUser)
            ->get(route('transactions.lookup', ['code' => $transaction->transaction_code]));

        $otherResponse->assertOk();
        $otherResponse->assertDontSee($expectedComplaintUrl, false);
        $otherResponse->assertDontSee('Ajukan Pengaduan');
    }

    /**
     * Test BUG-18: Guest, customer tanpa profil, staff, dan admin tidak mendapat tautan langsung ke route pengaduan (anti-403).
     */
    public function test_lookup_hides_direct_complaint_route_for_guest_incomplete_customer_staff_and_admin(): void
    {
        $this->withoutVite();

        $ownerUser = User::factory()->customer()->create();
        $ownerCustomer = Customer::factory()->create(['user_id' => $ownerUser->id]);

        $transaction = Transaction::create([
            'customer_id' => $ownerCustomer->id,
            'transaction_code' => 'TRX-20261202-CMP2',
            'total_amount' => 45000,
            'status' => TransactionStatus::Selesai,
        ]);

        $directComplaintUrl = route('customer.complaints.create', ['transaction_code' => $transaction->transaction_code]);

        // 1. Guest diarahkan masuk terlebih dahulu alih-alih klik langsung rute customer.complaints.create
        $guestResponse = $this->get($transaction->public_lookup_url);
        $guestResponse->assertOk();
        $guestResponse->assertDontSee($directComplaintUrl, false);
        $guestResponse->assertDontSee('>Ajukan Pengaduan<', false);
        $guestResponse->assertSee('Masuk untuk Ajukan Pengaduan');
        $guestResponse->assertSee(route('login'), false);

        // 2. Customer tanpa profil (mis. Google OAuth baru) diarahkan melengkapi profil alih-alih 403
        $incompleteCustomerUser = User::factory()->customer()->create();
        $incompleteResponse = $this->actingAs($incompleteCustomerUser)
            ->get($transaction->public_lookup_url);
        $incompleteResponse->assertOk();
        $incompleteResponse->assertDontSee($directComplaintUrl, false);
        $incompleteResponse->assertSee('Lengkapi Profil untuk Pengaduan');
        $incompleteResponse->assertSee(route('auth.google.complete-profile'), false);

        // 3. Staff dan Admin tidak menampilkan tombol pengaduan maupun ajakan login
        foreach ([User::factory()->staff()->create(), User::factory()->admin()->create()] as $internalUser) {
            $internalResponse = $this->actingAs($internalUser)
                ->get(route('transactions.lookup', ['code' => $transaction->transaction_code]));

            $internalResponse->assertOk();
            $internalResponse->assertDontSee($directComplaintUrl, false);
            $internalResponse->assertDontSee('Ajukan Pengaduan');
            $internalResponse->assertDontSee('Lengkapi Profil untuk Pengaduan');
        }
    }

    /**
     * Test BUG-18: Nota berstatus Dibatalkan menyembunyikan seluruh opsi pengaduan di /lookup.
     */
    public function test_lookup_hides_all_complaint_actions_when_transaction_is_canceled(): void
    {
        $this->withoutVite();

        $ownerUser = User::factory()->customer()->create();
        $ownerCustomer = Customer::factory()->create(['user_id' => $ownerUser->id]);
        $incompleteUser = User::factory()->customer()->create();

        $canceledTransaction = Transaction::create([
            'customer_id' => $ownerCustomer->id,
            'transaction_code' => 'TRX-20261202-CMP3',
            'total_amount' => 20000,
            'status' => TransactionStatus::Dibatalkan,
        ]);

        foreach ([null, $ownerUser, $incompleteUser] as $actor) {
            $request = $actor ? $this->actingAs($actor) : $this;
            $response = $request->get($canceledTransaction->public_lookup_url);

            $response->assertOk();
            $response->assertDontSee('Ajukan Pengaduan');
            $response->assertDontSee('Lengkapi Profil untuk Pengaduan');
        }
    }

    /**
     * Test BUG-39 (TC-PAY-008): Alasan penolakan bukti bayar ditampilkan pada halaman pelacakan /lookup yang sudah terverifikasi.
     */
    public function test_lookup_displays_latest_rejection_reason_when_payment_proof_was_rejected(): void
    {
        $this->withoutVite();

        $staff = User::factory()->staff()->create();
        $customer = Customer::factory()->create(['phone' => '081234567890']);
        $transaction = Transaction::factory()->create([
            'customer_id' => $customer->id,
            'created_by' => $staff->id,
            'transaction_code' => 'TRX-20261210-REJ1',
            'total_amount' => 40000,
            'status' => TransactionStatus::Diterima,
        ]);

        Payment::factory()->rejected('QRIS')->create([
            'transaction_id' => $transaction->id,
            'created_by' => $staff->id,
            'amount' => 40000,
            'verification_notes' => 'Nominal transfer buram dan tidak terbaca.',
        ]);

        $tokenResponse = $this->get($transaction->public_lookup_url);
        $tokenResponse->assertOk();
        $tokenResponse->assertSee('Bukti Pembayaran Sebelumnya Ditolak');
        $tokenResponse->assertSee('Nominal transfer buram dan tidak terbaca.');
        $tokenResponse->assertDontSee('Belum ada pembayaran tercatat.');

        $codeResponse = $this->get(route('transactions.lookup', [
            'code' => $transaction->transaction_code,
            'phone_last_4' => '7890',
        ]));
        $codeResponse->assertOk();
        $codeResponse->assertSee('Bukti Pembayaran Sebelumnya Ditolak');
        $codeResponse->assertSee('Nominal transfer buram dan tidak terbaca.');
    }

    /**
     * Test BUG-39: Alert penolakan tidak ditampilkan bila pelanggan sudah mengirim bukti baru yang menunggu verifikasi.
     */
    public function test_lookup_hides_rejection_banner_when_newer_pending_proof_exists(): void
    {
        $this->withoutVite();

        $staff = User::factory()->staff()->create();
        $customer = Customer::factory()->create(['phone' => '081234567890']);
        $transaction = Transaction::factory()->create([
            'customer_id' => $customer->id,
            'created_by' => $staff->id,
            'transaction_code' => 'TRX-20261210-REJ2',
            'total_amount' => 40000,
            'status' => TransactionStatus::Diterima,
        ]);

        Payment::factory()->rejected('Transfer')->create([
            'transaction_id' => $transaction->id,
            'created_by' => $staff->id,
            'amount' => 40000,
            'verification_notes' => 'Foto bukti lama buram.',
        ]);

        Payment::factory()->pendingProof('Transfer')->create([
            'transaction_id' => $transaction->id,
            'created_by' => $staff->id,
            'amount' => 40000,
        ]);

        $response = $this->get($transaction->public_lookup_url);

        $response->assertOk();
        $response->assertSee('Bukti Pembayaran Sedang Diverifikasi');
        $response->assertDontSee('Bukti Pembayaran Sebelumnya Ditolak');
        $response->assertDontSee('Foto bukti lama buram.');
    }

    /**
     * Test BUG-39: Alert penolakan tidak ditampilkan bila nota sudah lunas (termasuk bukti lama yang ditutup otomatis).
     */
    public function test_lookup_hides_rejection_banner_when_transaction_is_already_paid(): void
    {
        $this->withoutVite();

        $staff = User::factory()->staff()->create();
        $customer = Customer::factory()->create(['phone' => '081234567890']);
        $transaction = Transaction::factory()->create([
            'customer_id' => $customer->id,
            'created_by' => $staff->id,
            'transaction_code' => 'TRX-20261210-REJ3',
            'total_amount' => 25000,
            'status' => TransactionStatus::Diterima,
        ]);

        Payment::factory()->rejected('Transfer')->create([
            'transaction_id' => $transaction->id,
            'created_by' => $staff->id,
            'amount' => 25000,
            'verification_notes' => 'Ditutup otomatis karena nota telah dilunasi melalui pembayaran lain.',
        ]);

        Payment::factory()->create([
            'transaction_id' => $transaction->id,
            'created_by' => $staff->id,
            'amount' => 25000,
            'method' => 'Tunai',
            'verification_status' => 'Tidak Diperlukan',
        ]);

        $response = $this->get($transaction->public_lookup_url);

        $response->assertOk();
        $response->assertSee('Tagihan telah lunas.');
        $response->assertDontSee('Bukti Pembayaran Sebelumnya Ditolak');
        $response->assertDontSee('Ditutup otomatis karena nota telah dilunasi melalui pembayaran lain.');
    }

    public function test_lookup_displays_menunggu_verifikasi_badge_when_unpaid_transaction_has_pending_proof(): void
    {
        $transaction = $this->transactionWithPendingProof(0);
        $this->get($transaction->public_lookup_url)->assertOk()
            ->assertSeeText('Menunggu Verifikasi')->assertDontSeeText('Belum Bayar')
            ->assertDontSeeText('Belum ada pembayaran tercatat');
        $this->assertSame('Belum Bayar', $transaction->fresh()->payment_status);
    }

    public function test_lookup_keeps_dp_badge_when_dp_transaction_has_pending_settlement_proof(): void
    {
        $this->get($this->transactionWithPendingProof(10000)->public_lookup_url)
            ->assertOk()->assertSeeText('Uang Muka (DP)')->assertSeeText('Bukti Pembayaran Sedang Diverifikasi')
            ->assertDontSeeText('Menunggu Verifikasi');
    }

    /**
     * Test 1 TRX = 1 CMP: Jika nota sudah memiliki pengaduan (termasuk Selesai), /lookup menampilkan "Lihat Pengaduan" untuk pemilik nota.
     */
    public function test_lookup_shows_view_complaint_button_instead_of_create_when_transaction_already_has_complaint(): void
    {
        $this->withoutVite();

        $staff = User::factory()->staff()->create();
        $ownerUser = User::factory()->customer()->create();
        $ownerCustomer = Customer::factory()->create(['user_id' => $ownerUser->id]);
        $otherUser = User::factory()->customer()->create();
        Customer::factory()->create(['user_id' => $otherUser->id]);

        $transaction = Transaction::factory()->create([
            'customer_id' => $ownerCustomer->id,
            'created_by' => $staff->id,
            'transaction_code' => 'TRX-20261214-ONE2',
            'status' => TransactionStatus::Selesai,
        ]);

        $complaint = Complaint::create([
            'complaint_code' => ComplaintCodeGenerator::generate(),
            'transaction_id' => $transaction->id,
            'subject' => 'Komplain sudah selesai ditangani',
            'description' => 'Keluhan sebelumnya sudah dituntaskan oleh petugas outlet.',
            'status' => 'Selesai',
            'response' => 'Sudah diselesaikan.',
            'handled_by' => $staff->id,
            'handled_at' => now(),
            'deadline_at' => now()->addDays(2),
        ]);

        $createUrl = route('customer.complaints.create', ['transaction_code' => $transaction->transaction_code]);
        $showUrl = route('customer.complaints.show', $complaint);

        $ownerResponse = $this->actingAs($ownerUser)->get($transaction->public_lookup_url);
        $ownerResponse->assertOk();
        $ownerResponse->assertDontSee($createUrl, false);
        $ownerResponse->assertDontSee('>Ajukan Pengaduan<', false);
        $ownerResponse->assertSee('Lihat Pengaduan');
        $ownerResponse->assertSee($showUrl, false);

        // Pelanggan lain maupun guest tidak boleh melihat link detail komplain milik pemilik nota (anti-IDOR)
        $otherResponse = $this->actingAs($otherUser)->get($transaction->public_lookup_url);
        $otherResponse->assertOk();
        $otherResponse->assertDontSee($showUrl, false);
        $otherResponse->assertDontSee('Lihat Pengaduan');

        $guestResponse = $this->get($transaction->public_lookup_url);
        $guestResponse->assertOk();
        $guestResponse->assertDontSee($showUrl, false);
        $guestResponse->assertDontSee('Lihat Pengaduan');
    }

    private function transactionWithPendingProof(int $paid): Transaction
    {
        $transaction = Transaction::factory()->create([
            'created_by' => User::factory()->staff()->create()->id,
            'customer_id' => Customer::factory()->create()->id,
            'total_amount' => 40000,
        ]);
        $data = ['transaction_id' => $transaction->id, 'created_by' => $transaction->created_by];
        if ($paid > 0) {
            Payment::factory()->verified()->create($data + ['amount' => $paid]);
        }
        Payment::factory()->pendingProof()->create($data + ['amount' => 40000 - $paid]);

        return $transaction;
    }
}
