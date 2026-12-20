# Deploy staging / produksi (PN N-4, N-5, N-8, N-9)

Lingkungan: Linux, Nginx + PHP-FPM 8.4, MySQL 9.7, Redis, HTTPS wajib (CLAUDE.md "Lingkungan").
Lokasi hosting belum ditetapkan (K-26), jadi berkas di folder ini adalah templat. Contoh perintah memakai Ubuntu 24.04; ganti `DOMAIN` dengan domain Anda.

Untuk demo sementara dari laptop (tanpa server), lihat README root §13.1.

## 0. Persiapan server

Yang dibutuhkan: VPS atau server kampus (minimal 2 vCPU, 4 GB RAM), domain yang **A record**-nya mengarah ke IP publik server, akses SSH.

```bash
sudo apt update && sudo apt upgrade -y
sudo add-apt-repository ppa:ondrej/php -y && sudo apt update
sudo apt install -y nginx redis-server supervisor git unzip certbot python3-certbot-nginx \
  php8.4-fpm php8.4-cli php8.4-mysql php8.4-mbstring php8.4-xml php8.4-intl php8.4-gd \
  php8.4-zip php8.4-curl php8.4-bcmath php8.4-redis
# Composer
curl -sS https://getcomposer.org/installer | php && sudo mv composer.phar /usr/local/bin/composer
# Node.js 22 (hanya untuk build CSS/JS)
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash - && sudo apt install -y nodejs
# Firewall: hanya SSH, HTTP, HTTPS
sudo ufw allow OpenSSH && sudo ufw allow 'Nginx Full' && sudo ufw enable
```

MySQL 9.7: pasang dari [MySQL APT Repository](https://dev.mysql.com/downloads/repo/apt/) (paket Ubuntu bawaan versinya lain). Salin isi `database/paket-db/ops/my.ini.baseline` ke `/etc/mysql/mysql.conf.d/polibatam-verify.cnf` (sesuaikan path folder), lalu `sudo systemctl restart mysql`. Port 3306 **jangan** dibuka di firewall.

## 1. Aplikasi

```bash
sudo mkdir -p /var/www && sudo chown $USER /var/www
git clone <repo> /var/www/polibatam-verify && cd /var/www/polibatam-verify
composer install --no-dev --optimize-autoloader
npm ci && npm run build
cp .env.example .env
php artisan key:generate
php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"   # untuk NIK_HMAC_KEY
sudo chown -R www-data:www-data storage bootstrap/cache
```

Isi `.env` (password bertanda kutip, AE-16):

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://DOMAIN
NIK_HMAC_KEY=base64:...            # hasil perintah di atas, BEDA dari APP_KEY
TRUSTED_PROXIES=                   # kosong bila Nginx langsung menerima internet; isi IP load balancer/Cloudflare bila ada
PV_PREVIEW=false

SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=redis
CACHE_STORE=redis

DB_USERNAME=pv_app                 # + DB_PASSWORD, DB_REPORT_*, DB_MIGRATOR_* sesuai provisioning
MAIL_HOST=...                      # SMTP Polibatam (produksi) / Brevo (staging), lihat §4
MAIL_FROM_ADDRESS=...
ALERT_TEKNIS_EMAIL=<email tim teknis>
FILESYSTEM_ARSIP_ROOT=             # opsional: folder arsip di disk terpisah
```

`DB_TEST_*` tidak perlu di server. Simpan salinan `.env` (terutama `APP_KEY` dan `NIK_HMAC_KEY`) di password manager: tanpa kedua kunci itu NIK dan nomor rekening yang terenkripsi tidak bisa dibaca lagi.

Basis data: ikuti `database/paket-db/README.md` (provisioning `00`, migrate lewat `mysql_migrator`, `04`, `05`). Di Linux perintahnya `mysql -u root -p < sql/00_terisi.sql`, dst. **Jangan** jalankan `06`/`07`/`08` (khusus lokal). Kunci `pv_migrator` lagi setelah migrate.

```bash
php artisan migrate --database=mysql_migrator --force
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

**Super Admin pertama** (data dummy tidak dipakai di server). Jalankan `php artisan tinker`, lalu ketik (password tidak tersimpan di riwayat shell):

```php
App\Models\User::create(['name' => 'Super Admin', 'email' => 'email@polibatam.ac.id', 'password' => 'PasswordKuat!123', 'email_verified_at' => now(), 'is_active' => true, 'privacy_consented_at' => now()])->assignRole('super_admin');
```

Login di `https://DOMAIN`, aktifkan 2FA, lalu buat akun admin lain dari menu Super Admin.

## 2. Web server & proses latar

| Berkas | Pasang di | NFR |
|---|---|---|
| `nginx-polibatam-verify.conf` | `/etc/nginx/sites-available/` (+ symlink `sites-enabled`), sertifikat Let's Encrypt (`certbot --nginx`) | NFR-01 HTTPS TLS ≥ 1.2, HSTS, HTTP → HTTPS |
| `supervisor-polibatam-verify.conf` | `/etc/supervisor/conf.d/` lalu `supervisorctl reread && supervisorctl update` | NFR-22 antrean terpisah |
| cron `schedule:run` tiap menit | `crontab -u www-data -e` | NFR-25 (alert lewat `ALERT_TEKNIS_EMAIL`) |

```bash
sudo sed "s/DOMAIN/domain-anda.ac.id/g" deploy/nginx-polibatam-verify.conf | sudo tee /etc/nginx/sites-available/polibatam-verify
sudo ln -s /etc/nginx/sites-available/polibatam-verify /etc/nginx/sites-enabled/
sudo certbot certonly --nginx -d domain-anda.ac.id   # sertifikat dulu, baru konfigurasi HTTPS aktif
sudo nginx -t && sudo systemctl reload nginx

sudo cp deploy/supervisor-polibatam-verify.conf /etc/supervisor/conf.d/
sudo supervisorctl reread && sudo supervisorctl update

# baris cron (dari komentar di supervisor-polibatam-verify.conf):
# * * * * * cd /var/www/polibatam-verify && php artisan schedule:run >> /dev/null 2>&1
sudo crontab -u www-data -e
```

> Bila `certbot certonly --nginx` gagal karena blok HTTPS menunjuk sertifikat yang belum ada, nonaktifkan dulu blok `listen 443` di konfigurasi, jalankan certbot, lalu aktifkan lagi.

Di aplikasi, `APP_ENV=production` memaksa semua URL memakai `https` (`AppServiceProvider`).

## 3. Backup & restore (N-4, NFR-24)

- Harian: `database/paket-db/ops/backup-db.sh` (akun `pv_backup`, `backup.cnf.example`) lewat cron; disk `arsip` ikut disalin ke lokasi terpisah, disk `ekspor` dikecualikan.
- Uji restore minimal sekali per semester: `restore-db.ps1`/prosedur Keamanan DB §13, lalu `database/paket-db/uji/06_verifikasi_restore.sql`. Catat hasil di berita acara.

## 4. Email (N-8, NFR-44–46)

`MAIL_*` ke SMTP Polibatam (produksi) atau Brevo (staging). Minta tim TIK menambahkan SPF, DKIM, DMARC untuk domain pengirim.

## 5. Pemeriksaan setelah deploy

- `curl -I http://DOMAIN` → 301 ke https; `curl -I https://DOMAIN` → ada `Strict-Transport-Security`.
- `curl https://DOMAIN/up` → 200.
- SSL Labs nilai ≥ A.
- `php artisan schedule:list` menampilkan 10 jadwal; `sudo supervisorctl status` menampilkan `pv-queue` RUNNING.
- Uji beban: `tests/k6/README.md`. Uji API: Newman (`doc/uji/P06.md` TC-P06-11).
- Pemeliharaan (NFR-23): `php artisan down --render=errors::503` di luar 08.00–22.00 WIB, diumumkan H-2.

## 6. Memperbarui aplikasi

```bash
cd /var/www/polibatam-verify
php artisan down --render=errors::503
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
# bila ada migration baru: buka kunci pv_migrator → migrate → jalankan ulang 05 (paket-db README §3.2)
php artisan config:cache && php artisan route:cache && php artisan view:cache
sudo supervisorctl restart pv-queue:*
php artisan up
```

## 7. Aplikasi mobile

Setelah server online, build APK yang mengarah ke server:

```bash
flutter build apk --release --dart-define=API_BASE_URL=https://DOMAIN/api/v1
```

Detail pemasangan di HP: README repo `polibatam_verify_mobile` §6.
