# Bagian 2 — Test Script, Collection Runner, dan Monitor

**Tujuan:** mengotomatiskan pemeriksaan respons API dengan skrip tes, mengambil data dari respons ke variabel, lalu menjalankan seluruh alur verifikasi mobile sekaligus.

---

## Langkah Pengambilan Evidence

### Persiapan

1. Bagian 1 nomor 1-1 s.d. 1-10 sudah selesai, token SILAU dan Keuangan masih berlaku (12 jam).
2. Masih ada pendaftaran Diajukan di antrean berkas dan tagihan siap di antrean pembayaran (lihat Persiapan Bagian 1).
3. Newman terpasang (`newman -v`) untuk nomor 2-7.

### Langkah per screenshot

Alat screenshot: **Win + Shift + S** (Snipping Tool), lalu tempel ke kotak kuning dengan Ctrl + V. Ambil satu jendela utuh (bukan seluruh layar) supaya tulisan terbaca. Password, token, dan kode TOTP **wajib disamarkan** (kotak hitam/blur) sebelum ditempel.

| No | Langkah | Yang harus terlihat di screenshot | Samarkan |
|---|---|---|---|
| 2-1 | **03 / Antrean verifikasi berkas** → tab **Scripts → Post-response**, lalu Send → tab **Test Results** | Kode `pm.test(...)` dan Test Results hijau semua (PASS) | – |
| 2-2 | Di skrip yang sama ubah `to.have.status(200)` menjadi `201` → Send | Test Results merah: *expected response to have status code 201 but got 200* | – |
| 2-3 | Kembalikan ke `200` → Send → **Ctrl + S** | Test Results hijau lagi | – |
| 2-4 | Klik ikon mata (Environment quick look) di kanan atas | Bagian Globals berisi `pendaftaranId`, `kodeReferensi` (jalankan dulu **04 / Antrean pembayaran** bila belum ada) | – |
| 2-5 | Klik kanan koleksi → **Run collection**. Centang 00, 02, 03, 04. **Jangan centang 01, 05, 06.** Iterations 1, centang *Persist responses* | Daftar request yang dicentang dan pengaturan Run | – |
| 2-6 | Klik **Run** dan tunggu selesai | Ringkasan Passed/Failed, termasuk *Keputusan dokumen (PUT)* yang berulang sesuai jumlah dokumen | – |
| 2-7 | Terminal: `cd doc/praktikum/minggu-12/postman`, jalankan perintah Newman di nomor 5 laporan ini | Tabel ringkasan Newman (requests, assertions, failed 0) | – |
| 2-8 | Klik kanan koleksi → **Monitor collection** → isi nama, jadwal *Every hour* → Create. Tunggu run pertama | Halaman pengaturan monitor, lalu hasil run (gagal koneksi ke localhost bila tanpa tunnel, beri keterangan) | – |

Catatan: request 409 dan 422 di Runner **memang** menghasilkan status galat. Yang dinilai adalah tesnya lulus (mengharapkan 409/422), bukan statusnya 200.


## 1. Test script pertama — status code

Setiap request di koleksi punya tab **Scripts → Post-response**. Contoh paling dasar:

```javascript
pm.test("Status code is 200", function () {
    pm.response.to.have.status(200);
});
```

> 📸 **[Screenshot 2-1]** Tab Scripts dan tab **Test Results** (hijau = PASS).

## 2. Memeriksa isi body JSON

Pada **03 / Antrean verifikasi berkas**:

```javascript
const response = pm.response.json();
const pendaftaran = response.data[0];

pm.test("Pendaftaran ditemukan", function () {
    pm.expect(pendaftaran).to.be.an('object');
    pm.expect(pendaftaran.nomor_pendaftaran).to.match(/^PV-\d{4}-\d{6}$/);   // format BR nomor pendaftaran
});
pm.test("NIK tampil tersamar", function () {
    pm.expect(pendaftaran.nik).to.include('••••');                            // BR-62
});
```

Pada **04 / Detail tagihan**, aturan bisnis kode unik diperiksa:

```javascript
pm.test("Nominal total = nominal dasar + kode unik", function () {
    pm.expect(data.nominal_total).to.eql(data.nominal_dasar + data.kode_unik);
});
```

**Demonstrasi gagal:** ubah `to.have.status(200)` menjadi `201`, lalu Send. Test Results menjadi merah dengan pesan *expected response to have status code 201 but got 200*. Setelah itu kembalikan ke 200.

> 📸 **[Screenshot 2-2]** Test yang sengaja dibuat gagal (merah).
> 📸 **[Screenshot 2-3]** Setelah diperbaiki (hijau).

## 3. Mengambil data dari respons ke variabel

| Request | Disimpan ke | Dipakai oleh |
|---|---|---|
| Login tahap 1 | `challengeSilau` (collection) | Two-factor |
| Two-factor | `tokenSilau` (collection) | Semua request di folder 02, 03, 05 |
| Antrean berkas | `pendaftaranId` (global) | Detail, PUT keputusan, Selesai |
| Detail berkas | `antreanDokumen` (global, array JSON) | PUT keputusan (diulang per dokumen) |
| Antrean pembayaran (`filter`/`find` pada `lolos_gerbang`) | `kodeReferensi` | Detail, Tolak, Lunas |
| Detail tagihan | `versiTagihan` | Tolak, Lunas |

Contoh ekstraksi yang memakai filter, setara dengan `filter((book) => book.available)` di modul:

```javascript
const tagihan = response.data.find((t) => t.lolos_gerbang === true);
pm.globals.set("kodeReferensi", tagihan.kode_referensi);
```

> 📸 **[Screenshot 2-4]** Environment quick look (ikon mata) yang menampilkan global `pendaftaranId` dan `kodeReferensi`.

## 4. Collection Runner — alur verifikasi otomatis

Urutan yang dijalankan sama dengan alur aplikasi mobile:

```
00 Status → 01 Autentikasi → 02 Umum → 03 Verifikasi Berkas → 04 Verifikasi Pembayaran   (06 Logout terakhir, setelah Bagian 3)
```

Hal khusus di koleksi ini:
- **Pengulangan:** *Keputusan dokumen (PUT)* memanggil `pm.execution.setNextRequest(pm.info.requestName)` sampai `antreanDokumen` kosong. Satu pendaftaran dengan 3 dokumen menghasilkan 3 iterasi PUT. Ini setara dengan alur *order book* di modul.
- **Melewati request:** pre-request script memanggil `pm.execution.skipRequest()` bila tidak ada data (misalnya belum ada notifikasi).
- **Folder 05 (Uji Beban)** tidak dicentang di Runner fungsional. Folder ini khusus untuk Bagian 3.

Karena kode TOTP berganti tiap 30 detik, folder **01 Autentikasi** dijalankan manual (Send satu per satu) sebelum Runner. Setelah token tersimpan, folder 01 tidak perlu dicentang di Runner.

Langkahnya:
1. Klik kanan koleksi → **Run collection**.
2. Centang 00, 02, 03, 04 (folder 06 Logout dijalankan paling akhir, setelah Bagian 3). Iterations = 1. Centang *Persist responses*.
3. Klik **Run**.

> 📸 **[Screenshot 2-5]** Pengaturan Runner.
> 📸 **[Screenshot 2-6]** Hasil Runner: jumlah test passed/failed per request.

**Catatan data:** request PUT, Selesai, dan Lunas **mengubah data** (pendaftaran → Masuk Kuota, tagihan → Lunas). Untuk menjalankan ulang, siapkan data antrean baru dengan skrip di `doc/uji/skrip/`. Request bentrok (409) dan validasi (422) memang sengaja ditaruh di antara alur sukses.

## 5. Runner dari terminal (Newman)

Koleksi yang sama bisa dijalankan dengan Newman. Contoh berikut menjalankan request yang tidak butuh token:

```bash
cd doc/praktikum/minggu-12/postman
newman run polibatam-verify-ppl.postman_collection.json \
  --folder "00 Status API" --folder "Login gagal (data acak)" \
  --folder "Login tanpa isian (422)" --folder "Profil tanpa token (401)"
```

Hasil saat dicoba (20-12-2026): 4 request, **8 assertion lulus, 0 gagal**.

Untuk alur penuh, token bisa dikirim lewat `--env-var "tokenSilau=..." --env-var "tokenKeuangan=..."`. Jangan menulis token di berkas koleksi.

> 📸 **[Screenshot 2-7]** Tabel ringkasan Newman.

## 6. Monitor

Monitor Postman berjalan di **cloud Postman**, sehingga tidak bisa menjangkau `127.0.0.1` maupun `polibatam-verify.test` yang hanya ada di laptop. Untuk dicoba, ada dua pilihan:

1. Buka akses sementara dengan tunnel (misalnya `ngrok http 8000`), lalu ubah `baseUrl` di environment monitor ke alamat tunnel. Jalankan monitor hanya untuk request **GET** (folder 05). Jangan jalankan request yang mengubah data.
2. Bila tidak memakai tunnel, cukup dokumentasikan pembuatan monitor: klik kanan koleksi → **Monitor collection** → jadwal *every hour* → email notifikasi. Catat bahwa run pertamanya gagal karena localhost tidak bisa dijangkau dari internet.

> 📸 **[Screenshot 2-8]** Halaman pembuatan monitor, dan hasil run (atau pesan gagal koneksi beserta penjelasannya).

Di proyek ini, fungsi monitor (cek berkala dan alert) untuk produksi sudah dipenuhi oleh `PemantauJadwal` dan health check `/up` (NFR-25).
