# Panduan Uji PM1–PM3 — Aplikasi Mobile (Admin SILAU & Admin Keuangan)

Repo: `c:\laragon\www\polibatam_verify_mobile` (Flutter 3.47, Dart 3.13). Status: **Menunggu Uji**. Selisih desain yang disengaja: `doc/registry/temuan.md` T-46.

## Prasyarat

- Backend: `php artisan serve --host=0.0.0.0 --port=8000` dan `php artisan queue:work`.
- Akun admin yang sudah mengaktifkan autentikator di web: `silau@polibatam-verify.test` (Admin SILAU), `keuangan@polibatam-verify.test` (Admin Keuangan).
- Emulator Android: alamat backend bawaan `http://10.0.2.2:8000/api/v1`. Perangkat fisik: `--dart-define=API_BASE_URL=http://<IP-laptop>:8000/api/v1`.
- Windows: aktifkan **Developer Mode** (plugin butuh symlink) sebelum `flutter run`.

```powershell
cd c:\laragon\www\polibatam_verify_mobile
flutter pub get
flutter run                                   # ke API lokal
flutter run --dart-define=USE_MOCK=true       # data contoh, tanpa backend (2FA: 6 digit apa saja)
```

## Kasus Uji

| ID | Terkait | Langkah | Hasil diharapkan | Hasil (diisi penguji) |
|---|---|---|---|---|
| TC-PM-01 | — | `flutter analyze` lalu `flutter test` | `No issues found!`; **17 tes lulus** | |
| TC-PM-02 | Integrasi | Isi `uji.json` (`TOKEN_SILAU`, `TOKEN_KEUANGAN`, `API_BASE_URL`, opsional `DOKUMEN_VERSI_ID`/`BUKTI_ID` yang berkasnya ada di disk) lalu `flutter test test_integrasi --dart-define-from-file=uji.json` | 3 tes lulus (dijalankan Claude 09-12-2026 terhadap API lokal) | |
| TC-PM-03 | HM-01–04, AC-30.1 | Buka aplikasi → login `silau@…` + password → kode TOTP | Splash → Masuk → 2FA → Dasbor "Admin SILAU"; tutup & buka lagi aplikasi → langsung Dasbor (token di secure storage) | |
| TC-PM-04 | AC-30.2 | Login dengan akun peserta / Super Admin | Pesan "Aplikasi mobile hanya untuk Admin SILAU dan Admin Keuangan." | |
| TC-PM-05 | HM-04/05 | Dasbor SILAU: angka "berkas menunggu verifikasi" = jumlah antrean web HW-25; ketuk lonceng → notifikasi → ketuk satu | Lencana jumlah belum dibaca; notifikasi yang diketuk berubah abu-abu, angka lencana berkurang saat kembali | |
| TC-PM-06 | HM-06/07, HM-37 | Tab Pendaftaran: cari nama, filter Baru/Revisi masuk, peminatan; tarik ke bawah | Daftar = antrean API (tanpa Draf, BR-64); filter bekerja; antrean kosong → "Antrean kosong" | |
| TC-PM-07 | HM-08–12, A-64 | Buka pendaftar Diajukan → ketuk dokumen KTP | Gambar/PDF **asli** tampil (bukan "CONTOH DOKUMEN"), bisa dicubit/zoom; tidak ada tombol Unduh | |
| TC-PM-08 | A-64, BR-66 | Pada penampil tekan **Valid** | Muncul checklist kriteria; "Tandai Valid" nonaktif sampai semua dicentang; setelah simpan dokumen jadi "✓ Valid" dan tercatat di web HW-26 | |
| TC-PM-09 | A-64, BR-13 | Dokumen lain → **Tolak** tanpa memilih apa pun → "Tolak Dokumen" | Galat "Pilih minimal satu kriteria yang tidak terpenuhi atau isi catatan"; pilih satu kriteria → tersimpan "✕ Ditolak" | |
| TC-PM-10 | FR-21 | Putuskan semua dokumen → **Selesaikan verifikasi** → Selesaikan | Ada Ditolak → status **Perlu Revisi**; semua Valid → **Masuk Kuota** + banner; tombol Selesaikan hilang | |
| TC-PM-11 | BR-61, HM-33 | Buka pendaftar yang sama di web & mobile; putuskan dokumen di web dulu, lalu di mobile | Layar **409 "Data Sudah Diperbarui"** → "Muat Ulang Data" menampilkan status terbaru | |
| TC-PM-12 | HM-16–24, AE-18 | Dasbor → Fast Verify: geser kanan (checklist) / kiri (tolak) tiap dokumen → ringkasan → "Selesaikan & lanjut" | Petunjuk **tanpa** "Urungkan"; tiap keputusan langsung tersimpan; layar selesai menampilkan jumlah Valid/Perlu Revisi | |
| TC-PM-13 | HM-25–28 | Login `keuangan@…` → Pendaftaran → tagihan "Siap diputuskan" → ketuk bukti transfer → kembali → **Tandai Lunas** → Konfirmasi | Bukti asli tampil di memori; status Lunas; di web: NPD terbit (formulir) / peserta Aktif (semester) | |
| TC-PM-14 | BR-39 | Buka tagihan "Menunggu berkas" | Pesan gerbang ganda dari server; **Tandai Lunas nonaktif** | |
| TC-PM-15 | BR-38 | Tagihan lain → **Tolak** → pilih alasan baku (Mutasi tidak ditemukan / Nominal tidak sesuai / Bukti tidak terbaca) atau isi catatan → Tolak | Status Ditolak; alasan tercatat di web HW-29 | |
| TC-PM-16 | HM-29, BR-74 | Dasbor Keuangan → Fast Verify Pembayaran | Hanya tagihan yang lolos gerbang ganda; geser kanan / Tandai Lunas memunculkan dialog konfirmasi (HM-30) lalu tersimpan; Tolak meminta alasan baku; layar selesai menampilkan ringkasan sesi | |
| TC-PM-17 | HM-34, NFR-47 | Saat aplikasi terbuka, Super Admin menonaktifkan akun di HW-44 (atau `POST /auth/logout` dari Postman dengan token yang sama), lalu tarik-segarkan | Kembali ke Masuk dengan pesan "Sesi berakhir. Silakan masuk kembali." | |
| TC-PM-18 | HM-35 | Matikan `php artisan serve`, tarik-segarkan antrean | Layar Tanpa Koneksi; "Coba lagi" setelah server hidup memuat data | |
| TC-PM-19 | PRD §5.2 | Profil → Logout | Token dihapus (buka ulang aplikasi → layar Masuk) | |
| TC-PM-20 | Build rilis | `flutter build apk --release --dart-define=API_BASE_URL=https://<domain>/api/v1` | Build berhasil; rilis hanya HTTPS (cleartext hanya di build debug) | |
