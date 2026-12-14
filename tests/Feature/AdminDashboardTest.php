<?php

namespace Tests\Feature;

use App\Enums\TransactionStatus;
use App\Models\Customer;
use App\Models\LaundryStatusHistory;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->admin()->create();
        $this->customer = Customer::factory()->create();
    }

    public function test_admin_dashboard_sums_only_valid_payments_as_revenue(): void
    {
        $transaction = $this->transaction(100000);

        $this->payment($transaction, 40000, 'Terverifikasi');
        $this->payment($transaction, 20000, 'Tidak Diperlukan');
        $this->payment($transaction, 15000, 'Menunggu Verifikasi');
        $this->payment($transaction, 10000, 'Ditolak');

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Pemasukan Hari Ini');
        $response->assertSee('Piutang Berjalan');

        $finance = $response->viewData('finance');

        $this->assertSame(60000.0, $finance['today']);
        $this->assertSame(60000.0, $finance['month']);
        $this->assertSame(40000.0, $finance['receivables']);
    }

    public function test_empty_revenue_chart_explains_absence_of_payments(): void
    {
        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeText('Belum ada pembayaran sah 7 hari terakhir.')
            ->assertDontSee('aria-labelledby="revenue-chart-title"', false);
    }

    public function test_revenue_chart_has_text_alternative(): void
    {
        $this->payment($this->transaction(100000), 40000, 'Terverifikasi');

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('role="img"', false)
            ->assertSee('aria-labelledby="revenue-chart-title"', false)
            ->assertSee('id="revenue-chart-title"', false);
    }

    public function test_revenue_chart_svg_avoids_nested_alpine_template_tags_and_renders_solid_non_scaling_line(): void
    {
        $this->payment($this->transaction(100000), 40000, 'Terverifikasi');

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertOk();

        $html = $response->getContent();
        $this->assertNotFalse(
            preg_match('/<svg[^>]*aria-labelledby="revenue-chart-title".*?<\/svg>/s', $html, $matches),
            'SVG grafik pemasukan 7 hari tidak ditemukan di halaman dashboard admin.'
        );

        $svgMarkup = $matches[0];

        $this->assertStringNotContainsString('<template', $svgMarkup);
        $this->assertStringContainsString('x-show="activeIdx !== null"', $svgMarkup);
        $this->assertStringContainsString('tooltipPoint?.x ?? 0', $svgMarkup);
        $this->assertStringContainsString('stroke="var(--color-brand-700)"', $svgMarkup);
        $this->assertStringContainsString('vector-effect="non-scaling-stroke"', $svgMarkup);
        $this->assertStringNotContainsString('stroke="url(#', $svgMarkup);

        // Pastikan tooltip grafik tidak memakai x-transition (yang memicu reject promise isFromCancelledTransition saat hover cepat)
        $response->assertDontSee('x-transition:leave-end="opacity-0 scale-95"', false);
        $response->assertSee('@focusin="if ($el.matches(\':focus-visible\')) setActive(0)"', false);
    }

    public function test_weekly_revenue_always_has_seven_days_and_fills_empty_days(): void
    {
        $this->travelTo(Carbon::parse('2026-10-20 10:00:00'));

        $transaction = $this->transaction(100000);

        $this->payment($transaction, 50000, 'Terverifikasi', Carbon::parse('2026-10-20 09:00:00'));
        $this->payment($transaction, 25000, 'Tidak Diperlukan', Carbon::parse('2026-10-17 09:00:00'));
        $this->payment($transaction, 99000, 'Ditolak', Carbon::parse('2026-10-19 09:00:00'));
        $this->payment($transaction, 88000, 'Terverifikasi', Carbon::parse('2026-10-13 09:00:00'));

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertOk();

        $weeklyRevenue = $response->viewData('weeklyRevenue');

        $this->assertCount(7, $weeklyRevenue);
        $this->assertSame('2026-10-14', $weeklyRevenue->first()['date']);
        $this->assertSame('2026-10-20', $weeklyRevenue->last()['date']);
        $this->assertSame(50000.0, $weeklyRevenue->last()['total']);
        $this->assertSame(25000.0, $weeklyRevenue[3]['total']);
        $this->assertSame(0.0, $weeklyRevenue->first()['total']);
        $this->assertSame(75000.0, $response->viewData('weeklyTotal'));
    }

    public function test_receivables_exclude_cancelled_transactions_and_count_partial_payments(): void
    {
        $partial = $this->transaction(100000);
        $this->payment($partial, 40000, 'Terverifikasi');

        $this->transaction(80000, TransactionStatus::Dibatalkan);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertOk();

        $finance = $response->viewData('finance');
        $paymentBreakdown = $response->viewData('paymentBreakdown');

        $this->assertSame(60000.0, $finance['receivables']);
        $this->assertSame(1, $paymentBreakdown->firstWhere('status', 'DP')['count']);
        $this->assertSame(0, $paymentBreakdown->firstWhere('status', 'Belum Bayar')['count']);
        $this->assertSame(1, $response->viewData('paymentTotal'));
    }

    public function test_payment_composition_counts_paid_off_partial_and_unpaid_transactions(): void
    {
        $paidOff = $this->transaction(50000);
        $this->payment($paidOff, 50000, 'Terverifikasi');

        $partial = $this->transaction(100000);
        $this->payment($partial, 30000, 'Tidak Diperlukan');

        $this->transaction(75000);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertOk();

        $breakdown = $response->viewData('paymentBreakdown');

        $this->assertSame(3, $response->viewData('paymentTotal'));
        $this->assertSame(1, $breakdown->firstWhere('status', 'Lunas')['count']);
        $this->assertSame(1, $breakdown->firstWhere('status', 'DP')['count']);
        $this->assertSame(1, $breakdown->firstWhere('status', 'Belum Bayar')['count']);
        $this->assertSame(33.3, $breakdown->firstWhere('status', 'Lunas')['percentage']);
    }

    public function test_top_services_lists_five_highest_revenue_services_from_last_30_days(): void
    {
        $this->travelTo(Carbon::parse('2026-10-20 10:00:00'));

        $regular = Service::factory()->create(['name' => 'Cuci Reguler']);
        $express = Service::factory()->create(['name' => 'Cuci Express']);
        $bedCover = Service::factory()->create(['name' => 'Bed Cover']);
        $sepatu = Service::factory()->create(['name' => 'Cuci Sepatu']);
        $gorden = Service::factory()->create(['name' => 'Cuci Gorden']);
        $karpet = Service::factory()->create(['name' => 'Cuci Karpet']);
        $serviceLama = Service::factory()->create(['name' => 'Layanan Lama']);
        $serviceBatal = Service::factory()->create(['name' => 'Layanan Batal']);

        $transaction = $this->transaction(500000);

        $this->detail($transaction, $regular, 10, 5000);
        $this->detail($transaction, $express, 8, 10000);
        $this->detail($transaction, $bedCover, 5, 20000);
        $this->detail($transaction, $sepatu, 4, 25000);
        $this->detail($transaction, $gorden, 3, 30000);
        $this->detail($transaction, $karpet, 20, 40000);

        $oldTransaction = $this->transaction(100000)->forceFill(['created_at' => now()->subDays(40)]);
        $oldTransaction->save();
        $this->detail($oldTransaction, $serviceLama, 100, 100000);

        $cancelledTransaction = $this->transaction(100000, TransactionStatus::Dibatalkan);
        $this->detail($cancelledTransaction, $serviceBatal, 100, 100000);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertOk();

        $topServices = $response->viewData('topServices');

        $this->assertCount(5, $topServices);
        $this->assertSame('Cuci Karpet', $topServices->first()->service_name);
        $this->assertSame(800000.0, $topServices->first()->revenue);
        $this->assertNotContains('Layanan Lama', $topServices->pluck('service_name'));
        $this->assertNotContains('Layanan Batal', $topServices->pluck('service_name'));
    }

    public function test_recent_transactions_on_dashboard_are_limited_to_five_latest_without_pagination(): void
    {
        $transactions = collect(range(1, 7))->map(fn (): Transaction => $this->transaction(50000));

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertOk();

        $recentTransactions = $response->viewData('recentTransactions');

        $this->assertCount(5, $recentTransactions);
        $this->assertSame($transactions[6]->transaction_code, $recentTransactions->first()->transaction_code);
        $this->assertSame($transactions[2]->transaction_code, $recentTransactions->last()->transaction_code);
        $response->assertDontSee('transactions_page=');
    }

    public function test_admin_dashboard_provides_recent_status_activities_and_customers(): void
    {
        $this->travelTo(Carbon::parse('2026-10-20 10:00:00'));
        $this->customer->forceFill(['created_at' => now()])->save();

        $staff = User::factory()->staff()->create(['name' => 'Budi Kasir']);
        $transaction = $this->transaction(75000);

        LaundryStatusHistory::create([
            'transaction_id' => $transaction->id,
            'status' => TransactionStatus::Diterima,
            'changed_by' => $staff->id,
            'changed_at' => now()->subMinutes(30),
        ]);

        LaundryStatusHistory::create([
            'transaction_id' => $transaction->id,
            'status' => TransactionStatus::Diproses,
            'notes' => 'Sedang dicuci di mesin 2',
            'changed_by' => $staff->id,
            'changed_at' => now()->subMinutes(10),
        ]);

        $newCustomer = Customer::factory()->create([
            'name' => 'Siti Rahma',
            'phone' => '081234567890',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Aktivitas Cucian');
        $response->assertSee('Pelanggan Baru');
        $response->assertSee('Budi Kasir');
        $response->assertSee('Siti Rahma');
        $response->assertSee('10 menit yang lalu');
        $response->assertSee('1 transaksi');
        $response->assertSee('0 transaksi');

        $activities = $response->viewData('recentActivities');
        $customers = $response->viewData('recentCustomers');

        $this->assertNotEmpty($activities);
        $this->assertSame('Budi Kasir', $activities->first()->changedBy->name);
        $this->assertSame(TransactionStatus::Diterima, $activities->first()->previous_status);
        $this->assertSame(TransactionStatus::Diproses, $activities->first()->status);
        $this->assertSame($transaction->transaction_code, $activities->first()->transaction->transaction_code);

        $this->assertNotEmpty($customers);
        $this->assertSame('Siti Rahma', $customers->firstWhere('id', $newCustomer->id)->name);
        $this->assertSame(0, $customers->firstWhere('id', $newCustomer->id)->transactions_count);
    }

    public function test_recent_activities_and_customers_are_limited_to_five_latest(): void
    {
        $transaction = $this->transaction(75000);

        foreach (range(1, 7) as $index) {
            LaundryStatusHistory::create([
                'transaction_id' => $transaction->id,
                'status' => TransactionStatus::Diproses,
                'notes' => "Pembaruan ke-{$index}",
                'changed_by' => $this->admin->id,
                'changed_at' => now()->subMinutes(10 - $index),
            ]);
        }

        Customer::factory()->count(6)->create();

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $this->assertCount(5, $response->viewData('recentActivities'));
        $this->assertCount(5, $response->viewData('recentCustomers'));
    }

    public function test_recent_activities_and_customers_render_without_pagination_links(): void
    {
        $transaction = $this->transaction(75000);

        foreach (range(1, 7) as $index) {
            LaundryStatusHistory::create([
                'transaction_id' => $transaction->id,
                'status' => TransactionStatus::Diproses,
                'notes' => "Pembaruan ke-{$index}",
                'changed_by' => $this->admin->id,
                'changed_at' => now()->subMinutes(10 - $index),
            ]);
        }

        Customer::factory()->count(6)->create();

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $this->assertCount(5, $response->viewData('recentActivities'));
        $this->assertCount(5, $response->viewData('recentCustomers'));
        $response->assertDontSee('activities_page=');
        $response->assertDontSee('customers_page=');
    }

    public function test_admin_dashboard_renders_without_transactions(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Belum Ada Transaksi');
        $response->assertSee('Belum ada layanan terjual');
        $response->assertSee('Belum Ada Aktivitas Status');
        $this->assertSame(0.0, $response->viewData('weeklyTotal'));
        $this->assertSame(0, $response->viewData('paymentTotal'));
    }

    public function test_top_services_on_admin_dashboard_preserves_two_decimal_weights_without_rounding(): void
    {
        $express = Service::factory()->create(['name' => 'Cuci Express']);
        $kering = Service::factory()->create(['name' => 'Cuci Kering']);

        $trx1 = $this->transaction(29850);
        $this->detail($trx1, $express, 1.99, 15000);

        $trx2 = $this->transaction(17430);
        $this->detail($trx2, $kering, 2.49, 7000);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('1,99 kg')
            ->assertSee('2,49 kg')
            ->assertDontSee('2,0 kg')
            ->assertDontSee('2,5 kg');
    }

    public function test_admin_dashboard_supports_monthly_period_filter(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 12:00'));
        $this->customer->forceFill(['created_at' => now()])->save();

        $recentCustomer = Customer::factory()->create(['name' => 'Pelanggan 20 Hari', 'created_at' => now()->subDays(20)]);
        $oldCustomer = Customer::factory()->create(['name' => 'Pelanggan 40 Hari', 'created_at' => now()->subDays(40)]);

        foreach ([20 => 30000, 40 => 20000] as $days => $amount) {
            $date = now()->subDays($days);
            $transaction = $this->transaction(40000);
            $transaction->forceFill(['created_at' => $date])->save();
            $this->payment($transaction, $amount, 'Terverifikasi', $date);
        }

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard', ['period' => 'monthly']));
        $response->assertOk()->assertSee('Pemasukan 30 Hari Terakhir')->assertViewHas('paymentTotal', 1);
        $series = $response->viewData('weeklyRevenue');
        $this->assertCount(30, $series);
        $this->assertSame(30000.0, $series[9]['total']);
        $this->assertSame(30, substr_count($response->getContent(), '@click="toggleActive('));
        $finance = $response->viewData('finance');
        $this->assertSame(30000.0, $finance['period_revenue']);
        $this->assertSame(20000.0, $finance['period_previous_revenue']);
        $this->assertSame(50.0, $finance['period_trend']);
        $this->assertSame(30000.0, $finance['receivables']);
        $this->assertSame(1, $response->viewData('stats')['period_transactions']);
        $this->assertSame(2, $response->viewData('stats')['period_customers']); // setUp customer + recentCustomer
        $this->assertTrue($response->viewData('recentCustomers')->contains('id', $recentCustomer->id));
        $this->assertFalse($response->viewData('recentCustomers')->contains('id', $oldCustomer->id));
        $this->assertCount(2, $response->viewData('recentTransactions'));
        $this->assertSame(2, $response->viewData('statusCounts')['diterima']);
    }

    public function test_admin_dashboard_supports_one_year_period_filter(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 12:00'));

        $service = Service::factory()->create();
        foreach ([
            '2025-12-20' => 25000,
            '2026-01-15' => 40000,
            '2026-06-10' => 60000,
            '2026-12-05' => 50000,
        ] as $date => $amount) {
            $transaction = $this->transaction($amount);
            $transaction->forceFill(['created_at' => Carbon::parse($date)])->save();
            $this->detail($transaction, $service, 1, $amount);
            $this->payment($transaction, $amount, 'Terverifikasi', Carbon::parse($date), 'Transfer');
        }

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard', ['period' => '1_year']));
        $response->assertOk()->assertSee('Pemasukan 1 Tahun Terakhir')->assertSee('Transaksi 1 Tahun');

        $series = $response->viewData('weeklyRevenue');
        $this->assertCount(12, $series);
        $this->assertSame('Januari 2026', $series->first()['full_label']);
        $this->assertSame('Desember 2026', $series->last()['full_label']);
        $this->assertSame(40000.0, $series->first()['total']);
        $this->assertSame(60000.0, $series[5]['total']);
        $this->assertSame(50000.0, $series->last()['total']);

        $finance = $response->viewData('finance');
        $this->assertSame(150000.0, $finance['period_revenue']);
        $this->assertSame(25000.0, $finance['period_previous_revenue']);
        $this->assertSame(500.0, $finance['period_trend']);
        $this->assertSame(3, $response->viewData('stats')['period_transactions']);
        $this->assertSame(150000.0, $response->viewData('methodBreakdown')->firstWhere('method', 'Transfer')['total']);
    }

    public function test_admin_dashboard_supports_three_and_six_month_period_filters(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 12:00'));
        $service = Service::factory()->create();
        foreach (['2026-06-30' => 5000, '2026-07-01' => 10000, '2026-10-01' => 20000, '2026-10-31' => 30000] as $date => $amount) {
            $transaction = $this->transaction($amount);
            $transaction->forceFill(['created_at' => Carbon::parse($date)])->save();
            $this->detail($transaction, $service, 1, $amount);
            $this->payment($transaction, $amount, 'Terverifikasi', Carbon::parse($date), 'QRIS');
        }

        foreach ([3 => [50000.0, 0.0, 0.0], 6 => [10000.0, 0.0, 0.0, 50000.0, 0.0, 0.0]] as $months => $expected) {
            $response = $this->actingAs($this->admin)->get(route('admin.dashboard', ['period' => $months.'_months']));
            $response->assertOk()->assertSee("Pemasukan {$months} Bulan Terakhir");
            $series = $response->viewData('weeklyRevenue');
            $this->assertSame($expected, $series->pluck('total')->all());
            $this->assertSame('Desember 2026', $series->last()['full_label']);
            $this->assertSame(array_sum($expected), $response->viewData('methodBreakdown')->firstWhere('method', 'QRIS')['total']);
            $this->assertSame(array_sum($expected), $response->viewData('topServices')->first()->revenue);
        }
    }

    public function test_admin_dashboard_falls_back_to_weekly_for_invalid_period(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.dashboard', ['period' => 'invalid']));
        $response->assertOk()->assertSee('Pemasukan 7 Hari Terakhir')->assertSee('Transaksi 7 Hari');
        $this->assertSame('weekly', $response->viewData('period')['key']);
        $this->assertCount(7, $response->viewData('weeklyRevenue'));
        $this->assertNull($response->viewData('finance')['period_trend']);
    }

    private function transaction(float $totalAmount, TransactionStatus $status = TransactionStatus::Diterima): Transaction
    {
        return Transaction::factory()->create([
            'customer_id' => $this->customer->id,
            'created_by' => $this->admin->id,
            'total_amount' => $totalAmount,
            'status' => $status,
        ]);
    }

    private function payment(
        Transaction $transaction,
        float $amount,
        string $verificationStatus,
        ?Carbon $paidAt = null,
        string $method = 'Tunai',
    ): Payment {
        return Payment::create([
            'transaction_id' => $transaction->id,
            'amount' => $amount,
            'payment_type' => 'Pembayaran Penuh',
            'method' => $method,
            'verification_status' => $verificationStatus,
            'paid_at' => $paidAt ?? now(),
            'created_by' => $this->admin->id,
        ]);
    }

    private function detail(Transaction $transaction, Service $service, float $weight, float $unitPrice): TransactionDetail
    {
        return TransactionDetail::create([
            'transaction_id' => $transaction->id,
            'service_id' => $service->id,
            'weight' => $weight,
            'unit_price' => $unitPrice,
            'subtotal' => $weight * $unitPrice,
        ]);
    }

    public function test_admin_dashboard_service_catalog_renders_dynamic_service_unit(): void
    {
        Service::factory()->create(['name' => 'Cuci Bedcover', 'unit' => 'pcs', 'is_active' => true]);
        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()->assertSeeInOrder(['Cuci Bedcover', '/ pcs'])->assertDontSee('/ kg')->assertDontSee('Tarif aktif per kilogram.');
    }
}
