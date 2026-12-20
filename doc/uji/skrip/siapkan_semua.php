<?php
// Data uji manual P10, P11, P12, PM, PN (doc/uji/PANDUAN-UJI-MANUAL.md) lewat Action asli.
// Pakai: UJI_PASS=... php siapkan_semua.php   (idempoten per akun: akun yang sudah ada dilewati)
chdir(__DIR__.'/../../..'); // jalankan dari mana saja: php doc/uji/skrip/siapkan_semua.php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Actions\Kuota\AturKuota;
use App\Actions\Master\KelolaPeminatan;
use App\Actions\Pendaftaran\{AjukanFormulir, PilihPeminatan, SelesaikanVerifikasi, SimpanDraf, UnggahDokumen, VerifikasiDokumen};
use App\Actions\Periode\KelolaPeriode;
use App\Actions\Tagihan\{SimpanVersiTarif, UnggahBukti, VerifikasiPembayaran};
use App\Models\{KriteriaChecklist, Peminatan, PeriodeAkademik, PeriodePendaftaran, Tagihan, Track, User};
use App\Services\CekVersiData;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Auth, DB};
use Illuminate\Support\Str;

$pass = getenv('UJI_PASS');
if (! $pass) {
    exit("UJI_PASS kosong\n");
}
$sa = User::where('email', 'superadmin@polibatam-verify.test')->firstOrFail();
$silau = User::where('email', 'silau@polibatam-verify.test')->firstOrFail();
$keu = User::where('email', 'keuangan@polibatam-verify.test')->firstOrFail();
$periode = PeriodePendaftaran::where('status', 'dibuka')->firstOrFail();

function berkasPdf(string $judul): UploadedFile
{
    $j = tempnam(sys_get_temp_dir(), 'pv').'.pdf';
    file_put_contents($j, Pdf::loadHTML("<h1 style='font-family:sans-serif'>{$judul}</h1><p>Dokumen contoh data uji Polibatam Verify.</p><p>".Str::random(24).'</p>')->output());

    return new UploadedFile($j, Str::slug($judul).'.pdf', 'application/pdf', null, true);
}

function berkasJpg(string $judul): UploadedFile
{
    $img = imagecreatetruecolor(640, 400);
    imagefill($img, 0, 0, imagecolorallocate($img, 230, 238, 250));
    for ($i = 0; $i < 400; $i++) { // titik acak: setiap berkas punya SHA-256 berbeda (bukti duplikat ditolak)
        imagesetpixel($img, random_int(0, 639), random_int(0, 399), imagecolorallocate($img, random_int(0, 255), random_int(0, 255), random_int(0, 255)));
    }
    imagestring($img, 5, 40, 180, $judul.' - DATA UJI', imagecolorallocate($img, 20, 40, 90));
    $j = tempnam(sys_get_temp_dir(), 'pv').'.jpg';
    imagejpeg($img, $j, 85);

    return new UploadedFile($j, Str::slug($judul).'.jpg', 'image/jpeg', null, true);
}

function peminatanUji(string $kode, string $nama, int $durasi, $periode, User $sa)
{
    Auth::setUser($sa);
    $pem = Peminatan::where('kode', $kode)->first()
        ?? app(KelolaPeminatan::class)->simpan(['track_id' => Track::where('kode', 'TI')->value('id'), 'kode' => $kode, 'nama' => $nama, 'durasi_semester' => $durasi], null, $sa);
    if (! $pem->tarifs()->exists()) {
        $tarif = ['formulir' => 300000];
        foreach (range(1, $durasi) as $n) {
            $tarif["semester_{$n}"] = 6500000;
        }
        app(SimpanVersiTarif::class)($pem, now('Asia/Jakarta')->toDateString(), $tarif, $sa);
    }

    return app(AturKuota::class)($periode, $pem, 10, 'Peminatan data uji untuk panduan uji manual.', $sa);
}

$nik = (int) (DB::table('pendaftarans')->count() + 300);
/** target: draf | diajukan | diajukan_bukti | masuk_kuota | masuk_kuota_bukti | npd | aktif */
$buat = function (string $email, string $nama, $pp, string $target) use (&$nik, $pass, $silau, $keu) {
    if (User::where('email', $email)->exists()) {
        echo "  (lewati, sudah ada) {$email}\n";

        return null;
    }
    (new User)->forceFill(['name' => $nama, 'email' => $email, 'password' => $pass, 'email_verified_at' => now(), 'is_active' => true])->save();
    $u = User::where('email', $email)->first();
    $u->syncRoles('peserta');

    Auth::setUser($u);
    $p = app(PilihPeminatan::class)($u, $pp->id);
    $nik++;
    app(SimpanDraf::class)($p, [
        'nik' => '21710208'.str_pad((string) $nik, 8, '0', STR_PAD_LEFT), 'nama_lengkap' => $nama, 'tempat_lahir' => 'Batam',
        'tanggal_lahir' => '2007-07-08', 'jenis_kelamin' => 'L', 'no_hp' => '0812'.str_pad((string) $nik, 8, '0', STR_PAD_LEFT), 'alamat' => 'Jl. Data Uji No. '.$nik.', Batam',
        'asal_sekolah' => 'SMA Negeri 1 Batam', 'tahun_lulus' => (string) now()->year,
    ]);
    if ($target === 'draf') {
        return $p->fresh();
    }
    app(UnggahDokumen::class)($p, 'ktp', berkasJpg('KTP '.$nama));
    app(UnggahDokumen::class)($p, 'ijazah_skl_rapor', berkasPdf('Ijazah / SKL - '.$nama));
    app(UnggahDokumen::class)($p, 'skhu_nilai', berkasPdf('SKHU / Daftar Nilai - '.$nama));
    $p = app(AjukanFormulir::class)($p->fresh());
    $tf = fn () => Tagihan::where('pendaftaran_id', $p->id)->where('jenis', 'formulir')->firstOrFail();
    $bayar = function (Tagihan $t) use ($u, $nama) {
        Auth::setUser($u);
        app(UnggahBukti::class)($t, berkasJpg('Bukti transfer '.$t->kode_referensi), ['tanggal_transfer' => now()->toDateString(), 'nominal_transfer' => (string) $t->nominal_total, 'bank_pengirim' => 'Bank BNI', 'nama_pengirim' => $nama]);
    };
    if ($target === 'diajukan') {
        return $p->fresh();
    }
    if ($target === 'diajukan_bukti') {
        $bayar($tf());

        return $p->fresh();
    }

    Auth::setUser($silau);
    foreach ($p->fresh()->dokumens as $d) {
        app(VerifikasiDokumen::class)($d, CekVersiData::versi($d), 'valid', KriteriaChecklist::aktifUntuk($d->jenis)->pluck('id')->all(), null, $silau, 'web');
    }
    $p = app(SelesaikanVerifikasi::class)($p->fresh(), $silau);
    if ($target === 'masuk_kuota') {
        return $p->fresh();
    }
    $bayar($tf());
    if ($target === 'masuk_kuota_bukti') {
        return $p->fresh();
    }
    Auth::setUser($keu);
    $t = $tf()->fresh();
    app(VerifikasiPembayaran::class)($t, CekVersiData::versi($t), 'lunas', [], null, $keu, 'web');
    if ($target === 'aktif') {
        $ts = Tagihan::where('pendaftaran_id', $p->id)->where('jenis', 'semester')->where('semester_ke', 1)->firstOrFail();
        $bayar($ts);
        Auth::setUser($keu);
        $ts = $ts->fresh();
        app(VerifikasiPembayaran::class)($ts, CekVersiData::versi($ts), 'lunas', [], null, $keu, 'web');
    }

    return $p->fresh();
};
$lapor = function (?object $p, string $catatan = '') {
    if (! $p) {
        return;
    }
    $tag = Tagihan::where('pendaftaran_id', $p->id)->orderBy('id')->get()->map(fn ($t) => "{$t->kode_referensi} {$t->jenis}".($t->semester_ke ? " {$t->semester_ke}" : '')." {$t->status}")->implode('; ');
    $pd = DB::table('peserta_didiks')->where('pendaftaran_id', $p->id)->first();
    echo "  {$p->user->email} -> {$p->nomor_pendaftaran} {$p->status}".($pd ? " | {$pd->npd} {$pd->status} smt {$pd->semester_berjalan}/{$pd->durasi_semester}" : '')." | [{$tag}] {$catatan}\n";
};

// ---------- Peminatan uji ----------
$ppUmum = peminatanUji('UJMAN', 'Uji Manual (data uji)', 2, $periode, $sa);
$ppSatu = peminatanUji('UJM1S', 'Uji Manual 1 Semester (data uji)', 1, $periode, $sa);
echo "Peminatan UJMAN (pp {$ppUmum->id}) & UJM1S (pp {$ppSatu->id}) pada {$periode->nama}\n";

// ---------- P10: periode akademik tujuan + peserta ----------
Auth::setUser($sa);
$tujuan = PeriodeAkademik::where('nama', 'Semester Genap 2027/2028 (uji)')->first()
    ?? app(KelolaPeriode::class)->akademik(['nama' => 'Semester Genap 2027/2028 (uji)', 'tanggal_mulai' => '2027-08-16', 'tanggal_selesai' => '2028-01-31'], null, $sa);
echo "P10 periode akademik tujuan: {$tujuan->nama} (id {$tujuan->id})\n";
$lapor($buat('p10.naik@contoh.test', 'Peserta P10 Naik', $ppUmum, 'aktif'), '=> NAIK');
$lapor($buat('p10.selesai@contoh.test', 'Peserta P10 Selesai', $ppSatu, 'aktif'), '=> SELESAI');
$p = $buat('p10.tertahan@contoh.test', 'Peserta P10 Tertahan', $ppUmum, 'npd');
if ($p) {
    $ts = Tagihan::where('pendaftaran_id', $p->id)->where('jenis', 'semester')->firstOrFail();
    Auth::setUser($p->user);
    app(UnggahBukti::class)($ts, berkasJpg('Bukti transfer '.$ts->kode_referensi), ['tanggal_transfer' => now()->toDateString(), 'nominal_transfer' => (string) $ts->nominal_total, 'bank_pengirim' => 'Bank BNI', 'nama_pengirim' => $p->nama_lengkap]);
}
$lapor($p, '=> TERTAHAN (bukti semester 1 sudah diunggah untuk TC-P10-15)');
$p = $buat('p10.lewat@contoh.test', 'Peserta P10 Dilewati', $ppUmum, 'npd');
if ($p) { // simulasi peserta baru yang mulai di periode tujuan (T-32): tagihan semester 1 dipindah ke periode tujuan
    DB::table('tagihans')->where('pendaftaran_id', $p->id)->where('jenis', 'semester')->update(['periode_akademik_id' => $tujuan->id, 'updated_at' => now()]);
}
$lapor($p, '=> DILEWATI (simulasi: tagihan semester 1 milik periode tujuan)');

// ---------- P11 ----------
echo "P11\n";
$lapor($buat('p11.draf@contoh.test', 'Peserta P11 Draf', $ppUmum, 'draf'), '=> Draf belum diajukan');

// ---------- P12 ----------
echo "P12\n";
$p = $buat('p12.kedaluwarsa@contoh.test', 'Peserta P12 Kedaluwarsa', $ppUmum, 'masuk_kuota');
if ($p) { // simulasi: Masuk Kuota 4 hari lalu
    DB::table('pendaftarans')->where('id', $p->id)->update(['waktu_masuk_kuota' => now()->subDays(4)]);
}
$lapor($p, '=> Masuk Kuota 4 hari lalu (TC-P12-06)');
$p = $buat('p12.pengingat@contoh.test', 'Peserta P12 Pengingat', $ppUmum, 'diajukan');
if ($p) {
    DB::table('tagihans')->where('pendaftaran_id', $p->id)->where('jenis', 'formulir')->update(['jatuh_tempo' => now('Asia/Jakarta')->addDays(7)->toDateString()]);
}
$lapor($p, '=> tagihan formulir jatuh tempo H-7 ('.now('Asia/Jakarta')->addDays(7)->toDateString().', TC-P12-09)');

// ---------- PM ----------
echo "PM (mobile)\n";
foreach ([1, 2, 3, 4] as $i) {
    $lapor($buat("pm.berkas{$i}@contoh.test", "Peserta Mobile Berkas {$i}", $ppUmum, 'diajukan'), '=> antrean berkas SILAU');
}
foreach ([1, 2, 3] as $i) {
    $lapor($buat("pm.bayar{$i}@contoh.test", "Peserta Mobile Bayar {$i}", $ppUmum, 'masuk_kuota_bukti'), '=> Siap diputuskan (Keuangan)');
}
$lapor($buat('pm.bayar4@contoh.test', 'Peserta Mobile Bayar 4', $ppUmum, 'diajukan_bukti'), '=> Menunggu berkas (gerbang ganda, TC-PM-14)');

// ---------- PN: retensi ----------
echo "PN\n";
$lama = DB::table('pendaftarans as p')->join('users as u', 'u.id', '=', 'p.user_id')
    ->where('p.status', 'dibatalkan')->where('u.email', 'like', 'refund.%@contoh.test')->where('p.nama_lengkap', '<>', '[dianonimkan]')
    ->orderBy('p.id')->first(['p.id', 'p.nomor_pendaftaran', 'u.email']);
if ($lama) {
    DB::table('pendaftarans')->where('id', $lama->id)->update(['updated_at' => now()->subYears(6)]);
    echo "  {$lama->email} -> {$lama->nomor_pendaftaran} Dibatalkan, updated_at = 6 tahun lalu (TC-PN-05)\n";
}
Auth::forgetUser();
