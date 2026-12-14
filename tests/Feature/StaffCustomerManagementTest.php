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

class StaffCustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('staff.customers.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_regular_customer_cannot_access_staff_customer_page(): void
    {
        $customerUser = User::factory()->customer()->create();

        $response = $this->actingAs($customerUser)->get(route('staff.customers.index'));
        $response->assertStatus(403);
    }

    public function test_staff_can_view_customers_page_with_data_and_summary(): void
    {
        $this->withoutVite();

        $staff = User::factory()->staff()->create(['name' => 'Siti Rahmawati']);
        $customer = Customer::create([
            'name' => 'Hendra Wijaya',
            'phone' => '0812-9842-1102',
            'address' => 'Jl. Tebet Raya No. 10',
        ]);

        $service = Service::create([
            'name' => 'Cuci Komplit Reguler',
            'price' => 8000,
            'estimated_duration' => 3,
            'description' => 'Cuci + Kering + Setrika Rapi',
            'is_active' => true,
        ]);

        $transaction = Transaction::create([
            'customer_id' => $customer->id,
            'transaction_code' => 'TRK-20261025-046',
            'total_amount' => 52000,
            'status' => 'Diproses',
            'estimated_completed_at' => now()->addDays(3),
        ]);

        TransactionDetail::create([
            'transaction_id' => $transaction->id,
            'service_id' => $service->id,
            'weight' => 6.5,
            'unit_price' => 8000,
            'subtotal' => 52000,
        ]);

        Payment::create([
            'transaction_id' => $transaction->id,
            'amount' => 52000,
            'payment_type' => 'Pembayaran Penuh',
            'method' => 'Transfer',
            'verification_status' => 'Terverifikasi',
            'paid_at' => now(),
            'created_by' => $staff->id,
        ]);

        // Halaman index pelanggan berhasil dimuat dan menampilkan daftar pelanggan beserta payload riwayat
        $response = $this->actingAs($staff)->get(route('staff.customers.index'));
        $response->assertOk();
        $response->assertSee('Data Pelanggan');
        $response->assertSee('Hendra Wijaya');
        $response->assertSee('0812-9842-1102');
        // Kode transaksi tersedia di payload drawer untuk instant slide-over tanpa latency
        $response->assertSee('TRK-20261025-046');

        // Saat customer_id diberikan (direct link), halaman memuat dan auto-open drawer pelanggan tersebut
        $responseSelected = $this->actingAs($staff)->get(route('staff.customers.index', ['customer_id' => $customer->id]));
        $responseSelected->assertOk();
        $responseSelected->assertSee('Hendra Wijaya');
        $responseSelected->assertSee('TRK-20261025-046');

        // Saat transaksi diklik dari drawer pelanggan, diarahkan ke halaman detail transaksi terpusat
        $responseTransaction = $this->actingAs($staff)->get(route('staff.transactions.show', $transaction));
        $responseTransaction->assertOk();
        $responseTransaction->assertSee('Detail Transaksi');
        $responseTransaction->assertSee('Cuci Komplit Reguler');
        $responseTransaction->assertSee('Rp 52.000');
        $responseTransaction->assertSee('Lunas');
    }

    public function test_staff_can_search_customer_by_name_or_phone(): void
    {
        $this->withoutVite();

        $staff = User::factory()->staff()->create();
        Customer::create(['name' => 'Budi Santoso', 'phone' => '0811111111']);
        Customer::create(['name' => 'Rina Kusuma', 'phone' => '0822222222']);

        $response = $this->actingAs($staff)->get(route('staff.customers.index', ['q' => 'Rina']));
        $response->assertOk();
        $response->assertSee('Rina Kusuma');
        $response->assertDontSee('Budi Santoso');

        $responseLowercase = $this->actingAs($staff)->get(route('staff.customers.index', ['q' => 'rina']));
        $responseLowercase->assertOk();
        $responseLowercase->assertSee('Rina Kusuma');
        $responseLowercase->assertDontSee('Budi Santoso');

        $responsePhone = $this->actingAs($staff)->get(route('staff.customers.index', ['q' => '0811111111']));
        $responsePhone->assertOk();
        $responsePhone->assertSee('Budi Santoso');
        $responsePhone->assertDontSee('Rina Kusuma');
    }

    public function test_customer_lists_find_local_and_legacy_numbers_across_formats(): void
    {
        $this->withoutVite();

        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();
        $local = Customer::factory()->create(['phone' => '081299990003']);
        $legacy = Customer::factory()->create(['phone' => '+62 (895) 2398-9355']);
        $partial = Customer::factory()->create(['phone' => '081234562890', 'address' => 'Jalan Kenanga Indah']);

        foreach ([['admin.customers.index', $admin], ['staff.customers.index', $staff]] as [$route, $user]) {
            foreach ([
                ['081299990003', $local],
                ['6281299990003', $local],
                ['+6281299990003', $local],
                ['089523989355', $legacy],
                ['08952398', $legacy],
                ['+6289523989355', $legacy],
                ['62890', $partial],
                ['kenanga indah', $partial],
            ] as [$search, $customer]) {
                $this->actingAs($user)->get(route($route, ['q' => $search]))
                    ->assertOk()
                    ->assertViewHas('customers', fn ($customers): bool => $customers->pluck('id')->all() === [$customer->id]);
            }
        }
    }

    public function test_staff_can_select_specific_customer_to_view_detail(): void
    {
        $this->withoutVite();

        $staff = User::factory()->staff()->create();
        $customerA = Customer::create(['name' => 'Customer A', 'phone' => '0811111111']);
        $customerB = Customer::create(['name' => 'Customer B', 'phone' => '0822222222']);

        $response = $this->actingAs($staff)->get(route('staff.customers.index', ['customer_id' => $customerB->id]));

        $response->assertOk();
        $response->assertSee('Customer B');
        $response->assertSee('0822222222');
    }

    public function test_admin_can_access_customers_page(): void
    {
        $this->withoutVite();

        $admin = User::factory()->admin()->create();
        Customer::create(['name' => 'Pelanggan Toko', 'phone' => '08123456789']);

        // Admin mengakses via rute admin.customers.index
        $responseAdmin = $this->actingAs($admin)->get(route('admin.customers.index'));
        $responseAdmin->assertOk();
        $responseAdmin->assertSee('Data Pelanggan');
        $responseAdmin->assertSee('Pelanggan Toko');

        // Admin juga dapat mengakses via rute staff.customers.index
        $responseStaff = $this->actingAs($admin)->get(route('staff.customers.index'));
        $responseStaff->assertOk();
    }

    public function test_staff_and_admin_can_create_new_customer(): void
    {
        $staff = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();

        // Staff membuat pelanggan baru
        $responseStaff = $this->actingAs($staff)->post(route('staff.customers.store'), [
            'name' => 'Ahmad Dani',
            'phone' => '081399887766',
            'address' => 'Jl. Kemang Raya No. 15',
        ]);

        $this->assertDatabaseHas('customers', [
            'name' => 'Ahmad Dani',
            'phone' => '081399887766',
            'address' => 'Jl. Kemang Raya No. 15',
        ]);
        $responseStaff->assertSessionHas('status', 'Data pelanggan berhasil ditambahkan.');

        // Admin membuat pelanggan baru
        $responseAdmin = $this->actingAs($admin)->post(route('admin.customers.store'), [
            'name' => 'Maya Estianty',
            'phone' => '081322334455',
            'address' => 'Jl. Kebayoran No. 8',
        ]);

        $this->assertDatabaseHas('customers', [
            'name' => 'Maya Estianty',
            'phone' => '081322334455',
        ]);
        $responseAdmin->assertSessionHas('status', 'Data pelanggan berhasil ditambahkan.');
    }

    public function test_customer_creation_validation_requires_name_and_phone(): void
    {
        $staff = User::factory()->staff()->create();

        $response = $this->actingAs($staff)->post(route('staff.customers.store'), [
            'name' => '',
            'phone' => '',
            'address' => 'Jl. Tanpa Nama',
        ]);

        $response->assertSessionHasErrors(['name', 'phone']);
    }

    public function test_staff_and_admin_can_update_customer(): void
    {
        $staff = User::factory()->staff()->create();
        $customer = Customer::create([
            'name' => 'Nama Lama',
            'phone' => '0811111111',
            'address' => 'Alamat Lama',
        ]);

        $response = $this->actingAs($staff)->put(route('staff.customers.update', $customer), [
            'name' => 'Nama Baru',
            'phone' => '0822222222',
            'address' => 'Alamat Baru',
        ]);

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'name' => 'Nama Baru',
            'phone' => '0822222222',
            'address' => 'Alamat Baru',
        ]);
        $response->assertSessionHas('status', 'Data pelanggan berhasil diperbarui.');
    }

    public function test_customer_with_transactions_cannot_be_deleted(): void
    {
        $staff = User::factory()->staff()->create();
        $customer = Customer::create([
            'name' => 'Pelanggan Bertransaksi',
            'phone' => '081234567890',
        ]);

        Transaction::create([
            'customer_id' => $customer->id,
            'transaction_code' => 'TRX-TEST-DEL-1',
            'total_amount' => 30000,
        ]);

        $response = $this->actingAs($staff)->delete(route('staff.customers.destroy', $customer));

        // Data tidak terhapus dari database
        $this->assertDatabaseHas('customers', ['id' => $customer->id]);
        $response->assertSessionHasErrors('error');
    }

    public function test_customer_linked_to_user_account_cannot_be_deleted_from_customer_menu(): void
    {
        $customer = Customer::factory()->withAccount()->create();

        foreach (['staff', 'admin'] as $role) {
            $actor = User::factory()->create(['role' => $role]);
            $index = route("{$role}.customers.index");
            $response = $this->actingAs($actor)->get($index)->assertOk()
                ->assertDontSee('@click="openDelete(', false);
            $this->assertSame(2, substr_count($response->getContent(), 'Akun Terdaftar'));

            $this->from($index)->delete(route("{$role}.customers.destroy", $customer))
                ->assertRedirect($index)
                ->assertSessionHasErrors(['error' => 'Pelanggan ini terhubung dengan akun login terdaftar. Kelola penghapusan atau penonaktifan melalui menu Manajemen Pengguna.']);
            $this->assertDatabaseHas('customers', ['id' => $customer->id, 'user_id' => $customer->user_id]);
            $this->assertDatabaseHas('users', ['id' => $customer->user_id]);
        }
    }

    public function test_customer_without_transactions_can_be_deleted(): void
    {
        $staff = User::factory()->staff()->create();
        $customer = Customer::create([
            'name' => 'Pelanggan Baru Batal',
            'phone' => '089999999999',
        ]);

        $response = $this->actingAs($staff)->delete(route('staff.customers.destroy', $customer));

        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
        $response->assertSessionHas('status', 'Data pelanggan berhasil dihapus.');
    }

    public function test_customer_role_cannot_perform_crud_operations(): void
    {
        $customerUser = User::factory()->customer()->create();
        $targetCustomer = Customer::create([
            'name' => 'Target Customer',
            'phone' => '0877777777',
        ]);

        $this->actingAs($customerUser)
            ->post(route('staff.customers.store'), ['name' => 'Hacker', 'phone' => '081'])
            ->assertStatus(403);

        $this->actingAs($customerUser)
            ->put(route('staff.customers.update', $targetCustomer), ['name' => 'Hacker', 'phone' => '081'])
            ->assertStatus(403);

        $this->actingAs($customerUser)
            ->delete(route('staff.customers.destroy', $targetCustomer))
            ->assertStatus(403);
    }

    public function test_customer_phone_is_automatically_normalized_to_local_format(): void
    {
        $staff = User::factory()->staff()->create();

        // 1. Input dengan format +62
        $this->actingAs($staff)->post(route('staff.customers.store'), [
            'name' => 'Budi Plus62',
            'phone' => '+6281234567890',
            'address' => 'Jl. Mawar',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('customers', [
            'name' => 'Budi Plus62',
            'phone' => '081234567890',
        ]);

        // 2. Input dengan format 62 tanpa plus dan ada spasi/strip
        $this->actingAs($staff)->post(route('staff.customers.store'), [
            'name' => 'Siti Strip',
            'phone' => '62 813-9988-7766',
            'address' => 'Jl. Melati',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('customers', [
            'name' => 'Siti Strip',
            'phone' => '081399887766',
        ]);

        // 3. Update customer dengan +62
        $customer = Customer::create([
            'name' => 'Andi Update',
            'phone' => '0811111111',
        ]);

        $this->actingAs($staff)->put(route('staff.customers.update', $customer), [
            'name' => 'Andi Update',
            'phone' => '+628999888777',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'phone' => '08999888777',
        ]);
    }

    public function test_customer_whatsapp_url_generates_valid_wa_me_link(): void
    {
        $customer = Customer::create([
            'name' => 'Pelanggan WA',
            'phone' => '081234567890',
        ]);

        $this->assertSame('https://wa.me/6281234567890', $customer->whatsapp_url);
    }

    public function test_staff_cannot_create_customer_with_duplicate_phone_number(): void
    {
        $staff = User::factory()->staff()->create();

        Customer::create([
            'name' => 'Pelanggan Pertama',
            'phone' => '082233334444',
        ]);

        $response = $this->actingAs($staff)->post(
            route('staff.customers.store'),
            [
                'name' => 'Pelanggan Kedua',
                'phone' => '082233334444',
            ]
        );

        $response->assertSessionHasErrors([
            'phone' => 'Nomor telepon sudah terdaftar. Gunakan nomor telepon lain.',
        ]);

        $this->assertDatabaseMissing('customers', [
            'name' => 'Pelanggan Kedua',
            'phone' => '082233334444',
        ]);
    }

    public function test_duplicate_phone_is_rejected_after_phone_normalization(): void
    {
        $staff = User::factory()->staff()->create();

        Customer::create([
            'name' => 'Pelanggan Pertama',
            'phone' => '+6281234567890',
        ]);

        $response = $this->actingAs($staff)->post(
            route('staff.customers.store'),
            [
                'name' => 'Pelanggan Kedua',
                'phone' => '081234567890',
            ]
        );

        $response->assertSessionHasErrors('phone');

        $this->assertDatabaseMissing('customers', [
            'name' => 'Pelanggan Kedua',
            'phone' => '081234567890',
        ]);
    }

    public function test_customer_management_forms_do_not_strip_phone_characters_client_side_and_return_diagnostic_errors(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->staff()->create());
        $page = $this->get(route('staff.customers.index'))->assertOk()->assertDontSee('formatPhone(', false);
        $pos = $this->get(route('staff.transactions.create'))->assertOk();

        foreach (['create' => $page, 'edit' => $page, 'quick' => $pos] as $form => $response) {
            $this->assertMatchesRegularExpression('/<input[^>]*id="'.$form.'_customer_phone"[^>]*maxlength="24"[^>]*>/', $response->getContent());
        }

        $customer = Customer::factory()->create(['phone' => '081299991111']);
        $store = route('staff.customers.store');
        $update = route('staff.customers.update', $customer);
        foreach ([
            ['0812abcd1234', 'hanya boleh berisi angka'],
            ['081234567', 'terlalu pendek'],
            ['081234567890123', 'terlalu panjang'],
            ['0217654321', 'diawali 08 atau +628'],
        ] as [$phone, $message]) {
            $data = ['name' => 'Pelanggan Uji', 'phone' => $phone];
            $this->post($store, $data)->assertSessionHasErrors('phone');
            $this->assertStringContainsString($message, session('errors')->first('phone'));
            $this->put($update, $data)->assertSessionHasErrors('phone');
            $this->assertStringContainsString($message, session('errors')->first('phone'));
        }
        $this->assertDatabaseCount('customers', 1);
        $this->assertSame('081299991111', $customer->refresh()->phone);

        $this->post($store, ['name' => 'Pelanggan Baru', 'phone' => '+62 (812) 3456-789301'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('customers', ['name' => 'Pelanggan Baru', 'phone' => '08123456789301']);
        $this->put($update, ['name' => 'Pelanggan Uji', 'phone' => '+62 (812) 3456-789302'])->assertSessionHasNoErrors();
        $this->assertSame('08123456789302', $customer->refresh()->phone);
    }
}
