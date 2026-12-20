<?php
// Data uji P09 (doc/uji/P09.md) lewat Action asli: UJP9A = (a) NPD Terbit, (b) Masuk Kuota + bukti, (c) Diajukan; UJP9B = (d) seperti (b) untuk TC-P09-19.
// Pakai: UJI_PASS=... php siapkan_p09.php
chdir(__DIR__.'/../../..'); // jalankan dari mana saja: php doc/uji/skrip/siapkan_p09.php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Actions\Kuota\AturKuota;
use App\Actions\Master\KelolaPeminatan;
use App\Actions\Pendaftaran\{AjukanFormulir, PilihPeminatan, SelesaikanVerifikasi, SimpanDraf, UnggahDokumen, VerifikasiDokumen};
use App\Actions\Tagihan\{SimpanVersiTarif, UnggahBukti, VerifikasiPembayaran};
use App\Models\{KriteriaChecklist, Peminatan, PeriodePendaftaran, Tagihan, Track, User};
use App\Services\CekVersiData;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

$sa = User::role('super_admin')->firstOrFail();
$silau = User::where('email', 'silau@polibatam-verify.test')->firstOrFail();
$keu = User::where('email', 'keuangan@polibatam-verify.test')->firstOrFail();
$periode = PeriodePendaftaran::where('status', 'dibuka')->firstOrFail();

function pdf(string $n): UploadedFile
{
    $j = tempnam(sys_get_temp_dir(), 'pv');
    file_put_contents($j, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n".Str::random(32));

    return new UploadedFile($j, $n, null, null, true);
}

$pass = getenv('UJI_PASS');
assert($pass !== false && $pass !== '');
$nik = 20;
foreach (['UJP9A' => ['a' => 'npd', 'b' => 'bukti', 'c' => 'diajukan'], 'UJP9B' => ['d' => 'bukti']] as $kode => $daftar) {
    Auth::setUser($sa);
    $pem = Peminatan::where('kode', $kode)->first()
        ?? app(KelolaPeminatan::class)->simpan(['track_id' => Track::where('kode', 'TI')->value('id'), 'kode' => $kode, 'nama' => "Uji P09 {$kode} (data uji)", 'durasi_semester' => 2], null, $sa);
    if (! $pem->tarifs()->exists()) {
        app(SimpanVersiTarif::class)($pem, now('Asia/Jakarta')->toDateString(), ['formulir' => 300000, 'semester_1' => 6500000, 'semester_2' => 6500000], $sa);
    }
    $pp = app(AturKuota::class)($periode, $pem, 10, 'Peminatan data uji untuk skenario P09.', $sa);
    echo "peminatan {$kode} (peminatan_periode {$pp->id}) pada periode {$periode->nama}\n";

    foreach ($daftar as $huruf => $target) {
        $email = "p09.{$huruf}@contoh.test";
        if (! User::where('email', $email)->exists()) {
            (new User)->forceFill(['name' => 'Peserta P09 '.strtoupper($huruf), 'email' => $email, 'password' => $pass, 'email_verified_at' => now(), 'is_active' => true])->save();
        }
        $u = User::where('email', $email)->first();
        $u->syncRoles('peserta');

        Auth::setUser($u);
        $p = app(PilihPeminatan::class)($u, $pp->id);
        app(SimpanDraf::class)($p, [
            'nik' => '21710208070700'.($nik++), 'nama_lengkap' => $u->name, 'tempat_lahir' => 'Batam',
            'tanggal_lahir' => '2007-07-08', 'jenis_kelamin' => 'P', 'no_hp' => '0812345678'.$nik, 'alamat' => 'Jl. Uji P09 No. 1, Batam',
            'asal_sekolah' => 'SMA Negeri 3 Batam', 'tahun_lulus' => (string) now()->year,
        ]);
        foreach (['ktp', 'ijazah_skl_rapor', 'skhu_nilai'] as $jenis) {
            app(UnggahDokumen::class)($p, $jenis, pdf("{$jenis}.pdf"));
        }
        $p = app(AjukanFormulir::class)($p->fresh());

        if ($target !== 'diajukan') {
            Auth::setUser($silau);
            foreach ($p->fresh()->dokumens as $d) {
                $ids = KriteriaChecklist::aktifUntuk($d->jenis)->pluck('id')->all();
                app(VerifikasiDokumen::class)($d, CekVersiData::versi($d), 'valid', $ids, null, $silau, 'web');
            }
            $p = app(SelesaikanVerifikasi::class)($p->fresh(), $silau);
            Auth::setUser($u);
            $t = Tagihan::where('pendaftaran_id', $p->id)->where('jenis', 'formulir')->firstOrFail();
            app(UnggahBukti::class)($t, pdf('bukti.pdf'), ['tanggal_transfer' => now()->toDateString(), 'nominal_transfer' => (string) $t->nominal_total, 'bank_pengirim' => 'Bank BNI', 'nama_pengirim' => $u->name]);
            if ($target === 'npd') {
                Auth::setUser($keu);
                $t = $t->fresh();
                app(VerifikasiPembayaran::class)($t, CekVersiData::versi($t), 'lunas', [], null, $keu, 'web');
            }
        }
        $p = $p->fresh();
        $tag = Tagihan::where('pendaftaran_id', $p->id)->get()->map(fn ($t) => "{$t->kode_referensi} {$t->status}")->implode(', ');
        echo "  ({$huruf}) {$email} -> {$p->nomor_pendaftaran} status={$p->status} tagihan=[{$tag}]\n";
    }
}

