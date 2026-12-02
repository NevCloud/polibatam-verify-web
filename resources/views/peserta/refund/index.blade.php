{{-- HW-19 · Refund peserta — daftar (FR-43, AC-19.3, AC-19.5). Figma 3048:1663.
     Data: Peserta\RefundController::index. Setiap refund tampil terpisah; rekening diisi per refund (K-31). --}}
@extends('layouts.portal')
@section('judul', 'Refund')
@section('konten')
    <x-pv.page-header breadcrumb="Portal Peserta / Refund" judul="Refund"
        deskripsi="Refund muncul bila peminatan Anda dibatalkan setelah Anda membayar. Nominal tanpa kode unik pembayaran." />

    @if (session('status'))<x-pv.alert nada="success" :judul="session('status')" class="mb-5" />@endif

    <x-pv.tabel :kolom="['ID refund', 'Sebab', 'Nominal', 'Status', 'Diperbarui', 'Aksi']">
        @forelse ($refund as $r)
            <tr>
                <td class="px-6 py-4 text-body-sm whitespace-nowrap text-ink">{{ $r['kode'] }}</td>
                <td class="px-6 py-4 text-body-sm text-ink">{{ $r['sebab'] }}</td>
                <td class="px-6 py-4 text-body-sm whitespace-nowrap text-ink">{{ $r['nominal'] }}</td>
                <td class="px-6 py-4"><x-pv.badge-status :status="$r['status']" /></td>
                <td class="px-6 py-4 text-body-sm text-ink">{{ $r['diperbarui'] }}</td>
                <td class="px-6 py-4 text-body-sm">
                    <a href="{{ $r['href'] }}" class="font-bold text-link hover:underline">{{ $r['status'] === 'Menunggu Data Rekening' ? 'Lengkapi' : 'Lihat' }}<span class="sr-only"> {{ $r['kode'] }}</span></a>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-6 py-10"><x-pv.empty-state judul="Belum ada refund" deskripsi="Refund dibuat otomatis bila peminatan yang sudah Anda bayar dibatalkan." /></td></tr>
        @endforelse
    </x-pv.tabel>
@endsection
