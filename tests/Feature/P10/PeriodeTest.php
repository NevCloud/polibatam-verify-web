<?php

use App\Models\AuditLog;
use App\Models\PeriodeAkademik;
use App\Models\PeriodePendaftaran;
use App\Support\Ui\Format;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    $this->sa = buatPengguna('super_admin');
    pasang2fa($this->sa);
});

function simpanPeriodeDaftar(array $data, ?int $id = null)
{
    return test()->actingAs(test()->sa)->{$id ? 'put' : 'post'}($id ? route('admin.periode-pendaftaran.update', $id) : route('admin.periode-pendaftaran.store'), $data);
}

it('AC-25.1/25.3: periode pendaftaran tersimpan Dijadwalkan; dibuka otomatis saat tanggal mulai (periode:buka) dan langsung bila sudah lewat', function () {
    $mulai = now()->addDays(3)->toDateString();
    simpanPeriodeDaftar(['nama' => 'Gelombang 1 · 2027', 'tanggal_mulai' => $mulai, 'tanggal_selesai' => now()->addDays(40)->toDateString()])
        ->assertRedirect(route('admin.periode-pendaftaran.index'))->assertSessionHasNoErrors();
    $p = PeriodePendaftaran::sole();
    expect($p->status)->toBe('dijadwalkan')->and($p->tanggal_mulai->toDateTimeString())->toBe(Carbon::parse($mulai, 'Asia/Jakarta')->utc()->toDateTimeString())
        ->and(AuditLog::where('aksi', 'simpan_periode_pendaftaran')->count())->toBe(1);

    Artisan::call('periode:buka');
    expect($p->fresh()->status)->toBe('dijadwalkan');
    $this->travel(3)->days();
    Artisan::call('periode:buka');
    expect($p->fresh()->status)->toBe('dibuka');

    // Selesai lewat → periode:tutup (P04) menutupnya
    $this->travel(40)->days();
    Artisan::call('periode:tutup');
    expect($p->fresh()->status)->toBe('ditutup');
    $this->flushSession(); // lompat 40 hari memicu sesi tidak aktif (P02) → sesi baru
    simpanPeriodeDaftar(['nama' => 'X', 'tanggal_mulai' => now()->toDateString(), 'tanggal_selesai' => now()->addDay()->toDateString()], $p->id)->assertSessionHasErrors('nama'); // ditutup tidak dapat diubah
});

it('Uji wajib BR-54/AC-25.2: selesai ≤ mulai dan periode pendaftaran tumpang-tindih ditolak', function () {
    simpanPeriodeDaftar(['nama' => 'A', 'tanggal_mulai' => now()->addDays(10)->toDateString(), 'tanggal_selesai' => now()->addDays(5)->toDateString()])
        ->assertSessionHasErrors('tanggal_selesai');
    simpanPeriodeDaftar(['nama' => '', 'tanggal_mulai' => '', 'tanggal_selesai' => 'bukan'])->assertSessionHasErrors(['nama', 'tanggal_mulai', 'tanggal_selesai']);

    simpanPeriodeDaftar(['nama' => 'A', 'tanggal_mulai' => now()->addDays(10)->toDateString(), 'tanggal_selesai' => now()->addDays(30)->toDateString()])->assertSessionHasNoErrors();
    simpanPeriodeDaftar(['nama' => 'B', 'tanggal_mulai' => now()->addDays(30)->toDateString(), 'tanggal_selesai' => now()->addDays(60)->toDateString()])
        ->assertSessionHasErrors('tanggal_mulai'); // hari selesai A = hari mulai B → tumpang-tindih
    simpanPeriodeDaftar(['nama' => 'B', 'tanggal_mulai' => now()->addDays(31)->toDateString(), 'tanggal_selesai' => now()->addDays(60)->toDateString()])->assertSessionHasNoErrors();
    expect(PeriodePendaftaran::count())->toBe(2);

    // Mengubah A agar menabrak B juga ditolak
    $a = PeriodePendaftaran::where('nama', 'A')->sole();
    simpanPeriodeDaftar(['nama' => 'A', 'tanggal_mulai' => now()->addDays(10)->toDateString(), 'tanggal_selesai' => now()->addDays(45)->toDateString()], $a->id)
        ->assertSessionHasErrors('tanggal_mulai');
});

it('Periode Dibuka: hanya nama & tanggal selesai yang dapat diubah', function () {
    simpanPeriodeDaftar(['nama' => 'Berjalan', 'tanggal_mulai' => now()->toDateString(), 'tanggal_selesai' => now()->addDays(20)->toDateString()]);
    $p = PeriodePendaftaran::sole();
    expect($p->status)->toBe('dibuka'); // tanggal mulai hari ini → langsung dibuka
    $mulai = $p->tanggal_mulai->toDateTimeString();

    simpanPeriodeDaftar(['nama' => 'Berjalan (diperpanjang)', 'tanggal_mulai' => now()->addDays(5)->toDateString(), 'tanggal_selesai' => now()->addDays(30)->toDateString()], $p->id)
        ->assertSessionHasNoErrors();
    $p = $p->fresh();
    expect($p->nama)->toBe('Berjalan (diperpanjang)')->and($p->tanggal_mulai->toDateTimeString())->toBe($mulai)
        ->and(Format::wib($p->tanggal_selesai)->toDateString())->toBe(now()->addDays(30)->toDateString());
    $this->actingAs($this->sa)->get(route('admin.periode-pendaftaran.index', ['ubah' => $p->id]))->assertOk()
        ->assertSee('Dibuka')->assertSee('tanggal mulai tidak dapat diubah');
});

it('FR-50/BR-35: periode akademik — jatuh tempo otomatis H-7, tumpang-tindih ditolak, terkunci setelah rollover', function () {
    $kirim = fn (array $d, ?int $id = null) => $this->actingAs($this->sa)->{$id ? 'put' : 'post'}($id ? route('admin.periode-akademik.update', $id) : route('admin.periode-akademik.store'), $d);

    $kirim(['nama' => 'Ganjil 2027/2028', 'tanggal_mulai' => '2027-08-23', 'tanggal_selesai' => '2028-01-31'])->assertSessionHasNoErrors();
    $kirim(['nama' => 'Bentrok', 'tanggal_mulai' => '2028-01-15', 'tanggal_selesai' => '2028-06-30'])->assertSessionHasErrors('tanggal_mulai');
    $kirim(['nama' => 'Mundur', 'tanggal_mulai' => '2028-06-30', 'tanggal_selesai' => '2028-02-01'])->assertSessionHasErrors('tanggal_selesai');
    $this->actingAs($this->sa)->get(route('admin.periode-akademik.index'))->assertOk()->assertSee('Ganjil 2027/2028')->assertSee('16 Agustus 2027');

    $p = PeriodeAkademik::sole();
    DB::table('periode_akademiks')->where('id', $p->id)->update(['rollover_dijalankan_pada' => now()]);
    $kirim(['nama' => 'Ubah', 'tanggal_mulai' => '2027-08-24', 'tanggal_selesai' => '2028-01-31'], $p->id)->assertSessionHasErrors('nama');
    expect($p->fresh()->nama)->toBe('Ganjil 2027/2028');
});
