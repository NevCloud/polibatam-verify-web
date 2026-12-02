<?php

namespace App\Http\Controllers\Web\Peserta;

use App\Actions\Refund\ProsesRefund;
use App\Http\Controllers\Controller;
use App\Models\Refund;
use App\Models\User;
use App\Support\Ui\Format;
use App\Support\Ui\PortalContext;
use App\Support\Ui\TampilanRefund;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** HW-19 refund peserta (FR-43, BR-50, BR-51, AC-19.1–19.5). Hanya refund milik sendiri (BR-04). */
class RefundController extends Controller
{
    private const RELASI = ['pendaftaran.peminatanPeriode.peminatan', 'user', 'items.tagihan'];

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('peserta.refund.index', [
            'portal' => PortalContext::dariPengguna($user, 'Refund'),
            'refund' => Refund::where('user_id', $user->id)->with(self::RELASI)->latest('id')->get()
                ->map(fn (Refund $r) => TampilanRefund::baris($r, 'refund.show'))->all(),
        ]);
    }

    public function show(Request $request, Refund $refund): View
    {
        $this->pastikanPemilik($request, $refund);
        $refund->load(self::RELASI);

        return view('peserta.refund.show', [
            'portal' => PortalContext::dariPengguna($request->user(), 'Refund'),
            'refund' => TampilanRefund::baris($refund, 'refund.show') + [
                'status_kode' => $refund->status->getValue(),
                'alasan_ditolak' => $refund->alasan_ditolak,
                'selesai' => $refund->selesai_pada ? Format::tanggal($refund->selesai_pada) : null,
                'nama_bank' => $refund->nama_bank,
                'pemilik' => $refund->nama_pemilik_rekening,
                'nomor' => $refund->rekeningTersamar(), // AC-19.4: pemilik juga melihat tersamar
            ],
            'rincian' => TampilanRefund::rincian($refund),
        ]);
    }

    public function rekening(Request $request, Refund $refund, ProsesRefund $proses): RedirectResponse
    {
        $this->pastikanPemilik($request, $refund);
        // Spasi/titik pemisah boleh diketik ("7123 4567 89"); huruf atau simbol lain ditolak (AC-19.2).
        $request->merge(['nomor_rekening' => preg_replace('/[\s.\-]/', '', (string) $request->input('nomor_rekening'))]);
        /** @var array{nama_bank: string, nomor_rekening: string, nama_pemilik_rekening: string} $data */
        $data = $request->validate([
            'nama_bank' => ['required', 'string', 'max:100'],
            'nomor_rekening' => ['required', 'regex:/^[0-9]{5,30}$/'],
            'nama_pemilik_rekening' => ['required', 'string', 'max:150'],
        ], [
            'nama_bank.required' => 'Isi nama bank.',
            'nomor_rekening.required' => 'Isi nomor rekening.',
            'nomor_rekening.regex' => 'Nomor rekening hanya boleh berisi angka (5–30 digit).',
            'nama_pemilik_rekening.required' => 'Isi nama pemilik rekening.',
        ]);
        /** @var User $user */
        $user = $request->user();
        $proses->isiRekening($refund, $data, $user);

        return to_route('refund.show', $refund)->with('status', 'Data rekening tersimpan. Refund kini Diproses oleh Admin Keuangan.');
    }

    private function pastikanPemilik(Request $request, Refund $refund): void
    {
        abort_unless($refund->user_id === $request->user()?->getAuthIdentifier(), 403); // BR-04, NFR-12
    }
}
