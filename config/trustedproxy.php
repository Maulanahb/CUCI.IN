<?php

use App\Support\CloudflareProxies;

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxy IP Addresses / CIDRs
    |--------------------------------------------------------------------------
    |
    | Disimpan melalui file konfigurasi (bukan env() langsung di bootstrap/app.php)
    | agar tetap berfungsi setelah `php artisan config:cache` / `php artisan optimize`.
    | Isi `TRUSTED_PROXIES=cloudflare` di .env produksi untuk mempercayai CIDR Cloudflare.
    |
    */

    'proxies' => CloudflareProxies::resolve(env('TRUSTED_PROXIES')),

];
