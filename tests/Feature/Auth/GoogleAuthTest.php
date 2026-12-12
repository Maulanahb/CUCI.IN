<?php

namespace Tests\Feature\Auth;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.google', [
            'client_id' => 'test-google-client-id',
            'client_secret' => 'test-google-client-secret',
            'redirect' => 'http://localhost:8000/auth/google/callback',
        ]);
    }

    protected function mockGoogleProviderWithUser(SocialiteUser $socialiteUser): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);
    }

    public function test_login_and_register_pages_display_google_login_button(): void
    {
        $this->withoutVite();

        $loginResponse = $this->get(route('login'));
        $loginResponse->assertOk();
        $loginResponse->assertSee(route('auth.google.redirect'));
        $loginResponse->assertSee('Masuk dengan Google');

        $registerResponse = $this->get(route('register'));
        $registerResponse->assertOk();
        $registerResponse->assertSee(route('auth.google.redirect'));
        $registerResponse->assertSee('Daftar dengan Google');
    }

    public function test_google_redirect_fails_gracefully_when_credentials_missing(): void
    {
        config()->set('services.google.client_id', null);
        config()->set('services.google.client_secret', null);

        $response = $this->get(route('auth.google.redirect'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_google_redirect_sends_guest_to_google_oauth_provider(): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('redirect')
            ->once()
            ->andReturn(redirect('https://accounts.google.com/o/oauth2/auth'));

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);

        $response = $this->get(route('auth.google.redirect'));

        $response->assertRedirect('https://accounts.google.com/o/oauth2/auth');
    }

    public function test_google_redirect_normalizes_mismatched_host_to_callback_origin(): void
    {
        $response = $this->get('http://127.0.0.1:8000/auth/google/redirect');

        $response->assertRedirect('http://localhost:8000/auth/google/redirect');
    }

    public function test_new_google_customer_is_created_and_redirected_to_complete_profile(): void
    {
        $socialiteUser = SocialiteUser::fake([
            'id' => 'google-sub-1001',
            'name' => 'Siti Pelanggan',
            'email' => 'Siti.Pelanggan@gmail.com',
            'email_verified' => true,
        ]);
        $this->mockGoogleProviderWithUser($socialiteUser);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('auth.google.complete-profile'));

        $user = User::query()->where('email', 'siti.pelanggan@gmail.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('customer', $user->role);
        $this->assertSame('google-sub-1001', $user->google_id);
        $this->assertTrue($user->is_active);
        $this->assertNull($user->customer);
        $this->assertAuthenticatedAs($user);
    }

    public function test_google_customer_can_complete_phone_profile_and_reach_dashboard(): void
    {
        /** @var User $user */
        $user = User::factory()->customer()->create([
            'name' => 'Budi Google',
            'email' => 'budi.google@gmail.com',
            'google_id' => 'google-sub-2002',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('auth.google.complete-profile'))
            ->assertOk()
            ->assertSee('Lengkapi Nomor WhatsApp')
            ->assertSee('budi.google@gmail.com');

        $response = $this->actingAs($user)
            ->post(route('auth.google.complete-profile.store'), [
                'phone' => '+6281234567890',
            ]);

        $response->assertRedirect(route('customer.dashboard'));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('customers', [
            'user_id' => $user->id,
            'name' => 'Budi Google',
            'phone' => '081234567890',
        ]);
    }

    public function test_google_customer_sees_explicit_skip_link_instead_of_ambiguous_home_link_and_can_reach_dashboard(): void
    {
        $this->withoutVite();

        /** @var User $user */
        $user = User::factory()->customer()->create([
            'name' => 'Kemaulan',
            'email' => 'kemaulan@gmail.com',
            'google_id' => 'google-sub-2099',
            'is_active' => true,
        ]);

        $completeProfileResponse = $this->actingAs($user)
            ->get(route('auth.google.complete-profile'));

        $completeProfileResponse->assertOk();
        $completeProfileResponse->assertDontSee('Kembali ke Beranda');
        $completeProfileResponse->assertSee('Lacak Nota');
        $completeProfileResponse->assertSee('Ganti akun / Keluar');
        $completeProfileResponse->assertSee('Lewati dulu, lanjut ke Dashboard');
        $completeProfileResponse->assertSee(route('customer.dashboard'), false);
        $this->assertSame(1, substr_count($completeProfileResponse->getContent(), 'id="complete-profile-skip-link"'));

        $dashboardResponse = $this->actingAs($user)
            ->get(route('customer.dashboard'));

        $dashboardResponse->assertOk();
        $dashboardResponse->assertSee('Nomor WhatsApp belum dilengkapi');
        $dashboardResponse->assertSee(route('auth.google.complete-profile'), false);
    }

    public function test_google_customer_completing_profile_links_existing_unclaimed_pos_customer_by_phone(): void
    {
        $unclaimedCustomer = Customer::factory()->create([
            'user_id' => null,
            'name' => 'Pelanggan Kasir Lama',
            'phone' => '+6281399998888',
        ]);

        /** @var User $user */
        $user = User::factory()->customer()->create([
            'name' => 'Pelanggan Google Baru',
            'email' => 'pelanggan.lama@gmail.com',
            'google_id' => 'google-sub-3003',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)
            ->post(route('auth.google.complete-profile.store'), [
                'phone' => '081399998888',
            ]);

        $response->assertRedirect(route('customer.dashboard'));
        $response->assertSessionHas('status');
        $this->assertDatabaseCount('customers', 1);
        $this->assertSame($user->id, $unclaimedCustomer->fresh()->user_id);
        $this->assertSame('081399998888', $unclaimedCustomer->fresh()->phone);
    }

    public function test_google_complete_profile_rejects_short_invalid_phone_and_phone_owned_by_another_user(): void
    {
        $otherOwner = User::factory()->customer()->create();
        Customer::factory()->create([
            'user_id' => $otherOwner->id,
            'phone' => '+62 (812) 9999-7777',
        ]);

        /** @var User $user */
        $user = User::factory()->customer()->create([
            'google_id' => 'google-sub-4004',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->post(route('auth.google.complete-profile.store'), [
                'phone' => '0681',
            ])
            ->assertSessionHasErrors('phone');

        $this->actingAs($user)
            ->post(route('auth.google.complete-profile.store'), [
                'phone' => '081299997777',
            ])
            ->assertSessionHasErrors('phone');

        $this->assertNull($user->fresh()->customer);
    }

    public function test_google_completion_does_not_claim_ambiguous_phone_records(): void
    {
        Customer::factory()->create(['user_id' => null, 'phone' => '+6281234567890']);
        Customer::factory()->create(['user_id' => null, 'phone' => '081234567890']);
        $user = User::factory()->customer()->create(['google_id' => 'google-sub-ambiguous']);

        $this->actingAs($user)->post(route('auth.google.complete-profile.store'), [
            'phone' => '6281234567890',
        ])->assertSessionHasErrors('phone');

        $this->assertNull($user->fresh()->customer);
        $this->assertSame(2, Customer::query()->whereNull('user_id')->count());
    }

    public function test_existing_active_customer_auto_links_google_id_and_skips_complete_profile(): void
    {
        /** @var User $customerUser */
        $customerUser = User::factory()->customer()->create([
            'email' => 'customer.lama@gmail.com',
            'google_id' => null,
            'is_active' => true,
        ]);
        Customer::factory()->create([
            'user_id' => $customerUser->id,
            'phone' => '081234560001',
        ]);

        $socialiteUser = SocialiteUser::fake([
            'id' => 'google-sub-5005',
            'name' => 'Customer Lama',
            'email' => 'customer.lama@gmail.com',
            'email_verified' => true,
        ]);
        $this->mockGoogleProviderWithUser($socialiteUser);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticatedAs($customerUser);
        $this->assertSame('google-sub-5005', $customerUser->fresh()->google_id);
    }

    public function test_admin_and_staff_accounts_are_rejected_from_google_login(): void
    {
        User::factory()->admin()->create([
            'email' => 'admin.outlet@gmail.com',
            'is_active' => true,
        ]);
        User::factory()->staff()->create([
            'email' => 'kasir.outlet@gmail.com',
            'is_active' => true,
        ]);

        $this->mockGoogleProviderWithUser(SocialiteUser::fake([
            'id' => 'google-admin-1',
            'name' => 'Admin Outlet',
            'email' => 'admin.outlet@gmail.com',
            'email_verified' => true,
        ]));

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->mockGoogleProviderWithUser(SocialiteUser::fake([
            'id' => 'google-staff-1',
            'name' => 'Kasir Outlet',
            'email' => 'kasir.outlet@gmail.com',
            'email_verified' => true,
        ]));

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_inactive_customer_account_is_rejected_from_google_login(): void
    {
        $inactive = User::factory()->customer()->inactive()->create([
            'email' => 'nonaktif.customer@gmail.com',
        ]);

        $this->mockGoogleProviderWithUser(SocialiteUser::fake([
            'id' => 'google-sub-inactive',
            'name' => 'Customer Nonaktif',
            'email' => 'nonaktif.customer@gmail.com',
            'email_verified' => true,
        ]));

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertNull($inactive->fresh()->google_id);
    }

    public function test_cancelled_or_failed_google_callback_redirects_to_login_with_error(): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')
            ->once()
            ->andThrow(new RuntimeException('User cancelled OAuth consent.'));

        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
