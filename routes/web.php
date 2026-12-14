<?php

use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Customer\ComplaintController as CustomerComplaintController;
use App\Http\Controllers\Customer\PaymentProofController as CustomerPaymentProofController;
use App\Http\Controllers\Customer\ProfileController as CustomerProfileController;
use App\Http\Controllers\Customer\TransactionController as CustomerTransactionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\Staff\ComplaintController as StaffComplaintController;
use App\Http\Controllers\Staff\CustomerController;
use App\Http\Controllers\Staff\PaymentController;
use App\Http\Controllers\Staff\TransactionController as StaffTransactionController;
use App\Http\Controllers\TransactionLookupController;
use App\Models\Service;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

// Rute SEO Publik: robots.txt & sitemap.xml (Domain Kanonik non-www)
Route::get('/robots.txt', function () {
    $canonicalBase = config('app.canonical_url', 'https://portal-cuciin.web.id');
    $content = implode("\n", [
        'User-agent: *',
        'Allow: /',
        '',
        "Sitemap: {$canonicalBase}/sitemap.xml",
        '',
    ]);

    return response($content, 200, [
        'Content-Type' => 'text/plain; charset=UTF-8',
    ]);
})->name('seo.robots');

Route::get('/sitemap.xml', function () {
    $canonicalBase = config('app.canonical_url', 'https://portal-cuciin.web.id');

    return response()
        ->view('seo.sitemap', ['canonicalBase' => $canonicalBase], 200)
        ->header('Content-Type', 'application/xml; charset=UTF-8');
})->name('seo.sitemap');

// Rute Publik: Lacak Cucian / Cek Transaksi Menggunakan Kode Nota (Tanpa Login)
Route::get('/lookup', [TransactionLookupController::class, 'index'])
    ->middleware('throttle:lookup')
    ->name('transactions.lookup');
Route::post('/lookup/payment-proof', [TransactionLookupController::class, 'storePaymentProof'])
    ->middleware('throttle:10,1')
    ->name('transactions.lookup.payment-proof');

// Rute Home / Root: Mengarahkan pengguna sesuai status login & role
Route::get('/', function () {
    if (Auth::check()) {
        $user = Auth::user();

        if ($user->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        if ($user->role === 'staff') {
            return redirect()->route('staff.dashboard');
        }

        if ($user->role === 'customer') {
            return redirect()->route('customer.dashboard');
        }
    }

    try {
        $calculatorServices = Schema::hasTable('services')
            ? Service::active()
                ->orderBy('is_express')
                ->orderBy('price')
                ->orderBy('name')
                ->get()
            : collect();
    } catch (Throwable) {
        $calculatorServices = collect();
    }

    return view('welcome', compact('calculatorServices'));
})->name('home');

// Rute Autentikasi Pengguna Tamu (Guest)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])
        ->name('login');

    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');

    Route::get('/register', [RegisterController::class, 'create'])
        ->name('register');

    Route::post('/register', [RegisterController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('register.store');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])
        ->name('password.request');

    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('/reset-password', [ResetPasswordController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.update');

    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])
        ->middleware('throttle:10,1')
        ->name('auth.google.redirect');

    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
        ->middleware('throttle:10,1')
        ->name('auth.google.callback');
});

// Rute Khusus Pengguna Terautentikasi & Aktif
Route::middleware(['auth', 'active'])->group(function () {

    // Logout
    Route::post('/logout', [LoginController::class, 'destroy'])
        ->name('logout');

    // Shortcut dashboard umum sesuai role
    Route::get('/dashboard', function () {
        return match (Auth::user()->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'staff' => redirect()->route('staff.dashboard'),
            'customer' => redirect()->route('customer.dashboard'),
            default => redirect()->route('login'),
        };
    })->name('dashboard');

    // Akses Berkas Foto Komplain Privat (Otorisasi Anti-IDOR via ComplaintPolicy)
    Route::get('/complaints/{complaint}/photo', [CustomerComplaintController::class, 'photo'])
        ->name('complaints.photo');

    // =========================================================
    // AREA ADMINISTRATOR
    // =========================================================
    Route::middleware('role:admin')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('/dashboard', [DashboardController::class, 'admin'])
                ->name('dashboard');

            // Pengelolaan Pengguna & Hak Akses (Milestone 2 Maulana)
            Route::patch('/users/{user}/toggle-status', [AdminUserController::class, 'toggleStatus'])
                ->name('users.toggle-status');

            Route::resource('users', AdminUserController::class)
                ->except(['show']);

            // Laporan Operasional & Keuangan (Ekspor PDF, Excel, CSV Streaming - Khusus Admin)
            Route::get('/reports', [ReportController::class, 'index'])
                ->name('reports.index');

            Route::get('/reports/export/pdf', [ReportController::class, 'exportPdf'])
                ->name('reports.export.pdf');

            Route::get('/reports/export/excel', [ReportController::class, 'exportExcel'])
                ->name('reports.export.excel');

            Route::get('/reports/export/csv', [ReportController::class, 'exportCsv'])
                ->name('reports.export.csv');

            // Customer (khusus prefix /admin/* untuk Administrator)
            Route::get('/customers', [CustomerController::class, 'index'])
                ->name('customers.index');

            Route::get('/customers/import/template', [CustomerController::class, 'downloadImportTemplate'])
                ->name('customers.import.template');

            Route::post('/customers/import', [CustomerController::class, 'import'])
                ->middleware('throttle:5,1,master-data-import')
                ->name('customers.import');

            Route::post('/customers', [CustomerController::class, 'store'])
                ->name('customers.store');

            Route::put('/customers/{customer}', [CustomerController::class, 'update'])
                ->name('customers.update');

            Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])
                ->name('customers.destroy');

            // Transaksi (khusus prefix /admin/* untuk Administrator)
            Route::get('/transactions', [StaffTransactionController::class, 'index'])
                ->name('transactions.index');

            Route::get('/transactions/create', [StaffTransactionController::class, 'create'])
                ->name('transactions.create');

            Route::post('/transactions', [StaffTransactionController::class, 'store'])
                ->middleware('idempotent')
                ->name('transactions.store');

            Route::get('/transactions/{transaction}', [StaffTransactionController::class, 'show'])
                ->name('transactions.show');

            Route::get('/transactions/{transaction}/print', [StaffTransactionController::class, 'print'])
                ->name('transactions.print');

            Route::patch('/transactions/{transaction}/status', [StaffTransactionController::class, 'updateStatus'])
                ->name('transactions.status');

            Route::post('/transactions/{transaction}/payments', [PaymentController::class, 'store'])
                ->middleware('idempotent')
                ->name('transactions.payments.store');

            // Verifikasi Bukti Pembayaran Transfer/QRIS
            Route::get('/payments', [PaymentController::class, 'index'])
                ->name('payments.index');

            Route::get('/payments/{payment}', [PaymentController::class, 'show'])
                ->whereNumber('payment')
                ->name('payments.show');

            Route::get('/payments/{payment}/proof', [PaymentController::class, 'proof'])
                ->whereNumber('payment')
                ->name('payments.proof');

            Route::patch('/payments/{payment}/verify', [PaymentController::class, 'verify'])
                ->whereNumber('payment')
                ->name('payments.verify');

            // Layanan (CRUD Master Layanan untuk Admin)
            Route::get('/services', [ServiceController::class, 'index'])
                ->name('services.index');

            Route::get('/services/import/template', [ServiceController::class, 'downloadImportTemplate'])
                ->name('services.import.template');

            Route::post('/services/import', [ServiceController::class, 'import'])
                ->middleware('throttle:5,1,master-data-import')
                ->name('services.import');

            Route::post('/services', [ServiceController::class, 'store'])
                ->name('services.store');

            Route::put('/services/{service}', [ServiceController::class, 'update'])
                ->name('services.update');

            Route::patch('/services/{service}/toggle', [ServiceController::class, 'toggle'])
                ->name('services.toggle');

            Route::delete('/services/{service}', [ServiceController::class, 'destroy'])
                ->name('services.destroy');

            // Pengelolaan Pengaduan Pelanggan untuk Admin
            Route::get('/complaints', [StaffComplaintController::class, 'index'])
                ->name('complaints.index');

            Route::get('/complaints/{complaint}', [StaffComplaintController::class, 'show'])
                ->name('complaints.show');

            Route::patch('/complaints/{complaint}', [StaffComplaintController::class, 'update'])
                ->name('complaints.update');
        });

    // =========================================================
    // AREA STAFF OPERASIONAL
    // =========================================================
    Route::middleware('role:staff')
        ->prefix('staff')
        ->name('staff.')
        ->group(function () {
            Route::get('/dashboard', [DashboardController::class, 'staff'])
                ->name('dashboard');
        });

    // =========================================================
    // AREA PENGELOLAAN PELANGGAN & TRANSAKSI (ADMIN & STAFF)
    // =========================================================
    Route::middleware('role:admin,staff')->group(function () {

        // -------------------------------------------------
        // Pengelolaan untuk Staff (dapat diakses Admin juga)
        // -------------------------------------------------
        Route::prefix('staff')
            ->name('staff.')
            ->group(function () {
                // Customer
                Route::get('/customers', [CustomerController::class, 'index'])
                    ->name('customers.index');

                Route::post('/customers', [CustomerController::class, 'store'])
                    ->name('customers.store');

                Route::put('/customers/{customer}', [CustomerController::class, 'update'])
                    ->name('customers.update');

                Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])
                    ->name('customers.destroy');

                // Transaksi
                Route::get('/transactions/create', [StaffTransactionController::class, 'create'])
                    ->name('transactions.create');

                Route::get('/transactions', [StaffTransactionController::class, 'index'])
                    ->name('transactions.index');

                Route::post('/transactions', [StaffTransactionController::class, 'store'])
                    ->middleware('idempotent')
                    ->name('transactions.store');

                Route::get('/transactions/{transaction}', [StaffTransactionController::class, 'show'])
                    ->name('transactions.show');

                Route::get('/transactions/{transaction}/print', [StaffTransactionController::class, 'print'])
                    ->name('transactions.print');

                Route::patch('/transactions/{transaction}/status', [StaffTransactionController::class, 'updateStatus'])
                    ->name('transactions.status');

                Route::post('/transactions/{transaction}/payments', [PaymentController::class, 'store'])
                    ->middleware('idempotent')
                    ->name('transactions.payments.store');

                // Verifikasi Bukti Pembayaran Transfer/QRIS
                Route::get('/payments', [PaymentController::class, 'index'])
                    ->name('payments.index');

                Route::get('/payments/{payment}', [PaymentController::class, 'show'])
                    ->whereNumber('payment')
                    ->name('payments.show');

                Route::get('/payments/{payment}/proof', [PaymentController::class, 'proof'])
                    ->whereNumber('payment')
                    ->name('payments.proof');

                Route::patch('/payments/{payment}/verify', [PaymentController::class, 'verify'])
                    ->whereNumber('payment')
                    ->name('payments.verify');

                // Layanan (Katalog untuk Staff)
                Route::get('/services', [ServiceController::class, 'index'])
                    ->name('services.index');

                // Pengelolaan Pengaduan Pelanggan
                Route::get('/complaints', [StaffComplaintController::class, 'index'])
                    ->name('complaints.index');

                Route::get('/complaints/{complaint}', [StaffComplaintController::class, 'show'])
                    ->name('complaints.show');

                Route::patch('/complaints/{complaint}', [StaffComplaintController::class, 'update'])
                    ->name('complaints.update');
            });
    });

    // =========================================================
    // AREA CUSTOMER
    // =========================================================
    Route::middleware('role:customer')->group(function () {
        Route::get('/auth/google/complete-profile', [GoogleAuthController::class, 'showCompleteProfile'])
            ->name('auth.google.complete-profile');

        Route::post('/auth/google/complete-profile', [GoogleAuthController::class, 'storeCompleteProfile'])
            ->middleware('throttle:10,1')
            ->name('auth.google.complete-profile.store');
    });

    Route::middleware('role:customer')
        ->prefix('customer')
        ->name('customer.')
        ->group(function () {
            Route::get('/dashboard', [DashboardController::class, 'customer'])
                ->name('dashboard');

            Route::get('/transactions', [CustomerTransactionController::class, 'index'])
                ->name('transactions.index');

            // Unggah & lihat bukti pembayaran Transfer/QRIS
            Route::post('/transactions/{transaction}/payment-proofs', [CustomerPaymentProofController::class, 'store'])
                ->middleware('throttle:10,1')
                ->name('transactions.payment-proofs.store');

            Route::get('/payments/{payment}/proof', [CustomerPaymentProofController::class, 'show'])
                ->whereNumber('payment')
                ->name('payments.proof');

            Route::get('/complaints', [CustomerComplaintController::class, 'index'])
                ->name('complaints.index');

            Route::get('/complaints/create', [CustomerComplaintController::class, 'create'])
                ->name('complaints.create');

            Route::post('/complaints', [CustomerComplaintController::class, 'store'])
                ->name('complaints.store');

            Route::get('/complaints/{complaint}', [CustomerComplaintController::class, 'show'])
                ->name('complaints.show');

            // Profil & Keamanan Akun Customer
            Route::get('/profile', [CustomerProfileController::class, 'edit'])
                ->name('profile.edit');

            Route::patch('/profile', [CustomerProfileController::class, 'update'])
                ->name('profile.update');

            Route::patch('/profile/password', [CustomerProfileController::class, 'updatePassword'])
                ->middleware('throttle:6,1')
                ->name('profile.password.update');
        });
});
