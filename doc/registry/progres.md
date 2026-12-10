# Registry Progres — Polibatam Verify

Dikelola Claude Code (PRD §4.5). Diperbarui setiap tugas selesai.

## Status Paket

Status: `Rencana` → `Dikerjakan` → `Menunggu Uji` → `Perbaikan` → `Disetujui`.

| Paket | Nama | Status | Catatan |
|---|---|---|---|
| P00 | Fondasi proyek & UI | Disetujui | Skema, seed, GRANT, Telescope lokal, halaman sistem & komponen FE-0 dari Figma. Sisa: 5 komponen tanpa sumber Figma (dibuat bersama halamannya). Akun aplikasi lokal kini memakai `pv_app`, `pv_report`, `pv_migrator` (migrator terkunci); `composer test`: 574 lulus, 1 skip opsional; `composer lint` lulus (05-12-2026) |
| P01 | Layanan inti | Disetujui | AuditLogger + hash chain, NikHasher, CekVersiData (409), 7 state machine, Notifier, penanganan galat, penyamaran log; tabel `rekening_institusis` (T-16) |
| P02 | Akun & akses | Disetujui | Registrasi, verifikasi email, login + kunci akun, 2FA TOTP wajib admin (tantangan + pendaftaran), reset password, aktivasi admin 3 langkah, profil & sesi, kelola akun admin (BR-05), sesi tidak aktif 30/60 menit, rate limit 10/menit. Dasbor HW-13/HW-21 masih stub (P03/P12) |
| P03 | Pendaftaran | Disetujui | Pilih peminatan (Draf + nomor PV-{TAHUN}-{6 digit}, FOR UPDATE), formulir 3 tab (NIK terenkripsi + hash), unggah berkas (magic bytes, ≤ 2 MB, disk privat, URL bertanda tangan 15 menit, progres), ajukan (BR-07/08/09, event FormulirDiajukan), revisi dokumen Ditolak, dasbor + status & riwayat, kartu pendaftar PDF (A-63), notifikasi in-app. Tagihan formulir terhubung di P05 |
| P04 | Verifikasi berkas & kuota | Disetujui | Antrean (urut pengajuan, filter, cari NIK via hash, "Revisi masuk"), detail + document viewer, keputusan per dokumen dengan checklist (A-64) dalam satu form, Selesaikan → Perlu Revisi / Masuk Kuota (K-42, tanpa kuota maksimum), 409 optimistic locking + dialog, `pendaftaran:batalkan-kedaluwarsa` & `periode:tutup` (idempoten, terjadwal), skema 01c (hapus kuota maks) |
| P05 | Tagihan & pembayaran | Disetujui | Tagihan formulir otomatis saat diajukan (kode referensi TG-{TAHUN}-{6 digit}, kode unik, snapshot tarif & rekening), unggah bukti + data pengiriman (hash unik, selisih = peringatan), verifikasi Lunas/Tolak (gerbang Masuk Kuota, alasan baku, 409), NPD atomik + tagihan Semester 1, koreksi Lunas (SA), tanpa jatuh tempo (HW-42 + perintah harian 07.00 WIB), rekening institusi, rekap + ekspor Excel/PDF (sinkron), skema 01d |
| P06 | REST API v1 | Disetujui | 16 endpoint `/api/v1` (Arsitektur §6.4) + 1 rute unduh berkas bertanda tangan (`GET /berkas/{jenis}/{id}/unduh`, tanpa Bearer, A-91) = 17 rute: login dua tahap (password → `challenge_token` → TOTP → token Sanctum per perangkat 12 jam), logout, `/me`, dasbor, notifikasi, tautan berkas bertanda tangan 15 menit, verifikasi berkas (antrean, detail, keputusan per dokumen, selesai) & pembayaran (antrean + `siap=1` Fast Verify, detail, lunas, tolak). Hanya Admin SILAU/Keuangan, role silang 403, 409 `SUDAH_DIVERIFIKASI`, 429 login, kanal audit `mobile`. Scribe → `postman/` (HTML, collection, OpenAPI) + koleksi Newman `postman/uji-p06.postman_collection.json` |
| P07 | Data master, tarif, kuota | Disetujui | CRUD track & peminatan (kode unik, durasi ≥ 1, aktif/nonaktif, hapus hanya bila belum dipakai — GRANT DELETE baru pada tracks/peminatans/peminatan_periodes), tarif berversi (hanya nominal yang berubah jadi versi baru, tanggal efektif ≥ hari ini, versi lama tidak bisa diubah), kuota minimum per periode (K-42 tanpa maksimum; setelah periode dimulai hanya Super Admin + alasan), dasbor kuota (Diajukan/Masuk Kuota/NPD Terbit, penanda H-7). Keuangan baca tarif, SILAU baca kuota |
| P08 | Publik & CMS | Disetujui | Beranda (jadwal/pengumuman/alur/FAQ/kontak dari CMS, track & periode dari data master), katalog & detail peminatan (tarif berlaku, tanpa kuota K-42, tombol daftar nonaktif + periode berikutnya), kebijakan privasi, CMS Super Admin (draf → pratinjau → terbitkan, teks polos, audit). Header publik + menu ponsel, header portal 360 px (T-19). p95 katalog lokal 0,77 s tanpa cache |
| P09 | Refund & pembatalan peminatan | Menunggu Uji | Evaluasi kuota (KuotaQuery: NPD Terbit vs minimum) + `BatalkanPeminatan` atomik (pendaftaran termasuk Draf & NPD Terbit, Peserta Didik, tagihan terbuka → Dibatalkan; refund dari tagihan Lunas & Menunggu Verifikasi, nominal dasar tanpa kode unik; dasar kuota minimum hanya setelah periode ditutup, kesepakatan kapan saja + alasan; audit `batal_peminatan`; notifikasi setelah commit; event `PeminatanDibatalkan`). Refund peserta: rekening terenkripsi & tersamar → Diproses. Admin Keuangan: tab status, pencocokan mutasi (tidak ditemukan → dikecualikan; semua dikecualikan → Ditolak otomatis), Selesai wajib bukti transfer, buka rekening lengkap tercatat `akses_rekening_lengkap`. Dasbor peserta menampilkan refund. Tanpa perubahan skema/GRANT (T-30, A-96, T-31) |
| P10 | Periode & rollover | Menunggu Uji | Periode pendaftaran (tanggal WIB, tanpa tumpang-tindih di dalam kunci baris, Dijadwalkan/Dibuka/Ditutup, buka otomatis `periode:buka` + tutup `periode:tutup`) & periode akademik (jatuh tempo H-7 otomatis, terkunci setelah rollover). Rollover: pratinjau satu kueri (naik / Selesai / Tertahan / dilewati — peserta yang mulai di periode tujuan, T-32), eksekusi job antrean `JalankanRollover` atomik satu kali per periode, tagihan N+1 untuk periode tujuan (`TerbitkanTagihan::semester` menerima periode), audit `rollover` + notifikasi peserta & Super Admin, `rollover:peringatan` 08.00 WIB H-14. Uji kinerja 5.000 peserta (opsional `PV_UJI_KINERJA=1`). Tanpa perubahan skema/GRANT (A-97, T-33, T-34) |
| P11 | Data pendaftaran, ekspor & arsip | Menunggu Uji | `DataPendaftaranQuery` lewat `mysql_report` + VIEW `v_data_pendaftaran` (filter periode/track/peminatan/status/tanggal, cari nama/nomor/NIK-hash, urut, paginasi, jumlah Draf sebagai angka). Detail baca-saja + dokumen bertanda tangan. Ekspor Excel/PDF (hasil filter / baris terpilih; SILAU & Super Admin; > 10.000 baris → job `EksporLaporan` + notifikasi; tautan 24 jam → 410; `ekspor:bersihkan` tiap jam). Arsip periode otomatis saat `PeriodeDitutup` (job `BuatArsipPeriode` 3 percobaan, idempoten, write-once, SHA-256, lembar Data + Ringkasan), unduh dengan verifikasi checksum + peringatan, picu ulang Super Admin, `arsip:periksa-integritas` bulanan. Perbaikan celah Draf dibatalkan (T-35). Tanpa perubahan skema/GRANT (A-98, T-36) |
| P12 | Notifikasi, audit, pengaturan & dasbor | Menunggu Uji | Dasbor admin per role dengan data nyata (SILAU, Keuangan, Super Admin, Admin Track), notifikasi admin (controller bersama HW-20), audit log baca-saja dengan filter pelaku/aktivitas/entitas/kanal/hasil/tanggal + detail nilai, pengaturan sistem (10 parameter NFR-40 + format NPD, berlaku langsung, audit `ubah_pengaturan`), kriteria checklist per jenis dokumen (tambah/ubah/nonaktifkan), `tagihan:kirim-pengingat` 07.00 WIB (H-7 & H-1 dari parameter, idempoten). T-35 selesai (VIEW). Butuh izin DB lokal: GRANT kriteria + migration parameter pengingat (T-37). A-99, T-38 |
| PM1–PM3 | Aplikasi mobile | Menunggu Uji | Repo terpisah `polibatam_verify_mobile` (Flutter, cabang `feat/integrasi-api`). Lapisan data ringan (keputusan 09-12-2026): `ApiClient` (dio, Bearer, 401 → hapus token + layar login, 409/403/422 → `ApiException`), token di `flutter_secure_storage`, `ApiRepository` (16 endpoint) / `MockRepository` (`--dart-define=USE_MOCK=true`). Semua layar memuat data dari API: login 2 tahap, dasbor ringkasan, notifikasi, antrean berkas & pembayaran, detail + keputusan per dokumen (checklist Valid, kriteria Tolak), Selesaikan, Lunas/Tolak (gerbang ganda), Fast Verify berkas & pembayaran, penampil berkas di memori (gambar/PDF `pdfx`). 409 → layar konflik → muat ulang. Selisih desain: T-46. `flutter analyze` bersih, `flutter test` 17 lulus, uji integrasi `test_integrasi/` 3/3 lulus terhadap API lokal |
| PN | Gerbang NFR lintas modul | Menunggu Uji | NFR-25 retry + alert (`PemantauJadwal`, T-25 selesai), NFR-13 anonimisasi retensi (`retensi:anonimkan`, A-100), NFR-01 HTTPS paksa di produksi + konfigurasi `deploy/` (Nginx TLS/HSTS, Supervisor), uji keamanan TST-43–67 (`tests/Feature/PN/`), skrip k6 baca & tulis-konkuren (`tests/k6/`, T-47: latensi diukur di staging), Newman 31/31 (T-27). Panduan: `doc/uji/PN.md` |

## Perawatan setelah P12 (02-12-2026)

| Perubahan | Berkas | Catatan |
|---|---|---|
| Panduan instalasi dari nol | `README.md` | 11 bagian; T-42 |
| `composer test` tanpa batas waktu Composer | `composer.json` | 575 tes: 574 lulus + 1 dilewati; T-39 |
| `.gitignore` `.env*` (menutup `.env copy`) + tes disesuaikan | `.gitignore`, `tests/Feature/P00/KonfigurasiTest.php` | T-41 (`!.env.example` dipertahankan agar `.env.example` tetap terlacak) |
| `shared_memory` + `[client] protocol = TCP` | `database/paket-db/ops/my.ini.baseline`, `database/paket-db/README.md` | T-40 |
| Paket DB dibandingkan dengan DB lokal | `database/paket-db/` | Struktur sama (kecuali tabel `telescope_*` lokal). DB lokal tertinggal: migration `000008` dan GRANT kriteria (T-37, menunggu izin) |
| Dokumen uji P00–P12 dimutakhirkan | `doc/uji/` | Jumlah tes terkini, status P06–P08, angka skema P00 |
| Pengecekan dokumen putaran 2 (cocokkan dengan kode) | `CLAUDE.md`, `doc/*.md`, `README.md`, `LAPORAN-INSTALASI.md`, `OLD_README.md` | Rute (141 rute web + 17 rute API), perintah artisan, kelas (Policy/Controller/Service/Query), kolom ERD, kunci pengaturan, komponen `x-pv.*`, jalur berkas & filter uji. Diperbaiki: nama kelas di class/sequence diagram & Arsitektur, rute unduh ekspor & picu ulang arsip, `tarifs.semester_kunci`, format NPD, HW-36, K-15/K-22 ditandai digantikan K-42, token Sanctum 12 jam (`MasukMobile`), status postur keamanan §19, jalur dokumen di `CLAUDE.md` (T-02). Temuan baru T-43 & T-45 |
| Perbaikan T-43 & T-45 | `app/Providers/AppServiceProvider.php`, `TABEL-DI-LUAR-ERD.md`, `composer.lock` | Masking Telescope ditambah `current_password`/`token`/`challenge_token`; Symfony 8.2.0 (`composer audit` bersih); `composer test` 574 lulus + 1 dilewati, `composer lint` lulus |
| Pemutakhiran dokumen 09-12-2026 + perbaikan HM-30 | `CLAUDE.md`, `README.md`, `doc/PRD-CLAUDE-CODE.md`, `doc/arsitektur-teknologi.md`, `doc/gantt-chart.md`, `doc/class-diagram.md`, `doc/keputusan-klasifikasi-scope.md`, `doc/daftar-halaman-mobile.md`, `doc/uji/`; mobile `kartu_tagihan_screen.dart` | Jumlah tes 590 (589 lulus + 1 dilewati), stack mobile ringan, `retensi:anonimkan`, `PemantauJadwal`, `ALERT_TEKNIS_EMAIL`, realisasi PM1–PM3/PN. Fast Verify Pembayaran kini menampilkan dialog konfirmasi Lunas (HM-30) sebelum menyimpan; T-46 (9)–(10) |
| Pengecekan dokumen & diagram putaran 3 (09-12-2026) | `doc/use-case.md`, `doc/sequence-diagram.md`, `doc/daftar-halaman-mobile.md` | Dicocokkan otomatis: nama kelas di diagram vs `app/` (tabel realisasi class diagram lengkap), kamus data ERD vs kolom DB lokal (sama), jadwal `routes/console.php` vs dokumen, angka tes/rute. Diperbaiki: UC-29 langkah 4 (penutupan periode tidak membuat refund, K-42/T-30), jam `tagihan:cek-tanpa-jatuh-tempo` 07.00 di UC-30 & SD-30, catatan ikon mobile (Material Icons) |
| Penyelarasan naratif SRS & user stories (09-12-2026) | `doc/srs-fr-br.md`, `doc/srs-nfr.md`, `doc/user stories.md` | Teks FR/BR/NFR/AC disamakan dengan keputusan yang sudah disetujui: role teknis `peserta` (A-72), Peserta Didik aktif tidak bisa daftar lagi (A-90), koreksi Lunas → Menunggu Verifikasi tanpa batal NPD (A-74/A-88, + AC-13.5, tabel transisi), Perlu Revisi → Diajukan otomatis (A-82), hapus berkas = kosongkan slot (A-84), undangan 72 jam (A-76), CMS teks polos + FAQ tanpa banner (A-95/T-29), tarif berversi (A-94), tanggal periode WIB (A-97), pengingat parameter (A-99), tagihan tertunda terbit saat rekening aktif (A-87), ekspor (A-98), audit tanpa ekspor (T-38), challenge_token 5 menit (A-92), retensi anonim (A-100), alert jadwal (A-101), mobile tanpa urungkan/unduh (T-46), landing tanpa kuota (BR-75). |

## Halaman Web

FE: `Belum` → `Selesai`. Data: `Stub` → `Terhubung`.

| ID | Rute | View | Paket | FE | Data | Uji | Catatan |
|---|---|---|---|---|---|---|---|
| HW-01 | `/` | `publik/beranda` | P08 | Selesai | Terhubung | Disetujui | Beranda |
| HW-02 | `/katalog` | `publik/katalog` | P08 | Selesai | Terhubung | Disetujui | Katalog peminatan |
| HW-03 | `/katalog/{kode}` | `publik/peminatan` | P08 | Selesai | Terhubung | Disetujui | Detail peminatan |
| HW-04 | `/kebijakan-privasi` | `publik/kebijakan-privasi` | P08 | Selesai | Terhubung | Disetujui | Kebijakan privasi |
| HW-05 | `/register` | `auth/register` | P02 | Selesai | Terhubung | Disetujui | Registrasi (+ persetujuan kebijakan privasi dicatat bersama waktu) |
| HW-06 | `/email/verify` | `auth/verify-email` | P02 | Selesai | Terhubung | Disetujui | Verifikasi email |
| HW-07 | `/login` | `auth/login` | P02 | Selesai | Terhubung | Disetujui | Login (satu untuk semua role) |
| HW-08 | `/two-factor-challenge` | `auth/two-factor` | P02 | Selesai | Terhubung | Disetujui | Verifikasi 2FA |
| HW-09 | `/forgot-password` | `auth/forgot-password` | P02 | Selesai | Terhubung | Disetujui | Lupa password |
| HW-10 | `/reset-password/{token}` | `auth/reset-password` | P02 | Selesai | Terhubung | Disetujui | Reset password |
| HW-11 | `/aktivasi/{token}` | `auth/aktivasi` | P02 | Selesai | Terhubung | Disetujui | Aktivasi akun admin (password → QR TOTP → recovery code) |
| HW-12 | `/akun` | `akun/profil` | P02 | Selesai | Terhubung | Disetujui | Profil & keamanan akun |
| HW-13 | `/dasbor`, `/status` | `peserta/dasbor`, `peserta/status` | P03 | Selesai | Terhubung | Disetujui | Dasbor peserta (tracker 5 tahap, kartu status, ringkasan, kartu pendaftar) + halaman Status & riwayat (A-83). Kartu tagihan terhubung (P05) |
| HW-14 | `/pendaftaran/baru` | `peserta/pendaftaran/pilih-peminatan` | P03 | Selesai | Terhubung | Disetujui | Pilih peminatan (membuat Draf + nomor pendaftaran; ubah pilihan selama Draf) |
| HW-15 | `/pendaftaran/{nomor}` | `peserta/pendaftaran/formulir` | P03 | Selesai | Terhubung | Disetujui | Formulir pendaftaran (satu halaman, 3 tab: Data Diri · Berkas · Tinjau & Ajukan) |
| HW-16 | `/pendaftaran/{nomor}/berkas` | `peserta/pendaftaran/berkas` | P03 | Selesai | Terhubung | Disetujui | Detail berkas & revisi |
| HW-17 | `/tagihan` | `peserta/tagihan/index` | P05 | Selesai | Terhubung | Disetujui | Daftar tagihan peserta |
| HW-18 | `/tagihan/{kode_referensi}` | `peserta/tagihan/show` | P05 | Selesai | Terhubung | Disetujui | Detail tagihan & unggah bukti (+ data pengiriman wajib) |
| HW-19 | `/refund`, `/refund/{id}` | `peserta/refund/{index,show}` | P09 | Selesai | Terhubung | Menunggu Uji | Refund peserta (daftar + formulir rekening) |
| HW-20 | `/notifikasi` | `peserta/notifikasi` | P03 | Selesai | Terhubung | Disetujui | Notifikasi peserta (notifikasi in-app milik sendiri, tandai dibaca); controller dipakai bersama HW-24 (P12) |
| HW-21 | `/admin` | `admin/bersama/dasbor` | P12 | Selesai | Terhubung | Menunggu Uji | Dasbor admin per role |
| HW-22 | `/admin/data-pendaftaran` | `admin/bersama/data-pendaftaran/index` | P11 | Selesai | Terhubung | Menunggu Uji | Data Pendaftaran (semua admin; ekspor hanya SILAU & Super Admin) |
| HW-23 | `/admin/data-pendaftaran/{nomor}` | `admin/bersama/data-pendaftaran/show` | P11 | Selesai | Terhubung | Menunggu Uji | Detail pendaftaran baca-saja (Draf → 404) |
| HW-24 | `/admin/notifikasi` | `admin/bersama/notifikasi` | P12 | Selesai | Terhubung | Menunggu Uji | Notifikasi admin |
| HW-25 | `/admin/verifikasi-berkas` | `admin/silau/verifikasi-berkas/index` | P04 | Selesai | Terhubung | Disetujui | Antrean verifikasi berkas |
| HW-26 | `/admin/verifikasi-berkas/{nomor}` | `admin/silau/verifikasi-berkas/show` | P04 | Selesai | Terhubung | Disetujui | Detail verifikasi berkas (document viewer, checklist, Valid/Ditolak + alasan, kuota minimum & NPD Terbit, Selesaikan, dialog 409) |
| HW-27 | `/admin/arsip-periode` | `admin/bersama/arsip-periode/index` | P11 | Selesai | Terhubung | Menunggu Uji | Arsip Periode (SILAU & Super Admin) |
| HW-28 | `/admin/verifikasi-pembayaran` | `admin/keuangan/verifikasi-pembayaran/index` | P05 | Selesai | Terhubung | Disetujui | Antrean verifikasi pembayaran |
| HW-29 | `/admin/verifikasi-pembayaran/{kode_referensi}` | `admin/keuangan/verifikasi-pembayaran/show` | P05 | Selesai | Terhubung | Disetujui | Detail verifikasi pembayaran (gerbang ganda, 409) |
| HW-30 | `/admin/refund` | `admin/keuangan/refund/index` | P09 | Selesai | Terhubung | Menunggu Uji | Daftar refund (Admin Keuangan) |
| HW-31 | `/admin/refund/{id}` | `admin/keuangan/refund/show` | P09 | Selesai | Terhubung | Menunggu Uji | Proses refund (pencocokan mutasi, rekening lengkap, bukti transfer) |
| HW-32 | `/admin/rekap` | `admin/keuangan/rekap/index` | P05 | Selesai | Terhubung | Disetujui | Rekap & ekspor keuangan |
| HW-33 | `/admin/track` | `admin/track/track/index` | P07 | Selesai | Terhubung | Disetujui | Track (tanpa kolom deskripsi Figma; menu Admin Track & Super Admin) |
| HW-34 | `/admin/peminatan` | `admin/track/peminatan/index` | P07 | Selesai | Terhubung | Disetujui | Peminatan (kuota dipindah ke HW-36; menu Admin Track & Super Admin) |
| HW-35 | `/admin/tarif`, `/admin/peminatan/{kode}/tarif` | `admin/track/tarif/{index,show}` | P07 | Selesai | Terhubung | Disetujui | Ringkasan tarif berlaku + tarif berversi per peminatan & riwayat |
| HW-36 | `/admin/kuota` | `admin/track/kuota/index` | P07 | Selesai | Terhubung | Disetujui | Kuota minimum per periode (K-42) |
| HW-37 | `/admin/kuota/dasbor` | `admin/track/kuota/dasbor` | P07 | Selesai | Terhubung | Disetujui | Dasbor kuota |
| HW-38 | `/admin/periode-pendaftaran` | `admin/superadmin/periode-pendaftaran/index` | P10 | Selesai | Terhubung | Menunggu Uji | Periode pendaftaran |
| HW-39 | `/admin/periode-akademik` | `admin/superadmin/periode-akademik/index` | P10 | Selesai | Terhubung | Menunggu Uji | Periode akademik |
| HW-40 | `/admin/rollover` | `admin/superadmin/rollover/index` | P10 | Selesai | Terhubung | Menunggu Uji | Rollover semester (pratinjau → konfirmasi → status) |
| HW-41 | `/admin/evaluasi-kuota` | `admin/superadmin/evaluasi-kuota/index` | P09 | Selesai | Terhubung | Menunggu Uji | Evaluasi kuota & pembatalan peminatan |
| HW-42 | `/admin/tagihan/tanpa-jatuh-tempo` | `admin/superadmin/tagihan/tanpa-jatuh-tempo` | P05 | Selesai | Terhubung | Disetujui | Tagihan tanpa jatuh tempo |
| HW-43 | `/admin/tagihan`, `/admin/tagihan/{kode_referensi}` | `admin/superadmin/tagihan/{index,show}` | P05 | Selesai | Terhubung | Disetujui | Cari & koreksi tagihan |
| HW-44 | `/admin/akun` | `admin/superadmin/akun/index` | P02 | Selesai | Terhubung | Disetujui | Akun & role admin (Super Admin) |
| HW-45 | `/admin/audit-log` | `admin/superadmin/audit-log/index` | P12 | Selesai | Terhubung | Menunggu Uji | Audit log (hanya baca) |
| HW-46 | `/admin/cms` | `admin/superadmin/cms/index` | P08 | Selesai | Terhubung | Disetujui | CMS landing page (Super Admin) |
| HW-47 | `/admin/pengaturan` | `admin/superadmin/pengaturan/index` | P12 | Selesai | Terhubung | Menunggu Uji | Pengaturan sistem (parameter NFR-40) |
| HW-48 | `/admin/kriteria-checklist` | `admin/superadmin/kriteria-checklist/index` | P12 | Selesai | Terhubung | Menunggu Uji | Kriteria checklist dokumen |
| HW-49 | — (halaman galat) | `errors/403` | P00 | Selesai | Terhubung | Disetujui | 403 Tidak berhak; preview `/_preview/hw-49` |
| HW-50 | — (halaman galat) | `errors/404` | P00 | Selesai | Terhubung | Disetujui | 404 Tidak ditemukan; preview `/_preview/hw-50` |
| HW-51 | — (halaman galat) | `errors/410` | P00 | Selesai | Terhubung | Disetujui | 410 Tautan kedaluwarsa; preview `/_preview/hw-51` |
| HW-52 | — (halaman galat) | `errors/419` | P00 | Selesai | Terhubung | Disetujui | 419 Sesi berakhir; preview `/_preview/hw-52` |
| HW-53 | — (halaman galat) | `errors/429` | P00 | Selesai | Terhubung | Disetujui | 429 Terlalu banyak permintaan; preview `/_preview/hw-53` |
| HW-54 | — (halaman galat) | `errors/500` | P00 | Selesai | Terhubung | Disetujui | 500 Kesalahan server (tanpa detail teknis, NFR-35); preview `/_preview/hw-54` |
| HW-55 | — (halaman galat) | `errors/503` | P00 | Selesai | Terhubung | Disetujui | Pemeliharaan (503); preview `/_preview/hw-55` |
| HW-56 | `/admin/rekening` | `admin/keuangan/rekening/index` | P05 | Selesai | Terhubung | Disetujui | Rekening institusi |

## Komponen FE-0 (`x-pv.*`)

Sumber: Figma "Microcredential - Website", bagian "10 · Komponen layar (web)" (25-11-2026). Galeri: `/_preview/komponen` (`?peran=Admin SILAU` dst.).

| Komponen | Figma | Status | Catatan |
|---|---|---|---|
| `button` (Primary/Secondary/Danger/Link) | PV/Button | Selesai | Danger gaya terang sesuai Figma |
| `badge`, `badge-status`, `chip` | PV/Badge, "Status" | Selesai | pemetaan status di `StatusBadge` |
| `alert` (Info/Warning/Error/Success) | PV/Alert | Selesai | |
| `field` (Input/Select/Textarea + galat) | PV/Field | Selesai | |
| `tab` (+ penanda kelengkapan) | PV/Tab | Selesai | varian Default [ASUMSI] |
| `step` (selesai/aktif/belum) | PV/Step | Selesai | state aktif/belum dari design-memory §7.5 |
| `stat-card` | PV/Stat Card | Selesai | |
| `page-header` | Layar/Judul halaman | Selesai | |
| `header-portal`, `header-publik`, `footer`, `logo` | Layar/Header portal, Layar/Header publik, Layar/Footer | Selesai | tinggi 72px (T-14) |
| `sidebar`, `sidebar-item`, `ikon` (24 ikon) | Layar/Sidebar (5 peran), Layar/Menu item, Ikon/* | Selesai | menu per peran dari Figma; Super Admin + Data Pendaftaran, Arsip Periode, Notifikasi, Profil (T-14) |
| `kartu-galat` | Layar/Kartu galat | Selesai | HW-49–55 |
| `empty-state` | — | Selesai | design-memory §6.3 |
| `tabel`, `paginasi`, `dialog` | tidak ada sebagai komponen | Selesai | dibuat bersama HW-44 (A-80), dipakai ulang di halaman admin |
| `unggah-berkas` (upload-area), `panel-pendaftaran` | tidak ada sebagai komponen | Selesai | HW-14–16, HW-18 |
| *Document viewer*, *toast* | tidak ada sebagai komponen | Tidak dibuat sebagai komponen | viewer langsung di HW-26 (T-24 (4)); pesan memakai `alert` + flash sesi |
| Layout `publik`, `auth`, `portal` | — | Selesai | `auth` = header publik + isi tengah + footer (Figma HW-49) |
