{{-- HW-23 · Detail pendaftaran baca-saja (FR-63, AC-31.4, BR-64). Figma 3048:1755.
     Data: Admin\DataPendaftaranController::show. Draf → 404. NIK tersamar. Dokumen dibuka lewat URL bertanda tangan 15 menit. Tanpa aksi verifikasi. --}}
@extends('layouts.portal')
@section('judul', $pendaftaran['nama'])
@section('konten')
    <x-pv.page-header breadcrumb="Portal Admin / Data Pendaftaran / {{ $pendaftaran['nomor'] }}" :judul="$pendaftaran['nama']"
        deskripsi="Tampilan baca-saja. Verifikasi dilakukan dari menu Verifikasi Berkas dan Verifikasi Pembayaran." :chip="$pendaftaran['status']" />
    <a href="{{ route('admin.data-pendaftaran.index') }}" class="mb-5 inline-block text-compact font-bold text-link hover:underline">← Kembali ke data pendaftaran</a>

    <div class="grid gap-5 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <div class="flex min-w-0 flex-col gap-5">
            <x-pv.panel judul="Data formulir"><x-pv.daftar-info :baris="$formulir" /></x-pv.panel>
            <x-pv.panel judul="Dokumen">
                <div class="overflow-x-auto rounded-control border border-line">
                    <table class="w-full min-w-[480px] text-left text-compact">
                        <thead class="border-b border-line bg-interactive/70 text-caption text-muted"><tr><th class="px-3 py-2.5">Dokumen</th><th class="px-3 py-2.5">Status</th><th class="px-3 py-2.5">Aksi</th></tr></thead>
                        <tbody class="divide-y divide-line text-ink">
                            @foreach ($dokumen as $d)
                                <tr>
                                    <td class="px-3 py-2.5">{{ $d['label'] }}</td>
                                    <td class="px-3 py-2.5"><x-pv.badge-status :status="$d['status']" /></td>
                                    <td class="px-3 py-2.5">@if ($d['url'])<a href="{{ $d['url'] }}" target="_blank" rel="noopener" class="font-bold text-link hover:underline">Lihat<span class="sr-only"> {{ $d['label'] }}</span></a>@else — @endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-pv.panel>
        </div>

        <div class="flex min-w-0 flex-col gap-5">
            <x-pv.panel judul="Riwayat status">
                <ol class="flex flex-col gap-3">
                    @foreach ($riwayat as $r)
                        <li class="flex gap-3"><span class="mt-1.5 size-2 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>
                            <div><p class="text-compact font-semibold text-ink">{{ $r['judul'] }}</p><p class="text-caption text-muted">{{ $r['waktu'] }} · {{ $r['teks'] }}</p></div></li>
                    @endforeach
                </ol>
            </x-pv.panel>
            <x-pv.panel judul="Tagihan terkait">
                @forelse ($tagihan as $t)
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-3 last:border-0 last:pb-0">
                        <div><p class="text-compact font-semibold text-ink">{{ $t['kode'] }}</p><p class="text-caption text-muted">{{ $t['jenis'] }} · {{ $t['nominal'] }}</p></div>
                        <x-pv.badge-status :status="$t['status']" />
                    </div>
                @empty
                    <p class="text-compact text-muted">Belum ada tagihan.</p>
                @endforelse
            </x-pv.panel>
        </div>
    </div>
@endsection
