<?php

namespace Tests\Feature;

use App\Enums\TransactionStatus;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use App\Support\CloudflareProxies;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class PublicLookupSecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;

    private Transaction $transaction;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->customer = Customer::factory()->create([
            'name' => 'Andi Pratama',
            'phone' => '081234567890',
        ]);

        $service = Service::create([
            'name' => 'Cuci Komplit',
            'price' => 10000,
            'estimated_duration' => 24,
            'is_active' => true,
        ]);

        $this->transaction = Transaction::create([
            'customer_id' => $this->customer->id,
            'transaction_code' => 'TRX-0001',
            'total_amount' => 30000,
            'status' => TransactionStatus::Diproses,
        ]);

        TransactionDetail::create([
            'transaction_id' => $this->transaction->id,
            'service_id' => $service->id,
            'weight' => 3.0,
            'unit_price' => 10000,
            'subtotal' => 30000,
        ]);
    }

    public function test_guest_lookup_by_sequential_code_without_phone_prompts_without_existence_oracle(): void
    {
        $existing = $this->get(route('transactions.lookup', ['code' => 'TRX-0001']));
        $missing = $this->get(route('transactions.lookup', ['code' => 'TRX-9999']));

        $existing->assertOk();
        $missing->assertOk();

        // Keduanya menampilkan prompt verifikasi 4 digit HP dan tidak membocorkan data nota
        $existing->assertSee('Verifikasi 4 Digit Terakhir Nomor HP');
        $existing->assertDontSee('A*** P***');
        $existing->assertDontSee('Cuci Komplit');
        $existing->assertDontSee('30.000');

        $missing->assertSee('Verifikasi 4 Digit Terakhir Nomor HP');
        $missing->assertDontSee('Transaksi Tidak Ditemukan');
    }

    public function test_guest_lookup_with_wrong_phone_last_4_matches_nonexistent_code_response(): void
    {
        $wrongPhone = $this->get(route('transactions.lookup', [
            'code' => 'TRX-0001',
            'phone_last_4' => '0000',
        ]));

        $missingCode = $this->get(route('transactions.lookup', [
            'code' => 'TRX-9999',
            'phone_last_4' => '0000',
        ]));

        $wrongPhone->assertOk();
        $wrongPhone->assertSee('Transaksi Tidak Ditemukan');
        $wrongPhone->assertDontSee('A*** P***');
        $wrongPhone->assertDontSee('Cuci Komplit');

        $missingCode->assertOk();
        $missingCode->assertSee('Transaksi Tidak Ditemukan');
    }

    public function test_guest_lookup_succeeds_with_matching_phone_last_4_or_public_token(): void
    {
        // Jalur 1: kode nota + 4 digit terakhir HP cocok
        $byPhone = $this->get(route('transactions.lookup', [
            'code' => 'trx-0001',
            'phone_last_4' => '7890',
        ]));

        $byPhone->assertOk();
        $byPhone->assertSee('TRX-0001');
        $byPhone->assertSee('A*** P***');
        $byPhone->assertDontSee('Andi Pratama');
        $byPhone->assertSee('Cuci Komplit');

        // Jalur 2: akses instan via public_token (QR struk / link WA)
        $this->assertNotEmpty($this->transaction->public_token);
        $byToken = $this->get(route('transactions.lookup', ['t' => $this->transaction->public_token]));

        $byToken->assertOk();
        $byToken->assertSee('TRX-0001');
        $byToken->assertSee('A*** P***');
        $byToken->assertSee('Cuci Komplit');
    }

    public function test_null_byte_payload_is_rejected_on_web_lookup_and_tracking_api(): void
    {
        // LOW-2: NUL byte (%00) tidak boleh terpotong di pdo_pgsql lalu mencocokkan TRX-0001
        $webNullByte = $this->get('/lookup?code=TRX-0001%00x&phone_last_4=7890');
        $webNullByte->assertOk();
        $webNullByte->assertSee('Transaksi Tidak Ditemukan');
        $webNullByte->assertDontSee('A*** P***');
        $webNullByte->assertDontSee('Cuci Komplit');

        $webTrailingNull = $this->get('/lookup?code=TRX-0001%00&phone_last_4=7890');
        $webTrailingNull->assertOk();
        $webTrailingNull->assertSee('Transaksi Tidak Ditemukan');
        $webTrailingNull->assertDontSee('A*** P***');

        $webTokenNull = $this->get('/lookup?t='.$this->transaction->public_token.'%00x');
        $webTokenNull->assertOk();
        $webTokenNull->assertSee('Transaksi Tidak Ditemukan');
        $webTokenNull->assertDontSee('A*** P***');

        $apiNullByte = $this->getJson('/api/v1/track/TRX-0001%00x?phone_last_4=7890');
        $apiNullByte->assertNotFound();
    }

    public function test_tracking_api_blocks_sequential_enumeration_and_allows_token_or_phone_last_4(): void
    {
        // Tanpa phone_last_4 -> 404 generik (anti-enumerasi)
        $this->getJson('/api/v1/track/TRX-0001')
            ->assertNotFound()
            ->assertJson(['success' => false, 'message' => 'Transaksi tidak ditemukan.']);

        // phone_last_4 salah -> 404 generik
        $this->getJson('/api/v1/track/TRX-0001?phone_last_4=1111')
            ->assertNotFound();

        // phone_last_4 cocok -> 200 OK
        $this->getJson('/api/v1/track/TRX-0001?phone_last_4=7890')
            ->assertOk()
            ->assertJsonPath('data.transaction_code', 'TRX-0001')
            ->assertJsonMissingPath('data.customer.phone');

        // public_token langsung -> 200 OK tanpa phone_last_4
        $this->getJson('/api/v1/track/'.$this->transaction->public_token)
            ->assertOk()
            ->assertJsonPath('data.transaction_code', 'TRX-0001')
            ->assertJsonMissingPath('data.customer.phone');
    }

    public function test_staff_admin_and_owning_customer_can_lookup_by_code_without_phone_while_other_customer_cannot(): void
    {
        $ownerUser = User::factory()->customer()->create();
        $this->customer->update(['user_id' => $ownerUser->id]);

        $otherUser = User::factory()->customer()->create();
        Customer::factory()->create(['user_id' => $otherUser->id, 'phone' => '089999991234']);

        $staff = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();

        // Pemilik nota, staf, dan admin bisa langsung melacak via code
        foreach ([$ownerUser, $staff, $admin] as $authorizedActor) {
            $res = $this->actingAs($authorizedActor)->get(route('transactions.lookup', ['code' => 'TRX-0001']));
            $res->assertOk();
            $res->assertSee('TRX-0001');
            $res->assertSee('Cuci Komplit');
        }

        // Pelanggan lain tanpa phone_last_4 tidak boleh melihat nota milik orang lain
        $otherRes = $this->actingAs($otherUser)->get(route('transactions.lookup', ['code' => 'TRX-0001']));
        $otherRes->assertOk();
        $otherRes->assertSee('Verifikasi 4 Digit Terakhir Nomor HP');
        $otherRes->assertDontSee('Cuci Komplit');
    }

    public function test_lookup_rate_limiter_enforces_ten_requests_per_minute_behind_cloudflare_proxies(): void
    {
        config(['trustedproxy.proxies' => CloudflareProxies::resolve('cloudflare')]);
        RateLimiter::clear('203.0.113.55');

        // Simulasikan 10 request dari IP klien sama melalui IP edge Cloudflare yang berbeda-beda
        $cloudflareEdgeIps = [
            '172.70.142.10',
            '162.158.165.21',
            '108.162.215.33',
            '104.24.12.44',
            '173.245.48.55',
            '188.114.96.66',
            '198.41.128.77',
            '141.101.64.88',
            '103.21.244.99',
            '190.93.240.11',
        ];

        foreach ($cloudflareEdgeIps as $index => $edgeIp) {
            $res = $this->withServerVariables([
                'REMOTE_ADDR' => $edgeIp,
                'HTTP_X_FORWARDED_FOR' => '203.0.113.55',
            ])->get('/lookup?code=TRX-0001');

            $res->assertOk();
            $this->assertSame('10', (string) $res->headers->get('X-RateLimit-Limit'));
            $this->assertSame((string) (9 - $index), (string) $res->headers->get('X-RateLimit-Remaining'));
        }

        // Request ke-11 dari IP klien yang sama (lewat edge Cloudflare lain) wajib kena HTTP 429
        $blocked = $this->withServerVariables([
            'REMOTE_ADDR' => '172.70.143.99',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.55',
        ])->get('/lookup?code=TRX-0001');

        $blocked->assertStatus(429);
        $blocked->assertHeader('Retry-After');
    }

    public function test_security_headers_are_attached_to_responses(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(self), geolocation=(), microphone=()');

        $csp = (string) $response->headers->get('Content-Security-Policy-Report-Only');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString('https://challenges.cloudflare.com', $csp);
        $this->assertStringContainsString('https://unpkg.com', $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);

        // HSTS tidak dipasang pada non-production HTTP agar aman di localhost
        $response->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_hsts_header_is_enabled_on_production_https_requests(): void
    {
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $response = $this->withServerVariables(['HTTPS' => 'on'])
                ->get('https://portal-cuciin.web.id/');

            $response->assertOk();
            $response->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }
}
