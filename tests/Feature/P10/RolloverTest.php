<?php

use App\Actions\Rollover\JalankanRollover;
use App\Actions\Tagihan\UnggahBukti;
use App\Actions\Tagihan\VerifikasiPembayaran;
use App\Jobs\JalankanRollover as JobRollover;
use App\Models\AuditLog;
use App\Models\PeriodeAkademik;
use App\Models\PesertaDidik;
use App\Models\Tagihan;
use App\Notifications\Pemberitahuan;
use App\Services\AuditLogger;
use App\Services\CekVersiData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    Storage::fake('private');
    Notification::fake();
    $this->pp = bukaPeriode();
    rekeningAktif('formulir');
    rekeningAktif('semester', 'Bank Rakyat Indonesia (BRI)', '009801000123304');
    foreach ([1, 2, 3] as $n) {
        tarifSemester($this->pp->peminatan_id, $n, 6500000 + $n);
    }
    $this->keuangan = buatPengguna('admin_keuangan');
    $this->sa = buatPengguna('super_admin');
    pasang2fa($this->sa);
    // Semester berjalan (sudah mulai) dan periode tujuan rollover (mulai 20 hari lagi)
    $this->lalu = PeriodeAkademik::create(['nama' => 'Ganjil 2026/2027', 'tanggal_mulai' => now()->subMonths(3)->toDateString(), 'tanggal_selesai' => now()->addDays(5)->toDateString()]);
    $this->tujuan = PeriodeAkademik::create(['nama' => 'Genap 2026/2027', 'tanggal_mulai' => now()->addDays(20)->toDateString(), 'tanggal_selesai' => now()->addMonths(6)->toDateString()]);
});

/**
 * Peserta Didik lewat alur nyata (formulir Lunas → NPD), lalu keadaan semester disetel langsung:
 * semester N, durasi D, status, status tagihan semester N, dan periode akademik tagihan itu.
 */
function pesertaRollover(int $n, int $d, string $status, string $statusTagihan, ?PeriodeAkademik $periode): PesertaDidik
{
    $p = pendaftaranBertagihan(test()->pp);
    $t = Tagihan::where('pendaftaran_id', $p->id)->where('jenis', 'formulir')->firstOrFail();
    app(UnggahBukti::class)($t, berkasPdf(), dataPengiriman($t->nominal_total));
    $t = $t->fresh();
    app(VerifikasiPembayaran::class)($t, CekVersiData::versi($t), 'lunas', [], null, test()->keuangan, 'web');

    $pd = PesertaDidik::where('pendaftaran_id', $p->id)->firstOrFail();
    DB::table('peserta_didiks')->where('id', $pd->id)->update(['semester_berjalan' => $n, 'durasi_semester' => $d, 'status' => $status]);
    DB::table('tagihans')->where('peserta_didik_id', $pd->id)->update(['semester_ke' => $n, 'status' => $statusTagihan,
        'periode_akademik_id' => $periode?->id, 'lunas_pada' => $statusTagihan === 'lunas' ? now() : null]);

    return $pd->fresh();
}

/** Satu peserta per baris tabel transisi §4.3 + yang dilewati / tidak diproses. */
function skenarioRollover(): array
{
    $lalu = test()->lalu;

    return [
        'naik' => pesertaRollover(1, 3, 'aktif', 'lunas', $lalu),           // Aktif N < D
        'selesai' => pesertaRollover(3, 3, 'aktif', 'lunas', $lalu),        // Aktif N = D
        'tertahan' => pesertaRollover(2, 3, 'belum_aktif', 'belum_bayar', $lalu), // Belum Aktif, tagihan N belum Lunas
        'tanpaPeriode' => pesertaRollover(1, 3, 'aktif', 'lunas', null),    // tagihan tanpa periode = periode sebelumnya → naik
        'baru' => pesertaRollover(1, 3, 'belum_aktif', 'belum_bayar', test()->tujuan), // mulai di periode tujuan → dilewati
        'tetapTertahan' => pesertaRollover(2, 3, 'tertahan', 'belum_bayar', $lalu),    // Tertahan tidak diproses
    ];
}

function jalankanRolloverWeb(array $data = ['setuju' => '1'])
{
    return test()->actingAs(test()->sa)->post(route('admin.rollover.jalankan', test()->tujuan), $data);
}

it('FR-51/AC-26.1: pratinjau menghitung & menampilkan daftar naik, Selesai Masa Program, Tertahan, dilewati', function () {
    $x = skenarioRollover();

    $this->actingAs($this->sa)->get(route('admin.rollover.index', ['periode' => $this->tujuan->id]))->assertOk()
        ->assertSeeInOrder(['Naik semester', '2', 'Selesai Masa Program', '1', 'Tertahan', '1', 'Dilewati (mulai di periode ini)', '1'])
        ->assertSee($x['tertahan']->npd)->assertSee('Semester 2 belum Lunas')->assertSee('Menjadi Belum Aktif Semester 2')
        ->assertSee('Konfirmasi rollover');
});

it('Uji wajib §4.3/BR-45/AC-26.2–26.4: setiap baris transisi; tagihan N+1 untuk periode tujuan dengan jatuh tempo H-7', function () {
    $x = skenarioRollover();

    jalankanRolloverWeb()->assertRedirect(route('admin.rollover.index', ['periode' => $this->tujuan->id]))->assertSessionHasNoErrors();

    $status = fn (string $k) => [$x[$k]->fresh()->status->getValue(), $x[$k]->fresh()->semester_berjalan];
    expect($status('naik'))->toBe(['belum_aktif', 2])
        ->and($status('tanpaPeriode'))->toBe(['belum_aktif', 2])
        ->and($status('selesai'))->toBe(['selesai_masa_program', 3])
        ->and($status('tertahan'))->toBe(['tertahan', 2])
        ->and($status('baru'))->toBe(['belum_aktif', 1])
        ->and($status('tetapTertahan'))->toBe(['tertahan', 2]);

    $baru = Tagihan::where('peserta_didik_id', $x['naik']->id)->where('semester_ke', 2)->sole();
    expect($baru->periode_akademik_id)->toBe($this->tujuan->id)->and($baru->nominal_dasar)->toBe(6500002)
        ->and($baru->jatuh_tempo->toDateString())->toBe($this->tujuan->tanggal_mulai->copy()->subDays(7)->toDateString())
        ->and($baru->status->getValue())->toBe('belum_bayar');
    // Tanpa tagihan baru untuk Selesai, Tertahan, dilewati
    foreach (['selesai', 'tertahan', 'baru', 'tetapTertahan'] as $k) {
        expect(Tagihan::where('peserta_didik_id', $x[$k]->id)->count())->toBe(1);
    }

    $t = $this->tujuan->fresh();
    expect($t->rollover_dijalankan_pada)->not->toBeNull()->and($t->rollover_dijalankan_oleh)->toBe($this->sa->id);
    $log = AuditLog::where('aksi', 'rollover')->sole();
    expect($log->user_id)->toBe($this->sa->id)->and($log->nilai_sesudah)->toMatchArray(['naik' => 2, 'selesai' => 1, 'tertahan' => 1, 'dilewati' => 1, 'tagihan_terbit' => 2]);
    Notification::assertSentTo($x['selesai']->user, Pemberitahuan::class, fn ($n) => $n->kanal === 'database' && $n->judul === 'Masa program selesai');
    Notification::assertSentTo($x['tertahan']->user, Pemberitahuan::class, fn ($n) => $n->kanal === 'database' && str_starts_with($n->judul, 'Status Tertahan'));
    Notification::assertSentTo($this->sa, Pemberitahuan::class, fn ($n) => $n->kanal === 'database' && $n->judul === 'Rollover Genap 2026/2027 selesai');

    $this->actingAs($this->sa)->get(route('admin.rollover.index', ['periode' => $this->tujuan->id]))->assertSee('selesai')->assertDontSee('Konfirmasi rollover');
});

it('Uji wajib BR-44/AC-26.5: eksekusi kedua untuk periode yang sama ditolak', function () {
    skenarioRollover();
    jalankanRolloverWeb()->assertSessionHasNoErrors();
    $tagihan = Tagihan::count();

    jalankanRolloverWeb()->assertSessionHasErrors('periode');
    expect(fn () => app(JalankanRollover::class)($this->tujuan, $this->sa))->toThrow(ValidationException::class);
    expect(Tagihan::count())->toBe($tagihan)->and(AuditLog::where('aksi', 'rollover')->count())->toBe(1);
});

it('Uji wajib AC-26.6: kegagalan di tengah membatalkan seluruh rollover (rollback) dan Super Admin diberi tahu', function () {
    $x = skenarioRollover();
    $tagihan = Tagihan::count();
    $palsu = Mockery::mock(AuditLogger::class);
    $palsu->shouldReceive('catat')->andReturnUsing(fn (string $aksi) => $aksi === 'rollover' ? throw new RuntimeException('disk penuh') : new AuditLog);
    $palsu->shouldIgnoreMissing();
    app()->instance(AuditLogger::class, $palsu);

    jalankanRolloverWeb()->assertServerError(); // antrean sync di tes: galat job muncul sebagai 500; di produksi job gagal di worker

    expect($x['naik']->fresh()->status->getValue())->toBe('aktif')->and($x['naik']->fresh()->semester_berjalan)->toBe(1)
        ->and($x['selesai']->fresh()->status->getValue())->toBe('aktif')->and($x['tertahan']->fresh()->status->getValue())->toBe('belum_aktif')
        ->and(Tagihan::count())->toBe($tagihan)->and($this->tujuan->fresh()->rollover_dijalankan_pada)->toBeNull()
        ->and(Cache::has(JobRollover::kunciProses($this->tujuan->id)))->toBeFalse()
        ->and(Cache::get(JobRollover::kunciGagal($this->tujuan->id)))->toBe('disk penuh');
    Notification::assertSentTo($this->sa, Pemberitahuan::class, fn ($n) => $n->kanal === 'database' && str_starts_with($n->judul, 'Rollover gagal'));
});

it('BR-46: Tertahan kembali Aktif Semester N setelah tunggakan Lunas, lalu ikut rollover berikutnya', function () {
    $x = skenarioRollover();
    jalankanRolloverWeb();
    $t = Tagihan::where('peserta_didik_id', $x['tertahan']->id)->sole();
    app(UnggahBukti::class)($t, berkasPdf(), dataPengiriman($t->nominal_total));
    $t = $t->fresh();
    app(VerifikasiPembayaran::class)($t, CekVersiData::versi($t), 'lunas', [], null, $this->keuangan, 'web');

    expect($x['tertahan']->fresh()->status->getValue())->toBe('aktif')->and($x['tertahan']->fresh()->semester_berjalan)->toBe(2);
});

it('Rollover: konfirmasi wajib dicentang; hanya Super Admin', function () {
    skenarioRollover();
    jalankanRolloverWeb([])->assertSessionHasErrors('setuju');
    expect($this->tujuan->fresh()->rollover_dijalankan_pada)->toBeNull();

    foreach (['admin_silau', 'admin_keuangan', 'admin_track', 'peserta'] as $role) {
        $u = buatPengguna($role);
        pasang2fa($u);
        $this->actingAs($u)->get(route('admin.rollover.index'))->assertForbidden();
        $this->actingAs($u)->post(route('admin.rollover.jalankan', $this->tujuan), ['setuju' => '1'])->assertForbidden();
        $this->actingAs($u)->get(route('admin.periode-pendaftaran.index'))->assertForbidden();
        $this->actingAs($u)->post(route('admin.periode-akademik.store'), [])->assertForbidden();
    }
    expect(fn () => app(JalankanRollover::class)($this->tujuan, $this->keuangan))->toThrow(HttpException::class);
});

it('FR-58/BR-44: peringatan rollover H-14 ke Super Admin, diulang sampai dijalankan', function () {
    DB::table('periode_akademiks')->where('id', $this->lalu->id)->update(['rollover_dijalankan_pada' => now()]);
    $judul = fn ($n) => $n->kanal === 'database' && $n->judul === 'Rollover Genap 2026/2027 belum dijalankan';

    expect(Artisan::call('rollover:peringatan'))->toBe(0);
    Notification::assertNotSentTo($this->sa, Pemberitahuan::class, $judul); // tujuan masih H-20

    $this->travel(7)->days(); // H-13
    Artisan::call('rollover:peringatan');
    Notification::assertSentTo($this->sa, Pemberitahuan::class, $judul);
    $this->travel(1)->days(); // diulang keesokan harinya
    Artisan::call('rollover:peringatan');
    Notification::assertSentToTimes($this->sa, Pemberitahuan::class, 4); // 2 hari × (database + mail)

    Notification::fake();
    DB::table('periode_akademiks')->where('id', $this->tujuan->id)->update(['rollover_dijalankan_pada' => now()]);
    Artisan::call('rollover:peringatan');
    Notification::assertNothingSent();
});
