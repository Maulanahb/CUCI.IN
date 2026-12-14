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
use Illuminate\View\View;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $staff;

    protected Customer $customer;

    protected Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->staff = User::factory()->create([
            'role' => 'staff',
            'is_active' => true,
        ]);

        $this->customer = Customer::factory()->create([
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
        ]);

        $this->service = Service::factory()->create([
            'name' => 'Cuci + Setrika Reguler',
            'price' => 10000,
            'unit' => 'kg',
            'service_type' => 'reguler',
            'is_express' => false,
        ]);
    }

    public function test_guest_is_redirected_from_reports_page(): void
    {
        $response = $this->get(route('admin.reports.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_staff_cannot_access_or_export_admin_reports(): void
    {
        $this->actingAs($this->staff)->get(route('admin.reports.index'))->assertForbidden();
        $this->actingAs($this->staff)->get(route('admin.reports.export.pdf'))->assertForbidden();
        $this->actingAs($this->staff)->get(route('admin.reports.export.excel'))->assertForbidden();
        $this->actingAs($this->staff)->get(route('admin.reports.export.csv'))->assertForbidden();
    }

    public function test_admin_can_view_reports_page_with_data_and_kpis(): void
    {
        $transaction = Transaction::factory()->create([
            'customer_id' => $this->customer->id,
            'created_by' => $this->admin->id,
            'total_amount' => 50000,
            'status' => TransactionStatus::Selesai,
            'created_at' => now(),
        ]);

        TransactionDetail::create([
            'transaction_id' => $transaction->id,
            'service_id' => $this->service->id,
            'weight' => 5.0,
            'unit_price' => 10000,
            'subtotal' => 50000,
        ]);

        Payment::create([
            'transaction_id' => $transaction->id,
            'amount' => 50000,
            'payment_type' => 'Pembayaran Penuh',
            'method' => 'Tunai',
            'verification_status' => 'Tidak Diperlukan',
            'paid_at' => now(),
            'created_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.reports.index'));

        $response->assertOk();
        $response->assertViewIs('admin.reports.index');
        $response->assertSee('Laporan Operasional & Keuangan');
        $response->assertSee($transaction->transaction_code);
        $response->assertSee('Budi Santoso');
        $response->assertSee('btn-export-pdf', false);
        $response->assertSee('btn-export-excel', false);
        $response->assertSee('btn-export-csv', false);
    }

    public function test_reports_filter_includes_late_night_transactions_with_end_of_day(): void
    {
        // Transaksi dibuat pada pukul 23:45:00 di akhir hari
        $lateNightDate = now()->subDays(2)->setTime(23, 45, 0);

        $lateTransaction = Transaction::factory()->create([
            'customer_id' => $this->customer->id,
            'created_by' => $this->admin->id,
            'total_amount' => 30000,
            'status' => TransactionStatus::Selesai,
            'created_at' => $lateNightDate,
        ]);

        // Filter dari 3 hari lalu sampai 2 hari lalu
        $response = $this->actingAs($this->admin)->get(route('admin.reports.index', [
            'start_date' => now()->subDays(3)->format('Y-m-d'),
            'end_date' => now()->subDays(2)->format('Y-m-d'),
        ]));

        $response->assertOk();
        $response->assertSee($lateTransaction->transaction_code);
    }

    public function test_reports_index_and_exports_support_month_filter_for_past_months(): void
    {
        $this->travelTo(Carbon::parse('2026-04-15'));
        $this->actingAs($this->admin);
        $attributes = ['customer_id' => $this->customer->id, 'created_by' => $this->admin->id];
        $january = Transaction::factory()->create($attributes + ['created_at' => '2026-01-31 23:59:59'])->transaction_code;
        $current = Transaction::factory()->create($attributes + ['created_at' => now()])->transaction_code;
        $query = ['month' => '2026-01'];

        $this->get(route('admin.reports.index', $query))->assertOk()
            ->assertViewHas('selectedMonth', '2026-01')->assertSee($january)->assertDontSee($current);
        $this->get(route('admin.reports.export.excel', $query))->assertOk()->assertSee($january)->assertDontSee($current);
        $csv = $this->get(route('admin.reports.export.csv', $query))->assertOk()->streamedContent();
        $this->assertStringContainsString($january, $csv);
        $this->assertStringNotContainsString($current, $csv);

        $pdfCodes = [];
        view()->composer('admin.reports.pdf', function (View $view) use (&$pdfCodes): void {
            $pdfCodes = $view->getData()['transactions']->pluck('transaction_code')->all();
        });
        $this->get(route('admin.reports.export.pdf', $query))->assertOk();
        $this->assertSame([$january], $pdfCodes);

        $this->get(route('admin.reports.index', $query + ['start_date' => '2026-04-01']))
            ->assertOk()->assertViewHas('selectedMonth', null)->assertSee($current)->assertDontSee($january);
    }

    public function test_reports_rejects_invalid_month_format(): void
    {
        $this->actingAs($this->admin);
        $query = ['month' => '2026-13'];
        $this->get(route('admin.reports.index', $query))->assertOk()->assertSee('Bulan tidak valid.')
            ->assertViewHas('transactions', fn ($items): bool => $items->total() === 0);

        foreach (['pdf', 'excel', 'csv'] as $format) {
            $this->get(route('admin.reports.export.'.$format, $query))
                ->assertRedirect(route('admin.reports.index', $query))->assertSessionHasErrors('month');
        }
    }

    public function test_reports_index_renders_month_selector_and_multi_month_presets(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.reports.index'))->assertOk()
            ->assertSee('<select id="filter_month"', false)->assertSee('<select id="filter_year"', false)
            ->assertSee('3 Bulan Terakhir')->assertSee('6 Bulan Terakhir')->assertSee('Tahun Ini');

        foreach (['pdf', 'excel', 'csv'] as $format) {
            $response->assertSee(':href="exportUrl(\''.route('admin.reports.export.'.$format).'\')"', false);
        }
    }

    public function test_admin_can_export_pdf_executive_report(): void
    {
        for ($i = 0; $i < 3; $i++) {
            Transaction::factory()->create([
                'customer_id' => $this->customer->id,
                'created_by' => $this->admin->id,
                'total_amount' => 25000,
                'created_at' => now(),
            ]);
        }

        $response = $this->actingAs($this->admin)->get(route('admin.reports.export.pdf'));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
    }

    public function test_admin_can_export_excel_spreadsheet_report(): void
    {
        $transaction = Transaction::factory()->create([
            'customer_id' => $this->customer->id,
            'created_by' => $this->admin->id,
            'total_amount' => 45000,
            'created_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.reports.export.excel'));

        $response->assertOk();
        $this->assertStringContainsString('application/vnd.ms-excel', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString($transaction->transaction_code, $response->getContent());
        $this->assertStringContainsString('Budi Santoso', $response->getContent());
    }

    public function test_admin_can_export_csv_streaming_report_with_utf8_bom(): void
    {
        $transaction = Transaction::factory()->create([
            'customer_id' => $this->customer->id,
            'created_by' => $this->admin->id,
            'total_amount' => 60000,
            'created_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.reports.export.csv'));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));

        // Cek isi stream output
        ob_start();
        $response->sendContent();
        $content = ob_get_clean();

        // Pastikan ada UTF-8 BOM di awal berkas CSV
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('No Nota', $content);
        $this->assertStringContainsString('Tanggal Masuk', $content);
        $this->assertStringContainsString($transaction->transaction_code, $content);
    }

    public function test_reports_preview_and_excel_render_indonesian_comma_decimal_weights(): void
    {
        $transaction = Transaction::factory()->create([
            'customer_id' => $this->customer->id,
            'created_by' => $this->admin->id,
            'total_amount' => 25500,
            'created_at' => now(),
        ]);

        TransactionDetail::create([
            'transaction_id' => $transaction->id,
            'service_id' => $this->service->id,
            'weight' => 2.55,
            'unit_price' => 10000,
            'subtotal' => 25500,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('(2,55 kg)')
            ->assertDontSee('(2.55 kg)');

        $excelResponse = $this->actingAs($this->admin)->get(route('admin.reports.export.excel'));
        $excelResponse->assertOk();
        $this->assertStringContainsString('(2,55 kg)', $excelResponse->getContent());
    }

    public function test_csv_export_neutralizes_spreadsheet_formula_injection(): void
    {
        $payloads = [
            '=CMD|"/C calc"!A0',
            '+SUM(A1:A2)',
            '-1+1',
            '@SUM(1+1)',
            "\t=1+1",
            "\r=1+1",
        ];

        foreach ($payloads as $index => $payload) {
            $evilCustomer = Customer::factory()->create([
                'name' => $payload,
                'phone' => '=HYPERLINK("http://evil.test","click")',
            ]);

            $evilService = Service::factory()->create([
                'name' => '+Service'.$index,
                'price' => 5000,
                'unit' => 'kg',
            ]);

            $tx = Transaction::factory()->create([
                'customer_id' => $evilCustomer->id,
                'created_by' => $this->admin->id,
                'total_amount' => 10000,
                'created_at' => now(),
            ]);

            TransactionDetail::create([
                'transaction_id' => $tx->id,
                'service_id' => $evilService->id,
                'weight' => 2.0,
                'unit_price' => 5000,
                'subtotal' => 10000,
            ]);
        }

        $response = $this->actingAs($this->admin)->get(route('admin.reports.export.csv'));
        $response->assertOk();

        ob_start();
        $response->sendContent();
        $content = ob_get_clean();

        $this->assertStringContainsString("'=CMD", $content);
        $this->assertStringContainsString("'+SUM(A1:A2)", $content);
        $this->assertStringContainsString("'-1+1", $content);
        $this->assertStringContainsString("'@SUM(1+1)", $content);
        $this->assertStringContainsString("'\t=1+1", $content);
        $this->assertStringContainsString("'\r=1+1", $content);
        $this->assertStringContainsString("'=HYPERLINK", $content);
        $this->assertStringContainsString("'+Service0", $content);

        $this->assertStringNotContainsString(';=CMD', $content);
        $this->assertStringNotContainsString(';+SUM', $content);
        $this->assertStringNotContainsString(';-1+1', $content);
        $this->assertStringNotContainsString(';@SUM', $content);
    }

    public function test_excel_export_neutralizes_spreadsheet_formula_injection(): void
    {
        $evilCustomer = Customer::factory()->create([
            'name' => '=CMD|"/C calc"!A0',
            'phone' => '+6281234567890',
        ]);

        $evilService = Service::factory()->create([
            'name' => '@DangerousService',
            'price' => 5000,
            'unit' => 'kg',
        ]);

        $tx = Transaction::factory()->create([
            'customer_id' => $evilCustomer->id,
            'created_by' => $this->admin->id,
            'total_amount' => 10000,
            'created_at' => now(),
        ]);

        TransactionDetail::create([
            'transaction_id' => $tx->id,
            'service_id' => $evilService->id,
            'weight' => 2.0,
            'unit_price' => 5000,
            'subtotal' => 10000,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.reports.export.excel'));
        $response->assertOk();

        $response->assertSee("'=CMD");
        $response->assertSee("'+6281234567890");
        $response->assertSee("'@DangerousService");

        $response->assertDontSee('<td class="td-cell">=CMD', false);
        $response->assertDontSee('>+6281234567890<', false);
        $response->assertDontSee('<td class="td-cell">@DangerousService', false);
    }

    public function test_report_summary_cards_follow_search_status_and_payment_filters(): void
    {
        Carbon::setTestNow('2026-12-03 10:00:00');

        try {
            $otherCustomer = Customer::factory()->create([
                'name' => 'Siti Aminah',
                'phone' => '089876543210',
            ]);

            $expressService = Service::factory()->create([
                'name' => 'Cuci Kilat Express',
                'price' => 20000,
                'unit' => 'kg',
                'estimated_duration' => 6,
                'service_type' => 'kilat',
                'is_express' => true,
            ]);

            // Budi - TRX-A: Rp 50.000 Lunas Tunai (created 2026-12-01, paid 2026-12-03)
            $budiPaid = Transaction::factory()->create([
                'customer_id' => $this->customer->id,
                'created_by' => $this->admin->id,
                'transaction_code' => 'TRX-SEARCH-A',
                'total_amount' => 50000,
                'status' => TransactionStatus::Selesai,
                'created_at' => Carbon::parse('2026-12-01 09:00:00'),
            ]);
            TransactionDetail::create([
                'transaction_id' => $budiPaid->id,
                'service_id' => $this->service->id,
                'weight' => 5.0,
                'unit_price' => 10000,
                'subtotal' => 50000,
            ]);
            LaundryStatusHistory::create([
                'transaction_id' => $budiPaid->id,
                'status' => TransactionStatus::Selesai,
                'changed_by' => $this->admin->id,
                'changed_at' => Carbon::parse('2026-12-01 19:00:00'),
            ]);
            Payment::create([
                'transaction_id' => $budiPaid->id,
                'amount' => 50000,
                'payment_type' => 'Pembayaran Penuh',
                'method' => 'Tunai',
                'verification_status' => 'Tidak Diperlukan',
                'paid_at' => Carbon::parse('2026-12-03 08:00:00'),
                'created_by' => $this->admin->id,
            ]);

            // Budi - TRX-B: Rp 40.000 DP QRIS Rp 15.000 (sisa piutang Rp 25.000)
            $budiPartial = Transaction::factory()->create([
                'customer_id' => $this->customer->id,
                'created_by' => $this->admin->id,
                'transaction_code' => 'TRX-SEARCH-B',
                'total_amount' => 40000,
                'status' => TransactionStatus::Diproses,
                'created_at' => Carbon::parse('2026-12-02 10:00:00'),
            ]);
            Payment::create([
                'transaction_id' => $budiPartial->id,
                'amount' => 15000,
                'payment_type' => 'DP',
                'method' => 'QRIS',
                'verification_status' => 'Terverifikasi',
                'paid_at' => Carbon::parse('2026-12-02 10:05:00'),
                'created_by' => $this->admin->id,
            ]);

            // Budi - TRX-BATAL: Dibatalkan (punya pembayaran Rp 10.000, tidak boleh masuk Omzet/Tagihan/Piutang)
            $budiCancelled = Transaction::factory()->create([
                'customer_id' => $this->customer->id,
                'created_by' => $this->admin->id,
                'transaction_code' => 'TRX-SEARCH-BATAL',
                'total_amount' => 10000,
                'status' => TransactionStatus::Dibatalkan,
                'created_at' => Carbon::parse('2026-12-02 12:00:00'),
            ]);
            Payment::create([
                'transaction_id' => $budiCancelled->id,
                'amount' => 10000,
                'payment_type' => 'Pembayaran Penuh',
                'method' => 'Tunai',
                'verification_status' => 'Tidak Diperlukan',
                'paid_at' => Carbon::parse('2026-12-02 12:05:00'),
                'created_by' => $this->admin->id,
            ]);

            // Siti - TRX-C: Rp 100.000 Lunas Transfer (tidak boleh terbawa saat filter Budi)
            $sitiPaid = Transaction::factory()->create([
                'customer_id' => $otherCustomer->id,
                'created_by' => $this->admin->id,
                'transaction_code' => 'TRX-SEARCH-C',
                'total_amount' => 100000,
                'status' => TransactionStatus::Selesai,
                'created_at' => Carbon::parse('2026-12-02 11:00:00'),
            ]);
            TransactionDetail::create([
                'transaction_id' => $sitiPaid->id,
                'service_id' => $expressService->id,
                'weight' => 5.0,
                'unit_price' => 20000,
                'subtotal' => 100000,
            ]);
            LaundryStatusHistory::create([
                'transaction_id' => $sitiPaid->id,
                'status' => TransactionStatus::Selesai,
                'changed_by' => $this->admin->id,
                'changed_at' => Carbon::parse('2026-12-02 15:00:00'),
            ]);
            Payment::create([
                'transaction_id' => $sitiPaid->id,
                'amount' => 100000,
                'payment_type' => 'Pembayaran Penuh',
                'method' => 'Transfer',
                'verification_status' => 'Terverifikasi',
                'paid_at' => Carbon::parse('2026-12-02 11:05:00'),
                'created_by' => $this->admin->id,
            ]);

            // 1. Filter pencarian nama pelanggan (case-insensitive)
            $searchBudi = $this->actingAs($this->admin)->get(route('admin.reports.index', [
                'start_date' => '2026-12-01',
                'end_date' => '2026-12-03',
                'search' => 'budi',
            ]));

            $searchBudi->assertOk();
            $budiSummary = $searchBudi->viewData('summary');
            $this->assertSame(3, $budiSummary['total_transactions']);
            $this->assertSame(90000.0, $budiSummary['total_billed']);
            $this->assertSame(65000.0, $budiSummary['total_revenue']);
            $this->assertSame(25000.0, $budiSummary['total_receivables']);
            $this->assertSame(45000.0, $budiSummary['average_ticket']);
            $this->assertSame([
                'Tunai' => 50000.0,
                'Transfer' => 0.0,
                'QRIS' => 15000.0,
            ], $budiSummary['payment_methods']);
            $this->assertCount(1, $budiSummary['service_durations']);
            $this->assertSame($this->service->id, $budiSummary['service_durations'][0]['service_id']);
            $searchBudi->assertSee('Rp 65.000');
            $searchBudi->assertSee('Rp 90.000');
            $searchBudi->assertSee('Rp 25.000');

            // 2. Filter pencarian kode nota + rentang tanggal saat dibuat (pembayaran terjadi 2 hari kemudian)
            $searchCode = $this->actingAs($this->admin)->get(route('admin.reports.index', [
                'start_date' => '2026-12-01',
                'end_date' => '2026-12-01',
                'search' => 'trx-search-a',
            ]));

            $searchCode->assertOk();
            $codeSummary = $searchCode->viewData('summary');
            $this->assertSame(1, $codeSummary['total_transactions']);
            $this->assertSame(50000.0, $codeSummary['total_billed']);
            $this->assertSame(50000.0, $codeSummary['total_revenue']);
            $this->assertSame(0.0, $codeSummary['total_receivables']);

            // 3. Filter status cucian + status pembayaran tetap menyaring Omzet Masuk & Piutang
            $filterDp = $this->actingAs($this->admin)->get(route('admin.reports.index', [
                'start_date' => '2026-12-01',
                'end_date' => '2026-12-03',
                'status' => TransactionStatus::Diproses->value,
                'payment_status' => 'DP',
            ]));

            $filterDp->assertOk();
            $dpSummary = $filterDp->viewData('summary');
            $this->assertSame(1, $dpSummary['total_transactions']);
            $this->assertSame(40000.0, $dpSummary['total_billed']);
            $this->assertSame(15000.0, $dpSummary['total_revenue']);
            $this->assertSame(25000.0, $dpSummary['total_receivables']);
            $this->assertEmpty($dpSummary['service_durations']);

            // 4. Ekspor Excel dengan filter pencarian menggunakan summary yang sama
            $excelFiltered = $this->actingAs($this->admin)->get(route('admin.reports.export.excel', [
                'start_date' => '2026-12-01',
                'end_date' => '2026-12-03',
                'search' => 'budi',
            ]));
            $excelFiltered->assertOk();
            $excelFiltered->assertSee('Rp 65.000');
            $excelFiltered->assertSee('Rp 25.000');
            $excelFiltered->assertDontSee('TRX-SEARCH-C');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_reports_index_shows_validation_error_and_empty_results_when_date_range_is_reversed(): void
    {
        Transaction::factory()->create(['customer_id' => $this->customer->id, 'created_by' => $this->staff->id, 'created_at' => '2026-12-01']);
        $this->actingAs($this->admin)->get(route('admin.reports.index', ['start_date' => '2026-12-10', 'end_date' => '2026-12-01']))
            ->assertOk()->assertSee('Tanggal akhir tidak boleh lebih awal dari tanggal mulai.')
            ->assertSee('aria-describedby="report-date-error"', false)->assertSee('aria-invalid="true"', false)
            ->assertSee('value="2026-12-10"', false)->assertSee('value="2026-12-01"', false)
            ->assertViewHas('transactions', fn ($items): bool => $items->total() === 0)
            ->assertViewHas('summary', fn (array $summary): bool => $summary['total_transactions'] === 0);
        $this->get(route('admin.reports.index', ['start_date' => '2026-02-30']))->assertOk()->assertSee('id="report-date-error"', false);
        $this->get(route('admin.reports.index', ['start_date' => '2026-12-01', 'end_date' => '2026-12-01']))
            ->assertOk()->assertDontSee('id="report-date-error"', false)->assertViewHas('transactions', fn ($items): bool => $items->total() === 1);
    }

    public function test_reports_exports_reject_reversed_date_range_with_validation_errors(): void
    {
        $dates = ['start_date' => '2026-12-10', 'end_date' => '2026-12-01'];
        foreach (['pdf', 'excel', 'csv'] as $format) {
            $this->actingAs($this->admin)->get(route('admin.reports.export.'.$format, $dates))
                ->assertRedirect(route('admin.reports.index', $dates))->assertSessionHasErrors('end_date');
        }
    }
}
