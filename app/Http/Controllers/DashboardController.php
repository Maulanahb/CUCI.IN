<?php

namespace App\Http\Controllers;

use App\Enums\TransactionStatus;
use App\Models\Complaint;
use App\Models\Customer;
use App\Models\LaundryStatusHistory;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Tampilkan halaman dashboard untuk Administrator.
     */
    public function admin(Request $request): View
    {
        $period = $this->resolveAdminPeriod($request);
        $start = $period['start'];
        $end = $period['end'];
        $today = $end->copy()->startOfDay();

        $periodTransactionsCount = Transaction::whereBetween('created_at', [$start, $end])->count();
        $activeServicesUsed = TransactionDetail::query()
            ->whereHas('transaction', fn (Builder $query): Builder => $query
                ->where('status', '!=', TransactionStatus::Dibatalkan->value)
                ->whereBetween('created_at', [$start, $end]))
            ->distinct('service_id')
            ->count('service_id');

        $stats = [
            'total_users' => User::count(),
            'period_users' => User::whereBetween('created_at', [$start, $end])->count(),
            'total_customers' => Customer::count(),
            'period_customers' => Customer::whereBetween('created_at', [$start, $end])->count(),
            'total_services' => Service::where('is_active', true)->count(),
            'active_services_used' => $activeServicesUsed,
            'total_transactions' => Transaction::count(),
            'period_transactions' => $periodTransactionsCount,
        ];

        $statusCounts = $this->statusCounts();

        $revenueToday = (float) Payment::paid()
            ->forActiveTransactions()
            ->whereDate('paid_at', $today)
            ->sum('amount');

        $revenueYesterday = (float) Payment::paid()
            ->forActiveTransactions()
            ->whereDate('paid_at', $today->copy()->subDay())
            ->sum('amount');

        $revenueMonth = (float) Payment::paid()
            ->forActiveTransactions()
            ->whereBetween('paid_at', [$today->copy()->startOfMonth(), $today->copy()->endOfDay()])
            ->sum('amount');

        $transactionsToday = Transaction::whereDate('created_at', $today)->count();

        [$paymentComposition, $receivables] = $this->paymentSummary($start, $end);
        $weeklyRevenue = $this->revenueSeries($period);
        $weeklyTotal = (float) $weeklyRevenue->sum('total');
        $previousStart = $period['granularity'] === 'monthly'
            ? $start->copy()->subMonths($period['points'])
            : $start->copy()->subDays($period['points']);
        $previousRevenue = (float) Payment::paid()
            ->forActiveTransactions()
            ->where('paid_at', '>=', $previousStart)
            ->where('paid_at', '<', $start)
            ->sum('amount');

        $finance = [
            'period_revenue' => $weeklyTotal,
            'period_previous_revenue' => $previousRevenue,
            'period_trend' => $previousRevenue > 0 ? ($weeklyTotal - $previousRevenue) / $previousRevenue * 100 : null,
            'period_transactions' => $periodTransactionsCount,
            'period_average_ticket' => $periodTransactionsCount > 0 ? $weeklyTotal / $periodTransactionsCount : 0.0,
            'today' => $revenueToday,
            'month' => $revenueMonth,
            'receivables' => $receivables,
            'transactions_today' => $transactionsToday,
            'average_ticket' => $transactionsToday > 0 ? $revenueToday / $transactionsToday : 0.0,
            'trend' => $revenueYesterday > 0
                ? (($revenueToday - $revenueYesterday) / $revenueYesterday) * 100
                : null,
        ];

        $paymentTotal = array_sum($paymentComposition);
        $paymentBreakdown = collect([
            'Lunas' => ['color' => '#10b981', 'dot' => 'bg-emerald-500'],
            'DP' => ['color' => '#f59e0b', 'dot' => 'bg-amber-500'],
            'Belum Bayar' => ['color' => '#f43f5e', 'dot' => 'bg-rose-500'],
        ])->map(fn (array $meta, string $status): array => [
            'status' => $status,
            'count' => $paymentComposition[$status],
            'percentage' => $paymentTotal > 0
                ? round(($paymentComposition[$status] / $paymentTotal) * 100, 1)
                : 0.0,
            ...$meta,
        ])->values();

        [$methodBreakdown, $methodTotal] = $this->paymentMethodBreakdown($start, $end);

        $topServices = $this->topServices($start, $end);

        $recentTransactions = Transaction::with(['customer', 'details.service'])
            ->latest('id')
            ->take(5)
            ->get();

        $activeServices = Service::where('is_active', true)
            ->latest('id')
            ->take(4)
            ->get();

        $recentActivities = $this->recentActivities();
        $recentCustomers = $this->recentCustomers(5, $start, $end);

        return view('admin.dashboard', compact(
            'stats',
            'statusCounts',
            'finance',
            'period',
            'weeklyRevenue',
            'weeklyTotal',
            'paymentBreakdown',
            'paymentTotal',
            'methodBreakdown',
            'methodTotal',
            'topServices',
            'recentTransactions',
            'activeServices',
            'recentActivities',
            'recentCustomers',
        ));
    }

    /**
     * Jumlah transaksi per status dalam satu kueri.
     *
     * @return array{diterima: int, diproses: int, selesai: int, diambil: int}
     */
    private function statusCounts(?Carbon $start = null, ?Carbon $end = null): array
    {
        $counts = Transaction::toBase()
            ->when($start && $end, fn ($query) => $query->whereBetween('created_at', [$start, $end]))
            ->selectRaw(
                'count(case when status = ? then 1 end) as diterima, '
                .'count(case when status = ? then 1 end) as diproses, '
                .'count(case when status = ? then 1 end) as selesai, '
                .'count(case when status = ? then 1 end) as diambil',
                [
                    TransactionStatus::Diterima->value,
                    TransactionStatus::Diproses->value,
                    TransactionStatus::Selesai->value,
                    TransactionStatus::Diambil->value,
                ]
            )
            ->first();

        return [
            'diterima' => (int) ($counts->diterima ?? 0),
            'diproses' => (int) ($counts->diproses ?? 0),
            'selesai' => (int) ($counts->selesai ?? 0),
            'diambil' => (int) ($counts->diambil ?? 0),
        ];
    }

    /**
     * Pembaruan status terbaru beserta status sebelumnya untuk kebutuhan feed dashboard.
     *
     * @return Collection<int, LaundryStatusHistory>
     */
    private function recentActivities(int $limit = 5, ?Carbon $start = null, ?Carbon $end = null): Collection
    {
        $activities = LaundryStatusHistory::with([
            'changedBy:id,name',
            'transaction:id,transaction_code,customer_id',
            'transaction.customer:id,name',
            'transaction.statusHistories:id,transaction_id,status',
        ])
            ->when($start && $end, fn (Builder $query): Builder => $query->whereBetween('changed_at', [$start, $end]))
            ->latest('changed_at')
            ->latest('id')
            ->take($limit)
            ->get();

        $activities->each(function (LaundryStatusHistory $activity): void {
            $activity->previous_status = $activity->transaction?->statusHistories
                ->where('id', '<', $activity->id)
                ->sortByDesc('id')
                ->first()?->status;
        });

        return $activities;
    }

    /**
     * Pelanggan terbaru beserta jumlah transaksinya.
     *
     * @return Collection<int, Customer>
     */
    private function recentCustomers(int $limit = 5, ?Carbon $start = null, ?Carbon $end = null): Collection
    {
        return Customer::withCount('transactions')
            ->when($start && $end, fn (Builder $query): Builder => $query->whereBetween('created_at', [$start, $end]))
            ->latest('created_at')
            ->latest('id')
            ->take($limit)
            ->get();
    }

    /**
     * Warna metode pembayaran yang konsisten di seluruh dashboard.
     */
    private function paymentMethodColor(string $method): string
    {
        return match ($method) {
            'Tunai' => 'bg-emerald-500',
            'Transfer' => 'bg-brand-500',
            default => 'bg-indigo-500',
        };
    }

    /**
     * Susun rincian nominal pembayaran per metode dari total yang sudah dikelompokkan.
     *
     * @param  Collection<string, float>  $totals
     * @return Collection<int, array{method: string, total: float, percentage: float, bar_class: string}>
     */
    private function methodBreakdown(Collection $totals): Collection
    {
        $grandTotal = (float) $totals->sum();

        return collect(['Tunai', 'Transfer', 'QRIS'])->map(fn (string $method): array => [
            'method' => $method,
            'total' => (float) ($totals[$method] ?? 0),
            'percentage' => $grandTotal > 0
                ? round(((float) ($totals[$method] ?? 0) / $grandTotal) * 100, 1)
                : 0.0,
            'bar_class' => $this->paymentMethodColor($method),
        ]);
    }

    /**
     * Hitung piutang seluruh transaksi non-batal dan komposisi pembayaran periode aktif.
     *
     * @return array{0: array<string, int>, 1: float}
     */
    private function paymentSummary(?Carbon $start = null, ?Carbon $end = null): array
    {
        $composition = ['Lunas' => 0, 'DP' => 0, 'Belum Bayar' => 0];
        $receivables = 0.0;

        Transaction::query()
            ->where('status', '!=', TransactionStatus::Dibatalkan->value)
            ->select(['id', 'total_amount', 'created_at'])
            ->withSum(['payments as paid_sum' => fn (Builder $query): Builder => $query->paid()], 'amount')
            ->chunkById(200, function (Collection $transactions) use (&$composition, &$receivables, $start, $end): void {
                foreach ($transactions as $transaction) {
                    $total = (float) $transaction->total_amount;
                    $paid = (float) ($transaction->paid_sum ?? 0);
                    $remaining = max(0.0, $total - $paid);
                    $receivables += $remaining;

                    if (($start && $transaction->created_at < $start) || ($end && $transaction->created_at > $end)) {
                        continue;
                    }

                    if ($total > 0 && $remaining <= 0) {
                        $composition['Lunas']++;
                    } elseif ($paid > 0) {
                        $composition['DP']++;
                    } else {
                        $composition['Belum Bayar']++;
                    }
                }
            });

        return [$composition, $receivables];
    }

    /**
     * @return array{key: string, label: string, short_label: string, range_label: string, empty_message: string, granularity: string, options: array<string, string>, start: Carbon, end: Carbon, points: int}
     */
    private function resolveAdminPeriod(Request $request): array
    {
        $options = [
            'weekly' => '7 Hari',
            'monthly' => '30 Hari',
            '3_months' => '3 Bulan',
            '6_months' => '6 Bulan',
            '1_year' => '1 Tahun',
        ];
        $key = $request->query('period');
        if (! is_string($key) || ! isset($options[$key])) {
            $key = 'weekly';
        }

        $points = match ($key) {
            'monthly' => 30,
            '3_months' => 3,
            '6_months' => 6,
            '1_year' => 12,
            default => 7,
        };
        $byMonth = in_array($key, ['3_months', '6_months', '1_year'], true);
        $end = today()->locale('id')->endOfDay();
        $start = $end->copy()->startOfDay();
        if ($byMonth) {
            $start->startOfMonth()->subMonths($points - 1);
        } else {
            $start->subDays($points - 1);
        }

        $shortLabel = $options[$key];
        $label = $shortLabel.' Terakhir';

        return [
            'key' => $key,
            'label' => $label,
            'short_label' => $shortLabel,
            'range_label' => $start->translatedFormat('d M Y').' - '.$end->translatedFormat('d M Y'),
            'empty_message' => 'Belum ada pembayaran sah '.strtolower($label).'.',
            'granularity' => $byMonth ? 'monthly' : 'daily',
            'options' => $options,
            'start' => $start,
            'end' => $end,
            'points' => $points,
        ];
    }

    /**
     * @param  array{key: string, start: Carbon, end: Carbon, granularity: string, points: int}  $period
     * @return Collection<int, array{date: string, label: string, full_label: string, total: float, height: float}>
     */
    private function revenueSeries(array $period): Collection
    {
        $byMonth = $period['granularity'] === 'monthly';
        $bucket = $byMonth ? match (Payment::query()->getConnection()->getDriverName()) {
            'pgsql' => "to_char(paid_at, 'YYYY-MM')",
            'mysql', 'mariadb' => "date_format(paid_at, '%Y-%m')",
            default => "strftime('%Y-%m', paid_at)",
        } : 'date(paid_at)';

        $totals = Payment::paid()
            ->forActiveTransactions()
            ->whereBetween('paid_at', [$period['start'], $period['end']])
            ->selectRaw("{$bucket} as bucket, sum(amount) as total")
            ->groupBy('bucket')
            ->toBase()
            ->pluck('total', 'bucket');

        $series = collect(range(0, $period['points'] - 1))->map(function (int $index) use ($period, $byMonth, $totals): array {
            $date = $period['start']->copy();
            $byMonth ? $date->addMonths($index) : $date->addDays($index);
            $key = $date->format($byMonth ? 'Y-m' : 'Y-m-d');

            return [
                'date' => $date->toDateString(),
                'label' => $date->translatedFormat($byMonth ? 'M' : 'D'),
                'full_label' => $date->translatedFormat($byMonth ? 'F Y' : 'd/m'),
                'total' => (float) ($totals[$key] ?? 0),
            ];
        });

        $maxRevenue = (float) $series->max('total');

        return $series->map(function (array $day) use ($maxRevenue): array {
            $day['height'] = $maxRevenue > 0 && $day['total'] > 0
                ? max(2.0, ($day['total'] / $maxRevenue) * 100)
                : 0.0;

            return $day;
        });
    }

    /**
     * Komposisi nominal pembayaran sah per metode dalam periode aktif.
     *
     * @return array{0: Collection<int, array{method: string, total: float, percentage: float, bar_class: string}>, 1: float}
     */
    private function paymentMethodBreakdown(Carbon $start, Carbon $end): array
    {
        $totals = Payment::paid()
            ->forActiveTransactions()
            ->whereBetween('paid_at', [$start, $end])
            ->selectRaw('method, sum(amount) as total')
            ->groupBy('method')
            ->toBase()
            ->pluck('total', 'method');

        return [$this->methodBreakdown($totals), (float) $totals->sum()];
    }

    /**
     * Lima layanan dengan kontribusi pendapatan tertinggi dalam periode aktif.
     *
     * @return Collection<int, object{service_name: string, quantity: float, revenue: float, share: float}>
     */
    private function topServices(Carbon $start, Carbon $end): Collection
    {
        $topServices = TransactionDetail::query()
            ->join('transactions', 'transactions.id', '=', 'transaction_details.transaction_id')
            ->join('services', 'services.id', '=', 'transaction_details.service_id')
            ->where('transactions.status', '!=', TransactionStatus::Dibatalkan->value)
            ->whereBetween('transactions.created_at', [$start, $end])
            ->groupBy('services.id', 'services.name')
            ->selectRaw(
                'services.name as service_name, '
                .'sum(transaction_details.weight) as quantity, '
                .'sum(transaction_details.subtotal) as revenue'
            )
            ->orderByDesc('revenue')
            ->limit(5)
            ->get();

        $maxRevenue = (float) ($topServices->max('revenue') ?? 0);

        return $topServices->map(function (object $service) use ($maxRevenue): object {
            $service->quantity = (float) $service->quantity;
            $service->revenue = (float) $service->revenue;
            $service->share = $maxRevenue > 0 ? ($service->revenue / $maxRevenue) * 100 : 0.0;

            return $service;
        });
    }

    /**
     * Tampilkan halaman dashboard untuk Staff.
     */
    public function staff(): View
    {
        $today = today();
        $statusCounts = $this->statusCounts();

        $overdueCounts = Transaction::toBase()
            ->whereIn('status', [
                TransactionStatus::Diterima->value,
                TransactionStatus::Diproses->value,
            ])
            ->whereNotNull('estimated_completed_at')
            ->where('estimated_completed_at', '<', now())
            ->selectRaw(
                'count(case when status = ? then 1 end) as diterima, '
                .'count(case when status = ? then 1 end) as diproses',
                [
                    TransactionStatus::Diterima->value,
                    TransactionStatus::Diproses->value,
                ]
            )
            ->first();

        $overdueByStatus = [
            'diterima' => (int) ($overdueCounts->diterima ?? 0),
            'diproses' => (int) ($overdueCounts->diproses ?? 0),
        ];

        $todayTransactions = Transaction::query()
            ->whereDate('created_at', $today)
            ->where('status', '!=', TransactionStatus::Dibatalkan->value)
            ->select(['id', 'total_amount', 'created_at'])
            ->withSum(['payments as paid_sum' => fn (Builder $query): Builder => $query->paid()], 'amount')
            ->get();

        $paidTodayCount = 0;
        $unpaidTodayCount = 0;

        foreach ($todayTransactions as $transaction) {
            $total = (float) $transaction->total_amount;
            $paid = (float) ($transaction->paid_sum ?? 0);

            if ($total > 0 && $paid >= $total) {
                $paidTodayCount++;
            } else {
                $unpaidTodayCount++;
            }
        }

        $cashByMethod = Payment::paid()
            ->forActiveTransactions()
            ->whereDate('paid_at', $today)
            ->get(['method', 'amount'])
            ->groupBy('method')
            ->map(fn (Collection $payments): float => (float) $payments->sum('amount'));

        $cashBreakdown = $this->methodBreakdown($cashByMethod);
        $cashTotal = (float) $cashByMethod->sum();

        $queueTransactions = Transaction::query()
            ->with(['customer'])
            ->withSum(['payments as paid_sum' => fn (Builder $query): Builder => $query->paid()], 'amount')
            ->whereIn('status', [
                TransactionStatus::Diterima->value,
                TransactionStatus::Diproses->value,
                TransactionStatus::Selesai->value,
            ])
            ->orderByRaw(
                'case when status in (?, ?) and estimated_completed_at is not null and estimated_completed_at < ? then 0 else 1 end',
                [
                    TransactionStatus::Diterima->value,
                    TransactionStatus::Diproses->value,
                    now(),
                ]
            )
            ->orderByRaw('case when estimated_completed_at is null then 1 else 0 end')
            ->orderBy('estimated_completed_at')
            ->orderByDesc('id')
            ->paginate(6, ['*'], 'queue_page')
            ->withQueryString();

        $queueTransactions->getCollection()->transform(function (Transaction $transaction): Transaction {
            $status = $transaction->status instanceof TransactionStatus
                ? $transaction->status->value
                : (string) $transaction->status;

            $total = (float) $transaction->total_amount;
            $paid = (float) ($transaction->paid_sum ?? 0);

            $transaction->queue_payment_status = match (true) {
                $total > 0 && $paid >= $total => 'Lunas',
                $paid > 0 => 'DP',
                default => 'Belum Bayar',
            };

            $transaction->queue_is_overdue = $transaction->estimated_completed_at !== null
                && $transaction->estimated_completed_at->isPast()
                && in_array($status, [
                    TransactionStatus::Diterima->value,
                    TransactionStatus::Diproses->value,
                ], true);

            $transaction->queue_hours = $transaction->estimated_completed_at !== null
                ? (int) ceil(abs(now()->diffInHours($transaction->estimated_completed_at)))
                : null;

            return $transaction;
        });

        $stats = [
            'transactions_today' => $todayTransactions->count(),
            'in_progress' => $statusCounts['diterima'] + $statusCounts['diproses'],
            'overdue' => $overdueByStatus['diterima'] + $overdueByStatus['diproses'],
            'ready_for_pickup' => $statusCounts['selesai'],
        ];

        $activeServices = Service::where('is_active', true)
            ->latest('id')
            ->take(4)
            ->get();

        $recentActivities = $this->recentActivities();
        $recentCustomers = $this->recentCustomers();

        return view('staff.dashboard', compact(
            'stats',
            'statusCounts',
            'overdueByStatus',
            'queueTransactions',
            'cashBreakdown',
            'cashTotal',
            'paidTodayCount',
            'unpaidTodayCount',
            'activeServices',
            'recentActivities',
            'recentCustomers',
        ));
    }

    /**
     * Tampilkan halaman dashboard untuk Pelanggan (Customer).
     */
    public function customer(Request $request): View
    {
        /** @var User $user */
        $user = auth()->user();
        /** @var Customer|null $customer */
        $customer = $user->customer;

        if (! $customer) {
            return view('customer.dashboard', [
                'customer' => null,
                'activeTransactions' => new LengthAwarePaginator([], 0, 3, 1, [
                    'path' => $request->url(),
                    'pageName' => 'active_page',
                ]),
                'recentTransactions' => collect(),
                'activeComplaints' => collect(),
                'selectedTransaction' => null,
                'stats' => [
                    'active_count' => 0,
                    'unpaid_amount' => 0.0,
                    'total_count' => 0,
                    'active_complaints_count' => 0,
                ],
            ]);
        }

        // 1. Cucian Aktif (Prioritas Selesai/Siap Diambil -> Diproses -> Diterima, terbaru lebih dulu, 3 per halaman)
        $activeTransactions = $customer->transactions()
            ->with(['payments', 'details.service'])
            ->whereIn('status', [
                TransactionStatus::Selesai->value,
                TransactionStatus::Diproses->value,
                TransactionStatus::Diterima->value,
            ])
            ->orderByRaw(
                'case when status = ? then 0 when status = ? then 1 else 2 end',
                [
                    TransactionStatus::Selesai->value,
                    TransactionStatus::Diproses->value,
                ]
            )
            ->orderByDesc('id')
            ->paginate(3, ['*'], 'active_page')
            ->appends($request->except(['active_page', 'selected']))
            ->fragment('cucian-aktif');

        $allTransactions = $customer->transactions()
            ->with('payments')
            ->latest('id')
            ->get();

        // 2. Transaksi Terakhir (5 transaksi terbaru)
        $recentTransactions = $allTransactions->take(5);

        // 3. Kalkulasi statistik ringkasan transaksi
        $unpaidAmount = 0.0;
        foreach ($allTransactions as $trx) {
            $status = $trx->status instanceof TransactionStatus ? $trx->status->value : (string) $trx->status;
            if ($status === 'Dibatalkan') {
                continue;
            }

            $paid = $trx->total_paid;
            $remaining = max(0.0, (float) $trx->total_amount - $paid);
            if ($remaining > 0) {
                $unpaidAmount += $remaining;
            }
        }

        // 4. Data Pengaduan Customer (Sesuai FR-27)
        $customerComplaints = Complaint::query()
            ->whereHas('transaction', function ($q) use ($customer) {
                $q->where('customer_id', $customer->id);
            })
            ->with(['transaction', 'handler'])
            ->latest('id')
            ->get();

        $activeComplaints = $customerComplaints->whereIn('status', ['Menunggu', 'Diproses'])->values();

        $stats = [
            'active_count' => $activeTransactions->total(),
            'unpaid_amount' => $unpaidAmount,
            'total_count' => $allTransactions->count(),
            'active_complaints_count' => $activeComplaints->count(),
            'total_complaints_count' => $customerComplaints->count(),
        ];

        // 5. Detail transaksi terpilih di slide-over Beranda (terotorisasi milik customer aktif)
        $selectedCode = trim((string) $request->query('selected', ''));
        $selectedTransaction = null;

        if ($selectedCode !== '') {
            $selectedTransaction = $customer->transactions()
                ->with(['payments', 'details.service'])
                ->where('transaction_code', $selectedCode)
                ->first();
        }

        return view('customer.dashboard', [
            'customer' => $customer,
            'activeTransactions' => $activeTransactions,
            'recentTransactions' => $recentTransactions,
            'activeComplaints' => $activeComplaints,
            'recentComplaints' => $customerComplaints->take(3),
            'selectedTransaction' => $selectedTransaction,
            'stats' => $stats,
        ]);
    }
}
