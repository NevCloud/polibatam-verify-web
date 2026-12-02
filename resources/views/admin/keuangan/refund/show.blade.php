{{-- HW-31 · Proses refund (FR-44, BR-49–BR-51, AC-20.2–20.6). Figma 3048:2136.
     Data: Keuangan\RefundController::show / rekeningLengkap. Rincian bekas Menunggu Verifikasi wajib dicocokkan dengan mutasi
     sebelum Selesai; semua dikecualikan → Ditolak otomatis. Nomor lengkap hanya setelah POST "Buka rekening lengkap" (tercatat). --}}
@extends('layouts.portal')
@section('judul', 'Refund '.$refund['kode'])
@section('konten')
    <x-pv.page-header breadcrumb="Portal Keuangan / Refund / {{ $refund['kode'] }}" :judul="'Refund '.$refund['kode']"
        :deskripsi="$refund['penerima'].' · '.$refund['nomor_pendaftaran'].' · '.$refund['sebab']" :chip="$refund['status']" />
    <a href="{{ route('admin.refund.index') }}" class="mb-5 inline-block text-compact font-bold text-link hover:underline">← Kembali ke daftar refund</a>

    @if (session('status'))<x-pv.alert nada="success" :judul="session('status')" class="mb-5" />@endif
    @foreach (['alasan', 'bukti', 'berkas'] as $k)
        @if ($errors->has($k))<x-pv.alert nada="error" :judul="$errors->first($k)" class="mb-5" />@endif
    @endforeach
    @if ($refund['status_kode'] === 'ditolak')
        <x-pv.alert nada="error" judul="Refund ditolak" class="mb-5">{{ $refund['alasan_ditolak'] }}</x-pv.alert>
    @elseif ($refund['status_kode'] === 'selesai')
        <x-pv.alert nada="success" judul="Refund selesai" class="mb-5">Ditandai Selesai {{ $refund['selesai'] }}.
            @if ($refund['bukti'])<a href="{{ $refund['bukti'] }}" target="_blank" rel="noopener" class="font-bold text-link hover:underline">Lihat bukti transfer ↗</a>@endif
        </x-pv.alert>
    @endif

    <div class="grid gap-5 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <div class="flex min-w-0 flex-col gap-5">
            <x-pv.panel judul="Pencocokan mutasi">
                <div class="overflow-x-auto rounded-control border border-line">
                    <table class="w-full min-w-[560px] text-left text-compact">
                        <thead class="border-b border-line bg-interactive/70 text-caption text-muted">
                            <tr><th class="px-3 py-2.5">Tagihan</th><th class="px-3 py-2.5">Nominal dasar</th><th class="px-3 py-2.5">Keputusan</th><th class="px-3 py-2.5">Alasan</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line text-ink">
                            @foreach ($rincian as $i)
                                <tr>
                                    <td class="px-3 py-2.5">{{ $i['tagihan'] }}</td>
                                    <td class="px-3 py-2.5 whitespace-nowrap">{{ $i['nominal'] }}</td>
                                    <td class="px-3 py-2.5"><x-pv.badge :nada="$i['keputusan'] === 'Dikecualikan' ? 'neutral' : ($i['keputusan'] === 'Disertakan' ? 'success' : 'warning')">{{ $i['keputusan'] }}</x-pv.badge></td>
                                    <td class="px-3 py-2.5">
                                        @if ($i['perlu_dicocokkan'] && ! in_array($refund['status_kode'], ['selesai', 'ditolak'], true))
                                            <form method="POST" action="{{ route('admin.refund.cocokkan', [$refund['id'], $i['id']]) }}" class="flex flex-col gap-2" novalidate>
                                                @csrf
                                                <input type="text" name="alasan" maxlength="255" aria-label="Alasan bila tidak ditemukan ({{ $i['tagihan'] }})"
                                                       placeholder="Alasan bila tidak ditemukan" class="h-9 rounded-control border border-control px-2.5 text-compact">
                                                <div class="flex flex-wrap gap-2">
                                                    <x-pv.button type="submit" name="keputusan" value="ditemukan" variant="secondary">Ditemukan</x-pv.button>
                                                    <x-pv.button type="submit" name="keputusan" value="tidak_ditemukan" variant="danger">Tidak ditemukan</x-pv.button>
                                                </div>
                                            </form>
                                        @else
                                            {{ $i['alasan'] }}
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <x-pv.daftar-info :baris="['Total refund' => $refund['nominal']]" />
                @if ($adaPerluCocok)
                    <x-pv.alert nada="warning" judul="Ada pembayaran belum terverifikasi">Cocokkan dengan mutasi rekening sebelum refund dapat ditandai Selesai. Tidak ditemukan = dikecualikan dari nominal (BR-49).</x-pv.alert>
                @endif
            </x-pv.panel>

            @if ($refund['status_kode'] === 'diproses')
                <x-pv.panel judul="Bukti transfer refund">
                    <form method="POST" action="{{ route('admin.refund.selesai', $refund['id']) }}" enctype="multipart/form-data" class="flex flex-col gap-4" novalidate>
                        @csrf
                        <label class="flex cursor-pointer flex-col items-center gap-2 rounded-card border border-dashed border-line-strong bg-canvas p-6 text-center focus-within:outline-2 focus-within:outline-primary">
                            <span class="text-compact font-semibold text-ink">Pilih bukti transfer refund</span>
                            <span class="text-caption text-muted">PDF/JPG/PNG · maks. {{ $batasUnggah }}</span>
                            <input type="file" name="berkas" required accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" class="text-caption text-ink">
                        </label>
                        <div class="flex justify-end border-t border-line pt-4">
                            <x-pv.button type="submit" :disabled="$adaPerluCocok">Tandai Selesai</x-pv.button>
                        </div>
                    </form>
                </x-pv.panel>
            @elseif ($refund['status_kode'] === 'menunggu_data_rekening')
                <x-pv.alert judul="Menunggu data rekening">Penerima belum mengisi data rekening. Pencocokan mutasi tetap dapat dilakukan sekarang.</x-pv.alert>
            @endif
        </div>

        <x-pv.panel judul="Rekening tujuan" class="xl:self-start">
            <x-pv.daftar-info :baris="['Bank' => $refund['nama_bank'] ?? '—', 'Nomor' => $refund['nomor'] ?? '—', 'Pemilik' => $refund['pemilik'] ?? '—']" />
            @if ($refund['ada_rekening'] && ! $refund['nomor_lengkap'])
                <form method="POST" action="{{ route('admin.refund.rekening', $refund['id']) }}">
                    @csrf
                    <x-pv.button type="submit" variant="secondary">Buka rekening lengkap</x-pv.button>
                </form>
                <p class="text-caption text-muted">Membuka nomor lengkap dicatat di audit log.</p>
            @elseif ($refund['nomor_lengkap'])
                <x-pv.alert nada="warning">Nomor lengkap ditampilkan sekali dan sudah tercatat di audit log. Muat ulang halaman untuk menyamarkannya lagi.</x-pv.alert>
            @endif
        </x-pv.panel>
    </div>
@endsection
