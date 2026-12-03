<?php

use App\Actions\Rollover\JalankanRollover;
use App\Actions\Rollover\PratinjauRollover;
use App\Actions\Tagihan\UnggahBukti;
use App\Actions\Tagihan\VerifikasiPembayaran;
use App\Models\Peminatan;
use App\Models\PeminatanPeriode;
use App\Models\PeriodeAkademik;
use App\Models\PesertaDidik;
use App\Models\Tagihan;
use App\Services\CekVersiData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/**
 * Uji wajib P10 (NFR-18): 5.000 peserta ≤ 10 menit, pratinjau ≤ 30 detik, data sintetis.
 * Lama (±beberapa menit) → hanya bila PV_UJI_KINERJA=1:  PV_UJI_KINERJA=1 php artisan test tests/Feature/P10/KinerjaRolloverTest.php
 * Peserta disebar ke 8 peminatan seed dengan tarif Semester 2 berbeda: kode unik 001–999 per nominal dasar (BR-29, T-33).
 */
it('NFR-18: rollover 5.000 peserta ≤ 10 menit, pratinjau ≤ 30 detik', function () {
    $this->seed();
    Storage::fake('private');
    Notification::fake();
    $pp = bukaPeriode();
    rekeningAktif('formulir');
    rekeningAktif('semester', 'Bank Rakyat Indonesia (BRI)', '009801000123304');
    $peminatan = Peminatan::orderBy('id')->get();
    $daftarPp = $peminatan->map(fn (Peminatan $m, int $i) => $m->id === $pp->peminatan_id ? $pp
        : PeminatanPeriode::create(['periode_pendaftaran_id' => $pp->periode_pendaftaran_id, 'peminatan_id' => $m->id, 'kuota_min' => 1]))->values();
    foreach ($peminatan as $i => $m) {
        tarifSemester($m->id, 1, 6400000);
        tarifSemester($m->id, 2, 6500000 + $i * 1000);
    }
    $lalu = PeriodeAkademik::create(['nama' => 'Lalu', 'tanggal_mulai' => now()->subMonths(3)->toDateString(), 'tanggal_selesai' => now()->addDays(5)->toDateString()]);
    $tujuan = PeriodeAkademik::create(['nama' => 'Tujuan', 'tanggal_mulai' => now()->addDays(20)->toDateString(), 'tanggal_selesai' => now()->addMonths(6)->toDateString()]);
    $keuangan = buatPengguna('admin_keuangan');
    $sa = buatPengguna('super_admin');

    // Templat: satu Peserta Didik lewat alur nyata, lalu digandakan dengan insert massal.
    $p = pendaftaranBertagihan($pp);
    $t = Tagihan::where('pendaftaran_id', $p->id)->where('jenis', 'formulir')->firstOrFail();
    app(UnggahBukti::class)($t, berkasPdf(), dataPengiriman($t->nominal_total));
    $t = $t->fresh();
    app(VerifikasiPembayaran::class)($t, CekVersiData::versi($t), 'lunas', [], null, $keuangan, 'web');
    $pd = PesertaDidik::where('pendaftaran_id', $p->id)->firstOrFail();
    DB::table('tagihans')->where('peserta_didik_id', $pd->id)->update(['status' => 'lunas', 'lunas_pada' => now(), 'periode_akademik_id' => $lalu->id]);
    DB::table('peserta_didiks')->where('id', $pd->id)->update(['status' => 'aktif']);

    $tplUser = (array) DB::table('users')->find($p->user_id);
    $tplDaftar = (array) DB::table('pendaftarans')->find($p->id);
    $tplPd = (array) DB::table('peserta_didiks')->find($pd->id);
    $tplTagihan = (array) DB::table('tagihans')->where('peserta_didik_id', $pd->id)->first();
    foreach ([&$tplUser, &$tplDaftar, &$tplPd, &$tplTagihan] as &$tpl) {
        unset($tpl['id'], $tpl['kunci_kode_unik']);
    }
    unset($tpl);

    $jumlah = 4999;
    foreach (array_chunk(range(1, $jumlah), 500) as $potong) {
        DB::table('users')->insert(array_map(fn ($i) => ['email' => "kinerja{$i}@uji.test", 'name' => "Peserta Kinerja {$i}"] + $tplUser, $potong));
        $user = DB::table('users')->where('email', 'like', 'kinerja%')->whereIn('email', array_map(fn ($i) => "kinerja{$i}@uji.test", $potong))->pluck('id', 'email');
        DB::table('pendaftarans')->insert(array_map(fn ($i) => ['user_id' => $user["kinerja{$i}@uji.test"], 'nomor_pendaftaran' => sprintf('PV-2099-%06d', $i),
            'peminatan_periode_id' => $daftarPp[$i % 8]->id] + $tplDaftar, $potong));
        $daftar = DB::table('pendaftarans')->where('nomor_pendaftaran', 'like', 'PV-2099-%')->whereIn('user_id', $user->values())->pluck('id', 'user_id');
        DB::table('peserta_didiks')->insert(array_map(fn ($i) => ['user_id' => $user["kinerja{$i}@uji.test"], 'pendaftaran_id' => $daftar[$user["kinerja{$i}@uji.test"]],
            'npd' => sprintf('MC-KIN-2099-%05d', $i), 'semester_berjalan' => 1, 'durasi_semester' => $i % 20 === 1 ? 1 : 4,
            'status' => $i % 20 === 0 ? 'belum_aktif' : 'aktif'] + $tplPd, $potong));
        $pds = DB::table('peserta_didiks')->where('npd', 'like', 'MC-KIN-%')->whereIn('user_id', $user->values())->pluck('id', 'user_id');
        DB::table('tagihans')->insert(array_map(fn ($i) => ['user_id' => $user["kinerja{$i}@uji.test"], 'pendaftaran_id' => $daftar[$user["kinerja{$i}@uji.test"]],
            'peserta_didik_id' => $pds[$user["kinerja{$i}@uji.test"]], 'kode_referensi' => sprintf('TG-2099-%06d', $i),
            'kode_unik' => 1 + intdiv($i, 20) % 999, 'nominal_total' => $tplTagihan['nominal_dasar'] + 1 + intdiv($i, 20) % 999,
            'status' => $i % 20 === 0 ? 'belum_bayar' : 'lunas', 'lunas_pada' => $i % 20 === 0 ? null : now()] + $tplTagihan, $potong));
    }
    expect(PesertaDidik::count())->toBe(5000);

    $t0 = microtime(true);
    $kelompok = app(PratinjauRollover::class)($tujuan);
    $detikPratinjau = microtime(true) - $t0;

    $t0 = microtime(true);
    $hasil = app(JalankanRollover::class)($tujuan, $sa);
    $detikRollover = microtime(true) - $t0;

    fwrite(STDERR, sprintf("\n[NFR-18] pratinjau %.1f s, rollover %.1f s; hasil %s\n", $detikPratinjau, $detikRollover, json_encode($hasil)));
    expect(count($kelompok['naik']) + count($kelompok['selesai']) + count($kelompok['tertahan']))->toBe(5000)
        // i = 1..4999: i%20==0 → Belum Aktif (249), i%20==1 → durasi 1 (250); templat (Aktif Semester 1) ikut naik
        ->and($hasil['tertahan'])->toBe(249)->and($hasil['selesai'])->toBe(250)->and($hasil['naik'])->toBe(4501)->and($hasil['tagihan_terbit'])->toBe(4501)
        ->and($detikPratinjau)->toBeLessThan(30)->and($detikRollover)->toBeLessThan(600);
})->skip(fn () => ! getenv('PV_UJI_KINERJA'), 'Uji kinerja: jalankan dengan PV_UJI_KINERJA=1');
