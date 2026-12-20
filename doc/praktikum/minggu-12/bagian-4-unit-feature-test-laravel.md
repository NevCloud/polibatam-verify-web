# Bagian 4 — Unit Test & Feature Test di Laravel

**Tujuan:** memahami konfigurasi pengujian Laravel, membuat unit test dan feature test, lalu menjalankannya. Modul memakai aplikasi contoh baru. Di sini langkah yang sama dikerjakan langsung pada proyek Polibatam Verify (Laravel 13, PHP 8.4), yang menjadi backend aplikasi mobile.

---

## Langkah Pengambilan Evidence

### Persiapan

1. Laragon → **Start All** (MySQL harus hijau). Tes memakai database `polibatam_verify_test`, data pengembangan tidak tersentuh.
2. Buka proyek di VS Code, buka terminal (menu **Terminal → New Terminal**) di `c:\laragon\www\polibatam-verify`.
3. Cek cepat: `php artisan test --filter=NikHasherTest` harus PASS.

### Langkah per screenshot

Alat screenshot: **Win + Shift + S** (Snipping Tool), lalu tempel ke kotak kuning dengan Ctrl + V. Ambil satu jendela utuh (bukan seluruh layar) supaya tulisan terbaca. Password, token, dan kode TOTP **wajib disamarkan** (kotak hitam/blur) sebelum ditempel.

| No | Langkah | Yang harus terlihat di screenshot | Samarkan |
|---|---|---|---|
| 4-1 | Buka `phpunit.xml`, gulir ke bagian `<php>` | Baris `DB_CONNECTION` = `mysql_test`, `CACHE_STORE`, `QUEUE_CONNECTION`, dsb. | – |
| 4-2 | Buka `tests/Unit/Ppl/NikHasherTest.php` | Kelas dan dua tes pertama (Arrange/Act/Assert) | – |
| 4-3 | Buka `tests/Feature/Ppl/VerifikasiBerkasApiTest.php` | `test_401_tanpa_token` dan `test_200_get_all_antrean_tanpa_draf` | – |
| 4-4 | Terminal: `php artisan test tests/Unit/Ppl tests/Feature/Ppl` | Daftar tes hijau dan baris akhir `Tests: 53 passed (123 assertions)` | – |
| 4-5 | Di `NikHasherTest`, ubah `$expectedResult` menjadi `'2171 •••• •••• 9999'`, simpan, jalankan `php artisan test --filter=NikHasherTest` | Tulisan **FAILED**, nilai expected vs actual, baris tes yang gagal | – |
| 4-6 | Kembalikan ke `'2171 •••• •••• 0427'`, simpan, jalankan lagi | Semua PASS | – |

Setelah 4-6, pastikan `git diff tests/` kosong (perubahan sengaja sudah dikembalikan).


## 1. Struktur folder pengujian

```
tests/
├── TestCase.php          # kelas dasar semua tes
├── Pest.php              # helper global proyek (buatPengguna, bukaPeriode, pasang2fa, ...)
├── Unit/Ppl/             # unit test praktikum (Bagian 5)
├── Feature/Ppl/          # feature test praktikum (Bagian 5)
└── Ppl/SiapkanDataPpl.php  # trait bantu: seed data, token admin, header Bearer
```

- **Unit test** menguji satu kelas atau fungsi secara terisolasi (Service, Action), tanpa request HTTP.
- **Feature test** menguji alur lengkap: request HTTP → route → middleware → controller → database → respons JSON.

## 2. Konfigurasi `phpunit.xml`

Bedanya dengan modul: proyek ini **tidak** memakai SQLite in-memory. Alasannya:
- Ekstensi `pdo_sqlite` tidak terpasang di Laragon.
- Skema memakai fitur khusus MySQL: VIEW `v_data_pendaftaran`, trigger arsip write-once, dan `TIMESTAMP(6)`.

Tes memakai database terpisah `polibatam_verify_test` (akun `pv_test`), sehingga data pengembangan tidak tersentuh.

```xml
<env name="APP_ENV" value="testing" force="true"/>
<env name="DB_CONNECTION" value="mysql_test" force="true"/>
<env name="CACHE_STORE" value="array" force="true"/>
<env name="MAIL_MAILER" value="array" force="true"/>
<env name="QUEUE_CONNECTION" value="sync" force="true"/>
<env name="SESSION_DRIVER" value="array" force="true"/>
<env name="TELESCOPE_ENABLED" value="false" force="true"/>
```

`RefreshDatabase` menjalankan migrasi sekali, lalu membungkus setiap tes dalam transaksi yang di-rollback. Akibatnya setiap tes mulai dari database bersih.

> 📸 **[Screenshot 4-1]** Isi `phpunit.xml` bagian `<php>`.

## 3. Membuat tes dengan Artisan

```bash
php artisan make:test Ppl/NikHasherTest --unit --phpunit
php artisan make:test Ppl/VerifikasiBerkasApiTest --phpunit
```

`--unit` menaruh berkas di `tests/Unit`, sedangkan tanpa `--unit` berkas ditaruh di `tests/Feature`. `--phpunit` membuat kelas PHPUnit. Proyek ini memakai Pest, yang juga menjalankan kelas PHPUnit biasa.

## 4. Contoh unit test — `NikHasher`

`NikHasher` menyamarkan NIK untuk tampilan mobile (BR-62) dan membuat hash HMAC-SHA256 untuk pencarian.

```php
public function test_nik_disamarkan_untuk_tampilan_mobile(): void
{
    // Arrange
    $nik = '2171000000000427';
    $expectedResult = '2171 •••• •••• 0427';

    // Act
    $result = NikHasher::samarkan($nik);

    // Assert
    $this->assertEquals($expectedResult, $result);
}

public function test_hash_konsisten_walau_nik_ditulis_dengan_spasi(): void
{
    $hashRapat = $this->nikHasher->hash('2171020807070003');
    $hashBerspasi = $this->nikHasher->hash('2171 0208 0707 0003');

    $this->assertEquals($hashRapat, $hashBerspasi);
    $this->assertTrue(strlen($hashRapat) === 64); // HMAC-SHA256 dalam heksadesimal
}
```

Pola setiap tes adalah **Arrange → Act → Assert**: siapkan input, panggil metode, lalu cocokkan hasilnya.

> 📸 **[Screenshot 4-2]** Kode `tests/Unit/Ppl/NikHasherTest.php`.

## 5. Contoh feature test — API antrean verifikasi berkas

```php
public function test_200_get_all_antrean_tanpa_draf(): void
{
    pendaftaranBertagihan($this->pp, false);
    pendaftaranBertagihan($this->pp, false);
    drafLengkap(buatPengguna('peserta'), $this->pp); // Draf tidak boleh muncul (BR-64)

    $response = $this->getJson('/api/v1/verifikasi-berkas', $this->bearer($this->token));

    $response->assertStatus(200)
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 2);
}
```

> 📸 **[Screenshot 4-3]** Kode `tests/Feature/Ppl/VerifikasiBerkasApiTest.php`.

## 6. Menjalankan tes

```bash
php artisan test tests/Unit/Ppl                       # hanya unit test praktikum
php artisan test tests/Feature/Ppl                    # hanya feature test praktikum
php artisan test --filter=NikHasherTest               # satu kelas
php artisan test tests/Unit/Ppl tests/Feature/Ppl     # semua tes praktikum
composer test                                         # seluruh suite proyek
```

MySQL Laragon harus menyala. Kalau tidak, tes yang memakai database gagal dengan pesan *Connection refused*.

> 📸 **[Screenshot 4-4]** Hasil `php artisan test tests/Unit/Ppl tests/Feature/Ppl`.

## 7. Tugas 1 modul — membuat tes gagal dengan sengaja

1. Di `NikHasherTest::test_nik_disamarkan_untuk_tampilan_mobile`, ubah `$expectedResult` menjadi `'2171 •••• •••• 9999'`.
2. Jalankan `php artisan test --filter=NikHasherTest`.
3. Hasilnya **FAILED**. Laravel menampilkan nilai *expected* dan *actual*, beserta baris tes yang gagal.
4. Kembalikan ke `'2171 •••• •••• 0427'`, lalu jalankan lagi sampai hasilnya **PASS**.

> 📸 **[Screenshot 4-5]** Tes gagal (merah, expected vs actual).
> 📸 **[Screenshot 4-6]** Tes lulus kembali.

Inti pelajarannya: tes yang baik **benar-benar gagal** ketika perilaku kode berubah. Tes yang selalu hijau apa pun kodenya tidak berguna.

## 8. Padanan contoh modul ↔ proyek

| Contoh di modul | Padanan di proyek |
|---|---|
| `Calculator` / service sederhana | `NikHasher`, `KunciLogin`, `KodeUnikGenerator`, `CekVersiData`, `SelesaikanVerifikasi` |
| Model `Product` + factory | Model `Pendaftaran` + helper `drafLengkap()` di `tests/Pest.php` |
| `ProductController` API resource | `Api\V1\VerifikasiBerkasController`, `VerifikasiPembayaranController`, `AuthController` |
| `actingAs($user)` | Token Sanctum: `$user->createToken(...)->plainTextToken` dikirim sebagai header `Authorization: Bearer` |
