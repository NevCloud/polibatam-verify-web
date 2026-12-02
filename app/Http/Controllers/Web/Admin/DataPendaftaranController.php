<?php

namespace App\Http\Controllers\Web\Admin;

use App\Actions\Arsip\EksporDataPendaftaran;
use App\Http\Controllers\Controller;
use App\Models\Dokumen;
use App\Models\Pendaftaran;
use App\Models\Tagihan;
use App\Models\User;
use App\Queries\DataPendaftaranQuery;
use App\Support\Ui\Format;
use App\Support\Ui\PortalContext;
use App\Support\Ui\TampilanPendaftaran;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * HW-22 Data Pendaftaran & HW-23 detail baca-saja (FR-63, FR-64, BR-64, BR-66, BR-67, AC-31.1–31.9). Semua admin (rute);
 * ekspor & unduh hanya Admin SILAU / Super Admin. Draf → 404 (BR-64). Tanpa aksi verifikasi (AC-31.4).
 */
class DataPendaftaranController extends Controller
{
    public function index(Request $request, DataPendaftaranQuery $query): View
    {
        /** @var User $admin */
        $admin = $request->user();

        return view('admin.bersama.data-pendaftaran.index', $query->halaman($request->query(), (int) $request->query('halaman', 1)) + [
            'portal' => PortalContext::dariPengguna($admin, 'Data Pendaftaran'),
            'bisaEkspor' => $admin->hasAnyRole(['admin_silau', 'super_admin']), // AC-31.8: tombol & kotak centang disembunyikan
        ]);
    }

    public function show(Request $request, Pendaftaran $pendaftaran): View
    {
        abort_if($pendaftaran->tersembunyiDariAdmin(), 404); // BR-64 (termasuk Draf yang dibatalkan saat penutupan)
        TampilanPendaftaran::muat($pendaftaran);

        return view('admin.bersama.data-pendaftaran.show', [
            'portal' => PortalContext::dariPengguna($request->user(), 'Data Pendaftaran'),
            'pendaftaran' => TampilanPendaftaran::ringkasan($pendaftaran),
            'formulir' => ['Nomor pendaftaran' => $pendaftaran->nomor_pendaftaran] + TampilanPendaftaran::dataDiri($pendaftaran) // NIK tersamar
                + ['Email' => $pendaftaran->user->email, 'Peminatan' => $pendaftaran->peminatanPeriode->peminatan->nama, 'NPD' => $pendaftaran->pesertaDidik->npd ?? '—'],
            'dokumen' => collect(Dokumen::JENIS)->map(function (array $info, string $jenis) use ($pendaftaran) {
                $d = $pendaftaran->dokumens->firstWhere('jenis', $jenis);
                $v = $d?->versiAktif;

                return [
                    'label' => $info['label'],
                    'status' => $v ? $d->status->label() : ($info['wajib'] ? 'Belum terunggah' : 'Opsional'),
                    'url' => $v ? URL::temporarySignedRoute('admin.data-pendaftaran.berkas', now()->addMinutes(TampilanPendaftaran::MENIT_URL),
                        ['pendaftaran' => $pendaftaran, 'versi' => $v->id]) : null,
                ];
            })->values()->all(),
            'riwayat' => array_reverse(TampilanPendaftaran::riwayat($pendaftaran)),
            'tagihan' => Tagihan::where('pendaftaran_id', $pendaftaran->id)->orderBy('id')->get()->map(fn (Tagihan $t) => [
                'kode' => $t->kode_referensi, 'jenis' => $t->labelJenis(), 'nominal' => Format::rupiah($t->nominal_total), 'status' => $t->status->label(),
            ])->all(),
        ]);
    }

    public function ekspor(Request $request, EksporDataPendaftaran $ekspor): RedirectResponse
    {
        $data = $request->validate(['format' => ['required', 'string'], 'pilih' => ['nullable', 'array', 'max:10000'], 'pilih.*' => ['integer']],
            ['format.required' => 'Pilih format Excel atau PDF.']);
        /** @var User $admin */
        $admin = $request->user();
        $ids = isset($data['pilih']) ? array_map('intval', $data['pilih']) : null;
        $tautan = $ekspor((array) $request->input('filter', []), $ids, $data['format'], $admin);

        return $tautan
            ? redirect()->away($tautan) // unduh langsung; tautan yang sama berlaku 24 jam
            : back()->with('status', 'Ekspor lebih dari '.number_format(EksporDataPendaftaran::BATAS_SINKRON, 0, ',', '.').' baris diproses di latar belakang. Tautan unduhan dikirim lewat notifikasi.');
    }

    /** AC-31.9: tanda tangan benar tetapi kedaluwarsa / file sudah dibersihkan → 410 "Tautan sudah kedaluwarsa". */
    public function unduh(Request $request): StreamedResponse
    {
        abort_unless(URL::hasCorrectSignature($request), 403); // tautan diubah
        $path = (string) $request->query('berkas');
        abort_unless(URL::signatureHasNotExpired($request) && Storage::disk('ekspor')->exists($path), 410);
        abort_unless(str_starts_with($path, $request->user()->getAuthIdentifier().'/'), 403); // file milik pengekspor

        return Storage::disk('ekspor')->download($path, basename($path), ['Cache-Control' => 'private, no-store']);
    }
}
