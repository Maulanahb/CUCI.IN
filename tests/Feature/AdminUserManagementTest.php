<?php

namespace Tests\Feature;

use App\Enums\TransactionStatus;
use App\Models\Complaint;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\User;
use App\Services\ComplaintCodeGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Super Administrator',
            'email' => 'admin@cuci.in',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_view_user_management_index_page(): void
    {
        $staff = User::factory()->create([
            'name' => 'Kasir Utama',
            'role' => 'staff',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.users.index'));

        $response->assertOk()
            ->assertSee('Manajemen Pengguna')
            ->assertSee('Kasir Utama')
            ->assertSee('admin@cuci.in');
    }

    public function test_user_list_renders_a_badge_for_every_role(): void
    {
        User::factory()->staff()->create();
        User::factory()->customer()->create();

        $response = $this->actingAs($this->admin)->get(route('admin.users.index'));

        $response->assertOk()
            ->assertSee('Administrator')
            ->assertSee('Staf / Kasir')
            ->assertSee('Pelanggan');
    }

    public function test_admin_can_filter_users_by_role_and_search_query(): void
    {
        $staff = User::factory()->create([
            'name' => 'Budi Staf',
            'email' => 'budi@cuci.in',
            'role' => 'staff',
        ]);

        $customer = User::factory()->create([
            'name' => 'Siti Pelanggan',
            'email' => 'siti@gmail.com',
            'role' => 'customer',
        ]);

        // Filter role: staff
        $response = $this->actingAs($this->admin)->get(route('admin.users.index', ['role' => 'staff']));
        $response->assertOk()
            ->assertSee('Budi Staf')
            ->assertDontSee('Siti Pelanggan');

        // Search query: siti
        $response = $this->actingAs($this->admin)->get(route('admin.users.index', ['q' => 'siti']));
        $response->assertOk()
            ->assertSee('Siti Pelanggan')
            ->assertDontSee('Budi Staf');
    }

    public function test_admin_can_create_new_staff_account_with_hashed_password(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'Rian Kasir Baru',
            'email' => 'rian@cuci.in',
            'role' => 'staff',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'name' => 'Rian Kasir Baru',
            'email' => 'rian@cuci.in',
            'role' => 'staff',
            'is_active' => true,
        ]);

        $newUser = User::where('email', 'rian@cuci.in')->firstOrFail();
        $this->assertTrue(Hash::check('password123', $newUser->password));
    }

    public function test_admin_can_update_user_name_email_and_role(): void
    {
        $user = User::factory()->create([
            'name' => 'Staf Lama',
            'email' => 'lama@cuci.in',
            'role' => 'staff',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.users.update', $user), [
            'name' => 'Staf Diperbarui',
            'email' => 'baru@cuci.in',
            'role' => 'admin',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Staf Diperbarui',
            'email' => 'baru@cuci.in',
            'role' => 'admin',
        ]);
    }

    public function test_admin_can_toggle_staff_active_status(): void
    {
        $staff = User::factory()->create([
            'name' => 'Staf Toggle',
            'role' => 'staff',
            'is_active' => true,
        ]);

        // Toggle nonaktif
        $response = $this->actingAs($this->admin)
            ->patch(route('admin.users.toggle-status', $staff));

        $response->assertRedirect()
            ->assertSessionHas('success');

        $this->assertFalse($staff->fresh()->is_active);

        // Toggle kembali aktif
        $this->actingAs($this->admin)
            ->patch(route('admin.users.toggle-status', $staff));

        $this->assertTrue($staff->fresh()->is_active);
    }

    public function test_admin_cannot_deactivate_own_account(): void
    {
        // Percobaan toggle status akun sendiri
        $response = $this->actingAs($this->admin)
            ->patch(route('admin.users.toggle-status', $this->admin));

        $response->assertRedirect()
            ->assertSessionHas('error');

        $this->assertTrue($this->admin->fresh()->is_active);

        // Percobaan nonaktif via form update
        $responseUpdate = $this->actingAs($this->admin)
            ->put(route('admin.users.update', $this->admin), [
                'name' => 'Super Administrator',
                'email' => 'admin@cuci.in',
                'role' => 'admin',
                'is_active' => '0',
            ]);

        $responseUpdate->assertSessionHasErrors(['is_active']);
        $this->assertTrue($this->admin->fresh()->is_active);
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $response = $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $this->admin));

        $response->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', [
            'id' => $this->admin->id,
        ]);
    }

    private function createUserWithActiveAccess(): User
    {
        $user = User::factory()->staff()->create();
        DB::table('sessions')->insert([
            'id' => 'staff-session',
            'user_id' => $user->id,
            'payload' => '',
            'last_activity' => time(),
        ]);
        $user->createToken('mobile');

        return $user;
    }

    /** @return array<string, string|int> */
    private function registrationPayload(User $user): array
    {
        return [
            'name' => 'Budi Santoso',
            'email' => $user->email,
            'phone' => '081234567890',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            '_hp_timestamp' => time() - 5,
        ];
    }

    public function test_deleting_unused_user_prevents_login_revokes_sessions_and_allows_reregistration(): void
    {
        $user = $this->createUserWithActiveAccess();

        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $user))
            ->assertSessionHas('success');
        $this->assertModelMissing($user);
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $user->id]);

        $this->actingAsGuest()->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Email atau password yang Anda masukkan salah.']);
        $this->assertGuest();

        $this->post(route('register.store'), $this->registrationPayload($user))->assertSessionHasNoErrors();
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => $user->email, 'role' => 'customer']);
    }

    public function test_deactivating_user_revokes_active_sessions_and_blocks_reregistration(): void
    {
        $user = $this->createUserWithActiveAccess();

        $this->actingAs($this->admin)->patch(route('admin.users.toggle-status', $user))
            ->assertSessionHas('success');
        $this->assertFalse($user->refresh()->is_active);
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $user->id]);

        $this->actingAsGuest()->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi administrator.']);
        $this->assertGuest();
        $this->post(route('register.store'), $this->registrationPayload($user))
            ->assertSessionHasErrors(['email' => 'Email ini sudah terdaftar.']);
    }

    public function test_deactivating_via_user_edit_revokes_sessions_and_tokens(): void
    {
        $user = $this->createUserWithActiveAccess();

        $this->actingAs($this->admin)->put(route('admin.users.update', $user), [
            ...$user->only('name', 'email', 'role'),
            'is_active' => '0',
        ])->assertSessionHas('success');

        $this->assertFalse($user->refresh()->is_active);
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $user->id]);
    }

    public function test_deactivated_user_cannot_login(): void
    {
        $inactiveStaff = User::factory()->create([
            'email' => 'nonaktif@cuci.in',
            'password' => Hash::make('password123'),
            'role' => 'staff',
            'is_active' => false,
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'nonaktif@cuci.in',
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors(['email']);
    }

    public function test_non_admin_cannot_access_user_management(): void
    {
        $staff = User::factory()->create([
            'role' => 'staff',
            'is_active' => true,
        ]);

        $customer = User::factory()->create([
            'role' => 'customer',
            'is_active' => true,
        ]);

        // Staff dihalangi 403 Forbidden
        $responseStaff = $this->actingAs($staff)->get(route('admin.users.index'));
        $responseStaff->assertForbidden();

        // Customer dihalangi 403 Forbidden
        $responseCustomer = $this->actingAs($customer)->get(route('admin.users.index'));
        $responseCustomer->assertForbidden();
    }

    public function test_guest_cannot_access_user_management(): void
    {
        // Tamu tanpa login dialihkan ke form login
        $responseGuest = $this->get(route('admin.users.index'));
        $responseGuest->assertRedirect(route('login'));
    }

    public function test_admin_can_delete_unused_staff_and_customer_without_transactions(): void
    {
        $unusedStaff = User::factory()->staff()->create(['name' => 'Staf Kosong']);
        $unusedCustomerUser = User::factory()->customer()->create(['name' => 'Pelanggan Kosong']);
        $unusedCustomer = Customer::factory()->create([
            'user_id' => $unusedCustomerUser->id,
            'name' => 'Pelanggan Kosong',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $unusedStaff))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $unusedStaff->id]);

        $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $unusedCustomerUser))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $unusedCustomerUser->id]);
        $this->assertDatabaseMissing('customers', ['id' => $unusedCustomer->id]);
    }

    public function test_admin_cannot_delete_customer_user_with_transaction_or_payment_history(): void
    {
        $customerUser = User::factory()->customer()->create(['name' => 'Customer Retest']);
        $customer = Customer::factory()->create([
            'user_id' => $customerUser->id,
            'name' => 'Customer Retest',
        ]);

        $transaction = Transaction::factory()->create([
            'customer_id' => $customer->id,
            'created_by' => $this->admin->id,
            'status' => TransactionStatus::Dibatalkan,
        ]);

        Payment::factory()->rejected('QRIS')->create([
            'transaction_id' => $transaction->id,
            'created_by' => $customerUser->id,
            'verification_notes' => 'Bukti buram.',
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $customerUser));

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $customerUser->id]);
        $this->assertDatabaseHas('customers', ['id' => $customer->id]);
    }

    public function test_admin_cannot_delete_staff_user_with_operational_history(): void
    {
        $staffUser = User::factory()->staff()->create(['name' => 'Staf Operasional']);
        $customer = Customer::factory()->create();
        $transaction = Transaction::factory()->create([
            'customer_id' => $customer->id,
            'created_by' => $this->admin->id,
            'status' => TransactionStatus::Diproses,
        ]);

        Complaint::create([
            'complaint_code' => ComplaintCodeGenerator::generate(),
            'transaction_id' => $transaction->id,
            'subject' => 'Noda tertinggal',
            'description' => 'Perlu cuci ulang.',
            'status' => 'Selesai',
            'response' => 'Sudah dicuci ulang.',
            'deadline_at' => now()->addDays(2),
            'handled_by' => $staffUser->id,
            'handled_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $staffUser));

        $response->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $staffUser->id]);
    }

    public function test_user_list_shows_locked_badge_for_users_with_history_and_delete_for_unused_users(): void
    {
        $this->withoutVite();

        $unusedStaff = User::factory()->staff()->create(['name' => 'Staf Baru Bersih']);
        $lockedCustomerUser = User::factory()->customer()->create(['name' => 'Pelanggan Terkunci']);
        $lockedCustomer = Customer::factory()->create([
            'user_id' => $lockedCustomerUser->id,
            'name' => 'Pelanggan Terkunci',
        ]);
        Transaction::factory()->create([
            'customer_id' => $lockedCustomer->id,
            'created_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.users.index'));

        $response->assertOk();
        $response->assertSee('Staf Baru Bersih');
        $response->assertSee('Pelanggan Terkunci');
        $response->assertSee('Terkunci');
        $response->assertSee("openDeleteModal({$unusedStaff->id})", false);
        $response->assertDontSee("openDeleteModal({$lockedCustomerUser->id})", false);
    }
}
