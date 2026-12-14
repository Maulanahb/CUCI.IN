<?php

namespace App\Http\Controllers;

use App\Enums\TransactionStatus;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Transaction;
use App\Services\Reports\ServiceTurnaroundEvaluation;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as DateValidator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Tampilkan halaman rekapitulasi dan filter laporan operasional/keuangan laundry.
     */
    public function index(Request $request): View
    {
        $validator = $this->validateDateRange($request);
        $dateErrors = $validator->errors();
        $filters = $this->resolveDateFilters($request, $validator);

        $sortColumns = [
            'code' => 'transaction_code',
            'date' => 'created_at',
            'total' => 'total_amount',
            'status' => 'status',
        ];
        $sort = $request->query('sort');
        $direction = $request->query('dir');
        if (! is_string($sort) || ! isset($sortColumns[$sort]) || ! in_array($direction, ['asc', 'desc'], true)) {
            $sort = null;
            $direction = null;
        }

        if ($dateErrors->isNotEmpty()) {
            $transactions = new LengthAwarePaginator([], 0, 15);
            $summary = [
                'total_transactions' => 0,
                'total_billed' => 0,
                'total_revenue' => 0,
                'total_receivables' => 0,
                'average_ticket' => 0,
                'payment_methods' => ['Tunai' => 0, 'Transfer' => 0, 'QRIS' => 0],
                'status_breakdown' => [],
                'service_durations' => [],
                'overall_avg_duration_hours' => 0,
                'overall_on_time_percentage' => 0,
            ];
        } else {
            $summary = $this->calculateSummary($filters);
            $transactions = $this->buildReportQuery($filters)
                ->with(['customer', 'details.service', 'payments', 'creator'])
                ->when($sort !== null, fn (Builder $query) => $query->orderBy($sortColumns[$sort], $direction))
                ->orderByDesc('id')
                ->paginate(15)
                ->withQueryString();
        }

        $services = Service::query()->orderBy('name')->get();
        $statuses = TransactionStatus::cases();

        $firstTransaction = Transaction::query()->min('created_at');
        $year = now()->year;
        $firstYear = min($year - 2, $firstTransaction ? Carbon::parse($firstTransaction)->year : $year);
        $start = $filters['start_date'];
        $end = $filters['end_date'];

        return view('admin.reports.index', [
            'availableYears' => range($year, $firstYear),
            'selectedMonth' => $start?->day === 1 && $end->isSameMonth($start) && $end->day === $end->daysInMonth
                ? $start->format('Y-m') : null,
            'transactions' => $transactions,
            'summary' => $summary,
            'services' => $services,
            'statuses' => $statuses,
            'dateErrors' => $dateErrors,
            'dateInputs' => $validator->getData(),
            'sort' => $sort,
            'direction' => $direction,
            'filters' => $filters,
        ]);
    }

    /**
     * Ekspor dokumen ringkasan eksekutif siap cetak dalam format PDF via DomPDF.
     * (Sesuai P9: Dibatasi untuk dokumen ringkas 1-2 halaman, tidak membebani memori).
     */
    public function exportPdf(Request $request): Response|RedirectResponse
    {
        $validator = $this->validateDateRange($request);
        if ($validator->fails()) {
            return redirect()->route('admin.reports.index', $request->query())->withErrors($validator);
        }

        $filters = $this->resolveDateFilters($request, $validator);
        $summary = $this->calculateSummary($filters);

        // Ambil data transaksi relevan (maksimal 100 data untuk menjaga stabilitas rendering DomPDF)
        $transactions = $this->buildReportQuery($filters)
            ->with(['customer', 'details.service', 'payments', 'creator'])
            ->latest('id')
            ->limit(100)
            ->get();

        $pdf = Pdf::loadView('admin.reports.pdf', [
            'transactions' => $transactions,
            'summary' => $summary,
            'filters' => $filters,
            'generatedAt' => now()->translatedFormat('d F Y H:i'),
            'generatedBy' => auth()->user()?->name ?? 'Sistem CUCI.IN',
        ])->setPaper('a4', 'portrait');

        $fileName = sprintf(
            'Laporan-Operasional-CUCIIN-%s-sd-%s.pdf',
            $filters['start_date']->format('Ymd'),
            $filters['end_date']->format('Ymd')
        );

        if ($request->boolean('download')) {
            return $pdf->download($fileName);
        }

        return $pdf->stream($fileName);
    }

    /**
     * Ekspor lembar kerja spreadsheet Excel (.xls) analitis keuangan Owner dengan tabel terformat.
     */
    public function exportExcel(Request $request): Response|RedirectResponse
    {
        $validator = $this->validateDateRange($request);
        if ($validator->fails()) {
            return redirect()->route('admin.reports.index', $request->query())->withErrors($validator);
        }

        $filters = $this->resolveDateFilters($request, $validator);
        $summary = $this->calculateSummary($filters);

        $transactions = $this->buildReportQuery($filters)
            ->with(['customer', 'details.service', 'payments', 'creator'])
            ->latest('id')
            ->get();

        $content = view('admin.reports.excel', [
            'transactions' => $transactions,
            'summary' => $summary,
            'filters' => $filters,
            'generatedAt' => now()->translatedFormat('d F Y H:i'),
            'generatedBy' => auth()->user()?->name ?? 'Sistem CUCI.IN',
        ])->render();

        $fileName = sprintf(
            'Laporan-Keuangan-CUCIIN-%s-sd-%s.xls',
            $filters['start_date']->format('Ymd'),
            $filters['end_date']->format('Ymd')
        );

        return response($content, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    /**
     * Ekspor CSV Streaming Memory-Safe untuk Dataset Besar.
     * (Sesuai P9: Memanfaatkan response()->streamDownload() + lazyById() agar RAM server tetap stabil).
     */
    public function exportCsv(Request $request): StreamedResponse|RedirectResponse
    {
        $validator = $this->validateDateRange($request);
        if ($validator->fails()) {
            return redirect()->route('admin.reports.index', $request->query())->withErrors($validator);
        }

        $filters = $this->resolveDateFilters($request, $validator);
        $query = $this->buildReportQuery($filters);

        $fileName = sprintf(
            'Arsip-Transaksi-CUCIIN-%s-sd-%s.csv',
            $filters['start_date']->format('Ymd'),
            $filters['end_date']->format('Ymd')
        );

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');

            // Tulis UTF-8 BOM agar Excel Windows membuka simbol karakter dan nominal Rupiah dengan tepat
            fwrite($handle, "\xEF\xBB\xBF");

            // Header Baris CSV (Format Separator Titik Koma ';' ramah Microsoft Excel regional Indonesia)
            fputcsv($handle, [
                'No Nota',
                'Tanggal Masuk',
                'Nama Pelanggan',
                'No Telepon',
                'Rincian Layanan',
                'Total Volume (Kg/Pcs)',
                'Status Pengerjaan',
                'Status Pembayaran',
                'Total Tagihan (Rp)',
                'Uang Terbayar (Rp)',
                'Sisa Tagihan (Rp)',
                'Metode Pembayaran',
                'Kasir Pembuat',
            ], ';');

            // lazyById(100) menjaga penggunaan memori PHP tetap konstan bahkan untuk ribuan data
            $query->with(['customer', 'details.service', 'payments', 'creator'])
                ->lazyById(100)
                ->each(function (Transaction $transaction) use ($handle): void {
                    $servicesSummary = $transaction->details->map(function ($detail): string {
                        $name = $detail->service?->name ?? 'Layanan';
                        $unit = $detail->service?->unit ?? 'kg';

                        return "{$name} ({$detail->weight} {$unit})";
                    })->implode(', ');

                    $totalWeight = $transaction->details->sum('weight');
                    $paymentMethods = $transaction->payments->pluck('method')->unique()->implode(', ') ?: '-';

                    $statusValue = $transaction->status instanceof TransactionStatus
                        ? $transaction->status->value
                        : (string) $transaction->status;

                    fputcsv($handle, [
                        self::sanitizeSpreadsheetCell($transaction->transaction_code),
                        $transaction->created_at->format('d/m/Y H:i'),
                        self::sanitizeSpreadsheetCell($transaction->customer?->name ?? 'Pelanggan Umum'),
                        self::sanitizeSpreadsheetCell($transaction->customer?->phone ?? '-'),
                        self::sanitizeSpreadsheetCell($servicesSummary ?: 'Kiloan Reguler'),
                        $totalWeight,
                        self::sanitizeSpreadsheetCell($statusValue),
                        self::sanitizeSpreadsheetCell($transaction->payment_status),
                        (float) $transaction->total_amount,
                        (float) $transaction->total_paid,
                        (float) $transaction->remaining_amount,
                        self::sanitizeSpreadsheetCell($paymentMethods),
                        self::sanitizeSpreadsheetCell($transaction->creator?->name ?? 'Staf Kasir'),
                    ], ';');
                });

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    /**
     * Sanitasi sel spreadsheet untuk mencegah formula injection (=, +, -, @, \t, \r).
     */
    public static function sanitizeSpreadsheetCell(mixed $value): string
    {
        $text = (string) ($value ?? '');

        if ($text !== '' && (preg_match('/^[=+\-@\t\r]/', $text) === 1 || preg_match('/^\s+[=+\-@]/', $text) === 1)) {
            return "'".$text;
        }

        return $text;
    }

    private function validateDateRange(Request $request): DateValidator
    {
        $start = $request->input('start_date') ?? now()->startOfMonth()->toDateString();
        $end = $request->input('end_date') ?? now()->toDateString();

        if ($request->filled('month') && ! $request->filled('start_date') && ! $request->filled('end_date')) {
            $validator = Validator::make([
                'month' => $request->input('month'),
                'start_date' => '',
                'end_date' => '',
            ], [
                'month' => ['string', 'date_format:Y-m'],
            ], [
                'month.*' => 'Bulan tidak valid. Gunakan format YYYY-MM, misalnya 2026-01.',
            ]);

            if ($validator->fails()) {
                return $validator;
            }

            $month = Carbon::createFromFormat('!Y-m', $validator->validated()['month']);
            $start = $month->startOfMonth()->toDateString();
            $end = $month->endOfMonth()->toDateString();
        }

        return Validator::make([
            'start_date' => $start,
            'end_date' => $end,
        ], [
            'start_date' => ['bail', 'required', 'date_format:Y-m-d'],
            'end_date' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ], [
            'start_date.*' => 'Tanggal mulai tidak valid.',
            'end_date.date_format' => 'Tanggal akhir tidak valid.',
            'end_date.required' => 'Tanggal akhir tidak valid.',
            'end_date.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.',
        ]);
    }

    /**
     * Resolusi filter tanggal dengan pencegahan jebakan tanggal terpotong (endOfDay).
     *
     * @return array{start_date: ?Carbon, end_date: ?Carbon, status: ?string, payment_status: ?string, search: ?string}
     */
    protected function resolveDateFilters(Request $request, DateValidator $validator): array
    {
        $dates = $validator->passes() ? $validator->validated() : [];

        return [
            'start_date' => isset($dates['start_date']) ? Carbon::parse($dates['start_date'])->startOfDay() : null,
            'end_date' => isset($dates['end_date']) ? Carbon::parse($dates['end_date'])->endOfDay() : null,
            'status' => $request->filled('status') ? (string) $request->input('status') : null,
            'payment_status' => $request->filled('payment_status') ? (string) $request->input('payment_status') : null,
            'search' => $request->filled('search') ? trim((string) $request->input('search')) : null,
        ];
    }

    /**
     * Bangun kueri dasar transaksi dengan seluruh filter aktif.
     *
     * @param  array{start_date: Carbon, end_date: Carbon, status: ?string, payment_status: ?string, search: ?string}  $filters
     */
    protected function buildReportQuery(array $filters): Builder
    {
        $query = Transaction::query()
            ->whereBetween('created_at', [$filters['start_date'], $filters['end_date']]);

        if (! empty($filters['status']) && $filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['search'])) {
            $searchLower = mb_strtolower($filters['search']);
            $likePattern = "%{$searchLower}%";

            $query->where(function (Builder $subQuery) use ($likePattern): void {
                $subQuery->whereRaw('LOWER(transaction_code) LIKE ?', [$likePattern])
                    ->orWhereHas('customer', function (Builder $customerQuery) use ($likePattern): void {
                        $customerQuery->whereRaw('LOWER(name) LIKE ?', [$likePattern])
                            ->orWhereRaw('LOWER(phone) LIKE ?', [$likePattern]);
                    });
            });
        }

        // Filter status pembayaran via subquery korelasi
        if (! empty($filters['payment_status']) && $filters['payment_status'] !== 'all') {
            $this->applyPaymentStatusFilter($query, $filters['payment_status']);
        }

        return $query;
    }

    /**
     * Terapkan filter status pembayaran ke kueri Eloquent.
     */
    protected function applyPaymentStatusFilter(Builder $query, string $paymentStatus): void
    {
        $paidSubquery = Payment::selectRaw('COALESCE(SUM(amount), 0)')
            ->whereColumn('transaction_id', 'transactions.id')
            ->whereIn('verification_status', Payment::PAID_STATUSES);

        $activeStatusCondition = fn (Builder $q): Builder => $q->where('status', '!=', TransactionStatus::Dibatalkan->value);

        if ($paymentStatus === 'Lunas') {
            $query->where($activeStatusCondition)
                ->whereRaw("transactions.total_amount <= ({$paidSubquery->toSql()})", $paidSubquery->getBindings());
        } elseif ($paymentStatus === 'DP') {
            $query->where($activeStatusCondition)
                ->whereRaw("({$paidSubquery->toSql()}) > 0 AND ({$paidSubquery->toSql()}) < transactions.total_amount", [
                    ...$paidSubquery->getBindings(),
                    ...$paidSubquery->getBindings(),
                ]);
        } elseif ($paymentStatus === 'Belum Bayar') {
            $query->where($activeStatusCondition)
                ->whereRaw("({$paidSubquery->toSql()}) = 0", $paidSubquery->getBindings());
        } elseif ($paymentStatus === 'Perlu Refund') {
            $query->where('status', TransactionStatus::Dibatalkan->value)
                ->whereRaw("({$paidSubquery->toSql()}) > 0", $paidSubquery->getBindings());
        } elseif ($paymentStatus === 'Dibatalkan') {
            $query->where('status', TransactionStatus::Dibatalkan->value)
                ->whereRaw("({$paidSubquery->toSql()}) = 0", $paidSubquery->getBindings());
        }
    }

    /**
     * Hitung ringkasan statistik dan agregasi database dalam rentang filter.
     *
     * @param  array{start_date: Carbon, end_date: Carbon, status: ?string, payment_status: ?string, search: ?string}  $filters
     * @return array<string, mixed>
     */
    protected function calculateSummary(array $filters): array
    {
        $baseQuery = $this->buildReportQuery($filters);
        $isFilteringCancelled = ($filters['status'] ?? null) === TransactionStatus::Dibatalkan->value
            || in_array($filters['payment_status'] ?? null, ['Perlu Refund', 'Dibatalkan'], true);

        // Total transaksi yang cocok filter, namun omzet/tagihan mengecualikan status Dibatalkan
        $totalTransactions = (int) (clone $baseQuery)->count();
        $activeTransactionQuery = (clone $baseQuery)
            ->where('status', '!=', TransactionStatus::Dibatalkan->value);

        $activeStats = $isFilteringCancelled
            ? null
            : (clone $activeTransactionQuery)
                ->selectRaw('COUNT(*) as active_count, COALESCE(SUM(total_amount), 0) as total_billed')
                ->first();

        $activeTransactions = (int) ($activeStats->active_count ?? 0);
        $totalBilled = (float) ($activeStats->total_billed ?? 0);

        if ($isFilteringCancelled) {
            $totalPaidRevenue = 0.0;
            $paymentMethods = [];
        } else {
            // Agregasi pembayaran terverifikasi yang terkait transaksi hasil filter aktif
            $paidQuery = Payment::query()
                ->whereIn('verification_status', Payment::PAID_STATUSES)
                ->whereIn('transaction_id', (clone $activeTransactionQuery)->select('id'));

            $totalPaidRevenue = (float) (clone $paidQuery)->sum('amount');

            // Rincian omset per metode bayar
            $paymentMethods = (clone $paidQuery)
                ->selectRaw('method, COUNT(*) as count, COALESCE(SUM(amount), 0) as total')
                ->groupBy('method')
                ->pluck('total', 'method')
                ->toArray();
        }

        // Rincian jumlah transaksi per status cucian
        $statusBreakdown = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $receivables = max(0.0, $totalBilled - $totalPaidRevenue);

        $turnaroundEvaluator = app(ServiceTurnaroundEvaluation::class);
        $turnaround = $turnaroundEvaluator->evaluate($filters['start_date'], $filters['end_date'], $baseQuery);

        return [
            'total_transactions' => $totalTransactions,
            'total_billed' => $totalBilled,
            'total_revenue' => $totalPaidRevenue,
            'total_receivables' => $receivables,
            'average_ticket' => $activeTransactions > 0 ? $totalBilled / $activeTransactions : 0.0,
            'payment_methods' => [
                'Tunai' => (float) ($paymentMethods['Tunai'] ?? 0),
                'Transfer' => (float) ($paymentMethods['Transfer'] ?? 0),
                'QRIS' => (float) ($paymentMethods['QRIS'] ?? 0),
            ],
            'status_breakdown' => $statusBreakdown,
            'service_durations' => $turnaround['evaluations'],
            'overall_avg_duration_hours' => $turnaround['overall_avg_hours'],
            'overall_on_time_percentage' => $turnaround['overall_on_time_percentage'],
        ];
    }
}
