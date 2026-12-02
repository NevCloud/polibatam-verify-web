{{-- HW-27 · Arsip Periode (FR-66, BR-69, AC-32.3–32.7, A-61). Figma 3048:2006.
     Data: Admin\ArsipPeriodeController::index. Tanpa aksi ubah/hapus; "Coba buat ulang" hanya Super Admin pada arsip Gagal. --}}
@extends('layouts.portal')
@section('judul', 'Arsip Periode')
@section('konten')
    <x-pv.page-header breadcrumb="Portal Admin / Arsip Periode" judul="Arsip Periode"
        deskripsi="Salinan beku data pendaftaran (tanpa Draf) yang dibuat otomatis saat periode ditutup. Tidak dapat diubah atau dihapus." />

    @if (session('status'))<x-pv.alert nada="success" :judul="session('status')" class="mb-5" />@endif
    @if ($errors->has('arsip'))<x-pv.alert nada="error" :judul="$errors->first('arsip')" class="mb-5" />@endif
    <x-pv.alert judul="Disimpan permanen" class="mb-5">Format .xlsx (lembar Data + Ringkasan), NIK tersamar, checksum SHA-256 diperiksa setiap unduhan. Setiap unduhan dicatat di audit log.</x-pv.alert>

    <x-pv.tabel :kolom="['Periode', 'Status', 'Jumlah baris', 'Ukuran', 'Dibuat', 'SHA-256', 'Aksi']">
        @forelse ($baris as $b)
            <tr>
                <td class="px-6 py-4 text-body-sm font-semibold text-ink">{{ $b['periode'] }}</td>
                <td class="px-6 py-4"><x-pv.badge :nada="$b['nada']">{{ $b['label'] }}</x-pv.badge>@if ($b['galat'])<span class="mt-1 block max-w-60 text-caption text-muted">{{ $b['galat'] }}</span>@endif</td>
                <td class="px-6 py-4 text-body-sm text-ink">{{ $b['baris'] }}</td>
                <td class="px-6 py-4 text-body-sm text-ink">{{ $b['ukuran'] }}</td>
                <td class="px-6 py-4 text-body-sm whitespace-nowrap text-ink">{{ $b['dibuat'] }}</td>
                <td class="px-6 py-4 font-mono text-caption text-ink">{{ $b['sha'] }}</td>
                <td class="px-6 py-4 text-body-sm">
                    @if ($b['status'] === 'tersedia')
                        <a href="{{ route('admin.arsip-periode.unduh', $b['id']) }}" class="font-bold text-link hover:underline">Unduh<span class="sr-only"> arsip {{ $b['periode'] }}</span></a>
                    @elseif ($b['status'] === 'gagal' && $bisaUlang)
                        <form method="POST" action="{{ route('admin.arsip-periode.ulang', $b['id']) }}">@csrf
                            <button type="submit" class="font-bold text-link hover:underline">Coba buat ulang</button></form>
                    @else
                        —
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-6 py-10"><x-pv.empty-state judul="Belum ada arsip" deskripsi="Arsip dibuat otomatis saat periode pendaftaran ditutup." /></td></tr>
        @endforelse
    </x-pv.tabel>
@endsection
