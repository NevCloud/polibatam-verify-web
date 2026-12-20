# Bagian 1 — Pengenalan Postman (API Mobile Polibatam Verify)

**Tujuan:** mengirim berbagai jenis request (GET, POST, PUT, PATCH) dengan query parameter, path variable, body JSON, autentikasi Bearer, data acak, dan variabel.

**Koleksi:** `postman/polibatam-verify-ppl.postman_collection.json`
Cara impor: Postman → **Import** → pilih berkas tersebut.

---

## Langkah Pengambilan Evidence

### Persiapan (sekali, sebelum Bagian 1–3)

1. Laragon → **Start All** (MySQL harus hijau).
2. Terminal di `c:\laragon\www\polibatam-verify`: `php artisan serve --host=127.0.0.1 --port=8000`. Biarkan terminal terbuka.
3. Cek di browser: `http://127.0.0.1:8000/up` harus tampil halaman hijau "Application up".
4. Data uji yang dipakai (sudah ada, lihat `doc/uji/PANDUAN-UJI-MANUAL.md`):
   - Antrean berkas: `pm.berkas1`–`pm.berkas4` (PV-2026-000080 s.d. 000083, status Diajukan).
   - Antrean pembayaran siap diputuskan: `pm.bayar1`–`pm.bayar3` (TG-2026-000033 s.d. 000035).
   - Bila sudah habis terpakai (antrean kosong): ganti email di `doc/uji/skrip/siapkan_semua.php`, lalu jalankan `php doc/uji/skrip/siapkan_semua.php` dengan variabel `UJI_PASS` berisi password akun uji.
5. Akun: `silau@polibatam-verify.test` dan `keuangan@polibatam-verify.test`, autentikator (TOTP) sudah aktif. Siapkan aplikasi autentikator di HP.
6. Postman → **Import** → `doc/praktikum/minggu-12/postman/polibatam-verify-ppl.postman_collection.json`. Isi **Current value** variabel koleksi (email, password).

### Urutan aman (data berubah, jangan dibalik)

| Urutan | Kerjakan | Alasan |
|---|---|---|
| 1 | Bagian 1 nomor 1-1 s.d. 1-10 | Login menghasilkan token yang dipakai semua bagian |
| 2 | Bagian 2 (Runner **tanpa** folder 06) | Runner memutuskan satu pendaftaran dan melunasi satu tagihan |
| 3 | Bagian 3 (uji beban, GET saja) | Butuh token yang masih hidup |
| 4 | Bagian 1 nomor 1-11 (Logout) | Logout menghapus token; setelah ini harus login ulang |

PUT keputusan, Selesai, dan Lunas **tidak bisa diulang** pada data yang sama. Kalau screenshot terlewat, ambil antrean berikutnya (request Antrean akan memilih pendaftaran/tagihan berikutnya secara otomatis).

### Langkah per screenshot

Alat screenshot: **Win + Shift + S** (Snipping Tool), lalu tempel ke kotak kuning dengan Ctrl + V. Ambil satu jendela utuh (bukan seluruh layar) supaya tulisan terbaca. Password, token, dan kode TOTP **wajib disamarkan** (kotak hitam/blur) sebelum ditempel.

| No | Langkah | Yang harus terlihat di screenshot | Samarkan |
|---|---|---|---|
| 1-1 | Klik nama koleksi → tab **Variables** | Kolom Variable, Initial value (`---`), Current value terisi | password |
| 1-2 | Buka **00 Status API / API Status** → Send | URL `{{host}}/up`, status **200 OK**, waktu respons | – |
| 1-3 | Buka **03 / Antrean verifikasi berkas** → tab **Params** → Send | Tabel Params (`per_page` = 5), body respons dengan `"per_page": 5` dan `total` | – |
| 1-4 | Buka **03 / Detail verifikasi berkas** → Send | Path Variables `pendaftaranId`, respons berisi `biodata.nik` bertanda `••••` dan daftar `dokumen` | – |
| 1-5 | **01 / Login Admin SILAU (tahap 1)** → tab Body → Send | Body JSON (memakai `{{emailSilau}}`), status 200, `challenge_token` | – |
| 1-6 | Isi variabel `totpSilau` dengan kode dari autentikator → **Two-factor Admin SILAU (tahap 2)** → Send (≤ 30 detik) | Status 200, `"token_type": "Bearer"`, `pengguna.role` | nilai `token` |
| 1-7 | Ulangi 1-5/1-6 untuk Admin Keuangan (tanpa screenshot). Klik folder **03** → tab **Authorization** | Type **Bearer Token**, Token `{{tokenSilau}}` | – |
| 1-8 | Jalankan 1-4 dulu, lalu **03 / Keputusan dokumen (PUT)** → tab Body → Send | Body `keputusan`/`versi`/`kriteria`, status 200, `"status": "valid"` | – |
| 1-9 | Buka **View → Show Postman Console**. Send **01 / Login gagal (data acak)** dua kali | Konsol menampilkan dua body dengan email berbeda, status 422 | – |
| 1-10 | **02 / Daftar notifikasi** → Send, lalu **Tandai notifikasi dibaca (PATCH)** → Send | Method PATCH, status 200. Bila belum ada notifikasi, screenshot pesan *skipped* di Console dan tulis keterangannya | – |
| 1-11 | **Paling akhir** (setelah Bagian 2 dan 3): **06 / Logout Admin SILAU** → Send, lalu **Token lama ditolak (401)** → Send | Dua screenshot: 204 No Content, lalu 401 `UNAUTHENTICATED` | – |


## 1. Membuat/mengimpor collection

1. Buka Postman → **Import** → pilih berkas koleksi.
2. Klik nama koleksi → tab **Variables**. Isi kolom **Current value** (bukan Initial value, supaya rahasia tidak ikut tersimpan saat koleksi diekspor):

| Variabel | Isi |
|---|---|
| `baseUrl` | `http://127.0.0.1:8000/api/v1` |
| `host` | `http://127.0.0.1:8000` |
| `emailSilau` / `passwordSilau` | akun Admin SILAU yang 2FA-nya aktif |
| `emailKeuangan` / `passwordKeuangan` | akun Admin Keuangan yang 2FA-nya aktif |
| `totpSilau` / `totpKeuangan` | diisi sesaat sebelum request Two-factor |

> 📸 **[Screenshot 1-1]** Tab Variables koleksi. Samarkan kolom password.

## 2. Request pertama — status API

Request **00 Status API / API Status** → `GET {{host}}/up`. Ini setara dengan `GET /status` pada Simple Books API.

Hasil yang diharapkan: **200 OK**. Endpoint `/up` adalah health check bawaan Laravel.

> 📸 **[Screenshot 1-2]** Respons 200 dari `/up`.

## 3. Query parameter

Request **03 / Antrean verifikasi berkas** → `GET {{baseUrl}}/verifikasi-berkas?per_page=5`.

Di tab **Params** ada tiga parameter:
- `per_page`: aktif.
- `track`: nonaktif.
- `jenis` (`baru` atau `revisi`): nonaktif.

Centang `track` atau `jenis`, lalu Send. Isi `data` akan tersaring dan `meta.total` ikut berubah. Kalau `per_page=500`, API menjawab **422** karena batasnya 1–100.

> 📸 **[Screenshot 1-3]** Tab Params dan respons dengan `meta.per_page = 5`.

## 4. Path variable

Request **03 / Detail verifikasi berkas** → `GET {{baseUrl}}/verifikasi-berkas/:pendaftaranId`.

Nilai `:pendaftaranId` diisi otomatis dari request antrean (variabel global `pendaftaranId`). Bisa juga diketik manual di tab Params bagian *Path Variables*. Kalau id-nya tidak ada (`999999`), API menjawab **404 NOT_FOUND**.

> 📸 **[Screenshot 1-4]** Path variable dan respons detail (biodata dengan NIK tersamar, daftar dokumen, kriteria).

## 5. POST dan autentikasi (login dua tahap)

API ini tidak memakai `POST /api-clients`. Admin login dua tahap, sama seperti di aplikasi mobile:

1. **01 / Login Admin SILAU (tahap 1)** → `POST /auth/login` dengan body:
   ```json
   { "email": "{{emailSilau}}", "password": "{{passwordSilau}}", "nama_perangkat": "Postman Praktikum PPL" }
   ```
   Respons berisi `challenge_token`, yang otomatis disimpan ke variabel `challengeSilau`.
2. Buka aplikasi autentikator. Isi `totpSilau` dengan kode 6 digit, lalu jalankan **Two-factor Admin SILAU (tahap 2)** → `POST /auth/two-factor`.
   Respons berisi `token` (berlaku 12 jam), yang otomatis disimpan ke `tokenSilau`.
3. Ulangi dua langkah di atas untuk Admin Keuangan.

Token dipasang di tab **Authorization** milik folder: *Bearer Token* = `{{tokenSilau}}`. Semua request di dalam folder mewarisinya (*Inherit auth from parent*).

> 📸 **[Screenshot 1-5]** Respons login tahap 1 (`challenge_token`).
> 📸 **[Screenshot 1-6]** Respons tahap 2 (`token_type: Bearer`). Samarkan nilai token.
> 📸 **[Screenshot 1-7]** Tab Authorization folder (Bearer `{{tokenSilau}}`).

Tanpa token (request **02 / Profil tanpa token (401)**), API menjawab **401** dengan `code: UNAUTHENTICATED`.

## 6. Body JSON dan PUT

Request **03 / Keputusan dokumen (PUT)** → `PUT /verifikasi-berkas/:pendaftaranId/dokumen/:dokumenId`, dengan body:

```json
{ "keputusan": "valid", "versi": "{{versiDokumen}}", "kriteria": {{kriteriaDokumen}} }
```

`versi` adalah nilai `updated_at` dokumen (optimistic locking). Kalau versinya sudah usang, API menjawab **409 SUDAH_DIVERIFIKASI** (lihat request *Keputusan dengan versi usang*).

> 📸 **[Screenshot 1-8]** Body JSON dan respons 200 (`status: valid`, `versi` baru).

## 7. Data acak (random test data)

Request **01 / Login gagal (data acak)** memakai variabel dinamis bawaan Postman:

```json
{ "email": "{{$randomExampleEmail}}", "password": "{{$randomPassword}}", "nama_perangkat": "{{$randomFullName}}" }
```

Setiap Send mengirim data berbeda. Hasilnya **422**, karena emailnya tidak terdaftar.

> 📸 **[Screenshot 1-9]** Konsol Postman (View → Show Postman Console) yang menampilkan body acak yang terkirim.

## 8. PATCH

Request **02 / Tandai notifikasi dibaca (PATCH)** → `PATCH /notifikasi/:notifikasiId/dibaca`.

`notifikasiId` diambil dari request *Daftar notifikasi*. Bila belum ada notifikasi, request ini dilewati otomatis.

> 📸 **[Screenshot 1-10]** Respons PATCH 200.

## 9. DELETE → pengganti di proyek ini

API v1 sengaja **tidak punya endpoint DELETE** (BR-66: aplikasi mobile hanya untuk verifikasi, data tidak boleh dihapus dari ponsel). Yang paling dekat adalah **06 / Logout Admin SILAU** → `POST /auth/logout`:

- Respons **204 No Content**, sama dengan respons DELETE yang sukses.
- Token dihapus dari tabel `personal_access_tokens`.
- Request berikutnya, *Token lama ditolak*, menunjukkan token yang sudah dihapus menghasilkan **401**.

> 📸 **[Screenshot 1-11]** Respons 204, lalu 401 dengan token yang sama.

## 10. Variabel collection, environment, dan global

| Lingkup | Contoh di koleksi ini | Kegunaan |
|---|---|---|
| Collection | `baseUrl`, `tokenSilau`, `tokenKeuangan` | Berlaku untuk semua request di koleksi |
| Global | `pendaftaranId`, `dokumenId`, `kodeReferensi`, `versiTagihan` | Hasil ekstraksi dari respons, dipakai request berikutnya |
| Dinamis | `{{$randomExampleEmail}}` | Dibangkitkan Postman setiap kali request dikirim |

Untuk pindah server (misalnya ke Nginx Laragon), cukup ubah `baseUrl` dan `host`. Tidak ada URL yang perlu diedit satu per satu.
