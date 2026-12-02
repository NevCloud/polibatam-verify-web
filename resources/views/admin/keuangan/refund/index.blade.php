{{-- HW-30 · Daftar refund Admin Keuangan (FR-44, BR-50, AC-20.1). Figma 3048:2070.
     Data: Keuangan\RefundController::index. Tab per status; rekening tersamar. --}}
@extends('layouts.portal')
@section('judul', 'Refund')
@section('konten')
    <x-pv.page-header breadcrumb="Portal Keuangan / Refund" judul="Refund"
        deskripsi="Refund akibat pembatalan peminatan. Rekening ditampilkan tersamar; nomor lengkap dibuka per refund dan tercatat di audit log." />

    @if (session('status'))<x-pv.alert nada="success" :judul="session('status')" class="mb-5" />@endif

    <nav class="mb-4 flex flex-wrap gap-1 self-start rounded-card bg-interactive p-1.5" aria-label="Status refund">
        @foreach ($tabTersedia as $nilai => $label)
            <x-pv.tab :aktif="$tab === $nilai" :href="route('admin.refund.index', $nilai === 'semua' ? [] : ['tab' => $nilai])">
                {{ $label }} <span class="rounded-badge bg-canvas px-1.5 text-meta text-muted">{{ $jumlahTab[$nilai] }}</span>
            </x-pv.tab>
        @endforeach
    </nav>

    <x-pv.tabel :kolom="['ID', 'Penerima', 'Sebab', 'Nominal', 'Rekening', 'Status', 'Aksi']">
        @forelse ($baris as $b)
            <tr>
                <td class="px-6 py-4 text-body-sm whitespace-nowrap text-ink">{{ $b['kode'] }}</td>
                <td class="px-6 py-4 text-body-sm font-semibold text-ink">{{ $b['penerima'] }}</td>
                <td class="px-6 py-4 text-body-sm text-ink">{{ $b['sebab'] }}</td>
                <td class="px-6 py-4 text-body-sm whitespace-nowrap text-ink">{{ $b['nominal'] }}</td>
                <td class="px-6 py-4 text-body-sm whitespace-nowrap text-ink">{{ $b['rekening'] }}</td>
                <td class="px-6 py-4"><x-pv.badge-status :status="$b['status']" /></td>
                <td class="px-6 py-4 text-body-sm">
                    <a href="{{ $b['href'] }}" class="font-bold text-link hover:underline">{{ $b['perlu_tindakan'] ? 'Proses' : 'Lihat' }}<span class="sr-only"> {{ $b['kode'] }}</span></a>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-6 py-10"><x-pv.empty-state judul="Tidak ada refund" deskripsi="Refund dibuat otomatis saat Super Admin membatalkan peminatan." /></td></tr>
        @endforelse
    </x-pv.tabel>
@endsection
