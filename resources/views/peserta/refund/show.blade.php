{{-- HW-19 · Refund peserta — detail & formulir rekening (FR-43, BR-50, BR-51, AC-19.1–19.4). Figma 3048:1663.
     Data: Peserta\RefundController::show. Rekening hanya dapat diisi saat Menunggu Data Rekening; nomor tampil tersamar. --}}
@extends('layouts.portal')
@section('judul', 'Refund '.$refund['kode'])
@section('konten')
    <x-pv.page-header breadcrumb="Portal Peserta / Refund / {{ $refund['kode'] }}" :judul="'Refund '.$refund['kode']" :deskripsi="$refund['sebab']" />
    <a href="{{ route('refund.index') }}" class="mb-5 inline-block text-compact font-bold text-link hover:underline">← Kembali ke daftar refund</a>

    @if (session('status'))<x-pv.alert nada="success" :judul="session('status')" class="mb-5" />@endif
    @if ($refund['status_kode'] === 'ditolak')
        <x-pv.alert nada="error" judul="Refund ditolak" class="mb-5">{{ $refund['alasan_ditolak'] }}</x-pv.alert>
    @elseif ($refund['status_kode'] === 'selesai')
        <x-pv.alert nada="success" judul="Refund selesai" class="mb-5">Dana {{ $refund['nominal'] }} telah ditransfer pada {{ $refund['selesai'] }}.</x-pv.alert>
    @endif

    <div class="grid gap-5 xl:grid-cols-2">
        <x-pv.panel judul="Rincian tagihan yang dikembalikan" class="xl:self-start">
            <x-slot:aksi><x-pv.badge-status :status="$refund['status']" /></x-slot:aksi>
            @foreach ($rincian as $i)
                <div class="flex flex-col gap-1 border-b border-line pb-3 last:border-0 last:pb-0">
                    <p class="flex flex-wrap items-center justify-between gap-2 text-body-sm font-semibold text-ink">{{ $i['tagihan'] }}
                        <x-pv.badge :nada="$i['keputusan'] === 'Dikecualikan' ? 'error' : ($i['keputusan'] === 'Disertakan' ? 'success' : 'warning')">{{ $i['keputusan'] }}</x-pv.badge></p>
                    <p class="text-compact text-muted">{{ $i['nominal'] }}@if ($i['lunas']) · Lunas {{ $i['lunas'] }}@endif · {{ $i['alasan'] }}</p>
                </div>
            @endforeach
            <x-pv.daftar-info :baris="['Total refund' => $refund['nominal']]" />
            <p class="text-caption text-muted">Selisih kode unik pembayaran tidak dikembalikan. Pembayaran yang belum terverifikasi dicocokkan Admin Keuangan dengan mutasi rekening.</p>
        </x-pv.panel>

        @if ($refund['status_kode'] === 'menunggu_data_rekening')
            <x-pv.panel judul="Data rekening tujuan">
                <form method="POST" action="{{ route('refund.rekening', $refund['id']) }}" class="flex flex-col gap-4" novalidate>
                    @csrf
                    <x-pv.field label="Nama bank" name="nama_bank" :value="old('nama_bank')" wajib maxlength="100" placeholder="mis. Bank Syariah Indonesia" />
                    <x-pv.field label="Nomor rekening" name="nomor_rekening" inputmode="numeric" autocomplete="off" wajib maxlength="40" bantuan="Angka saja. Nomor disimpan terenkripsi dan ditampilkan tersamar." />
                    <x-pv.field label="Nama pemilik rekening" name="nama_pemilik_rekening" :value="old('nama_pemilik_rekening', $refund['penerima'])" wajib maxlength="150" />
                    <div class="flex justify-end border-t border-line pt-4"><x-pv.button type="submit">Simpan rekening</x-pv.button></div>
                </form>
            </x-pv.panel>
        @else
            <x-pv.panel judul="Rekening tujuan" class="xl:self-start">
                <x-pv.daftar-info :baris="['Bank' => $refund['nama_bank'] ?? '—', 'Nomor' => $refund['nomor'] ?? '—', 'Pemilik' => $refund['pemilik'] ?? '—']" />
                @if ($refund['status_kode'] === 'diproses')
                    <p class="text-caption text-muted">Admin Keuangan sedang memproses transfer. Anda akan diberi notifikasi saat refund selesai.</p>
                @endif
            </x-pv.panel>
        @endif
    </div>
@endsection
