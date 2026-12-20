# Use Case (Ringkas) — Polibatam Verify

Ringkasan dari `doc/use-case.md`. Sebanyak **34 use case aktif digabung menjadi 13** berdasarkan fitur yang saling terhubung. Kolom "Asal" menunjukkan use case lama yang tercakup. UC-31 (Daftar Tunggu) tetap dihapus (K-42).

## 1. Aktor

| Aktor | Peran |
|---|---|
| Pengunjung | Melihat katalog dan mendaftar akun |
| Peserta (Calon Peserta / Peserta Didik) | Mengajukan pendaftaran, membayar tagihan, mengisi rekening refund |
| Admin SILAU | Memverifikasi berkas (web + mobile), mengekspor data, mengunduh arsip |
| Admin Keuangan | Memverifikasi pembayaran (web + mobile), memproses refund, rekap, rekening institusi |
| Admin Track | Mengelola track, peminatan, tarif, kuota |
| Super Admin | Periode, *rollover*, pembatalan peminatan, akun, audit, CMS; dapat menjalankan tugas admin lain |
| Penjadwal Sistem | Proses otomatis terjadwal |
| Layanan Email | Pengiriman notifikasi (eksternal) |

Semua admin wajib login dengan 2FA.

## 2. Daftar Use Case

| ID | Use Case | Aktor | Asal |
|---|---|---|---|
| UC-01 | Melihat katalog & registrasi akun | Pengunjung | UC-01, UC-02 |
| UC-02 | Login (2FA admin) & reset password | Semua pengguna | UC-03, UC-04 |
| UC-03 | Mengajukan pendaftaran (formulir, berkas, revisi, pantau status) | Peserta | UC-05–UC-08 |
| UC-04 | Membayar tagihan (lihat tagihan, unggah bukti) | Peserta | UC-09, UC-10 |
| UC-05 | Memverifikasi berkas | Admin SILAU | UC-12 |
| UC-06 | Memverifikasi pembayaran & menerbitkan NPD | Admin Keuangan (koreksi: Super Admin) | UC-13, UC-24, UC-32 |
| UC-07 | Refund (isi rekening, proses transfer) | Peserta, Admin Keuangan | UC-11, UC-14 |
| UC-08 | Mengelola data master (track, peminatan, tarif, kuota, rekening institusi) | Admin Track, Admin Keuangan, Super Admin | UC-16–UC-19, UC-35 |
| UC-09 | Mengelola periode & membatalkan peminatan | Super Admin | UC-20, UC-22 |
| UC-10 | Menjalankan *rollover* semester & jatuh tempo | Super Admin | UC-21, UC-23 |
| UC-11 | Laporan, data pendaftaran & arsip periode | Semua admin (ekspor & arsip: SILAU, Super Admin) | UC-15, UC-33, UC-34 |
| UC-12 | Administrasi sistem (akun & role, audit log, konten *landing page*) | Super Admin | UC-25–UC-27 |
| UC-13 | Proses otomatis (batal kedaluwarsa, tutup periode + arsip, pengingat) | Penjadwal Sistem | UC-28–UC-30 |

## 3. Diagram

```plantuml
@startuml
left to right direction
skinparam packageStyle rectangle

actor "Pengunjung" as PG
actor "Peserta" as PS
actor "Admin SILAU" as AS
actor "Admin Keuangan" as AK
actor "Admin Track" as AT
actor "Super Admin" as SA
actor "Penjadwal Sistem" as JS
actor "Layanan Email" as EM

rectangle "Polibatam Verify" {
  usecase "UC-01 Katalog & registrasi" as U1
  usecase "UC-02 Login & reset password" as U2
  usecase "Verifikasi 2FA" as V2
  usecase "UC-03 Mengajukan pendaftaran" as U3
  usecase "UC-04 Membayar tagihan" as U4
  usecase "UC-05 Verifikasi berkas" as U5
  usecase "UC-06 Verifikasi pembayaran & NPD" as U6
  usecase "UC-07 Refund" as U7
  usecase "UC-08 Data master" as U8
  usecase "UC-09 Periode & pembatalan peminatan" as U9
  usecase "UC-10 Rollover semester" as U10
  usecase "UC-11 Laporan, data & arsip" as U11
  usecase "UC-12 Administrasi sistem" as U12
  usecase "UC-13 Proses otomatis" as U13
}

PG --> U1
PS --> U2
PS --> U3
PS --> U4
PS --> U7
AS --> U2
AS --> U5
AS --> U11
AK --> U2
AK --> U6
AK --> U7
AK --> U8
AK --> U11
AT --> U2
AT --> U8
SA --> U2
SA --> U6
SA --> U8
SA --> U9
SA --> U10
SA --> U11
SA --> U12
JS --> U13

V2 ..> U2 : <<extend>>
U9 ..> U7 : <<include>>
U13 --> EM
@enduml
```

## 4. Skenario Ringkas

Setiap skenario memuat alur utama dan pengecualian terpenting saja. Rincian lengkap ada di `doc/use-case.md`.

### UC-01 — Melihat Katalog & Registrasi Akun
- **Alur:** Pengunjung melihat peminatan aktif pada periode yang dibuka (durasi, tarif formulir, tarif semester; tanpa info kuota). Untuk mendaftar, pengunjung mengisi nama, email, password, menyetujui kebijakan privasi, lalu memverifikasi email lewat tautan.
- **Pengecualian:** tidak ada periode dibuka → tombol daftar nonaktif; email sudah terdaftar → ditolak.

### UC-02 — Login (2FA Admin) & Reset Password
- **Alur:** Pengguna memasukkan email dan password. Admin **wajib** memasukkan kode TOTP. Sistem menerbitkan sesi (web) atau token 12 jam (mobile). Lupa password → tautan reset 60 menit sekali pakai; semua sesi/token lama dicabut.
- **Pengecualian:** 5 kali gagal → akun dikunci 15 menit; akun nonaktif ditolak; peran selain Admin SILAU/Keuangan di mobile → 403.

### UC-03 — Mengajukan Pendaftaran
- **Alur:** Peserta memilih peminatan, mengisi formulir, dan menyimpan Draf (nomor `PV-{TAHUN}-{6 digit}` terbit saat simpan pertama). Peserta mengunggah 3 berkas wajib + 1 opsional (PDF/JPG/PNG ≤ 2 MB), lalu mengajukan. Status menjadi **Diajukan** dan tagihan formulir terbit (nominal + kode unik). Bila berkas ditolak, peserta mengunggah ulang dokumen yang ditolak saja, lalu status kembali Diajukan. Dasbor menampilkan *progress tracker*, notifikasi, dan kartu pendaftar PDF.
- **Pengecualian:** data/berkas wajib belum lengkap → pengajuan ditolak; sudah ada pendaftaran aktif di periode yang sama → ditolak; periode ditutup saat masih Draf → Draf dibatalkan otomatis.

### UC-04 — Membayar Tagihan
- **Alur:** Peserta melihat tagihannya (formulir / semester N), mentransfer sesuai nominal total, lalu mengunggah bukti beserta data pengiriman. Status tagihan menjadi **Menunggu Verifikasi**.
- **Pengecualian:** bukti yang sama (*hash* file) pernah dipakai → ditolak; nominal berbeda → hanya peringatan; tagihan milik akun lain → 403.

### UC-05 — Memverifikasi Berkas
- **Alur:** Admin SILAU membuka antrean (tanpa Draf), memeriksa setiap dokumen dengan *checklist*, dan memutuskan Valid/Ditolak (alasan wajib bila ditolak), lalu menyelesaikan verifikasi. Semua dokumen wajib Valid → **Masuk Kuota**; ada yang Ditolak → **Perlu Revisi**. Di mobile tersedia *Fast Verify* (geser kartu).
- **Pengecualian:** data sudah diputuskan admin lain → 409 dan data dimuat ulang; tidak ada verifikasi massal.

### UC-06 — Memverifikasi Pembayaran & Menerbitkan NPD
- **Alur:** Admin Keuangan mencocokkan bukti dengan mutasi rekening, lalu menandai **Lunas** atau **Ditolak** (alasan wajib). Tagihan formulir Lunas → dalam satu transaksi: NPD terbit, data Peserta Didik dibuat (Belum Aktif Semester 1), tagihan Semester 1 terbit. Tagihan semester N Lunas → peserta **Aktif Semester N**. Super Admin dapat mengoreksi status Lunas dengan alasan.
- **Pengecualian:** tagihan formulir tetapi pendaftaran belum Masuk Kuota → ditolak (gerbang ganda); konflik → 409.

### UC-07 — Refund
- **Alur:** Refund muncul dari pembatalan peminatan (UC-09). Peserta mengisi rekening tujuan (disimpan terenkripsi) → status **Diproses**. Admin Keuangan mencocokkan rincian dengan mutasi, mentransfer, lalu mengunggah bukti transfer → **Selesai**.
- **Pengecualian:** rincian tidak ditemukan di mutasi → dikecualikan; semua rincian dikecualikan → refund **Ditolak**.

### UC-08 — Mengelola Data Master
- **Alur:** Admin Track mengelola track, peminatan (kode unik, durasi ≥ 1), tarif berversi (versi baru tidak mengubah tagihan yang sudah terbit), dan kuota minimum per periode, serta memantau keterisian kuota. Admin Keuangan mengelola rekening institusi (satu rekening aktif per jenis tagihan).
- **Pengecualian:** data yang sudah dipakai hanya bisa dinonaktifkan, tidak dihapus; kuota minimum pada periode berjalan hanya bisa diubah Super Admin dengan alasan.

### UC-09 — Mengelola Periode & Membatalkan Peminatan
- **Alur:** Super Admin membuat periode pendaftaran (tanpa tumpang-tindih) dan periode akademik. Setelah periode ditutup, Super Admin mengevaluasi kuota minimum (NPD Terbit vs kuota minimum) dan dapat membatalkan peminatan. Pendaftaran, Peserta Didik, dan tagihan terbuka terkait dibatalkan; refund dibuat untuk yang sudah membayar (**include UC-07**).
- **Pengecualian:** dasar "kuota minimum" untuk peminatan yang memenuhi kuota → ditolak.

### UC-10 — Menjalankan Rollover Semester & Jatuh Tempo
- **Alur:** Super Admin melihat pratinjau lalu menjalankan *rollover* sekali per periode akademik dalam satu transaksi: lunas & N < D → naik ke semester N+1 + tagihan baru; lunas & N = D → Selesai Masa Program; belum lunas → **Tertahan**. Tagihan tanpa jatuh tempo (terbit setelah H-7) ditetapkan manual.
- **Pengecualian:** *rollover* ulang → ditolak; gagal → seluruh perubahan di-*rollback*.

### UC-11 — Laporan, Data Pendaftaran & Arsip Periode
- **Alur:** Admin melihat data pendaftaran (tanpa Draf, NIK tersamar) dengan filter. Admin SILAU & Super Admin dapat mengekspor Excel/PDF (berlaku 24 jam) dan mengunduh arsip periode (SHA-256 diperiksa ulang sebelum dikirim). Admin Keuangan melihat rekap keuangan dan mengekspornya.
- **Pengecualian:** peran lain mencoba ekspor/arsip → 403; *checksum* arsip tidak cocok → unduhan dibatalkan dan Super Admin diberi peringatan.

### UC-12 — Administrasi Sistem
- **Alur:** Super Admin membuat akun admin (wajib mengaktifkan 2FA), mengubah peran atau menonaktifkan akun (sesi/token dicabut), menelusuri *audit log* (baca saja), dan mengelola konten *landing page*.
- **Pengecualian:** menonaktifkan Super Admin terakhir → ditolak.

### UC-13 — Proses Otomatis
- **Alur:** Setiap jam: batalkan pendaftaran Masuk Kuota yang > 7 hari belum melunasi formulir, dan hapus file ekspor > 24 jam. Setiap 15 menit: buka/tutup periode; saat ditutup, Draf → Dibatalkan, lalu arsip periode dibuat (job). Harian: pengingat tagihan H-7/H-1, peringatan *rollover* (H-14), dan peringatan tagihan tanpa jatuh tempo.
- **Pengecualian:** proses gagal → diulang otomatis; gagal 3 kali berturut-turut → *alert* ke tim teknis.
