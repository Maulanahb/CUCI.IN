<?php

namespace Tests\Feature;

use App\Enums\TransactionStatus;
use App\Models\Complaint;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrivatePageHeadingAndTopbarTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $staff;

    private User $customerUser;

    private Customer $customer;

    private Service $service;

    private Transaction $transaction;

    private Payment $payment;

    private Complaint $complaint;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->admin = User::factory()->admin()->create(['is_active' => true]);
        $this->staff = User::factory()->staff()->create(['is_active' => true]);
        $this->customerUser = User::factory()->customer()->create(['is_active' => true]);

        $this->customer = Customer::factory()->create([
            'user_id' => $this->customerUser->id,
            'name' => 'Pelanggan Privat Uji',
            'phone' => '081234567891',
        ]);

        $this->service = Service::factory()->create([
            'name' => 'Cuci Komplit Reguler',
            'price' => 7000,
            'unit' => 'kg',
            'is_active' => true,
        ]);

        $this->transaction = Transaction::factory()->create([
            'customer_id' => $this->customer->id,
            'created_by' => $this->staff->id,
            'total_amount' => 21000,
            'status' => TransactionStatus::Diproses,
        ]);

        $this->payment = Payment::factory()->create([
            'transaction_id' => $this->transaction->id,
            'amount' => 21000,
            'method' => 'QRIS',
            'verification_status' => 'Menunggu Verifikasi',
            'created_by' => $this->staff->id,
        ]);

        $this->complaint = Complaint::factory()->create([
            'transaction_id' => $this->transaction->id,
        ]);
    }

    public function test_all_customer_private_routes_enforce_single_h1_and_non_redundant_topbar(): void
    {
        $routes = [
            route('customer.dashboard') => ['area' => 'Portal Pelanggan', 'group' => 'Ringkasan', 'robots' => 'noindex, nofollow'],
            route('customer.transactions.index') => ['area' => 'Portal Pelanggan', 'group' => 'Aktivitas', 'robots' => 'noindex, nofollow'],
            route('customer.complaints.index') => ['area' => 'Portal Pelanggan', 'group' => 'Bantuan', 'robots' => 'noindex, nofollow'],
            route('customer.complaints.create') => ['area' => 'Portal Pelanggan', 'group' => 'Bantuan', 'robots' => 'noindex, nofollow'],
            route('customer.complaints.show', $this->complaint) => ['area' => 'Portal Pelanggan', 'group' => 'Bantuan', 'robots' => 'noindex, nofollow'],
            route('customer.profile.edit') => ['area' => 'Portal Pelanggan', 'group' => 'Akun', 'robots' => 'noindex, nofollow'],
            route('transactions.lookup') => ['area' => 'Portal Pelanggan', 'group' => 'Pelacakan', 'robots' => 'index, follow'],
        ];

        $this->assertRoutesHaveSingleH1AndNonRedundantTopbar($this->customerUser, $routes);
    }

    public function test_all_staff_private_routes_enforce_single_h1_and_non_redundant_topbar(): void
    {
        $routes = [
            route('staff.dashboard') => ['area' => 'Panel Staf', 'group' => 'Ringkasan', 'robots' => 'noindex, nofollow'],
            route('staff.transactions.create') => ['area' => 'Panel Staf', 'group' => 'Operasional', 'robots' => 'noindex, nofollow'],
            route('staff.transactions.index') => ['area' => 'Panel Staf', 'group' => 'Operasional', 'robots' => 'noindex, nofollow'],
            route('staff.transactions.show', $this->transaction) => ['area' => 'Panel Staf', 'group' => 'Operasional', 'robots' => 'noindex, nofollow'],
            route('staff.payments.index') => ['area' => 'Panel Staf', 'group' => 'Keuangan', 'robots' => 'noindex, nofollow'],
            route('staff.payments.show', $this->payment) => ['area' => 'Panel Staf', 'group' => 'Keuangan', 'robots' => 'noindex, nofollow'],
            route('staff.customers.index') => ['area' => 'Panel Staf', 'group' => 'Operasional', 'robots' => 'noindex, nofollow'],
            route('staff.services.index') => ['area' => 'Panel Staf', 'group' => 'Operasional', 'robots' => 'noindex, nofollow'],
            route('staff.complaints.index') => ['area' => 'Panel Staf', 'group' => 'Operasional', 'robots' => 'noindex, nofollow'],
            route('staff.complaints.show', $this->complaint) => ['area' => 'Panel Staf', 'group' => 'Operasional', 'robots' => 'noindex, nofollow'],
        ];

        $this->assertRoutesHaveSingleH1AndNonRedundantTopbar($this->staff, $routes);
    }

    public function test_all_admin_private_routes_enforce_single_h1_and_non_redundant_topbar(): void
    {
        $routes = [
            route('admin.dashboard') => ['area' => 'Panel Admin', 'group' => 'Ringkasan', 'robots' => 'noindex, nofollow'],
            route('admin.transactions.create') => ['area' => 'Panel Admin', 'group' => 'Operasional', 'robots' => 'noindex, nofollow'],
            route('admin.transactions.index') => ['area' => 'Panel Admin', 'group' => 'Operasional', 'robots' => 'noindex, nofollow'],
            route('admin.transactions.show', $this->transaction) => ['area' => 'Panel Admin', 'group' => 'Operasional', 'robots' => 'noindex, nofollow'],
            route('admin.payments.index') => ['area' => 'Panel Admin', 'group' => 'Keuangan', 'robots' => 'noindex, nofollow'],
            route('admin.payments.show', $this->payment) => ['area' => 'Panel Admin', 'group' => 'Keuangan', 'robots' => 'noindex, nofollow'],
            route('admin.customers.index') => ['area' => 'Panel Admin', 'group' => 'Operasional', 'robots' => 'noindex, nofollow'],
            route('admin.services.index') => ['area' => 'Panel Admin', 'group' => 'Operasional', 'robots' => 'noindex, nofollow'],
            route('admin.complaints.index') => ['area' => 'Panel Admin', 'group' => 'Operasional', 'robots' => 'noindex, nofollow'],
            route('admin.complaints.show', $this->complaint) => ['area' => 'Panel Admin', 'group' => 'Operasional', 'robots' => 'noindex, nofollow'],
            route('admin.reports.index') => ['area' => 'Panel Admin', 'group' => 'Analitik', 'robots' => 'noindex, nofollow'],
            route('admin.users.index') => ['area' => 'Panel Admin', 'group' => 'Pengaturan', 'robots' => 'noindex, nofollow'],
            route('admin.users.create') => ['area' => 'Panel Admin', 'group' => 'Pengaturan', 'robots' => 'noindex, nofollow'],
            route('admin.users.edit', $this->staff) => ['area' => 'Panel Admin', 'group' => 'Pengaturan', 'robots' => 'noindex, nofollow'],
        ];

        $this->assertRoutesHaveSingleH1AndNonRedundantTopbar($this->admin, $routes);
    }

    public function test_staff_headings_use_consistent_title_case_and_transactions_topbar_keeps_pos_action(): void
    {
        $expectedHeadings = [
            route('staff.dashboard') => 'Meja Kasir',
            route('staff.customers.index') => 'Data Pelanggan',
            route('staff.payments.index') => 'Verifikasi Pembayaran',
            route('staff.payments.show', $this->payment) => 'Tinjau Pembayaran',
            route('staff.transactions.index') => 'Transaksi Cucian',
            route('staff.transactions.show', $this->transaction) => 'Detail Transaksi',
        ];

        foreach ($expectedHeadings as $url => $expectedH1) {
            $response = $this->actingAs($this->staff)->get($url);
            $response->assertOk();

            $parsed = $this->extractHeadingAndHeaderText($response->getContent());
            $this->assertSame($expectedH1, $parsed['h1'], "Mismatch Title Case H1 on {$url}");
        }

        // Slot $actions pada halaman transaksi tetap tampil di topbar untuk staff maupun admin
        $txActionTargets = [
            ['user' => $this->staff, 'url' => route('staff.transactions.index')],
            ['user' => $this->admin, 'url' => route('admin.transactions.index')],
        ];
        foreach ($txActionTargets as ['user' => $actor, 'url' => $url]) {
            $response = $this->actingAs($actor)->get($url);
            $response->assertOk();

            $parsed = $this->extractHeadingAndHeaderText($response->getContent());
            $this->assertStringContainsString('Kasir POS', $parsed['header'], "Expected Kasir POS action in header on {$url}");
            $this->assertStringContainsString('<title>Kelola Transaksi — CUCI.IN</title>', $response->getContent());
        }
    }

    /**
     * Memastikan seluruh rute memiliki tepat 1 H1 di dalam <main>, 0 H1 di <header>,
     * tag robots yang benar, serta teks topbar tidak mengulang teks H1 halaman.
     *
     * @param  array<string, array{area: string, group: string, robots: string}>  $routes
     */
    private function assertRoutesHaveSingleH1AndNonRedundantTopbar(User $user, array $routes): void
    {
        foreach ($routes as $url => $expected) {
            $response = $this->actingAs($user)->get($url);
            $response->assertOk();

            $html = $response->getContent();
            $response->assertSee('<meta name="robots" content="'.$expected['robots'].'">', false);
            $this->assertSame(1, substr_count(strtolower($html), '<h1'), "Expected exactly 1 H1 on {$url}");

            $parsed = $this->extractHeadingAndHeaderText($html);
            $this->assertSame(0, $parsed['header_h1_count'], "Header must not contain H1 on {$url}");
            $this->assertSame(1, $parsed['main_h1_count'], "Main must contain exactly 1 H1 on {$url}");
            $this->assertNotSame('', $parsed['h1'], "H1 text must not be empty on {$url}");
            $this->assertStringContainsString($expected['area'], $parsed['header'], "Missing area context on {$url}");
            $this->assertStringContainsString($expected['group'], $parsed['header'], "Missing module group on {$url}");
            $this->assertStringNotContainsString(
                mb_strtolower($parsed['h1']),
                mb_strtolower($parsed['header']),
                "Topbar header repeats H1 '{$parsed['h1']}' on {$url}"
            );
        }
    }

    /**
     * @return array{header: string, h1: string, header_h1_count: int, main_h1_count: int}
     */
    private function extractHeadingAndHeaderText(string $html): array
    {
        $dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        $headerNode = $xpath->query('//header')->item(0);
        $h1Node = $xpath->query('//main//h1')->item(0);

        $normalize = static function (?string $text): string {
            return trim((string) preg_replace('/\s+/', ' ', (string) $text));
        };

        return [
            'header' => $normalize($headerNode?->textContent),
            'h1' => $normalize($h1Node?->textContent),
            'header_h1_count' => $xpath->query('//header//h1')->length,
            'main_h1_count' => $xpath->query('//main//h1')->length,
        ];
    }
}
