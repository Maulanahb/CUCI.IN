<?php

namespace Tests\Feature\Auth;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->withoutVite();

        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('Daftar Akun Pelanggan');
        $response->assertSee('CUCI');
        $response->assertSee('_hp_website');
    }

    public function test_authenticated_user_is_redirected_away_from_registration(): void
    {
        $user = User::factory()->customer()->create();

        $response = $this->actingAs($user)->get('/register');

        $response->assertRedirect(route('dashboard'));
    }

    public function test_new_customer_can_register_successfully(): void
    {
        $response = $this->post('/register', [
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
            'email' => 'budi@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            '_hp_website' => '',
            '_hp_timestamp' => time() - 5,
        ]);

        $response->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'budi@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('Budi Santoso', $user->name);
        $this->assertSame('customer', $user->role);
        $this->assertTrue($user->is_active);

        $customer = Customer::where('user_id', $user->id)->first();
        $this->assertNotNull($customer);
        $this->assertSame('Budi Santoso', $customer->name);
        $this->assertSame('081234567890', $customer->phone);
    }

    public function test_registration_fails_if_email_is_already_registered(): void
    {
        User::factory()->create([
            'email' => 'budi@example.com',
        ]);

        $response = $this->post('/register', [
            'name' => 'Budi Baru',
            'phone' => '081299998888',
            'email' => 'budi@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            '_hp_website' => '',
            '_hp_timestamp' => time() - 5,
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_registration_fails_if_password_confirmation_does_not_match(): void
    {
        $response = $this->post('/register', [
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
            'email' => 'budi@example.com',
            'password' => 'password123',
            'password_confirmation' => 'beda12345',
            '_hp_website' => '',
            '_hp_timestamp' => time() - 5,
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_registration_blocked_by_honeypot_trap_if_bot_fills_hidden_field(): void
    {
        $response = $this->post('/register', [
            'name' => 'Spam Bot',
            'phone' => '081234567890',
            'email' => 'bot@spammer.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            '_hp_website' => 'http://spam-link-promo.com',
            '_hp_timestamp' => time() - 5,
        ]);

        $response->assertSessionHasErrors();
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'bot@spammer.com']);
    }

    public function test_registration_blocked_if_submitted_faster_than_threshold(): void
    {
        // Bot mengirim form instan (0 detik setelah page load)
        $response = $this->post('/register', [
            'name' => 'Fast Bot',
            'phone' => '081234567890',
            'email' => 'fast@bot.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            '_hp_website' => '',
            '_hp_timestamp' => time(),
        ]);

        $response->assertSessionHasErrors();
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'fast@bot.com']);
    }

    public function test_registered_customer_can_access_customer_dashboard(): void
    {
        $this->withoutVite();

        $user = User::factory()->customer()->create();
        Customer::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'phone' => '08123456789',
        ]);

        $response = $this->actingAs($user)->get('/customer/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Selamat Datang');
        $response->assertSee($user->name);
    }

    public function test_customer_cannot_access_admin_or_staff_dashboard(): void
    {
        $customerUser = User::factory()->customer()->create();

        $this->actingAs($customerUser)->get('/admin/dashboard')->assertStatus(403);
        $this->actingAs($customerUser)->get('/staff/dashboard')->assertStatus(403);
    }

    public function test_login_page_contains_link_to_customer_registration(): void
    {
        $this->withoutVite();

        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee(route('register'));
        $response->assertSee('Daftar Pelanggan');
    }

    public function test_registration_fails_if_phone_number_is_too_short_or_invalid(): void
    {
        // 1. Uji nomor pendek 4 digit (kasus BUG-06: 0681)
        $responseShort = $this->post('/register', [
            'name' => 'Pelanggan Uji',
            'phone' => '0681',
            'email' => 'short@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            '_hp_website' => '',
            '_hp_timestamp' => time() - 5,
        ]);

        $responseShort->assertSessionHasErrors('phone');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'short@example.com']);

        // 2. Uji nomor telepon rumah / bukan seluler (021...)
        $responseLandline = $this->post('/register', [
            'name' => 'Pelanggan Rumah',
            'phone' => '0217654321',
            'email' => 'landline@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            '_hp_website' => '',
            '_hp_timestamp' => time() - 5,
        ]);

        $responseLandline->assertSessionHasErrors('phone');
        $this->assertGuest();

        // 3. Uji nomor mengandung karakter non-angka
        $responseLetters = $this->post('/register', [
            'name' => 'Pelanggan Karakter',
            'phone' => '0812abcd1234',
            'email' => 'letters@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            '_hp_website' => '',
            '_hp_timestamp' => time() - 5,
        ]);

        $responseLetters->assertSessionHasErrors('phone');
        $this->assertGuest();
    }

    public function test_registration_succeeds_with_various_valid_indonesian_phone_formats(): void
    {
        $validPhones = [
            'format_lokal' => ['081234567890', '081234567890'],
            'format_plus_62' => ['+6281234567891', '081234567891'],
            'format_62' => ['6281234567892', '081234567892'],
            'format_berpemisah' => ['+62 (812) 3456-789301', '08123456789301'],
        ];

        foreach ($validPhones as $key => [$phone, $expectedPhone]) {
            $email = "user_{$key}@example.com";

            $response = $this->post('/register', [
                'name' => "User {$key}",
                'phone' => $phone,
                'email' => $email,
                'password' => 'password123',
                'password_confirmation' => 'password123',
                '_hp_website' => '',
                '_hp_timestamp' => time() - 5,
            ]);

            $response->assertSessionHasNoErrors();
            $response->assertRedirect(route('customer.dashboard'));

            $this->assertDatabaseHas('users', ['email' => $email]);
            $this->assertSame($expectedPhone, auth()->user()->customer->phone);

            // Logout untuk iterasi pengujian berikutnya
            auth()->logout();
        }
    }

    public function test_registration_displays_phone_error_when_non_text_input_is_flashed(): void
    {
        $this->from(route('register'))->followingRedirects()->post(route('register.store'), [
            'name' => 'Pelanggan Baru',
            'phone' => ['081234567890'],
            'email' => 'invalid-phone@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            '_hp_timestamp' => time() - 5,
        ])->assertOk()->assertSee('id="phone-error"', false);

        $this->assertDatabaseMissing('users', ['email' => 'invalid-phone@example.com']);
    }

    /** @return array{name: string, phone: string, email: string, password: string, password_confirmation: string, _hp_timestamp: int} */
    private function registrationData(string $phone): array
    {
        return [
            'name' => 'Pelanggan Uji',
            'phone' => $phone,
            'email' => 'registrasi@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            '_hp_timestamp' => time() - 5,
        ];
    }

    public function test_registration_returns_specific_phone_error_messages_for_too_short_too_long_non_mobile_and_letters(): void
    {
        foreach ([
            ['081234567', 'terlalu pendek'],
            ['081234567890123', 'terlalu panjang'],
            ['0681', 'diawali 08 atau +628'],
            ['0812abcd1234', 'hanya boleh berisi angka'],
        ] as [$phone, $message]) {
            $this->post(route('register.store'), $this->registrationData($phone))
                ->assertSessionHasErrors('phone');
            $this->assertStringContainsString($message, session('errors')->first('phone'));
        }
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_phone_already_owned_by_another_registered_account_across_formats(): void
    {
        Customer::factory()->withAccount()->create(['phone' => '081234567890']);
        foreach (['081234567890', '+6281234567890', '6281234567890', '+62 (812) 3456-7890', '81234567890'] as $phone) {
            $this->post(route('register.store'), $this->registrationData($phone))
                ->assertSessionHasErrors(['phone' => 'Nomor WhatsApp / HP ini sudah terhubung dengan akun pelanggan lain.']);
            $this->assertGuest();
        }
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_registration_allows_phone_from_unclaimed_walkin_customer_without_claiming_their_record(): void
    {
        $walkIn = Customer::factory()->create(['phone' => '081299991111']);
        $this->post(route('register.store'), $this->registrationData('+6281299991111'))
            ->assertRedirect(route('customer.dashboard'));
        $this->assertNull($walkIn->refresh()->user_id);
        $this->assertDatabaseCount('customers', 2);
        $this->assertDatabaseHas('customers', ['phone' => $walkIn->phone, 'user_id' => auth()->id()]);
    }

    public function test_registration_phone_input_exposes_digit_hint_maxlength_and_accessible_error_attributes(): void
    {
        $this->get(route('register'))->assertOk()
            ->assertSeeInOrder(['id="phone"', 'maxlength="24"', 'aria-invalid="false"', 'aria-describedby="phone-hint"', 'id="phone-hint"'], false)
            ->assertSeeText('10–14 digit')->assertDontSee('id="phone-error"', false);

        $this->from(route('register'))->followingRedirects()
            ->post(route('register.store'), $this->registrationData('081234'))
            ->assertOk()->assertSeeInOrder(['id="phone"', 'aria-invalid="true"', 'aria-describedby="phone-error phone-hint"', 'id="phone-error" role="alert"'], false)
            ->assertSeeText('terlalu pendek');
    }
}
