<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerTransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_accessing_transactions(): void
    {
        $response = $this->get(route('customer.transactions.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_customer_can_access_riwayat_transaksi_page(): void
    {
        $this->withoutVite();

        $customer = Customer::factory()->withAccount()->create(['name' => 'Rina Wulandari']);
        /** @var User $user */
        $user = $customer->user;

        $response = $this->actingAs($user)->get(route('customer.transactions.index'));

        $response->assertOk();
        $response->assertSee('Riwayat Transaksi');
        $response->assertSee('Belum Ada Transaksi');
    }

    public function test_sidebar_displays_riwayat_transaksi_for_customer(): void
    {
        $this->withoutVite();

        $customer = Customer::factory()->withAccount()->create();
        /** @var User $user */
        $user = $customer->user;

        $response = $this->actingAs($user)->get(route('customer.dashboard'));

        $response->assertOk();
        $response->assertSee('Riwayat Transaksi');
        $response->assertSee(route('customer.transactions.index'));
    }

    public function test_customer_sees_their_transactions_and_details(): void
    {
        $this->withoutVite();

        $staff = User::factory()->staff()->create();
        $customer = Customer::factory()->withAccount()->create(['name' => 'Rina Wulandari']);
        /** @var User $user */
        $user = $customer->user;

        $service = Service::create([
            'name' => 'Cuci Setrika Reguler',
            'price' => 10000,
            'estimated_duration' => 48,
            'description' => 'Layanan cuci dan setrika reguler',
            'is_active' => true,
        ]);

        $trx = Transaction::create([
            'customer_id' => $customer->id,
            'transaction_code' => 'TRX-2026-001',
            'total_amount' => 50000,
            'status' => 'Diproses',
            'estimated_completed_at' => now()->addDays(2),
        ]);

        TransactionDetail::create([
            'transaction_id' => $trx->id,
            'service_id' => $service->id,
            'weight' => 5.0,
            'unit_price' => 10000,
            'subtotal' => 50000,
        ]);

        Payment::create([
            'transaction_id' => $trx->id,
            'amount' => 25000,
            'payment_type' => 'DP',
            'method' => 'QRIS',
            'verification_status' => 'Terverifikasi',
            'paid_at' => now(),
            'created_by' => $staff->id,
        ]);

        $response = $this->actingAs($user)->get(route('customer.transactions.index'));

        $response->assertOk();
        $response->assertSee('TRX-2026-001');
        $response->assertSee('Cuci Setrika Reguler');
        $response->assertSee('Diproses');
        $response->assertSee('Rp 50.000');
        $response->assertSee('Rp 25.000');
        $response->assertSee('DP Kasir');
        $response->assertSee('Belum Lunas');
    }

    public function test_customer_can_open_and_close_transaction_detail_modal(): void
    {
        $this->withoutVite();

        $staff = User::factory()->staff()->create();
        $customer = Customer::factory()->withAccount()->create(['name' => 'Budi Santoso']);
        /** @var User $user */
        $user = $customer->user;

        $service = Service::create([
            'name' => 'Cuci Komplit Reguler',
            'price' => 8000,
            'estimated_duration' => 3,
            'description' => 'Cuci + Kering + Setrika Rapi',
            'is_active' => true,
        ]);

        $trx = Transaction::create([
            'customer_id' => $customer->id,
            'transaction_code' => 'TRK-20261025-046',
            'total_amount' => 52000,
            'status' => 'Diproses',
            'estimated_completed_at' => now()->addDays(3),
        ]);

        TransactionDetail::create([
            'transaction_id' => $trx->id,
            'service_id' => $service->id,
            'weight' => 6.5,
            'unit_price' => 8000,
            'subtotal' => 52000,
        ]);

        Payment::create([
            'transaction_id' => $trx->id,
            'amount' => 52000,
            'payment_type' => 'Pelunasan',
            'method' => 'Transfer',
            'verification_status' => 'Terverifikasi',
            'paid_at' => now(),
            'created_by' => $staff->id,
        ]);

        // 1. Tanpa query param selected: Modal tidak terbuka, tabel tampil bersih
        $responseTable = $this->actingAs($user)->get(route('customer.transactions.index'));
        $responseTable->assertOk();
        $responseTable->assertSee('TRK-20261025-046');
        $responseTable->assertDontSee('Tutup detail (Esc)');

        // 2. Dengan query param selected: Modal terbuka di tengah layar sesuai database
        $responseModal = $this->actingAs($user)->get(route('customer.transactions.index', ['selected' => 'TRK-20261025-046']));
        $responseModal->assertOk();
        $responseModal->assertSee('TRK-20261025-046');
        $responseModal->assertSee('Detail Transaksi');
        $responseModal->assertSee('Tanggal Masuk');
        $responseModal->assertSee('Status Cucian');
        $responseModal->assertSee('Estimasi Selesai');
        $responseModal->assertSee('Status Pembayaran');
        $responseModal->assertSee('Lunas');
        $responseModal->assertSee('Rincian Layanan');
        $responseModal->assertSee('Cuci Komplit Reguler');
        $responseModal->assertSee('Cuci + Kering + Setrika Rapi');
        $responseModal->assertSee('6,50 kg');
        $responseModal->assertSee('Total Tagihan:');
        $responseModal->assertSee('Rp 52.000');
        $responseModal->assertSee('Tutup detail (Esc)');
    }

    public function test_customer_dashboard_displays_active_cucian_tracker_and_stats(): void
    {
        $this->withoutVite();

        $staff = User::factory()->staff()->create();
        $customer = Customer::factory()->withAccount()->create(['name' => 'Dewi Sartika']);
        /** @var User $user */
        $user = $customer->user;

        $service = Service::create([
            'name' => 'Cuci Kilat 1 Hari',
            'price' => 15000,
            'estimated_duration' => 24,
            'description' => 'Cuci kilat express',
            'is_active' => true,
        ]);

        $activeTrx = Transaction::create([
            'customer_id' => $customer->id,
            'transaction_code' => 'TRK-20261025-099',
            'total_amount' => 45000,
            'status' => 'Diproses',
            'estimated_completed_at' => now()->addDay(),
        ]);

        TransactionDetail::create([
            'transaction_id' => $activeTrx->id,
            'service_id' => $service->id,
            'weight' => 3.0,
            'unit_price' => 15000,
            'subtotal' => 45000,
        ]);

        Payment::create([
            'transaction_id' => $activeTrx->id,
            'amount' => 20000,
            'payment_type' => 'DP',
            'method' => 'Tunai',
            'verification_status' => 'Tidak Diperlukan',
            'paid_at' => now(),
            'created_by' => $staff->id,
        ]);

        $response = $this->actingAs($user)->get(route('customer.dashboard'));

        $response->assertOk();
        $response->assertSee('Cucian Sedang Berjalan');
        $response->assertSee('TRK-20261025-099');
        $response->assertSee('Sedang Dicuci / Disetrika');
        $response->assertSee('Cuci Kilat 1 Hari (3,00 kg)');
        $response->assertSee('Diterima');
        $response->assertSee('Diproses');
        $response->assertSee('Selesai');
        $response->assertSee('Sisa: Rp 25.000');
        $response->assertSee('Riwayat Pesanan Terbaru');
    }

    public function test_customer_dashboard_displays_empty_state_when_no_active_cucian(): void
    {
        $this->withoutVite();

        $customer = Customer::factory()->withAccount()->create(['name' => 'Ahmad Yani']);
        /** @var User $user */
        $user = $customer->user;

        $response = $this->actingAs($user)->get(route('customer.dashboard'));

        $response->assertOk();
        $response->assertSee('Tidak Ada Cucian Aktif');
        $response->assertSee('0');
        $response->assertSee('Nota Aktif');
    }

    public function test_transaction_policy_authorizes_owner_and_forbids_other_customer(): void
    {
        $customerA = Customer::factory()->withAccount()->create(['name' => 'Customer A']);
        /** @var User $userA */
        $userA = $customerA->user;

        $customerB = Customer::factory()->withAccount()->create(['name' => 'Customer B']);
        /** @var User $userB */
        $userB = $customerB->user;

        $staff = User::factory()->create(['role' => 'staff']);

        $transactionA = Transaction::create([
            'customer_id' => $customerA->id,
            'transaction_code' => 'TRX-TEST-A-001',
            'total_amount' => 50000,
            'status' => 'Diproses',
        ]);

        // Customer A (pemilik) diotorisasi melihat transaksinya
        $this->assertTrue($userA->can('view', $transactionA));

        // Customer B (bukan pemilik) dilarang melihat transaksi A (Anti-IDOR)
        $this->assertFalse($userB->can('view', $transactionA));

        // Staf berhak melihat transaksi operasional
        $this->assertTrue($staff->can('view', $transactionA));
    }

    public function test_customer_dashboard_and_transactions_preserve_two_decimal_weights_without_rounding(): void
    {
        $this->withoutVite();

        $user = User::factory()->customer()->create([
            'google_id' => 'google-oauth-weight-test',
        ]);
        $customer = Customer::factory()->create([
            'user_id' => $user->id,
            'name' => 'Ayin Finance',
        ]);

        $express = Service::create([
            'name' => 'Cuci Express',
            'price' => 15000,
            'estimated_duration' => 24,
            'is_active' => true,
        ]);

        $kering = Service::create([
            'name' => 'Cuci Kering',
            'price' => 7000,
            'estimated_duration' => 48,
            'is_active' => true,
        ]);

        $trxExpress = Transaction::create([
            'customer_id' => $customer->id,
            'transaction_code' => 'TRX-0028',
            'total_amount' => 29850,
            'status' => 'Diproses',
        ]);
        TransactionDetail::create([
            'transaction_id' => $trxExpress->id,
            'service_id' => $express->id,
            'weight' => 1.99,
            'unit_price' => 15000,
            'subtotal' => 29850,
        ]);

        $trxKering = Transaction::create([
            'customer_id' => $customer->id,
            'transaction_code' => 'TRX-0027',
            'total_amount' => 17430,
            'status' => 'Diterima',
        ]);
        TransactionDetail::create([
            'transaction_id' => $trxKering->id,
            'service_id' => $kering->id,
            'weight' => 2.49,
            'unit_price' => 7000,
            'subtotal' => 17430,
        ]);

        // 1. Dashboard customer menampilkan 1,99 kg & 2,49 kg tanpa pembulatan ke atas
        // serta memakai CSS Grid subgrid agar kolom nominal & badge status sejajar vertikal
        $dashboardResponse = $this->actingAs($user)->get(route('customer.dashboard'));
        $dashboardResponse->assertOk()
            ->assertSee('Menampilkan hingga 5 transaksi laundry terakhir Anda di CUCI.IN.')
            ->assertSee('sm:grid-cols-[minmax(0,1fr)_auto_auto_auto]', false)
            ->assertSee('sm:grid-cols-subgrid', false)
            ->assertSee('Cuci Express (1,99 kg)')
            ->assertSee('Cuci Kering (2,49 kg)')
            ->assertDontSee('2.0 kg')
            ->assertDontSee('2,0 kg')
            ->assertDontSee('2.5 kg')
            ->assertDontSee('2,5 kg');

        // 2. Riwayat transaksi & detail sheet menampilkan 1,99 kg & 2,49 kg tanpa pembulatan ke atas
        $indexResponse = $this->actingAs($user)->get(route('customer.transactions.index', ['selected' => 'TRX-0028']));
        $indexResponse->assertOk()
            ->assertSee('1,99 kg')
            ->assertSee('2,49 kg')
            ->assertDontSee('Berat 2.0 kg')
            ->assertDontSee('Berat 2.5 kg')
            ->assertDontSee('2,0 kg')
            ->assertDontSee('2,5 kg');
    }

    public function test_customer_dashboard_paginates_active_orders_and_prioritizes_ready_for_pickup_status(): void
    {
        $this->withoutVite();

        $customer = Customer::factory()->withAccount()->create([
            'name' => 'Rina Wulandari',
        ]);
        /** @var User $user */
        $user = $customer->user;

        $service = Service::create([
            'name' => 'Cuci Kering',
            'price' => 7000,
            'estimated_duration' => 48,
            'is_active' => true,
        ]);

        // Buat 5 transaksi aktif dengan urutan ID menaik: Diterima, Diproses, Selesai, Diproses, Diterima
        // Plus 1 transaksi Diambil (non-aktif) yang tidak boleh masuk daftar Cucian Sedang Berjalan
        $fixtures = [
            ['code' => 'TRX-ACT-01', 'status' => 'Diterima', 'amount' => 14000],
            ['code' => 'TRX-ACT-02', 'status' => 'Diproses', 'amount' => 21000],
            ['code' => 'TRX-ACT-03', 'status' => 'Selesai', 'amount' => 28000],
            ['code' => 'TRX-ACT-04', 'status' => 'Diproses', 'amount' => 35000],
            ['code' => 'TRX-ACT-05', 'status' => 'Diterima', 'amount' => 42000],
            ['code' => 'TRX-DONE-06', 'status' => 'Diambil', 'amount' => 10000],
        ];

        foreach ($fixtures as $fixture) {
            $trx = Transaction::create([
                'customer_id' => $customer->id,
                'transaction_code' => $fixture['code'],
                'total_amount' => $fixture['amount'],
                'status' => $fixture['status'],
            ]);

            TransactionDetail::create([
                'transaction_id' => $trx->id,
                'service_id' => $service->id,
                'weight' => 2.00,
                'unit_price' => 7000,
                'subtotal' => $fixture['amount'],
            ]);
        }

        // Halaman 1: menampilkan 3 kartu prioritas (Selesai -> Diproses terbaru -> Diproses lama),
        // badge tetap menunjukkan total 5 Aktif, dan link active_page=2#cucian-aktif tersedia
        $page1 = $this->actingAs($user)->get(route('customer.dashboard'));
        $page1->assertOk()
            ->assertSee('5 Aktif')
            ->assertSee('active_page=2#cucian-aktif', false)
            ->assertViewHas('stats', fn (array $stats): bool => $stats['active_count'] === 5 && $stats['total_count'] === 6)
            ->assertViewHas('activeTransactions', function ($paginator): bool {
                $codes = $paginator->getCollection()->pluck('transaction_code')->all();

                return $paginator->count() === 3
                    && $paginator->total() === 5
                    && $codes === ['TRX-ACT-03', 'TRX-ACT-04', 'TRX-ACT-02'];
            });

        // Halaman 2: menampilkan sisa 2 kartu Diterima (terbaru ke terlama), total badge tetap 5 Aktif
        $page2 = $this->actingAs($user)->get(route('customer.dashboard', ['active_page' => 2]));
        $page2->assertOk()
            ->assertSee('5 Aktif')
            ->assertViewHas('activeTransactions', function ($paginator): bool {
                $codes = $paginator->getCollection()->pluck('transaction_code')->all();

                return $paginator->count() === 2
                    && $paginator->total() === 5
                    && $codes === ['TRX-ACT-05', 'TRX-ACT-01'];
            });
    }

    public function test_customer_dashboard_opens_detail_sheet_in_place_without_leaving_dashboard(): void
    {
        $this->withoutVite();

        $customer = Customer::factory()->withAccount()->create([
            'name' => 'Rina Wulandari',
        ]);
        /** @var User $user */
        $user = $customer->user;

        $service = Service::create([
            'name' => 'Cuci Kering',
            'price' => 7000,
            'estimated_duration' => 48,
            'is_active' => true,
        ]);

        foreach (['TRX-DASH-01', 'TRX-DASH-02', 'TRX-DASH-03', 'TRX-DASH-04'] as $code) {
            $trx = Transaction::create([
                'customer_id' => $customer->id,
                'transaction_code' => $code,
                'total_amount' => 21000,
                'status' => 'Diproses',
            ]);

            TransactionDetail::create([
                'transaction_id' => $trx->id,
                'service_id' => $service->id,
                'weight' => 3.00,
                'unit_price' => 7000,
                'subtotal' => 21000,
            ]);
        }

        // Halaman 2 Beranda menautkan Rincian Nota / Detail ke Beranda sendiri dengan menjaga active_page=2
        $page2 = $this->actingAs($user)->get(route('customer.dashboard', ['active_page' => 2]));
        $page2->assertOk()
            ->assertDontSee('Detail Transaksi')
            ->assertSee(route('customer.dashboard', ['active_page' => 2, 'selected' => 'TRX-DASH-01']));

        // Membuka ?selected=TRX-DASH-01 di Beranda menampilkan sheet detail tanpa memindahkan sidebar aktif
        $detailResponse = $this->actingAs($user)->get(route('customer.dashboard', [
            'active_page' => 2,
            'selected' => 'TRX-DASH-01',
        ]));

        $detailResponse->assertOk()
            ->assertViewHas('selectedTransaction', fn (?Transaction $trx): bool => $trx?->transaction_code === 'TRX-DASH-01')
            ->assertSee('Detail Transaksi')
            ->assertSee('TRX-DASH-01')
            ->assertSee('name="return_to" value="dashboard"', false)
            ->assertSee('name="return_active_page" value="2"', false)
            ->assertSee('href="'.route('customer.dashboard', ['active_page' => 2]).'"', false)
            ->assertDontSee('active_page=1&amp;selected=TRX-DASH-01', false);

        // Pastikan navigasi aktif (aria-current="page") tetap pada Beranda, bukan Riwayat Transaksi
        $html = $detailResponse->getContent();
        $this->assertMatchesRegularExpression(
            '/<a[^>]*href="'.preg_quote(route('customer.dashboard'), '/').'"[^>]*aria-current="page"/s',
            $html
        );
        $this->assertDoesNotMatchRegularExpression(
            '/<a[^>]*href="'.preg_quote(route('customer.transactions.index'), '/').'"[^>]*aria-current="page"/s',
            $html
        );
    }

    public function test_customer_dashboard_selected_query_blocks_other_customers_transaction(): void
    {
        $this->withoutVite();

        $customerA = Customer::factory()->withAccount()->create(['name' => 'Customer A']);
        /** @var User $userA */
        $userA = $customerA->user;

        $customerB = Customer::factory()->withAccount()->create(['name' => 'Customer B']);

        Transaction::create([
            'customer_id' => $customerB->id,
            'transaction_code' => 'TRX-OTHER-SECRET-99',
            'total_amount' => 45000,
            'status' => 'Diproses',
        ]);

        $this->actingAs($userA)
            ->get(route('customer.dashboard', ['selected' => 'TRX-OTHER-SECRET-99']))
            ->assertOk()
            ->assertViewHas('selectedTransaction', null)
            ->assertDontSee('Detail Transaksi')
            ->assertDontSee('TRX-OTHER-SECRET-99');
    }

    public function test_customer_dashboard_renders_safely_without_linked_customer_profile(): void
    {
        $this->withoutVite();

        $user = User::factory()->customer()->create([
            'google_id' => 'google-oauth-no-customer-profile',
        ]);

        $this->actingAs($user)
            ->get(route('customer.dashboard', ['selected' => 'TRX-NON-EXISTENT']))
            ->assertOk()
            ->assertViewHas('selectedTransaction', null)
            ->assertSee('0 Aktif')
            ->assertSee('Tidak Ada Cucian Aktif');
    }

    public function test_customer_transaction_detail_sheet_locks_background_scroll_on_initial_open(): void
    {
        $customer = Customer::factory()->withAccount()->create();
        $transaction = Transaction::factory()->create(['customer_id' => $customer->id, 'created_by' => User::factory()->staff()->create()->id]);
        $this->actingAs($customer->user)->get(route('customer.transactions.index', ['selected' => $transaction->transaction_code]))
            ->assertOk()->assertSee('x-effect="syncScroll(sheetOpen)"', false)
            ->assertSee('overflow-hidden overscroll-contain')->assertSee('destroy()');
    }
}
