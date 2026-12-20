# Arsitektur Sistem (Ringkas) — Polibatam Verify

Ringkasan dari `doc/arsitektur-teknologi.md` dan `doc/keamanan-basis-data.md`. Diagram arsitektur dan diagram zona keamanan basis data **digabung menjadi satu**.

## 1. Keputusan Utama

| Aspek | Keputusan |
|---|---|
| Gaya | Monolit modular Laravel 13 (PHP 8.4) dengan dua pintu: **Web (Blade)** dan **REST API `/api/v1`**. Keduanya memanggil Service/Action layer yang sama, jadi aturan bisnis hanya ditulis sekali. |
| Web | Blade + Tailwind + Alpine.js, untuk semua peran |
| Mobile | Flutter, **khusus Admin SILAU & Admin Keuangan** (verifikasi berkas dan pembayaran) |
| Data | MySQL 9.7 (InnoDB), disk privat untuk berkas, disk ekspor (24 jam), disk arsip (permanen) |
| Proses latar | Queue (database lokal / Redis produksi) + Scheduler |
| Keamanan | HTTPS, session + CSRF (web), Sanctum token 12 jam (mobile), 2FA TOTP wajib untuk admin, RBAC, *optimistic locking* (409), audit log berantai *hash* |

## 2. Diagram Arsitektur & Zona Keamanan

```mermaid
flowchart LR
    subgraph Z0["Zona 0 — Internet"]
        B[Browser<br/>peserta & admin]
        F[Flutter<br/>Admin SILAU & Keuangan]
    end
    subgraph Z1["Zona 1 — Edge"]
        N[Nginx + PHP-FPM<br/>TLS, rate limit]
    end
    subgraph Z2["Zona 2 — Aplikasi Laravel"]
        R[Web routes · API v1<br/>session / Sanctum + 2FA]
        S[Service / Action layer<br/>semua aturan bisnis]
        Q[Queue & Scheduler]
    end
    subgraph Z3["Zona 3 — Data"]
        DB[(MySQL<br/>pv_app · pv_report)]
        FS[(Disk privat · ekspor · arsip)]
    end
    E[Layanan Email]

    B -- HTTPS + session --> N
    F -- HTTPS + Bearer token --> N
    N --> R --> S
    S --> DB
    S --> FS
    S --> Q
    Q --> DB
    Q --> FS
    Q --> E
    F -. tidak ada akses langsung .-> DB
```

## 3. Batas Kepercayaan (ringkas)

| Batas | Kontrol |
|---|---|
| Internet → Nginx | HTTPS/TLS ≥ 1.2, *rate limit* |
| Nginx → Laravel | Autentikasi, 2FA admin, *middleware role*, Policy, validasi Form Request, *state machine* |
| Laravel → MySQL | Akun terpisah dengan hak minimum: `pv_app` (operasi), `pv_report` (baca VIEW), `pv_migrator` (DDL saat *deploy*), `pv_backup` (dump). NIK & nomor rekening dienkripsi sebelum disimpan. |
