<?php

use App\Services\PemantauJadwal;
use Illuminate\Support\Facades\Schedule;

// Jadwal (CLAUDE.md "Scheduler Penting"); jam dalam WIB (NFR-30).
Schedule::command('audit:verifikasi-hash')->dailyAt('02:00')->timezone('Asia/Jakarta'); // NFR-31

// NFR-25: setiap proses di bawah dicoba ulang otomatis bila gagal; alert tim teknis setelah 3 kegagalan berturut-turut.
$pantau = fn (string $perintah) => app(PemantauJadwal::class)->pasang(Schedule::command($perintah), $perintah);

// P04
$pantau('pendaftaran:batalkan-kedaluwarsa')->hourly()->withoutOverlapping(); // BR-21
$pantau('periode:tutup')->everyFifteenMinutes()->withoutOverlapping(); // BR-65, FR-25

// P10
$pantau('periode:buka')->everyFifteenMinutes()->withoutOverlapping(); // AC-25.3
$pantau('rollover:peringatan')->dailyAt('08:00')->timezone('Asia/Jakarta'); // FR-58

// P11
$pantau('ekspor:bersihkan')->hourly()->withoutOverlapping(); // BR-67, NFR-50
$pantau('arsip:periksa-integritas')->monthlyOn(1, '03:00')->timezone('Asia/Jakarta'); // NFR-49

// P12
$pantau('tagihan:kirim-pengingat')->dailyAt('07:00')->timezone('Asia/Jakarta')->withoutOverlapping(); // FR-53, FR-54, BR-57

// P05
$pantau('tagihan:cek-tanpa-jatuh-tempo')->dailyAt('07:00')->timezone('Asia/Jakarta'); // FR-57

// PN (NFR-13)
$pantau('retensi:anonimkan')->monthlyOn(1, '04:00')->timezone('Asia/Jakarta');
