<?php

namespace App\Support;

class CloudflareProxies
{
    /**
     * Daftar blok CIDR IPv4 resmi Cloudflare (https://www.cloudflare.com/ips-v4).
     *
     * @var list<string>
     */
    public const IPV4_CIDRS = [
        '173.245.48.0/20',
        '103.21.244.0/22',
        '103.22.200.0/22',
        '103.31.4.0/22',
        '141.101.64.0/18',
        '108.162.192.0/18',
        '190.93.240.0/20',
        '188.114.96.0/20',
        '197.234.240.0/22',
        '198.41.128.0/17',
        '162.158.0.0/15',
        '104.16.0.0/13',
        '104.24.0.0/14',
        '172.64.0.0/13',
        '131.0.72.0/22',
    ];

    /**
     * Daftar blok CIDR IPv6 resmi Cloudflare (https://www.cloudflare.com/ips-v6).
     *
     * @var list<string>
     */
    public const IPV6_CIDRS = [
        '2400:cb00::/32',
        '2606:4700::/32',
        '2803:f800::/32',
        '2405:8100::/32',
        '2a06:98c0::/29',
        '2c0f:f248::/32',
    ];

    /**
     * Selesaikan nilai konfigurasi TRUSTED_PROXIES menjadi daftar IP/CIDR atau wildcard.
     *
     * Mendukung preset "cloudflare" (atau gabungan CSV seperti "127.0.0.1,cloudflare").
     *
     * @return list<string>|string
     */
    public static function resolve(mixed $value): array|string
    {
        if (! is_string($value) || trim($value) === '') {
            return ['127.0.0.1', '::1'];
        }

        $trimmed = trim($value);

        if ($trimmed === '*') {
            return '*';
        }

        $resolved = [];

        foreach (explode(',', $trimmed) as $entry) {
            $item = trim($entry);

            if ($item === '') {
                continue;
            }

            if (strtolower($item) === 'cloudflare') {
                array_push($resolved, '127.0.0.1', '::1', ...self::IPV4_CIDRS, ...self::IPV6_CIDRS);

                continue;
            }

            $resolved[] = $item;
        }

        if ($resolved === []) {
            return ['127.0.0.1', '::1'];
        }

        return array_values(array_unique($resolved));
    }
}
