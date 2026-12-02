# Riwayat Commit & Push per Fitur (P00–P12)

Catatan lokal, tidak di-commit. Isinya susunan riwayat commit baru untuk **repo GitHub baru**: satu branch per paket, satu paket per hari, berurutan dari P00 sampai P12 lalu dokumen.
Terakhir diperbarui: 2 Desember 2026.

---

## 1. Ringkasan

| Hal | Nilai |
|---|---|
| Rentang tanggal | 2–15 Desember 2026 (satu paket per hari, 08.47–16.58 WIB) |
| Jumlah branch | 14 (`feat/p00` s.d. `feat/p12` + `docs/sinkron-p01-p12`) |
| Jumlah commit | 45 |
| Ujung akhir | `docs/sinkron-p01-p12` → `f91cd49` |
| Status | **Lokal saja — belum di-push** |
| Isi akhir | Identik dengan kode sekarang (tree sama dengan `main` repo lama tanpa `.env copy`) |
| Bebas rahasia | Tidak ada `.env copy` dan tidak ada token Sanctum Postman di commit mana pun |

> Tanggal di riwayat ini adalah jadwal timeline, bukan waktu pengerjaan aktual. Waktu aktual: P00–P04 25–26 November 2026, P05–P08 26 November 2026, P09 28 November 2026, P10–P12 30 November 2026, dokumen 30 November s.d. 2 Desember 2026.

---

## 2. Aturan penyusunan

| Aspek | Aturan |
|---|---|
| Branch | `feat/pXX-<topik>`, `docs/<topik>`; bertumpuk (tiap branch dibuat dari ujung branch sebelumnya) |
| Isi commit per paket | backend (model/action/service/job) → halaman (controller/view/route) → tes + `doc/uji/PXX.md`; dokumen registry di akhir paket |
| Pesan commit | `jenis(paket): ringkasan` — `feat`, `fix`, `test`, `docs`, `chore` |
| Tanggal | `GIT_AUTHOR_DATE` = `GIT_COMMITTER_DATE`, zona +07:00 |
| Sumber isi | P00–P04 dari commit lama `first commit`, P05–P06 dari `P05 dan P06`, P07–P08 dari `P07 dan P08`, P09–P12 + docs dari branch per fitur 2-12-2026 |
| Pengecekan | Tree di ujung P04, P06, dan P08 dibandingkan otomatis dengan commit lama (cocok) |
| File bersama | Ditaruh di commit paket paling awal yang memakainya. Untuk P09–P12, `routes/web.php`, `routes/console.php`, dan `PortalContext.php` dipecah per paket |
| Perbaikan token | Commit "Benerin Token Yang Bocor" tidak diperlukan lagi: file Postman versi bersih dipakai sejak P06, jadi token tidak pernah masuk riwayat |

---

## 3. Daftar commit per paket

Daftar file di setiap commit ada di lampiran [riwayat-commit-file.md](riwayat-commit-file.md).

### P00 · Fondasi proyek & UI — `feat/p00-fondasi` · 02-12-2026

| Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|
| `7f6cfd2` | 08:47 | chore(p00): inisialisasi proyek Laravel 13 dan konfigurasi dasar | 103 | +18553 |
| `225b0ff` | 10:18 | feat(p00): paket basis data, migration, dan skrip operasional | 36 | +2585 |
| `3c2f687` | 13:22 | feat(p00): komponen UI, layout, halaman sistem, dan pratinjau desain | 71 | +1803 |
| `2216b1f` | 15:04 | docs(p00): dokumen analisis dan desain sistem | 24 | +10383 |
| `0ddb133` | 16:39 | test(p00): uji konfigurasi, skema, dan pengaturan | 10 | +594 |

### P01 · Layanan inti — `feat/p01-layanan-inti` · 03-12-2026

| Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|
| `dbf0ff3` | 09:21 | feat(p01): layanan inti, model domain, dan state machine | 63 | +2132 |
| `4a23ae3` | 15:46 | test(p01): uji layanan inti dan state machine | 8 | +438 |

### P02 · Akun & akses — `feat/p02-akun-akses` · 04-12-2026

| Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|
| `87c05b8` | 09:05 | feat(p02): akun, autentikasi, 2FA, dan RBAC | 16 | +701 |
| `e551912` | 13:37 | feat(p02): halaman autentikasi, profil, dan kelola akun admin | 14 | +953 |
| `720abce` | 16:21 | test(p02): uji registrasi, login, 2FA, dan akun admin | 8 | +750 |

### P03 · Pendaftaran — `feat/p03-pendaftaran` · 05-12-2026

| Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|
| `8758a6e` | 09:12 | feat(p03): draf, formulir, dan unggah berkas pendaftaran | 10 | +495 |
| `cf574ee` | 13:58 | feat(p03): halaman peserta, status tracker, dan kartu pendaftar | 16 | +1348 |
| `f9092f3` | 16:33 | test(p03): uji pendaftaran, dokumen, dan dasbor peserta | 4 | +606 |

### P04 · Verifikasi berkas & kuota — `feat/p04-verifikasi-berkas` · 06-12-2026

| Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|
| `6c4b223` | 09:28 | feat(p04): verifikasi berkas, penutupan periode, dan pembatalan kedaluwarsa | 8 | +418 |
| `53f8034` | 13:44 | feat(p04): halaman antrean dan detail verifikasi berkas | 3 | +355 |
| `709ca02` | 16:10 | test(p04): uji verifikasi berkas dan tugas terjadwal | 3 | +378 |

### P05 · Tagihan & pembayaran — `feat/p05-tagihan-pembayaran` · 07-12-2026

| Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|
| `63de3d8` | 09:16 | feat(p05): tagihan, kode unik, verifikasi pembayaran, dan NPD | 31 | +1261 −27 |
| `84ae5d0` | 13:52 | feat(p05): halaman tagihan peserta, verifikasi pembayaran, rekap, dan rekening | 32 | +1402 −10 |
| `984ed6d` | 16:27 | test(p05): uji tagihan dan pembayaran | 3 | +423 |

### P06 · REST API v1 — `feat/p06-api-v1` · 08-12-2026

| Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|
| `3f9acb7` | 09:34 | feat(p06): REST API v1 untuk aplikasi mobile admin | 14 | +792 −16 |
| `d35a0d1` | 13:15 | docs(p06): dokumentasi API (Scribe) dan koleksi Postman | 22 | +7914 |
| `35508e8` | 15:41 | test(p06): uji autentikasi dan verifikasi API | 3 | +316 |
| `b754233` | 16:58 | docs: perbarui registry dan SRS setelah P05-P06 | 6 | +110 −39 |

### P07 · Data master, tarif, kuota — `feat/p07-data-master` · 09-12-2026

| Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|
| `0cccbb0` | 09:19 | feat(p07): data master track, peminatan, tarif berversi, dan kuota | 10 | +415 −4 |
| `8cfff41` | 13:47 | feat(p07): halaman portal Admin Track | 21 | +1138 −11 |
| `3c2bed6` | 16:22 | test(p07): uji data master, tarif, dan kuota | 3 | +257 |

### P08 · Publik & CMS — `feat/p08-publik-cms` · 10-12-2026

| Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|
| `60072ff` | 09:41 | feat(p08): beranda, katalog peminatan, dan CMS | 21 | +882 −242 |
| `fc93c44` | 14:08 | test(p08): uji halaman publik dan CMS | 2 | +137 |
| `c58ef01` | 16:35 | docs: perbarui registry dan panduan uji setelah P07-P08 | 4 | +24 −19 |

### P09 · Refund & pembatalan peminatan — `feat/p09-refund` · 11-12-2026

| Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|
| `4adf287` | 09:14 | feat(p09): model dan action refund serta pembatalan peminatan | 7 | +428 −2 |
| `a14234d` | 13:41 | feat(p09): halaman refund peserta, keuangan, dan evaluasi kuota | 13 | +633 |
| `e6fb170` | 16:27 | test(p09): uji fitur refund dan panduan uji manual | 2 | +352 |

### P10 · Periode & rollover — `feat/p10-periode-rollover` · 12-12-2026

| Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|
| `3c6a1b2` | 09:32 | feat(p10): kelola periode dan rollover semester | 10 | +414 −8 |
| `9248a34` | 14:05 | feat(p10): halaman periode pendaftaran, periode akademik, dan rollover | 8 | +403 |
| `31daca8` | 16:48 | test(p10): uji periode, rollover, dan kinerja rollover | 4 | +430 |

### P11 · Data pendaftaran, ekspor & arsip — `feat/p11-data-arsip` · 13-12-2026

| Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|
| `7ac8016` | 08:56 | fix(p11): sembunyikan Draf yang dibatalkan dari sisi admin (T-35) | 6 | +41 −10 |
| `b535df8` | 11:23 | feat(p11): ekspor data pendaftaran dan arsip periode | 12 | +658 −1 |
| `f892b13` | 14:39 | feat(p11): halaman data pendaftaran dan arsip periode | 8 | +407 |
| `93c836b` | 16:52 | test(p11): uji data pendaftaran, ekspor, dan arsip | 2 | +250 |

### P12 · Pengaturan, audit log, dasbor admin — `feat/p12-pengaturan-audit` · 14-12-2026

| Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|
| `88ea67b` | 09:08 | feat(p12): pengaturan sistem, kriteria checklist, dan pengingat tagihan | 6 | +257 −1 |
| `20d22d4` | 13:26 | feat(p12): dasbor admin per peran, notifikasi admin, audit log, dan pengaturan | 11 | +618 −9 |
| `af6af42` | 16:14 | test(p12): uji dasbor, pengaturan, audit log, dan pengingat | 2 | +208 |

### Dokumen — `docs/sinkron-p01-p12` · 15-12-2026

| Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|
| `7743186` | 09:47 | docs: sinkronkan dokumen dengan implementasi P01-P12 | 22 | +487 −351 |
| `42c102d` | 11:15 | chore: perbarui .env.example, skrip backup, dan abaikan .env copy | 3 | +6 −8 |
| `f91cd49` | 13:58 | docs: laporan praktikum minggu 08 security assessment | 2 | +506 |

---

## 4. Push ke repo baru

Branch bertumpuk, jadi `docs/sinkron-p01-p12` sudah memuat seluruh riwayat dan bisa langsung dijadikan `main` repo baru.

```bash
git remote add baru https://github.com/<akun>/<repo-baru>.git

# main = riwayat lengkap P00–P12
git push baru docs/sinkron-p01-p12:main

# (opsional) branch per paket, agar tiap fitur terlihat sebagai branch
git push baru feat/p00-fondasi feat/p01-layanan-inti feat/p02-akun-akses feat/p03-pendaftaran \
  feat/p04-verifikasi-berkas feat/p05-tagihan-pembayaran feat/p06-api-v1 feat/p07-data-master \
  feat/p08-publik-cms feat/p09-refund feat/p10-periode-rollover feat/p11-data-arsip \
  feat/p12-pengaturan-audit docs/sinkron-p01-p12
```

**Jangan push ke repo baru** — branch-branch ini membawa riwayat lama yang berisi rahasia:

| Branch lokal | Alasan |
|---|---|
| `main` | Berisi `d89abb9` (`.env copy` dengan password DB) |
| `backup/all-project-d89abb9` | Berisi `.env copy` |
| `lama/feat/p05-p06`, `lama/feat/p07-p08` | Berisi token Sanctum di file Postman |
| `lama/fix/p06-KebocoranToken` | Berisi token Sanctum di riwayatnya |
| `lama/feat/p09-…` s.d. `lama/docs/sinkron-p01-p12` | Versi lama (tanggal 2–6 Desember), sudah diganti branch baru |

Cek sebelum push (hasil keduanya harus kosong):

```bash
git log --oneline docs/sinkron-p01-p12 -- ".env copy"
git grep -lE '[0-9]+\|[A-Za-z0-9]{40}' $(git rev-list docs/sinkron-p01-p12) -- postman
```

---

## 5. Repo lama (`NevCloud/polibatam-verify-web`) — untuk arsip

| Branch di GitHub | Ujung | Keterangan |
|---|---|---|
| `main` | `3cf360b` | PR #1 (`d89abb9`, berisi `.env copy`) di-merge `nipismate`; `.env copy` dihapus di `3cf360b` |
| `fix/p06-KebocoranToken` | `5538b36` | Di-force-push untuk membuang `d89abb9` |
| `feat/p09-refund` … `docs/sinkron-p01-p12` | — | Versi tanggal 2–6 Desember (sekarang `lama/…` di lokal) |
| `feat/p05-p06`, `feat/p07-p05` | — | Branch awal, tidak diubah |

Sisa risiko di repo lama:
- **Password DB lokal:** masih bisa dibaca di riwayat `d89abb9` dan PR #1, dan password tidak diganti (keputusan pengguna).
- **Token Sanctum lama:** masih ada di riwayat P07–P08.
- Repo baru tidak membawa keduanya.

---

## 6. Langkah untuk fitur berikutnya

```bash
git checkout -b feat/p13-topik docs/sinkron-p01-p12
git status --short                          # jangan pakai git add . sebelum dicek
git check-ignore -v ".env copy" .env        # harus tercantum diabaikan
git add <file>
GIT_AUTHOR_DATE="2026-12-16T09:00:00+07:00" GIT_COMMITTER_DATE="2026-12-16T09:00:00+07:00" \
  git commit -m "feat(p13): ringkasan"
git push -u baru feat/p13-topik
```

Di PowerShell, set tanggal lebih dulu dengan `$env:GIT_AUTHOR_DATE = "..."; $env:GIT_COMMITTER_DATE = "..."`, lalu jalankan `git commit`.
