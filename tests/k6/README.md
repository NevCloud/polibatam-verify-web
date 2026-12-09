# Uji beban & konkurensi (PN N-3: NFR-14, NFR-20, NFR-27)

Angka target hanya bermakna di server mirip produksi (Linux, Nginx + PHP-FPM, Redis, `APP_DEBUG=false`, Telescope mati).
`php artisan serve` memproses satu permintaan sekaligus, jadi di lokal skrip ini hanya untuk memeriksa **kebenaran** (tanpa nomor ganda / 500), bukan waktu respons.

| Skrip | Target | Ambang |
|---|---|---|
| `baca.js` | NFR-14 baca, NFR-20: ≥ 500 pengguna bersamaan | p95 < 2 dtk, gagal < 1 % |
| `tulis-konkuren.js` | NFR-14 tulis, NFR-27: ≥ 50 pilih peminatan pada detik yang sama | p95 < 3 dtk, semua 302, `nomor_terbit` = JUMLAH |

## Langkah

1. Pasang k6 (`winget install GrafanaLabs.k6` / paket Linux).
2. Akun peserta uji (KHUSUS lokal/staging; draf putaran sebelumnya dibatalkan):
   ```bash
   php artisan tinker --execute="\$jumlah = 50; require 'tests/k6/siapkan-peserta.php';"
   ```
3. Cari `peminatan_periode_id` yang periodenya **Dibuka** dan bertarif formulir (mis. dari HW-36), lalu:
   ```bash
   k6 run -e BASE_URL=https://staging.domain -e PP_ID=2 -e JUMLAH=50 tests/k6/tulis-konkuren.js
   k6 run -e BASE_URL=https://staging.domain -e VU=500 -e TOKEN_SILAU=<token Sanctum Admin SILAU> tests/k6/baca.js
   ```
   Token Admin SILAU: login lewat `POST /api/v1/auth/login` + `/auth/two-factor`.
4. Setelah `tulis-konkuren.js`, cek tidak ada nomor ganda:
   ```sql
   SELECT nomor_pendaftaran, COUNT(*) FROM pendaftarans GROUP BY nomor_pendaftaran HAVING COUNT(*) > 1; -- harus 0 baris
   ```

Volume 5.000 pendaftaran/periode (NFR-20) diuji di tingkat data oleh `tests/Feature/P10/KinerjaRolloverTest.php` (`PV_UJI_KINERJA=1`).

## Hasil uji asap lokal (09-12-2026, `artisan serve`, MySQL 9.7)

- `tulis-konkuren.js` JUMLAH=5: 5/5 nomor terbit, tanpa 500/duplikat; p95 6,8 dtk (antre satu proses → tidak representatif).
- `baca.js` VU=3: 0 % gagal; p95 2,7 dtk (Telescope aktif, satu proses → tidak representatif).
