# CUCI.IN — Dokumentasi Arsitektur Sistem, Infrastruktur Server & Panduan Deployment

Dokumen ini memuat spesifikasi teknis infrastruktur cloud, alokasi domain, konfigurasi web stack, serta prosedur rilis (*deployment workflow*) aplikasi **CUCI.IN** menuju **Milestone 2 (Functional Product)**.

---

## 1. Topologi Infrastruktur Cloud & Domain

```mermaid
flowchart TD
    User["Pengunjung / Tim Pengembang<br>(Browser / HP)"] -->|"HTTPS (Port 443)"| CF["Cloudflare Edge & DNS<br>(portal-cuciin.web.id)"]
    CF -->|"HTTPS (Port 443)<br>Origin CA SSL (Full/Full Strict)"| AWS["AWS EC2 Instance<br>(t3.micro | 3.25.167.8)"]
    
    subgraph AWS_EC2 ["AWS EC2 Server (Ubuntu 26.04 Resolute)"]
        SG["Security Group Firewall<br>(Ports 22, 80, 443)"]
        Nginx["Nginx Web Server 1.28+<br>(Reverse Proxy / FastCGI)"]
        PHP["PHP-FPM 8.5+<br>(/run/php/php-fpm.sock)"]
        Laravel["Laravel 11/12 MPA<br>(/var/www/cuci-in)"]
        Postgres["PostgreSQL 16+ Database<br>(db: cuci_in, port: 5432)"]
        Queue["Background Queue Worker<br>(php artisan queue:work)"]
        Swap["Linux Swap Memory 2GB<br>(/swapfile)"]

        SG --> Nginx
        Nginx --> PHP
        PHP --> Laravel
        Laravel --> Postgres
        Laravel --> Queue
        Swap -.->|"Mencegah OOM Kill"| Laravel
    end
```

---

## 2. Rincian Konfigurasi Domain & DNS

- **Domain Utama Production:** `https://portal-cuciin.web.id`
- **Domain Cadangan / Demo / Staging:** `demo-cuciin.web.id`, `sistem-cuciin.web.id`, `pos-cuciin.web.id`
- **DNS & CDN Manager:** Cloudflare Free Tier
- **SSL / TLS Encryption Mode:** **Full / Full (strict)** (Cloudflare meneruskan trafik HTTPS ke Port 443 Nginx EC2 memakai sertifikat Cloudflare Origin CA; HTTP port 80 di-redirect `301` ke HTTPS dan fitur *Always Use HTTPS* Cloudflare aktif).
- **DNS Records (Cloudflare):**
  - `A Record`: Host `@` $\rightarrow$ `3.25.167.8` (Proxy: `Proxied`)
  - `CNAME Record`: Host `www` $\rightarrow$ `portal-cuciin.web.id` (Proxy: `Proxied`)

---

## 3. Spesifikasi Server Cloud (AWS EC2)

| Parameter | Konfigurasi Aktual | Keterangan |
| :--- | :--- | :--- |
| **Penyedia Layanan** | Amazon Web Services (AWS) | Free Tier (12 Bulan) |
| **Tipe Instance** | `t3.micro` (1 vCPU, 1 GB RAM, 30 GB EBS gp3) | Instance Name: `Maul berserver` |
| **Sistem Operasi** | Ubuntu Linux 26.04 LTS (*Resolute*) 64-bit | User login: `ubuntu` |
| **Alamat IP Publik** | `3.25.167.8` | IPv4 statis EC2 |
| **Alamat IP Privat** | `172.31.42.226` | Jaringan internal VPC |
| **Key Pair SSH** | `berserver.pem` | Disimpan aman di `C:\Users\maula\.ssh\` |
| **Swap Memory** | 2 GB (`/swapfile`) | Wajib aktif untuk mencegah *out-of-memory* saat build asset / install package |

### Aturan Firewall AWS (Security Group Inbound Rules):
- **Port 22 (SSH):** Mengizinkan remote terminal dari IP administrator / AWS Instance Connect.
- **Port 80 (HTTP):** Dibatasi dari akses publik langsung (server block Nginx meredirect `301` ke HTTPS).
- **Port 443 (HTTPS):** Menerima trafik terenkripsi menuju Origin CA Nginx; akses langsung publik ke IP origin terblokir firewall (pertahankan aturan Security Group khusus IP range Cloudflare).

---

## 4. Konfigurasi Web Stack & Basis Data

### A. Web Server (Nginx) & Konfigurasi Produksi
- **File Konfigurasi:** `/etc/nginx/sites-available/cuci-in`
- **Symlink Aktif:** `/etc/nginx/sites-enabled/cuci-in`
- **Root Directory:** `/var/www/cuci-in/public`
- **TLS Origin Server:** `listen 443 ssl;` memakai `/etc/ssl/certs/cloudflare_origin.crt` dan `/etc/ssl/private/cloudflare_origin.key`, serta blok `listen 80;` dengan `return 301 https://$host$request_uri;`
- **FastCGI Socket:** `unix:/run/php/php-fpm.sock`
- **Parameter `.env` Produksi Terverifikasi:** `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://portal-cuciin.web.id`, `SESSION_SECURE_COOKIE=true`, `OUTLET_WHATSAPP_NUMBER` (nomor WhatsApp bantuan kasir di `/lookup`), serta kredensial Google OAuth `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, dan `GOOGLE_REDIRECT_URI=https://portal-cuciin.web.id/auth/google/callback` (privat di `/var/www/cuci-in/.env`)

### B. Runtime PHP & Dependensi
- **Versi PHP:** PHP 8.5.x (CLI & FPM)
- **Ekstensi Wajib:** `php-fpm`, `php-cli`, `php-common`, `php-pgsql`, `php-zip`, `php-gd`, `php-mbstring`, `php-curl`, `php-xml`, `php-bcmath`, `php-sqlite3`
- **Package Utama Tambahan:** `laravel/socialite` (Google OAuth 2.0 Customer)
- **Package Manager:** Composer 2.11.x & Node.js 20.x LTS + npm

### C. Basis Data (PostgreSQL)
- **Engine:** PostgreSQL 16+
- **Host:** `127.0.0.1` | **Port:** `5432` | **Akses `pg_hba.conf`:** dibatasi loopback (`127.0.0.1/32` & `::1/128`, `scram-sha-256`)
- **Nama Database:** `cuci_in`
- **Pengguna:** `postgres`
- **Password:** *(Secret acak entropi tinggi di `/var/www/cuci-in/.env`, tidak pernah disimpan di repositori)*

---

## 5. Matriks Peran Akun Operasional

Kata sandi akun **production** bersifat rahasia, terrotasi di server, dan tidak memakai nilai default seeder. Kata sandi default `UserSeeder` (`APP_ENV=local` saja) hanya berlaku di laptop pengembang lokal.

| Role | Email | Nama Pengguna | Akses Antarmuka |
| :--- | :--- | :--- | :--- |
| **Admin / Owner** | `admin@cuci.in` | Super Administrator | Seluruh rute `/admin/*` (`/admin/dashboard`, `/admin/users`, `/admin/reports`, `/admin/customers`, `/admin/transactions`, `/admin/payments`, `/admin/services`, `/admin/complaints`) terisolasi khusus `role:admin`, serta akses operasional `/staff/*` |
| **Kasir / Staff** | `staff@cuci.in` | Kasir Utama | `/staff/dashboard`, `/staff/customers`, `/staff/transactions` (termasuk `/staff/transactions/create`), `/staff/payments`, `/staff/services`, `/staff/complaints` (dilarang `403` mengakses `/admin/*`) |
| **Pelanggan** | `customer@cuci.in` | Rina Wulandari | `/customer/dashboard`, `/customer/complaints`, `/customer/payment-proof` |
| **Publik (Tanpa Login)** | - | Tamu Outlet | `/lookup` (Lacak status nota & upload bukti bayar) |

---

## 6. Prosedur Operasional Rilis (CI/CD & Deployment Workflow)

Sistem CUCI.IN menerapkan otomasi **CI/CD Pipeline via GitHub Actions** (`.github/workflows/ci-cd.yml`):

```mermaid
flowchart LR
    A["Pull Request (PR) ke develop"] -->|"Trigger CI"| B["Test Otomatis (PHPUnit & Asset Build)"]
    B -->|"Lolos Verifikasi"| C["Merge PR oleh Leader"]
    C -->|"Trigger CD"| D["GitHub Action SSH ke AWS EC2"]
    D -->|"Auto-Deploy"| E["Server Production Terupdate Otomatis 🚀"]
```

### A. Otomasi CI/CD (Metode Utama)
1. Setiap PR ke `develop` otomatis diuji oleh GitHub Actions (Job 1: CI Test).
2. Begitu PR di-merge ke branch `develop`, GitHub Actions otomatis melakukan SSH ke server AWS EC2 (`3.25.167.8`) dan mengeksekusi script deploy (Job 2: CD Deploy).
3. **Hasil:** Zero-touch deployment tanpa perlu login manual ke server.

### B. Prosedur Manual (Fallback Cadangan)
Jika sewaktu-waktu runner GitHub bermasalah, deployment manual dapat dijalankan dengan login ke AWS EC2:
```bash
ssh -i ~/.ssh/berserver.pem ubuntu@3.25.167.8
```

Lalu jalankan perintah pembaruan otomatis ini:
```bash
cd /var/www/cuci-in && \
git pull origin develop && \
composer install --no-dev --optimize-autoloader && \
php artisan migrate --force && \
npm install && \
npm run build && \
php artisan optimize && \
php artisan queue:restart || true && \
sudo chown -R www-data:www-data storage bootstrap/cache && \
sudo systemctl reload nginx
```

Setelah optimasi, pastikan Turnstile aktif untuk registrasi. Jalankan dari direktori aplikasi tanpa mencetak kunci. Hasil yang diharapkan adalah `bool(true)`. Jika hasilnya salah, periksa `TURNSTILE_ENABLED`, kedua kunci, dan cache konfigurasi.
```bash
php artisan tinker --no-interaction --execute 'var_dump(app(\App\Services\TurnstileVerifier::class)->isEnabled());'
```

---

## 7. Pemeliharaan Antrean Background Job, Scheduler & Keamanan Server

Untuk memproses kompresi foto noda komplain, optimasi berkas bukti transfer, notifikasi status cucian, serta pembersihan harian `idempotency_keys` (`Schedule::command('model:prune')->daily()` di `routes/console.php`):

```bash
# 1. Status systemd queue worker (user: www-data, batas --memory=128)
sudo systemctl status cuciin-queue --no-pager
sudo journalctl -u cuciin-queue -n 50 --no-pager

# 2. Scheduler Laravel (/etc/cron.d/cuciin-scheduler sebagai www-data)
# * * * * * www-data cd /var/www/cuci-in && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
sudo -u www-data php /var/www/cuci-in/artisan schedule:list
```

### Checklist Keamanan & Infrastruktur EC2
- **TLS Cloudflare & Nginx:** Mode SSL/TLS Cloudflare **Full (strict)** + Origin CA port 443; pertimbangkan header `Strict-Transport-Security` (HSTS) setelah verifikasi TLS stabil.
- **CI/CD SSH Pinning:** `.github/workflows/ci-cd.yml` menyertakan `fingerprint: ${{ secrets.SERVER_SSH_FINGERPRINT }}` untuk `appleboy/ssh-action@v1.0.3`.
- **PHP Memory Budget:** `/etc/php/8.5/fpm/php.ini` (`128M`) dan `/etc/php/8.5/cli/php.ini` (`256M`) dibatasi agar aman dalam anggaran 1 GB RAM + 2 GB swap EC2.

---

*Dokumen ini merupakan rujukan resmi operasional CUCI.IN Milestone 2 dan wajib diperbarui jika terjadi perubahan spesifikasi server atau arsitektur jaringan.*

