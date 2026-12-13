<?php

namespace Tests\Feature;

use App\Enums\TransactionStatus;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffTransactionPageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Guest ditolak dan diarahkan ke login saat mengakses halaman form atau detail transaksi.
     */
    public function test_guest_is_redirected_to_login_from_create_and_show(): void
    {
        $customer = Customer::factory()->create();
        $staff = User::factory()->staff()->create();
        $transaction = Transaction::create([
            'customer_id' => $customer->id,
            'created_by' => $staff->id,
            'transaction_code' => 'TRK-20261014-001',
            'total_amount' => 15000,
        ]);

        // Akses halaman form
        $responseCreate = $this->get(route('staff.transactions.create'));
        $responseCreate->assertRedirect(route('login'));

        // Akses halaman detail
        $responseShow = $this->get(route('staff.transactions.show', $transaction));
        $responseShow->assertRedirect(route('login'));
    }

    /**
     * Customer ditolak (403 Forbidden) saat mengakses halaman form atau detail transaksi Staff.
     */
    public function test_customer_cannot_access_staff_transaction_pages(): void
    {
        $customerUser = User::factory()->customer()->create();
        $customer = Customer::factory()->create();
        $staff = User::factory()->staff()->create();
        $transaction = Transaction::create([
            'customer_id' => $customer->id,
            'created_by' => $staff->id,
            'transaction_code' => 'TRK-20261014-002',
            'total_amount' => 20000,
        ]);

        // Akses halaman form
        $responseCreate = $this->actingAs($customerUser)->get(route('staff.transactions.create'));
        $responseCreate->assertStatus(403);

        // Akses halaman detail
        $responseShow = $this->actingAs($customerUser)->get(route('staff.transactions.show', $transaction));
        $responseShow->assertStatus(403);
    }

    /**
     * Staff dan Admin dapat membuka halaman form transaksi (POS),
     * melihat daftar pelanggan serta layanan aktif. Layanan nonaktif tidak ditampilkan.
     */
    public function test_staff_and_admin_can_view_create_form_with_customers_and_active_services(): void
    {
        $this->withoutVite();

        $staff = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();

        $customer1 = Customer::factory()->create(['name' => 'Budi Santoso']);
        $customer2 = Customer::factory()->create(['name' => 'Ani Lestari']);

        $activeService = Service::factory()->create([
            'name' => 'Cuci Kering Kilat',
            'price' => 10000.00,
            'is_active' => true,
        ]);

        $inactiveService = Service::factory()->inactive()->create([
            'name' => 'Cuci Sepatu Premium Nonaktif',
            'price' => 25000.00,
        ]);

        // 1. Staff membuka form
        $responseStaff = $this->actingAs($staff)->get(route('staff.transactions.create'));
        $responseStaff->assertOk();
        $responseStaff->assertSee('Kasir POS — Transaksi Baru');
        $responseStaff->assertSee('Ani Lestari');
        $responseStaff->assertSee('Budi Santoso');
        $responseStaff->assertSee('id="customer-search"', false)
            ->assertSee('placeholder="Cari nama atau nomor HP"', false)
            ->assertSee('name="customer_id"', false);
        $responseStaff->assertSee('Cuci Kering Kilat');
        $responseStaff->assertSee('10.000');
        $responseStaff->assertDontSee('Cuci Sepatu Premium Nonaktif');

        // 2. Admin membuka form via rute admin.transactions.create
        $responseAdmin = $this->actingAs($admin)->get(route('admin.transactions.create'));
        $responseAdmin->assertOk();
        $responseAdmin->assertSee('Kasir POS — Transaksi Baru');
        $responseAdmin->assertSee('Ani Lestari');
        $responseAdmin->assertSee('id="customer-search"', false)
            ->assertSee('placeholder="Cari nama atau nomor HP"', false)
            ->assertSee('name="customer_id"', false);
        $responseAdmin->assertSee('Cuci Kering Kilat');
        $responseAdmin->assertDontSee('Cuci Sepatu Premium Nonaktif');

        // 3. Admin juga dapat membuka form via rute staff.transactions.create
        $responseAdminStaff = $this->actingAs($admin)->get(route('staff.transactions.create'));
        $responseAdminStaff->assertOk();
    }

    /**
     * Halaman detail transaksi menampilkan kode nota, nama customer, item layanan,
     * harga satuan, subtotal, dan total transaksi dalam format Rupiah, serta tombol kembali.
     */
    public function test_transaction_detail_page_displays_all_transaction_information(): void
    {
        $this->withoutVite();

        $staff = User::factory()->staff()->create();
        $customer = Customer::factory()->create(['name' => 'Dewi Sartika', 'phone' => '081234567890']);
        $service = Service::factory()->create([
            'name' => 'Cuci Komplit Reguler',
            'price' => 8000.00,
            'is_active' => true,
        ]);

        $transaction = Transaction::create([
            'customer_id' => $customer->id,
            'created_by' => $staff->id,
            'transaction_code' => 'TRK-20261014-777',
            'total_amount' => 24000.00,
            'estimated_completed_at' => now()->addDays(2),
        ]);

        TransactionDetail::create([
            'transaction_id' => $transaction->id,
            'service_id' => $service->id,
            'weight' => 3.00,
            'unit_price' => 8000.00,
            'subtotal' => 24000.00,
        ]);

        $response = $this->actingAs($staff)->get(route('staff.transactions.show', $transaction));
        $response->assertOk();
        $response->assertSee('TRK-20261014-777');
        $response->assertSee('x-effect="if (showPaymentModal) $nextTick(() => $el.focus())"', false);
        $response->assertSee('Dewi Sartika');
        $response->assertSee('081234567890');
        $response->assertSee('Cuci Komplit Reguler');
        $response->assertSee('3,00 kg');
        $response->assertSee('Rp 8.000');
        $response->assertSee('Rp 24.000');
        $response->assertSee('Diterima');
        $response->assertSee(route('staff.transactions.create'));
    }

    /**
     * Link "Kasir POS" tampil di sidebar navigasi untuk Staff dan Admin.
     */
    public function test_transaksi_baru_sidebar_link_is_visible_for_staff_and_admin(): void
    {
        $this->withoutVite();

        $staff = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();

        // Staff melihat link Kasir POS di sidebar mengarah ke staff.transactions.create
        $responseStaff = $this->actingAs($staff)->get(route('staff.dashboard'));
        $responseStaff->assertOk();
        $responseStaff->assertSee('Kasir POS');
        $responseStaff->assertSee(route('staff.transactions.create'));

        // Admin melihat link Kasir POS di sidebar mengarah ke admin.transactions.create
        $responseAdmin = $this->actingAs($admin)->get(route('admin.dashboard'));
        $responseAdmin->assertOk();
        $responseAdmin->assertSee('Kasir POS');
        $responseAdmin->assertSee(route('admin.transactions.create'));
    }

    /**
     * Setelah store berhasil, user diarahkan ke halaman detail transaksi dengan pesan flash success.
     */
    public function test_successful_store_redirects_to_transaction_show_page(): void
    {
        $this->withoutVite();

        $staff = User::factory()->staff()->create();
        $customer = Customer::factory()->create();
        $service = Service::factory()->create([
            'name' => 'Cuci Bedcover',
            'price' => 15000.00,
            'is_active' => true,
        ]);

        $response = $this->actingAs($staff)->post(route('staff.transactions.store'), [
            'customer_id' => $customer->id,
            'items' => [
                ['service_id' => $service->id, 'weight' => 2],
            ],
        ]);

        $transaction = Transaction::first();
        $this->assertNotNull($transaction);

        // Redirect tepat ke halaman transactions.show transaksi yang baru saja dibuat
        $response->assertRedirect(route('staff.transactions.show', $transaction));
        $response->assertSessionHas('success');

        // Buka halaman detail untuk memverifikasi pesan flash dan konten
        $responseShow = $this->actingAs($staff)->get(route('staff.transactions.show', $transaction));
        $responseShow->assertOk();
        $responseShow->assertSee($transaction->transaction_code);
        $responseShow->assertSee('Cuci Bedcover');
        $responseShow->assertSee('Rp 30.000');
    }

    /**
     * Halaman POS menampilkan tombol '+ Pelanggan Baru' dan modal quick-add.
     */
    public function test_pos_page_renders_quick_add_customer_button_and_modal(): void
    {
        $this->withoutVite();
        $staff = User::factory()->staff()->create();

        $response = $this->actingAs($staff)->get(route('staff.transactions.create'));

        $response->assertOk();
        $response->assertSee('Pelanggan Baru');
        $response->assertSee('modal-quick-customer');
        $response->assertSee('quick_customer_name');
        $response->assertSee('quick_customer_phone');
    }

    /**
     * Memperbarui status via AJAX (sheet drawer) mengembalikan respons JSON 200 dengan struktur valid.
     */
    public function test_staff_can_update_status_via_ajax_json_response(): void
    {
        $staff = User::factory()->staff()->create();
        $customer = Customer::factory()->create();
        $transaction = Transaction::create([
            'customer_id' => $customer->id,
            'created_by' => $staff->id,
            'transaction_code' => 'TRK-20261014-099',
            'total_amount' => 50000,
            'status' => TransactionStatus::Diterima,
        ]);

        $response = $this->actingAs($staff)
            ->withHeaders(['Accept' => 'application/json'])
            ->patch(route('staff.transactions.status', $transaction), [
                'status' => 'Diproses',
                'notes' => 'Mulai cuci mesin 1',
            ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'message' => 'Status transaksi berhasil diperbarui.',
            'transaction' => [
                'id' => $transaction->id,
                'status' => 'Diproses',
                'notes' => 'Mulai cuci mesin 1',
            ],
        ]);

        $this->assertSame(TransactionStatus::Diproses, $transaction->fresh()->status);
    }

    /**
     * Menyimpan memo catatan tanpa mengubah status via AJAX berhasil mencatat ke riwayat status.
     */
    public function test_staff_can_save_memo_via_ajax_without_changing_status(): void
    {
        $staff = User::factory()->staff()->create();
        $customer = Customer::factory()->create();
        $transaction = Transaction::create([
            'customer_id' => $customer->id,
            'created_by' => $staff->id,
            'transaction_code' => 'TRK-20261014-098',
            'total_amount' => 30000,
            'status' => TransactionStatus::Diproses,
        ]);

        $response = $this->actingAs($staff)
            ->withHeaders(['Accept' => 'application/json'])
            ->patch(route('staff.transactions.status', $transaction), [
                'status' => 'Diproses',
                'notes' => 'Catatan khusus pakaian luntur dipisah',
            ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'transaction' => [
                'id' => $transaction->id,
                'status' => 'Diproses',
                'notes' => 'Catatan khusus pakaian luntur dipisah',
            ],
        ]);

        $this->assertDatabaseHas('laundry_status_histories', [
            'transaction_id' => $transaction->id,
            'status' => 'Diproses',
            'notes' => 'Catatan khusus pakaian luntur dipisah',
        ]);
    }

    /**
     * Transisi status tidak valid via AJAX mengembalikan respons 422 JSON dengan pesan kesalahan.
     */
    public function test_staff_gets_json_validation_error_on_invalid_status_transition(): void
    {
        $staff = User::factory()->staff()->create();
        $customer = Customer::factory()->create();
        $transaction = Transaction::create([
            'customer_id' => $customer->id,
            'created_by' => $staff->id,
            'transaction_code' => 'TRK-20261014-097',
            'total_amount' => 45000,
            'status' => TransactionStatus::Selesai,
        ]);

        // Rollback dari Selesai ke Diproses tanpa catatan alasan
        $response = $this->actingAs($staff)
            ->withHeaders(['Accept' => 'application/json'])
            ->patch(route('staff.transactions.status', $transaction), [
                'status' => 'Diproses',
                'notes' => '',
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('notes');
    }

    /**
     * Staf dapat memfilter cucian yang lewat batas simpan 14 hari via filter status=unclaimed.
     */
    public function test_can_filter_unclaimed_storage_transactions(): void
    {
        $this->withoutVite();
        $staff = User::factory()->staff()->create();
        $customer = Customer::factory()->create();

        // 1. Cucian lewat batas simpan (selesai 16 hari yang lalu)
        $overdueTrx = Transaction::create([
            'customer_id' => $customer->id,
            'created_by' => $staff->id,
            'transaction_code' => 'TRK-20261014-OVERDUE',
            'total_amount' => 50000,
            'status' => TransactionStatus::Selesai,
        ]);
        $overdueTrx->updated_at = now()->subDays(16);
        $overdueTrx->saveQuietly();

        // 2. Cucian baru selesai (selesai 2 hari yang lalu)
        $freshTrx = Transaction::create([
            'customer_id' => $customer->id,
            'created_by' => $staff->id,
            'transaction_code' => 'TRK-20261014-FRESH',
            'total_amount' => 35000,
            'status' => TransactionStatus::Selesai,
        ]);
        $freshTrx->updated_at = now()->subDays(2);
        $freshTrx->saveQuietly();

        $response = $this->actingAs($staff)->get(route('staff.transactions.index', ['status' => 'unclaimed']));

        $response->assertOk();
        $response->assertSee('TRK-20261014-OVERDUE');
        $response->assertDontSee('TRK-20261014-FRESH');
    }

    /**
     * Model Transaction mengidentifikasi kondisi lewat batas simpan dengan benar.
     */
    public function test_is_storage_overdue_helper_on_transaction_model(): void
    {
        $staff = User::factory()->staff()->create();
        $customer = Customer::factory()->create();

        $trx = Transaction::create([
            'customer_id' => $customer->id,
            'created_by' => $staff->id,
            'transaction_code' => 'TRK-TEST-OVERDUE-1',
            'total_amount' => 20000,
            'status' => TransactionStatus::Selesai,
        ]);
        $trx->updated_at = now()->subDays(15);
        $trx->saveQuietly();

        $this->assertTrue($trx->isStorageOverdue(14));
        $this->assertFalse($trx->isStorageOverdue(20));

        // Jika status Diproses, tidak pernah dianggap storage overdue
        $trx->status = TransactionStatus::Diproses;
        $trx->saveQuietly();
        $this->assertFalse($trx->isStorageOverdue(14));
    }

    /**
     * Artisan command laundry:check-unclaimed berjalan dengan benar.
     */
    public function test_unclaimed_laundry_artisan_command(): void
    {
        $staff = User::factory()->staff()->create();
        $customer = Customer::factory()->create(['name' => 'Budi Santoso']);

        $trx = Transaction::create([
            'customer_id' => $customer->id,
            'created_by' => $staff->id,
            'transaction_code' => 'TRK-UNCLAIMED-CLI',
            'total_amount' => 40000,
            'status' => TransactionStatus::Selesai,
        ]);
        $trx->updated_at = now()->subDays(15);
        $trx->saveQuietly();

        $this->artisan('laundry:check-unclaimed', ['--days' => 14])
            ->expectsOutputToContain('Ditemukan 1 cucian')
            ->expectsOutputToContain('TRK-UNCLAIMED-CLI')
            ->assertExitCode(0);
    }

    public function test_transaction_index_show_and_lookup_preserve_two_decimal_comma_weight(): void
    {
        $this->withoutVite();

        $staff = User::factory()->staff()->create();
        $customer = Customer::factory()->create(['name' => 'Siti Aminah']);
        $service = Service::factory()->create([
            'name' => 'Cuci Kiloan',
            'price' => 10000.00,
            'is_active' => true,
        ]);

        $transaction = Transaction::create([
            'customer_id' => $customer->id,
            'created_by' => $staff->id,
            'transaction_code' => 'TRK-20261201-255',
            'total_amount' => 25500.00,
            'status' => TransactionStatus::Diproses,
        ]);

        TransactionDetail::create([
            'transaction_id' => $transaction->id,
            'service_id' => $service->id,
            'weight' => 2.55,
            'unit_price' => 10000.00,
            'subtotal' => 25500.00,
        ]);

        $indexResponse = $this->actingAs($staff)->get(route('staff.transactions.index'));
        $indexResponse->assertOk()
            ->assertSee('2,55 kg')
            ->assertDontSee('2,6 kg')
            ->assertDontSee('2.6 kg');

        $this->actingAs($staff)
            ->get(route('staff.transactions.show', $transaction))
            ->assertOk()
            ->assertSee('2,55 kg');

        $this->get(route('transactions.lookup', ['code' => 'TRK-20261201-255']))
            ->assertOk()
            ->assertSee('2,55 kg')
            ->assertDontSee('2.55 kg');
    }

    public function test_create_form_prefills_valid_customer_id_from_query_and_ignores_invalid_values(): void
    {
        $customer = Customer::factory()->create();
        $other = Customer::factory()->create();
        foreach (['staff', 'admin'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $url = route($role.'.transactions.create');
            $field = 'id="customer_id" name="customer_id" value="';
            $this->get($url.'?customer_id='.$customer->id)->assertOk()->assertSee($field.$customer->id.'"', false);
            foreach (['999999', 'abc', $customer->id.'abc', '1%5B%5D'] as $invalid) {
                $this->get($url.'?customer_id='.$invalid)->assertOk()->assertSee($field.'"', false);
            }
            $this->withSession(['_old_input' => ['customer_id' => $other->id]])
                ->get($url.'?customer_id='.$customer->id)->assertSee($field.$other->id.'"', false);
            session()->forget('_old_input');
        }
    }

    public function test_restored_pos_discards_submitted_form_without_rotating_a_draft_key(): void
    {
        $this->actingAs(User::factory()->staff()->create())->get(route('staff.transactions.create'))
            ->assertOk()->assertSee('posSubmitted: true', false)
            ->assertSee('history.state?.posSubmitted', false)
            ->assertSee('window.location.replace(', false)
            ->assertDontSee('this.idempotencyKey = generateUuidV4()', false);
    }
}
