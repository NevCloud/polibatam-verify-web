<?php

use App\Actions\Arsip\BuatArsipPeriode;
use App\Actions\Pendaftaran\PilihPeminatan;
use App\Actions\Periode\TutupPeriode;
use App\Events\PeriodeDitutup;
use App\Jobs\BuatArsipPeriode as JobArsip;
use App\Models\ArsipPeriode;
use App\Models\AuditLog;
use App\Models\Pendaftaran;
use App\Models\PeriodePendaftaran;
use App\Notifications\Pemberitahuan;
use App\Services\NikHasher;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    Storage::fake('private');
    Notification::fake();
    $this->pp = bukaPeriode();
    rekeningAktif('formulir');
    $this->diajukan = pendaftaranBertagihan($this->pp, false); // Diajukan, NIK 2171020807070003
    $this->kuota = pendaftaranBertagihan($this->pp);           // Masuk Kuota
    $this->draf = app(PilihPeminatan::class)(buatPengguna('peserta', ['name' => 'Rahasia Draf']), $this->pp->id);
    DB::table('pendaftarans')->where('id', $this->draf->id)->update(['nama_lengkap' => 'Rahasia Draf']);
    foreach (['silau' => 'admin_silau', 'sa' => 'super_admin', 'keuangan' => 'admin_keuangan', 'track' => 'admin_track'] as $k => $role) {
        $this->{$k} = buatPengguna($role);
        pasang2fa($this->{$k});
    }
});

function eksporData(string $siapa, array $data)
{
    return test()->actingAs(test()->{$siapa})->post(route('admin.data-pendaftaran.ekspor'), $data);
}

/** Baca semua sel lembar pertama/kedua dari file xlsx di disk. */
function isiXlsx(string $disk, string $path, int $lembar = 0): array
{
    $tmp = tempnam(sys_get_temp_dir(), 'xl').'.xlsx';
    file_put_contents($tmp, Storage::disk($disk)->get($path));

    return IOFactory::load($tmp)->getSheet($lembar)->toArray();
}

it('Uji wajib BR-64/AC-31.1/31.2: Draf tidak muncul di daftar, detail (404), VIEW; hanya jumlahnya', function () {
    $this->actingAs($this->keuangan)->get(route('admin.data-pendaftaran.index', ['periode' => $this->pp->periode_pendaftaran_id]))->assertOk()
        ->assertSee($this->diajukan->nomor_pendaftaran)->assertSee($this->kuota->nomor_pendaftaran)
        ->assertDontSee($this->draf->nomor_pendaftaran)->assertDontSee('Rahasia Draf')->assertSee('1 draf tidak ditampilkan')
        ->assertSee('2171 •••• •••• 0003', false)->assertDontSee('2171020807070003')
        ->assertDontSee('Ekspor Excel'); // AC-31.8: tombol ekspor disembunyikan untuk Keuangan

    $this->actingAs($this->track)->get(route('admin.data-pendaftaran.show', $this->draf->nomor_pendaftaran))->assertNotFound();
    $this->actingAs($this->track)->get(route('admin.data-pendaftaran.show', $this->diajukan->nomor_pendaftaran))->assertOk()
        ->assertSee('Data formulir')->assertSee('KTP')->assertDontSee('Selesaikan verifikasi')->assertDontSee('2171020807070003');
    expect(DB::connection('mysql_report')->table('v_data_pendaftaran')->where('pendaftaran_id', $this->draf->id)->exists())->toBeFalse();
    $this->actingAs(buatPengguna('peserta'))->get(route('admin.data-pendaftaran.index'))->assertForbidden();
});

it('AC-31.3: filter status & cari NIK (hash), nomor, nama', function () {
    $lihat = fn (array $q) => $this->actingAs($this->silau)->get(route('admin.data-pendaftaran.index', $q))->assertOk();
    $lihat(['status' => 'masuk_kuota'])->assertSee($this->kuota->nomor_pendaftaran)->assertDontSee($this->diajukan->nomor_pendaftaran);
    $lihat(['q' => $this->diajukan->nomor_pendaftaran])->assertSee($this->diajukan->nomor_pendaftaran)->assertDontSee($this->kuota->nomor_pendaftaran);
    DB::table('pendaftarans')->where('id', $this->kuota->id)->update(['nik_hash' => app(NikHasher::class)->hash('3171000000000001')]);
    $lihat(['q' => '3171000000000001'])->assertSee($this->kuota->nomor_pendaftaran)->assertDontSee($this->diajukan->nomor_pendaftaran);
    $lihat(['q' => 'tidak-ada-yang-cocok'])->assertSee('Tidak ada pendaftaran');
});

it('Uji wajib AC-31.8: ekspor ditolak untuk Admin Keuangan/Track (403)', function (string $siapa) {
    eksporData($siapa, ['format' => 'xlsx'])->assertForbidden();
    expect(Storage::disk('ekspor')->allFiles())->toBe([]);
})->with(['keuangan', 'track']);

it('FR-64/AC-31.6/31.7: ekspor Excel tanpa Draf, NIK tersamar, tercatat; baris terpilih saja; PDF', function () {
    $r = eksporData('silau', ['format' => 'xlsx', 'filter' => ['periode' => (string) $this->pp->periode_pendaftaran_id]]);
    $r->assertRedirect();
    $tautan = $r->headers->get('Location');
    expect($tautan)->toContain('/admin/data-pendaftaran/unduh');

    [$file] = Storage::disk('ekspor')->allFiles();
    $isi = isiXlsx('ekspor', $file);
    $nomor = array_column(array_slice($isi, 1), 0);
    expect($isi[0])->toContain('NIK')->and($nomor)->toContain($this->diajukan->nomor_pendaftaran)->toContain($this->kuota->nomor_pendaftaran)
        ->not->toContain($this->draf->nomor_pendaftaran)
        ->and(json_encode($isi, JSON_UNESCAPED_UNICODE))->not->toContain('2171020807070003')->toContain('2171 •••• •••• 0003');
    $this->actingAs($this->silau)->get($tautan)->assertOk()->assertDownload();

    $log = AuditLog::where('aksi', 'ekspor_data_pendaftaran')->sole();
    expect($log->user_id)->toBe($this->silau->id)->and($log->nilai_sesudah)->toMatchArray(['format' => 'xlsx', 'jumlah_baris' => 2]);

    Storage::fake('ekspor');
    eksporData('sa', ['format' => 'xlsx', 'pilih' => [$this->kuota->id, $this->draf->id]])->assertRedirect();
    $isi = isiXlsx('ekspor', Storage::disk('ekspor')->allFiles()[0]);
    expect(count($isi))->toBe(2)->and($isi[1][0])->toBe($this->kuota->nomor_pendaftaran); // Draf terpilih tetap tidak ikut

    eksporData('silau', ['format' => 'pdf'])->assertRedirect();
    expect(collect(Storage::disk('ekspor')->allFiles())->filter(fn ($f) => str_ends_with($f, '.pdf')))->toHaveCount(1);
});

it('Uji wajib AC-31.9/NFR-50: tautan ekspor 410 setelah 24 jam; ekspor:bersihkan menghapus file tanpa menyentuh disk arsip', function () {
    Storage::disk('arsip')->put('periode-1/arsip.xlsx', 'arsip');
    $tautan = eksporData('silau', ['format' => 'xlsx'])->headers->get('Location');
    expect(Storage::disk('ekspor')->allFiles())->toHaveCount(1);

    $this->travel(23)->hours();
    Artisan::call('ekspor:bersihkan');
    expect(Storage::disk('ekspor')->allFiles())->toHaveCount(1);

    $this->travel(2)->hours();
    $this->flushSession();
    $this->actingAs($this->silau)->get($tautan)->assertStatus(410);
    Artisan::call('ekspor:bersihkan');
    expect(Storage::disk('ekspor')->allFiles())->toBe([])->and(Storage::disk('arsip')->exists('periode-1/arsip.xlsx'))->toBeTrue();
    $this->actingAs($this->silau)->get(str_replace('signature=', 'signature=x', $tautan))->assertForbidden(); // tautan diubah
});

it('Uji wajib FR-65/AC-32.1/32.2: arsip dibuat saat periode ditutup, sekali per periode walau penutupan terpicu berulang', function () {
    DB::table('periode_pendaftarans')->where('id', $this->pp->periode_pendaftaran_id)->update(['tanggal_selesai' => now()->subMinute()]);
    Artisan::call('periode:tutup'); // TutupPeriode → PeriodeDitutup → job arsip (sync di tes)

    $a = ArsipPeriode::sole();
    expect($a->status->getValue())->toBe('tersedia')->and($a->jumlah_baris)->toBe(2)->and($a->sha256)->toBe(hash('sha256', Storage::disk('arsip')->get($a->path)))
        ->and($a->ringkasan['draf_dibatalkan'])->toBe(1)->and($a->ringkasan['per_status'])->toBe(['diajukan' => 1, 'masuk_kuota' => 1]);
    $data = isiXlsx('arsip', $a->path);
    expect(array_column(array_slice($data, 1), 0))->not->toContain($this->draf->nomor_pendaftaran)
        ->and(json_encode($data, JSON_UNESCAPED_UNICODE))->not->toContain('2171020807070003')
        ->and(json_encode(isiXlsx('arsip', $a->path, 1), JSON_UNESCAPED_UNICODE))->toContain('Draf dibatalkan saat penutupan');
    expect(AuditLog::where('aksi', 'buat_arsip_periode')->count())->toBe(1);

    $periode = PeriodePendaftaran::find($this->pp->periode_pendaftaran_id);
    PeriodeDitutup::dispatch($periode);
    app(BuatArsipPeriode::class)($periode);
    Artisan::call('periode:tutup');
    expect(ArsipPeriode::count())->toBe(1)->and(Storage::disk('arsip')->allFiles())->toHaveCount(1)
        ->and(ArsipPeriode::sole()->sha256)->toBe($a->sha256);
});

it('Uji wajib BR-69: akun aplikasi tidak dapat menimpa atau menghapus arsip Tersedia (trigger)', function () {
    $a = app(BuatArsipPeriode::class)(PeriodePendaftaran::find($this->pp->periode_pendaftaran_id));
    expect(fn () => DB::table('arsip_periodes')->where('id', $a->id)->update(['sha256' => str_repeat('0', 64)]))->toThrow(QueryException::class)
        ->and(fn () => DB::table('arsip_periodes')->where('id', $a->id)->delete())->toThrow(QueryException::class);
    DB::table('arsip_periodes')->where('id', $a->id)->update(['diperiksa_pada' => now()]); // kolom pemeriksaan boleh
    expect($a->fresh()->sha256)->toBe($a->sha256);
});

it('Uji wajib AC-32.3/32.5/32.7: unduh tercatat; checksum dimanipulasi → ditolak + peringatan; Keuangan/Track 403', function () {
    $a = app(BuatArsipPeriode::class)(PeriodePendaftaran::find($this->pp->periode_pendaftaran_id));
    $this->actingAs($this->silau)->get(route('admin.arsip-periode.index'))->assertOk()->assertSee('Tersedia')->assertSee('Unduh')->assertDontSee('Coba buat ulang');
    $this->actingAs($this->silau)->get(route('admin.arsip-periode.unduh', $a))->assertOk()->assertDownload($a->nama_file);
    expect(AuditLog::where('aksi', 'unduh_arsip')->where('hasil', 'berhasil')->sole()->user_id)->toBe($this->silau->id);

    foreach (['keuangan', 'track'] as $k) {
        $this->actingAs($this->{$k})->get(route('admin.arsip-periode.index'))->assertForbidden();
        $this->actingAs($this->{$k})->get(route('admin.arsip-periode.unduh', $a))->assertForbidden();
    }

    Storage::disk('arsip')->put($a->path, 'isi dimanipulasi');
    $this->actingAs($this->sa)->from(route('admin.arsip-periode.index'))->get(route('admin.arsip-periode.unduh', $a))
        ->assertRedirect(route('admin.arsip-periode.index'))->assertSessionHasErrors('arsip');
    expect(AuditLog::where('aksi', 'unduh_arsip')->where('hasil', 'gagal')->count())->toBe(1);
    Notification::assertSentTo($this->sa, Pemberitahuan::class, fn ($n) => $n->kanal === 'database' && str_contains($n->judul, 'tidak dapat diverifikasi'));

    Artisan::call('arsip:periksa-integritas'); // NFR-49 bulanan
    expect($a->fresh()->diperiksa_pada)->not->toBeNull();
});

it('AC-32.6/A-61: gagal setelah 3 percobaan → Gagal + notifikasi; Super Admin memicu ulang', function () {
    $job = new JobArsip($this->pp->periode_pendaftaran_id);
    expect($job->tries)->toBe(3);
    ArsipPeriode::create(['periode_pendaftaran_id' => $this->pp->periode_pendaftaran_id, 'status' => 'diproses', 'percobaan' => 3]);
    $job->failed(new RuntimeException('Disk arsip penuh'));

    $a = ArsipPeriode::sole();
    expect($a->status->getValue())->toBe('gagal')->and($a->galat_terakhir)->toBe('Disk arsip penuh');
    Notification::assertSentTo($this->sa, Pemberitahuan::class, fn ($n) => $n->kanal === 'database' && str_contains($n->judul, 'gagal dibuat'));

    $this->actingAs($this->silau)->get(route('admin.arsip-periode.index'))->assertSee('Gagal')->assertDontSee('Coba buat ulang');
    $this->actingAs($this->silau)->post(route('admin.arsip-periode.ulang', $a))->assertForbidden();
    $this->actingAs($this->sa)->post(route('admin.arsip-periode.ulang', $a))->assertRedirect();
    expect($a->fresh()->status->getValue())->toBe('tersedia')->and($a->fresh()->percobaan)->toBe(4);
});

it('Uji wajib BR-68: nomor pendaftaran unik — penghitung berurutan + UNIQUE menolak duplikat', function () {
    $nomor = collect(range(1, 25))->map(fn () => app(PilihPeminatan::class)(buatPengguna('peserta'), $this->pp->id)->nomor_pendaftaran);
    expect($nomor->unique()->count())->toBe(25)->and($nomor->every(fn ($n) => preg_match('/^PV-\d{4}-\d{6}$/', $n)))->toBeTrue();
    $salin = (array) DB::table('pendaftarans')->find($this->draf->id);
    unset($salin['id']);
    $salin['user_id'] = buatPengguna('peserta')->id;
    expect(fn () => DB::table('pendaftarans')->insert($salin))->toThrow(QueryException::class); // pengaman terakhir saat balapan
});

it('BR-65: penutupan periode idempoten — Draf dibatalkan sekali, eksekusi kedua tidak mengubah apa pun', function () {
    DB::table('periode_pendaftarans')->where('id', $this->pp->periode_pendaftaran_id)->update(['tanggal_selesai' => now()->subMinute()]);
    expect(app(TutupPeriode::class)())->toBe(1)->and(app(TutupPeriode::class)())->toBe(0)
        ->and(Pendaftaran::find($this->draf->id)->status->getValue())->toBe('dibatalkan')
        ->and(AuditLog::where('aksi', 'tutup_periode')->count())->toBe(1);
});
