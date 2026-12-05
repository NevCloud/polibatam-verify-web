{{-- HW-21 · Dasbor admin per role (PRD P12). Figma 1562:5585 (SILAU), 1562:9599 (Keuangan), 1562:6210 (Super Admin).
     Data: Admin\DasborController. Bagan = batang horizontal satu seri (warna primary, nilai tertulis langsung; dataviz:
     magnitude satu seri tanpa legenda). Tren 7 hari Keuangan ditampilkan sebagai tabel (dua ukuran, tanpa dua sumbu). --}}
@extends('layouts.portal')
@section('judul', 'Dashboard')
@section('konten')
    @php
        $batang = function (array $data, string $label) {
            $maks = max([1, ...array_values($data)]);
            return ['data' => $data, 'maks' => $maks, 'label' => $label];
        };
    @endphp

    @if ($peran === 'super_admin')
        <x-pv.page-header breadcrumb="Portal Super Admin / Dashboard" judul="Dasbor Super Admin" deskripsi="Peringatan yang perlu ditindaklanjuti dan ringkasan akun terdaftar." :chip="'Diperbarui '.$diperbarui" />
        <h2 class="mb-3 text-subheading font-bold text-ink">Peringatan</h2>
        <div class="mb-6 grid gap-5 md:grid-cols-3">
            @foreach ($superAdmin['peringatan'] as [$judul, $nilai, $ket, $href])
                <a @if ($href) href="{{ $href }}" @endif class="flex flex-col gap-2 rounded-sheet border border-line bg-surface p-5 hover:border-primary">
                    <span class="text-caption font-semibold tracking-wide text-muted uppercase">{{ $judul }}</span>
                    <span class="text-display font-bold text-ink">{{ $nilai }}</span>
                    <span class="text-compact text-muted">{{ $ket }}</span>
                </a>
            @endforeach
        </div>
        <x-pv.panel judul="Total akun aktif">
            <p class="text-body text-ink"><span class="text-display font-bold">{{ number_format($superAdmin['totalAkun'], 0, ',', '.') }}</span> akun</p>
            <ul class="flex flex-col gap-3" aria-label="Akun aktif per role">
                @foreach ($superAdmin['akun'] as $a)
                    @php $persen = $superAdmin['totalAkun'] ? $a['n'] / $superAdmin['totalAkun'] * 100 : 0; @endphp
                    <li title="{{ $a['label'] }}: {{ $a['n'] }} akun">
                        <div class="mb-1 flex justify-between text-compact text-ink"><span>{{ $a['label'] }}</span><span class="font-semibold">{{ $a['n'] }} akun · {{ number_format($persen, 1, ',', '.') }}%</span></div>
                        <div class="h-2 rounded-full bg-interactive"><div class="h-2 rounded-full bg-primary" style="width: {{ max($a['n'] ? 2 : 0, $persen) }}%"></div></div>
                    </li>
                @endforeach
            </ul>
        </x-pv.panel>

    @elseif ($peran === 'admin_keuangan')
        <x-pv.page-header breadcrumb="Portal Keuangan / Dashboard" judul="Dashboard Keuangan" deskripsi="Ringkasan pembayaran formulir & semester serta refund." :chip="'Diperbarui '.$diperbarui" />
        <div class="mb-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($keuangan['kartu'] as [$label, $nilai, $ket])
                <x-pv.stat-card :label="$label" :nilai="$nilai" :keterangan="$ket" />
            @endforeach
        </div>
        <x-pv.panel judul="Tren verifikasi pembayaran 7 hari">
            <div class="overflow-x-auto rounded-control border border-line">
                <table class="w-full min-w-[480px] text-left text-compact">
                    <thead class="border-b border-line bg-interactive/70 text-caption text-muted"><tr><th class="px-3 py-2.5">Tanggal</th><th class="px-3 py-2.5">Valid (Lunas)</th><th class="px-3 py-2.5">Ditolak</th></tr></thead>
                    <tbody class="divide-y divide-line text-ink">
                        @foreach ($keuangan['tren'] as $t)
                            <tr><td class="px-3 py-2">{{ $t['hari'] }}</td><td class="px-3 py-2 font-semibold">{{ $t['valid'] }}</td><td class="px-3 py-2">{{ $t['ditolak'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-pv.button variant="secondary" :href="route('admin.verifikasi-pembayaran.index')" class="self-start">Buka antrean pembayaran</x-pv.button>
        </x-pv.panel>

    @elseif ($peran === 'admin_track')
        <x-pv.page-header breadcrumb="Portal Admin Track / Dashboard" judul="Dashboard Admin Track" :deskripsi="$track['periode'] ? 'Periode '.$track['periode']['nama'].' · '.$track['periode']['rentang'] : 'Belum ada periode pendaftaran.'" />
        <div class="mb-6 grid gap-5 sm:grid-cols-3">
            @foreach ($track['kartu'] as [$label, $nilai, $ket])
                <x-pv.stat-card :label="$label" :nilai="$nilai" :keterangan="$ket" />
            @endforeach
        </div>
        <div class="flex flex-wrap gap-3">
            <x-pv.button :href="route('admin.kuota.dasbor')">Buka dasbor kuota</x-pv.button>
            <x-pv.button variant="secondary" :href="route('admin.tarif.index')">Tarif peminatan</x-pv.button>
        </div>

    @else
        <x-pv.page-header breadcrumb="Portal Admin / Dashboard" judul="Dashboard admin" deskripsi="Ringkasan pendaftaran dan aktivitas pengajuan terbaru." :chip="$silau['periode']" />
        <div class="mb-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-5">
            @foreach ($silau['kartu'] as [$label, $nilai, $ket])
                <x-pv.stat-card :label="$label" :nilai="number_format($nilai, 0, ',', '.')" :keterangan="$ket" />
            @endforeach
        </div>
        <div class="mb-6 grid gap-5 xl:grid-cols-2">
            @foreach ([$batang($silau['perTrack'], 'Pendaftar per track'), $batang($silau['perPeminatan'], 'Pendaftar per peminatan')] as $b)
                <x-pv.panel :judul="$b['label']">
                    <p class="-mt-3 text-caption text-muted">Seluruh pendaftar periode ini, termasuk Draf (angka saja)</p>
                    @if ($b['data'])
                        <ul class="flex flex-col gap-3">
                            @foreach ($b['data'] as $nama => $n)
                                <li title="{{ $nama }}: {{ $n }} pendaftar">
                                    <div class="mb-1 flex justify-between gap-3 text-compact text-ink"><span>{{ $nama }}</span><span class="font-semibold">{{ $n }}</span></div>
                                    <div class="h-2 rounded-full bg-interactive"><div class="h-2 rounded-full bg-primary" style="width: {{ max(2, $n / $b['maks'] * 100) }}%"></div></div>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-compact text-muted">Belum ada pendaftar.</p>
                    @endif
                </x-pv.panel>
            @endforeach
        </div>
        @if ($silau['antrean'] > 0)
            <x-pv.alert judul="Prioritas hari ini" class="mb-5">{{ $silau['antrean'] }} pengajuan menunggu verifikasi berkas.
                <a href="{{ route('admin.verifikasi-berkas.index') }}" class="font-bold text-link hover:underline">Buka antrean</a></x-pv.alert>
        @endif
        <x-pv.panel judul="Aktivitas pengajuan terbaru">
            <x-slot:aksi><x-pv.button variant="secondary" :href="route('admin.data-pendaftaran.index')">Lihat data pendaftaran →</x-pv.button></x-slot:aksi>
            @forelse ($silau['terbaru'] as $t)
                <a href="{{ $t['href'] }}" class="flex flex-wrap items-center justify-between gap-3 border-b border-line pb-3 last:border-0 last:pb-0 hover:bg-canvas">
                    <span><span class="block text-compact font-semibold text-ink">{{ $t['nama'] }} mengirim pendaftaran</span><span class="text-caption text-muted">{{ $t['nomor'] }} · {{ $t['peminatan'] }}</span></span>
                    <span class="flex items-center gap-3"><x-pv.badge-status :status="$t['status']" /><span class="text-caption text-muted">{{ $t['waktu'] }}</span></span>
                </a>
            @empty
                <p class="text-compact text-muted">Belum ada pengajuan.</p>
            @endforelse
        </x-pv.panel>
    @endif
@endsection
