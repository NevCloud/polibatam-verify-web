# Sequence Diagram (Ringkas) — Polibatam Verify

Ringkasan dari `doc/sequence-diagram.md`. **34 diagram aktif digabung menjadi 9.** Partisipan diringkas menjadi lapisan: Aktor → Antarmuka (Web/Mobile) → Controller → Action (aturan bisnis) → MySQL, ditambah `Notifier`/Email bila perlu. Langkah atomik ditandai `group Transaksi DB`; notifikasi dikirim setelah transaksi berhasil.

| SD | Alur | Use Case | Asal |
|---|---|---|---|
| SD-01 | Registrasi & login 2FA | UC-01, UC-02 | SD-01–SD-04 |
| SD-02 | Mengajukan pendaftaran | UC-03 | SD-05–SD-08 |
| SD-03 | Verifikasi berkas | UC-05 | SD-12 |
| SD-04 | Pembayaran, verifikasi & NPD | UC-04, UC-06 | SD-09, SD-10, SD-13, SD-24, SD-32 |
| SD-05 | Pembatalan peminatan & refund | UC-07, UC-09 | SD-11, SD-14, SD-22 |
| SD-06 | Rollover semester | UC-10 | SD-21, SD-23 |
| SD-07 | Proses terjadwal (tutup periode, batal kedaluwarsa, pengingat) | UC-13 | SD-28–SD-30 |
| SD-08 | Data pendaftaran, ekspor & arsip | UC-11 | SD-15, SD-33, SD-34 |
| SD-09 | Kelola data master & administrasi (pola CRUD + audit) | UC-08, UC-09, UC-12 | SD-16–SD-20, SD-25–SD-27, SD-35 |

---

## SD-01 — Registrasi & Login 2FA

```plantuml
@startuml
title SD-01 Registrasi dan Login 2FA
autonumber
actor Pengguna as U
boundary "Web / Mobile" as UI
control "AuthController" as C
control "Aksi Akun" as A
database MySQL as DB
participant "Layanan Email" as EM

group Registrasi (pengunjung)
  U -> UI : Isi nama, email, password, setuju privasi
  UI -> C : POST /register
  C -> A : buatAkunPeserta(data)
  A -> DB : INSERT users (role peserta)
  A -> EM : Tautan verifikasi email
  C --> UI : Cek email
end

group Login
  U -> UI : Email + password
  UI -> C : POST /login (web) atau /api/v1/auth/login
  C -> A : periksaKredensial()
  alt salah / akun nonaktif / terkunci
    A --> C : gagal (5x = kunci 15 menit)
    C --> UI : Pesan umum
  else admin
    C --> UI : Minta kode TOTP (challenge_token di mobile)
    U -> UI : Kode TOTP
    UI -> C : POST /two-factor
    C -> A : cekKodeDuaFaktor()
    C --> UI : Sesi web / token Sanctum 12 jam
  else peserta (web)
    C --> UI : Sesi web
  end
end
@enduml
```

## SD-02 — Mengajukan Pendaftaran

```plantuml
@startuml
title SD-02 Mengajukan Pendaftaran
autonumber
actor "Calon Peserta" as P
boundary Web as UI
control "PendaftaranController" as C
control "Aksi Pendaftaran" as A
control "Aksi Tagihan" as T
database MySQL as DB
queue Notifier as N

P -> UI : Pilih peminatan, isi formulir
UI -> C : Simpan Draf
C -> A : simpanDraf(data)
group Transaksi DB
  A -> DB : Nomor PV-TAHUN-6 digit (FOR UPDATE),\nNIK terenkripsi + nik_hash
end
loop setiap berkas
  P -> UI : Unggah file
  UI -> C : POST dokumen
  C -> A : unggahDokumen(file)
  A -> DB : Simpan versi dokumen (cek tipe & ukuran)
end
P -> UI : Ajukan
UI -> C : POST ajukan
C -> A : ajukanFormulir()
alt data / berkas wajib belum lengkap
  C --> UI : 422, bagian kurang ditandai
else lengkap
  group Transaksi DB
    A -> DB : status = Diajukan, kunci peminatan
    A -> T : terbitkanTagihan(formulir)
    T -> DB : Tagihan (snapshot tarif + kode unik)
  end
  A -> N : Instruksi pembayaran
  C --> UI : Status Diajukan
end
note over P, UI : Revisi: bila Perlu Revisi, peserta mengunggah ulang\ndokumen Ditolak saja, lalu status kembali Diajukan.
@enduml
```

## SD-03 — Verifikasi Berkas

```plantuml
@startuml
title SD-03 Verifikasi Berkas
autonumber
actor "Admin SILAU" as A
boundary "Web / Mobile" as UI
control "VerifikasiBerkasController" as C
control "Aksi Pendaftaran" as V
database MySQL as DB
queue Notifier as N

A -> UI : Buka antrean
UI -> C : GET /api/v1/verifikasi-berkas
C -> DB : Pendaftaran Diajukan (tanpa Draf)
C --> UI : Antrean
loop setiap dokumen
  A -> UI : Checklist + Valid / Ditolak (+ alasan)
  UI -> C : PUT .../dokumen/{dok_id} {versi}
  C -> V : putuskan(dokumen, keputusan, versi)
  alt versi berubah (admin lain sudah memutuskan)
    C --> UI : 409, muat ulang
  else
    V -> DB : Simpan keputusan + audit log
  end
end
A -> UI : Selesaikan
UI -> C : POST .../selesai {versi}
C -> V : selesaikan(pendaftaran)
group Transaksi DB
  alt ada dokumen Ditolak
    V -> DB : status = Perlu Revisi
  else semua wajib Valid
    V -> DB : status = Masuk Kuota
  end
end
V -> N : Status baru ke pendaftar
C --> UI : Hasil keputusan
@enduml
```

## SD-04 — Pembayaran, Verifikasi & NPD

```plantuml
@startuml
title SD-04 Pembayaran, Verifikasi dan NPD
autonumber
actor Peserta as P
actor "Admin Keuangan" as K
boundary "Web / Mobile" as UI
control "Controller Tagihan / Verifikasi" as C
control "Aksi Tagihan" as T
database MySQL as DB
queue Notifier as N

P -> UI : Unggah bukti + data pengiriman
UI -> C : POST bukti
C -> T : unggahBukti(tagihan, file)
alt hash bukti sudah pernah dipakai
  C --> UI : Ditolak
else
  T -> DB : Simpan bukti, status = Menunggu Verifikasi
end

K -> UI : Pilih tagihan dari antrean
K -> UI : Lunas / Tolak (+ alasan)
UI -> C : POST /api/v1/verifikasi-pembayaran/{kode}/lunas {versi}
C -> T : verifikasiPembayaran(tagihan, versi)
alt versi berubah
  C --> UI : 409
else formulir, pendaftaran belum Masuk Kuota
  C --> UI : Ditolak (gerbang ganda)
else formulir
  group Transaksi DB
    T -> DB : Tagihan = Lunas
    T -> DB : NPD (penghitung FOR UPDATE), Peserta Didik,\npendaftaran = NPD Terbit
    T -> DB : Tagihan Semester 1
  end
else semester N
  T -> DB : Tagihan = Lunas, peserta = Aktif Semester N
end
T -> N : Notifikasi ke pemilik tagihan
note over K, C : Super Admin dapat mengoreksi status Lunas\ndengan alasan wajib (tercatat di audit log).
@enduml
```

## SD-05 — Pembatalan Peminatan & Refund

```plantuml
@startuml
title SD-05 Pembatalan Peminatan dan Refund
autonumber
actor "Super Admin" as S
actor Peserta as P
actor "Admin Keuangan" as K
boundary Web as UI
control "Aksi Periode / Refund" as A
database MySQL as DB
queue Notifier as N

S -> UI : Evaluasi kuota, pilih peminatan + dasar
UI -> A : batalkanPeminatan(pp, dasar, alasan)
alt dasar kuota minimum tetapi kuota terpenuhi
  A --> UI : Ditolak
else
  group Transaksi DB
    A -> DB : Pendaftaran, Peserta Didik, tagihan terbuka = Dibatalkan
    A -> DB : Refund + rincian dari tagihan yang sudah dibayar
  end
  A -> N : Pemberitahuan + instruksi refund
end
P -> UI : Isi rekening tujuan
UI -> A : isiRekening()
A -> DB : Rekening terenkripsi, refund = Diproses
K -> UI : Cocokkan mutasi, unggah bukti transfer
UI -> A : selesai(refund, bukti)
alt semua rincian dikecualikan
  A -> DB : refund = Ditolak
else
  A -> DB : refund = Selesai
end
A -> N : Notifikasi ke penerima
@enduml
```

## SD-06 — Rollover Semester

```plantuml
@startuml
title SD-06 Rollover Semester
autonumber
actor "Super Admin" as S
boundary Web as UI
control "Aksi Periode" as R
control "Aksi Tagihan" as T
database MySQL as DB
queue "Queue / Notifier" as N

S -> UI : Pilih periode akademik
UI -> R : pratinjauRollover()
R -> DB : Hitung naik / Selesai / Tertahan
R --> UI : Pratinjau
S -> UI : Konfirmasi
UI -> N : Job jalankanRollover
alt sudah pernah dijalankan
  R --> UI : Ditolak
else
  group Transaksi DB (rollback bila gagal)
    loop setiap peserta
      alt lunas dan N < D
        R -> DB : Belum Aktif Semester N+1
        R -> T : terbitkanTagihan(semester N+1)
      else lunas dan N = D
        R -> DB : Selesai Masa Program
      else belum lunas
        R -> DB : Tertahan
      end
    end
    R -> DB : Tandai periode sudah di-rollover
  end
  R -> N : Notifikasi peserta
end
note over S, UI : Tagihan tanpa jatuh tempo (terbit setelah H-7)\nditetapkan manual oleh Super Admin.
@enduml
```

## SD-07 — Proses Terjadwal

```plantuml
@startuml
title SD-07 Proses Terjadwal
autonumber
participant Scheduler as J
control "Aksi Periode / Pendaftaran" as A
database MySQL as DB
queue "Queue / Notifier" as N

group Tiap 15 menit: buka / tutup periode
  J -> A : periode:buka, periode:tutup
  group Transaksi DB (idempoten)
    A -> DB : Periode = Ditutup
    A -> DB : Draf = Dibatalkan
  end
  A -> N : Notifikasi + job BuatArsipPeriode (.xlsx, SHA-256)
end
group Tiap jam: batal kedaluwarsa & bersihkan ekspor
  J -> A : pendaftaran:batalkan-kedaluwarsa
  A -> DB : Masuk Kuota > 7 hari belum lunas = Dibatalkan
  J -> A : ekspor:bersihkan (file > 24 jam)
end
group Harian: pengingat & peringatan
  J -> A : tagihan:kirim-pengingat, rollover:peringatan,\ntagihan:cek-tanpa-jatuh-tempo
  A -> N : Email + notifikasi in-app
end
note over J, N : Gagal → diulang 5 menit kemudian;\ngagal ke-3 berturut-turut → alert tim teknis.
@enduml
```

## SD-08 — Data Pendaftaran, Ekspor & Arsip

```plantuml
@startuml
title SD-08 Data Pendaftaran, Ekspor dan Arsip
autonumber
actor Admin as A
boundary Web as UI
control "Admin Controller" as C
control "Aksi Arsip" as X
database "MySQL (VIEW, pv_report)" as DB
participant "Disk ekspor / arsip" as FS

A -> UI : Buka Data Pendaftaran + filter
UI -> C : GET data-pendaftaran
C -> DB : v_data_pendaftaran (tanpa Draf, NIK tersamar)
C --> UI : Daftar
alt Ekspor
  UI -> C : POST ekspor
  alt bukan Admin SILAU / Super Admin
    C --> UI : 403
  else
    C -> X : eksporDataPendaftaran(filter)
    X -> FS : Tulis file (job bila > 10.000 baris)
    X -> DB : Audit log
    C --> UI : Tautan 24 jam
  end
else Unduh arsip periode
  UI -> C : GET arsip/{id}/unduh
  C -> FS : Hitung ulang SHA-256
  alt tidak cocok
    C --> UI : Dibatalkan, Super Admin diperingatkan
  else cocok
    C -> DB : Audit log
    C --> UI : File arsip
  end
end
note over A, UI : Admin Keuangan memakai alur yang sama untuk rekap\nkeuangan (filter → tampilan → ekspor Excel/PDF).
@enduml
```

## SD-09 — Kelola Data Master & Administrasi

Satu pola untuk track, peminatan, tarif berversi, kuota, rekening institusi, periode, akun & role, dan konten *landing page*.

```plantuml
@startuml
title SD-09 Kelola Data Master dan Administrasi
autonumber
actor "Admin Track / Keuangan / Super Admin" as A
boundary Web as UI
control "Controller (middleware role)" as C
control "Aksi Master / Akun / Cms" as K
database MySQL as DB

A -> UI : Tambah / ubah data
UI -> C : POST / PUT
alt peran tidak berhak
  C --> UI : 403
else
  C -> K : simpan(data)
  alt validasi gagal (kode ganda, nominal <= 0, periode tumpang-tindih)
    K --> UI : 422
  else data sudah dipakai dan diminta hapus
    K --> UI : Ditolak, hanya bisa dinonaktifkan
  else
    group Transaksi DB
      K -> DB : Simpan (tarif = versi baru, rekening aktif = satu per jenis)
      K -> DB : Audit log (nilai sebelum / sesudah)
    end
    C --> UI : Berhasil
  end
end
note over A, C : Akun dinonaktifkan atau role berubah →\nseluruh sesi dan token mobile dicabut.
@enduml
```
