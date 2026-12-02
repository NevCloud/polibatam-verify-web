<?php

use App\Actions\Kuota\BatalkanPeminatan;
use App\Actions\Pendaftaran\PilihPeminatan;
use App\Actions\Refund\HitungRefund;
use App\Actions\Tagihan\UnggahBukti;
use App\Actions\Tagihan\VerifikasiPembayaran;
use App\Models\AuditLog;
use App\Models\Pendaftaran;
use App\Models\Refund;
use App\Models\RefundItem;
use App\Models\Tagihan;
use App\Notifications\Pemberitahuan;
use App\Services\AuditLogger;
use App\Services\CekVersiData;
use App\Support\Ui\Format;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    Storage::fake('private');
    Notification::fake();
    $this->pp = bukaPeriode('TRPL', [], ['kuota_min' => 10]);
    rekeningAktif('formulir');
    rekeningAktif('semester', 'Bank Rakyat Indonesia (BRI)', '009801000123304');
    tarifSemester($this->pp->peminatan_id, 1, 6500000);
    $this->keuangan = buatPengguna('admin_keuangan');
    pasang2fa($this->keuangan);
    $this->sa = buatPengguna('super_admin');
    pasang2fa($this->sa);
});

/** Bukti terunggah → tagihan formulir Menunggu Verifikasi. */
function bayarFormulir(Pendaftaran $p): Tagihan
{
    $t = Tagihan::where('pendaftaran_id', $p->id)->where('jenis', 'formulir')->firstOrFail();
    app(UnggahBukti::class)($t, berkasPdf(), dataPengiriman($t->nominal_total));

    return $t->fresh();
}

/** Formulir Lunas → NPD Terbit + Peserta Didik + tagihan Semester 1 (Belum Bayar). */
function pendaftarNpd(): Pendaftaran
{
    $p = pendaftaranBertagihan(test()->pp);
    $t = bayarFormulir($p);
    app(VerifikasiPembayaran::class)($t, CekVersiData::versi($t), 'lunas', [], null, test()->keuangan, 'web');

    return $p->fresh();
}

function tutupPeriode(): void
{
    DB::table('periode_pendaftarans')->where('id', test()->pp->periode_pendaftaran_id)
        ->update(['status' => 'ditutup', 'tanggal_selesai' => now()->subMinute(), 'ditutup_pada' => now()]);
}

function batalkan(array $data = ['dasar' => 'kuota_minimum', 'alasan' => 'NPD Terbit 1 dari minimum 10.'])
{
    return test()->actingAs(test()->sa)->post(route('admin.evaluasi-kuota.batalkan', test()->pp->id), $data);
}

/** Skenario lengkap: NPD Terbit (Lunas), Masuk Kuota + bukti (Menunggu Verifikasi), Diajukan belum bayar, Draf. */
function skenarioPeminatan(): array
{
    $npd = pendaftarNpd();
    $mv = pendaftaranBertagihan(test()->pp);
    bayarFormulir($mv);
    $belum = pendaftaranBertagihan(test()->pp, false);
    $draf = app(PilihPeminatan::class)(buatPengguna('peserta'), test()->pp->id);
    tutupPeriode();

    return compact('npd', 'mv', 'belum', 'draf');
}

it('Uji wajib FR-41/BR-24/K-34: pembatalan peminatan atomik — semua pendaftaran, Peserta Didik, tagihan terbuka, refund', function () {
    ['npd' => $npd, 'mv' => $mv, 'belum' => $belum, 'draf' => $draf] = skenarioPeminatan();

    batalkan()->assertRedirect()->assertSessionHasNoErrors();

    $pp = $this->pp->fresh();
    expect($pp->status)->toBe('dibatalkan')->and($pp->dasar_pembatalan)->toBe('kuota_minimum')->and($pp->dibatalkan_oleh)->toBe($this->sa->id);
    foreach ([$npd, $mv, $belum, $draf] as $p) {
        expect($p->fresh()->status->getValue())->toBe('dibatalkan')->and($p->fresh()->alasan_batal)->toContain('dibatalkan');
    }
    expect($npd->pesertaDidik()->first()->status->getValue())->toBe('dibatalkan');
    // Lunas tetap Lunas (dikembalikan lewat refund); semester Belum Bayar, MV, dan formulir Belum Bayar → Dibatalkan
    expect(Tagihan::where('pendaftaran_id', $npd->id)->pluck('status', 'jenis')->map(fn ($s) => (string) $s->getValue())->all())
        ->toBe(['formulir' => 'lunas', 'semester' => 'dibatalkan'])
        ->and(Tagihan::where('pendaftaran_id', $mv->id)->first()->status->getValue())->toBe('dibatalkan')
        ->and(Tagihan::where('pendaftaran_id', $belum->id)->first()->status->getValue())->toBe('dibatalkan');
    // Refund hanya untuk yang sudah membayar (Lunas / Menunggu Verifikasi)
    expect(Refund::pluck('pendaftaran_id')->sort()->values()->all())->toBe([$npd->id, $mv->id])
        ->and(Refund::first()->status->getValue())->toBe('menunggu_data_rekening');
    $log = AuditLog::where('aksi', 'batal_peminatan')->sole();
    expect($log->user_id)->toBe($this->sa->id)->and($log->nilai_sesudah['dasar'])->toBe('kuota_minimum')->and($log->nilai_sesudah['refund'])->toBe(2);
    Notification::assertSentTo($npd->user, Pemberitahuan::class, fn ($n) => $n->kanal === 'database' && str_contains($n->judul, 'refund'));
    Notification::assertSentTo($belum->user, Pemberitahuan::class, fn ($n) => $n->kanal === 'database' && $n->judul === 'Peminatan dibatalkan');
});

it('Uji wajib: pembatalan gagal di tengah → tidak ada yang berubah (rollback)', function () {
    ['npd' => $npd, 'mv' => $mv] = skenarioPeminatan();
    $palsu = Mockery::mock(AuditLogger::class);
    $palsu->shouldReceive('catat')->andThrow(new RuntimeException('audit gagal'));
    $palsu->shouldIgnoreMissing(); // setelahRollback/lepasKunci dipanggil pendengar rollback
    app()->instance(AuditLogger::class, $palsu);

    expect(fn () => app(BatalkanPeminatan::class)($this->pp, 'kuota_minimum', null, $this->sa))->toThrow(RuntimeException::class);

    expect($this->pp->fresh()->status)->toBe('berjalan')->and(Refund::count())->toBe(0)->and(RefundItem::count())->toBe(0)
        ->and($npd->fresh()->status->getValue())->toBe('npd_terbit')->and($mv->fresh()->status->getValue())->toBe('masuk_kuota')
        ->and(Tagihan::where('pendaftaran_id', $mv->id)->first()->status->getValue())->toBe('menunggu_verifikasi');
    foreach ([$npd, $mv] as $p) {
        Notification::assertNotSentTo($p->user, Pemberitahuan::class, fn ($n) => $n->jenis === 'refund'); // A-47: tidak ada notifikasi tanpa commit
    }
});

it('Uji wajib BR-48/K-19: nominal refund = nominal dasar tanpa kode unik, termasuk formulir & semester Lunas', function () {
    $npd = pendaftarNpd();
    $semester = Tagihan::where('pendaftaran_id', $npd->id)->where('jenis', 'semester')->firstOrFail();
    DB::table('tagihans')->where('id', $semester->id)->update(['status' => 'lunas', 'lunas_pada' => now()]);
    tutupPeriode();

    batalkan()->assertSessionHasNoErrors();

    $refund = Refund::sole();
    $tagihan = Tagihan::where('pendaftaran_id', $npd->id)->get();
    expect($refund->nominal)->toBe((int) $tagihan->sum('nominal_dasar'))
        ->and($refund->nominal)->not->toBe((int) $tagihan->sum('nominal_total'))
        ->and($refund->nominal)->toBe(300000 + 6500000)
        ->and($refund->items->pluck('nominal_dasar')->all())->toBe($tagihan->sortBy('id')->pluck('nominal_dasar')->values()->all());
});

it('Uji wajib BR-63/FR-62: satu tagihan tidak dapat menjadi rincian dua refund', function () {
    $npd = pendaftarNpd();
    tutupPeriode();
    batalkan()->assertSessionHasNoErrors();
    $item = RefundItem::sole();

    // Hitung ulang untuk pendaftaran yang sama: tagihan yang sudah dirinci tidak diambil lagi
    expect(DB::transaction(fn () => app(HitungRefund::class)->buat($npd->fresh(), 'peminatan_dibatalkan')))->toBeNull();
    // Pengaman terakhir di DB (CC-04): UNIQUE refund_items.tagihan_id
    $lain = Refund::create(['pendaftaran_id' => $npd->id, 'user_id' => $npd->user_id, 'sebab' => 'peminatan_dibatalkan', 'nominal' => 0]);
    expect(fn () => RefundItem::create(['refund_id' => $lain->id, 'tagihan_id' => $item->tagihan_id, 'nominal_dasar' => 1]))
        ->toThrow(QueryException::class);
});

it('Uji wajib BR-24: hanya Super Admin yang membuka evaluasi kuota dan membatalkan peminatan', function (string $role) {
    $admin = buatPengguna($role);
    pasang2fa($admin);
    tutupPeriode();

    $this->actingAs($admin)->get(route('admin.evaluasi-kuota.index'))->assertForbidden();
    $this->actingAs($admin)->post(route('admin.evaluasi-kuota.batalkan', $this->pp->id), ['dasar' => 'kesepakatan', 'alasan' => 'x'])->assertForbidden();
    expect($this->pp->fresh()->status)->toBe('berjalan');
})->with(['admin_keuangan', 'admin_silau', 'admin_track', 'peserta']);

it('FR-39/AC-18.1: evaluasi menampilkan NPD Terbit vs kuota minimum dan menandai yang di bawah minimum', function () {
    pendaftarNpd();
    tutupPeriode();

    $this->actingAs($this->sa)->get(route('admin.evaluasi-kuota.index', ['periode' => $this->pp->periode_pendaftaran_id, 'batal' => $this->pp->id]))
        ->assertOk()->assertSee('Di bawah minimum')->assertSee('Batalkan peminatan')
        ->assertSee('1 pendaftar')->assertSee('1 refund · '.Format::rupiah(300000));
});

it('FR-40/AC-18.4: dasar kesepakatan wajib alasan; kuota minimum ditolak saat periode berjalan atau sudah memenuhi', function () {
    pendaftarNpd();

    batalkan(['dasar' => 'kuota_minimum'])->assertSessionHasErrors('dasar'); // periode masih dibuka
    batalkan(['dasar' => 'kesepakatan', 'alasan' => ''])->assertSessionHasErrors('alasan');
    expect($this->pp->fresh()->status)->toBe('berjalan');

    DB::table('peminatan_periodes')->where('id', $this->pp->id)->update(['kuota_min' => 1]);
    tutupPeriode();
    batalkan(['dasar' => 'kuota_minimum'])->assertSessionHasErrors('dasar'); // NPD 1 = minimum 1

    batalkan(['dasar' => 'kesepakatan', 'alasan' => 'Mitra industri mundur.'])->assertSessionHasNoErrors(); // kapan saja
    expect($this->pp->fresh()->alasan_pembatalan)->toBe('Mitra industri mundur.');
    batalkan(['dasar' => 'kesepakatan', 'alasan' => 'lagi'])->assertSessionHasErrors('dasar'); // sudah dibatalkan
});

it('AC-19.1/19.2/19.4: peserta mengisi rekening (angka saja) → Diproses; nomor terenkripsi & tersamar', function () {
    $npd = pendaftarNpd();
    tutupPeriode();
    batalkan();
    $refund = Refund::sole();
    $user = $npd->user;

    $this->actingAs($user)->post(route('refund.rekening', $refund), ['nama_bank' => 'BSI', 'nomor_rekening' => '7123A4567', 'nama_pemilik_rekening' => 'Atma'])
        ->assertSessionHasErrors('nomor_rekening');
    $this->actingAs($user)->post(route('refund.rekening', $refund), ['nama_bank' => '', 'nomor_rekening' => '', 'nama_pemilik_rekening' => ''])
        ->assertSessionHasErrors(['nama_bank', 'nomor_rekening', 'nama_pemilik_rekening']);

    $this->actingAs($user)->post(route('refund.rekening', $refund), ['nama_bank' => 'Bank Syariah Indonesia', 'nomor_rekening' => '7123 4567 89', 'nama_pemilik_rekening' => 'Atma Fauzilla'])
        ->assertRedirect(route('refund.show', $refund))->assertSessionHasNoErrors();

    $r = $refund->fresh();
    expect($r->status->getValue())->toBe('diproses')->and($r->no_rekening_terenkripsi)->toBe('7123456789')
        ->and(DB::table('refunds')->value('no_rekening_terenkripsi'))->not->toContain('7123456789');
    $this->actingAs($user)->get(route('refund.show', $refund))->assertOk()->assertSee('••••6789')->assertDontSee('7123456789');
    $this->actingAs($user)->get(route('dasbor'))->assertSee($r->kode())->assertSee('Diproses');
    // Rekening tidak bisa diganti setelah Diproses; refund orang lain 403
    $this->actingAs($user)->post(route('refund.rekening', $refund), ['nama_bank' => 'BRI', 'nomor_rekening' => '1111122222', 'nama_pemilik_rekening' => 'X'])->assertSessionHasErrors('nomor_rekening');
    $this->actingAs(buatPengguna('peserta'))->get(route('refund.show', $refund))->assertForbidden();
});

it('Uji wajib NFR-32/BR-50/AC-20.3: nomor rekening tidak muncul di log; akses lengkap hanya Keuangan/SA dan tercatat', function () {
    $npd = pendaftarNpd();
    tutupPeriode();
    batalkan();
    $refund = Refund::sole();
    $this->actingAs($npd->user)->post(route('refund.rekening', $refund), ['nama_bank' => 'BSI', 'nomor_rekening' => '7123456789', 'nama_pemilik_rekening' => 'Atma']);

    $this->actingAs($this->keuangan)->get(route('admin.refund.index'))->assertOk()->assertSee('BSI ••••6789')->assertDontSee('7123456789');
    $this->actingAs($this->keuangan)->get(route('admin.refund.show', $refund))->assertOk()->assertDontSee('7123456789');
    $this->actingAs($this->keuangan)->post(route('admin.refund.rekening', $refund))->assertOk()->assertSee('7123456789');
    $this->actingAs($this->sa)->post(route('admin.refund.rekening', $refund))->assertOk()->assertSee('7123456789');
    expect(AuditLog::where('aksi', 'akses_rekening_lengkap')->pluck('user_id')->all())->toBe([$this->keuangan->id, $this->sa->id]);

    $silau = buatPengguna('admin_silau');
    pasang2fa($silau);
    $this->actingAs($silau)->post(route('admin.refund.rekening', $refund))->assertForbidden();
    $this->actingAs($npd->user)->post(route('admin.refund.rekening', $refund))->assertForbidden();

    $semuaLog = AuditLog::all()->toJson();
    $berkasLog = storage_path('logs/laravel.log');
    expect($semuaLog)->not->toContain('7123456789')
        ->and(is_file($berkasLog) ? file_get_contents($berkasLog) : '')->not->toContain('7123456789');
});

it('BR-49/AC-20.4: pembayaran belum terverifikasi wajib dicocokkan sebelum Selesai; Selesai wajib bukti + notifikasi', function () {
    $mv = pendaftaranBertagihan($this->pp);
    bayarFormulir($mv);
    tutupPeriode();
    batalkan();
    $refund = Refund::sole();
    $item = RefundItem::sole();
    $this->actingAs($mv->user)->post(route('refund.rekening', $refund), ['nama_bank' => 'BNI', 'nomor_rekening' => '0123456789', 'nama_pemilik_rekening' => 'Atma']);

    $this->actingAs($this->keuangan)->get(route('admin.refund.show', $refund))->assertSee('Perlu dicocokkan');
    $this->actingAs($this->keuangan)->post(route('admin.refund.selesai', $refund), ['berkas' => berkasPdf()])->assertSessionHasErrors('bukti');
    $this->actingAs($this->keuangan)->post(route('admin.refund.cocokkan', [$refund, $item]), ['keputusan' => 'tidak_ditemukan'])->assertSessionHasErrors('alasan');

    $this->actingAs($this->keuangan)->post(route('admin.refund.cocokkan', [$refund, $item]), ['keputusan' => 'ditemukan'])->assertSessionHasNoErrors();
    expect($item->fresh()->dicocokkan_oleh)->toBe($this->keuangan->id)->and($refund->fresh()->nominal)->toBe(300000);
    $this->actingAs($this->keuangan)->post(route('admin.refund.cocokkan', [$refund, $item]), ['keputusan' => 'tidak_ditemukan', 'alasan' => 'x'])->assertSessionHasErrors('alasan'); // sudah diputuskan

    $this->actingAs($this->keuangan)->post(route('admin.refund.selesai', $refund), [])->assertSessionHasErrors('berkas');
    $this->actingAs($this->keuangan)->post(route('admin.refund.selesai', $refund), ['berkas' => berkasPdf()])->assertRedirect(route('admin.refund.index'));

    $r = $refund->fresh();
    expect($r->status->getValue())->toBe('selesai')->and($r->diproses_oleh)->toBe($this->keuangan->id);
    Storage::disk('private')->assertExists($r->bukti_transfer_path);
    Notification::assertSentTo($mv->user, Pemberitahuan::class, fn ($n) => $n->kanal === 'database' && $n->judul === 'Refund selesai');
    expect(AuditLog::where('aksi', 'selesaikan_refund')->count())->toBe(1);
});

it('BR-51/AC-20.6/K-34: seluruh rincian dikecualikan (Rp0) → Ditolak otomatis + alasan + notifikasi', function () {
    $mv = pendaftaranBertagihan($this->pp);
    bayarFormulir($mv);
    tutupPeriode();
    batalkan();
    $refund = Refund::sole();

    $this->actingAs($this->keuangan)->post(route('admin.refund.cocokkan', [$refund, RefundItem::sole()]),
        ['keputusan' => 'tidak_ditemukan', 'alasan' => 'Tidak ada di mutasi 1–30 Nov'])->assertSessionHasNoErrors();

    $r = $refund->fresh();
    expect($r->status->getValue())->toBe('ditolak')->and($r->nominal)->toBe(0)->and($r->alasan_ditolak)->toContain('Tidak ada di mutasi')
        ->and($r->bukti_transfer_path)->toBeNull()->and(RefundItem::sole()->disertakan)->toBeFalse();
    Notification::assertSentTo($mv->user, Pemberitahuan::class, fn ($n) => $n->kanal === 'database' && $n->judul === 'Refund ditolak');
    $this->actingAs($mv->user)->get(route('refund.show', $refund))->assertSee('Refund ditolak')->assertDontSee('Simpan rekening');
});

it('RBAC refund: Admin SILAU & Admin Track tidak membuka modul refund; peserta melihat daftar miliknya saja', function () {
    $npd = pendaftarNpd();
    tutupPeriode();
    batalkan();
    $refund = Refund::sole();

    foreach (['admin_silau', 'admin_track'] as $role) {
        $a = buatPengguna($role);
        pasang2fa($a);
        $this->actingAs($a)->get(route('admin.refund.index'))->assertForbidden();
        $this->actingAs($a)->get(route('admin.refund.show', $refund))->assertForbidden();
    }
    $this->actingAs($npd->user)->get(route('refund.index'))->assertOk()->assertSee($refund->kode())->assertSee('Lengkapi');
    $this->actingAs(buatPengguna('peserta'))->get(route('refund.index'))->assertOk()->assertDontSee($refund->kode())->assertSee('Belum ada refund');
});
