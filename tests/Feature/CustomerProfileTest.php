<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CustomerProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guest_is_redirected_to_login_from_customer_profile_routes(): void
    {
        $this->get(route('customer.profile.edit'))
            ->assertRedirect(route('login'));

        $this->patch(route('customer.profile.update'), [
            'name' => 'Tamu',
            'phone' => '081234567890',
        ])->assertRedirect(route('login'));

        $this->patch(route('customer.profile.password.update'), [
            'current_password' => 'password',
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertRedirect(route('login'));
    }

    public function test_admin_and_staff_receive_403_on_customer_profile_routes(): void
    {
        $admin = User::factory()->admin()->create(['is_active' => true]);
        $staff = User::factory()->staff()->create(['is_active' => true]);

        foreach ([$admin, $staff] as $actor) {
            $this->actingAs($actor)
                ->get(route('customer.profile.edit'))
                ->assertForbidden();

            $this->actingAs($actor)
                ->patch(route('customer.profile.update'), [
                    'name' => 'Bukan Customer',
                    'phone' => '081234567890',
                ])
                ->assertForbidden();

            $this->actingAs($actor)
                ->patch(route('customer.profile.password.update'), [
                    'current_password' => 'password',
                    'password' => 'NewPassword123',
                    'password_confirmation' => 'NewPassword123',
                ])
                ->assertForbidden();
        }
    }

    public function test_customer_can_view_profile_page_with_readonly_email_and_password_form(): void
    {
        $user = User::factory()->customer()->create([
            'name' => 'Siti Aminah',
            'email' => 'siti.aminah@example.com',
            'google_id' => null,
            'is_active' => true,
        ]);

        Customer::factory()->create([
            'user_id' => $user->id,
            'name' => 'Siti Aminah',
            'phone' => '081234567890',
            'address' => 'Jl. Veteran No. 10, Malang',
        ]);

        $response = $this->actingAs($user)->get(route('customer.profile.edit'));

        $response->assertOk();
        $response->assertSee('Profil Saya');
        $response->assertSee('Data Diri');
        $response->assertSee('Keamanan Akun');
        $response->assertSee('siti.aminah@example.com');
        $response->assertSee('Tidak dapat diubah mandiri');
        $response->assertSee('readonly', false);
        $response->assertSee('081234567890');
        $response->assertSee('Jl. Veteran No. 10, Malang');
        $response->assertSee('Kata Sandi Saat Ini');
        $response->assertSee('Perbarui Kata Sandi');
        $response->assertSee('data-bottom-overflow-active="true"', false);
    }

    public function test_customer_can_update_profile_synced_to_users_and_customers_and_clear_address(): void
    {
        $user = User::factory()->customer()->create([
            'name' => 'Nama Lama',
            'email' => 'pelanggan.sync@example.com',
            'is_active' => true,
        ]);

        $customer = Customer::factory()->create([
            'user_id' => $user->id,
            'name' => 'Nama Lama',
            'phone' => '081211112222',
            'address' => null,
        ]);

        $response = $this->actingAs($user)
            ->followingRedirects()
            ->patch(route('customer.profile.update'), [
                'name' => '  Nama Baru Pelanggan  ',
                'phone' => '  081233334444  ',
                'address' => '  Jl. Soekarno Hatta No. 15, Malang  ',
            ]);

        $response->assertOk();
        $this->assertSame(
            1,
            substr_count($response->getContent(), 'Profil Anda berhasil diperbarui.'),
            'Harus hanya ada 1 banner notifikasi sukses (anti-regresi BUG-30).'
        );

        $user->refresh();
        $customer->refresh();

        $this->assertSame('Nama Baru Pelanggan', $user->name);
        $this->assertSame('Nama Baru Pelanggan', $customer->name);
        $this->assertSame('081233334444', $customer->phone);
        $this->assertSame('Jl. Soekarno Hatta No. 15, Malang', $customer->address);

        // Kosongkan alamat kembali menjadi null
        $clearResponse = $this->actingAs($user)
            ->patch(route('customer.profile.update'), [
                'name' => 'Nama Baru Pelanggan',
                'phone' => '081233334444',
                'address' => '   ',
            ]);

        $clearResponse->assertRedirect(route('customer.profile.edit'));
        $this->assertNull($customer->fresh()->address);
    }

    public function test_tampered_email_payload_is_ignored_on_profile_update(): void
    {
        $user = User::factory()->customer()->create([
            'name' => 'Rina Kartika',
            'email' => 'rina.asli@example.com',
            'is_active' => true,
        ]);

        Customer::factory()->create([
            'user_id' => $user->id,
            'name' => 'Rina Kartika',
            'phone' => '081299990001',
        ]);

        $response = $this->actingAs($user)->patch(route('customer.profile.update'), [
            'name' => 'Rina Kartika',
            'email' => 'attacker@evil.example',
            'phone' => '081299990001',
            'address' => 'Jl. Mawar No. 5',
        ]);

        $response->assertRedirect(route('customer.profile.edit'));
        $this->assertSame('rina.asli@example.com', $user->fresh()->email);
    }

    public function test_profile_update_validates_phone_format_cross_format_duplicates_and_address_length(): void
    {
        $otherUser = User::factory()->customer()->create(['is_active' => true]);
        Customer::factory()->create([
            'user_id' => $otherUser->id,
            'name' => 'Pelanggan Lain',
            'phone' => '081277778888',
        ]);

        $user = User::factory()->customer()->create([
            'name' => 'Pelanggan Aktif',
            'is_active' => true,
        ]);

        $customer = Customer::factory()->create([
            'user_id' => $user->id,
            'name' => 'Pelanggan Aktif',
            'phone' => '081255556666',
        ]);

        // Format nomor tidak valid (0681 & telepon rumah)
        foreach (['068112345678', '0341555666', 'abc123'] as $invalidPhone) {
            $this->actingAs($user)
                ->patch(route('customer.profile.update'), [
                    'name' => 'Pelanggan Aktif',
                    'phone' => $invalidPhone,
                ])
                ->assertSessionHasErrors('phone');
        }

        // Duplikat lintas format milik pelanggan lain (08, 628, +628)
        foreach (['081277778888', '6281277778888', '+6281277778888'] as $duplicatePhone) {
            $this->actingAs($user)
                ->patch(route('customer.profile.update'), [
                    'name' => 'Pelanggan Aktif',
                    'phone' => $duplicatePhone,
                ])
                ->assertSessionHasErrors('phone');
        }

        // Alamat melebihi 500 karakter ditolak
        $this->actingAs($user)
            ->patch(route('customer.profile.update'), [
                'name' => 'Pelanggan Aktif',
                'phone' => '081255556666',
                'address' => str_repeat('a', 501),
            ])
            ->assertSessionHasErrors('address');

        // Menggunakan nomor milik sendiri dalam variasi +62 tetap diperbolehkan
        $this->actingAs($user)
            ->patch(route('customer.profile.update'), [
                'name' => 'Pelanggan Aktif',
                'phone' => '+6281255556666',
                'address' => str_repeat('b', 500),
            ])
            ->assertRedirect(route('customer.profile.edit'))
            ->assertSessionHasNoErrors();

        $this->assertSame('081255556666', $customer->fresh()->phone);
    }

    public function test_non_google_customer_can_update_password_and_invalidates_other_sessions(): void
    {
        $user = User::factory()->customer()->create([
            'password' => 'OldPassword123',
            'google_id' => null,
            'remember_token' => 'initial-remember-token',
            'is_active' => true,
        ]);

        Customer::factory()->create([
            'user_id' => $user->id,
            'name' => $user->name,
            'phone' => '081244445555',
        ]);

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->insert([
                'id' => 'other-device-session-id',
                'user_id' => $user->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'OtherDevice/1.0',
                'payload' => base64_encode('dummy'),
                'last_activity' => time(),
            ]);
        }

        $response = $this->actingAs($user)->patch(route('customer.profile.password.update'), [
            'current_password' => 'OldPassword123',
            'password' => 'NewPassword456',
            'password_confirmation' => 'NewPassword456',
        ]);

        $response->assertRedirect(route('customer.profile.edit'));
        $response->assertSessionHas('status', 'Kata sandi akun Anda berhasil diperbarui.');
        $this->assertAuthenticatedAs($user);

        $user->refresh();
        $this->assertTrue(Hash::check('NewPassword456', $user->password));
        $this->assertNotSame('initial-remember-token', $user->remember_token);

        if (Schema::hasTable('sessions')) {
            $this->assertDatabaseMissing('sessions', [
                'id' => 'other-device-session-id',
            ]);
        }
    }

    public function test_password_update_rejects_wrong_current_password_same_password_and_invalid_confirmation(): void
    {
        $user = User::factory()->customer()->create([
            'password' => 'CurrentPass123',
            'google_id' => null,
            'is_active' => true,
        ]);

        // Password saat ini salah
        $this->actingAs($user)
            ->patch(route('customer.profile.password.update'), [
                'current_password' => 'SalahPass123',
                'password' => 'NewPass1234',
                'password_confirmation' => 'NewPass1234',
            ])
            ->assertSessionHasErrors('current_password');

        // Password baru sama dengan password saat ini
        $this->actingAs($user)
            ->patch(route('customer.profile.password.update'), [
                'current_password' => 'CurrentPass123',
                'password' => 'CurrentPass123',
                'password_confirmation' => 'CurrentPass123',
            ])
            ->assertSessionHasErrors('password');

        // Konfirmasi tidak cocok
        $this->actingAs($user)
            ->patch(route('customer.profile.password.update'), [
                'current_password' => 'CurrentPass123',
                'password' => 'NewPass1234',
                'password_confirmation' => 'BedaPass1234',
            ])
            ->assertSessionHasErrors('password');

        // Kurang dari 8 karakter
        $this->actingAs($user)
            ->patch(route('customer.profile.password.update'), [
                'current_password' => 'CurrentPass123',
                'password' => 'short7',
                'password_confirmation' => 'short7',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('CurrentPass123', $user->fresh()->password));
    }

    public function test_password_update_is_rate_limited_after_six_attempts(): void
    {
        $user = User::factory()->customer()->create([
            'password' => 'ValidPass123',
            'google_id' => null,
            'is_active' => true,
        ]);

        for ($attempt = 1; $attempt <= 6; $attempt++) {
            $this->actingAs($user)
                ->patch(route('customer.profile.password.update'), [
                    'current_password' => 'WrongPass'.$attempt,
                    'password' => 'NewPassword123',
                    'password_confirmation' => 'NewPassword123',
                ])
                ->assertStatus(302);
        }

        $this->actingAs($user)
            ->patch(route('customer.profile.password.update'), [
                'current_password' => 'WrongPass7',
                'password' => 'NewPassword123',
                'password_confirmation' => 'NewPassword123',
            ])
            ->assertStatus(429);
    }

    public function test_google_oauth_customer_sees_google_status_card_and_is_forbidden_from_password_update(): void
    {
        $googleUser = User::factory()->customer()->create([
            'name' => 'Google Customer',
            'email' => 'google.customer@gmail.com',
            'google_id' => 'google-sub-9999',
            'is_active' => true,
        ]);

        Customer::factory()->create([
            'user_id' => $googleUser->id,
            'name' => 'Google Customer',
            'phone' => '081399998888',
        ]);

        $response = $this->actingAs($googleUser)->get(route('customer.profile.edit'));

        $response->assertOk();
        $response->assertSee('Terhubung dengan Akun Google');
        $response->assertDontSee('name="current_password"', false);

        $this->actingAs($googleUser)
            ->patch(route('customer.profile.password.update'), [
                'current_password' => 'anything',
                'password' => 'NewPassword123',
                'password_confirmation' => 'NewPassword123',
            ])
            ->assertForbidden();
    }

    public function test_google_customer_without_customer_record_links_walkin_or_creates_customer_on_profile_update(): void
    {
        // Kasus A: menautkan customer walk-in lintas format & menjaga alamat lama bila input alamat kosong
        $walkIn = Customer::factory()->create([
            'user_id' => null,
            'name' => 'Walk-in Kasir',
            'phone' => '+62 (813) 5555-6666',
            'address' => 'Jl. Kasir Lama No. 1',
        ]);

        $googleUserA = User::factory()->customer()->create([
            'name' => 'Google A',
            'google_id' => 'google-sub-a',
            'is_active' => true,
        ]);

        $this->actingAs($googleUserA)
            ->patch(route('customer.profile.update'), [
                'name' => 'Google A Updated',
                'phone' => '+6281355556666',
                'address' => '',
            ])
            ->assertRedirect(route('customer.profile.edit'));

        $walkIn->refresh();
        $this->assertSame($googleUserA->id, $walkIn->user_id);
        $this->assertSame('081355556666', $walkIn->phone);
        $this->assertSame('Google A Updated', $walkIn->name);
        $this->assertSame('Jl. Kasir Lama No. 1', $walkIn->address);

        // Kasus B: membuat record customer baru jika belum ada
        $googleUserB = User::factory()->customer()->create([
            'name' => 'Google B',
            'google_id' => 'google-sub-b',
            'is_active' => true,
        ]);

        $this->actingAs($googleUserB)
            ->patch(route('customer.profile.update'), [
                'name' => 'Google B Baru',
                'phone' => '081377771111',
                'address' => 'Jl. Baru No. 9, Malang',
            ])
            ->assertRedirect(route('customer.profile.edit'));

        $this->assertDatabaseHas('customers', [
            'user_id' => $googleUserB->id,
            'name' => 'Google B Baru',
            'phone' => '081377771111',
            'address' => 'Jl. Baru No. 9, Malang',
        ]);

        // Kasus C: tidak boleh merebut nomor yang sudah dimiliki user lain
        $googleUserC = User::factory()->customer()->create([
            'name' => 'Google C',
            'google_id' => 'google-sub-c',
            'is_active' => true,
        ]);

        $this->actingAs($googleUserC)
            ->patch(route('customer.profile.update'), [
                'name' => 'Google C',
                'phone' => '6281377771111',
                'address' => 'Jl. Coba Rebut',
            ])
            ->assertSessionHasErrors('phone');
    }

    public function test_profile_update_does_not_claim_multiple_matching_walk_in_customers(): void
    {
        Customer::factory()->create(['user_id' => null, 'phone' => '+62 (813) 5555-6666']);
        Customer::factory()->create(['user_id' => null, 'phone' => '081355556666']);
        $customerUser = User::factory()->customer()->create();

        $this->actingAs($customerUser)->patch(route('customer.profile.update'), [
            'name' => 'Pelanggan Baru',
            'phone' => '6281355556666',
        ])->assertSessionHasErrors('phone');

        $this->assertNull($customerUser->fresh()->customer);
        $this->assertSame(2, Customer::query()->whereNull('user_id')->count());
    }

    public function test_registration_supports_optional_address_filled_omitted_and_max_length(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Alamat')
            ->assertSee('(Opsional)');

        // Dengan alamat terisi
        $this->post(route('register.store'), [
            'name' => 'Dewi Lestari',
            'phone' => '081266667777',
            'email' => 'dewi.alamat@example.com',
            'address' => '  Jl. Ijen No. 25, Malang  ',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            '_hp_website' => '',
            '_hp_timestamp' => time() - 5,
        ])->assertRedirect(route('customer.dashboard'));

        $this->assertDatabaseHas('customers', [
            'phone' => '081266667777',
            'address' => 'Jl. Ijen No. 25, Malang',
        ]);

        auth()->logout();

        // Alamat hanya spasi -> tersimpan null
        $this->post(route('register.store'), [
            'name' => 'Eko Prasetyo',
            'phone' => '081266668888',
            'email' => 'eko.tanpaalamat@example.com',
            'address' => '    ',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            '_hp_website' => '',
            '_hp_timestamp' => time() - 5,
        ])->assertRedirect(route('customer.dashboard'));

        $ekoCustomer = Customer::where('phone', '081266668888')->first();
        $this->assertNotNull($ekoCustomer);
        $this->assertNull($ekoCustomer->address);

        auth()->logout();

        // Alamat > 500 karakter ditolak
        $this->post(route('register.store'), [
            'name' => 'Fajar Panjang',
            'phone' => '081266669999',
            'email' => 'fajar.panjang@example.com',
            'address' => str_repeat('x', 501),
            'password' => 'password123',
            'password_confirmation' => 'password123',
            '_hp_website' => '',
            '_hp_timestamp' => time() - 5,
        ])->assertSessionHasErrors('address');
    }

    public function test_google_complete_profile_supports_optional_address_and_preserves_walkin_address_when_omitted(): void
    {
        $googleNew = User::factory()->customer()->create([
            'name' => 'Google Alamat Baru',
            'google_id' => 'google-addr-1',
            'is_active' => true,
        ]);

        $this->actingAs($googleNew)
            ->get(route('auth.google.complete-profile'))
            ->assertOk()
            ->assertSee('Alamat')
            ->assertSee('(Opsional)');

        $this->actingAs($googleNew)
            ->post(route('auth.google.complete-profile.store'), [
                'phone' => '081388881111',
                'address' => '  Jl. Dieng No. 7, Malang  ',
            ])
            ->assertRedirect(route('customer.dashboard'));

        $this->assertDatabaseHas('customers', [
            'user_id' => $googleNew->id,
            'phone' => '081388881111',
            'address' => 'Jl. Dieng No. 7, Malang',
        ]);

        // Menautkan walk-in dengan alamat sudah dicatat kasir -> biarkan alamat kasir bila input kosong
        $walkInPreserve = Customer::factory()->create([
            'user_id' => null,
            'name' => 'Walk-in Terdaftar',
            'phone' => '081388882222',
            'address' => 'Jl. Kasir Tersimpan No. 3',
        ]);

        $googleLinkEmpty = User::factory()->customer()->create([
            'name' => 'Google Link Kosong',
            'google_id' => 'google-addr-2',
            'is_active' => true,
        ]);

        $this->actingAs($googleLinkEmpty)
            ->post(route('auth.google.complete-profile.store'), [
                'phone' => '081388882222',
                'address' => '',
            ])
            ->assertRedirect(route('customer.dashboard'));

        $this->assertSame('Jl. Kasir Tersimpan No. 3', $walkInPreserve->fresh()->address);

        // Menautkan walk-in dengan input alamat baru -> perbarui alamat
        $walkInOverwrite = Customer::factory()->create([
            'user_id' => null,
            'name' => 'Walk-in Perbarui',
            'phone' => '081388883333',
            'address' => 'Jl. Lama No. 1',
        ]);

        $googleLinkUpdate = User::factory()->customer()->create([
            'name' => 'Google Link Baru',
            'google_id' => 'google-addr-3',
            'is_active' => true,
        ]);

        $this->actingAs($googleLinkUpdate)
            ->post(route('auth.google.complete-profile.store'), [
                'phone' => '081388883333',
                'address' => 'Jl. Diperbarui Customer No. 99',
            ])
            ->assertRedirect(route('customer.dashboard'));

        $this->assertSame('Jl. Diperbarui Customer No. 99', $walkInOverwrite->fresh()->address);
    }
}
