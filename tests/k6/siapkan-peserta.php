<?php

/*
 * PN N-3: akun peserta uji beban k6-001..k6-NNN (email terverifikasi, password UjiBeban!2026).
 * KHUSUS lokal/staging. Jalankan:
 *   php artisan tinker --execute="\$jumlah = 50; require 'tests/k6/siapkan-peserta.php';"
 * Draf milik akun k6-* dari putaran sebelumnya dibatalkan agar akun dapat memilih peminatan lagi (BR-08).
 */

use App\Models\Pendaftaran;
use App\Models\User;
use App\States\Pendaftaran\Dibatalkan;

if (app()->isProduction()) {
    throw new RuntimeException('Jangan membuat akun uji beban di produksi.');
}

$jumlah ??= 50;
$hash = bcrypt('UjiBeban!2026');

foreach (range(1, $jumlah) as $i) {
    $email = sprintf('k6-%03d@polibatam-verify.test', $i);
    $user = User::firstOrCreate(['email' => $email], [
        'name' => "Peserta Uji Beban {$i}", 'password' => $hash, 'email_verified_at' => now(), 'privacy_consented_at' => now(), 'is_active' => true,
    ]);
    $user->syncRoles(['peserta']);

    Pendaftaran::where('user_id', $user->id)->where('status', 'draf')->get()->each(function (Pendaftaran $p) {
        $p->forceFill(['alasan_batal' => 'Putaran uji beban k6 selesai'])->status->transitionTo(Dibatalkan::class);
    });
}

echo "{$jumlah} akun k6 siap.".PHP_EOL;
