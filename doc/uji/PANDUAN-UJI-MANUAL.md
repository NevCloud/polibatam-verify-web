# Panduan Uji Manual — P09, P10, P11, P12, PM, PN

Panduan langkah demi langkah untuk paket yang masih **Menunggu Uji**, memakai data uji yang sudah disiapkan di DB lokal (10-12-2026).
Tabel kasus uji lengkap tetap di `P09.md`–`P12.md`, `PM.md`, `PN.md`. Hasil (**Lulus** / **Gagal + keterangan**) diisi di kolom terakhir tabel itu.

---

## 0. Urutan wajib

Urutan ini penting, karena beberapa uji mengubah data secara permanen (pembatalan peminatan, rollover, penutupan periode).

1. **Persiapan** (bagian 1)
2. **P09** Refund & pembatalan peminatan (butuh periode pendaftaran yang masih dibuka)
3. **P12** Notifikasi, audit, pengaturan & dasbor
4. **PM** Aplikasi mobile
5. **P10 bagian A**: periode & rollover
6. **P11**: data pendaftaran, ekspor & arsip. TC-P11-12 **menutup periode pendaftaran berjalan**.
7. **P10 bagian B**: membuka periode baru (harus setelah periode lama ditutup)
8. **PN**: gerbang NFR

---

## 1. Persiapan (sekali)

1. Laragon → **Start All** (MySQL + Mailpit).
2. Buka 4 terminal di `c:\laragon\www\polibatam-verify`:
   ```powershell
   php artisan serve --host=0.0.0.0 --port=8000
   php artisan queue:work
   php artisan schedule:work
   npm run dev
   ```
3. Buka `http://localhost:8000` (web) dan `http://localhost:8025` (Mailpit, semua email lokal masuk ke sini).
4. Pakai dua browser atau satu jendela biasa + satu jendela InPrivate, agar bisa login sebagai admin dan peserta bersamaan.
5. Prasyarat P12 (T-37) **sudah diterapkan** 10-12-2026: GRANT `kriteria_checklists` untuk `pv_app` dan parameter `pengingat_tagihan_hari` = `[7, 1]`. Tidak perlu dijalankan lagi.
6. `.env` sudah berisi `ALERT_TEKNIS_EMAIL=alert-teknis@polibatam-verify.test` (untuk TC-PN-04). Bila `queue:work` sudah berjalan sebelum ini, hentikan lalu jalankan ulang.

### Akun

| Peran | Email | Password |
|---|---|---|
| Super Admin | `superadmin@polibatam-verify.test` | password Anda + kode TOTP |
| Admin Keuangan | `keuangan@polibatam-verify.test` | password Anda + kode TOTP |
| Admin SILAU | `silau@polibatam-verify.test` | password Anda + kode TOTP |
| Admin Track | akun Admin Track Anda | password Anda + kode TOTP |
| Semua peserta uji di bawah | `…@contoh.test` | `UjiRefund#2026` (akun uji lokal) |

### Data uji yang sudah ada

Periode pendaftaran berjalan: **Periode Ganjil 2027** (dibuka, 1 Nov 2026 – 31 Jan 2027).

| Untuk | Akun | No. pendaftaran | Keadaan | Tagihan |
|---|---|---|---|---|
| P09 (a) | `p09.a@contoh.test` | PV-2026-000069 | NPD Terbit, peminatan **UJP9A** | TG-2026-000014 formulir Lunas; TG-2026-000015 semester 1 Belum Bayar |
| P09 (b) | `p09.b@contoh.test` | PV-2026-000070 | Masuk Kuota, UJP9A | TG-2026-000016 Menunggu Verifikasi |
| P09 (c) | `p09.c@contoh.test` | PV-2026-000071 | Diajukan, UJP9A | TG-2026-000017 Belum Bayar |
| P09 (d) | `p09.d@contoh.test` | PV-2026-000072 | Masuk Kuota, peminatan **UJP9B** | TG-2026-000018 Menunggu Verifikasi |
| P10 naik | `p10.naik@contoh.test` | PV-2026-000073 | Aktif Semester 1/2 (UJMAN) | semester 1 Lunas |
| P10 selesai | `p10.selesai@contoh.test` | PV-2026-000074 | Aktif Semester 1/1 (UJM1S) | semester 1 Lunas |
| P10 tertahan | `p10.tertahan@contoh.test` | PV-2026-000075 | Belum Aktif Semester 1 | TG-2026-000024 semester 1 **Menunggu Verifikasi** (bukti sudah diunggah) |
| P10 dilewati | `p10.lewat@contoh.test` | PV-2026-000076 | Belum Aktif Semester 1 | TG-2026-000026 milik periode tujuan (*simulasi*, lihat catatan) |
| P11 | `p11.draf@contoh.test` | PV-2026-000077 | **Draf** belum diajukan | — |
| P12 | `p12.kedaluwarsa@contoh.test` | PV-2026-000078 | Masuk Kuota **4 hari lalu** (*simulasi*) | TG-2026-000027 Belum Bayar |
| P12 | `p12.pengingat@contoh.test` | PV-2026-000079 | Diajukan | TG-2026-000028 Belum Bayar, jatuh tempo **17-12-2026** (H-7 dari 10-12) |
| PM berkas | `pm.berkas1`–`pm.berkas4@contoh.test` | PV-2026-000080 – 000083 | Diajukan (KTP JPG, Ijazah & SKHU PDF) | Belum Bayar |
| PM bayar | `pm.bayar1`–`pm.bayar3@contoh.test` | PV-2026-000084 – 000086 | Masuk Kuota | TG-2026-000033 – 000035 Menunggu Verifikasi (**Siap diputuskan**) |
| PM gerbang | `pm.bayar4@contoh.test` | PV-2026-000087 | Diajukan | TG-2026-000036 Menunggu Verifikasi (**Menunggu berkas**) |
| PN retensi | `refund.a@contoh.test` | PV-2026-000054 | Dibatalkan, `updated_at` = 6 tahun lalu (*simulasi*) | — |

Periode akademik tujuan rollover: **Semester Genap 2027/2028 (uji)** (16-08-2027 – 31-01-2028).

> **Simulasi.** Tiga keadaan tidak dapat dibentuk lewat alur normal pada tanggal hari ini, sehingga diubah langsung di DB:
> - tagihan `p10.lewat` dipindah ke periode tujuan (peserta "baru mulai di periode itu", T-32);
> - `waktu_masuk_kuota` `p12.kedaluwarsa` dimundurkan 4 hari;
> - `updated_at` PV-2026-000054 dimundurkan 6 tahun.
>
> Semua data lain dibuat lewat proses aplikasi asli (audit log lengkap).

---

## 2. P09 — Refund & pembatalan peminatan (`P09.md`)

| TC | Login | Langkah | Yang dicek |
|---|---|---|---|
| 01–02 | — | `composer test`, `composer lint` | Semua lulus (sudah dijalankan 10-12: 589 lulus + 1 dilewati, lint bersih) |
| 03 | Super Admin | Menu **Evaluasi Kuota** → pilih *Periode Ganjil 2027* | Baris UJP9A & UJP9B; alert "Periode masih berjalan" |
| 04 | Super Admin | Baris **UJP9A** → **Batalkan peminatan** → dasar *Kesepakatan terbaru*, alasan **kosong** → Konfirmasi | Dasar "Kuota minimum" nonaktif; ditolak "Alasan wajib diisi" |
| 05 | Super Admin | Lihat panel **Dampak** | 3 pendaftar terdampak; refund 2; total = nominal **dasar** tagihan yang sudah dibayar (a) + (b) |
| 06 | Super Admin | Isi alasan, mis. "Uji P09 — kesepakatan terbaru" → **Konfirmasi pembatalan** | Flash "… dibatalkan. 2 refund dibuat"; UJP9A Dibatalkan; (a)(b)(c) Dibatalkan; TG-000015/16/17 Dibatalkan, TG-000014 tetap Lunas; UJP9A hilang dari katalog |
| 07 | p09.a / p09.b / p09.c | Lonceng notifikasi + Mailpit | (a)(b) "Peminatan dibatalkan — refund disiapkan"; (c) tanpa refund |
| 08–09 | — | SQL bantu di `P09.md` (akun `pv_dba`, di HeidiSQL/mysql) | 1 baris audit `batal_peminatan`; `refunds.nominal` = jumlah `nominal_dasar` |
| 10 | p09.a | Dashboard → menu **Refund** | Alert "Refund RF-… · Menunggu Data Rekening"; tombol **Lengkapi** |
| 11 | p09.a | Lengkapi → nomor rekening `7123A456` / kosong | Ditolak per isian |
| 12 | p09.a | Bank `BSI`, nomor `7123 4567 89`, pemilik `Peserta P09 A` → **Simpan rekening** | Status Diproses; `••••6789` |
| 13 | Admin Keuangan | Menu **Refund** | Tab + jumlah; aksi **Proses** |
| 14 | Admin Keuangan | Refund (a) → **Buka rekening lengkap**, lalu muat ulang | Nomor utuh sekali, lalu tersamar; cek SQL TC-P09-14 dengan nomor `7123456789` → 0 baris |
| 15 | Admin SILAU / Track | Buka `/admin/refund` | 403 |
| 16 | Admin Keuangan | Refund (a) → pilih berkas bukti (JPG/PDF apa saja) → **Tandai Selesai** | Selesai; p09.a dapat notifikasi "Refund selesai" |
| 17 | p09.b lalu Admin Keuangan | p09.b isi rekening (seperti TC-12). Admin buka refund (b), klik **Tidak ditemukan** tanpa alasan | Rincian "Perlu dicocokkan"; Tandai Selesai nonaktif; tanpa alasan ditolak |
| 18 | Admin Keuangan | Refund (b) → **Ditemukan** | Rincian Disertakan; Tandai Selesai aktif (boleh diselesaikan) |
| 19 | Super Admin → p09.d → Admin Keuangan | Batalkan **UJP9B** (seperti TC-06). p09.d isi rekening. Admin: refund (d) → **Tidak ditemukan** + alasan "Mutasi tidak ditemukan" | Refund **Ditolak** otomatis (Rp0); p09.d dapat "Refund ditolak" dengan alasan |
| 20 | Admin Track / Keuangan / SILAU | Buka `/admin/evaluasi-kuota` | 403 |
| 21 | — | SQL "Rincian ganda" di `P09.md` (pv_dba) | `ERROR 1062` |

---

## 3. P12 — Notifikasi, audit, pengaturan & dasbor (`P12.md`)

| TC | Login | Langkah | Yang dicek |
|---|---|---|---|
| 03 | tiap role admin | **Dashboard** | SILAU 5 kartu + grafik batang + aktivitas; Keuangan 4 kartu + tabel 7 hari; Super Admin 3 peringatan + akun per role; Admin Track ringkasan kuota. Tanpa label STUB |
| 04 | admin mana saja | Lonceng → **Notifikasi** → **Tandai semua dibaca** | Daftar notifikasi, klik membuka halaman terkait |
| 05 | Super Admin | **Audit Log** → filter aktivitas `batal_peminatan` (dari P09), tanggal hari ini → **Lihat** | Detail sebelum/sesudah, IP, hash; tanpa tombol ubah/hapus/ekspor |
| 06 | Super Admin | **Pengaturan Sistem** → "Batas pelunasan tagihan formulir" 7 → **3** → Simpan. Terminal: `php artisan pendaftaran:batalkan-kedaluwarsa`. Lalu **kembalikan ke 7** | PV-2026-000078 (`p12.kedaluwarsa`) → Dibatalkan; audit `ubah_pengaturan`. Ikut batal juga (data lama, Masuk Kuota > 3 hari tanpa bukti): PV-2026-000045 dan PV-2026-000047 |
| 07 | Super Admin | Format NPD tanpa `{URUT4}`; angka di luar rentang | Ditolak per isian |
| 08 | Super Admin, lalu SILAU | **Kriteria Checklist** → tab KTP → tambah "Foto wajah jelas (uji)", ubah teksnya, **Nonaktifkan**. SILAU buka verifikasi PV-2026-000080 | Kriteria nonaktif tidak muncul di checklist |
| 09 | — | Terminal: `php artisan tagihan:kirim-pengingat` **dua kali** | p12.pengingat dapat **satu** pengingat "jatuh tempo 7 hari lagi" (lonceng + Mailpit). Bila diuji **selain 10-12-2026**, jalankan dulu SQL TC-P12-09 di `P12.md` dengan kode `TG-2026-000028` |
| 10 | p11.draf | Laragon → **Stop Mailpit**; ajukan formulir lain atau picu notifikasi (mis. P12-09 dengan tagihan lain); **Start Mailpit** | Notifikasi lonceng tetap ada; email masuk setelah Mailpit hidup (worker mencoba ulang) |
| 11 | SILAU / Keuangan / Track | Buka `/admin/audit-log`, `/admin/pengaturan`, `/admin/kriteria-checklist` | 403 |
| 12 | — | Buka URL yang tidak ada (`/tidak-ada`), atau akses admin sebagai peserta | Halaman 404/403 sesuai desain, tanpa detail teknis |

---

## 4. PM — Aplikasi mobile (`PM.md`)

Jalankan backend (bagian 1), lalu di `c:\laragon\www\polibatam_verify_mobile`:

```powershell
flutter pub get
flutter run                     # emulator Android (alamat bawaan 10.0.2.2:8000)
# HP fisik (satu Wi-Fi dengan laptop):
flutter run --dart-define=API_BASE_URL=http://<IP-laptop>:8000/api/v1
# Browser Edge (penampil PDF bisa tidak tampil di web; gambar tetap tampil):
flutter run -d edge --dart-define=API_BASE_URL=http://localhost:8000/api/v1
```

| TC | Langkah | Data | Yang dicek |
|---|---|---|---|
| 01–02 | `flutter analyze`, `flutter test`; uji integrasi | — | Sudah dijalankan 10-12: bersih, 17 + 3 lulus |
| 03 | Login `silau@…` + password → kode TOTP | — | Masuk ke dasbor SILAU |
| 04 | Login `superadmin@…` atau `p09.a@contoh.test` | — | "Aplikasi mobile hanya untuk Admin SILAU & Admin Keuangan" |
| 05 | Dasbor SILAU | — | Angka berkas menunggu = antrean web **Verifikasi Berkas** |
| 06 | Tab Pendaftaran: cari "Mobile Berkas", filter, tarik untuk memuat ulang | PV-2026-000080 – 000083 | Daftar tersaring |
| 07 | Buka **Peserta Mobile Berkas 1** → ketuk KTP, lalu Ijazah | PV-2026-000080 | Gambar KTP & PDF ijazah asli tampil; tanpa tombol Unduh |
| 08 | Pada penampil tekan **Valid** | — | Checklist muncul; "Tandai Valid" nonaktif sampai semua dicentang |
| 09 | Dokumen lain → **Tolak** tanpa pilihan → lalu pilih kriteria | — | Galat lalu tersimpan |
| 10 | Putuskan semua dokumen → **Selesaikan verifikasi** | PV-2026-000080 | Ada Ditolak → Perlu Revisi; semua Valid → Masuk Kuota |
| 11 | Buka **Peserta Mobile Berkas 2** di web (SILAU) & di HP; putuskan satu dokumen di web dulu, lalu di HP | PV-2026-000081 | HP menampilkan layar konflik (409) lalu memuat ulang |
| 12 | Dasbor → **Fast Verify**: geser kanan (checklist) / kiri (tolak) | PV-2026-000082, 000083 | Satu kartu = satu dokumen; ringkasan + Selesaikan per pendaftar; tanpa Urungkan |
| 13 | Logout → login `keuangan@…` → Pendaftaran → tagihan "Siap diputuskan" → buka bukti | TG-2026-000033 | Bukti JPG tampil; data pengiriman; kecocokan nominal |
| 14 | Buka tagihan "Menunggu berkas" | TG-2026-000036 (`pm.bayar4`) | Pesan gerbang ganda; **Tandai Lunas** nonaktif |
| 15 | Tagihan lain → **Tolak** → alasan baku → **Konfirmasi** | TG-2026-000034 | Ditolak; peserta dapat notifikasi |
| 16 | Dasbor Keuangan → **Fast Verify Pembayaran** → geser kanan → dialog konfirmasi → Konfirmasi | TG-2026-000033, 000035 | Hanya tagihan lolos gerbang; Lunas → NPD terbit |
| 17 | Saat aplikasi terbuka sebagai `keuangan@`, Super Admin (web) **nonaktifkan** akun Keuangan di **Kelola User**; di HP tarik-segarkan. **Aktifkan lagi** sesudahnya | — | Aplikasi kembali ke layar Masuk (401) |
| 18 | Matikan `php artisan serve`, tarik-segarkan | — | Layar Tanpa Koneksi; "Coba lagi" setelah server hidup |
| 19 | Profil → Logout; buka ulang aplikasi | — | Layar Masuk |
| 20 | Build APK rilis | — | **Ditunda** sampai ada domain staging |

---

## 5. P10 bagian A — Periode & rollover (`P10.md`)

| TC | Login | Langkah | Yang dicek |
|---|---|---|---|
| 01–03 | — | tes, uji kinerja, lint | Tes & lint sudah lulus 10-12. TC-02 opsional: `$env:PV_UJI_KINERJA='1'; php artisan test tests/Feature/P10/KinerjaRolloverTest.php` |
| 04 | Super Admin | Menu **Periode** → tambah: nama `Periode Uji Maret 2027`, mulai `01-03-2027`, selesai `30-04-2027` → Simpan | Status **Dijadwalkan**; audit `simpan_periode_pendaftaran` |
| 05 | Super Admin | Tambah: mulai `15-01-2027`, selesai `15-03-2027`. Lalu mulai `10-05-2027`, selesai `01-05-2027` | "Tumpang-tindih dengan periode …"; "Tanggal selesai harus setelah tanggal mulai." |
| 08 | Super Admin | Tab **Periode akademik** → tambah `Semester Ganjil 2028/2029 (uji)`, mulai `14-02-2028`, selesai `31-07-2028`. Lalu coba mulai `15-01-2028`, selesai `01-03-2028` | Jatuh tempo otomatis **07-02-2028**; percobaan kedua ditolak tumpang-tindih |
| 09 | Super Admin | Menu **Rollover** → pilih **Semester Genap 2027/2028 (uji)** | Pratinjau: **Naik** = Peserta P10 Naik; **Selesai** = Peserta P10 Selesai; **Tertahan** = Peserta P10 Tertahan + peserta Belum Aktif lain; **Dilewati** = Peserta P10 Dilewati |
| 10 | Super Admin | Lihat kelompok **Dilewati** | Peserta P10 Dilewati (tagihan milik periode tujuan) |
| 11 | Super Admin | **Konfirmasi rollover** tanpa centang | Ditolak "Centang konfirmasi …" |
| 12 | Super Admin | Centang → **Konfirmasi rollover** (worker berjalan) | Flash "sedang diproses" → notifikasi ringkasan. Cek SQL "Lihat keadaan peserta" di `P10.md`: p10.naik **Belum Aktif Semester 2** + tagihan semester 2 (periode Genap, jatuh tempo 09-08-2027); p10.selesai **Selesai Masa Program**; p10.tertahan **Tertahan**; p10.lewat tidak berubah |
| 13 | Super Admin | Muat ulang Rollover; SQL audit di `P10.md` | Tahap selesai + ringkasan; satu baris audit `rollover` |
| 14 | Super Admin | Tombol Back browser → kirim konfirmasi lagi | "… sudah dijalankan; eksekusi ulang ditolak." |
| 15 | Admin Keuangan | **Verifikasi Pembayaran** → TG-2026-000024 (`p10.tertahan`) → **Tandai Lunas** | Peserta kembali **Aktif Semester 1** |
| 17 | SILAU / Keuangan / Track | Buka `/admin/periode-pendaftaran`, `/admin/rollover` | 403 |
| 18 | — | Dicakup tes otomatis (atomik) | Lulus di `composer test` |
| 16 | Super Admin | **Terakhir di P10 A.** Tab Periode akademik → tambah `Periode Pendek (uji)`, mulai **10 hari dari hari ini**, selesai `10-02-2027`. Terminal: `php artisan rollover:peringatan` | Super Admin dapat "Rollover … belum dijalankan" |

TC-P10-06 dan 07 dikerjakan di **bagian B** (setelah P11).

---

## 6. P11 — Data pendaftaran, ekspor & arsip (`P11.md`)

| TC | Login | Langkah | Yang dicek |
|---|---|---|---|
| 03 | Admin Keuangan | **Data Pendaftaran** → periode Ganjil 2027 | Daftar + "N draf tidak ditampilkan"; PV-2026-000077 (Draf) tidak tampil; tanpa tombol ekspor/centang |
| 04 | Admin SILAU | Filter status/track/peminatan/tanggal; cari `Mobile Berkas`, `PV-2026-000080`, dan NIK `2171020800000334` | Hasil sesuai; NIK tampil tersamar `2171 •••• •••• 0334` |
| 05 | Admin SILAU | Klik judul kolom | Urut ↑/↓ |
| 06 | Admin SILAU | **Lihat detail** PV-2026-000080 → **Lihat** KTP | Detail + dokumen terbuka di tab baru; tanpa tombol verifikasi |
| 07 | Admin SILAU | Buka `/admin/data-pendaftaran/PV-2026-000077` | 404 |
| 08 | Admin Keuangan | DevTools/Postman `POST /admin/data-pendaftaran/ekspor` | 403 |
| 09 | Admin SILAU | **Ekspor Excel**, lalu **Ekspor PDF** | Terunduh; tanpa Draf; NIK tersamar; audit `ekspor_data_pendaftaran` |
| 10 | Admin SILAU | Centang 2 baris → **Ekspor** | Hanya 2 baris |
| 11 | Admin SILAU | Salin tautan unduhan; mundurkan waktu file di `storage\app\ekspor\…` lewat PowerShell `(Get-Item <file>).LastWriteTime = (Get-Date).AddDays(-2)`, lalu `php artisan ekspor:bersihkan` dan buka tautan lagi | File terhapus; halaman **410** |
| 12 | Super Admin | **Penutupan periode — permanen.** Jalankan SQL di bawah (pv_dba), lalu `php artisan periode:tutup` (worker berjalan) | **Arsip Periode**: satu arsip Tersedia (baris, ukuran, SHA-256). Draf PV-2026-000077 → Dibatalkan |
| 13 | — | `php artisan periode:tutup` lagi | Tetap satu arsip |
| 14 | — | SQL "Coba timpa/hapus arsip" di `P11.md` sebagai `pv_app` | `ERROR 1644` / `DELETE command denied` |
| 15 | Super Admin | **Unduh** arsip | Terunduh; audit `unduh_arsip` |
| 16 | Super Admin | Salin file arsip ke tempat aman; timpa file di `storage/app/arsip/periode-…/…xlsx` dengan file lain → **Unduh**. **Kembalikan file asli** | Ditolak "tidak dapat diverifikasi"; peringatan ke Super Admin |
| 17 | Admin Keuangan / Track | Buka `/admin/arsip-periode` | 403 |
| 18 | Admin SILAU | Cari `PV-2026-000077` di Data Pendaftaran | Tidak tampil |

SQL TC-P11-12 (ganti dari versi di `P11.md`, agar periode baru di bagian B tidak dianggap tumpang-tindih): tutup per **kemarin 23.59.59 WIB**.

```sql
UPDATE periode_pendaftarans
SET tanggal_selesai = CONVERT_TZ(CONCAT(DATE(CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+07:00')), ' 00:00:00'), '+07:00', '+00:00') - INTERVAL 1 SECOND
WHERE nama = 'Periode Ganjil 2027' AND status = 'dibuka';
```

---

## 7. P10 bagian B — Membuka periode baru (`P10.md`)

| TC | Login | Langkah | Yang dicek |
|---|---|---|---|
| 06 | Super Admin | **Periode** → ubah `Periode Uji Maret 2027`: tanggal mulai = **hari ini** → Simpan | Langsung **Dibuka**; katalog & pilih peminatan memakai periode ini |
| 07 | Super Admin | **Ubah** periode yang Dibuka; lihat juga Periode Ganjil 2027 | Tanggal mulai terkunci (hanya nama & selesai); periode Ditutup tanpa tombol Ubah |

---

## 8. PN — Gerbang NFR (`PN.md`)

| TC | Langkah | Yang dicek |
|---|---|---|
| 01–02 | `composer test`, `composer lint` | Sudah lulus 10-12 |
| 03 | `php artisan schedule:list` | 10 jadwal |
| 04 | Buat `ekspor:bersihkan` gagal tanpa mematikan MySQL (cache & antrean memakai MySQL): PowerShell di `storage\app`: `Rename-Item ekspor ekspor.bak; New-Item ekspor -ItemType File`. Jalankan `php artisan schedule:test --name=ekspor:bersihkan` **3×**. Kembalikan: `Remove-Item ekspor; Rename-Item ekspor.bak ekspor`, lalu jalankan sekali lagi | Gagal 1–2: log `ERROR … gagal (1x/2x berturut-turut)` dan job ulang tertunda 5 menit; gagal ke-3: `CRITICAL … gagal 3x` + email "Proses terjadwal gagal" ke `alert-teknis@…` di Mailpit; setelah sukses penghitung kembali 0 |
| 05 | `php artisan retensi:anonimkan`, lalu jalankan lagi | "1 pendaftaran dianonimkan" (PV-2026-000054: nama `[dianonimkan]`, NIK/HP/alamat kosong, folder berkas terhapus, audit `anonimkan_retensi`); kedua kali "0" |
| 06 | `$env:APP_ENV='production'; php artisan tinker --execute="echo url('/');"`; lalu `Remove-Item Env:APP_ENV` | URL `https://…` |
| 08 | `php artisan test tests/Feature/PN/KeamananUasTest.php` | 9 lulus |
| 10 | Newman | Butuh `npx newman` (unduh paket) + token uji; opsional |
| 07, 09, 11, 12, 13 | SSL Labs, k6, backup-restore, cakupan, SPF/DKIM | **Ditunda: butuh staging** |

---

## 9. Setelah uji

- Isi kolom "Hasil" di `P09.md`–`P12.md`, `PM.md`, `PN.md`.
- Paket yang semua TC-nya lulus: beri tahu Claude ("P09 disetujui") agar status di `doc/registry/progres.md` diperbarui.
- TC gagal: kirim nomor TC + screenshot/pesan galat.

### Membuat ulang data uji

Pembatalan peminatan, rollover, dan penutupan periode **tidak dapat diurungkan**. Untuk mengulang, buat data baru (perlu periode pendaftaran yang **dibuka**):

```powershell
$env:UJI_PASS='UjiRefund#2026'
php doc/uji/skrip/siapkan_p09.php     # P09: ganti dulu kode UJP9A/UJP9B dan email p09.* di skrip bila sudah dipakai
php doc/uji/skrip/siapkan_semua.php   # P10–PN: akun yang sudah ada dilewati; hapus/ganti email bila ingin data baru
Remove-Item Env:UJI_PASS
```

Kedua skrip memakai Action aplikasi (audit log lengkap) dan hanya untuk **DB lokal**.
