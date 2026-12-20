# Bagian 3 — Performance Testing API Mobile

**Tujuan:** mengukur waktu respons dan tingkat galat API yang dibuka aplikasi mobile ketika diakses banyak pengguna virtual (*virtual users*, VU) sekaligus.

**Folder yang diuji:** `05 Uji Beban (GET saja)` di koleksi Postman. Isinya 5 request baca:

| Request | Endpoint | Peran |
|---|---|---|
| Beban - profil | `GET /me` | SILAU |
| Beban - ringkasan dasbor | `GET /dasbor/ringkasan` | SILAU |
| Beban - antrean berkas | `GET /verifikasi-berkas?per_page=20` | SILAU |
| Beban - detail berkas | `GET /verifikasi-berkas/{{pendaftaranId}}` | SILAU |
| Beban - antrean pembayaran | `GET /verifikasi-pembayaran?per_page=20` | Keuangan |

Hanya request **GET** yang dipakai. Request yang mengubah data (PUT/POST) akan gagal 409 setelah iterasi pertama karena optimistic locking. Login juga tidak dimasukkan, karena dibatasi 10 permintaan per menit (`BatasiPermintaanSensitif`) dan butuh kode TOTP.

## Langkah Pengambilan Evidence

### Persiapan

1. Token SILAU dan Keuangan masih berlaku. **Jangan** jalankan folder 06 (Logout) sebelum bagian ini selesai.
2. Laragon sudah melayani `http://polibatam-verify.test` (Nginx). Buka `http://polibatam-verify.test/up` di browser, harus "Application up".
3. Ubah Current value `baseUrl` = `http://polibatam-verify.test/api/v1` dan `host` = `http://polibatam-verify.test`.
4. Send **03 / Antrean verifikasi berkas** sekali, supaya `pendaftaranId` terisi.
5. Tutup aplikasi berat lain supaya hasil tidak terganggu.

### Langkah per screenshot

Alat screenshot: **Win + Shift + S** (Snipping Tool), lalu tempel ke kotak kuning dengan Ctrl + V. Ambil satu jendela utuh (bukan seluruh layar) supaya tulisan terbaca. Password, token, dan kode TOTP **wajib disamarkan** (kotak hitam/blur) sebelum ditempel.

| No | Langkah | Yang harus terlihat di screenshot | Samarkan |
|---|---|---|---|
| 3-1 | Klik kanan folder **05 Uji Beban** → **Run folder** → tab **Performance**. Isi Fixed, 10 VU, 2 menit | Pengaturan load profile, VU, durasi | – |
| 3-2 | Klik **Run**, tunggu 2 menit | Grafik response time dan throughput skenario A, ringkasan avg/p90/error | – |
| 3-3 | Ulangi dengan **Ramp up** 10 → 50 VU, 5 menit | Grafik skenario B | – |
| 3-4 | Di hasil skenario B, gulir ke tabel per request | Avg, p90, p95, error % tiap request | – |
| 3-5 (opsional) | Terminal: perintah k6 di bagian "Pembanding" | Ringkasan k6 `http_req_duration p(95)` dan `http_req_failed` | token di perintah |

Setelah selesai: isi tabel hasil di bawah dari angka di layar, kembalikan `baseUrl`/`host` ke `127.0.0.1:8000`, lalu ambil screenshot 1-11 (Logout) di Bagian 1.


## Persiapan

1. Pakai server **Nginx Laragon**: `baseUrl = http://polibatam-verify.test/api/v1`, `host = http://polibatam-verify.test`. `php artisan serve` hanya memproses satu permintaan sekaligus, sehingga hasilnya akan terlihat jauh lebih buruk dari kenyataan.
2. Jalankan folder 01 (login SILAU dan Keuangan), lalu *Antrean verifikasi berkas* sekali supaya `pendaftaranId` terisi.
3. Bila memungkinkan, matikan Telescope (`TELESCOPE_ENABLED=false`) dan Xdebug, supaya beban pencatatan tidak ikut terukur.

## Langkah di Postman

1. Klik kanan folder **05 Uji Beban** → **Run folder** → tab **Performance**.
2. Jalankan tiga skenario sesuai modul:

| Skenario | Load profile | Virtual users | Durasi |
|---|---|---|---|
| A. Baseline | Fixed | 10 | 2 menit |
| B. Ramp up | Ramp up (awal 10 → puncak) | 10 → 50 | 5 menit |
| C. Spike (opsional) | Spike | 10 → 100 → 10 | 3 menit |

3. Setelah selesai, catat metrik berikut dan tempel screenshot grafiknya.

> 📸 **[Screenshot 3-1]** Pengaturan Performance (VU, profil, durasi).
> 📸 **[Screenshot 3-2]** Grafik skenario A.
> 📸 **[Screenshot 3-3]** Grafik skenario B.
> 📸 **[Screenshot 3-4]** Tabel per request (avg, p90, error %).

## Tabel hasil (isi dari layar Postman)

| Metrik | A. Fixed 10 VU | B. Ramp 10→50 VU | Target proyek |
|---|---|---|---|
| Total requests | | | – |
| Throughput (req/s) | | | – |
| Avg response time (ms) | | | – |
| P90 response time (ms) | | | – |
| P95 response time (ms) | | | < 2.000 ms (NFR-14 baca) |
| Error rate (%) | | | < 1 % |
| Request paling lambat | | | – |

## Cara membaca hasil

- **Avg vs P90/P95:** rata-rata bisa terlihat bagus padahal 10% pengguna menunggu lama. Target proyek memakai **P95** (NFR-14).
- **Waktu respons naik saat VU naik:** wajar sampai batas tertentu. Bila naiknya tajam dan error mulai muncul, server sudah jenuh.
- **Error 401** di tengah pengujian berarti token kedaluwarsa (12 jam) atau sudah logout. Login ulang, lalu ulangi pengujian.
- **Error 429** tidak akan muncul di request GET ini, karena pembatas hanya dipasang pada login dan two-factor.
- Laptop pengembang ≠ server produksi (Linux, PHP-FPM, Redis). Angka di sini dipakai untuk **membandingkan** antar-skenario, bukan untuk mengklaim NFR terpenuhi.

## Pembanding: k6 (sudah ada di proyek)

Skrip `tests/k6/baca.js` menguji endpoint baca yang sama dari terminal dengan profil *ramping-vus* dan ambang otomatis (p95 < 2 dtk, gagal < 1%):

```bash
k6 run -e BASE_URL=http://polibatam-verify.test -e VU=50 -e NAIK=1m -e TAHAN=2m -e TOKEN_SILAU=<token> tests/k6/baca.js
```

Lihat `tests/k6/README.md`. Uji tulis bersamaan (50 peserta memilih peminatan pada detik yang sama, nomor pendaftaran tidak boleh ganda) ada di `tests/k6/tulis-konkuren.js`.

> 📸 **[Screenshot 3-5] (opsional)** Ringkasan k6 (`http_req_duration p(95)`, `http_req_failed`).

## Kesimpulan (isi setelah pengujian)

Tulis 3–4 kalimat yang menjawab:
- Request mana yang paling lambat, dan apa dugaan penyebabnya? Detail berkas memuat dokumen beserta kriteria, sehingga query-nya paling banyak.
- Pada berapa VU waktu respons mulai naik tajam atau error mulai muncul?
- Apakah P95 masih di bawah 2 detik?
