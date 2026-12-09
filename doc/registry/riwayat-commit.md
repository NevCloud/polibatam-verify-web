# Riwayat Commit & Push per Fitur (P00–P12)

Catatan lokal: **jangan ikut di-commit ke repo baru** (kedua file `riwayat-commit*.md` sengaja tidak ada di riwayat baru). Isinya susunan commit untuk **repo GitHub baru**: satu branch per paket/fitur, satu kelompok per hari, berurutan dari P00 sampai pembaruan dokumen terakhir.
Terakhir diperbarui: 2 Desember 2026 (sesudah commit `main` → `8691e0e`).

---

## 1. Ringkasan

| Hal | Nilai |
|---|---|
| Rentang tanggal | 02-12-2026 s.d. 17-12-2026 (satu kelompok per hari) |
| Jumlah branch | 16 (`feat/p00` s.d. `feat/p12`, `docs/sinkron-p01-p12`, `fix/instalasi-keamanan`, `docs/pembaruan-dokumen`) |
| Jumlah commit | 51 |
| Ujung akhir | `docs/pembaruan-dokumen` → `3982d68` |
| Status | **Lokal saja — belum di-push ke repo baru** |
| Isi akhir | Identik dengan `main` (`8691e0e`) kecuali `doc/registry/riwayat-commit.md` dan `riwayat-commit-file.md` |
| Bebas rahasia | `d89abb9`/`.env copy` bukan leluhur branch mana pun di atas; tidak ada token Sanctum di file Postman pada commit mana pun |

> Tanggal di riwayat ini adalah jadwal timeline, bukan waktu pengerjaan aktual.

> Branch `docs/sinkron-p01-p12` dikembalikan ke `f91cd49`. Ujung lamanya (`8e11521`, merge dengan penanda konflik yang membawa riwayat repo lama termasuk `d89abb9`) disimpan sebagai `lama/docs/sinkron-rusak` — **jangan di-push** (T-44).

---

## 2. Aturan penyusunan

| Aspek | Aturan |
|---|---|
| Branch | `feat/pXX-<topik>`, `docs/<topik>`; bertumpuk (tiap branch dibuat dari ujung branch sebelumnya) |
| Isi commit per paket | backend (model/action/service/job) → halaman (controller/view/route) → tes + `doc/uji/PXX.md`; dokumen registry di akhir paket |
| Pesan commit | `jenis(paket): ringkasan` — `feat`, `fix`, `test`, `docs`, `chore` |
| Tanggal | `GIT_AUTHOR_DATE` = `GIT_COMMITTER_DATE`, zona +07:00 |
| Sumber isi | P00–P04 dari commit lama `first commit`, P05–P06 dari `P05 dan P06`, P07–P08 dari `P07 dan P08`, P09–P12 + docs dari branch per fitur 2-12-2026; `fix/instalasi-keamanan` dan `docs/pembaruan-dokumen` = selisih `f91cd49` → `main` (`8691e0e`) |
| Pengecekan | Tree di ujung P04, P06, dan P08 dibandingkan otomatis dengan commit lama (cocok) |
| File bersama | Ditaruh di commit paket paling awal yang memakainya. Untuk P09–P12, `routes/web.php`, `routes/console.php`, dan `PortalContext.php` dipecah per paket |
| Perbaikan token | Commit "Benerin Token Yang Bocor" tidak diperlukan lagi: file Postman versi bersih dipakai sejak P06, jadi token tidak pernah masuk riwayat |

---

## 3. Daftar commit per paket

Daftar file di setiap commit ada di lampiran [riwayat-commit-file.md](riwayat-commit-file.md).

### P00 · Fondasi proyek & UI — `feat/p00-fondasi` · 02-12-2026

| No | Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|---|
| 1 | `7f6cfd2` | 08:47 | chore(p00): inisialisasi proyek Laravel 13 dan konfigurasi dasar | 103 | +18553 |
| 2 | `225b0ff` | 10:18 | feat(p00): paket basis data, migration, dan skrip operasional | 36 | +2585 |
| 3 | `3c2f687` | 13:22 | feat(p00): komponen UI, layout, halaman sistem, dan pratinjau desain | 71 | +1803 |
| 4 | `2216b1f` | 15:04 | docs(p00): dokumen analisis dan desain sistem | 24 | +10383 |
| 5 | `0ddb133` | 16:39 | test(p00): uji konfigurasi, skema, dan pengaturan | 10 | +594 |

### P01 · Layanan inti — `feat/p01-layanan-inti` · 03-12-2026

| No | Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|---|
| 6 | `dbf0ff3` | 09:21 | feat(p01): layanan inti, model domain, dan state machine | 63 | +2132 |
| 7 | `4a23ae3` | 15:46 | test(p01): uji layanan inti dan state machine | 8 | +438 |

### P02 · Akun & akses — `feat/p02-akun-akses` · 04-12-2026

| No | Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|---|
| 8 | `87c05b8` | 09:05 | feat(p02): akun, autentikasi, 2FA, dan RBAC | 16 | +701 |
| 9 | `e551912` | 13:37 | feat(p02): halaman autentikasi, profil, dan kelola akun admin | 14 | +953 |
| 10 | `720abce` | 16:21 | test(p02): uji registrasi, login, 2FA, dan akun admin | 8 | +750 |

### P03 · Pendaftaran — `feat/p03-pendaftaran` · 05-12-2026

| No | Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|---|
| 11 | `8758a6e` | 09:12 | feat(p03): draf, formulir, dan unggah berkas pendaftaran | 10 | +495 |
| 12 | `cf574ee` | 13:58 | feat(p03): halaman peserta, status tracker, dan kartu pendaftar | 16 | +1348 |
| 13 | `f9092f3` | 16:33 | test(p03): uji pendaftaran, dokumen, dan dasbor peserta | 4 | +606 |

### P04 · Verifikasi berkas & kuota — `feat/p04-verifikasi-berkas` · 06-12-2026

| No | Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|---|
| 14 | `6c4b223` | 09:28 | feat(p04): verifikasi berkas, penutupan periode, dan pembatalan kedaluwarsa | 8 | +418 |
| 15 | `53f8034` | 13:44 | feat(p04): halaman antrean dan detail verifikasi berkas | 3 | +355 |
| 16 | `709ca02` | 16:10 | test(p04): uji verifikasi berkas dan tugas terjadwal | 3 | +378 |

### P05 · Tagihan & pembayaran — `feat/p05-tagihan-pembayaran` · 07-12-2026

| No | Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|---|
| 17 | `63de3d8` | 09:16 | feat(p05): tagihan, kode unik, verifikasi pembayaran, dan NPD | 31 | +1261 −27 |
| 18 | `84ae5d0` | 13:52 | feat(p05): halaman tagihan peserta, verifikasi pembayaran, rekap, dan rekening | 32 | +1402 −10 |
| 19 | `984ed6d` | 16:27 | test(p05): uji tagihan dan pembayaran | 3 | +423 |

### P06 · REST API v1 — `feat/p06-api-v1` · 08-12-2026

| No | Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|---|
| 20 | `3f9acb7` | 09:34 | feat(p06): REST API v1 untuk aplikasi mobile admin | 14 | +792 −16 |
| 21 | `d35a0d1` | 13:15 | docs(p06): dokumentasi API (Scribe) dan koleksi Postman | 22 | +7914 |
| 22 | `35508e8` | 15:41 | test(p06): uji autentikasi dan verifikasi API | 3 | +316 |
| 23 | `b754233` | 16:58 | docs: perbarui registry dan SRS setelah P05-P06 | 6 | +110 −39 |

### P07 · Data master, tarif, kuota — `feat/p07-data-master` · 09-12-2026

| No | Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|---|
| 24 | `0cccbb0` | 09:19 | feat(p07): data master track, peminatan, tarif berversi, dan kuota | 10 | +415 −4 |
| 25 | `8cfff41` | 13:47 | feat(p07): halaman portal Admin Track | 21 | +1138 −11 |
| 26 | `3c2bed6` | 16:22 | test(p07): uji data master, tarif, dan kuota | 3 | +257 |

### P08 · Publik & CMS — `feat/p08-publik-cms` · 10-12-2026

| No | Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|---|
| 27 | `60072ff` | 09:41 | feat(p08): beranda, katalog peminatan, dan CMS | 21 | +882 −242 |
| 28 | `fc93c44` | 14:08 | test(p08): uji halaman publik dan CMS | 2 | +137 |
| 29 | `c58ef01` | 16:35 | docs: perbarui registry dan panduan uji setelah P07-P08 | 4 | +24 −19 |

### P09 · Refund & pembatalan peminatan — `feat/p09-refund` · 11-12-2026

| No | Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|---|
| 30 | `4adf287` | 09:14 | feat(p09): model dan action refund serta pembatalan peminatan | 7 | +428 −2 |
| 31 | `a14234d` | 13:41 | feat(p09): halaman refund peserta, keuangan, dan evaluasi kuota | 13 | +633 |
| 32 | `e6fb170` | 16:27 | test(p09): uji fitur refund dan panduan uji manual | 2 | +352 |

### P10 · Periode & rollover — `feat/p10-periode-rollover` · 12-12-2026

| No | Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|---|
| 33 | `3c6a1b2` | 09:32 | feat(p10): kelola periode dan rollover semester | 10 | +414 −8 |
| 34 | `9248a34` | 14:05 | feat(p10): halaman periode pendaftaran, periode akademik, dan rollover | 8 | +403 |
| 35 | `31daca8` | 16:48 | test(p10): uji periode, rollover, dan kinerja rollover | 4 | +430 |

### P11 · Data pendaftaran, ekspor & arsip — `feat/p11-data-arsip` · 13-12-2026

| No | Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|---|
| 36 | `7ac8016` | 08:56 | fix(p11): sembunyikan Draf yang dibatalkan dari sisi admin (T-35) | 6 | +41 −10 |
| 37 | `b535df8` | 11:23 | feat(p11): ekspor data pendaftaran dan arsip periode | 12 | +658 −1 |
| 38 | `f892b13` | 14:39 | feat(p11): halaman data pendaftaran dan arsip periode | 8 | +407 |
| 39 | `93c836b` | 16:52 | test(p11): uji data pendaftaran, ekspor, dan arsip | 2 | +250 |

### P12 · Pengaturan, audit log, dasbor admin — `feat/p12-pengaturan-audit` · 14-12-2026

| No | Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|---|
| 40 | `88ea67b` | 09:08 | feat(p12): pengaturan sistem, kriteria checklist, dan pengingat tagihan | 6 | +257 −1 |
| 41 | `20d22d4` | 13:26 | feat(p12): dasbor admin per peran, notifikasi admin, audit log, dan pengaturan | 11 | +618 −9 |
| 42 | `af6af42` | 16:14 | test(p12): uji dasbor, pengaturan, audit log, dan pengingat | 2 | +208 |

### Dokumen — `docs/sinkron-p01-p12` · 15-12-2026

| No | Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|---|
| 43 | `7743186` | 09:47 | docs: sinkronkan dokumen dengan implementasi P01-P12 | 22 | +487 −351 |
| 44 | `42c102d` | 11:15 | chore: perbarui .env.example, skrip backup, dan abaikan .env copy | 3 | +6 −8 |
| 45 | `f91cd49` | 13:58 | docs: laporan praktikum minggu 08 security assessment | 2 | +506 |

### Perbaikan instalasi & keamanan — `fix/instalasi-keamanan` · 16-12-2026

| No | Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|---|
| 46 | `7bb4da3` | 09:12 | fix(p00): perbaiki konfigurasi instalasi lokal Windows | 6 | +14 −69 |
| 47 | `a44a246` | 11:03 | docs: panduan instalasi lokal dan laporan uji instalasi | 3 | +611 −34 |
| 48 | `162f061` | 14:26 | fix(keamanan): masking Telescope (T-43) dan perbarui Symfony 8.2 (T-45) | 3 | +418 −372 |

### Pembaruan dokumen — `docs/pembaruan-dokumen` · 17-12-2026

| No | Hash | Jam | Pesan | File | Baris |
|---|---|---|---|---|---|
| 49 | `071d535` | 09:31 | docs: sinkronkan spesifikasi dan diagram dengan implementasi | 16 | +184 −128 |
| 50 | `fd1e5db` | 13:48 | docs(uji): perbarui panduan dan hasil uji P00-P12 | 13 | +47 −45 |
| 51 | `3982d68` | 16:05 | docs(registry): perbarui progres dan temuan | 2 | +33 −12 |

---

## 4. Push ke repo baru (satu branch per hari)

Branch bertumpuk: tiap branch sudah memuat semua branch sebelumnya, jadi setiap push ke `main` repo baru adalah *fast-forward*.
Grafik kontribusi GitHub hanya menghitung commit di branch bawaan (`main`) dan memakai **tanggal author**; email author commit harus email yang terdaftar di akun GitHub.

```bash
git remote add baru https://github.com/<akun>/<repo-baru>.git   # sekali saja

# 02-12-2026 — P00 · Fondasi proyek & UI (5 commit)
git push baru feat/p00-fondasi:main feat/p00-fondasi
# 03-12-2026 — P01 · Layanan inti (2 commit)
git push baru feat/p01-layanan-inti:main feat/p01-layanan-inti
# 04-12-2026 — P02 · Akun & akses (3 commit)
git push baru feat/p02-akun-akses:main feat/p02-akun-akses
# 05-12-2026 — P03 · Pendaftaran (3 commit)
git push baru feat/p03-pendaftaran:main feat/p03-pendaftaran
# 06-12-2026 — P04 · Verifikasi berkas & kuota (3 commit)
git push baru feat/p04-verifikasi-berkas:main feat/p04-verifikasi-berkas
# 07-12-2026 — P05 · Tagihan & pembayaran (3 commit)
git push baru feat/p05-tagihan-pembayaran:main feat/p05-tagihan-pembayaran
# 08-12-2026 — P06 · REST API v1 (4 commit)
git push baru feat/p06-api-v1:main feat/p06-api-v1
# 09-12-2026 — P07 · Data master, tarif, kuota (3 commit)
git push baru feat/p07-data-master:main feat/p07-data-master
# 10-12-2026 — P08 · Publik & CMS (3 commit)
git push baru feat/p08-publik-cms:main feat/p08-publik-cms
# 11-12-2026 — P09 · Refund & pembatalan peminatan (3 commit)
git push baru feat/p09-refund:main feat/p09-refund
# 12-12-2026 — P10 · Periode & rollover (3 commit)
git push baru feat/p10-periode-rollover:main feat/p10-periode-rollover
# 13-12-2026 — P11 · Data pendaftaran, ekspor & arsip (4 commit)
git push baru feat/p11-data-arsip:main feat/p11-data-arsip
# 14-12-2026 — P12 · Pengaturan, audit log, dasbor admin (3 commit)
git push baru feat/p12-pengaturan-audit:main feat/p12-pengaturan-audit
# 15-12-2026 — Dokumen (3 commit)
git push baru docs/sinkron-p01-p12:main docs/sinkron-p01-p12
# 16-12-2026 — Perbaikan instalasi & keamanan (3 commit)
git push baru fix/instalasi-keamanan:main fix/instalasi-keamanan
# 17-12-2026 — Pembaruan dokumen (3 commit)
git push baru docs/pembaruan-dokumen:main docs/pembaruan-dokumen
```

Cek sebelum push pertama (harus: "bersih" dan keluaran kosong):

```bash
git merge-base --is-ancestor d89abb9 docs/pembaruan-dokumen && echo BOCOR || echo bersih
git log --oneline --full-history docs/pembaruan-dokumen -- ".env copy"   # tanpa --full-history hasilnya bisa kosong palsu
git grep -lE '[0-9]+\|[A-Za-z0-9]{40}' $(git rev-list docs/pembaruan-dokumen) -- postman
```

**Jangan push ke repo baru** — branch-branch ini membawa riwayat lama yang berisi rahasia:

| Branch lokal | Alasan |
|---|---|
| `main` | Berisi `d89abb9` (`.env copy` dengan password DB) |
| `backup/all-project-d89abb9` | Berisi `.env copy` |
| `lama/docs/sinkron-rusak` | Merge dengan `main` lama (membawa `d89abb9`) dan penanda konflik |
| `lama/feat/p05-p06`, `lama/feat/p07-p08` | Berisi token Sanctum di file Postman |
| `lama/fix/p06-KebocoranToken` | Berisi token Sanctum di riwayatnya |
| `lama/feat/p09-…` s.d. `lama/docs/sinkron-p01-p12` | Versi lama (tanggal 2–6 Desember), sudah diganti branch baru |

---

## 5. Repo lama (`NevCloud/polibatam-verify-web`) — untuk arsip

| Branch di GitHub | Ujung | Keterangan |
|---|---|---|
| `main` | `8691e0e` | PR #1 (`d89abb9`, berisi `.env copy`) di-merge `nipismate`; `.env copy` dihapus di `3cf360b`; lalu `f264c16`, `6217394`, `d0fd8f3`, `b521b68`, `8691e0e` (README, perbaikan instalasi, dokumen, T-43/T-45) |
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
git checkout -b feat/p13-topik docs/pembaruan-dokumen
git status --short                          # jangan pakai git add . sebelum dicek
git check-ignore -v ".env copy" .env        # harus tercantum diabaikan
git add <file>
GIT_AUTHOR_DATE="2026-12-18T09:00:00+07:00" GIT_COMMITTER_DATE="2026-12-18T09:00:00+07:00" \
  git commit -m "feat(p13): ringkasan"
git push baru feat/p13-topik:main feat/p13-topik
```

Di PowerShell, set tanggal lebih dulu dengan `$env:GIT_AUTHOR_DATE = "..."; $env:GIT_COMMITTER_DATE = "..."`, lalu jalankan `git commit`.
