<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class TurnstileVerifier
{
    public const SITEVERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    /**
     * Tentukan apakah proteksi Cloudflare Turnstile aktif pada environment saat ini.
     */
    public function isEnabled(): bool
    {
        return (bool) config('services.turnstile.enabled', true)
            && filled(config('services.turnstile.site_key'))
            && filled(config('services.turnstile.secret_key'));
    }

    /**
     * Verifikasi token cf-turnstile-response ke Cloudflare Siteverify API.
     */
    public function verify(?string $token, ?string $ip = null, ?string $expectedAction = null): bool
    {
        if (! $this->isEnabled()) {
            return true;
        }

        $cleanToken = trim((string) $token);

        if ($cleanToken === '') {
            return false;
        }

        $payload = array_filter([
            'secret' => (string) config('services.turnstile.secret_key'),
            'response' => $cleanToken,
            'remoteip' => $ip,
            'idempotency_key' => (string) Str::uuid(),
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        try {
            $response = Http::asForm()
                ->timeout(5)
                ->post(self::SITEVERIFY_URL, $payload);
        } catch (Throwable $exception) {
            Log::warning('Verifikasi Cloudflare Turnstile gagal terhubung.', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
                'action' => $expectedAction,
            ]);

            return false;
        }

        if (! $response->successful()) {
            Log::warning('Cloudflare Turnstile mengembalikan status HTTP tidak sukses.', [
                'status' => $response->status(),
                'action' => $expectedAction,
            ]);

            return false;
        }

        /** @var array{success?: mixed, action?: mixed, hostname?: mixed, 'error-codes'?: mixed} $body */
        $body = $response->json();

        if (! is_array($body) || ($body['success'] ?? false) !== true) {
            Log::info('Verifikasi Cloudflare Turnstile ditolak.', [
                'action' => $expectedAction,
                'error_codes' => is_array($body['error-codes'] ?? null) ? $body['error-codes'] : [],
            ]);

            return false;
        }

        $returnedAction = is_string($body['action'] ?? null) ? trim($body['action']) : '';
        if ($expectedAction !== null && $returnedAction !== '' && $returnedAction !== $expectedAction) {
            Log::warning('Ketidakcocokan action pada token Cloudflare Turnstile.', [
                'expected' => $expectedAction,
                'actual' => $returnedAction,
            ]);

            return false;
        }

        $returnedHostname = is_string($body['hostname'] ?? null) ? strtolower(trim($body['hostname'])) : '';
        if (app()->isProduction() && $returnedHostname !== '' && ! $this->isAllowedHostname($returnedHostname)) {
            Log::warning('Ketidakcocokan hostname pada token Cloudflare Turnstile.', [
                'hostname' => $returnedHostname,
                'action' => $expectedAction,
            ]);

            return false;
        }

        return true;
    }

    /**
     * Cocokkan hostname hasil siteverify dengan host aplikasi/kanonik yang diizinkan.
     */
    protected function isAllowedHostname(string $hostname): bool
    {
        $allowedHosts = [];

        foreach ([config('app.url'), config('app.canonical_url')] as $url) {
            if (! is_string($url) || trim($url) === '') {
                continue;
            }

            $host = parse_url($url, PHP_URL_HOST);

            if (is_string($host) && $host !== '') {
                $normalized = strtolower($host);
                $allowedHosts[] = $normalized;

                if (! str_starts_with($normalized, 'www.')) {
                    $allowedHosts[] = 'www.'.$normalized;
                }
            }
        }

        if ($allowedHosts === []) {
            return true;
        }

        return in_array($hostname, array_unique($allowedHosts), true);
    }
}
