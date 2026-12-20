# Class Diagram (Ringkas) — Polibatam Verify

Ringkasan dari `doc/class-diagram.md`. Tiga diagram lama (model domain, enumerasi, lapisan service) diringkas menjadi **dua diagram**:
1. **Model domain**: hanya atribut inti dan metode transisi status. Enumerasi status dipindah ke tabel.
2. **Lapisan aplikasi**: Action digabung per modul; kelas pendukung digabung menjadi satu kelompok Service.

Tabel pendukung (`AuditLog`, `Pengaturan`, `KontenCms`, `KriteriaChecklist`) tidak digambar.

## 1. Model Domain

```mermaid
classDiagram
    direction LR

    class User {
        +string email
        +bool is_active
        +string role
        +isAdmin() bool
    }
    class Track {
        +string kode
        +string nama
    }
    class Peminatan {
        +string kode
        +int durasi_semester
        +tarifBerlaku(jenis, semesterKe) Tarif
    }
    class Tarif {
        +string jenis
        +int semester_ke
        +int nominal
        +date tanggal_efektif
    }
    class PeriodePendaftaran {
        +datetime tanggal_mulai
        +datetime tanggal_selesai
        +string status
        +tutup() void
    }
    class PeminatanPeriode {
        +int kuota_min
        +string status
        +batalkan(dasar, alasan) void
    }
    class Pendaftaran {
        +string nomor_pendaftaran
        +StatusPendaftaran status
        -string nik_terenkripsi
        +datetime waktu_pengajuan
        +ajukan() void
        +masukKuota() void
        +batalkan(alasan) void
    }
    class Dokumen {
        +string jenis
        +StatusDokumen status
        +putuskan(keputusan, alasan) void
    }
    class DokumenVersi {
        +string path
        +string sha256
    }
    class PesertaDidik {
        +string npd
        +int semester_berjalan
        +StatusPeserta status
        +naikSemester() void
        +tahan() void
    }
    class PeriodeAkademik {
        +date tanggal_mulai
        +datetime rollover_dijalankan_pada
    }
    class Tagihan {
        +string kode_referensi
        +string jenis
        +int nominal_total
        +date jatuh_tempo
        +StatusTagihan status
        +tandaiLunas() void
        +tolak(alasan) void
    }
    class BuktiPembayaran {
        +string path
        +string sha256
        +string keputusan
    }
    class Refund {
        +int nominal
        -string no_rekening_terenkripsi
        +StatusRefund status
        +tandaiSelesai(bukti) void
    }
    class ArsipPeriode {
        +string status
        +string sha256
        +checksumCocok() bool
    }

    Track "1" --> "0..*" Peminatan
    Peminatan "1" *-- "1..*" Tarif
    Peminatan "1" --> "0..*" PeminatanPeriode
    PeriodePendaftaran "1" *-- "0..*" PeminatanPeriode
    PeriodePendaftaran "1" --> "0..1" ArsipPeriode
    PeminatanPeriode "1" --> "0..*" Pendaftaran
    User "1" --> "0..*" Pendaftaran
    Pendaftaran "1" *-- "3..4" Dokumen
    Dokumen "1" *-- "1..*" DokumenVersi
    Pendaftaran "1" --> "0..1" PesertaDidik
    Pendaftaran "1" --> "0..*" Tagihan
    PesertaDidik "0..1" --> "0..*" Tagihan
    PeriodeAkademik "0..1" --> "0..*" Tagihan
    Tagihan "1" *-- "0..*" BuktiPembayaran
    Pendaftaran "1" --> "0..*" Refund
    Refund "0..1" --> "1..*" Tagihan : rincian
```

`Refund → Tagihan` mewakili tabel rincian `RefundItem` (satu tagihan hanya boleh masuk satu refund).

### Status (enumerasi)

| Status | Nilai |
|---|---|
| `StatusPendaftaran` | Draf → Diajukan → Perlu Revisi / Masuk Kuota → NPD Terbit; Dibatalkan |
| `StatusDokumen` | Menunggu Verifikasi, Valid, Ditolak |
| `StatusTagihan` | Belum Bayar → Menunggu Verifikasi → Lunas / Ditolak; Dibatalkan |
| `StatusPeserta` | Belum Aktif, Aktif, Tertahan, Selesai Masa Program, Dibatalkan (+ `semester_berjalan`) |
| `StatusRefund` | Menunggu Data Rekening → Diproses → Selesai / Ditolak |
| `StatusArsip` | Diproses → Tersedia / Gagal |

Status disimpan sebagai `VARCHAR`; transisinya dijaga `spatie/laravel-model-states`.

## 2. Lapisan Aplikasi

```mermaid
classDiagram
    direction TB

    class Pintu {
        <<boundary>>
        WebController
        ApiV1Controller
        Scheduler
    }
    class AksiPendaftaran {
        <<action>>
        +simpanDraf()
        +unggahDokumen()
        +ajukanFormulir()
        +verifikasiDokumen()
        +batalkanKedaluwarsa()
    }
    class AksiTagihan {
        <<action>>
        +terbitkanTagihan()
        +unggahBukti()
        +verifikasiPembayaran()
        +terbitkanNpd()
        +tetapkanJatuhTempo()
    }
    class AksiPeriode {
        <<action>>
        +kelolaPeriode()
        +tutupPeriode()
        +jalankanRollover()
        +batalkanPeminatan()
    }
    class AksiRefund {
        <<action>>
        +hitungRefund()
        +prosesRefund()
    }
    class AksiArsip {
        <<action>>
        +eksporDataPendaftaran()
        +buatArsipPeriode()
    }
    class LayananBersama {
        <<service>>
        AuditLogger
        CekVersiData (409)
        Penghitung (nomor, NPD)
        TarifResolver
        KodeUnikGenerator
        NikHasher
        Notifier
    }

    Pintu ..> AksiPendaftaran
    Pintu ..> AksiTagihan
    Pintu ..> AksiPeriode
    Pintu ..> AksiRefund
    Pintu ..> AksiArsip
    AksiPendaftaran ..> AksiTagihan : tagihan formulir
    AksiPeriode ..> AksiTagihan : tagihan semester
    AksiPeriode ..> AksiRefund : refund pembatalan
    AksiPeriode ..> AksiArsip : arsip saat tutup
    AksiPendaftaran ..> LayananBersama
    AksiTagihan ..> LayananBersama
    AksiPeriode ..> LayananBersama
    AksiRefund ..> LayananBersama
    AksiArsip ..> LayananBersama
```

| Kelompok | Tanggung jawab inti |
|---|---|
| `AksiPendaftaran` | Draf, unggah berkas, pengajuan, keputusan per dokumen (cek versi → 409), pembatalan kedaluwarsa |
| `AksiTagihan` | Tagihan dengan *snapshot* tarif + kode unik, bukti bayar (cek *hash*), Lunas/Tolak, NPD + tagihan Semester 1 dalam satu transaksi |
| `AksiPeriode` | Buka/tutup periode (Draf → Dibatalkan), *rollover* sekali per periode, pembatalan peminatan |
| `AksiRefund` | Bentuk rincian refund dari tagihan yang sudah dibayar, pencocokan mutasi, penyelesaian dengan bukti transfer |
| `AksiArsip` | Ekspor dari VIEW (tanpa Draf, NIK tersamar, 24 jam), arsip `.xlsx` write-once dengan SHA-256 |
| `LayananBersama` | Audit log berantai *hash*, *optimistic locking*, penghitung terkunci `FOR UPDATE`, notifikasi setelah *commit* |
