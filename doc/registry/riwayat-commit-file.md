# Daftar File per Commit (P00–P12)

Lampiran [riwayat-commit.md](riwayat-commit.md): file yang masuk di setiap commit riwayat baru untuk repo baru (sampai branch `docs/pembaruan-dokumen` → `3982d68`, belum di-push).
Dibuat otomatis dari `git show --name-status` pada 2 Desember 2026. Status: **tambah** = file baru, **ubah** = file diubah, **hapus** = file dihapus.
Kalau commit dibuat ulang manual: `git add` persis file di tabel tiap commit, dengan isi file pada commit tersebut (`git show <hash>:<file>`), bukan isi akhir.

---

## `feat/p00-fondasi`

### 1. `7f6cfd2` · 02-12-2026 08:47 WIB

**chore(p00): inisialisasi proyek Laravel 13 dan konfigurasi dasar** — 103 file (103 tambah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `.editorconfig` |
| tambah | `.env.example` |
| tambah | `.gitattributes` |
| tambah | `.gitignore` |
| tambah | `CLAUDE.md` |
| tambah | `README.md` |
| tambah | `TABEL-DI-LUAR-ERD.md` |
| tambah | `app/Http/Controllers/Controller.php` |
| tambah | `app/Providers/AppServiceProvider.php` |
| tambah | `artisan` |
| tambah | `bootstrap/app.php` |
| tambah | `bootstrap/cache/.gitignore` |
| tambah | `bootstrap/providers.php` |
| tambah | `composer.json` |
| tambah | `composer.lock` |
| tambah | `config/app.php` |
| tambah | `config/auth.php` |
| tambah | `config/cache.php` |
| tambah | `config/database.php` |
| tambah | `config/filesystems.php` |
| tambah | `config/logging.php` |
| tambah | `config/mail.php` |
| tambah | `config/queue.php` |
| tambah | `config/services.php` |
| tambah | `config/session.php` |
| tambah | `lang/id/auth.php` |
| tambah | `lang/id/passwords.php` |
| tambah | `lang/id/validation.php` |
| tambah | `package-lock.json` |
| tambah | `package.json` |
| tambah | `phpstan.neon` |
| tambah | `phpunit.xml` |
| tambah | `pint.json` |
| tambah | `public/.htaccess` |
| tambah | `public/favicon.ico` |
| tambah | `public/images/ikon-galat.svg` |
| tambah | `public/images/ikon/alert.svg` |
| tambah | `public/images/ikon/archive.svg` |
| tambah | `public/images/ikon/arrow-left.svg` |
| tambah | `public/images/ikon/bank.svg` |
| tambah | `public/images/ikon/bantuan.svg` |
| tambah | `public/images/ikon/bell.svg` |
| tambah | `public/images/ikon/book-open.svg` |
| tambah | `public/images/ikon/calendar.svg` |
| tambah | `public/images/ikon/card.svg` |
| tambah | `public/images/ikon/cari.svg` |
| tambah | `public/images/ikon/centang.svg` |
| tambah | `public/images/ikon/chart.svg` |
| tambah | `public/images/ikon/chevron-bawah.svg` |
| tambah | `public/images/ikon/chevron-kanan.svg` |
| tambah | `public/images/ikon/circle-alert.svg` |
| tambah | `public/images/ikon/circle-check.svg` |
| tambah | `public/images/ikon/coins.svg` |
| tambah | `public/images/ikon/file.svg` |
| tambah | `public/images/ikon/filecheck.svg` |
| tambah | `public/images/ikon/gauge.svg` |
| tambah | `public/images/ikon/handshake.svg` |
| tambah | `public/images/ikon/history.svg` |
| tambah | `public/images/ikon/home.svg` |
| tambah | `public/images/ikon/info.svg` |
| tambah | `public/images/ikon/key-round.svg` |
| tambah | `public/images/ikon/kunci.svg` |
| tambah | `public/images/ikon/layers-tumpuk.svg` |
| tambah | `public/images/ikon/layers.svg` |
| tambah | `public/images/ikon/layout.svg` |
| tambah | `public/images/ikon/listcheck.svg` |
| tambah | `public/images/ikon/mail.svg` |
| tambah | `public/images/ikon/mata-tertutup.svg` |
| tambah | `public/images/ikon/refresh.svg` |
| tambah | `public/images/ikon/refund.svg` |
| tambah | `public/images/ikon/report.svg` |
| tambah | `public/images/ikon/settings.svg` |
| tambah | `public/images/ikon/shield-check.svg` |
| tambah | `public/images/ikon/tag.svg` |
| tambah | `public/images/ikon/tambah.svg` |
| tambah | `public/images/ikon/titik-tiga.svg` |
| tambah | `public/images/ikon/user-round.svg` |
| tambah | `public/images/ikon/user.svg` |
| tambah | `public/images/ikon/users-total.svg` |
| tambah | `public/images/ikon/users.svg` |
| tambah | `public/images/ikon/x.svg` |
| tambah | `public/images/logo-polibatam-verify.png` |
| tambah | `public/images/notifikasi.svg` |
| tambah | `public/index.php` |
| tambah | `public/robots.txt` |
| tambah | `resources/css/app.css` |
| tambah | `resources/css/pdf.css` |
| tambah | `resources/js/app.js` |
| tambah | `resources/js/bootstrap.js` |
| tambah | `routes/console.php` |
| tambah | `routes/preview.php` |
| tambah | `routes/web.php` |
| tambah | `storage/app/.gitignore` |
| tambah | `storage/app/private/.gitignore` |
| tambah | `storage/app/public/.gitignore` |
| tambah | `storage/framework/.gitignore` |
| tambah | `storage/framework/cache/.gitignore` |
| tambah | `storage/framework/cache/data/.gitignore` |
| tambah | `storage/framework/sessions/.gitignore` |
| tambah | `storage/framework/testing/.gitignore` |
| tambah | `storage/framework/views/.gitignore` |
| tambah | `storage/logs/.gitignore` |
| tambah | `vite.config.js` |

</details>

### 2. `225b0ff` · 02-12-2026 10:18 WIB

**feat(p00): paket basis data, migration, dan skrip operasional** — 36 file (36 tambah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `app/Support/Database/BerkasSql.php` |
| tambah | `database/.gitignore` |
| tambah | `database/factories/UserFactory.php` |
| tambah | `database/migrations/2026_11_25_000001_skema_tabel.php` |
| tambah | `database/migrations/2026_11_25_000002_view_laporan.php` |
| tambah | `database/migrations/2026_11_25_000003_trigger_integritas.php` |
| tambah | `database/migrations/2026_11_25_000004_rekening_institusis.php` |
| tambah | `database/migrations/2026_11_26_000005_hapus_kuota_maksimum.php` |
| tambah | `database/migrations/lokal/2026_11_25_100000_create_telescope_entries_table.php` |
| tambah | `database/paket-db/README.md` |
| tambah | `database/paket-db/ops/backup-db.ps1` |
| tambah | `database/paket-db/ops/backup-db.sh` |
| tambah | `database/paket-db/ops/backup.cnf.example` |
| tambah | `database/paket-db/ops/dba.cnf.example` |
| tambah | `database/paket-db/ops/env.database.example` |
| tambah | `database/paket-db/ops/my.ini.baseline` |
| tambah | `database/paket-db/ops/restore-db.ps1` |
| tambah | `database/paket-db/sql/00_provisioning_akun.sql` |
| tambah | `database/paket-db/sql/01_skema_tabel.sql` |
| tambah | `database/paket-db/sql/01b_rekening_institusi.sql` |
| tambah | `database/paket-db/sql/01c_hapus_kuota_maksimum.sql` |
| tambah | `database/paket-db/sql/02_view.sql` |
| tambah | `database/paket-db/sql/03_trigger.sql` |
| tambah | `database/paket-db/sql/04_seed_data_awal.sql` |
| tambah | `database/paket-db/sql/05_grants_dan_kunci.sql` |
| tambah | `database/paket-db/sql/06_seed_dummy_lokal.sql` |
| tambah | `database/paket-db/sql/07_akun_tes_lokal.sql` |
| tambah | `database/paket-db/sql/08_grants_telescope_lokal.sql` |
| tambah | `database/paket-db/uji/01_cek_akun_dan_grants.sql` |
| tambah | `database/paket-db/uji/02_uji_pv_app_allow_deny.sql` |
| tambah | `database/paket-db/uji/03_uji_pv_report_view.sql` |
| tambah | `database/paket-db/uji/04_uji_integritas_dba.sql` |
| tambah | `database/paket-db/uji/05_transaksi_commit_rollback.sql` |
| tambah | `database/paket-db/uji/06_verifikasi_restore.sql` |
| tambah | `database/paket-db/uji/07_locking_dua_sesi.md` |
| tambah | `database/seeders/DatabaseSeeder.php` |

</details>

### 3. `3c2f687` · 02-12-2026 13:22 WIB

**feat(p00): komponen UI, layout, halaman sistem, dan pratinjau desain** — 71 file (71 tambah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `app/Support/Preview/PreviewController.php` |
| tambah | `app/Support/Ui/Format.php` |
| tambah | `app/Support/Ui/PortalContext.php` |
| tambah | `app/Support/Ui/StatusBadge.php` |
| tambah | `resources/preview/hw-05.php` |
| tambah | `resources/preview/hw-06.php` |
| tambah | `resources/preview/hw-07.php` |
| tambah | `resources/preview/hw-08.php` |
| tambah | `resources/preview/hw-09.php` |
| tambah | `resources/preview/hw-10.php` |
| tambah | `resources/preview/hw-11.php` |
| tambah | `resources/preview/hw-12.php` |
| tambah | `resources/preview/hw-13.php` |
| tambah | `resources/preview/hw-14.php` |
| tambah | `resources/preview/hw-15.php` |
| tambah | `resources/preview/hw-16.php` |
| tambah | `resources/preview/hw-20.php` |
| tambah | `resources/preview/hw-25.php` |
| tambah | `resources/preview/hw-26.php` |
| tambah | `resources/preview/hw-44.php` |
| tambah | `resources/preview/hw-49.php` |
| tambah | `resources/preview/hw-50.php` |
| tambah | `resources/preview/hw-51.php` |
| tambah | `resources/preview/hw-52.php` |
| tambah | `resources/preview/hw-53.php` |
| tambah | `resources/preview/hw-54.php` |
| tambah | `resources/preview/hw-55.php` |
| tambah | `resources/views/components/pv/alert.blade.php` |
| tambah | `resources/views/components/pv/badge-status.blade.php` |
| tambah | `resources/views/components/pv/badge.blade.php` |
| tambah | `resources/views/components/pv/branding-auth.blade.php` |
| tambah | `resources/views/components/pv/button.blade.php` |
| tambah | `resources/views/components/pv/chip.blade.php` |
| tambah | `resources/views/components/pv/daftar-info.blade.php` |
| tambah | `resources/views/components/pv/dialog.blade.php` |
| tambah | `resources/views/components/pv/empty-state.blade.php` |
| tambah | `resources/views/components/pv/field.blade.php` |
| tambah | `resources/views/components/pv/footer.blade.php` |
| tambah | `resources/views/components/pv/header-portal.blade.php` |
| tambah | `resources/views/components/pv/header-publik.blade.php` |
| tambah | `resources/views/components/pv/ikon.blade.php` |
| tambah | `resources/views/components/pv/kartu-auth.blade.php` |
| tambah | `resources/views/components/pv/kartu-galat.blade.php` |
| tambah | `resources/views/components/pv/logo.blade.php` |
| tambah | `resources/views/components/pv/page-header.blade.php` |
| tambah | `resources/views/components/pv/paginasi.blade.php` |
| tambah | `resources/views/components/pv/panel-pendaftaran.blade.php` |
| tambah | `resources/views/components/pv/panel.blade.php` |
| tambah | `resources/views/components/pv/pilihan-auth.blade.php` |
| tambah | `resources/views/components/pv/sidebar-item.blade.php` |
| tambah | `resources/views/components/pv/sidebar.blade.php` |
| tambah | `resources/views/components/pv/stat-card.blade.php` |
| tambah | `resources/views/components/pv/step.blade.php` |
| tambah | `resources/views/components/pv/tab.blade.php` |
| tambah | `resources/views/components/pv/tabel.blade.php` |
| tambah | `resources/views/components/pv/unggah-berkas.blade.php` |
| tambah | `resources/views/errors/403.blade.php` |
| tambah | `resources/views/errors/404.blade.php` |
| tambah | `resources/views/errors/410.blade.php` |
| tambah | `resources/views/errors/419.blade.php` |
| tambah | `resources/views/errors/429.blade.php` |
| tambah | `resources/views/errors/500.blade.php` |
| tambah | `resources/views/errors/503.blade.php` |
| tambah | `resources/views/layouts/auth.blade.php` |
| tambah | `resources/views/layouts/partials/head.blade.php` |
| tambah | `resources/views/layouts/portal.blade.php` |
| tambah | `resources/views/layouts/publik.blade.php` |
| tambah | `resources/views/preview/index.blade.php` |
| tambah | `resources/views/preview/komponen.blade.php` |
| tambah | `resources/views/stub/dasbor.blade.php` |
| tambah | `resources/views/welcome.blade.php` |

</details>

### 4. `2216b1f` · 02-12-2026 15:04 WIB

**docs(p00): dokumen analisis dan desain sistem** — 24 file (24 tambah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `doc/PRD-CLAUDE-CODE.md` |
| tambah | `doc/activity-diagram.md` |
| tambah | `doc/arsitektur-teknologi.md` |
| tambah | `doc/class-diagram.md` |
| tambah | `doc/daftar halaman web.md` |
| tambah | `doc/daftar-halaman-mobile.md` |
| tambah | `doc/design-memory.md` |
| tambah | `doc/deskripsi-singkat-project.md` |
| tambah | `doc/erd.md` |
| tambah | `doc/gantt-chart.md` |
| tambah | `doc/implementasi-basis-data.md` |
| tambah | `doc/keamanan-basis-data.md` |
| tambah | `doc/keputusan-klasifikasi-scope.md` |
| tambah | `doc/pain-points.md` |
| tambah | `doc/pedoman-microcredential.md` |
| tambah | `doc/registry/progres.md` |
| tambah | `doc/registry/temuan.md` |
| tambah | `doc/review-desain-figma.md` |
| tambah | `doc/sequence-diagram.md` |
| tambah | `doc/srs-fr-br.md` |
| tambah | `doc/srs-nfr.md` |
| tambah | `doc/use-case.md` |
| tambah | `doc/user stories.md` |
| tambah | `doc/user-personas.md` |

</details>

### 5. `0ddb133` · 02-12-2026 16:39 WIB

**test(p00): uji konfigurasi, skema, dan pengaturan** — 10 file (10 tambah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `doc/uji/P00.md` |
| tambah | `tests/Contract/FixtureTest.php` |
| tambah | `tests/Feature/P00/KonfigurasiTest.php` |
| tambah | `tests/Feature/P00/PengaturanTest.php` |
| tambah | `tests/Feature/P00/SkemaTest.php` |
| tambah | `tests/Pest.php` |
| tambah | `tests/TestCase.php` |
| tambah | `tests/Unit/FormatTest.php` |
| tambah | `tests/Unit/PortalContextTest.php` |
| tambah | `tests/Unit/StatusBadgeTest.php` |

</details>

## `feat/p01-layanan-inti`

### 6. `dbf0ff3` · 03-12-2026 09:21 WIB

**feat(p01): layanan inti, model domain, dan state machine** — 63 file (63 tambah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `app/Console/Commands/VerifikasiHashAudit.php` |
| tambah | `app/Exceptions/SudahDiverifikasi.php` |
| tambah | `app/Exceptions/TransisiTidakSah.php` |
| tambah | `app/Models/ArsipPeriode.php` |
| tambah | `app/Models/AuditLog.php` |
| tambah | `app/Models/Dokumen.php` |
| tambah | `app/Models/DokumenVersi.php` |
| tambah | `app/Models/KriteriaChecklist.php` |
| tambah | `app/Models/Peminatan.php` |
| tambah | `app/Models/PeminatanPeriode.php` |
| tambah | `app/Models/Pendaftaran.php` |
| tambah | `app/Models/PeriodePendaftaran.php` |
| tambah | `app/Models/PesertaDidik.php` |
| tambah | `app/Models/Refund.php` |
| tambah | `app/Models/RekeningInstitusi.php` |
| tambah | `app/Models/Tagihan.php` |
| tambah | `app/Models/Track.php` |
| tambah | `app/Models/User.php` |
| tambah | `app/Models/VerifikasiDokumen.php` |
| tambah | `app/Notifications/Pemberitahuan.php` |
| tambah | `app/Services/AuditLogger.php` |
| tambah | `app/Services/CekVersiData.php` |
| tambah | `app/Services/NikHasher.php` |
| tambah | `app/Services/Notifier.php` |
| tambah | `app/Services/Pengaturan.php` |
| tambah | `app/States/ArsipPeriode/Diproses.php` |
| tambah | `app/States/ArsipPeriode/Gagal.php` |
| tambah | `app/States/ArsipPeriode/StatusArsipPeriode.php` |
| tambah | `app/States/ArsipPeriode/Tersedia.php` |
| tambah | `app/States/Dokumen/Ditolak.php` |
| tambah | `app/States/Dokumen/MenungguVerifikasi.php` |
| tambah | `app/States/Dokumen/StatusDokumen.php` |
| tambah | `app/States/Dokumen/Valid.php` |
| tambah | `app/States/Pendaftaran/Diajukan.php` |
| tambah | `app/States/Pendaftaran/Dibatalkan.php` |
| tambah | `app/States/Pendaftaran/Draf.php` |
| tambah | `app/States/Pendaftaran/MasukKuota.php` |
| tambah | `app/States/Pendaftaran/NpdTerbit.php` |
| tambah | `app/States/Pendaftaran/PerluRevisi.php` |
| tambah | `app/States/Pendaftaran/StatusPendaftaran.php` |
| tambah | `app/States/PesertaDidik/Aktif.php` |
| tambah | `app/States/PesertaDidik/BelumAktif.php` |
| tambah | `app/States/PesertaDidik/Dibatalkan.php` |
| tambah | `app/States/PesertaDidik/SelesaiMasaProgram.php` |
| tambah | `app/States/PesertaDidik/StatusPesertaDidik.php` |
| tambah | `app/States/PesertaDidik/Tertahan.php` |
| tambah | `app/States/Refund/Diproses.php` |
| tambah | `app/States/Refund/Ditolak.php` |
| tambah | `app/States/Refund/MenungguDataRekening.php` |
| tambah | `app/States/Refund/Selesai.php` |
| tambah | `app/States/Refund/StatusRefund.php` |
| tambah | `app/States/RekeningInstitusi/Aktif.php` |
| tambah | `app/States/RekeningInstitusi/Nonaktif.php` |
| tambah | `app/States/RekeningInstitusi/StatusRekeningInstitusi.php` |
| tambah | `app/States/Tagihan/BelumBayar.php` |
| tambah | `app/States/Tagihan/Dibatalkan.php` |
| tambah | `app/States/Tagihan/Ditolak.php` |
| tambah | `app/States/Tagihan/Lunas.php` |
| tambah | `app/States/Tagihan/MenungguVerifikasi.php` |
| tambah | `app/States/Tagihan/StatusTagihan.php` |
| tambah | `app/Support/Http/PenanganGalat.php` |
| tambah | `app/Support/Log/PasangSamaran.php` |
| tambah | `app/Support/Log/Samarkan.php` |

</details>

### 7. `4a23ae3` · 03-12-2026 15:46 WIB

**test(p01): uji layanan inti dan state machine** — 8 file (8 tambah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `doc/uji/P01.md` |
| tambah | `tests/Feature/P01/AuditLoggerTest.php` |
| tambah | `tests/Feature/P01/CekVersiDataTest.php` |
| tambah | `tests/Feature/P01/NikHasherTest.php` |
| tambah | `tests/Feature/P01/NotifierTest.php` |
| tambah | `tests/Feature/P01/PenanganGalatTest.php` |
| tambah | `tests/Feature/P01/SamaranLogTest.php` |
| tambah | `tests/Feature/P01/StateMachineTest.php` |

</details>

## `feat/p02-akun-akses`

### 8. `87c05b8` · 04-12-2026 09:05 WIB

**feat(p02): akun, autentikasi, 2FA, dan RBAC** — 16 file (16 tambah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `app/Actions/Akun/AturanPassword.php` |
| tambah | `app/Actions/Akun/BuatAkunPeserta.php` |
| tambah | `app/Actions/Akun/KelolaAkunAdmin.php` |
| tambah | `app/Actions/Akun/PeriksaKredensial.php` |
| tambah | `app/Actions/Akun/ResetPasswordPengguna.php` |
| tambah | `app/Http/Middleware/BatasiPermintaanSensitif.php` |
| tambah | `app/Http/Middleware/JagaSesi.php` |
| tambah | `app/Notifications/Akun/TautanResetPassword.php` |
| tambah | `app/Notifications/Akun/UndanganAktivasi.php` |
| tambah | `app/Notifications/Akun/VerifikasiEmail.php` |
| tambah | `app/Providers/FortifyServiceProvider.php` |
| tambah | `app/Queries/AkunAdminQuery.php` |
| tambah | `app/Services/CabutAkses.php` |
| tambah | `app/Services/KunciLogin.php` |
| tambah | `app/Support/Http/ArahPortal.php` |
| tambah | `config/fortify.php` |

</details>

### 9. `e551912` · 04-12-2026 13:37 WIB

**feat(p02): halaman autentikasi, profil, dan kelola akun admin** — 14 file (14 tambah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `app/Http/Controllers/Web/Akun/ProfilController.php` |
| tambah | `app/Http/Controllers/Web/Auth/AktivasiController.php` |
| tambah | `app/Http/Controllers/Web/Auth/MasukDuaFaktor.php` |
| tambah | `app/Http/Controllers/Web/Auth/TantanganDuaFaktorController.php` |
| tambah | `app/Http/Controllers/Web/SuperAdmin/AkunController.php` |
| tambah | `resources/views/admin/superadmin/akun/index.blade.php` |
| tambah | `resources/views/akun/profil.blade.php` |
| tambah | `resources/views/auth/aktivasi.blade.php` |
| tambah | `resources/views/auth/forgot-password.blade.php` |
| tambah | `resources/views/auth/login.blade.php` |
| tambah | `resources/views/auth/register.blade.php` |
| tambah | `resources/views/auth/reset-password.blade.php` |
| tambah | `resources/views/auth/two-factor.blade.php` |
| tambah | `resources/views/auth/verify-email.blade.php` |

</details>

### 10. `720abce` · 04-12-2026 16:21 WIB

**test(p02): uji registrasi, login, 2FA, dan akun admin** — 8 file (8 tambah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `doc/uji/P02.md` |
| tambah | `tests/Feature/P02/AktivasiTest.php` |
| tambah | `tests/Feature/P02/AkunAdminTest.php` |
| tambah | `tests/Feature/P02/DuaFaktorTest.php` |
| tambah | `tests/Feature/P02/LoginTest.php` |
| tambah | `tests/Feature/P02/RegistrasiTest.php` |
| tambah | `tests/Feature/P02/ResetPasswordTest.php` |
| tambah | `tests/Feature/P02/SesiDanProfilTest.php` |

</details>

## `feat/p03-pendaftaran`

### 11. `8758a6e` · 05-12-2026 09:12 WIB

**feat(p03): draf, formulir, dan unggah berkas pendaftaran** — 10 file (10 tambah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `app/Actions/Pendaftaran/AjukanFormulir.php` |
| tambah | `app/Actions/Pendaftaran/HapusDokumen.php` |
| tambah | `app/Actions/Pendaftaran/PilihPeminatan.php` |
| tambah | `app/Actions/Pendaftaran/SimpanDraf.php` |
| tambah | `app/Actions/Pendaftaran/UnggahDokumen.php` |
| tambah | `app/Events/FormulirDiajukan.php` |
| tambah | `app/Http/Requests/Peserta/SimpanDrafRequest.php` |
| tambah | `app/Http/Requests/Peserta/UnggahDokumenRequest.php` |
| tambah | `app/Policies/PendaftaranPolicy.php` |
| tambah | `app/Services/NomorPendaftaranGenerator.php` |

</details>

### 12. `cf574ee` · 05-12-2026 13:58 WIB

**feat(p03): halaman peserta, status tracker, dan kartu pendaftar** — 16 file (16 tambah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `app/Http/Controllers/Web/Peserta/BerkasController.php` |
| tambah | `app/Http/Controllers/Web/Peserta/DasborController.php` |
| tambah | `app/Http/Controllers/Web/Peserta/NotifikasiController.php` |
| tambah | `app/Http/Controllers/Web/Peserta/PendaftaranController.php` |
| tambah | `app/Support/Ui/TampilanPendaftaran.php` |
| tambah | `resources/views/pdf/kartu-pendaftar.blade.php` |
| tambah | `resources/views/peserta/dasbor.blade.php` |
| tambah | `resources/views/peserta/notifikasi.blade.php` |
| tambah | `resources/views/peserta/partials/aktivitas.blade.php` |
| tambah | `resources/views/peserta/partials/tracker.blade.php` |
| tambah | `resources/views/peserta/pendaftaran/berkas.blade.php` |
| tambah | `resources/views/peserta/pendaftaran/formulir.blade.php` |
| tambah | `resources/views/peserta/pendaftaran/partials/berkas-terunggah.blade.php` |
| tambah | `resources/views/peserta/pendaftaran/partials/kaki-formulir.blade.php` |
| tambah | `resources/views/peserta/pendaftaran/pilih-peminatan.blade.php` |
| tambah | `resources/views/peserta/status.blade.php` |

</details>

### 13. `f9092f3` · 05-12-2026 16:33 WIB

**test(p03): uji pendaftaran, dokumen, dan dasbor peserta** — 4 file (4 tambah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `doc/uji/P03.md` |
| tambah | `tests/Feature/P03/DasborDanNotifikasiTest.php` |
| tambah | `tests/Feature/P03/DokumenTest.php` |
| tambah | `tests/Feature/P03/PendaftaranTest.php` |

</details>

## `feat/p04-verifikasi-berkas`

### 14. `6c4b223` · 06-12-2026 09:28 WIB

**feat(p04): verifikasi berkas, penutupan periode, dan pembatalan kedaluwarsa** — 8 file (8 tambah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `app/Actions/Pendaftaran/BatalkanKedaluwarsa.php` |
| tambah | `app/Actions/Pendaftaran/SelesaikanVerifikasi.php` |
| tambah | `app/Actions/Pendaftaran/VerifikasiDokumen.php` |
| tambah | `app/Actions/Periode/TutupPeriode.php` |
| tambah | `app/Console/Commands/BatalkanPendaftaranKedaluwarsa.php` |
| tambah | `app/Console/Commands/TutupPeriodePendaftaran.php` |
| tambah | `app/Events/PeriodeDitutup.php` |
| tambah | `app/Queries/AntreanVerifikasiQuery.php` |

</details>

### 15. `53f8034` · 06-12-2026 13:44 WIB

**feat(p04): halaman antrean dan detail verifikasi berkas** — 3 file (3 tambah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `app/Http/Controllers/Web/Silau/VerifikasiBerkasController.php` |
| tambah | `resources/views/admin/silau/verifikasi-berkas/index.blade.php` |
| tambah | `resources/views/admin/silau/verifikasi-berkas/show.blade.php` |

</details>

### 16. `709ca02` · 06-12-2026 16:10 WIB

**test(p04): uji verifikasi berkas dan tugas terjadwal** — 3 file (3 tambah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `doc/uji/P04.md` |
| tambah | `tests/Feature/P04/TerjadwalTest.php` |
| tambah | `tests/Feature/P04/VerifikasiBerkasTest.php` |

</details>

## `feat/p05-tagihan-pembayaran`

### 17. `63de3d8` · 07-12-2026 09:16 WIB

**feat(p05): tagihan, kode unik, verifikasi pembayaran, dan NPD** — 31 file (11 ubah, 20 tambah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| ubah | `app/Actions/Pendaftaran/PilihPeminatan.php` |
| tambah | `app/Actions/Tagihan/KelolaRekening.php` |
| tambah | `app/Actions/Tagihan/KoreksiLunas.php` |
| tambah | `app/Actions/Tagihan/TerbitkanNpd.php` |
| tambah | `app/Actions/Tagihan/TerbitkanTagihan.php` |
| tambah | `app/Actions/Tagihan/TetapkanJatuhTempo.php` |
| tambah | `app/Actions/Tagihan/UnggahBukti.php` |
| tambah | `app/Actions/Tagihan/VerifikasiPembayaran.php` |
| tambah | `app/Console/Commands/CekTagihanTanpaJatuhTempo.php` |
| ubah | `app/Events/FormulirDiajukan.php` |
| tambah | `app/Exports/RekapKeuanganExport.php` |
| tambah | `app/Listeners/TerbitkanTagihanFormulir.php` |
| tambah | `app/Models/BuktiPembayaran.php` |
| ubah | `app/Models/Pendaftaran.php` |
| tambah | `app/Models/PeriodeAkademik.php` |
| ubah | `app/Models/PesertaDidik.php` |
| ubah | `app/Models/RekeningInstitusi.php` |
| ubah | `app/Models/Tagihan.php` |
| tambah | `app/Models/Tarif.php` |
| tambah | `app/Queries/AntreanPembayaranQuery.php` |
| ubah | `app/Queries/AntreanVerifikasiQuery.php` |
| tambah | `app/Queries/RekapKeuanganQuery.php` |
| tambah | `app/Services/KodeUnikGenerator.php` |
| ubah | `app/Services/NomorPendaftaranGenerator.php` |
| ubah | `app/Services/Notifier.php` |
| tambah | `app/Services/Penghitung.php` |
| tambah | `app/Services/TarifResolver.php` |
| tambah | `database/migrations/2026_11_26_000006_tagihan_snapshot_pengiriman.php` |
| tambah | `database/paket-db/sql/01d_tagihan_snapshot_pengiriman.sql` |
| ubah | `database/paket-db/sql/06_seed_dummy_lokal.sql` |
| ubah | `routes/console.php` |

</details>

### 18. `84ae5d0` · 07-12-2026 13:52 WIB

**feat(p05): halaman tagihan peserta, verifikasi pembayaran, rekap, dan rekening** — 32 file (25 tambah, 7 ubah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `app/Http/Controllers/Web/Keuangan/RekapController.php` |
| tambah | `app/Http/Controllers/Web/Keuangan/RekeningController.php` |
| tambah | `app/Http/Controllers/Web/Keuangan/VerifikasiPembayaranController.php` |
| ubah | `app/Http/Controllers/Web/Peserta/DasborController.php` |
| ubah | `app/Http/Controllers/Web/Peserta/PendaftaranController.php` |
| tambah | `app/Http/Controllers/Web/Peserta/TagihanController.php` |
| tambah | `app/Http/Controllers/Web/SuperAdmin/TagihanController.php` |
| tambah | `app/Http/Requests/Peserta/UnggahBuktiRequest.php` |
| ubah | `app/Support/Ui/PortalContext.php` |
| ubah | `app/Support/Ui/TampilanPendaftaran.php` |
| tambah | `app/Support/Ui/TampilanTagihan.php` |
| ubah | `resources/preview/hw-13.php` |
| tambah | `resources/preview/hw-17.php` |
| tambah | `resources/preview/hw-18.php` |
| tambah | `resources/preview/hw-28.php` |
| tambah | `resources/preview/hw-29.php` |
| tambah | `resources/preview/hw-32.php` |
| tambah | `resources/preview/hw-42.php` |
| tambah | `resources/preview/hw-43.php` |
| tambah | `resources/preview/hw-56.php` |
| tambah | `resources/views/admin/keuangan/rekap/index.blade.php` |
| tambah | `resources/views/admin/keuangan/rekening/index.blade.php` |
| tambah | `resources/views/admin/keuangan/verifikasi-pembayaran/index.blade.php` |
| tambah | `resources/views/admin/keuangan/verifikasi-pembayaran/show.blade.php` |
| tambah | `resources/views/admin/superadmin/tagihan/index.blade.php` |
| tambah | `resources/views/admin/superadmin/tagihan/show.blade.php` |
| tambah | `resources/views/admin/superadmin/tagihan/tanpa-jatuh-tempo.blade.php` |
| tambah | `resources/views/pdf/rekap-keuangan.blade.php` |
| ubah | `resources/views/peserta/dasbor.blade.php` |
| tambah | `resources/views/peserta/tagihan/index.blade.php` |
| tambah | `resources/views/peserta/tagihan/show.blade.php` |
| ubah | `routes/web.php` |

</details>

### 19. `984ed6d` · 07-12-2026 16:27 WIB

**test(p05): uji tagihan dan pembayaran** — 3 file (2 tambah, 1 ubah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `tests/Feature/P05/PembayaranTest.php` |
| tambah | `tests/Feature/P05/TagihanTest.php` |
| ubah | `tests/Pest.php` |

</details>

## `feat/p06-api-v1`

### 20. `3f9acb7` · 08-12-2026 09:34 WIB

**feat(p06): REST API v1 untuk aplikasi mobile admin** — 14 file (6 ubah, 8 tambah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| ubah | `.gitignore` |
| tambah | `app/Actions/Akun/CekKodeDuaFaktor.php` |
| tambah | `app/Actions/Akun/MasukMobile.php` |
| tambah | `app/Http/Controllers/Api/V1/ApiController.php` |
| tambah | `app/Http/Controllers/Api/V1/AuthController.php` |
| tambah | `app/Http/Controllers/Api/V1/UmumController.php` |
| tambah | `app/Http/Controllers/Api/V1/VerifikasiBerkasController.php` |
| tambah | `app/Http/Controllers/Api/V1/VerifikasiPembayaranController.php` |
| ubah | `app/Http/Controllers/Web/Auth/TantanganDuaFaktorController.php` |
| ubah | `app/Http/Middleware/BatasiPermintaanSensitif.php` |
| ubah | `app/Models/User.php` |
| ubah | `app/Support/Http/PenanganGalat.php` |
| ubah | `bootstrap/app.php` |
| tambah | `routes/api.php` |

</details>

### 21. `d35a0d1` · 08-12-2026 13:15 WIB

**docs(p06): dokumentasi API (Scribe) dan koleksi Postman** — 22 file (22 tambah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `.scribe/.filehashes` |
| tambah | `.scribe/auth.md` |
| tambah | `.scribe/endpoints.cache/00.yaml` |
| tambah | `.scribe/endpoints.cache/01.yaml` |
| tambah | `.scribe/endpoints.cache/02.yaml` |
| tambah | `.scribe/endpoints.cache/03.yaml` |
| tambah | `.scribe/endpoints/00.yaml` |
| tambah | `.scribe/endpoints/01.yaml` |
| tambah | `.scribe/endpoints/02.yaml` |
| tambah | `.scribe/endpoints/03.yaml` |
| tambah | `.scribe/endpoints/custom.0.yaml` |
| tambah | `.scribe/intro.md` |
| tambah | `config/scribe.php` |
| tambah | `postman/collection.json` |
| tambah | `postman/css/theme-default.print.css` |
| tambah | `postman/css/theme-default.style.css` |
| tambah | `postman/images/navbar.png` |
| tambah | `postman/index.html` |
| tambah | `postman/js/theme-default-5.11.0.js` |
| tambah | `postman/openapi.yaml` |
| tambah | `postman/uji-p06.postman_collection.json` |
| tambah | `postman/uji-p06.postman_environment.example.json` |

</details>

### 22. `35508e8` · 08-12-2026 15:41 WIB

**test(p06): uji autentikasi dan verifikasi API** — 3 file (3 tambah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `doc/uji/P06.md` |
| tambah | `tests/Feature/P06/AuthApiTest.php` |
| tambah | `tests/Feature/P06/VerifikasiApiTest.php` |

</details>

### 23. `b754233` · 08-12-2026 16:58 WIB

**docs: perbarui registry dan SRS setelah P05-P06** — 6 file (5 ubah, 1 tambah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| ubah | `doc/PRD-CLAUDE-CODE.md` |
| ubah | `doc/registry/progres.md` |
| ubah | `doc/registry/temuan.md` |
| ubah | `doc/srs-fr-br.md` |
| ubah | `doc/uji/P04.md` |
| tambah | `doc/uji/P05.md` |

</details>

## `feat/p07-data-master`

### 24. `0cccbb0` · 09-12-2026 09:19 WIB

**feat(p07): data master track, peminatan, tarif berversi, dan kuota** — 10 file (5 tambah, 5 ubah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `app/Actions/Kuota/AturKuota.php` |
| tambah | `app/Actions/Master/KelolaPeminatan.php` |
| tambah | `app/Actions/Master/KelolaTrack.php` |
| tambah | `app/Actions/Tagihan/SimpanVersiTarif.php` |
| ubah | `app/Models/Peminatan.php` |
| ubah | `app/Models/PeminatanPeriode.php` |
| ubah | `app/Models/Tarif.php` |
| ubah | `app/Models/Track.php` |
| tambah | `app/Queries/KuotaQuery.php` |
| ubah | `database/paket-db/sql/05_grants_dan_kunci.sql` |

</details>

### 25. `8cfff41` · 09-12-2026 13:47 WIB

**feat(p07): halaman portal Admin Track** — 21 file (18 tambah, 3 ubah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `app/Http/Controllers/Web/Track/KuotaController.php` |
| tambah | `app/Http/Controllers/Web/Track/PeminatanController.php` |
| tambah | `app/Http/Controllers/Web/Track/TarifController.php` |
| tambah | `app/Http/Controllers/Web/Track/TrackController.php` |
| ubah | `app/Support/Ui/PortalContext.php` |
| tambah | `public/images/ikon/badge-check.svg` |
| tambah | `public/images/ikon/hapus.svg` |
| tambah | `public/images/ikon/ubah.svg` |
| tambah | `resources/preview/hw-33.php` |
| tambah | `resources/preview/hw-34.php` |
| tambah | `resources/preview/hw-35.php` |
| tambah | `resources/preview/hw-36.php` |
| tambah | `resources/preview/hw-37.php` |
| tambah | `resources/views/admin/track/kuota/dasbor.blade.php` |
| tambah | `resources/views/admin/track/kuota/index.blade.php` |
| tambah | `resources/views/admin/track/peminatan/index.blade.php` |
| tambah | `resources/views/admin/track/tarif/index.blade.php` |
| tambah | `resources/views/admin/track/tarif/show.blade.php` |
| tambah | `resources/views/admin/track/track/index.blade.php` |
| ubah | `resources/views/components/pv/header-portal.blade.php` |
| ubah | `routes/web.php` |

</details>

### 26. `3c2bed6` · 09-12-2026 16:22 WIB

**test(p07): uji data master, tarif, dan kuota** — 3 file (3 tambah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `doc/uji/P07.md` |
| tambah | `tests/Feature/P07/DataMasterTest.php` |
| tambah | `tests/Feature/P07/TarifKuotaTest.php` |

</details>

## `feat/p08-publik-cms`

### 27. `60072ff` · 10-12-2026 09:41 WIB

**feat(p08): beranda, katalog peminatan, dan CMS** — 21 file (16 tambah, 4 ubah, 1 hapus)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `app/Actions/Cms/KelolaKontenCms.php` |
| tambah | `app/Http/Controllers/Web/Publik/PublikController.php` |
| tambah | `app/Http/Controllers/Web/SuperAdmin/CmsController.php` |
| tambah | `app/Models/KontenCms.php` |
| tambah | `app/Queries/KatalogQuery.php` |
| tambah | `public/images/kampus-polibatam.jpg` |
| tambah | `resources/preview/hw-01.php` |
| tambah | `resources/preview/hw-02.php` |
| tambah | `resources/preview/hw-03.php` |
| tambah | `resources/preview/hw-04.php` |
| tambah | `resources/preview/hw-46.php` |
| tambah | `resources/views/admin/superadmin/cms/index.blade.php` |
| ubah | `resources/views/auth/register.blade.php` |
| ubah | `resources/views/components/pv/footer.blade.php` |
| ubah | `resources/views/components/pv/header-publik.blade.php` |
| ubah | `resources/views/components/pv/logo.blade.php` |
| tambah | `resources/views/publik/beranda.blade.php` |
| tambah | `resources/views/publik/katalog.blade.php` |
| tambah | `resources/views/publik/kebijakan-privasi.blade.php` |
| tambah | `resources/views/publik/peminatan.blade.php` |
| hapus | `resources/views/welcome.blade.php` |

</details>

### 28. `fc93c44` · 10-12-2026 14:08 WIB

**test(p08): uji halaman publik dan CMS** — 2 file (2 tambah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `doc/uji/P08.md` |
| tambah | `tests/Feature/P08/PublikCmsTest.php` |

</details>

### 29. `c58ef01` · 10-12-2026 16:35 WIB

**docs: perbarui registry dan panduan uji setelah P07-P08** — 4 file (4 ubah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| ubah | `doc/PRD-CLAUDE-CODE.md` |
| ubah | `doc/registry/progres.md` |
| ubah | `doc/registry/temuan.md` |
| ubah | `doc/uji/P06.md` |

</details>

## `feat/p09-refund`

### 30. `4adf287` · 11-12-2026 09:14 WIB

**feat(p09): model dan action refund serta pembatalan peminatan** — 7 file (5 tambah, 2 ubah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `app/Actions/Kuota/BatalkanPeminatan.php` |
| tambah | `app/Actions/Refund/HitungRefund.php` |
| tambah | `app/Actions/Refund/ProsesRefund.php` |
| tambah | `app/Events/PeminatanDibatalkan.php` |
| ubah | `app/Models/PeminatanPeriode.php` |
| ubah | `app/Models/Refund.php` |
| tambah | `app/Models/RefundItem.php` |

</details>

### 31. `a14234d` · 11-12-2026 13:41 WIB

**feat(p09): halaman refund peserta, keuangan, dan evaluasi kuota** — 13 file (9 tambah, 4 ubah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `app/Http/Controllers/Web/Keuangan/RefundController.php` |
| ubah | `app/Http/Controllers/Web/Peserta/DasborController.php` |
| tambah | `app/Http/Controllers/Web/Peserta/RefundController.php` |
| tambah | `app/Http/Controllers/Web/SuperAdmin/EvaluasiKuotaController.php` |
| ubah | `app/Support/Ui/PortalContext.php` |
| tambah | `app/Support/Ui/TampilanRefund.php` |
| tambah | `resources/views/admin/keuangan/refund/index.blade.php` |
| tambah | `resources/views/admin/keuangan/refund/show.blade.php` |
| tambah | `resources/views/admin/superadmin/evaluasi-kuota/index.blade.php` |
| ubah | `resources/views/peserta/dasbor.blade.php` |
| tambah | `resources/views/peserta/refund/index.blade.php` |
| tambah | `resources/views/peserta/refund/show.blade.php` |
| ubah | `routes/web.php` |

</details>

### 32. `e6fb170` · 11-12-2026 16:27 WIB

**test(p09): uji fitur refund dan panduan uji manual** — 2 file (2 tambah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `doc/uji/P09.md` |
| tambah | `tests/Feature/P09/RefundTest.php` |

</details>

## `feat/p10-periode-rollover`

### 33. `3c6a1b2` · 12-12-2026 09:32 WIB

**feat(p10): kelola periode dan rollover semester** — 10 file (7 tambah, 3 ubah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `app/Actions/Periode/BukaPeriode.php` |
| tambah | `app/Actions/Periode/KelolaPeriode.php` |
| tambah | `app/Actions/Rollover/JalankanRollover.php` |
| tambah | `app/Actions/Rollover/PratinjauRollover.php` |
| ubah | `app/Actions/Tagihan/TerbitkanTagihan.php` |
| tambah | `app/Console/Commands/BukaPeriodePendaftaran.php` |
| tambah | `app/Console/Commands/PeringatanRollover.php` |
| tambah | `app/Jobs/JalankanRollover.php` |
| ubah | `app/Models/PeriodeAkademik.php` |
| ubah | `routes/console.php` |

</details>

### 34. `9248a34` · 12-12-2026 14:05 WIB

**feat(p10): halaman periode pendaftaran, periode akademik, dan rollover** — 8 file (6 tambah, 2 ubah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `app/Http/Controllers/Web/SuperAdmin/PeriodeController.php` |
| tambah | `app/Http/Controllers/Web/SuperAdmin/RolloverController.php` |
| ubah | `app/Support/Ui/PortalContext.php` |
| tambah | `resources/views/admin/superadmin/periode-akademik/index.blade.php` |
| tambah | `resources/views/admin/superadmin/periode-pendaftaran/index.blade.php` |
| tambah | `resources/views/admin/superadmin/periode-pendaftaran/tab.blade.php` |
| tambah | `resources/views/admin/superadmin/rollover/index.blade.php` |
| ubah | `routes/web.php` |

</details>

### 35. `31daca8` · 12-12-2026 16:48 WIB

**test(p10): uji periode, rollover, dan kinerja rollover** — 4 file (4 tambah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `doc/uji/P10.md` |
| tambah | `tests/Feature/P10/KinerjaRolloverTest.php` |
| tambah | `tests/Feature/P10/PeriodeTest.php` |
| tambah | `tests/Feature/P10/RolloverTest.php` |

</details>

## `feat/p11-data-arsip`

### 36. `7ac8016` · 13-12-2026 08:56 WIB

**fix(p11): sembunyikan Draf yang dibatalkan dari sisi admin (T-35)** — 6 file (5 ubah, 1 tambah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| ubah | `app/Http/Controllers/Api/V1/UmumController.php` |
| ubah | `app/Http/Controllers/Api/V1/VerifikasiBerkasController.php` |
| ubah | `app/Http/Controllers/Web/Silau/VerifikasiBerkasController.php` |
| ubah | `app/Models/Pendaftaran.php` |
| tambah | `database/migrations/2026_11_30_000007_view_tanpa_draf_dibatalkan.php` |
| ubah | `database/paket-db/sql/02_view.sql` |

</details>

### 37. `b535df8` · 13-12-2026 11:23 WIB

**feat(p11): ekspor data pendaftaran dan arsip periode** — 12 file (10 tambah, 2 ubah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `app/Actions/Arsip/BuatArsipPeriode.php` |
| tambah | `app/Actions/Arsip/EksporDataPendaftaran.php` |
| tambah | `app/Console/Commands/BersihkanEkspor.php` |
| tambah | `app/Console/Commands/PeriksaIntegritasArsip.php` |
| tambah | `app/Exports/ArsipPeriodeExport.php` |
| tambah | `app/Exports/DataPendaftaranExport.php` |
| tambah | `app/Jobs/BuatArsipPeriode.php` |
| tambah | `app/Jobs/EksporLaporan.php` |
| tambah | `app/Listeners/BuatArsipSaatPeriodeDitutup.php` |
| ubah | `app/Models/ArsipPeriode.php` |
| tambah | `app/Queries/DataPendaftaranQuery.php` |
| ubah | `tests/TestCase.php` |

</details>

### 38. `f892b13` · 13-12-2026 14:39 WIB

**feat(p11): halaman data pendaftaran dan arsip periode** — 8 file (6 tambah, 2 ubah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `app/Http/Controllers/Web/Admin/ArsipPeriodeController.php` |
| tambah | `app/Http/Controllers/Web/Admin/DataPendaftaranController.php` |
| ubah | `app/Support/Ui/PortalContext.php` |
| tambah | `resources/views/admin/bersama/arsip-periode/index.blade.php` |
| tambah | `resources/views/admin/bersama/data-pendaftaran/index.blade.php` |
| tambah | `resources/views/admin/bersama/data-pendaftaran/show.blade.php` |
| tambah | `resources/views/pdf/data-pendaftaran.blade.php` |
| ubah | `routes/web.php` |

</details>

### 39. `93c836b` · 13-12-2026 16:52 WIB

**test(p11): uji data pendaftaran, ekspor, dan arsip** — 2 file (2 tambah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `doc/uji/P11.md` |
| tambah | `tests/Feature/P11/DataArsipTest.php` |

</details>

## `feat/p12-pengaturan-audit`

### 40. `88ea67b` · 14-12-2026 09:08 WIB

**feat(p12): pengaturan sistem, kriteria checklist, dan pengingat tagihan** — 6 file (4 tambah, 2 ubah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `app/Actions/Pengaturan/KelolaKriteria.php` |
| tambah | `app/Actions/Pengaturan/UbahPengaturan.php` |
| tambah | `app/Console/Commands/KirimPengingatTagihan.php` |
| ubah | `app/Models/AuditLog.php` |
| tambah | `database/migrations/2026_11_30_000008_pengaturan_pengingat_tagihan.php` |
| ubah | `database/paket-db/sql/05_grants_dan_kunci.sql` |

</details>

### 41. `20d22d4` · 14-12-2026 13:26 WIB

**feat(p12): dasbor admin per peran, notifikasi admin, audit log, dan pengaturan** — 11 file (8 tambah, 3 ubah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `app/Http/Controllers/Web/Admin/DasborController.php` |
| ubah | `app/Http/Controllers/Web/Peserta/NotifikasiController.php` |
| tambah | `app/Http/Controllers/Web/SuperAdmin/AuditLogController.php` |
| tambah | `app/Http/Controllers/Web/SuperAdmin/PengaturanController.php` |
| ubah | `app/Support/Ui/PortalContext.php` |
| tambah | `resources/views/admin/bersama/dasbor.blade.php` |
| tambah | `resources/views/admin/bersama/notifikasi.blade.php` |
| tambah | `resources/views/admin/superadmin/audit-log/index.blade.php` |
| tambah | `resources/views/admin/superadmin/kriteria-checklist/index.blade.php` |
| tambah | `resources/views/admin/superadmin/pengaturan/index.blade.php` |
| ubah | `routes/web.php` |

</details>

### 42. `af6af42` · 14-12-2026 16:14 WIB

**test(p12): uji dasbor, pengaturan, audit log, dan pengingat** — 2 file (2 tambah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `doc/uji/P12.md` |
| tambah | `tests/Feature/P12/AdminP12Test.php` |

</details>

## `docs/sinkron-p01-p12`

### 43. `7743186` · 15-12-2026 09:47 WIB

**docs: sinkronkan dokumen dengan implementasi P01-P12** — 22 file (22 ubah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| ubah | `CLAUDE.md` |
| ubah | `doc/PRD-CLAUDE-CODE.md` |
| ubah | `doc/activity-diagram.md` |
| ubah | `doc/arsitektur-teknologi.md` |
| ubah | `doc/class-diagram.md` |
| ubah | `doc/daftar halaman web.md` |
| ubah | `doc/daftar-halaman-mobile.md` |
| ubah | `doc/design-memory.md` |
| ubah | `doc/erd.md` |
| ubah | `doc/implementasi-basis-data.md` |
| ubah | `doc/keamanan-basis-data.md` |
| ubah | `doc/keputusan-klasifikasi-scope.md` |
| ubah | `doc/pain-points.md` |
| ubah | `doc/registry/progres.md` |
| ubah | `doc/registry/temuan.md` |
| ubah | `doc/review-desain-figma.md` |
| ubah | `doc/sequence-diagram.md` |
| ubah | `doc/srs-fr-br.md` |
| ubah | `doc/srs-nfr.md` |
| ubah | `doc/use-case.md` |
| ubah | `doc/user stories.md` |
| ubah | `doc/user-personas.md` |

</details>

### 44. `42c102d` · 15-12-2026 11:15 WIB

**chore: perbarui .env.example, skrip backup, dan abaikan .env copy** — 3 file (3 ubah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| ubah | `.env.example` |
| ubah | `.gitignore` |
| ubah | `database/paket-db/ops/backup-db.ps1` |

</details>

### 45. `f91cd49` · 15-12-2026 13:58 WIB

**docs: laporan praktikum minggu 08 security assessment** — 2 file (2 tambah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `doc/praktikum/laporan-minggu-08-security-assessment.docx` |
| tambah | `doc/praktikum/laporan-minggu-08-security-assessment.md` |

</details>

## `fix/instalasi-keamanan`

### 46. `7bb4da3` · 16-12-2026 09:12 WIB

**fix(p00): perbaiki konfigurasi instalasi lokal Windows** — 6 file (6 ubah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| ubah | `.env.example` |
| ubah | `composer.json` |
| ubah | `database/paket-db/README.md` |
| ubah | `database/paket-db/ops/my.ini.baseline` |
| ubah | `package-lock.json` |
| ubah | `tests/Feature/P00/KonfigurasiTest.php` |

</details>

### 47. `a44a246` · 16-12-2026 11:03 WIB

**docs: panduan instalasi lokal dan laporan uji instalasi** — 3 file (2 tambah, 1 ubah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| tambah | `LAPORAN-INSTALASI.md` |
| tambah | `OLD_README.md` |
| ubah | `README.md` |

</details>

### 48. `162f061` · 16-12-2026 14:26 WIB

**fix(keamanan): masking Telescope (T-43) dan perbarui Symfony 8.2 (T-45)** — 3 file (3 ubah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| ubah | `TABEL-DI-LUAR-ERD.md` |
| ubah | `app/Providers/AppServiceProvider.php` |
| ubah | `composer.lock` |

</details>

## `docs/pembaruan-dokumen`

### 49. `071d535` · 17-12-2026 09:31 WIB

**docs: sinkronkan spesifikasi dan diagram dengan implementasi** — 16 file (16 ubah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| ubah | `CLAUDE.md` |
| ubah | `doc/PRD-CLAUDE-CODE.md` |
| ubah | `doc/activity-diagram.md` |
| ubah | `doc/arsitektur-teknologi.md` |
| ubah | `doc/class-diagram.md` |
| ubah | `doc/daftar halaman web.md` |
| ubah | `doc/deskripsi-singkat-project.md` |
| ubah | `doc/erd.md` |
| ubah | `doc/gantt-chart.md` |
| ubah | `doc/implementasi-basis-data.md` |
| ubah | `doc/keamanan-basis-data.md` |
| ubah | `doc/keputusan-klasifikasi-scope.md` |
| ubah | `doc/pain-points.md` |
| ubah | `doc/sequence-diagram.md` |
| ubah | `doc/srs-fr-br.md` |
| ubah | `doc/use-case.md` |

</details>

### 50. `fd1e5db` · 17-12-2026 13:48 WIB

**docs(uji): perbarui panduan dan hasil uji P00-P12** — 13 file (13 ubah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| ubah | `doc/uji/P00.md` |
| ubah | `doc/uji/P01.md` |
| ubah | `doc/uji/P02.md` |
| ubah | `doc/uji/P03.md` |
| ubah | `doc/uji/P04.md` |
| ubah | `doc/uji/P05.md` |
| ubah | `doc/uji/P06.md` |
| ubah | `doc/uji/P07.md` |
| ubah | `doc/uji/P08.md` |
| ubah | `doc/uji/P09.md` |
| ubah | `doc/uji/P10.md` |
| ubah | `doc/uji/P11.md` |
| ubah | `doc/uji/P12.md` |

</details>

### 51. `3982d68` · 17-12-2026 16:05 WIB

**docs(registry): perbarui progres dan temuan** — 2 file (2 ubah)

<details><summary>Lihat daftar file</summary>

| Status | File |
|---|---|
| ubah | `doc/registry/progres.md` |
| ubah | `doc/registry/temuan.md` |

</details>
