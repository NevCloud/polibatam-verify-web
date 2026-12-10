# Deploy staging / produksi (PN N-4, N-5, N-8, N-9)

Lingkungan: Linux, Nginx + PHP-FPM 8.4, MySQL 9.7, Redis, HTTPS wajib (CLAUDE.md "Lingkungan").
Lokasi hosting belum ditetapkan (K-26), jadi berkas di folder ini adalah templat.

## 1. Aplikasi

```bash
git clone <repo> /var/www/polibatam-verify && cd /var/www/polibatam-verify
composer install --no-dev --optimize-autoloader
npm ci && npm run build
cp .env.example .env   # isi: APP_ENV=production, APP_DEBUG=false, APP_URL=https://DOMAIN,
                       # SESSION_SECURE_COOKIE=true, QUEUE_CONNECTION=redis, CACHE_STORE=redis,
                       # ALERT_TEKNIS_EMAIL=<email tim teknis>, akun DB pv_* (password bertanda kutip, AE-16)
php artisan key:generate
chown -R www-data:www-data storage bootstrap/cache
```

Basis data: ikuti `database/paket-db/README.md` (provisioning `00`, migrate lewat `mysql_migrator`, `04`, `05`). **Jangan** jalankan `06`/`07`/`08` (khusus lokal). Kunci `pv_migrator` lagi setelah migrate.

```bash
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

## 2. Web server & proses latar

| Berkas | Pasang di | NFR |
|---|---|---|
| `nginx-polibatam-verify.conf` | `/etc/nginx/sites-available/` (+ symlink `sites-enabled`), sertifikat Let's Encrypt (`certbot --nginx`) | NFR-01 HTTPS TLS ≥ 1.2, HSTS, HTTP → HTTPS |
| `supervisor-polibatam-verify.conf` | `/etc/supervisor/conf.d/` lalu `supervisorctl reread && supervisorctl update` | NFR-22 antrean terpisah |
| cron `schedule:run` tiap menit | `crontab -u www-data -e` | NFR-25 (alert lewat `ALERT_TEKNIS_EMAIL`) |

Di aplikasi, `APP_ENV=production` memaksa semua URL memakai `https` (`AppServiceProvider`).

## 3. Backup & restore (N-4, NFR-24)

- Harian: `database/paket-db/ops/backup-db.sh` (akun `pv_backup`, `backup.cnf.example`) lewat cron; disk `arsip` ikut disalin ke lokasi terpisah, disk `ekspor` dikecualikan.
- Uji restore minimal sekali per semester: `restore-db.ps1`/prosedur Keamanan DB §13, lalu `database/paket-db/uji/06_verifikasi_restore.sql`. Catat hasil di berita acara.

## 4. Email (N-8, NFR-44–46)

`MAIL_*` ke SMTP Polibatam (produksi) atau Brevo (staging). Minta tim TIK menambahkan SPF, DKIM, DMARC untuk domain pengirim.

## 5. Pemeriksaan setelah deploy

- `curl -I http://DOMAIN` → 301 ke https; `curl -I https://DOMAIN` → ada `Strict-Transport-Security`.
- SSL Labs nilai ≥ A.
- `php artisan schedule:list` menampilkan 10 jadwal.
- Uji beban: `tests/k6/README.md`. Uji API: Newman (`doc/uji/P06.md` TC-P06-11).
- Pemeliharaan (NFR-23): `php artisan down --render=errors::503` di luar 08.00–22.00 WIB, diumumkan H-2.
