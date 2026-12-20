# Bagian 5 — Tugas PBL: Pengujian Proyek Polibatam Verify

**Lingkup:** backend Laravel yang melayani aplikasi mobile Admin SILAU & Admin Keuangan (API v1).
**Hasil:** 11 kelas tes, **53 tes, 123 assertion, semuanya lulus.**

```bash
php artisan test tests/Unit/Ppl tests/Feature/Ppl
```

> 📸 **[Screenshot 5-0]** Hasil perintah di atas (`Tests: 53 passed (123 assertions)`).

---

## Langkah Pengambilan Evidence

### Persiapan

Sama dengan Bagian 4 (MySQL menyala, terminal VS Code di folder proyek). Untuk kode yang panjang, perkecil tampilan VS Code (**Ctrl + -**) atau ambil dua screenshot per berkas.

### Langkah per screenshot

Alat screenshot: **Win + Shift + S** (Snipping Tool), lalu tempel ke kotak kuning dengan Ctrl + V. Ambil satu jendela utuh (bukan seluruh layar) supaya tulisan terbaca. Password, token, dan kode TOTP **wajib disamarkan** (kotak hitam/blur) sebelum ditempel.

| No | Langkah | Yang harus terlihat di screenshot | Samarkan |
|---|---|---|---|
| 5-0 | `php artisan test tests/Unit/Ppl tests/Feature/Ppl` | Baris akhir `53 passed (123 assertions)` | – |
| 5-1 s.d. 5-5 | Buka satu per satu: `NikHasherTest`, `KunciLoginTest`, `KodeUnikGeneratorTest`, `CekVersiDataTest`, `SelesaikanVerifikasiTest` (folder `tests/Unit/Ppl`) | Nama kelas dan isi tes | – |
| 5-6 | `php artisan test tests/Unit/Ppl` | 26 tes PASS | – |
| 5-7 | Buka `tests/Feature/Ppl/PendaftaranModelTest.php`, lalu jalankan `php artisan test tests/Feature/Ppl/PendaftaranModelTest.php` | Kode CRUD dan 6 tes PASS | – |
| 5-8 | Buka `tests/Feature/Ppl/VerifikasiBerkasApiTest.php` | Tes 200/404/422/401/PUT/POST | – |
| 5-9 | `php artisan test tests/Feature/Ppl/VerifikasiBerkasApiTest.php` | 10 tes PASS | – |
| 5-10 | Buka dan jalankan `VerifikasiPembayaranApiTest.php` dan `AuthApiTest.php` | Kode dan 6 + 5 tes PASS | – |
| 5-11 | Sama dengan 5-0, gulir ke atas agar nama semua tes terlihat | Daftar nama tes per kelas | – |
| 5-12 | `composer test` (± 3 menit) | Baris akhir `642 passed`, `1 skipped` | – |


## A. Unit test — 5 service/fitur (26 tes)

Kriteria modul: minimal 5 service/fitur yang punya **percabangan, validasi, atau perhitungan**.

| # | Kelas tes | Yang diuji | Jenis logika | Jumlah tes |
|---|---|---|---|---|
| 1 | `tests/Unit/Ppl/NikHasherTest.php` | `NikHasher`: menyamarkan NIK (BR-62) dan HMAC-SHA256 | Perhitungan + validasi kunci | 6 |
| 2 | `tests/Unit/Ppl/KunciLoginTest.php` | `KunciLogin`: kunci akun setelah 3× gagal selama 15 menit (BR-03) | Percabangan + hitungan | 5 |
| 3 | `tests/Unit/Ppl/KodeUnikGeneratorTest.php` | `KodeUnikGenerator`: kode unik 1–999 dan nominal_total | Perhitungan + percabangan | 5 |
| 4 | `tests/Unit/Ppl/CekVersiDataTest.php` | `CekVersiData`: optimistic locking dan transisi status | Validasi + percabangan | 5 |
| 5 | `tests/Unit/Ppl/SelesaikanVerifikasiTest.php` | `SelesaikanVerifikasi`: Masuk Kuota / Perlu Revisi | Percabangan + validasi | 5 |

Contoh hasil per kelas:

- **NikHasher**
  - `'2171000000000427'` → `'2171 •••• •••• 0427'`.
  - NIK kosong atau pendek → `'••••'`.
  - Hash tidak berubah walaupun NIK ditulis dengan spasi.
  - Kunci HMAC < 32 byte atau sama dengan `APP_KEY` → `RuntimeException`.
- **KunciLogin**
  - Gagal 2× → belum terkunci. Gagal 3× → terkunci dengan sisa 15 menit.
  - `'  SILAU@Polibatam-Verify.test '` dianggap sama dengan `silau@polibatam-verify.test`.
  - Login berhasil menghapus hitungan gagal.
  - `Pengaturan` diganti *mock* (`createMock` + `willReturnMap`), sehingga tes tidak bergantung pada database.
- **KodeUnikGenerator**
  - `nominal_total = nominal_dasar + kode_unik`.
  - Kode yang sedang dipakai tagihan terbuka dilewati.
  - Bila semua kode terpakai → `RuntimeException`.
  - Mock memakai `expects($this->once())`, sehingga tes juga memastikan pengaturan hanya dibaca sekali.
- **CekVersiData**
  - Versi = `updated_at` dengan presisi mikrodetik.
  - Versi usang → `SudahDiverifikasi` (HTTP 409).
  - Draf → NPD Terbit → `TransisiTidakSah`.
- **SelesaikanVerifikasi**
  - Semua dokumen Valid → `masuk_kuota`, dan `waktu_masuk_kuota` terisi.
  - Ada dokumen Ditolak → `perlu_revisi`.
  - Masih ada dokumen menunggu → `ValidationException`.
  - Diselesaikan dua kali → `SudahDiverifikasi`.

> 📸 **[Screenshot 5-1 s.d. 5-5]** Kode tiap kelas unit test.
> 📸 **[Screenshot 5-6]** `php artisan test tests/Unit/Ppl`.

## B. Feature test — CRUD model utama (6 tes)

`tests/Feature/Ppl/PendaftaranModelTest.php` menguji model utama, **`Pendaftaran`**:

| Operasi | Tes | Assertion utama |
|---|---|---|
| Create | `test_dapat_membuat_pendaftaran_baru` | `assertDatabaseHas('pendaftarans', [... 'status' => 'draf'])`, `assertNotNull($p->id)` |
| Read | `test_dapat_mengambil_pendaftaran_berdasarkan_id` | `assertEquals` nomor & nama hasil `find()` |
| Update | `test_dapat_update_pendaftaran` | `assertDatabaseHas` dengan `no_hp` baru |
| Delete | `test_dapat_delete_pendaftaran` | `assertDatabaseMissing('pendaftarans', ['id' => ...])` |
| Count | `test_jumlah_baris_bertambah_sesuai_data_yang_dibuat` | `assertDatabaseCount('pendaftarans', 2)` |
| Scope | `test_draf_tidak_terlihat_oleh_admin` | `assertCount(1, Pendaftaran::untukAdmin()->get())` (BR-64) |

Catatan: di aplikasi, pendaftaran **tidak pernah dihapus**. Akun `pv_app` tidak punya hak `DELETE` pada tabel domain. Tes delete ini hanya menguji kemampuan model di database tes (akun `pv_test`).

> 📸 **[Screenshot 5-7]** Kode dan hasil `php artisan test tests/Feature/Ppl/PendaftaranModelTest.php`.

## C. Feature test — controller API utama (10 tes)

Controller utama mobile Admin SILAU: **`Api\V1\VerifikasiBerkasController`** → `tests/Feature/Ppl/VerifikasiBerkasApiTest.php`.

| Kriteria modul | Tes | Status | Assertion |
|---|---|---|---|
| 200 GET all | `test_200_get_all_antrean_tanpa_draf` | 200 | `assertStatus(200)`, `assertJsonCount(2, 'data')`, `assertJsonPath('meta.total', 2)` |
| GET all + query | `test_get_all_mengikuti_per_page` | 200 | `assertOk()`, `assertJson(['meta' => ['page' => 1, 'per_page' => 1, 'total' => 2]])` |
| GET by id | `test_get_detail_by_id` | 200 | `assertJson([... 'status' => 'diajukan', 'bisa_diputuskan' => true])`, `assertJsonCount(3, 'data.dokumen')` |
| PUT update | `test_put_update_keputusan_dokumen` | 200 | `assertDatabaseHas('dokumens', ['status' => 'valid'])`, `assertDatabaseHas('verifikasi_dokumens', ['kanal' => 'mobile'])` |
| POST (aksi) | `test_post_selesai_semua_valid_menjadi_masuk_kuota` | 200 | `assertJsonPath('data.status', 'masuk_kuota')`, `assertDatabaseHas` |
| 400 validasi | `test_422_validation_error_tanpa_keputusan_dan_versi` | 422 | `assertJsonValidationErrors(['keputusan', 'versi'])`, `assertDatabaseCount('verifikasi_dokumens', 0)` |
| 404 | `test_404_detail_draf_dan_id_tidak_ada` | 404 | `assertNotFound()`, `assertJson(['code' => 'NOT_FOUND'])` |
| 401 | `test_401_tanpa_token` | 401 | `assertStatus(401)`, `assertJson(['code' => 'UNAUTHENTICATED'])` |
| Tambahan: 409 | `test_409_keputusan_dengan_versi_usang` | 409 | `assertStatus(409)`, `assertJson(['code' => 'SUDAH_DIVERIFIKASI'])` |
| Tambahan: 403 | `test_403_admin_keuangan_tidak_boleh_membuka_antrean_berkas` | 403 | `assertForbidden()` |

**Penyesuaian terhadap API proyek:**
- **201 POST create:** API v1 tidak punya endpoint yang *membuat* sumber daya. Semua POST adalah aksi verifikasi (selesai, lunas, tolak), yang menjawab 200. Karena itu `assertCreated()` tidak dapat diuji tanpa mengubah produk.
- **DELETE destroy:** tidak ada endpoint DELETE (BR-66). Padanannya `POST /auth/logout`, yang menghapus token. Tes `test_logout_menghapus_token_perangkat` memakai `assertNoContent()` dan `assertDatabaseCount('personal_access_tokens', 0)`.
- **400 Bad Request:** Laravel memakai **422** untuk galat validasi.

> 📸 **[Screenshot 5-8]** Kode `VerifikasiBerkasApiTest`.
> 📸 **[Screenshot 5-9]** Hasil `php artisan test tests/Feature/Ppl/VerifikasiBerkasApiTest.php`.

## D. Controller lain (11 tes)

| Kelas tes | Controller | Tes |
|---|---|---|
| `tests/Feature/Ppl/VerifikasiPembayaranApiTest.php` | `Api\V1\VerifikasiPembayaranController` (mobile Admin Keuangan) | 200 GET all (`siap=1` hanya yang lolos gerbang ganda); GET detail by `kode_referensi`; POST Lunas (`tagihans` → `lunas`, `peserta_didiks` terbentuk); 422 tolak tanpa catatan; 404; 401 |
| `tests/Feature/Ppl/AuthApiTest.php` | `Api\V1\AuthController` + `UmumController@me` | Login 2 tahap → token Bearer (`assertDatabaseHas('personal_access_tokens')`); 422 tanpa isian; peserta ditolak 403 tanpa token terbit; GET me 200; logout 204 lalu 401 |

> 📸 **[Screenshot 5-10]** Kode dan hasil kedua kelas.

## E. Menjalankan semua tes

```bash
php artisan test tests/Unit/Ppl tests/Feature/Ppl    # 53 passed (123 assertions)
composer test                                        # seluruh suite proyek
```

> 📸 **[Screenshot 5-11]** Hasil seluruh tes praktikum.
> 📸 **[Screenshot 5-12]** Hasil `composer test` (seluruh proyek).

## F. Assertion yang dipakai dan fungsinya

| Kelompok | Assertion | Dipakai | Fungsi |
|---|---|---|---|
| PHPUnit | `assertEquals` | 14× | Nilai hasil sama dengan yang diharapkan (NIK tersamar, nominal_total) |
| | `assertTrue` / `assertFalse` | 5× / 5× | Kondisi benar/salah (terkunci atau tidak, hash berbeda) |
| | `assertNull` / `assertNotNull` | 2× / 5× | Ada/tidaknya nilai (versi model baru, `waktu_masuk_kuota`) |
| | `assertCount` | 2× | Jumlah elemen koleksi (scope `untukAdmin`, isi audit) |
| | `expectException` | 8× | Kode **harus** melempar galat (versi usang, kunci lemah) |
| Database | `assertDatabaseHas` | 8× | Baris dengan nilai tertentu ada di tabel setelah aksi |
| | `assertDatabaseMissing` | 1× | Baris sudah tidak ada (setelah delete) |
| | `assertDatabaseCount` | 5× | Jumlah baris tabel tepat (tidak ada data tersimpan saat validasi gagal) |
| HTTP | `assertStatus(…)` | 9× | Kode status tertentu (401, 409, 200) |
| | `assertOk` | 11× | Status 200 |
| | `assertNotFound` | 3× | Status 404 |
| | `assertForbidden` | 2× | Status 403 (peran salah) |
| | `assertNoContent` | 1× | Status 204 (logout) |
| | `assertJson` | 7× | Potongan JSON ada di respons |
| | `assertJsonPath` | 5× | Nilai pada path JSON tertentu |
| | `assertJsonCount` | 5× | Jumlah elemen array JSON (`data`, `data.dokumen`) |
| | `assertJsonValidationErrors` | 3× | Field mana yang gagal validasi |
| | `assertCreated` | 0× | Tidak dipakai: tidak ada endpoint 201 di API v1 (lihat C) |

## G. Kesimpulan

- Aturan bisnis yang paling berisiko di sisi mobile sudah dijaga tes yang akan gagal bila aturannya rusak:
  - NIK tersamar.
  - Kunci login.
  - Kode unik pembayaran.
  - Bentrok dua admin (409).
  - Draf tidak terlihat admin.
  - Peran yang salah ditolak.
- Feature test berjalan di database MySQL terpisah dan di-rollback per tes, sehingga aman diulang dan tidak menyentuh data pengembangan.
- Keterbatasan: `assertCreated` (201) dan DELETE tidak diuji, karena API mobile memang dirancang tanpa endpoint pembuat/penghapus data (BR-66).
