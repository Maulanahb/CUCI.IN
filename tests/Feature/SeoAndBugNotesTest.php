<?php

namespace Tests\Feature;

use App\Enums\TransactionStatus;
use App\Models\Complaint;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Reports\DateRange;
use App\Services\Reports\RevenueSummary;
use App\Services\Reports\ValidPayments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoAndBugNotesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customerUser;

    private Customer $customer;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->admin = User::factory()->admin()->create(['is_active' => true]);
        $this->customerUser = User::factory()->customer()->create(['is_active' => true]);
        $this->customer = Customer::factory()->create([
            'user_id' => $this->customerUser->id,
            'name' => 'Pelanggan Uji SEO',
            'phone' => '081234567890',
        ]);
        $this->service = Service::factory()->create([
            'name' => 'Cuci Kering Reguler',
            'price' => 8000,
            'unit' => 'kg',
            'is_active' => true,
        ]);
    }

    public function test_robots_txt_and_sitemap_xml_expose_canonical_public_urls_only(): void
    {
        $robotsResponse = $this->get('/robots.txt');
        $robotsResponse->assertOk();
        $robotsResponse->assertSee('User-agent: *', false);
        $robotsResponse->assertSee('Allow: /', false);
        $robotsResponse->assertSee('Sitemap: https://portal-cuciin.web.id/sitemap.xml', false);

        $sitemapResponse = $this->get('/sitemap.xml');
        $sitemapResponse->assertOk();
        $this->assertStringContainsString('application/xml', (string) $sitemapResponse->headers->get('Content-Type'));
        $sitemapResponse->assertSee('<loc>https://portal-cuciin.web.id/</loc>', false);
        $sitemapResponse->assertSee('<loc>https://portal-cuciin.web.id/lookup</loc>', false);
        $sitemapResponse->assertDontSee('/login', false);
        $sitemapResponse->assertDontSee('/register', false);
        $sitemapResponse->assertDontSee('/customer/', false);
        $sitemapResponse->assertDontSee('/admin/', false);
    }

    public function test_homepage_renders_seo_meta_canonical_open_graph_and_adaptive_schema(): void
    {
        $response = $this->get('/');
        $response->assertOk();

        $html = $response->getContent();

        $response->assertSee('<title>Laundry Kiloan &amp; Satuan Modern &amp; Real-Time — CUCI.IN</title>', false);
        $response->assertSee('<link rel="canonical" href="https://portal-cuciin.web.id/">', false);
        $response->assertSee('<meta name="robots" content="index, follow">', false);
        $response->assertSee('<meta property="og:url" content="https://portal-cuciin.web.id/">', false);
        $response->assertSee('<meta property="og:image" content="https://portal-cuciin.web.id/og-image.jpg">', false);
        $response->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
        $response->assertSee('"@type":"Organization"', false);
        $response->assertSee('"telephone":"+6282140800577"', false);
        $response->assertDontSee('[KOTA]');
        $response->assertDontSee('TODO:');
        $this->assertSame(1, substr_count(strtolower($html), '<h1'));
        $response->assertSee('<section id="fitur"', false);
        $response->assertSee('bg-brand-950/30', false);
        $response->assertDontSee('bg-white/15', false);
        $response->assertDontSee('bg-white/10', false);
        $response->assertDontSee('<address', false);
    }

    public function test_homepage_switches_to_laundry_or_dry_cleaner_schema_when_outlet_address_is_configured(): void
    {
        config([
            'app.outlet_address' => 'Jl. Soekarno Hatta No. 9',
            'app.outlet_city' => 'Malang',
            'app.outlet_province' => 'Jawa Timur',
            'app.outlet_postal_code' => '65141',
        ]);

        $response = $this->get('/');
        $response->assertOk();

        $response->assertSee('"@type":"LaundryOrDryCleaner"', false);
        $response->assertSee('"streetAddress":"Jl. Soekarno Hatta No. 9"', false);
        $response->assertSee('"addressLocality":"Malang"', false);
        $response->assertSee('<address', false);
        $response->assertSee('Jl. Soekarno Hatta No. 9, Malang, Jawa Timur 65141');
    }

    public function test_lookup_login_register_and_private_routes_enforce_robots_and_single_h1(): void
    {
        $lookupGuest = $this->get('/lookup');
        $lookupGuest->assertOk();
        $lookupGuest->assertSee('<title>Cek Status Cucian — CUCI.IN</title>', false);
        $lookupGuest->assertSee('<link rel="canonical" href="https://portal-cuciin.web.id/lookup">', false);
        $lookupGuest->assertSee('<meta name="robots" content="index, follow">', false);
        $this->assertSame(1, substr_count(strtolower($lookupGuest->getContent()), '<h1'));

        $login = $this->get('/login');
        $login->assertOk();
        $login->assertSee('<title>Masuk — CUCI.IN</title>', false);
        $login->assertSee('<meta name="description" content="Masuk ke akun CUCI.IN untuk memantau status cucian secara real-time, melihat riwayat nota, atau mengelola transaksi laundry.">', false);
        $login->assertSee('<link rel="canonical" href="https://portal-cuciin.web.id/login">', false);
        $login->assertSee('<meta name="robots" content="noindex, follow">', false);
        $login->assertSee('rounded-xl bg-brand-700', false);
        $this->assertSame(1, substr_count(strtolower($login->getContent()), '<h1'));

        $register = $this->get('/register');
        $register->assertOk();
        $register->assertSee('<title>Daftar Akun Pelanggan — CUCI.IN</title>', false);
        $register->assertSee('<meta name="description" content="Daftar akun pelanggan CUCI.IN untuk memantau progres cucian secara real-time, menyimpan riwayat nota, dan mengelola pengaduan laundry.">', false);
        $register->assertSee('<link rel="canonical" href="https://portal-cuciin.web.id/register">', false);
        $register->assertSee('<meta name="robots" content="noindex, follow">', false);
        $register->assertSee('rounded-xl bg-brand-700', false);
        $this->assertSame(1, substr_count(strtolower($register->getContent()), '<h1'));

        // Akses /customer/* saat logout diarahkan ke /login
        $this->get('/customer/dashboard')->assertRedirect(route('login'));

        // Halaman privat customer dan admin wajib noindex, nofollow serta hanya 1 <h1>
        Complaint::factory()->create([
            'transaction_id' => Transaction::factory()->create([
                'customer_id' => $this->customer->id,
                'created_by' => $this->admin->id,
            ])->id,
        ]);

        foreach (['/customer/dashboard', '/customer/transactions', '/customer/complaints'] as $customerPath) {
            $res = $this->actingAs($this->customerUser)->get($customerPath);
            $res->assertOk();
            $res->assertSee('<meta name="robots" content="noindex, nofollow">', false);
            $this->assertSame(1, substr_count(strtolower($res->getContent()), '<h1'), "Expected single H1 on {$customerPath}");
        }

        // /lookup saat login tetap index, follow dan hanya 1 <h1>
        $lookupAuth = $this->actingAs($this->customerUser)->get('/lookup');
        $lookupAuth->assertOk();
        $lookupAuth->assertSee('<meta name="robots" content="index, follow">', false);
        $this->assertSame(1, substr_count(strtolower($lookupAuth->getContent()), '<h1'));

        foreach (['/admin/dashboard', '/admin/services', '/admin/customers', '/admin/reports'] as $adminPath) {
            $res = $this->actingAs($this->admin)->get($adminPath);
            $res->assertOk();
            $res->assertSee('<meta name="robots" content="noindex, nofollow">', false);
            $this->assertSame(1, substr_count(strtolower($res->getContent()), '<h1'), "Expected single H1 on {$adminPath}");
        }
    }

    public function test_cancelled_transactions_distinguish_payment_status_and_are_excluded_from_customer_total_spent_and_reports(): void
    {
        $activeTrx = Transaction::factory()->create([
            'customer_id' => $this->customer->id,
            'created_by' => $this->admin->id,
            'total_amount' => 30000,
            'status' => TransactionStatus::Selesai,
            'created_at' => now(),
        ]);

        Payment::factory()->create([
            'transaction_id' => $activeTrx->id,
            'amount' => 30000,
            'method' => 'Tunai',
            'verification_status' => 'Tidak Diperlukan',
            'paid_at' => now(),
            'created_by' => $this->admin->id,
        ]);

        $cancelledPaidTrx = Transaction::factory()->create([
            'customer_id' => $this->customer->id,
            'created_by' => $this->admin->id,
            'total_amount' => 1000,
            'status' => TransactionStatus::Dibatalkan,
            'created_at' => now(),
        ]);

        Payment::factory()->create([
            'transaction_id' => $cancelledPaidTrx->id,
            'amount' => 1000,
            'method' => 'Tunai',
            'verification_status' => 'Tidak Diperlukan',
            'paid_at' => now(),
            'created_by' => $this->admin->id,
        ]);

        $cancelledUnpaidTrx = Transaction::factory()->create([
            'customer_id' => $this->customer->id,
            'created_by' => $this->admin->id,
            'total_amount' => 15000,
            'status' => TransactionStatus::Dibatalkan,
            'created_at' => now(),
        ]);

        $this->assertSame('Perlu Refund', $cancelledPaidTrx->payment_status);
        $this->assertSame(0.0, $cancelledPaidTrx->remaining_amount);
        $this->assertFalse($cancelledPaidTrx->isPaidOff());

        $this->assertSame('Dibatalkan', $cancelledUnpaidTrx->payment_status);
        $this->assertSame(0.0, $cancelledUnpaidTrx->remaining_amount);

        // Total Belanja di admin/customers hanya menjumlahkan transaksi aktif (Rp 30.000)
        $customersPage = $this->actingAs($this->admin)->get(route('admin.customers.index'));
        $customersPage->assertOk();
        $payloadMap = $customersPage->viewData('customersPayloadMap');
        $this->assertSame('Rp 30.000', $payloadMap[$this->customer->id]['total_spent_formatted']);

        // Lookup publik menampilkan Perlu Refund alih-alih Lunas
        $lookupCancelled = $this->get(route('transactions.lookup', ['code' => $cancelledPaidTrx->transaction_code]));
        $lookupCancelled->assertOk();
        $lookupCancelled->assertSee('Perlu Refund');
        $lookupCancelled->assertDontSee('Tagihan telah lunas');

        // Portal customer menampilkan Perlu Refund dan mengecualikan nominal batal dari total_spent
        $customerTxPage = $this->actingAs($this->customerUser)->get(route('customer.transactions.index'));
        $customerTxPage->assertOk();
        $customerTxPage->assertSee('Perlu Refund');
        $this->assertSame(30000.0, $customerTxPage->viewData('stats')['total_spent']);

        // Laporan & ValidPayments mengecualikan pembayaran transaksi Dibatalkan
        $range = DateRange::make(now()->toDateString(), now()->toDateString());
        $this->assertCount(1, ValidPayments::query($range)->get());
        $this->assertSame(30000.0, RevenueSummary::forRange($range)->penerimaanRiil());
        $this->assertSame(30000.0, RevenueSummary::forRange($range)->omsetKotor());

        $reportPage = $this->actingAs($this->admin)->get(route('admin.reports.index'));
        $reportPage->assertOk();
        $reportSummary = $reportPage->viewData('summary');
        $this->assertSame(30000.0, $reportSummary['total_billed']);
        $this->assertSame(30000.0, $reportSummary['total_revenue']);

        // Dashboard admin mengecualikan pembayaran transaksi Dibatalkan
        $dashboardPage = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $dashboardPage->assertOk();
        $this->assertSame(30000.0, $dashboardPage->viewData('finance')['today']);
    }

    public function test_success_flash_messages_render_only_once_for_customer_service_and_cancel_actions(): void
    {
        $customerStore = $this->actingAs($this->admin)
            ->followingRedirects()
            ->post(route('admin.customers.store'), [
                'name' => 'Pelanggan Alert Tunggal',
                'phone' => '081299887766',
                'address' => 'Jl. Mawar No. 1',
            ]);

        $customerStore->assertOk();
        $this->assertSame(1, substr_count($customerStore->getContent(), 'Data pelanggan berhasil ditambahkan.'));

        $serviceStore = $this->actingAs($this->admin)
            ->followingRedirects()
            ->post(route('admin.services.store'), [
                'name' => 'Layanan Alert Tunggal',
                'price' => 9000,
                'unit' => 'kg',
                'service_type' => 'reguler',
                'minimum_order' => 1,
                'estimated_duration' => 24,
                'is_active' => 1,
            ]);

        $serviceStore->assertOk();
        $decodedServiceHtml = html_entity_decode($serviceStore->getContent(), ENT_QUOTES, 'UTF-8');
        $this->assertSame(1, substr_count($decodedServiceHtml, "Layanan 'Layanan Alert Tunggal' berhasil ditambahkan ke dalam sistem."));

        $tx = Transaction::factory()->create([
            'customer_id' => $this->customer->id,
            'created_by' => $this->admin->id,
            'total_amount' => 20000,
            'status' => TransactionStatus::Diterima,
        ]);

        $cancelRes = $this->actingAs($this->admin)
            ->followingRedirects()
            ->from(route('admin.transactions.show', $tx))
            ->patch(route('admin.transactions.status', $tx), [
                'status' => 'Dibatalkan',
                'notes' => 'Pelanggan batal order.',
            ]);

        $cancelRes->assertOk();
        $this->assertSame(1, substr_count($cancelRes->getContent(), 'Status transaksi berhasil diperbarui.'));
    }

    public function test_pos_create_page_starts_with_blank_item_and_ignores_trailing_empty_rows(): void
    {
        $posPage = $this->actingAs($this->admin)->get(route('admin.transactions.create'));
        $posPage->assertOk();
        $posPage->assertSee('[{"service_id":"","weight":""}]', false);

        // Kirim 1 item valid plus 1 baris kosong 0.00 -> baris kosong diabaikan, transaksi sukses
        $storeResponse = $this->actingAs($this->admin)->post(route('admin.transactions.store'), [
            'customer_id' => $this->customer->id,
            'items' => [
                ['service_id' => '', 'weight' => ''],
                ['service_id' => $this->service->id, 'weight' => '2.50'],
            ],
            'payment_choice' => 'unpaid',
        ]);

        $storeResponse->assertRedirect();
        $storeResponse->assertSessionHasNoErrors();

        $created = Transaction::query()->latest('id')->firstOrFail();
        $this->assertCount(1, $created->details);
        $this->assertSame('20000.00', $created->total_amount);

        // Kirim hanya baris kosong -> validasi items tetap menolak
        $emptyResponse = $this->actingAs($this->admin)->post(route('admin.transactions.store'), [
            'customer_id' => $this->customer->id,
            'items' => [
                ['service_id' => '', 'weight' => ''],
            ],
        ]);

        $emptyResponse->assertSessionHasErrors('items');
    }

    public function test_update_status_json_returns_updated_payment_status_when_cancelled(): void
    {
        $tx = Transaction::factory()->create([
            'customer_id' => $this->customer->id,
            'created_by' => $this->admin->id,
            'total_amount' => 15000,
            'status' => TransactionStatus::Diterima,
        ]);

        Payment::factory()->create([
            'transaction_id' => $tx->id,
            'amount' => 15000,
            'method' => 'Tunai',
            'verification_status' => 'Tidak Diperlukan',
            'paid_at' => now(),
            'created_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->patchJson(route('admin.transactions.status', $tx), [
            'status' => 'Dibatalkan',
            'notes' => 'Batal proses.',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('transaction.status', 'Dibatalkan')
            ->assertJsonPath('transaction.payment_status', 'Perlu Refund')
            ->assertJsonPath('transaction.remaining_amount', 0);
    }
}
