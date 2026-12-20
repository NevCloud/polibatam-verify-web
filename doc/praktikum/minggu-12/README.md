# Praktikum Pengujian Perangkat Lunak — Polibatam Verify (API Mobile)

Semua langkah modul dikerjakan pada **API v1 Polibatam Verify**, yaitu API yang dipakai aplikasi mobile Admin SILAU dan Admin Keuangan (`c:\laragon\www\polibatam_verify_mobile`). Simple Books API dan aplikasi contoh dari modul **diganti** dengan API proyek ini. Langkahnya tetap mengikuti urutan modul.

| Bagian modul | Berkas hasil | Alat |
|---|---|---|
| 1. Pengenalan Postman | [bagian-1-pengenalan-postman.md](bagian-1-pengenalan-postman.md) | Postman |
| 2. Test script, Runner, Monitor | [bagian-2-test-script-runner-monitor.md](bagian-2-test-script-runner-monitor.md) | Postman / Newman |
| 3. Performance testing | [bagian-3-performance-testing.md](bagian-3-performance-testing.md) | Postman Performance Runner (+ k6 pembanding) |
| 4. Unit & Feature test Laravel | [bagian-4-unit-feature-test-laravel.md](bagian-4-unit-feature-test-laravel.md) | PHPUnit / Pest (`php artisan test`) |
| 5. Tugas PBL | [bagian-5-tugas-pbl.md](bagian-5-tugas-pbl.md) | PHPUnit |

Koleksi Postman (Bagian 1–3): [postman/polibatam-verify-ppl.postman_collection.json](postman/polibatam-verify-ppl.postman_collection.json)
Kode tes (Bagian 4–5): `tests/Unit/Ppl/`, `tests/Feature/Ppl/`, dan trait bantu `tests/Ppl/SiapkanDataPpl.php`

## Persiapan sekali saja

1. Nyalakan MySQL di Laragon (Start All).
2. Jalankan backend agar bisa diakses Postman:
   ```bash
   php artisan serve --host=127.0.0.1 --port=8000
   ```
   Untuk Bagian 3 (uji beban), pakai Nginx Laragon (`http://polibatam-verify.test`). `artisan serve` hanya melayani satu permintaan sekaligus.
3. Siapkan data antrean: `doc/uji/PANDUAN-UJI-MANUAL.md` (skrip di `doc/uji/skrip/`). Data ini menyediakan pendaftaran berstatus Diajukan dan tagihan yang buktinya sudah diunggah.
4. Akun admin harus sudah mengaktifkan autentikator (TOTP) lewat web. Login API wajib memakai kode 6 digit.

## Perbedaan dengan modul (dan alasannya)

| Di modul | Di proyek ini | Alasan |
|---|---|---|
| Simple Books API (`/status`, `/books`, `/orders`) | `/up`, `/verifikasi-berkas`, `/verifikasi-pembayaran` | Harus memakai proyek mobile sendiri |
| `POST /api-clients` → accessToken | Login 2 tahap: `POST /auth/login` → `POST /auth/two-factor` → token Bearer 12 jam | Admin wajib 2FA (NFR keamanan) |
| `DELETE /orders/:id` | `POST /auth/logout` (204, token dihapus dari DB) | API v1 hanya untuk verifikasi, tanpa hapus data (BR-66) |
| `POST` → 201 Created | `POST .../selesai`, `.../lunas` → 200 | Endpoint mengubah status, tidak membuat sumber daya baru |
| 400 Bad Request | 422 Unprocessable Content | Konvensi validasi Laravel |
| SQLite in-memory saat tes | MySQL `polibatam_verify_test` | Ekstensi `pdo_sqlite` tidak terpasang; skema memakai fitur MySQL (VIEW, trigger) |
