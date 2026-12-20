# ERD (Lengkap, tidak diringkas) — Polibatam Verify

**ERD sengaja tidak diringkas.** Diagram ini dibangkitkan langsung dari skema basis data, sehingga setiap tabel, kolom, dan FK sama persis dengan database. Dokumen ringkas lain boleh menyederhanakan; ERD tidak.

- **Sumber:** `database/paket-db/sql/01_skema_tabel.sql`, `01b_rekening_institusi.sql`, `01c_hapus_kuota_maksimum.sql`, `01d_tagihan_snapshot_pengiriman.sql`. Keempatnya juga dijalankan oleh migration Laravel.
- **Isi:** 22 tabel domain, 253 kolom, 36 FK, ditambah 1 relasi logis tanpa FK (`verifikasi_dokumens.hasil_checklist` berisi JSON yang merujuk `kriteria_checklists`).
- **Tidak digambar:** tabel bawaan framework dan *package*, yaitu `migrations`, `sessions`, `cache`, `jobs`, `password_reset_tokens`, `personal_access_tokens`, `notifications`, dan tabel role/permission. Lihat `TABEL-DI-LUAR-ERD.md`.
- **Versi draw.io:** [diagram/erd-lengkap.drawio](diagram/erd-lengkap.drawio) berisi halaman crow's foot dan Chen dengan tata letak identik. Pada versi Chen, entitas digambar sebagai kotak, atribut sebagai oval, dan relasi sebagai belah ketupat.

## Diagram (crow's foot)

```mermaid
erDiagram
    TRACKS ||--o{ PEMINATANS : "memiliki (track_id)"
    PEMINATANS ||--o{ TARIFS : "bertarif (peminatan_id)"
    USERS ||--o{ TARIFS : "membuat tarif (dibuat_oleh)"
    PERIODE_PENDAFTARANS ||--o{ PEMINATAN_PERIODES : "membuka (periode_pendaftaran_id)"
    PEMINATANS ||--o{ PEMINATAN_PERIODES : "ditawarkan (peminatan_id)"
    USERS |o--o{ PEMINATAN_PERIODES : "membatalkan (dibatalkan_oleh)"
    USERS |o--o{ PERIODE_AKADEMIKS : "menjalankan rollover (rollover_dijalankan_oleh)"
    PERIODE_PENDAFTARANS ||--o| ARSIP_PERIODES : "diarsipkan (periode_pendaftaran_id)"
    USERS ||--o{ PENDAFTARANS : "mengajukan (user_id)"
    PEMINATAN_PERIODES ||--o{ PENDAFTARANS : "menampung (peminatan_periode_id)"
    PENDAFTARANS ||--o{ DOKUMENS : "memiliki (pendaftaran_id)"
    DOKUMEN_VERSIS |o--o{ DOKUMENS : "versi aktif (versi_aktif_id)"
    DOKUMENS ||--o{ DOKUMEN_VERSIS : "berversi (dokumen_id)"
    DOKUMEN_VERSIS ||--o{ VERIFIKASI_DOKUMENS : "diverifikasi (dokumen_versi_id)"
    USERS ||--o{ VERIFIKASI_DOKUMENS : "memverifikasi berkas (diverifikasi_oleh)"
    USERS ||--o{ PESERTA_DIDIKS : "menjadi (user_id)"
    PENDAFTARANS ||--o| PESERTA_DIDIKS : "menghasilkan (pendaftaran_id)"
    USERS ||--o{ TAGIHANS : "menerima tagihan (user_id)"
    PENDAFTARANS ||--o{ TAGIHANS : "ditagih (pendaftaran_id)"
    PESERTA_DIDIKS |o--o{ TAGIHANS : "ditagih (peserta_didik_id)"
    PERIODE_AKADEMIKS |o--o{ TAGIHANS : "tagihan semester (periode_akademik_id)"
    TARIFS ||--o{ TAGIHANS : "sumber snapshot (tarif_id)"
    REKENING_INSTITUSIS |o--o{ TAGIHANS : "rekening tujuan (rekening_institusi_id)"
    TAGIHANS ||--o{ BUKTI_PEMBAYARANS : "dibuktikan (tagihan_id)"
    USERS |o--o{ BUKTI_PEMBAYARANS : "memverifikasi bayar (diverifikasi_oleh)"
    PENDAFTARANS ||--o{ REFUNDS : "dikembalikan (pendaftaran_id)"
    USERS ||--o{ REFUNDS : "menerima refund (user_id)"
    USERS |o--o{ REFUNDS : "memproses refund (diproses_oleh)"
    REFUNDS ||--o{ REFUND_ITEMS : "merinci (refund_id)"
    TAGIHANS ||--o| REFUND_ITEMS : "direfund (tagihan_id)"
    USERS |o--o{ REFUND_ITEMS : "mencocokkan (dicocokkan_oleh)"
    USERS |o--o{ AUDIT_LOGS : "melakukan (user_id)"
    USERS |o--o{ PENGATURANS : "mengubah (diubah_oleh)"
    USERS ||--o{ KONTEN_CMS : "mengubah (diubah_oleh)"
    USERS ||--o{ REKENING_INSTITUSIS : "membuat (dibuat_oleh)"
    USERS |o--o{ REKENING_INSTITUSIS : "mengubah (diubah_oleh)"
    KRITERIA_CHECKLISTS }o--o{ VERIFIKASI_DOKUMENS : "dinilai (JSON)"
    USERS {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at
        varchar password
        boolean is_active
        text two_factor_secret
        text two_factor_recovery_codes
        timestamp two_factor_confirmed_at
        timestamp privacy_consented_at
        varchar remember_token
        timestamp created_at
        timestamp updated_at
    }
    TRACKS {
        bigint id PK
        varchar kode UK
        varchar nama
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }
    PEMINATANS {
        bigint id PK
        bigint track_id FK
        varchar kode UK
        varchar nama
        tinyint durasi_semester
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }
    TARIFS {
        bigint id PK
        bigint peminatan_id FK
        varchar jenis
        tinyint semester_ke
        tinyint semester_kunci
        bigint nominal
        date tanggal_efektif
        bigint dibuat_oleh FK
        timestamp created_at
        timestamp updated_at
    }
    KRITERIA_CHECKLISTS {
        bigint id PK
        varchar jenis_dokumen
        varchar teks
        tinyint urutan
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }
    PERIODE_PENDAFTARANS {
        bigint id PK
        varchar nama
        timestamp tanggal_mulai
        timestamp tanggal_selesai
        varchar status
        timestamp ditutup_pada
        timestamp created_at
        timestamp updated_at
    }
    PEMINATAN_PERIODES {
        bigint id PK
        bigint periode_pendaftaran_id FK
        bigint peminatan_id FK
        int kuota_min
        varchar status
        varchar dasar_pembatalan
        text alasan_pembatalan
        bigint dibatalkan_oleh FK
        timestamp dibatalkan_pada
        timestamp created_at
        timestamp updated_at
    }
    PERIODE_AKADEMIKS {
        bigint id PK
        varchar nama
        date tanggal_mulai
        date tanggal_selesai
        timestamp rollover_dijalankan_pada
        bigint rollover_dijalankan_oleh FK
        timestamp created_at
        timestamp updated_at
    }
    ARSIP_PERIODES {
        bigint id PK
        bigint periode_pendaftaran_id FK,UK
        varchar status
        varchar path
        varchar nama_file
        varchar format
        int jumlah_baris
        json ringkasan
        bigint ukuran_byte
        char sha256
        tinyint percobaan
        varchar galat_terakhir
        timestamp dibuat_pada
        timestamp diperiksa_pada
        timestamp created_at
        timestamp updated_at
    }
    PENDAFTARANS {
        bigint id PK
        varchar nomor_pendaftaran UK
        bigint user_id FK
        bigint peminatan_periode_id FK
        varchar status
        varchar nama_lengkap
        text nik_terenkripsi
        char nik_hash
        varchar tempat_lahir
        date tanggal_lahir
        varchar jenis_kelamin
        varchar no_hp
        text alamat
        varchar asal_sekolah
        year tahun_lulus
        timestamp waktu_pengajuan
        timestamp waktu_masuk_kuota
        tinyint durasi_semester_snapshot
        varchar alasan_batal
        timestamp created_at
        timestamp updated_at
    }
    DOKUMENS {
        bigint id PK
        bigint pendaftaran_id FK
        varchar jenis
        boolean wajib
        varchar status
        bigint versi_aktif_id FK
        timestamp created_at
        timestamp updated_at
    }
    DOKUMEN_VERSIS {
        bigint id PK
        bigint dokumen_id FK
        varchar path
        varchar nama_asli
        varchar mime
        int ukuran
        char sha256
        timestamp diunggah_pada
        timestamp created_at
        timestamp updated_at
    }
    VERIFIKASI_DOKUMENS {
        bigint id PK
        bigint dokumen_versi_id FK
        varchar keputusan
        json hasil_checklist
        text alasan
        bigint diverifikasi_oleh FK
        varchar kanal
        timestamp created_at
        timestamp updated_at
    }
    PESERTA_DIDIKS {
        bigint id PK
        bigint user_id FK
        bigint pendaftaran_id FK,UK
        varchar npd UK
        tinyint semester_berjalan
        tinyint durasi_semester
        varchar status
        timestamp npd_terbit_pada
        timestamp created_at
        timestamp updated_at
    }
    TAGIHANS {
        bigint id PK
        varchar kode_referensi UK
        bigint user_id FK
        bigint pendaftaran_id FK
        bigint peserta_didik_id FK
        bigint periode_akademik_id FK
        bigint tarif_id FK
        bigint rekening_institusi_id FK
        varchar rekening_bank
        varchar rekening_nomor
        varchar rekening_atas_nama
        varchar jenis
        tinyint semester_ke
        bigint nominal_dasar
        smallint kode_unik
        bigint nominal_total
        date jatuh_tempo
        boolean jatuh_tempo_manual
        varchar status
        timestamp lunas_pada
        varchar kunci_kode_unik UK
        timestamp created_at
        timestamp updated_at
    }
    BUKTI_PEMBAYARANS {
        bigint id PK
        bigint tagihan_id FK
        varchar path
        varchar mime
        int ukuran
        char sha256 UK
        timestamp diunggah_pada
        date tanggal_transfer
        bigint nominal_transfer
        varchar bank_pengirim
        varchar nama_pengirim
        varchar keputusan
        text alasan
        bigint diverifikasi_oleh FK
        timestamp diverifikasi_pada
        varchar kanal
        timestamp created_at
        timestamp updated_at
    }
    REFUNDS {
        bigint id PK
        bigint pendaftaran_id FK
        bigint user_id FK
        varchar sebab
        bigint nominal
        varchar nama_bank
        text no_rekening_terenkripsi
        varchar nama_pemilik_rekening
        varchar status
        text alasan_ditolak
        varchar bukti_transfer_path
        bigint diproses_oleh FK
        timestamp selesai_pada
        timestamp created_at
        timestamp updated_at
    }
    REFUND_ITEMS {
        bigint id PK
        bigint refund_id FK
        bigint tagihan_id FK,UK
        bigint nominal_dasar
        boolean disertakan
        varchar alasan_dikecualikan
        bigint dicocokkan_oleh FK
        timestamp created_at
        timestamp updated_at
    }
    AUDIT_LOGS {
        bigint id PK
        bigint user_id FK
        varchar role
        varchar aksi
        varchar hasil
        varchar entitas_type
        bigint entitas_id
        json nilai_sebelum
        json nilai_sesudah
        text alasan
        varchar ip_address
        varchar user_agent
        varchar kanal
        char prev_hash
        char hash UK
        timestamp created_at
    }
    PENGATURANS {
        bigint id PK
        varchar kunci UK
        json nilai
        varchar keterangan
        bigint diubah_oleh FK
        timestamp created_at
        timestamp updated_at
    }
    KONTEN_CMS {
        bigint id PK
        varchar bagian
        varchar judul
        longtext isi
        varchar status
        timestamp diterbitkan_pada
        bigint diubah_oleh FK
        timestamp created_at
        timestamp updated_at
    }
    REKENING_INSTITUSIS {
        bigint id PK
        varchar jenis_tagihan
        varchar nama_bank
        varchar nomor_rekening
        varchar atas_nama
        varchar status
        varchar kunci_aktif UK
        bigint dibuat_oleh FK
        bigint diubah_oleh FK
        timestamp created_at
        timestamp updated_at
    }
```

## Aturan Notasi

| Hal | Aturan |
|---|---|
| Sisi induk | `\|\|` bila kolom FK NOT NULL (wajib), `\|o` bila FK boleh NULL |
| Sisi anak | `o{` (banyak), atau `o\|` bila kolom FK UNIQUE (1:1): `arsip_periodes.periode_pendaftaran_id`, `peserta_didiks.pendaftaran_id`, `refund_items.tagihan_id` |
| Chen | Partisipasi total (garis ganda) = FK NOT NULL. Kolom FK tidak digambar sebagai atribut karena sudah diwakili relasi. Kolom *generated* digambar sebagai oval putus-putus (atribut turunan). |
| UNIQUE gabungan | `tarifs(peminatan_id, jenis, semester_kunci, tanggal_efektif)`, `peminatan_periodes(periode_pendaftaran_id, peminatan_id)`, `dokumens(pendaftaran_id, jenis)`, `tagihans(peserta_didik_id, semester_ke)` |
| Relasi berlawanan arah | `dokumens.versi_aktif_id → dokumen_versis` (boleh NULL), di samping `dokumen_versis.dokumen_id → dokumens` |

## Catatan Teknis

| Hal | Aturan |
|---|---|
| Uang | `BIGINT UNSIGNED` Rupiah |
| Data sensitif | NIK dan nomor rekening refund dienkripsi; NIK dicari lewat `nik_hash` (HMAC-SHA256) |
| Konkurensi | `updated_at TIMESTAMP(6)` sebagai versi *optimistic locking* (`tagihans`, `dokumens`, `bukti_pembayarans`) |
| Integritas | `audit_logs` append-only berantai *hash*; `arsip_periodes` dikunci *trigger* setelah Tersedia |
