# Dokumen Ringkas — Polibatam Verify

Versi ringkas dari dokumen desain di `doc/`. Isi dan aturan bisnis tetap sama; yang berubah hanya tingkat detailnya. Fitur yang saling terhubung digabung menjadi satu use case atau diagram. Rincian lengkap (FR/BR, kamus data, semua alur eksepsi) tetap ada di dokumen asal.

| File | Ringkasan dari | Sebelum → Sesudah |
|---|---|---|
| [01-arsitektur.md](01-arsitektur.md) | `doc/arsitektur-teknologi.md`, `doc/keamanan-basis-data.md` | 2 diagram → 1 |
| [02-use-case.md](02-use-case.md) | `doc/use-case.md` | 34 use case → 13 |
| [03-activity-diagram.md](03-activity-diagram.md) | `doc/activity-diagram.md` | 10 diagram → 1 |
| [04-class-diagram.md](04-class-diagram.md) | `doc/class-diagram.md` | 3 diagram → 2 |
| [05-erd.md](05-erd.md) | skema SQL | **Tidak diringkas**: lengkap 22 tabel, 253 kolom, 36 FK, sama persis dengan database |
| [06-sequence-diagram.md](06-sequence-diagram.md) | `doc/sequence-diagram.md` | 34 diagram → 9 |
| [diagram/erd-lengkap.drawio](diagram/erd-lengkap.drawio) | skema SQL | ERD lengkap, 2 halaman dengan tata letak sama: crow's foot dan Chen (satu halaman, tidak dipecah per modul) |

Total halaman diagram: **52 → 15**, ditambah ERD Chen: **5 halaman → 1**.

## Pemetaan Use Case Lama → Ringkas

| Ringkas | Lama |
|---|---|
| UC-01 | UC-01, UC-02 |
| UC-02 | UC-03, UC-04 |
| UC-03 | UC-05, UC-06, UC-07, UC-08 |
| UC-04 | UC-09, UC-10 |
| UC-05 | UC-12 |
| UC-06 | UC-13, UC-24, UC-32 |
| UC-07 | UC-11, UC-14 |
| UC-08 | UC-16, UC-17, UC-18, UC-19, UC-35 |
| UC-09 | UC-20, UC-22 |
| UC-10 | UC-21, UC-23 |
| UC-11 | UC-15, UC-33, UC-34 |
| UC-12 | UC-25, UC-26, UC-27 |
| UC-13 | UC-28, UC-29, UC-30 |

UC-31 (Daftar Tunggu) tetap dihapus (K-42).
