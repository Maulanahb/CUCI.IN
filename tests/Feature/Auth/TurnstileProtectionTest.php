<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\TurnstileVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TurnstileProtectionTest extends TestCase
{
    use RefreshDatabase;

    private function enableTurnstile(): void
    {
        config([
            'services.turnstile.enabled' => true,
            'services.turnstile.site_key' => 'test-site-key',
            'services.turnstile.secret_key' => 'test-secret-key',
        ]);
    }

    public function test_turnstile_widget_is_not_rendered_when_keys_are_not_configured(): void
    {
        $this->withoutVite();

        config([
            'services.turnstile.enabled' => true,
            'services.turnstile.site_key' => null,
            'services.turnstile.secret_key' => null,
        ]);

        foreach (['/register', '/login', '/forgot-password'] as $path) {
            $response = $this->get($path);
            $response->assertOk();
            $response->assertDontSee('challenges.cloudflare.com/turnstile/v0/api.js', false);
            $response->assertDontSee('class="cf-turnstile"', false);
        }
    }

    public function test_turnstile_widget_is_rendered_on_auth_forms_when_configured(): void
    {
        $this->withoutVite();
        $this->enableTurnstile();

        $cases = [
            '/register' => 'register',
            '/login' => 'login',
            '/forgot-password' => 'forgot-password',
        ];

        foreach ($cases as $path => $expectedAction) {
            $response = $this->get($path);
            $response->assertOk();
            $response->assertSee('https://challenges.cloudflare.com/turnstile/v0/api.js', false);
            $response->assertSee('data-sitekey="test-site-key"', false);
            $response->assertSee('data-action="'.$expectedAction.'"', false);
        }
    }

    public function test_registration_requires_valid_turnstile_token_when_enabled(): void
    {
        $this->enableTurnstile();

        Http::fake(static function (Request $request) {
            return match ($request['response'] ?? '') {
                'bad-token' => Http::response([
                    'success' => false,
                    'error-codes' => ['invalid-input-response'],
                ], 200),
                'replayed-login-token' => Http::response([
                    'success' => true,
                    'action' => 'login',
                ], 200),
                'server-error-token' => Http::response([], 500),
                'valid-register-token' => Http::response([
                    'success' => true,
                    'action' => 'register',
                    'hostname' => 'portal-cuciin.web.id',
                ], 200),
                default => Http::response(['success' => false], 200),
            };
        });

        $basePayload = [
            'name' => 'Pelanggan Turnstile',
            'phone' => '081234567890',
            'email' => 'turnstile@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            '_hp_website' => '',
            '_hp_timestamp' => time() - 5,
        ];

        // 1. Tanpa token -> gagal validasi sebelum memanggil Cloudflare
        $missing = $this->post('/register', $basePayload);
        $missing->assertSessionHasErrors('cf-turnstile-response');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'turnstile@example.com']);
        Http::assertNothingSent();

        // 2. Token ditolak oleh Cloudflare
        $invalid = $this->post('/register', [
            ...$basePayload,
            'cf-turnstile-response' => 'bad-token',
        ]);
        $invalid->assertSessionHasErrors('cf-turnstile-response');
        $this->assertDatabaseMissing('users', ['email' => 'turnstile@example.com']);

        // 3. Token valid tapi action berasal dari form lain (replay cross-form)
        $wrongAction = $this->post('/register', [
            ...$basePayload,
            'cf-turnstile-response' => 'replayed-login-token',
        ]);
        $wrongAction->assertSessionHasErrors('cf-turnstile-response');
        $this->assertDatabaseMissing('users', ['email' => 'turnstile@example.com']);

        // 4. Cloudflare API error 500 -> fail-closed
        $serverErr = $this->post('/register', [
            ...$basePayload,
            'cf-turnstile-response' => 'server-error-token',
        ]);
        $serverErr->assertSessionHasErrors('cf-turnstile-response');
        $this->assertDatabaseMissing('users', ['email' => 'turnstile@example.com']);

        // 5. Token valid & action cocok -> registrasi sukses
        $valid = $this->post('/register', [
            ...$basePayload,
            'cf-turnstile-response' => 'valid-register-token',
        ]);
        $valid->assertRedirect(route('customer.dashboard'));
        $valid->assertSessionHasNoErrors();
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'turnstile@example.com']);

        Http::assertSent(static fn (Request $request): bool => $request->url() === TurnstileVerifier::SITEVERIFY_URL
            && $request['secret'] === 'test-secret-key'
            && $request['response'] === 'valid-register-token'
            && filled($request['idempotency_key'] ?? null));
    }

    public function test_login_requires_valid_turnstile_token_when_enabled(): void
    {
        $this->enableTurnstile();

        $user = User::factory()->customer()->create([
            'email' => 'login-turnstile@example.com',
            'password' => 'password123',
            'is_active' => true,
        ]);

        Http::fake(static function (Request $request) {
            return match ($request['response'] ?? '') {
                'valid-login-token' => Http::response([
                    'success' => true,
                    'action' => 'login',
                ], 200),
                default => Http::response(['success' => false], 200),
            };
        });

        // 1. Tanpa token -> gagal validasi sebelum Auth::attempt
        $missing = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);
        $missing->assertSessionHasErrors('cf-turnstile-response');
        $this->assertGuest();
        Http::assertNothingSent();

        // 2. Token ditolak -> tetap guest
        $rejected = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
            'cf-turnstile-response' => 'bad-login-token',
        ]);
        $rejected->assertSessionHasErrors('cf-turnstile-response');
        $this->assertGuest();

        // 3. Token valid -> login berhasil
        $ok = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
            'cf-turnstile-response' => 'valid-login-token',
        ]);
        $ok->assertRedirect(route('customer.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_forgot_password_requires_valid_turnstile_token_when_enabled(): void
    {
        $this->enableTurnstile();

        User::factory()->customer()->create([
            'email' => 'reset-turnstile@example.com',
        ]);

        Http::fake(static function (Request $request) {
            return match ($request['response'] ?? '') {
                'valid-forgot-token' => Http::response([
                    'success' => true,
                    'action' => 'forgot-password',
                ], 200),
                default => Http::response(['success' => false], 200),
            };
        });

        $missing = $this->post('/forgot-password', [
            'email' => 'reset-turnstile@example.com',
        ]);
        $missing->assertSessionHasErrors('cf-turnstile-response');
        Http::assertNothingSent();

        $ok = $this->post('/forgot-password', [
            'email' => 'reset-turnstile@example.com',
            'cf-turnstile-response' => 'valid-forgot-token',
        ]);
        $ok->assertSessionDoesntHaveErrors('cf-turnstile-response');
    }

    public function test_registration_rejects_missing_or_forged_honeypot_timestamp_and_normalizes_email(): void
    {
        $basePayload = [
            'name' => '  Budi Normalisasi  ',
            'phone' => '081234567895',
            'email' => '  Budi.Upper@Example.COM  ',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            '_hp_website' => '',
        ];

        // 1. Tanpa _hp_timestamp -> ditolak (tidak lagi bisa bypass timer 2 detik)
        $missingTs = $this->post('/register', $basePayload);
        $missingTs->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('users', ['email' => 'budi.upper@example.com']);

        // 2. Timestamp dipalsukan ke masa depan -> ditolak
        $futureTs = $this->post('/register', [
            ...$basePayload,
            '_hp_timestamp' => time() + 300,
        ]);
        $futureTs->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('users', ['email' => 'budi.upper@example.com']);

        // 3. Timestamp valid -> email dinormalisasi menjadi huruf kecil
        $valid = $this->post('/register', [
            ...$basePayload,
            '_hp_timestamp' => time() - 5,
        ]);
        $valid->assertRedirect(route('customer.dashboard'));
        $this->assertDatabaseHas('users', [
            'name' => 'Budi Normalisasi',
            'email' => 'budi.upper@example.com',
        ]);

        // 4. Registrasi ulang dengan variasi huruf besar-kecil -> ditolak sebagai duplikat
        auth()->logout();
        $dup = $this->post('/register', [
            ...$basePayload,
            'email' => 'BUDI.UPPER@example.com',
            '_hp_timestamp' => time() - 5,
        ]);
        $dup->assertSessionHasErrors('email');
    }

    public function test_turnstile_can_be_explicitly_disabled_via_config_even_when_keys_exist(): void
    {
        Http::fake();
        $this->enableTurnstile();
        config(['services.turnstile.enabled' => false]);

        $this->assertFalse(app(TurnstileVerifier::class)->isEnabled());
        $this->get(route('register'))->assertOk()->assertDontSee('class="cf-turnstile"', false);
        $this->post(route('register.store'), [
            'name' => 'Pelanggan Uji',
            'phone' => '081234567890',
            'email' => 'disabled@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            '_hp_timestamp' => time() - 5,
        ])->assertRedirect(route('customer.dashboard'));

        Http::assertNothingSent();
    }
}
